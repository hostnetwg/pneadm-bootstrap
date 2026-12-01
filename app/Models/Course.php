<?php

namespace App\Models;

use App\Support\CourseCalendarEventBuilder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    public const POST_END_RULE_DURATION = 'duration';

    public const POST_END_RULE_UNLIMITED = 'unlimited';

    public const GOOGLE_CALENDAR_SYNC_PENDING = 'pending';

    public const GOOGLE_CALENDAR_SYNC_SYNCED = 'synced';

    public const GOOGLE_CALENDAR_SYNC_ERROR = 'error';

    public const GOOGLE_CALENDAR_SYNC_SKIPPED = 'skipped';

    public const CERTIFICATE_REGISTRATION_SURVEY_BUTTON = 'button';

    public const CERTIFICATE_REGISTRATION_SURVEY_REDIRECT = 'redirect';

    protected $fillable = [
        'title',
        'description',
        'offer_description_html',
        'offer_summary',
        'start_date',
        'end_date',
        'issue_date_certyficates',
        'is_paid', // 1/0
        'type', // online/offline
        'category', // open/closed
        'instructor_id',
        'training_offer_id',
        'closed_training_case_id',
        'image',
        'is_active',
        'certificate_format',
        'certificate_template_id',
        'certificate_download_status',
        'certificate_registration_open',
        'certificate_registration_starts_at',
        'certificate_registration_ends_at',
        'certificate_registration_token',
        'certificate_registration_collect_birth_data',
        'certificate_registration_birth_data_required',
        'certificate_registration_survey_prompt',
        'certificate_registration_survey_mode',
        'certificate_registration_survey_link_id',
        'recording_enrollment_open',
        'recording_enrollment_ends_at',
        'recording_enrollment_token',
        'next_participant_order',
        'access_duration_days',
        'access_notes',
        'post_end_access_duration_value',
        'post_end_access_duration_unit',
        'post_end_access_rule',
        'notatki',
        'id_old',
        'source_id_old',
        'show_on_pnedu',
        'registration_closed_at',
        'registration_successor_course_id',
        'registration_closed_message',
        'sendy_suppression_list_id',
        'google_calendar_event_id',
        'google_calendar_html_link',
        'google_calendar_sync_status',
        'google_calendar_synced_at',
        'google_calendar_sync_error',
    ];

    protected $casts = [
        'is_paid' => 'boolean', // ✅ Konwersja na boolean dla poprawnego odczytu
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'issue_date_certyficates' => 'date',
        'is_active' => 'boolean',
        'show_on_pnedu' => 'boolean',
        'registration_closed_at' => 'datetime',
        'registration_successor_course_id' => 'integer',
        'certificate_registration_open' => 'boolean',
        'certificate_registration_starts_at' => 'datetime',
        'certificate_registration_ends_at' => 'datetime',
        'certificate_registration_collect_birth_data' => 'boolean',
        'certificate_registration_birth_data_required' => 'boolean',
        'certificate_registration_survey_prompt' => 'boolean',
        'certificate_registration_survey_link_id' => 'integer',
        'recording_enrollment_open' => 'boolean',
        'recording_enrollment_ends_at' => 'datetime',
        'next_participant_order' => 'integer',
        'post_end_access_duration_value' => 'integer',
        'google_calendar_synced_at' => 'datetime',
    ];

    public function googleCalendarSyncStatusLabel(): string
    {
        return match ($this->google_calendar_sync_status) {
            self::GOOGLE_CALENDAR_SYNC_SYNCED => 'W kalendarzu zespołu',
            self::GOOGLE_CALENDAR_SYNC_ERROR => 'Błąd synchronizacji',
            self::GOOGLE_CALENDAR_SYNC_SKIPPED => 'Pominięto',
            default => 'Oczekuje na synchronizację',
        };
    }

    public function googleCalendarSyncBadgeClass(): string
    {
        return match ($this->google_calendar_sync_status) {
            self::GOOGLE_CALENDAR_SYNC_SYNCED => 'bg-success',
            self::GOOGLE_CALENDAR_SYNC_ERROR => 'bg-danger',
            self::GOOGLE_CALENDAR_SYNC_SKIPPED => 'bg-secondary',
            default => 'bg-warning text-dark',
        };
    }

    public function googleCalendarSyncListIconClass(): string
    {
        return match ($this->google_calendar_sync_status) {
            self::GOOGLE_CALENDAR_SYNC_SYNCED => 'fas fa-check-circle text-success',
            self::GOOGLE_CALENDAR_SYNC_ERROR => 'fas fa-exclamation-circle text-danger',
            self::GOOGLE_CALENDAR_SYNC_SKIPPED => 'fas fa-minus-circle text-secondary',
            default => 'fas fa-clock text-warning',
        };
    }

    public function googleCalendarSyncListTooltip(bool $syncActive = true): string
    {
        $label = $this->googleCalendarSyncStatusLabel();

        if ($this->google_calendar_sync_status === self::GOOGLE_CALENDAR_SYNC_ERROR && $this->google_calendar_sync_error) {
            $label .= ': '.$this->google_calendar_sync_error;
        }

        if (! $syncActive) {
            return 'Sync kalendarza zespołu wyłączony. Status: '.$label;
        }

        return 'Kalendarz zespołu (API): '.$label.'. Kliknij, aby synchronizować.';
    }

    /**
     * Relacja 1:1 – kurs ma jedną lokalizację (jeśli stacjonarny)
     */
    public function location()
    {
        return $this->hasOne(CourseLocation::class, 'course_id');
    }

    /**
     * Relacja 1:1 – kurs ma szczegóły dostępowe (jeśli online)
     */
    public function onlineDetails()
    {
        return $this->hasOne(CourseOnlineDetails::class, 'course_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }

    public function trainingOffer()
    {
        return $this->belongsTo(TrainingOffer::class, 'training_offer_id');
    }

    public function closedTrainingCase()
    {
        return $this->belongsTo(ClosedTrainingCase::class, 'closed_training_case_id');
    }

    /**
     * Relacja Many-to-Many - kurs może należeć do wielu serii
     * Sortowane po order_in_series w tabeli pivot
     */
    public function series()
    {
        return $this->belongsToMany(CourseSeries::class, 'course_series_course', 'course_id', 'course_series_id')
            ->withPivot('order_in_series')
            ->withTimestamps()
            ->orderByPivot('order_in_series');
    }

    public function participants()
    {
        return $this->hasMany(Participant::class);
    }

    public function registrationSuccessor()
    {
        return $this->belongsTo(self::class, 'registration_successor_course_id');
    }

    public function hasClosedRegistration(): bool
    {
        return $this->registration_closed_at !== null;
    }

    public function registrationClosedMessage(): string
    {
        $message = trim((string) ($this->registration_closed_message ?? ''));

        return $message !== ''
            ? $message
            : 'Na ten termin nie ma już wolnych miejsc.';
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * Relacja do ankiet
     */
    public function surveys()
    {
        return $this->hasMany(Survey::class);
    }

    /**
     * Relacja do szablonu certyfikatu
     */
    public function certificateTemplate()
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    /**
     * Cykl życia kursu na potrzeby UI (dropdown wyboru szkolenia w form-orders).
     * Zwraca jedną z wartości:
     *  - upcoming  → start_date > now
     *  - ongoing   → start_date <= now AND end_date is not null AND end_date >= now
     *  - archived  → end_date < now LUB (end_date is null AND start_date < now)
     *  - unknown   → brak start_date
     */
    public function getLifecycleStatus(?\DateTimeInterface $now = null): string
    {
        if (! $this->start_date) {
            return 'unknown';
        }

        $now = $now ? \Carbon\Carbon::instance($now) : now();
        $start = \Carbon\Carbon::parse($this->start_date);
        $end = $this->end_date ? \Carbon\Carbon::parse($this->end_date) : null;

        if ($start->greaterThan($now)) {
            return 'upcoming';
        }

        if ($end && $end->greaterThanOrEqualTo($now)) {
            return 'ongoing';
        }

        return 'archived';
    }

    /**
     * Filtrowanie kursów w selectach TomSelect (adm).
     *
     * - #50 → wyłącznie courses.id = 50
     * - 50 (same cyfry) → id = 50 lub id_old = '50' (bez LIKE w tytule)
     * - tekst → tytuł lub id_old (LIKE)
     */
    public function scopeWhereMatchesAdminSelectSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        if (preg_match('/^#(\d+)$/', $term, $hashMatch)) {
            return $query->where('id', (int) $hashMatch[1]);
        }

        if (ctype_digit($term)) {
            return $query->where(function ($w) use ($term) {
                $w->where('id', (int) $term)
                    ->orWhere('id_old', $term);
            });
        }

        $like = '%'.$term.'%';

        return $query->where(function ($w) use ($like) {
            $w->where('title', 'LIKE', $like)
                ->orWhere('id_old', 'LIKE', $like);
        });
    }

    /**
     * Relacja do wariantów cenowych
     */
    public function priceVariants()
    {
        return $this->hasMany(CoursePriceVariant::class);
    }

    public function hasEnded(): bool
    {
        return $this->end_date !== null && $this->end_date->isPast();
    }

    /**
     * Relacja do aktywnych wariantów cenowych
     */
    public function activePriceVariants()
    {
        return $this->hasMany(CoursePriceVariant::class)->where('is_active', true);
    }

    /**
     * Relacja do nagrań wideo
     */
    public function videos()
    {
        return $this->hasMany(CourseVideo::class)->orderBy('order');
    }

    /**
     * Linki gościnne do nagrania, jeden na szkołę.
     */
    public function recordingShareLinks()
    {
        return $this->hasMany(CourseRecordingShareLink::class)->orderByDesc('id');
    }

    /**
     * Linki do materiałów (np. udostępnione pliki na Dysku Google).
     */
    public function fileLinks()
    {
        return $this->hasMany(CourseFileLink::class)->orderBy('order');
    }

    /**
     * Linki do zewnętrznych ankiet (np. Google Forms, Microsoft Forms, Typeform).
     */
    public function surveyLinks()
    {
        return $this->hasMany(CourseSurveyLink::class)->orderBy('order');
    }

    public function certificateRegistrationSurveyLink()
    {
        return $this->belongsTo(CourseSurveyLink::class, 'certificate_registration_survey_link_id');
    }

    /**
     * Ustawia prośbę o ankietę po formularzu rejestracji zaświadczenia.
     * Ankieta musi należeć do tego szkolenia. Zwraca komunikat błędu albo null.
     */
    public function assignCertificateRegistrationSurvey(bool $registrationOpen, bool $prompt, ?int $linkId, string $mode): ?string
    {
        $link = null;
        if ($linkId) {
            $link = CourseSurveyLink::query()->where('course_id', $this->id)->whereKey($linkId)->first();
        }

        if ($registrationOpen && $prompt && $link === null) {
            return 'Wybierz ankietę tego szkolenia. Jeśli na szkoleniu nie ma ankiety, najpierw ją dodaj.';
        }

        $this->certificate_registration_survey_prompt = $registrationOpen && $prompt && $link !== null;
        $this->certificate_registration_survey_mode = $mode === self::CERTIFICATE_REGISTRATION_SURVEY_REDIRECT
            ? self::CERTIFICATE_REGISTRATION_SURVEY_REDIRECT
            : self::CERTIFICATE_REGISTRATION_SURVEY_BUTTON;
        $this->certificate_registration_survey_link_id = $link?->id;

        return null;
    }

    /**
     * Dane ankiety do pokazania uczestnikowi po rejestracji.
     * Null, gdy prośba jest wyłączona albo wybrana ankieta nie jest teraz dostępna.
     *
     * @return array{mode: string, token: string, title: string, native: bool, anonymous: bool}|null
     */
    public function certificateRegistrationSurveyOffer(): ?array
    {
        if (! $this->certificate_registration_survey_prompt) {
            return null;
        }

        $link = $this->certificateRegistrationSurveyLink;
        if (! $link instanceof CourseSurveyLink || (int) $link->course_id !== (int) $this->id || ! $link->isAvailableNow()) {
            return null;
        }

        $token = strtolower(trim((string) $link->public_token));
        if ($token === '') {
            return null;
        }

        $title = trim((string) ($link->title ?? ''));

        return [
            'mode' => $this->certificate_registration_survey_mode === self::CERTIFICATE_REGISTRATION_SURVEY_REDIRECT
                ? self::CERTIFICATE_REGISTRATION_SURVEY_REDIRECT
                : self::CERTIFICATE_REGISTRATION_SURVEY_BUTTON,
            'token' => $token,
            'title' => $title !== '' ? $title : 'Ankieta',
            'native' => $link->isNative(),
            'anonymous' => (bool) $link->is_anonymous,
        ];
    }

    /**
     * Czy rejestracja zaświadczenia jest włączona (bez sprawdzania okna czasowego).
     * Dla abonentów kursów online z aktywnym dostępem.
     */
    public function isCertificateRegistrationOpenForExtendedAccess(): bool
    {
        if (! $this->certificate_registration_open) {
            return false;
        }

        return trim((string) ($this->certificate_registration_token ?? '')) !== '';
    }

    /**
     * Czy publiczny formularz rejestracji zaświadczenia jest włączony i w oknie czasowym od–do.
     */
    public function isCertificateRegistrationActiveNow(?\DateTimeInterface $now = null): bool
    {
        if (! $this->certificate_registration_open) {
            return false;
        }

        if (trim((string) ($this->certificate_registration_token ?? '')) === '') {
            return false;
        }

        $now = $now ? \Carbon\Carbon::instance($now) : now();

        if ($this->certificate_registration_starts_at && $now->lt($this->certificate_registration_starts_at)) {
            return false;
        }

        if ($this->certificate_registration_ends_at && $now->gt($this->certificate_registration_ends_at)) {
            return false;
        }

        return true;
    }

    /**
     * Pozycja faktury trenera przypisana do tego szkolenia (rozliczenie wypłaty).
     */
    public function instructorInvoiceItems()
    {
        return $this->hasMany(InstructorInvoiceItem::class, 'course_id');
    }

    public function instructorSettlementItem()
    {
        return $this->hasOne(InstructorInvoiceItem::class, 'course_id')->latestOfMany();
    }

    /**
     * Notatka operacyjna o prowadzącym to szkolenie.
     * Osobna od pola courses.notatki (notatki techniczne na karcie szkolenia).
     */
    public function instructorNote()
    {
        return $this->hasOne(CourseInstructorNote::class, 'course_id');
    }

    /**
     * Publiczny URL formularza rejestracji zaświadczenia na pnedu.pl (lub null).
     */
    public function certificateRegistrationPublicUrl(): ?string
    {
        $token = trim((string) ($this->certificate_registration_token ?? ''));
        if ($token === '') {
            return null;
        }

        $base = rtrim((string) config('services.pnedu_frontend_url', ''), '/');
        if ($base === '') {
            return null;
        }

        return $base.'/certificate-registration/'.$token;
    }

    /**
     * Czy publiczny formularz dopisania do nagrania jest włączony i jeszcze w terminie.
     * Termin liczy się też z okna dostępu do nagrania (ta sama data wygaśnięcia co przy rejestracji zaświadczenia).
     */
    public function isRecordingEnrollmentActiveNow(?\DateTimeInterface $now = null): bool
    {
        if (! $this->recording_enrollment_open) {
            return false;
        }

        if (trim((string) ($this->recording_enrollment_token ?? '')) === '') {
            return false;
        }

        $now = $now ? \Carbon\Carbon::parse($now) : now();

        if ($this->recording_enrollment_ends_at && $now->gt($this->recording_enrollment_ends_at)) {
            return false;
        }

        return ! $this->recordingAccessWindowHasEnded($now);
    }

    public function recordingEnrollmentInactiveMessage(?\DateTimeInterface $now = null): string
    {
        if (! $this->recording_enrollment_open) {
            return 'Dopisywanie do nagrania jest wyłączone.';
        }

        if (trim((string) ($this->recording_enrollment_token ?? '')) === '') {
            return 'Dopisywanie do nagrania nie jest skonfigurowane dla tego szkolenia.';
        }

        $now = $now ? \Carbon\Carbon::parse($now) : now();

        if ($this->recording_enrollment_ends_at && $now->gt($this->recording_enrollment_ends_at)) {
            return 'Termin dopisania do nagrania już minął.';
        }

        if ($this->recordingAccessWindowHasEnded($now)) {
            return 'Dostęp do nagrania tego szkolenia już się skończył.';
        }

        return 'Dopisywanie do nagrania jest wyłączone.';
    }

    public function recordingAccessWindowHasEnded(?\DateTimeInterface $now = null): bool
    {
        $expires = app(\App\Services\ParticipantAccessExpiryService::class)
            ->defaultExpiresAtFromCourseEnd($this);

        if ($expires === null) {
            return false;
        }

        $now = $now ? \Carbon\Carbon::parse($now) : now();

        return $expires->lte($now);
    }

    /**
     * Publiczny URL formularza dopisania do nagrania na pnedu.pl (lub null).
     */
    public function recordingEnrollmentPublicUrl(): ?string
    {
        $token = trim((string) ($this->recording_enrollment_token ?? ''));
        if ($token === '') {
            return null;
        }

        $base = rtrim((string) config('services.pnedu_frontend_url', ''), '/');
        if ($base === '') {
            return null;
        }

        return $base.'/dostep-do-szkolenia/'.$token;
    }

    /**
     * Tytuł szkolenia bez HTML i &nbsp; — do tematów/treści e-maili i UI tekstowego.
     */
    public function plainTitle(string $fallback = 'szkolenie'): string
    {
        $plain = trim(str_replace(
            ['&nbsp;', "\xc2\xa0"],
            ' ',
            strip_tags(html_entity_decode((string) ($this->title ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
        ));
        $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? $plain);

        return $plain !== '' ? $plain : $fallback;
    }

    /**
     * Nagłówek notatki o instruktorze: SZKOLENIE: tytuł (data),
     * a dla szkolenia zamkniętego SZKOLENIE RP: tytuł (data).
     */
    public function instructorNoteHeader(): string
    {
        $label = $this->category === 'closed' ? 'SZKOLENIE RP' : 'SZKOLENIE';
        $date = $this->start_date ? $this->start_date->format('d.m.Y') : 'brak daty';

        return $label.': '.$this->plainTitle().' ('.$date.') ';
    }

    /**
     * URL do dodania szkolenia w Google Calendar (link TEMPLATE — bez OAuth).
     */
    public function googleCalendarUrl(): ?string
    {
        if (! $this->start_date) {
            return null;
        }

        $builder = CourseCalendarEventBuilder::for($this);

        $params = [
            'action' => 'TEMPLATE',
            'text' => $builder->title(),
            'dates' => $builder->templateDatesString(),
            'details' => $builder->description(),
            'ctz' => (string) config('services.google_calendar.timezone', 'Europe/Warsaw'),
        ];

        $location = $builder->location();
        if ($location !== null) {
            $params['location'] = $location;
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
