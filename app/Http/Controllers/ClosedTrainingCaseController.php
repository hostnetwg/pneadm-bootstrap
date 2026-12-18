<?php

namespace App\Http\Controllers;

use App\Mail\ClosedTrainingCaseSchoolMail;
use App\Models\ClosedTrainingCase;
use App\Models\ClosedTrainingCaseEvent;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\TrainingOffer;
use App\Models\User;
use App\Services\ClosedTrainingCaseCoordinationEmailBuilder;
use App\Services\ClosedTrainingCaseOnsiteFollowUpEmailBuilder;
use App\Services\ClosedTrainingCaseScheduledEmailBuilder;
use App\Services\ClosedTrainingCaseService;
use App\Services\ClosedTrainingCaseThankYouEmailBuilder;
use App\Services\TrainerPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClosedTrainingCaseController extends Controller
{
    public const LIST_SORT_PREFERENCE_KEY = 'closed_training_cases_list';

    /** @var list<string> */
    private const LIST_SORT_COLUMNS = ['id', 'last_activity', 'inquired_at', 'next_action'];

    public function __construct(
        private readonly ClosedTrainingCaseService $cases,
        private readonly ClosedTrainingCaseScheduledEmailBuilder $scheduledEmailBuilder,
        private readonly ClosedTrainingCaseCoordinationEmailBuilder $coordinationEmailBuilder,
        private readonly ClosedTrainingCaseThankYouEmailBuilder $thankYouEmailBuilder,
        private readonly ClosedTrainingCaseOnsiteFollowUpEmailBuilder $onsiteFollowUpEmailBuilder,
        private readonly TrainerPortalService $trainerPortal,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'open');
        $search = trim((string) $request->query('q', ''));
        $trainer = $this->trainerFilter($request);
        // Domyślnie włączone: checkbox GET z hidden=0 + value=1.
        $urgent = $request->boolean('urgent', true);
        [$sort, $dir] = $this->resolveListSort($request);
        $endOfToday = Carbon::now('Europe/Warsaw')->endOfDay()->utc();
        $now = now();

        $query = ClosedTrainingCase::query()
            ->with(['assignee', 'instructor', 'course.instructor', 'trainingOffer'])
            ->withCount('events')
            ->withMax('events as last_event_at', 'happened_at')
            ->when($status === 'open', fn ($query) => $query->whereIn('status', [ClosedTrainingCase::STATUS_NEW, ClosedTrainingCase::STATUS_IN_PROGRESS]))
            ->when($status === 'all', fn ($query) => $query)
            ->when(array_key_exists($status, ClosedTrainingCase::statusOptions()), fn ($query) => $query->where('status', $status))
            ->when($urgent && $status !== ClosedTrainingCase::STATUS_CLOSED, function ($query) use ($endOfToday) {
                $query->where(function ($inner) use ($endOfToday) {
                    $inner->where('status', ClosedTrainingCase::STATUS_NEW)
                        ->orWhere(function ($due) use ($endOfToday) {
                            $due->whereNotIn('status', ClosedTrainingCase::terminalStatuses())
                                ->whereNotNull('next_action_at')
                                ->where('next_action_at', '<=', $endOfToday);
                        });
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('topic', 'like', "%{$search}%")
                        ->orWhere('institution', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%")
                        ->orWhere('contact_email_alt1', 'like', "%{$search}%")
                        ->orWhere('contact_email_alt2', 'like', "%{$search}%");

                    if (preg_match('/^\[?\s*SZ-(\d+)\s*\]?$/iu', $search, $matches)) {
                        $inner->orWhere('id', (int) $matches[1]);
                    } elseif (ctype_digit($search)) {
                        $inner->orWhere('id', (int) $search);
                    }
                });
            })
            ->when($trainer === 'none', function ($query) {
                $query->whereNull('closed_training_cases.instructor_id')
                    ->where(function ($inner) {
                        $inner->whereDoesntHave('course')
                            ->orWhereHas('course', fn ($course) => $course->whereNull('instructor_id'));
                    });
            })
            ->when(ctype_digit($trainer), function ($query) use ($trainer) {
                $trainerId = (int) $trainer;
                $query->where(function ($inner) use ($trainerId) {
                    $inner->whereHas('course', fn ($course) => $course->where('instructor_id', $trainerId))
                        ->orWhere(function ($onCase) use ($trainerId) {
                            $onCase->where('closed_training_cases.instructor_id', $trainerId)
                                ->where(function ($withoutCourseTrainer) {
                                    $withoutCourseTrainer->whereDoesntHave('course')
                                        ->orWhereHas('course', fn ($course) => $course->whereNull('instructor_id'));
                                });
                        });
                });
            });

        if ($sort === 'id') {
            $query->orderBy('closed_training_cases.id', $dir);
        } elseif ($sort === 'inquired_at') {
            $query->orderByRaw('closed_training_cases.inquired_at IS NULL')
                ->orderBy('closed_training_cases.inquired_at', $dir)
                ->orderBy('closed_training_cases.id', $dir);
        } elseif ($sort === 'last_activity') {
            $query->orderByRaw(
                'COALESCE(last_event_at, closed_training_cases.updated_at) '.$dir
            )->orderBy('closed_training_cases.id', $dir);
        } else {
            // Domyślnie i po kliknięciu Ruch: bez daty, potem po terminie, dzisiaj, kolejne dni.
            $nullsFirst = $dir === 'desc' ? 'ASC' : 'DESC';
            $dateDir = $dir === 'desc' ? 'desc' : 'asc';
            $query->orderByRaw('closed_training_cases.next_action_at IS NULL '.$nullsFirst)
                ->orderBy('closed_training_cases.next_action_at', $dateDir)
                ->orderByDesc('closed_training_cases.id');
        }

        $cases = $query->paginate(25)->withQueryString();

        return view('closed-training-cases.index', [
            'cases' => $cases,
            'status' => $status,
            'search' => $search,
            'trainer' => $trainer,
            'urgent' => $urgent,
            'trainers' => Instructor::query()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(['id', 'title', 'first_name', 'last_name', 'is_active']),
            'sort' => $sort,
            'dir' => $dir,
            'stats' => [
                'closed' => ClosedTrainingCase::query()
                    ->where('status', ClosedTrainingCase::STATUS_CLOSED)
                    ->count(),
                'due_today' => ClosedTrainingCase::query()
                    ->whereNotIn('status', ClosedTrainingCase::terminalStatuses())
                    ->whereNotNull('next_action_at')
                    ->where('next_action_at', '>=', $now)
                    ->where('next_action_at', '<=', $endOfToday)
                    ->count(),
                'overdue' => ClosedTrainingCase::query()
                    ->whereNotIn('status', ClosedTrainingCase::terminalStatuses())
                    ->whereNotNull('next_action_at')
                    ->where('next_action_at', '<', $now)
                    ->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('closed-training-cases.create', [
            'users' => $this->activeUsers(),
            'offers' => TrainingOffer::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'institution_www' => $this->normalizeWww($request->input('institution_www')),
        ]);

        if ($request->input('client_price') === '') {
            $request->merge(['client_price' => null]);
        }

        $data = $request->validate([
            'topic' => 'required|string|max:255',
            'contact_name' => 'required|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'institution' => 'nullable|string|max:255',
            'pedagogical_council_size' => 'nullable|integer|min:1|max:9999',
            'institution_www' => 'nullable|url|max:2048',
            'institution_type' => ['required', Rule::in(array_keys(ClosedTrainingCase::institutionTypeOptions()))],
            'institution_type_other' => ['nullable', 'string', 'max:255', Rule::requiredIf(
                fn () => $request->input('institution_type') === ClosedTrainingCase::INSTITUTION_OTHER
            )],
            'preferred_format' => ['nullable', Rule::in(array_keys(ClosedTrainingCase::formatOptions()))],
            'training_offer_id' => ['nullable', 'integer', Rule::exists('training_offers', 'id')],
            'client_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'client_price_confirmed' => ['nullable', 'boolean'],
            'message' => 'required|string|max:3000',
            'internal_note' => 'nullable|string|max:3000',
            'inquired_at' => 'required|date',
            'assignee_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'next_action' => 'nullable|string|max:1000',
            'next_action_at' => 'nullable|date',
        ], [
            'topic.required' => 'Podaj temat szkolenia.',
            'contact_name.required' => 'Podaj osobę kontaktową.',
            'institution_www.url' => 'Podaj poprawny adres strony WWW.',
            'institution_type.required' => 'Wybierz rodzaj placówki.',
            'institution_type.in' => 'Wybierz rodzaj placówki.',
            'institution_type_other.required' => 'Podaj rodzaj placówki.',
            'pedagogical_council_size.integer' => 'Podaj liczbę osób w radzie pedagogicznej.',
            'pedagogical_council_size.min' => 'Liczba osób w radzie musi być co najmniej 1.',
            'training_offer_id.exists' => 'Wybierz ofertę z katalogu.',
            'client_price.numeric' => 'Cena dla szkoły musi być liczbą.',
            'message.required' => 'Opisz, czego dotyczy sprawa.',
            'internal_note.max' => 'Notatka może mieć najwyżej 3000 znaków.',
            'inquired_at.required' => 'Podaj datę pierwszego zapytania.',
            'inquired_at.date' => 'Podaj poprawną datę pierwszego zapytania.',
        ]);

        $data = $this->normalizeInstitutionType($data);
        $offerData = $this->offerAttributesFromRequest($request);
        $clientPrice = array_key_exists('client_price', $data) && $data['client_price'] !== null
            ? number_format((float) $data['client_price'], 2, '.', '')
            : null;
        $clientPriceConfirmedAt = ($clientPrice !== null && $request->boolean('client_price_confirmed'))
            ? now()
            : null;

        $case = ClosedTrainingCase::query()->create([
            'source' => ClosedTrainingCase::SOURCE_MANUAL,
            'status' => ClosedTrainingCase::STATUS_NEW,
            'waiting_on' => ClosedTrainingCase::WAITING_ON_PNE,
            'topic' => $data['topic'],
            'preferred_format' => $data['preferred_format'] ?? null,
            'training_offer_id' => $offerData['training_offer_id'],
            'offer_url' => $offerData['offer_url'],
            'client_price' => $clientPrice,
            'client_price_confirmed_at' => $clientPriceConfirmedAt,
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'institution' => $data['institution'] ?? null,
            'pedagogical_council_size' => isset($data['pedagogical_council_size']) ? (int) $data['pedagogical_council_size'] : null,
            'institution_www' => $data['institution_www'] ?? null,
            'institution_type' => $data['institution_type'],
            'institution_type_other' => $data['institution_type_other'] ?? null,
            'message' => $data['message'],
            'inquired_at' => Carbon::parse($data['inquired_at']),
            'submitted_payload' => ClosedTrainingCase::submittedSnapshot([
                'contact_name' => $data['contact_name'],
                'contact_email' => $data['contact_email'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'institution' => $data['institution'] ?? null,
                'institution_www' => $data['institution_www'] ?? null,
                'institution_type' => $data['institution_type'],
                'institution_type_other' => $data['institution_type_other'] ?? null,
                'preferred_format' => $data['preferred_format'] ?? null,
                'training_offer_id' => $offerData['training_offer_id'],
                'offer_title' => $offerData['offer_title'],
                'topic' => $data['topic'],
                'message' => $data['message'],
            ]),
            'assignee_user_id' => $data['assignee_user_id'] ?? null,
            'next_action' => $this->blankToNull($data['next_action'] ?? null),
            'next_action_at' => $this->blankToNull($data['next_action_at'] ?? null),
        ]);

        $this->cases->recordCreated($case, $request->user(), 'Sprawa wpisana ręcznie w panelu.');

        $internalNote = $this->blankToNull($data['internal_note'] ?? null);
        if ($internalNote !== null) {
            $this->cases->addNote($case, $request->user(), [
                'body' => $internalNote,
            ]);
        }

        return redirect()
            ->route('closed-training-cases.show', $case)
            ->with('success', 'Sprawa została zapisana.');
    }

    public function show(ClosedTrainingCase $closedTrainingCase): View
    {
        $closedTrainingCase->load([
            'assignee',
            'instructor',
            'trainingOffer',
            'events.user',
            'course.instructor',
            'course.onlineDetails',
            'course.location',
            'course.activePriceVariants',
        ]);

        $this->cases->syncFeeConfirmationWithLinkedCourse($closedTrainingCase);
        $closedTrainingCase->refresh();
        $closedTrainingCase->load([
            'assignee',
            'instructor',
            'trainingOffer',
            'events.user',
            'course.instructor',
            'course.onlineDetails',
            'course.location',
            'course.activePriceVariants',
        ]);

        return view('closed-training-cases.show', [
            'case' => $closedTrainingCase,
            'users' => $this->activeUsers(),
            'offers' => $this->offersForCase($closedTrainingCase),
            'instructors' => $this->instructorsForSelect($closedTrainingCase),
            'negotiationLocked' => $closedTrainingCase->isLinkedToCourse(),
            'canPrepareScheduledEmail' => $this->scheduledEmailBuilder->canPrepare($closedTrainingCase),
            'canPrepareOnsiteFollowUpEmail' => $this->onsiteFollowUpEmailBuilder->canPrepare($closedTrainingCase),
            'canPrepareThankYouEmail' => $this->thankYouEmailBuilder->canPrepare($closedTrainingCase),
            'canEmailInstructor' => $this->coordinationEmailBuilder->canEmailInstructor($closedTrainingCase),
            'instructorEmail' => $this->coordinationEmailBuilder->instructorEmail($closedTrainingCase),
            'coordinationInstructor' => $this->coordinationEmailBuilder->coordinationInstructor($closedTrainingCase),
            'emailDraft' => session('email_draft'),
        ]);
    }

    public function bindCourse(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'confirm_mismatch' => ['nullable', 'boolean'],
        ], [
            'course_id.required' => 'Podaj ID szkolenia.',
            'course_id.exists' => 'Nie znaleziono szkolenia o podanym ID.',
        ]);

        $course = Course::query()->with('instructor')->findOrFail($data['course_id']);
        $via = $closedTrainingCase->course()->exists() ? 'replace' : 'bind';
        $diffs = $this->cases->courseLinkDiffLines($closedTrainingCase, $course);

        if ($diffs !== [] && ! $request->boolean('confirm_mismatch')) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->withInput()
                ->with('course_bind_mismatch', $diffs)
                ->with('course_bind_id', $course->id);
        }

        $this->cases->linkCourse($closedTrainingCase, $course, $request->user(), $via);

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', $via === 'replace'
                ? 'Zmieniono powiązanie ze szkoleniem. Aktualny termin i trener pochodzą ze szkolenia.'
                : 'Powiązano sprawę ze szkoleniem. Aktualny termin i trener pochodzą ze szkolenia.');
    }

    public function unbindCourse(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $course = $this->cases->unlinkCourse($closedTrainingCase, $request->user());

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', $course
                ? 'Odłączono szkolenie od sprawy. Sprawdź ponownie trenera, termin i wynagrodzenie.'
                : 'Sprawa nie miała powiązanego szkolenia.');
    }

    public function syncNegotiationFromCourse(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $this->cases->syncNegotiationFromLinkedCourse($closedTrainingCase, $request->user());

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Zsynchronizowano trenera i termin ze szkolenia na sprawę.');
    }

    public function updateNegotiation(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        if ($request->input('client_price') === '') {
            $request->merge(['client_price' => null]);
        }
        if ($request->input('instructor_fee') === '') {
            $request->merge(['instructor_fee' => null]);
        }
        if ($request->input('instructor_id') === '') {
            $request->merge(['instructor_id' => null]);
        }

        $data = $request->validate([
            'instructor_id' => ['nullable', 'integer', Rule::exists('instructors', 'id')],
            'client_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'client_price_confirmed' => ['nullable', 'boolean'],
            'instructor_fee' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'instructor_fee_basis' => ['required', Rule::in(array_keys(ClosedTrainingCase::instructorFeeBasisOptions()))],
            'instructor_fee_confirmed' => ['nullable', 'boolean'],
            'start_date' => ['nullable', 'string', 'max:32'],
            'end_date' => ['nullable', 'string', 'max:32'],
            'schedule_time_known' => ['nullable', 'boolean'],
        ], [
            'instructor_id.exists' => 'Wybierz instruktora z listy.',
            'client_price.numeric' => 'Cena dla szkoły musi być liczbą.',
            'instructor_fee.numeric' => 'Wynagrodzenie musi być liczbą.',
            'instructor_fee_basis.required' => 'Wybierz brutto albo netto.',
            'instructor_fee_basis.in' => 'Wybierz brutto albo netto.',
        ]);

        $timeKnown = $request->boolean('schedule_time_known');
        $start = $this->parseNegotiationDate($data['start_date'] ?? null, $timeKnown, 'start_date');
        $end = $this->parseNegotiationDate($data['end_date'] ?? null, $timeKnown, 'end_date');

        if ($end && ! $start) {
            throw ValidationException::withMessages([
                'end_date' => 'Koniec szkolenia wymaga podania początku.',
            ]);
        }
        if ($start && $end) {
            $invalid = $timeKnown
                ? $end->lessThanOrEqualTo($start)
                : $end->toDateString() < $start->toDateString();
            if ($invalid) {
                throw ValidationException::withMessages([
                    'end_date' => $timeKnown
                        ? 'Koniec musi być późniejszy niż początek.'
                        : 'Data końca nie może być wcześniejsza niż początek.',
                ]);
            }
        }
        if (! $start) {
            $timeKnown = false;
        }

        $hideFromTrainer = $closedTrainingCase->show_in_trainer_panel
            && ! $request->boolean('show_in_trainer_panel');

        $this->cases->updateNegotiation($closedTrainingCase, [
            'instructor_id' => isset($data['instructor_id']) ? (int) $data['instructor_id'] : null,
            'client_price' => $data['client_price'] ?? null,
            'client_price_confirmed' => $request->boolean('client_price_confirmed'),
            'instructor_fee' => $data['instructor_fee'] ?? null,
            'instructor_fee_basis' => $data['instructor_fee_basis'],
            'instructor_fee_confirmed' => $request->boolean('instructor_fee_confirmed'),
            'start_date' => $start,
            'end_date' => $end,
            'schedule_time_known' => $timeKnown,
        ], $request->user());

        if ($hideFromTrainer) {
            $this->trainerPortal->hideFromTrainer($closedTrainingCase, $request->user());
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', $hideFromTrainer
                ? 'Zapisano ustalenia. Zapytanie wyłączone w panelu trenera. Wpisany termin zostaje na sprawie.'
                : 'Zapisano ustalenia negocjacyjne.');
    }

    public function shareWithTrainer(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $data = $request->validate([
            'trainer_panel_message' => ['nullable', 'string', 'max:2000'],
            'notify_panel' => ['nullable', 'boolean'],
            'notify_email' => ['nullable', 'boolean'],
            'notify_sms' => ['nullable', 'boolean'],
        ], [
            'trainer_panel_message.max' => 'Wiadomość do trenera może mieć najwyżej 2000 znaków.',
        ]);

        $sharing = $this->trainerPortal->shareWithMessage(
            $closedTrainingCase,
            $request->user(),
            $data['trainer_panel_message'] ?? null,
            [
                'panel' => $request->boolean('notify_panel'),
                'email' => $request->boolean('notify_email'),
                'sms' => $request->boolean('notify_sms'),
            ],
        );

        $redirect = redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Zapytanie jest w panelu trenera.');

        if ($sharing['warning']) {
            $redirect->with('warning', $sharing['warning']);
        }

        return $redirect;
    }

    public function hideFromTrainer(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $this->trainerPortal->hideFromTrainer($closedTrainingCase, $request->user());

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Zapytanie ukryte w panelu trenera. Wpisany termin zostaje na sprawie.');
    }

    public function update(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ClosedTrainingCase::statusOptions()))],
            'closed_outcome' => [
                Rule::requiredIf($request->input('status') === ClosedTrainingCase::STATUS_CLOSED),
                'nullable',
                Rule::in(array_keys(ClosedTrainingCase::closedOutcomeOptions())),
            ],
            'assignee_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'waiting_on' => ['nullable', Rule::in(array_keys(ClosedTrainingCase::waitingOnOptions()))],
            'note_channel' => ['nullable', 'string', Rule::in(array_keys(ClosedTrainingCaseEvent::noteChannelOptions()))],
            'note_channel_other' => ['nullable', 'string', 'max:100', Rule::requiredIf(
                fn () => $request->input('note_channel') === ClosedTrainingCaseEvent::NOTE_CHANNEL_OTHER
            )],
            'note_party' => ['nullable', 'string', Rule::in(array_keys(ClosedTrainingCaseEvent::notePartyOptions()))],
            'handling_note' => ['nullable', 'string', 'max:3000', Rule::requiredIf(
                fn () => filled($request->input('note_channel')) || filled($request->input('note_party'))
            )],
            'next_action' => 'nullable|string|max:1000',
            'next_action_at' => 'nullable|date',
        ], [
            'handling_note.required' => 'Wpisz treść notatki, gdy oznaczasz formę kontaktu albo osobę.',
            'note_channel_other.required' => 'Doprecyzuj formę kontaktu.',
        ]);

        $handling = [
            'status' => $data['status'],
            'closed_outcome' => $this->blankToNull($data['closed_outcome'] ?? null),
            'assignee_user_id' => $data['assignee_user_id'] ?? null,
            'next_action' => $this->blankToNull($data['next_action'] ?? null),
            'next_action_at' => $this->blankToNull($data['next_action_at'] ?? null),
        ];

        // Puste „—” = bez zmiany dotychczasowego ruchu. Jawna wartość (w tym „Brak”) zapisuje się.
        if (array_key_exists('waiting_on', $data) && filled($data['waiting_on'])) {
            $handling['waiting_on'] = $data['waiting_on'];
        }

        $handlingWrote = $this->cases->updateHandling($closedTrainingCase, $handling, $request->user());

        $handlingNote = trim((string) ($data['handling_note'] ?? ''));
        $noteWrote = false;
        if ($handlingNote !== '') {
            $this->cases->addNote($closedTrainingCase, $request->user(), [
                'body' => $handlingNote,
                'note_channel' => $data['note_channel'] ?? null,
                'note_channel_other' => $data['note_channel_other'] ?? null,
                'note_party' => $data['note_party'] ?? null,
            ]);
            $noteWrote = true;
        }

        if ($handlingWrote || $noteWrote) {
            $this->cases->touchHandlingActivity($closedTrainingCase);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Zapisano obsługę sprawy.');
    }

    public function updateTopic(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $request->merge([
            'topic' => ClosedTrainingCase::topicWithoutReferencePrefix((string) $request->input('topic')),
        ]);

        $data = $request->validate([
            'topic' => 'required|string|max:255',
        ], [
            'topic.required' => 'Podaj tytuł szkolenia.',
            'topic.max' => 'Tytuł może mieć najwyżej 255 znaków.',
        ]);

        $this->cases->updateTopic($closedTrainingCase, $data['topic'], $request->user());

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Zapisano tytuł szkolenia.');
    }

    public function updateContact(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        if ($request->input('pedagogical_council_size') === '') {
            $request->merge(['pedagogical_council_size' => null]);
        }

        $request->merge([
            'contact_name' => trim((string) $request->input('contact_name')),
            'contact_email' => $this->blankToNull($request->input('contact_email')),
            'contact_email_alt1' => $this->blankToNull($request->input('contact_email_alt1')),
            'contact_email_alt2' => $this->blankToNull($request->input('contact_email_alt2')),
            'contact_phone' => $this->blankToNull($request->input('contact_phone')),
            'institution' => $this->blankToNull($request->input('institution')),
            'institution_www' => $this->normalizeWww($request->input('institution_www')),
        ]);

        if ($request->exists('institution_type')) {
            $request->merge([
                'institution_type' => $this->blankToNull($request->input('institution_type')),
            ]);
        }

        if ($request->exists('preferred_format')) {
            $request->merge([
                'preferred_format' => $this->blankToNull($request->input('preferred_format')),
            ]);
        }

        $data = $request->validate([
            'contact_name' => 'required|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_email_alt1' => 'nullable|email|max:255',
            'contact_email_alt2' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'institution' => 'nullable|string|max:255',
            'pedagogical_council_size' => 'nullable|integer|min:1|max:9999',
            'institution_www' => 'nullable|url|max:2048',
            'institution_type' => ['nullable', Rule::in(array_keys(ClosedTrainingCase::institutionTypeOptions()))],
            'institution_type_other' => ['nullable', 'string', 'max:255', Rule::requiredIf(
                fn () => $request->input('institution_type') === ClosedTrainingCase::INSTITUTION_OTHER
            )],
            'preferred_format' => ['nullable', Rule::in(array_keys(ClosedTrainingCase::formatOptions()))],
            'training_offer_id' => ['nullable', 'integer', Rule::exists('training_offers', 'id')],
            'inquired_at' => 'required|date',
        ], [
            'contact_name.required' => 'Podaj osobę kontaktową.',
            'contact_email.email' => 'Podaj poprawny adres e-mail.',
            'contact_email_alt1.email' => 'Podaj poprawny dodatkowy adres e-mail.',
            'contact_email_alt2.email' => 'Podaj poprawny drugi dodatkowy adres e-mail.',
            'institution_www.url' => 'Podaj poprawny adres strony WWW.',
            'institution_type.in' => 'Wybierz rodzaj placówki.',
            'institution_type_other.required' => 'Podaj rodzaj placówki.',
            'pedagogical_council_size.integer' => 'Podaj liczbę osób w radzie pedagogicznej.',
            'pedagogical_council_size.min' => 'Liczba osób w radzie musi być co najmniej 1.',
            'preferred_format.in' => 'Wybierz formę szkolenia.',
            'training_offer_id.exists' => 'Wybierz ofertę z katalogu.',
            'inquired_at.required' => 'Podaj datę pierwszego zapytania.',
            'inquired_at.date' => 'Podaj poprawną datę pierwszego zapytania.',
        ]);

        if ($request->exists('institution_type')) {
            $typeData = $this->normalizeInstitutionType([
                'institution_type' => $data['institution_type'] ?? null,
                'institution_type_other' => $data['institution_type_other'] ?? null,
            ]);
        } else {
            $typeData = [
                'institution_type' => $closedTrainingCase->institution_type,
                'institution_type_other' => $closedTrainingCase->institution_type_other,
            ];
        }

        $offerData = $this->inquiryOfferAttributes($request, $closedTrainingCase);

        $this->cases->updateContact($closedTrainingCase, [
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'] ?? null,
            'contact_email_alt1' => $data['contact_email_alt1'] ?? null,
            'contact_email_alt2' => $data['contact_email_alt2'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'institution' => $data['institution'] ?? null,
            'pedagogical_council_size' => isset($data['pedagogical_council_size']) ? (int) $data['pedagogical_council_size'] : null,
            'institution_www' => $data['institution_www'] ?? null,
            'institution_type' => $typeData['institution_type'],
            'institution_type_other' => $typeData['institution_type_other'],
            'preferred_format' => $request->exists('preferred_format')
                ? ($data['preferred_format'] ?? null)
                : $closedTrainingCase->preferred_format,
            'training_offer_id' => $offerData['training_offer_id'],
            'offer_url' => $offerData['offer_url'],
            'inquired_at' => Carbon::parse($data['inquired_at']),
        ], $request->user());

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Zapisano dane zapytania.');
    }

    public function storeNote(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $data = $request->validate([
            'body' => 'required|string|max:3000',
            'note_channel' => ['nullable', 'string', Rule::in(array_keys(ClosedTrainingCaseEvent::noteChannelOptions()))],
            'note_channel_other' => 'nullable|string|max:100',
            'note_party' => ['nullable', 'string', Rule::in(array_keys(ClosedTrainingCaseEvent::notePartyOptions()))],
        ], [
            'body.required' => 'Wpisz treść notatki.',
        ]);

        $this->cases->addNote($closedTrainingCase, $request->user(), [
            'body' => $data['body'],
            'note_channel' => $data['note_channel'] ?? null,
            'note_channel_other' => $data['note_channel_other'] ?? null,
            'note_party' => $data['note_party'] ?? null,
        ]);

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Notatka została dodana.');
    }

    public function updateEvent(
        Request $request,
        ClosedTrainingCase $closedTrainingCase,
        ClosedTrainingCaseEvent $event,
    ): RedirectResponse {
        $this->ensureEventBelongsToCase($closedTrainingCase, $event);

        $max = $event->event_type === ClosedTrainingCaseEvent::TYPE_EMAIL_SENT ? 20000 : 3000;

        $rules = [
            'body' => "nullable|string|max:{$max}",
        ];

        if ($event->event_type === ClosedTrainingCaseEvent::TYPE_NOTE) {
            $rules['note_channel'] = ['nullable', 'string', Rule::in(array_keys(ClosedTrainingCaseEvent::noteChannelOptions()))];
            $rules['note_channel_other'] = 'nullable|string|max:100';
            $rules['note_party'] = ['nullable', 'string', Rule::in(array_keys(ClosedTrainingCaseEvent::notePartyOptions()))];
        }

        $data = $request->validate($rules);

        $this->cases->updateEvent($event, [
            'body' => trim((string) ($data['body'] ?? '')),
            'note_channel' => $data['note_channel'] ?? null,
            'note_channel_other' => $data['note_channel_other'] ?? null,
            'note_party' => $data['note_party'] ?? null,
        ]);

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Wpis historii został zapisany.');
    }

    public function destroyEvent(
        ClosedTrainingCase $closedTrainingCase,
        ClosedTrainingCaseEvent $event,
    ): RedirectResponse {
        $this->ensureEventBelongsToCase($closedTrainingCase, $event);

        $this->cases->deleteEvent($event);

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Wpis historii został usunięty.');
    }

    public function prepareScheduledEmail(
        ClosedTrainingCase $closedTrainingCase,
    ): RedirectResponse {
        $draft = $this->scheduledEmailBuilder->build($closedTrainingCase);
        if ($draft['ok'] !== true) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', $draft['error']);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->withFragment('closed-training-case-email')
            ->with('success', 'Przygotowano treść e-maila z terminem. Sprawdź odbiorców i wyślij lub najpierw przetestuj.')
            ->with('email_draft', [
                'subject' => $draft['subject'],
                'body' => $draft['html'],
                'intent' => 'scheduled_notice',
                'send_mode' => 'school',
                'share_contacts' => false,
            ]);
    }

    public function prepareOnsiteFollowUpEmail(ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $draft = $this->onsiteFollowUpEmailBuilder->build($closedTrainingCase);
        if ($draft['ok'] !== true) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', $draft['error']);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->withFragment('closed-training-case-email')
            ->with('success', 'Przygotowano e-mail po szkoleniu stacjonarnym. Sprawdź treść i wyślij.')
            ->with('email_draft', [
                'subject' => $draft['subject'],
                'body' => $draft['html'],
                'intent' => 'onsite_follow_up',
                'send_mode' => 'school',
                'share_contacts' => false,
            ]);
    }

    public function prepareThankYouEmail(ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $draft = $this->thankYouEmailBuilder->build($closedTrainingCase);
        if ($draft['ok'] !== true) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', $draft['error']);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->withFragment('closed-training-case-email')
            ->with('success', 'Przygotowano e-mail z podziękowaniem. Sprawdź listę uczestników i wyślij.')
            ->with('email_draft', [
                'subject' => $draft['subject'],
                'body' => $draft['html'],
                'intent' => 'thank_you',
                'send_mode' => 'school',
                'share_contacts' => false,
            ]);
    }

    public function revokeSchoolCertificateLink(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        if (! $closedTrainingCase->revokeSchoolCertificateLink()) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', 'Nie ma linku do zaświadczeń, który można unieważnić.');
        }

        $closedTrainingCase->events()->create([
            'user_id' => $request->user()?->id,
            'event_type' => ClosedTrainingCaseEvent::TYPE_UPDATED,
            'body' => 'Unieważniono link dla szkoły do listy zaświadczeń. Dotychczasowy adres przestaje działać.',
            'happened_at' => now(),
        ]);

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', 'Link do zaświadczeń został unieważniony. Dotychczasowy adres już nie działa.');
    }

    public function prepareSchoolProposalEmail(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        if ($closed = $this->negotiationEmailClosed($closedTrainingCase)) {
            return $closed;
        }

        $share = $request->boolean('share_contacts');
        $includeCaseMessage = $request->boolean('include_case_message');
        $draft = $this->coordinationEmailBuilder->buildSchoolProposal(
            $closedTrainingCase,
            $share,
            $includeCaseMessage,
        );

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->withFragment('closed-training-case-email')
            ->with('success', 'Przygotowano propozycję dla szkoły. Edytuj treść przed wysyłką.')
            ->with('email_draft', [
                'subject' => $draft['subject'],
                'body' => $draft['html'],
                'intent' => 'general',
                'send_mode' => 'school',
                'share_contacts' => $share,
                'include_case_message' => $includeCaseMessage,
            ]);
    }

    public function prepareInstructorDetailsEmail(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $draft = $this->scheduledEmailBuilder->buildInstructorDetails(
            $closedTrainingCase,
            $request->boolean('include_school_contact'),
        );
        if ($draft['ok'] !== true) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', $draft['error']);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->withFragment('closed-training-case-email')
            ->with('success', 'Przygotowano e-mail ze szczegółami dla prowadzącego. Sprawdź treść i wyślij.')
            ->with('email_draft', [
                'subject' => $draft['subject'],
                'body' => $draft['html'],
                'intent' => 'instructor_details',
                'send_mode' => 'instructor',
                'share_contacts' => false,
            ]);
    }

    public function prepareInstructorEmail(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        if ($closed = $this->negotiationEmailClosed($closedTrainingCase)) {
            return $closed;
        }

        $share = $request->boolean('share_contacts');
        $draft = $this->coordinationEmailBuilder->buildInstructorBrief($closedTrainingCase, $share);
        if ($draft['ok'] !== true) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', $draft['error']);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->withFragment('closed-training-case-email')
            ->with('success', 'Przygotowano e-mail do prowadzącego (bez ceny). Edytuj i wyślij.')
            ->with('email_draft', [
                'subject' => $draft['subject'],
                'body' => $draft['html'],
                'intent' => 'instructor_brief',
                'send_mode' => 'instructor',
                'share_contacts' => $share,
            ]);
    }

    public function sendEmail(Request $request, ClosedTrainingCase $closedTrainingCase): RedirectResponse
    {
        $allowedSchool = $closedTrainingCase->contactEmailList();
        $allowedTest = ClosedTrainingCase::testEmailRecipients();
        $instructorEmail = $this->coordinationEmailBuilder->instructorEmail($closedTrainingCase);

        $data = $request->validate([
            'email_subject' => 'required|string|max:255',
            'email_body' => 'required|string|max:80000',
            'send_mode' => ['required', Rule::in(['school', 'test', 'instructor'])],
            'email_recipients' => ['nullable', 'array'],
            'email_recipients.*' => ['string', 'email', Rule::in($allowedSchool)],
            'test_recipient' => ['nullable', 'string', 'email', Rule::in($allowedTest)],
            'email_intent' => ['nullable', Rule::in(['general', 'scheduled_notice', 'instructor_brief', 'instructor_details', 'thank_you', 'onsite_follow_up'])],
            'notify_instructor' => ['nullable', 'boolean'],
            'instructor_brief_subject' => ['nullable', 'string', 'max:255'],
            'instructor_brief_body' => ['nullable', 'string', 'max:20000'],
            'share_contacts' => ['nullable', 'boolean'],
            'update_waiting_on' => ['nullable', 'boolean'],
            'suggested_waiting_on' => ['nullable', Rule::in(array_keys(ClosedTrainingCase::waitingOnOptions()))],
            'certificate_link_days' => ['nullable', 'integer', 'min:1', 'max:'.ClosedTrainingCase::SCHOOL_CERTIFICATE_LINK_MAX_DAYS],
        ], [
            'email_subject.required' => 'Podaj temat wiadomości.',
            'email_body.required' => 'Wpisz treść wiadomości.',
            'send_mode.required' => 'Wybierz tryb wysyłki.',
            'email_recipients.*.in' => 'Wybierz adres spośród zapisanych przy sprawie.',
            'test_recipient.in' => 'Wybierz dozwolony adres testowy.',
            'certificate_link_days.integer' => 'Podaj liczbę dni ważności linku.',
            'certificate_link_days.min' => 'Link musi być ważny co najmniej 1 dzień.',
            'certificate_link_days.max' => 'Link może być ważny najwyżej '.ClosedTrainingCase::SCHOOL_CERTIFICATE_LINK_MAX_DAYS.' dni.',
        ]);

        $sendMode = $data['send_mode'];
        $isTest = $sendMode === 'test';
        $isInstructorOnly = $sendMode === 'instructor';
        $isScheduledNotice = ($data['email_intent'] ?? 'general') === 'scheduled_notice';
        $isThankYou = ($data['email_intent'] ?? 'general') === 'thank_you';
        $isOnsiteFollowUp = ($data['email_intent'] ?? 'general') === 'onsite_follow_up';
        $notifyInstructor = $request->boolean('notify_instructor');
        $updateWaitingOn = $request->boolean('update_waiting_on');
        $instructorBriefSubject = null;
        $instructorBriefBody = null;
        $suggestedWaitingOn = $this->blankToNull($data['suggested_waiting_on'] ?? null);

        if ($isInstructorOnly || ($notifyInstructor && $sendMode === 'school')) {
            if ($instructorEmail === null) {
                throw ValidationException::withMessages([
                    'notify_instructor' => 'Brak e-maila prowadzącego. Przypisz instruktora z adresem e-mail.',
                ]);
            }
        }

        if ($notifyInstructor && $sendMode === 'school' && ! $isTest && $closedTrainingCase->isLinkedToCourse()) {
            throw ValidationException::withMessages([
                'notify_instructor' => 'Szkolenie jest już zaplanowane. Brief z prośbą o termin nie jest wysyłany.',
            ]);
        }

        if ($notifyInstructor && $sendMode === 'school' && ! $isTest) {
            $instructorBriefSubject = $closedTrainingCase->withCaseReferenceInSubject((string) ($data['instructor_brief_subject'] ?? ''));
            $instructorBriefBody = ClosedTrainingCase::sanitizeSchoolEmailHtml((string) ($data['instructor_brief_body'] ?? ''));
            if (trim((string) ($data['instructor_brief_subject'] ?? '')) === '' || trim(strip_tags($instructorBriefBody)) === '') {
                throw ValidationException::withMessages([
                    'instructor_brief_body' => 'Brief dla prowadzącego jest pusty. Popraw go w polu obok albo odznacz wysyłkę briefu.',
                ]);
            }
        }

        if ($isInstructorOnly) {
            $recipients = [$instructorEmail];
        } elseif ($isTest) {
            $testRecipient = strtolower(trim((string) ($data['test_recipient'] ?? '')));
            if ($testRecipient === '' || ! in_array($testRecipient, $allowedTest, true)) {
                throw ValidationException::withMessages([
                    'test_recipient' => 'Wybierz adres testowy.',
                ]);
            }
            $recipients = [$testRecipient];
        } else {
            if ($allowedSchool === []) {
                return redirect()
                    ->route('closed-training-cases.show', $closedTrainingCase)
                    ->with('error', 'Sprawa nie ma poprawnego adresu e-mail szkoły. Uzupełnij go w danych zapytania.');
            }
            $recipients = array_values(array_unique(array_map(
                static fn (string $email): string => strtolower(trim($email)),
                $data['email_recipients'] ?? []
            )));
            $recipients = array_values(array_intersect($recipients, $allowedSchool));
            if ($recipients === []) {
                throw ValidationException::withMessages([
                    'email_recipients' => 'Zaznacz co najmniej jednego odbiorcę ze szkoły.',
                ]);
            }
        }

        $subject = $closedTrainingCase->withCaseReferenceInSubject($data['email_subject']);
        $linkToken = null;
        $linkDays = null;
        $bodySource = $data['email_body'];
        if ($isThankYou && $sendMode === 'school' && ! $isTest) {
            $linkDays = (int) ($data['certificate_link_days'] ?? ClosedTrainingCase::SCHOOL_CERTIFICATE_LINK_DEFAULT_DAYS);
            $currentToken = $closedTrainingCase->schoolCertificateToken();
            $pending = $closedTrainingCase->hasSchoolCertificateToken()
                && $closedTrainingCase->school_certificate_token_expires_at === null;
            $linkToken = $pending ? $currentToken : bin2hex(random_bytes(32));
            $bodySource = $this->thankYouBodyWithLink($bodySource, $linkToken, $linkDays);
        }
        $body = ClosedTrainingCase::sanitizeSchoolEmailHtml($bodySource);

        if ($body === '' || trim(strip_tags($body)) === '') {
            throw ValidationException::withMessages([
                'email_body' => 'Wpisz treść wiadomości.',
            ]);
        }

        try {
            Mail::to($recipients)->send(new ClosedTrainingCaseSchoolMail($body, $subject));
        } catch (\Throwable $exception) {
            Log::warning('Closed training case school email failed', [
                'case_id' => $closedTrainingCase->id,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->withInput()
                ->with('error', 'Nie udało się wysłać e-maila. Sprawa i historia nie zostały zmienione.');
        }

        if ($linkToken !== null && $linkDays !== null) {
            $closedTrainingCase->forceFill([
                'school_certificate_token' => $linkToken,
                'school_certificate_token_expires_at' => now()->addDays($linkDays),
            ])->save();
        }

        $kind = match (true) {
            $isTest => 'test',
            $isInstructorOnly => 'instructor',
            $isScheduledNotice => 'scheduled_notice',
            $isThankYou && $sendMode === 'school' => 'thank_you',
            $isOnsiteFollowUp && $sendMode === 'school' => 'onsite_follow_up',
            default => 'school',
        };

        $this->cases->recordSchoolEmailSent(
            $closedTrainingCase,
            $request->user(),
            $recipients,
            $subject,
            $body,
            $kind,
        );

        $extraMessages = [];

        if ($notifyInstructor && $sendMode === 'school' && ! $isTest && $instructorEmail !== null && $instructorBriefSubject !== null && $instructorBriefBody !== null) {
            try {
                Mail::to($instructorEmail)->send(new ClosedTrainingCaseSchoolMail($instructorBriefBody, $instructorBriefSubject));
                $this->cases->recordSchoolEmailSent(
                    $closedTrainingCase,
                    $request->user(),
                    [$instructorEmail],
                    $instructorBriefSubject,
                    $instructorBriefBody,
                    'instructor',
                );
                $extraMessages[] = 'Wysłano też bezpieczny brief do prowadzącego ('.$instructorEmail.').';
            } catch (\Throwable $exception) {
                Log::warning('Closed training case instructor notify email failed', [
                    'case_id' => $closedTrainingCase->id,
                    'message' => $exception->getMessage(),
                ]);
                $extraMessages[] = 'E-mail do szkoły wyszedł, ale powiadomienie prowadzącego nie — sprawdź SMTP i wyślij trybem „Tylko do prowadzącego”.';
            }
        }

        if ($isScheduledNotice && $sendMode === 'school') {
            $this->cases->markScheduledAfterSchoolNotice($closedTrainingCase, $request->user());
        }

        if ($updateWaitingOn && ! $isTest && $suggestedWaitingOn !== null) {
            $this->cases->updateWaitingOnAfterEmail($closedTrainingCase, $request->user(), $suggestedWaitingOn);
            $extraMessages[] = 'Zmieniono „czyj ruch” na '.$closedTrainingCase->fresh()->waitingOnLabel().'.';
        }

        $toLabel = implode(', ', $recipients);
        $success = match (true) {
            $isTest => 'Wysłano e-mail testowy do '.$toLabel.'. Status sprawy bez zmian.',
            $isInstructorOnly => 'E-mail został wysłany do prowadzącego ('.$toLabel.').',
            default => 'E-mail został wysłany do '.$toLabel.'.'
                .($isScheduledNotice ? ' Sprawa pozostaje w statusie W toku.' : ''),
        };
        if ($extraMessages !== []) {
            $success .= ' '.implode(' ', $extraMessages);
        }

        return redirect()
            ->route('closed-training-cases.show', $closedTrainingCase)
            ->with('success', $success);
    }

    private function negotiationEmailClosed(ClosedTrainingCase $case): ?RedirectResponse
    {
        if (! $case->isLinkedToCourse()) {
            return null;
        }

        return redirect()
            ->route('closed-training-cases.show', $case)
            ->withFragment('closed-training-case-email')
            ->with('error', 'Szkolenie jest już zaplanowane. Użyj e-maila z terminem do szkoły albo szczegółów dla prowadzącego.');
    }

    /**
     * @return array{training_offer_id: ?int, offer_url: ?string}
     */
    private function inquiryOfferAttributes(Request $request, ClosedTrainingCase $case): array
    {
        if (! $request->exists('training_offer_id')) {
            return [
                'training_offer_id' => $case->training_offer_id,
                'offer_url' => $case->offer_url,
            ];
        }

        $offer = $this->offerAttributesFromRequest($request);
        if ($offer['training_offer_id'] === null) {
            return [
                'training_offer_id' => null,
                'offer_url' => null,
            ];
        }

        if ((int) $offer['training_offer_id'] === (int) $case->training_offer_id) {
            return [
                'training_offer_id' => $case->training_offer_id,
                'offer_url' => $case->offer_url,
            ];
        }

        return [
            'training_offer_id' => $offer['training_offer_id'],
            'offer_url' => $offer['offer_url'],
        ];
    }

    /**
     * @return array{training_offer_id: ?int, offer_url: ?string, offer_title: ?string}
     */
    private function offerAttributesFromRequest(Request $request): array
    {
        $offerId = $this->blankToNull($request->input('training_offer_id'));
        if ($offerId === null) {
            return [
                'training_offer_id' => null,
                'offer_url' => null,
                'offer_title' => null,
            ];
        }

        $offer = TrainingOffer::query()->findOrFail((int) $offerId);
        $base = rtrim((string) config('services.pnedu_frontend_url', 'https://pnedu.pl'), '/');

        return [
            'training_offer_id' => $offer->id,
            'offer_url' => $base.'/szkolenia-rad-pedagogicznych/'.$offer->slug,
            'offer_title' => $offer->title,
        ];
    }

    private function offersForCase(ClosedTrainingCase $case)
    {
        $offers = TrainingOffer::query()->orderBy('title')->get(['id', 'title']);

        if ($case->training_offer_id && ! $offers->contains('id', $case->training_offer_id)) {
            $current = TrainingOffer::withTrashed()->find($case->training_offer_id, ['id', 'title']);
            if ($current) {
                $offers->prepend($current);
            }
        }

        return $offers;
    }

    private function activeUsers()
    {
        return User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function trainerFilter(Request $request): string
    {
        $trainer = trim((string) $request->query('trainer', ''));
        if ($trainer === '' || $trainer === 'none') {
            return $trainer;
        }

        if (! ctype_digit($trainer) || ! Instructor::query()->whereKey((int) $trainer)->exists()) {
            return '';
        }

        return $trainer;
    }

    private function instructorsForSelect(ClosedTrainingCase $case)
    {
        $instructors = Instructor::query()
            ->where('is_active', true)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        if ($case->instructor_id && ! $instructors->contains('id', $case->instructor_id)) {
            $current = Instructor::withTrashed()->find($case->instructor_id);
            if ($current) {
                $instructors->prepend($current);
            }
        }

        return $instructors;
    }

    private function parseNegotiationDate(?string $value, bool $timeKnown, string $field): ?Carbon
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $value = str_replace('T', ' ', $value);

        try {
            if ($timeKnown) {
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
                    $value .= ':00';
                }

                return Carbon::createFromFormat('Y-m-d H:i:s', $value, 'Europe/Warsaw');
            }

            $date = substr($value, 0, 10);

            return Carbon::createFromFormat('Y-m-d H:i:s', $date.' 00:00:00', 'Europe/Warsaw');
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field => $timeKnown
                    ? 'Podaj poprawną datę i godzinę.'
                    : 'Podaj poprawną datę.',
            ]);
        }
    }

    private function normalizeInstitutionType(array $data): array
    {
        if (($data['institution_type'] ?? null) === ClosedTrainingCase::INSTITUTION_OTHER) {
            $detail = trim((string) ($data['institution_type_other'] ?? ''));
            if ($detail === '') {
                throw ValidationException::withMessages([
                    'institution_type_other' => 'Podaj rodzaj placówki.',
                ]);
            }
            $data['institution_type_other'] = $detail;
        } else {
            $data['institution_type_other'] = null;
        }

        return $data;
    }

    private function ensureEventBelongsToCase(ClosedTrainingCase $case, ClosedTrainingCaseEvent $event): void
    {
        if ((int) $event->closed_training_case_id !== (int) $case->id) {
            abort(404);
        }
    }

    /**
     * @return array{0: ?string, 1: string} [sort column or null for default, direction]
     */
    private function resolveListSort(Request $request): array
    {
        $user = $request->user();
        $preferences = is_array($user?->preferences) ? $user->preferences : [];
        $saved = is_array($preferences[self::LIST_SORT_PREFERENCE_KEY] ?? null)
            ? $preferences[self::LIST_SORT_PREFERENCE_KEY]
            : [];

        $requestedSort = $request->query('sort');
        $hasExplicitSort = is_string($requestedSort) && in_array($requestedSort, self::LIST_SORT_COLUMNS, true);

        if ($hasExplicitSort) {
            $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            if ($user) {
                $preferences[self::LIST_SORT_PREFERENCE_KEY] = [
                    'sort' => $requestedSort,
                    'dir' => $dir,
                ];
                $user->preferences = $preferences;
                $user->save();
            }

            return [$requestedSort, $dir];
        }

        $savedSort = $saved['sort'] ?? null;
        if (is_string($savedSort) && in_array($savedSort, self::LIST_SORT_COLUMNS, true)) {
            $dir = ($saved['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

            return [$savedSort, $dir];
        }

        return ['next_action', 'asc'];
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeWww(mixed $value): ?string
    {
        $value = $this->blankToNull(is_string($value) ? $value : null);
        if ($value === null) {
            return null;
        }

        if (! preg_match('#^https?://#i', $value)) {
            $value = 'https://'.$value;
        }

        return $value;
    }

    private function thankYouBodyWithLink(string $body, string $token, int $days): string
    {
        $url = $this->thankYouEmailBuilder->publicUrl($token);
        $body = preg_replace(
            '#https?://[^\s"\'<>]+/szkolenie-zamkniete/zaswiadczenia/[a-f0-9]{64}#i',
            $url,
            $body
        ) ?? $body;
        $body = preg_replace(
            '/Link wygaśnie za \d+ (?:dzień|dni)\. Proszę o pobranie zaświadczeń przed tym terminem\./u',
            ClosedTrainingCase::schoolCertificateExpirySentence($days),
            $body
        ) ?? $body;

        return preg_replace(
            '/Link jest ważny do \d{2}\.\d{2}\.\d{4} r\. Po tej dacie albo po unieważnieniu na karcie sprawy przestanie działać\./u',
            ClosedTrainingCase::schoolCertificateValidUntilSentence($days),
            $body
        ) ?? $body;
    }
}
