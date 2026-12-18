<?php

namespace App\Http\Controllers;

use App\Mail\InstructorTrainingLinksMail;
use App\Models\CertificateTemplate;
use App\Models\ClosedTrainingCase;
use App\Models\Course;
use App\Models\CourseLocation;
use App\Models\CourseOnlineDetails;
use App\Models\CourseSeries;
use App\Models\FormOrder;
use App\Models\Instructor;
use App\Models\PaymentDisplayOption;
use App\Models\TrainingOffer;
use App\Services\ClickMeetingCourseCreateService;
use App\Services\ClickMeetingCourseRoomUrlSyncService;
use App\Services\ClickMeetingService;
use App\Services\ClosedTrainingCaseService;
use App\Services\CourseFormOrderBillingService;
use App\Services\CourseFunnelStatsService;
use App\Services\CourseGoogleCalendarSyncService;
use App\Services\GoogleCalendarClientFactory;
use App\Services\GuestLiveLinkService;
use App\Support\CourseInstructorLinksEmailBody;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CoursesController extends Controller
{
    /**
     * Wyświetlanie listy kursów
     */
    public function index(Request $request)
    {
        $query = Course::query();

        // Pobieranie listy instruktorów do widoku
        $instructors = Instructor::orderBy('last_name')->get();

        // Pobieranie listy serii do widoku
        $series = CourseSeries::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        // Pobieranie opcji dla source_id_old
        $sourceIdOldOptions = Course::whereNotNull('source_id_old')
            ->where('source_id_old', '!=', '')
            ->distinct()
            ->orderBy('source_id_old')
            ->pluck('source_id_old');

        // Pobieranie wartości filtra "date_filter"
        $dateFilter = $request->query('date_filter', 'upcoming');

        // Pobieranie opcji paginacji
        $perPage = $request->query('per_page', 10);
        $isAll = false;
        if ($perPage === 'all') {
            $perPage = 1000; // Limit dla "all"
            $isAll = true;
        } else {
            $perPage = (int) $perPage;
        }

        // Pobieranie wartości filtrów
        $filters = [
            'is_paid' => $request->input('is_paid'),
            'type' => $request->input('type'),
            'category' => $request->input('category'),
            'is_active' => $request->input('is_active'),
            'date_filter' => $dateFilter,
            'instructor_id' => $request->input('instructor_id'),
            'source_id_old' => $request->input('source_id_old'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'per_page' => $request->input('per_page', 10),
        ];

        // Filtracja według serii (relacja many-to-many) - użycie join dla lepszej wydajności
        if ($request->filled('course_series_id')) {
            $seriesId = $request->input('course_series_id');
            $query->join('course_series_course', 'courses.id', '=', 'course_series_course.course_id')
                ->where('course_series_course.course_series_id', $seriesId)
                ->select('courses.*') // Wybierz tylko kolumny z tabeli courses, aby uniknąć konfliktów
                ->distinct(); // Unikaj duplikatów jeśli kurs jest w wielu seriach
        }

        // Określenie domyślnego sortowania
        $sortColumn = $request->query('sort', 'start_date');
        $sortDirection = $request->query('direction', ($dateFilter === 'upcoming' ? 'asc' : 'desc'));

        // Filtracja kursów według daty
        if ($dateFilter === 'upcoming') {
            $query->where('end_date', '>=', now());
        } elseif ($dateFilter === 'past') {
            $query->where('end_date', '<', now());
        }

        // Filtracja według zakresu dat
        if ($request->filled('date_from')) {
            $dateFrom = $request->input('date_from').' 00:00:00';
            $query->where('start_date', '>=', $dateFrom);
        }

        if ($request->filled('date_to')) {
            $dateTo = $request->input('date_to').' 23:59:59';
            $query->where('end_date', '<=', $dateTo);
        }

        // Filtracja według pozostałych pól
        foreach ($filters as $key => $value) {
            if (! is_null($value) && $value !== '' && ! in_array($key, ['date_filter', 'date_from', 'date_to', 'per_page'])) { // Pomijamy filtry dat i paginacji, bo już są przetwarzane powyżej
                $query->where($key, $value);
            }
        }

        // Obsługa wyszukiwania
        if ($request->filled('search')) {
            $searchTerm = $request->get('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'LIKE', "%{$searchTerm}%")
                    ->orWhereHas('instructor', function ($instructorQuery) use ($searchTerm) {
                        $instructorQuery->where('first_name', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('last_name', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('title', 'LIKE', "%{$searchTerm}%");
                    })
                    ->orWhereHas('location', function ($locationQuery) use ($searchTerm) {
                        $locationQuery->where('location_name', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('address', 'LIKE', "%{$searchTerm}%")
                            ->orWhere('post_office', 'LIKE', "%{$searchTerm}%");
                    })
                    ->orWhereHas('onlineDetails', function ($onlineQuery) use ($searchTerm) {
                        $onlineQuery->where('platform', 'LIKE', "%{$searchTerm}%");
                    });
            });
        }

        // Liczenie rekordów przed paginacją
        $filteredCount = $query->count();

        // Liczenie wszystkich rekordów w bazie (bez filtrów)
        $totalCount = Course::count();

        // Pobranie wyników z dynamicznym sortowaniem i paginacją
        // Ograniczony eager loading - dla "all" jeszcze bardziej ograniczony
        $eagerLoads = [
            'instructor:id,first_name,last_name,title',
            'location:id,course_id,location_name,address,postal_code,post_office',
            'onlineDetails:id,course_id,platform,meeting_link,clickmeeting_event_id,clickmeeting_join_enabled,embed_on_pnedu',
            'closedTrainingCase:id,status,institution,topic',
        ];

        if (auth()->user()?->isSuperAdmin()) {
            $eagerLoads[] = 'instructorNote:id,course_id,body';
            $eagerLoads['instructorSettlementItem.instructorInvoice'] = function ($query) {
                $query->select(
                    'id',
                    'instructor_id',
                    'settlement_type',
                    'invoice_number',
                    'ksef_number',
                    'invoice_date',
                    'payment_status',
                    'paid_at'
                );
            };
        }

        // Dla większych zbiorów danych, ograniczamy relacje które są używane tylko do liczenia
        if (! $isAll || $filteredCount < 300) {
            $eagerLoads['surveys'] = function ($query) {
                $query->orderBy('id', 'desc')->limit(1)->select('id', 'course_id');
            };
            $eagerLoads['videos'] = function ($query) {
                $query->select('id', 'course_id', 'video_url', 'platform', 'title', 'order')->orderBy('order');
            };
            $eagerLoads['fileLinks'] = function ($query) {
                $query->select('id', 'course_id', 'url', 'title', 'order')->orderBy('order');
            };
            $eagerLoads['surveyLinks'] = function ($query) {
                $query->select('id', 'course_id', 'url', 'title', 'provider', 'is_active', 'opens_at', 'closes_at', 'order')->orderBy('order');
            };
            $eagerLoads['priceVariants'] = function ($query) {
                $query->where('is_active', true)->select('id', 'course_id', 'name', 'price', 'is_active', 'is_promotion', 'promotion_price', 'promotion_type', 'promotion_start', 'promotion_end');
            };
        }

        $courses = $query->with($eagerLoads)
            ->withCount([
                'participants',
                'certificates',
                'participants as participants_complete_count' => function ($q) {
                    $q->whereNotNull('first_name')
                        ->where('first_name', '!=', '')
                        ->whereNotNull('last_name')
                        ->where('last_name', '!=', '')
                        ->whereNotNull('birth_date')
                        ->whereNotNull('birth_place')
                        ->where('birth_place', '!=', '');
                },
            ])
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->appends($filters + ['sort' => $sortColumn, 'direction' => $sortDirection]);

        // Dla większych zbiorów, doładuj tylko media/linki (bez pełnej listy participants)
        if ($isAll && $filteredCount >= 300) {
            $courses->getCollection()->load(['surveys' => function ($query) {
                $query->orderBy('id', 'desc')->limit(1)->select('id', 'course_id');
            }]);
            $courses->getCollection()->load(['videos' => function ($query) {
                $query->select('id', 'course_id', 'video_url', 'platform', 'title', 'order')->orderBy('order');
            }]);
            $courses->getCollection()->load(['fileLinks' => function ($query) {
                $query->select('id', 'course_id', 'url', 'title', 'order')->orderBy('order');
            }]);
            $courses->getCollection()->load(['surveyLinks' => function ($query) {
                $query->select('id', 'course_id', 'url', 'title', 'provider', 'is_active', 'opens_at', 'closes_at', 'order')->orderBy('order');
            }]);
            $courses->getCollection()->load(['priceVariants' => function ($query) {
                $query->where('is_active', true)->select('id', 'course_id', 'name', 'price', 'is_active', 'is_promotion', 'promotion_price', 'promotion_type', 'promotion_start', 'promotion_end');
            }]);
        }

        // U / FV / Lejek / billing zamkniętych — AJAX GET /courses/index-stats (po pierwszym HTML).
        $funnelStatsDays = app(CourseFunnelStatsService::class)->defaultStatsDays();

        $googleCalendarEnabled = (bool) config('services.google_calendar.enabled', false);
        $googleCalendarConfigured = app(GoogleCalendarClientFactory::class)->isConfigured();
        $googleCalendarSyncActive = $googleCalendarEnabled && $googleCalendarConfigured;

        return view('courses.index', compact(
            'courses',
            'instructors',
            'series',
            'sourceIdOldOptions',
            'filters',
            'filteredCount',
            'totalCount',
            'googleCalendarSyncActive',
            'funnelStatsDays',
        ));
    }

    /**
     * JSON HTML-ów dla kolumn U/FV, Lejek oraz badge rozliczenia zamkniętych (ładowane po liście).
     * Live przy każdym wejściu — bez cache.
     */
    public function indexStats(Request $request)
    {
        set_time_limit(120);

        $ids = $request->input('ids', []);
        if (is_string($ids)) {
            $ids = preg_split('/\s*,\s*/', $ids, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $ids),
            fn (int $id) => $id > 0
        )));

        if (count($ids) > 1000) {
            $ids = array_slice($ids, 0, 1000);
        }

        $funnelStatsService = app(CourseFunnelStatsService::class);
        $funnelStatsDays = $funnelStatsService->defaultStatsDays();

        if ($ids === []) {
            return response()->json([
                'funnel_stats_days' => $funnelStatsDays,
                'courses' => (object) [],
            ]);
        }

        $courses = Course::query()
            ->whereIn('id', $ids)
            ->get(['id', 'category', 'is_paid'])
            ->keyBy('id');

        $operational = app(\App\Services\FormOrderOperationalStatusService::class);
        $needsProvisioningStats = $operational->needsProvisioningStatsByCourseIds($ids);
        $needsInvoiceStats = $operational->needsInvoiceStatsByCourseIds($ids);

        $closedPaidIds = $courses
            ->filter(fn (Course $c) => $c->category === 'closed' && $c->is_paid)
            ->pluck('id')
            ->all();
        $billingByCourseId = CourseFormOrderBillingService::billingSummaryByCourseIds($closedPaidIds);
        $uninvoicedOrderIdByCourseId = CourseFormOrderBillingService::firstUninvoicedOrderIdByCourseIds($closedPaidIds);
        $firstInvoiceNumberByCourseId = CourseFormOrderBillingService::firstInvoiceNumberByCourseIds($closedPaidIds);

        $funnelStats = $funnelStatsService->statsForCourses($ids, ordersAllTime: true);
        $campaignCounts = $funnelStatsService->campaignCountsForCourses($ids);

        $payload = [];
        foreach ($ids as $courseId) {
            $course = $courses->get($courseId);
            if (! $course) {
                continue;
            }

            $ordersNeedingParticipants = (int) ($needsProvisioningStats['counts'][$courseId] ?? 0);
            $latestNeedsProvisioningOrderId = $needsProvisioningStats['latest_ids'][$courseId] ?? null;
            $ordersNeedingInvoice = (int) ($needsInvoiceStats['counts'][$courseId] ?? 0);
            $latestNeedsInvoiceOrderId = $needsInvoiceStats['latest_ids'][$courseId] ?? null;

            $summary = $billingByCourseId[$courseId] ?? null;
            $closedBillingStatus = $summary['status'] ?? (
                ($course->category === 'closed' && $course->is_paid)
                    ? CourseFormOrderBillingService::STATUS_NO_ORDERS
                    : CourseFormOrderBillingService::STATUS_NOT_APPLICABLE
            );

            $fs = array_merge($funnelStats[$courseId] ?? [
                'views_course_show' => 0,
                'views_order_form' => 0,
                'orders_submitted' => 0,
                'orders_invoiced' => 0,
                'orders_paid' => 0,
                'cr_show_to_order' => null,
                'cr_form_to_order' => null,
                'cr_show_to_invoiced' => null,
            ], [
                'campaigns_count' => $campaignCounts[$courseId] ?? 0,
            ]);

            $payload[$courseId] = [
                'operational_html' => view('courses.partials.index-operational-badges', [
                    'courseId' => $courseId,
                    'ordersNeedingParticipants' => $ordersNeedingParticipants,
                    'latestNeedsProvisioningOrderId' => $latestNeedsProvisioningOrderId,
                    'ordersNeedingInvoice' => $ordersNeedingInvoice,
                    'latestNeedsInvoiceOrderId' => $latestNeedsInvoiceOrderId,
                ])->render(),
                'funnel_html' => view('courses.partials.index-funnel-cell', [
                    'courseId' => $courseId,
                    'fs' => $fs,
                    'funnelStatsDays' => $funnelStatsDays,
                ])->render(),
                'billing_html' => ($course->category === 'closed' && $course->is_paid)
                    ? view('courses.partials.index-closed-billing-badge', [
                        'courseId' => $courseId,
                        'closedBillingStatus' => $closedBillingStatus,
                        'closedBillingOrdersTotal' => (int) ($summary['orders_total'] ?? 0),
                        'closedBillingOrdersInvoiced' => (int) ($summary['orders_invoiced'] ?? 0),
                        'closedBillingUninvoicedOrderId' => $uninvoicedOrderIdByCourseId[$courseId] ?? null,
                        'closedBillingFirstInvoiceNumber' => $firstInvoiceNumberByCourseId[$courseId] ?? null,
                    ])->render()
                    : '',
            ];
        }

        return response()->json([
            'funnel_stats_days' => $funnelStatsDays,
            'courses' => $payload,
        ]);
    }

    /**
     * Generowanie PDF z listą kursów
     */
    public function generatePdf(Request $request)
    {
        try {
            // Zwiększenie limitu czasu dla tej operacji
            set_time_limit(120); // 2 minuty
            \Log::info('PDF - START: generatePdf wywołana');
            $query = Course::query();

            // Filtrowanie tylko aktywnych szkoleń
            $query->where('is_active', 1);

            // Pobieranie wartości filtra "date_filter"
            $dateFilter = $request->query('date_filter', 'upcoming');

            // Pobieranie wartości filtrów
            $filters = [
                'is_paid' => $request->input('is_paid'),
                'type' => $request->input('type'),
                'category' => $request->input('category'),
                'is_active' => $request->input('is_active'),
                'date_filter' => $dateFilter,
                'instructor_id' => $request->input('instructor_id'),
                'date_from' => $request->input('date_from'),
                'date_to' => $request->input('date_to'),
            ];

            // Określenie domyślnego sortowania
            $sortColumn = $request->query('sort', 'start_date');
            $sortDirection = $request->query('direction', ($dateFilter === 'upcoming' ? 'asc' : 'desc'));

            // Filtracja kursów według daty
            if ($dateFilter === 'upcoming') {
                $query->where('end_date', '>=', now());
            } elseif ($dateFilter === 'past') {
                $query->where('end_date', '<', now());
            }

            // Filtracja według zakresu dat
            if ($request->filled('date_from')) {
                $dateFrom = $request->input('date_from').' 00:00:00';
                $query->where('start_date', '>=', $dateFrom);
            }

            if ($request->filled('date_to')) {
                $dateTo = $request->input('date_to').' 23:59:59';
                $query->where('end_date', '<=', $dateTo);
            }

            // Filtracja według pozostałych pól
            foreach ($filters as $key => $value) {
                if (! is_null($value) && $value !== '' && ! in_array($key, ['date_filter', 'date_from', 'date_to'])) {
                    $query->where($key, $value);
                }
            }

            // Obsługa wyszukiwania
            if ($request->filled('search')) {
                $searchTerm = $request->get('search');
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('title', 'LIKE', "%{$searchTerm}%")
                        ->orWhereHas('instructor', function ($instructorQuery) use ($searchTerm) {
                            $instructorQuery->where('first_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('last_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('title', 'LIKE', "%{$searchTerm}%");
                        })
                        ->orWhereHas('location', function ($locationQuery) use ($searchTerm) {
                            $locationQuery->where('location_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('address', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('post_office', 'LIKE', "%{$searchTerm}%");
                        })
                        ->orWhereHas('onlineDetails', function ($onlineQuery) use ($searchTerm) {
                            $onlineQuery->where('platform', 'LIKE', "%{$searchTerm}%");
                        });
                });
            }

            // Sprawdzenie liczby kursów przed generowaniem PDF
            \Log::info('PDF - Sprawdzanie liczby kursów...');
            $totalCourses = $query->count();
            \Log::info("PDF - Liczba kursów: {$totalCourses}");

            if ($totalCourses === 0) {
                \Log::info('PDF - BŁĄD: Brak kursów');

                return redirect()->route('courses.index')->with('error', 'Brak szkoleń spełniających kryteria filtrowania.');
            }

            // Prosta walidacja - jeśli za dużo kursów, blokuj
            if ($totalCourses > 1000) {
                \Log::info("PDF - BLOKADA: Za dużo kursów ({$totalCourses})");

                return redirect()->route('courses.index')->with('error',
                    '<strong><i class="fas fa-exclamation-triangle me-2"></i>Zbyt duża liczba szkoleń do przetworzenia!</strong><br><br>'.
                    '<div class="mt-2">'.
                    '📊 <strong>Liczba szkoleń:</strong> '.$totalCourses.'<br>'.
                    '⚠️ <strong>Limit:</strong> maksymalnie 1000 szkoleń<br><br>'.
                    '<strong>Rozwiązanie:</strong> Proszę zastosować bardziej szczegółowe filtry:<br>'.
                    '• <strong>Zakres dat</strong> (np. jeden rok lub kwartał)<br>'.
                    '• <strong>Instruktor</strong> (konkretna osoba)<br>'.
                    '• <strong>Typ szkolenia</strong> (online/stacjonarne)<br>'.
                    '• <strong>Kategoria</strong> (otwarte/zamknięte)'.
                    '</div>'
                );
            }

            // Pobranie wszystkich kursów bez paginacji (dla PDF)
            $courses = $query->with(['instructor', 'location', 'onlineDetails', 'participants'])
                ->orderBy($sortColumn, $sortDirection)
                ->get();

            // Przygotowanie informacji o zastosowanych filtrach
            $appliedFilters = [];

            if ($request->filled('date_filter') && $request->input('date_filter') !== 'all') {
                $appliedFilters['termin'] = $request->input('date_filter') === 'upcoming' ? 'Nadchodzące' : 'Archiwalne';
            }

            if ($request->filled('date_from')) {
                $appliedFilters['data od'] = $request->input('date_from');
            }

            if ($request->filled('date_to')) {
                $appliedFilters['data do'] = $request->input('date_to');
            }

            if ($request->filled('is_paid')) {
                $appliedFilters['płatność'] = $request->input('is_paid') == '1' ? 'Płatne' : 'Bezpłatne';
            }

            if ($request->filled('type')) {
                $appliedFilters['rodzaj'] = $request->input('type') === 'offline' ? 'Stacjonarne' : ucfirst($request->input('type'));
            }

            if ($request->filled('category')) {
                $appliedFilters['kategoria'] = $request->input('category') === 'open' ? 'Otwarte' : 'Zamknięte';
            }

            if ($request->filled('instructor_id')) {
                $instructor = Instructor::find($request->input('instructor_id'));
                if ($instructor) {
                    $appliedFilters['instruktor'] = $instructor->first_name.' '.$instructor->last_name;
                }
            }

            // Generowanie PDF
            $pdf = Pdf::loadView('courses.pdf', [
                'courses' => $courses,
                'appliedFilters' => $appliedFilters,
            ])->setPaper('A4', 'landscape')
                ->setOptions([
                    'defaultFont' => 'DejaVu Sans',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                    'defaultPaperSize' => 'a4',
                    'defaultPaperOrientation' => 'landscape',
                ]);

            $filename = 'lista_szkolen_'.now()->format('Y-m-d_H-i-s').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            \Log::error('PDF - BŁĄD: '.$e->getMessage());
            \Log::error('PDF - Stack trace: '.$e->getTraceAsString());

            return redirect()->route('courses.index')->with('error',
                'Wystąpił błąd podczas generowania PDF: '.$e->getMessage()
            );
        }
    }

    /**
     * Generowanie statystyk szkoleń w PDF
     */
    public function generateCourseStatistics(Request $request)
    {
        try {
            // Zwiększenie limitu czasu dla tej operacji
            set_time_limit(120); // 2 minuty
            \Log::info('Statystyki - START: generateCourseStatistics wywołana');
            $query = Course::query();

            // Filtrowanie tylko aktywnych szkoleń
            $query->where('is_active', 1);

            // Pobieranie wartości filtra "date_filter"
            $dateFilter = $request->query('date_filter', 'upcoming');

            // Pobieranie wartości filtrów
            $filters = [
                'is_paid' => $request->input('is_paid'),
                'type' => $request->input('type'),
                'category' => $request->input('category'),
                'is_active' => $request->input('is_active'),
                'date_filter' => $dateFilter,
                'instructor_id' => $request->input('instructor_id'),
                'date_from' => $request->input('date_from'),
                'date_to' => $request->input('date_to'),
            ];

            // Filtracja kursów według daty
            if ($dateFilter === 'upcoming') {
                $query->where('end_date', '>=', now());
            } elseif ($dateFilter === 'past') {
                $query->where('end_date', '<', now());
            }

            // Filtracja według zakresu dat
            if ($request->filled('date_from')) {
                $dateFrom = $request->input('date_from').' 00:00:00';
                $query->where('start_date', '>=', $dateFrom);
            }

            if ($request->filled('date_to')) {
                $dateTo = $request->input('date_to').' 23:59:59';
                $query->where('end_date', '<=', $dateTo);
            }

            // Filtracja według pozostałych pól
            foreach ($filters as $key => $value) {
                if (! is_null($value) && $value !== '' && ! in_array($key, ['date_filter', 'date_from', 'date_to'])) {
                    $query->where($key, $value);
                }
            }

            // Obsługa wyszukiwania
            if ($request->filled('search')) {
                $searchTerm = $request->get('search');
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('title', 'LIKE', "%{$searchTerm}%")
                        ->orWhereHas('instructor', function ($instructorQuery) use ($searchTerm) {
                            $instructorQuery->where('first_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('last_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('title', 'LIKE', "%{$searchTerm}%");
                        })
                        ->orWhereHas('location', function ($locationQuery) use ($searchTerm) {
                            $locationQuery->where('location_name', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('address', 'LIKE', "%{$searchTerm}%")
                                ->orWhere('post_office', 'LIKE', "%{$searchTerm}%");
                        })
                        ->orWhereHas('onlineDetails', function ($onlineQuery) use ($searchTerm) {
                            $onlineQuery->where('platform', 'LIKE', "%{$searchTerm}%");
                        });
                });
            }

            // Sprawdzenie, czy są jakieś kursy
            \Log::info('Statystyki - Sprawdzanie liczby kursów...');
            $totalCourses = $query->count();
            \Log::info("Statystyki - Liczba kursów: {$totalCourses}");

            if ($totalCourses === 0) {
                \Log::info('Statystyki - BŁĄD: Brak kursów');

                return redirect()->route('courses.index')->with('error', 'Brak szkoleń spełniających kryteria filtrowania.');
            }

            // Prosta walidacja - jeśli za dużo kursów, blokuj
            if ($totalCourses > 1000) {
                \Log::info("Statystyki - BLOKADA: Za dużo kursów ({$totalCourses})");

                return redirect()->route('courses.index')->with('error',
                    '<strong><i class="fas fa-exclamation-triangle me-2"></i>Zbyt duża liczba szkoleń do przetworzenia!</strong><br><br>'.
                    '<div class="mt-2">'.
                    '📊 <strong>Liczba szkoleń:</strong> '.$totalCourses.'<br>'.
                    '⚠️ <strong>Limit:</strong> maksymalnie 1000 szkoleń<br><br>'.
                    '<strong>Rozwiązanie:</strong> Proszę zastosować bardziej szczegółowe filtry:<br>'.
                    '• <strong>Zakres dat</strong> (np. jeden rok lub kwartał)<br>'.
                    '• <strong>Instruktor</strong> (konkretna osoba)<br>'.
                    '• <strong>Typ szkolenia</strong> (online/stacjonarne)<br>'.
                    '• <strong>Kategoria</strong> (otwarte/zamknięte)'.
                    '</div>'
                );
            }

            // Inteligentne wykrywanie przekroczenia czasu - pomiar próbki i ekstrapolacja
            $maxExecutionTime = 25; // Margines bezpieczeństwa (30s limit PHP - 5s zapas)
            $sampleSize = min(20, $totalCourses); // Zwiększona próbka dla lepszej dokładności

            // Pomiar czasu ładowania próbki z pełnymi relacjami
            $startTime = microtime(true);
            $sampleCourses = (clone $query)
                ->with(['instructor', 'participants', 'certificates'])
                ->limit($sampleSize)
                ->get();
            $sampleLoadTime = microtime(true) - $startTime;

            // Ekstrapolacja czasu dla wszystkich kursów
            $estimatedTimePerCourse = $sampleLoadTime / $sampleSize;
            $estimatedTotalTime = $estimatedTimePerCourse * $totalCourses;

            // Dodatkowy czas na generowanie PDF (zwiększone oszacowanie: 0.05s na kurs)
            $estimatedPdfTime = $totalCourses * 0.05;
            $totalEstimatedTime = $estimatedTotalTime + $estimatedPdfTime;

            // Debug - loguj informacje
            \Log::info('Statystyki - Debug:', [
                'total_courses' => $totalCourses,
                'sample_size' => $sampleSize,
                'sample_load_time' => round($sampleLoadTime, 3),
                'estimated_time_per_course' => round($estimatedTimePerCourse, 3),
                'estimated_total_time' => round($estimatedTotalTime, 3),
                'estimated_pdf_time' => round($estimatedPdfTime, 3),
                'total_estimated_time' => round($totalEstimatedTime, 3),
                'max_execution_time' => $maxExecutionTime,
            ]);

            // Jeśli szacowany czas przekracza limit - zatrzymaj i poinformuj
            if ($totalEstimatedTime > $maxExecutionTime) {
                $estimatedSeconds = round($totalEstimatedTime, 1);
                \Log::info("Statystyki - BLOKADA: Szacowany czas {$estimatedSeconds}s przekracza limit {$maxExecutionTime}s");

                return redirect()->route('courses.index')->with('error',
                    '<strong><i class="fas fa-clock me-2"></i>Szacowany czas generowania raportu przekracza dostępny limit!</strong><br><br>'.
                    '<div class="mt-2">'.
                    '📊 <strong>Liczba szkoleń:</strong> '.$totalCourses.'<br>'.
                    '⏱️ <strong>Szacowany czas:</strong> ~'.$estimatedSeconds.' sekund (limit: 30s)<br><br>'.
                    '<strong>Rozwiązanie:</strong> Proszę zastosować bardziej szczegółowe filtry:<br>'.
                    '• <strong>Zakres dat</strong> (np. jeden rok lub kwartał)<br>'.
                    '• <strong>Instruktor</strong> (konkretna osoba)<br>'.
                    '• <strong>Typ szkolenia</strong> (online/stacjonarne)<br>'.
                    '• <strong>Kategoria</strong> (otwarte/zamknięte)'.
                    '</div>'
                );
            }

            // Ostrzeżenie dla średnich zbiorów (50-80% limitu czasu)
            if ($totalEstimatedTime > ($maxExecutionTime * 0.5)) {
                $estimatedSeconds = round($totalEstimatedTime, 1);
                session()->flash('warning',
                    '<strong><i class="fas fa-info-circle me-2"></i>Uwaga:</strong> '.
                    'Generowanie raportu dla <strong>'.$totalCourses.' szkoleń</strong> może potrwać około <strong>'.$estimatedSeconds.' sekund</strong>. '.
                    'Dla szybszego działania rozważ użycie bardziej szczegółowych filtrów.'
                );
            }

            // Obliczanie statystyk używając SQL agregacji (znacznie szybsze)
            $statistics = [
                'total_courses' => $totalCourses,
                'paid_courses' => (clone $query)->where('is_paid', true)->count(),
                'free_courses' => (clone $query)->where('is_paid', false)->count(),
                'online_courses' => (clone $query)->where('type', 'online')->count(),
                'offline_courses' => (clone $query)->where('type', 'offline')->count(),
                'open_courses' => (clone $query)->where('category', 'open')->count(),
                'closed_courses' => (clone $query)->where('category', 'closed')->count(),
                'total_participants' => DB::table('participants')
                    ->whereIn('course_id', (clone $query)->pluck('id'))
                    ->count(),
                'total_certificates' => DB::table('certificates')
                    ->whereIn('course_id', (clone $query)->pluck('id'))
                    ->count(),
            ];

            // Obliczanie godzin szkoleń
            $paidCoursesData = (clone $query)->where('is_paid', true)
                ->select('start_date', 'end_date')
                ->get();

            $freeCoursesData = (clone $query)->where('is_paid', false)
                ->select('start_date', 'end_date')
                ->get();

            $totalHoursPaid = $paidCoursesData->sum(function ($course) {
                return $course->start_date->diffInMinutes($course->end_date) / 60;
            });

            $totalHoursFree = $freeCoursesData->sum(function ($course) {
                return $course->start_date->diffInMinutes($course->end_date) / 60;
            });

            $statistics['total_hours_paid'] = round($totalHoursPaid, 2);
            $statistics['total_hours_free'] = round($totalHoursFree, 2);

            // Certyfikaty dla płatnych i bezpłatnych kursów
            $paidCourseIds = (clone $query)->where('is_paid', true)->pluck('id');
            $freeCourseIds = (clone $query)->where('is_paid', false)->pluck('id');

            $statistics['certificates_paid_courses'] = DB::table('certificates')
                ->whereIn('course_id', $paidCourseIds)
                ->count();

            $statistics['certificates_free_courses'] = DB::table('certificates')
                ->whereIn('course_id', $freeCourseIds)
                ->count();

            // Pobierz wszystkie przefiltrowane kursy dla szczegółowej listy w PDF
            $courses = (clone $query)
                ->with(['instructor', 'participants', 'certificates'])
                ->orderBy('start_date', 'desc')
                ->get();

            // Przygotowanie danych dla raportu
            $reportData = [
                'courses' => $courses,
                'statistics' => $statistics,
                'filters_applied' => $request->only(['search', 'is_paid', 'type', 'category', 'instructor_id', 'date_from', 'date_to', 'date_filter']),
                'generated_at' => now(),
            ];

            // Generowanie PDF
            $pdf = Pdf::loadView('courses.statistics', $reportData)
                ->setPaper('A4', 'portrait')
                ->setOptions([
                    'defaultFont' => 'DejaVu Sans',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'isPhpEnabled' => true,
                ]);

            $filename = 'statystyki_szkolen_'.now()->format('Y-m-d_H-i-s').'.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            \Log::error('Statystyki - BŁĄD: '.$e->getMessage());
            \Log::error('Statystyki - Stack trace: '.$e->getTraceAsString());

            return redirect()->route('courses.index')->with('error',
                'Wystąpił błąd podczas generowania statystyk: '.$e->getMessage()
            );
        }
    }

    /**
     * Wyświetlanie szczegółów kursu
     */
    public function show($id)
    {
        $courseRelations = ['instructor', 'location', 'onlineDetails', 'closedTrainingCase.trainingOffer', 'participants', 'surveys', 'priceVariants', 'videos' => function ($query) {
            $query->orderBy('order');
        }, 'fileLinks' => function ($query) {
            $query->orderBy('order');
        }, 'surveyLinks' => function ($query) {
            $query->orderBy('order');
        }];
        if (Schema::hasTable('course_recording_share_links')) {
            $courseRelations[] = 'recordingShareLinks';
        }

        $course = Course::with($courseRelations)->findOrFail($id);

        // Pobierz również usunięte warianty cenowe (dla przywracania)
        $deletedVariants = \App\Models\CoursePriceVariant::withTrashed()
            ->where('course_id', $course->id)
            ->whereNotNull('deleted_at')
            ->get();

        $variantIds = $course->priceVariants->pluck('id');
        $priceVariantOrderCounts = [];
        if ($variantIds->isNotEmpty()) {
            $priceVariantOrderCounts = FormOrder::withTrashed()
                ->whereIn('course_price_variant_id', $variantIds)
                ->groupBy('course_price_variant_id')
                ->selectRaw('course_price_variant_id, COUNT(*) as cnt')
                ->pluck('cnt', 'course_price_variant_id')
                ->mapWithKeys(fn ($count, $id) => [(int) $id => (int) $count])
                ->all();
        }

        // Pobranie poprzedniego szkolenia (według daty, pokazuj również nieaktywne)
        $previousCourse = Course::where('start_date', '<', $course->start_date)
            ->orderBy('start_date', 'desc')
            ->first();

        // Pobranie następnego szkolenia (według daty, pokazuj również nieaktywne)
        $nextCourse = Course::where('start_date', '>', $course->start_date)
            ->orderBy('start_date', 'asc')
            ->first();

        $instructorLinksEmailBody = CourseInstructorLinksEmailBody::build($course);
        $guestLive = app(GuestLiveLinkService::class)->panelState($course);

        $closedBilling = $this->closedCourseBillingViewData($course);

        $googleCalendarEnabled = (bool) config('services.google_calendar.enabled', false);
        $googleCalendarConfigured = app(GoogleCalendarClientFactory::class)->isConfigured();
        $googleCalendarSyncActive = $googleCalendarEnabled && $googleCalendarConfigured;

        return view('courses.show', compact(
            'course',
            'previousCourse',
            'nextCourse',
            'deletedVariants',
            'priceVariantOrderCounts',
            'instructorLinksEmailBody',
            'guestLive',
            'googleCalendarEnabled',
            'googleCalendarConfigured',
            'googleCalendarSyncActive',
        ) + $closedBilling);
    }

    /**
     * Wysyłka wiadomości z linkami (rejestracja zaświadczenia, nagrania, materiały, ankiety) do prowadzącego.
     */
    public function emailInstructorTrainingLinks(Request $request, int $id): RedirectResponse
    {
        $course = Course::with(['instructor', 'videos' => fn ($q) => $q->orderBy('order'),
            'fileLinks' => fn ($q) => $q->orderBy('order'),
            'surveyLinks' => fn ($q) => $q->orderBy('order')])
            ->findOrFail($id);

        $rules = [
            'body' => 'required|string|max:20000',
            'send_target' => 'required|string|in:instructor,test',
        ];
        if ($request->input('send_target') === 'test') {
            $rules['test_email'] = 'required|email|max:255';
            $rules['instructor_email'] = 'sometimes|nullable|email|max:255';
        } else {
            $rules['instructor_email'] = 'required|email|max:255';
            $rules['test_email'] = 'sometimes|nullable|email|max:255';
        }

        $validated = $request->validate($rules);
        $toEmail = trim($validated['send_target'] === 'test'
            ? (string) $validated['test_email']
            : (string) $validated['instructor_email']);

        try {
            $subjectLine = CourseInstructorLinksEmailBody::subjectLine($course);
            Mail::to($toEmail)->send(new InstructorTrainingLinksMail($course, $validated['body'], $subjectLine));
        } catch (\Throwable $e) {
            Log::error('emailInstructorTrainingLinks failed', [
                'course_id' => $course->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('courses.show', $course->id)
                ->withInput()
                ->with('error', 'Nie udało się wysłać wiadomości. Sprawdź konfigurację poczty lub spróbuj ponownie później.');
        }

        $successMsg = $request->input('send_target') === 'test'
            ? 'Wiadomość testowa została wysłana na adres '.$toEmail.'.'
            : 'Wiadomość została wysłana na adres '.$toEmail.'.';

        return redirect()->route('courses.show', $course->id)
            ->with('success', $successMsg);
    }

    /**
     * Ręczna synchronizacja szkolenia z wspólnym kalendarzem Google (API).
     */
    public function syncGoogleCalendar(int $id, CourseGoogleCalendarSyncService $syncService): RedirectResponse
    {
        if (! $syncService->isEnabled()) {
            return $this->redirectAfterGoogleCalendarSync($id, 'error', 'Synchronizacja Google Calendar jest wyłączona lub nie skonfigurowana.');
        }

        $course = Course::with(['instructor', 'location', 'onlineDetails'])->findOrFail($id);
        $syncService->sync($course);
        $course->refresh();

        if ($course->google_calendar_sync_status === Course::GOOGLE_CALENDAR_SYNC_SYNCED) {
            return $this->redirectAfterGoogleCalendarSync($id, 'success', 'Szkolenie zsynchronizowano z kalendarzem zespołu Google.');
        }

        if ($course->google_calendar_sync_status === Course::GOOGLE_CALENDAR_SYNC_SKIPPED) {
            return $this->redirectAfterGoogleCalendarSync($id, 'success', 'Synchronizacja zakończona (szkolenie pominięte — nieaktywne lub brak dat).');
        }

        return $this->redirectAfterGoogleCalendarSync(
            $id,
            'error',
            'Synchronizacja nie powiodła się: '.($course->google_calendar_sync_error ?? 'nieznany błąd')
        );
    }

    protected function redirectAfterGoogleCalendarSync(int $id, string $flashKey, string $message): RedirectResponse
    {
        if (url()->previous()) {
            return back()->with($flashKey, $message);
        }

        return redirect()->route('courses.show', $id)->with($flashKey, $message);
    }

    /**
     * Formularz dodawania nowego kursu
     */
    public function create()
    {
        return view('courses.create', $this->courseCreateFormData());
    }

    /**
     * Formularz tworzenia szkolenia z prefill z oferty (bez automatycznego zapisu).
     */
    public function createFromTrainingOffer(TrainingOffer $trainingOffer)
    {
        return view('courses.create', $this->courseCreateFormData(
            sourceOffer: $trainingOffer->loadMissing('instructor'),
        ));
    }

    /**
     * Formularz tworzenia szkolenia ze sprawy zamkniętej (bez automatycznego zapisu).
     */
    public function createFromClosedTrainingCase(ClosedTrainingCase $closedTrainingCase)
    {
        if ($closedTrainingCase->course()->exists()) {
            return redirect()
                ->route('closed-training-cases.show', $closedTrainingCase)
                ->with('error', 'Ta sprawa jest już powiązana ze szkoleniem. Odłącz je albo otwórz istniejące szkolenie.');
        }

        $closedTrainingCase->loadMissing(['trainingOffer.instructor', 'instructor']);

        return view('courses.create', $this->courseCreateFormData(
            sourceOffer: $closedTrainingCase->trainingOffer,
            sourceCase: $closedTrainingCase,
        ));
    }

    /**
     * Formularz tworzenia szkolenia z prefill z wydarzenia ClickMeeting (bez automatycznego zapisu).
     */
    public function createFromClickMeeting(string $eventId, ClickMeetingService $clickMeetingService)
    {
        $eventId = trim($eventId);
        abort_if($eventId === '', 404);

        $existingCourse = CourseOnlineDetails::courseForEventId($eventId);
        if ($existingCourse) {
            return redirect()
                ->route('courses.edit', $existingCourse->id)
                ->with('warning', 'To wydarzenie ClickMeeting jest już powiązane ze szkoleniem.');
        }

        $result = $clickMeetingService->getConference($eventId);
        if (! ($result['success'] ?? false)) {
            return redirect()
                ->route('clickmeeting.trainings.index')
                ->with('error', $result['error'] ?? 'Nie udało się pobrać wydarzenia z ClickMeeting.');
        }

        $conference = is_array($result['conference'] ?? null) ? $result['conference'] : [];

        return view('courses.create', $this->courseCreateFormData(
            sourceClickMeeting: $this->clickMeetingCoursePrefill($conference, $eventId, $clickMeetingService),
        ));
    }

    public function syncClickMeetingRoomUrl(int $id, ClickMeetingCourseRoomUrlSyncService $syncService): RedirectResponse
    {
        $course = Course::with('onlineDetails')->findOrFail($id);
        $result = $syncService->refreshFromApi($course);

        $redirect = $this->redirectToCourseEdit($course->id);

        if (! ($result['success'] ?? false)) {
            return $redirect->with('error', $syncService->successMessage($result));
        }

        return $redirect->with('success', $syncService->successMessage($result));
    }

    public function createClickMeetingEvent(int $id, ClickMeetingCourseCreateService $createService): RedirectResponse
    {
        $course = Course::with(['onlineDetails', 'instructor'])->findOrFail($id);
        $result = $createService->createForCourse($course);
        $redirect = $this->redirectToCourseEdit($course->id);

        if (! ($result['success'] ?? false)) {
            return $redirect->with('error', $result['error'] ?? 'Nie udało się utworzyć wydarzenia w ClickMeeting.');
        }

        $redirect = $redirect->with(
            'success',
            'Utworzono wydarzenie ClickMeeting (ID '.$result['event_id'].') i zapisano je na szkoleniu.'
        );

        if (! empty($result['warning'])) {
            $redirect = $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function store(Request $request)
    {
        \Log::info('Dane formularza:', $request->all());

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'offer_summary' => 'nullable|string|max:500',
            'offer_description_html' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'issue_date_certyficates' => 'nullable|date',
            'is_paid' => 'required|boolean',
            'type' => 'required|in:online,offline',
            'category' => 'required|in:open,closed',
            'instructor_id' => 'nullable|exists:instructors,id',
            'training_offer_id' => 'nullable|exists:training_offers,id',
            'closed_training_case_id' => 'nullable|integer|exists:closed_training_cases,id',
            'copy_image_from_offer' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'certificate_format' => 'nullable|string|max:255',
            'certificate_template_id' => 'nullable|exists:certificate_templates,id',
            'id_old' => 'nullable|string|max:255',
            'source_id_old' => 'nullable|string|max:255',
            'show_on_pnedu' => 'nullable|boolean',
            'registration_closed' => 'nullable|boolean',
            'registration_successor_course_id' => 'nullable|exists:courses,id',
            'registration_closed_message' => 'nullable|string|max:1000',
            'notatki' => 'nullable|string',
            'clickmeeting_event_id' => 'nullable|string|max:255',
            'presenter_meeting_link' => 'nullable|url|max:512',
            'live_room_mode' => 'nullable|in:clickmeeting,embed_pnedu',
            'embed_email_link_enabled' => 'sometimes|boolean',
            'sendy_suppression_list_id' => 'nullable|string|max:255',
            'post_end_access_duration_value' => 'nullable|integer|min:1|max:999',
            'post_end_access_duration_unit' => 'nullable|in:days,weeks,months,years',
            'save_action' => 'required|in:close,stay_editing',
        ], [
            'closed_training_case_id.exists' => 'Nie znaleziono wskazanej sprawy szkolenia zamkniętego.',
        ]);
        $saveAction = $validated['save_action'];
        $copyImageFromOffer = $request->boolean('copy_image_from_offer');
        $sourceOfferId = $validated['training_offer_id'] ?? null;
        $sourceCaseId = isset($validated['closed_training_case_id'])
            ? (int) $validated['closed_training_case_id']
            : null;
        unset(
            $validated['save_action'],
            $validated['image'],
            $validated['copy_image_from_offer'],
            $validated['live_room_mode'],
            $validated['embed_email_link_enabled'],
            $validated['closed_training_case_id'],
            $validated['presenter_meeting_link'],
        );

        $sourceCase = null;
        if ($sourceCaseId) {
            $sourceCase = ClosedTrainingCase::query()->findOrFail($sourceCaseId);
            if ($sourceCase->course()->exists()) {
                return back()
                    ->withInput()
                    ->with('error', 'Ta sprawa jest już powiązana ze szkoleniem. Odłącz je albo otwórz istniejące szkolenie.');
            }
        }

        $validated['certificate_format'] = $validated['certificate_format'] ?? '{nr}/{course_id}/{year}/PNE'; //
        $validated['sendy_suppression_list_id'] = ! empty(trim((string) ($validated['sendy_suppression_list_id'] ?? '')))
            ? trim((string) $validated['sendy_suppression_list_id'])
            : null;
        $this->normalizePostEndAccessInput($request, $validated);

        // ✅ Sanityzacja HTML - dozwolone tagi Bootstrap 5 i standardowe HTML
        if (! empty($validated['offer_description_html'])) {
            $validated['offer_description_html'] = strip_tags($validated['offer_description_html'],
                '<p><br><br/><strong><b><em><i><u><ul><ol><li><h1><h2><h3><h4><h5><h6><a><img><div><span>'.
                '<section><article><header><footer><nav><main><aside>'.
                '<hr><hr/><button><code><pre><small><mark><del><ins><sub><sup>'.
                '<table><thead><tbody><tfoot><tr><td><th><caption><colgroup><col>'.
                '<blockquote><cite><abbr><dfn><time><address><q><samp><var><kbd>'.
                '<dl><dt><dd><fieldset><legend><label><input><select><option><textarea><form>'.
                '<details><summary><dialog><menu><menuitem><output><progress><meter>'.
                '<svg><canvas><audio><video><source><track><embed><object><param><iframe>'.
                '<style><link><meta><noscript><script><template><slot>');
        }

        try {
            DB::beginTransaction();

            // Dodanie is_active
            $validated['is_active'] = $request->has('is_active');
            $validated['show_on_pnedu'] = $request->boolean('show_on_pnedu');
            $validated['registration_closed_at'] = $request->boolean('registration_closed') ? now() : null;
            unset($validated['registration_closed']);

            \Log::info('Przed utworzeniem kursu:', $validated);

            // Kurs bez pliku w $validated — obraz zapisujemy osobno (walidacja zwraca UploadedFile, nie ścieżkę).
            $course = Course::create($validated);

            if ($sourceCase instanceof ClosedTrainingCase) {
                app(ClosedTrainingCaseService::class)->linkCourse(
                    $sourceCase,
                    $course,
                    $request->user(),
                    'create',
                );
            }

            $imageUploadWarning = null;
            if ($request->hasFile('image')) {
                $imagePath = $this->saveCourseImageUpload($request, $course);
                if ($imagePath) {
                    $course->update(['image' => $imagePath]);
                    Log::info("Plik zapisany jako: {$imagePath}");
                } else {
                    $imageUploadWarning = 'Szkolenie utworzono, ale nie udało się zapisać grafiki na serwerze. Sprawdź uprawnienia katalogu storage/app/public/courses/images i spróbuj ponownie.';
                }
            } elseif ($copyImageFromOffer && $sourceOfferId) {
                $imagePath = $this->copyCourseImageFromTrainingOffer((int) $sourceOfferId, $course);
                if ($imagePath) {
                    $course->update(['image' => $imagePath]);
                    Log::info("Grafika skopiowana z oferty jako: {$imagePath}");
                } else {
                    $imageUploadWarning = 'Szkolenie utworzono, ale nie udało się skopiować grafiki z oferty. Możesz wgrać obrazek ręcznie przy edycji.';
                }
            }

            // ✅ Dla kursu stacjonarnego
            if ($request->type === 'offline') {
                $locationData = [
                    'course_id' => $course->id,
                    'location_name' => $request->location_name,
                    'address' => $request->address,
                    'postal_code' => $request->postal_code,
                    'post_office' => $request->post_office,
                    'country' => $request->country ?? 'Polska',
                ];

                \Log::info('Dane lokalizacji:', $locationData);

                CourseLocation::create($locationData);
            }

            // ✅ Dla kursu online
            if ($request->type === 'online') {
                $liveRoomFlags = $this->resolveLiveRoomFlags($request);
                $onlineData = [
                    'course_id' => $course->id,
                    'platform' => $request->platform,
                    'meeting_link' => $request->meeting_link,
                    'presenter_meeting_link' => $request->filled('presenter_meeting_link')
                        ? trim((string) $request->presenter_meeting_link)
                        : null,
                    'meeting_password' => $request->meeting_password,
                    'clickmeeting_event_id' => $request->filled('clickmeeting_event_id')
                        ? trim((string) $request->clickmeeting_event_id)
                        : null,
                    'clickmeeting_join_enabled' => $liveRoomFlags['clickmeeting_join_enabled'],
                    'embed_on_pnedu' => $liveRoomFlags['embed_on_pnedu'],
                    'embed_email_link_enabled' => $liveRoomFlags['embed_email_link_enabled'],
                ];

                $onlineLog = $onlineData;
                unset($onlineLog['presenter_meeting_link']);
                \Log::info('Dane kursu online:', $onlineLog);

                CourseOnlineDetails::create($onlineData);
            }

            DB::commit();
            \Log::info('Transakcja zatwierdzona');

            $clickMeetingThankYouWarning = $this->syncClickMeetingThankYouPage($course, $request);
            $presenterWarning = $this->syncClickMeetingPresenterLink($course, $request);

            if ($saveAction === 'stay_editing') {
                $redirect = $this->redirectToCourseEdit($course->id)
                    ->with('success', 'Szkolenie zostało dodane. Możesz kontynuować edycję.');
            } elseif ($sourceCase instanceof ClosedTrainingCase) {
                $redirect = redirect()
                    ->route('closed-training-cases.show', $sourceCase)
                    ->with('success', 'Szkolenie zostało utworzone i powiązane ze sprawą.');
            } else {
                $redirect = redirect()->route('courses.index')
                    ->with('success', 'Szkolenie zostało dodane!');
            }

            $redirect = $this->appendCourseSaveWarnings(
                $redirect,
                $imageUploadWarning,
                $clickMeetingThankYouWarning,
                $presenterWarning,
            );

            return $redirect;

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Błąd zapisu kursu: '.$e->getMessage());
            \Log::error($e->getTraceAsString());

            return back()
                ->withInput()
                ->with('error', 'Wystąpił błąd podczas zapisywania kursu: '.$e->getMessage());
        }
    }

    public function edit($id, ClickMeetingCourseRoomUrlSyncService $roomUrlSync)
    {
        $course = Course::with(['instructor', 'location', 'onlineDetails', 'participants', 'priceVariants', 'registrationSuccessor'])->findOrFail($id);
        $instructors = Instructor::all();

        // Pobranie listy aktywnych szablonów certyfikatów
        $certificateTemplates = CertificateTemplate::where('is_active', true)
            ->orderBy('name')
            ->get();

        $closedBilling = $this->closedCourseBillingViewData($course);
        $registrationSuccessorOptions = Course::query()
            ->whereKeyNot($course->id)
            ->orderByDesc('start_date')
            ->limit(200)
            ->get(['id', 'title', 'start_date']);

        $clickMeetingInspect = $roomUrlSync->inspectFromApi($course);
        $clickMeetingMeetingLinkStale = $clickMeetingInspect['meeting_link_stale'];
        $clickMeetingAccessTypeLabel = $clickMeetingInspect['access_type_label'];
        $clickMeetingClosedAccessWarning = $clickMeetingInspect['closed_access_warning'];
        $clickMeetingInspectError = $clickMeetingInspect['error'];

        return view('courses.edit', compact(
            'course',
            'instructors',
            'certificateTemplates',
            'registrationSuccessorOptions',
            'clickMeetingMeetingLinkStale',
            'clickMeetingAccessTypeLabel',
            'clickMeetingClosedAccessWarning',
            'clickMeetingInspectError'
        ) + $closedBilling);
    }

    /**
     * @return array{billingStatus: string, courseFormOrders: \Illuminate\Support\Collection}
     */
    protected function closedCourseBillingViewData(Course $course): array
    {
        if ($course->category !== 'closed') {
            return [
                'billingStatus' => CourseFormOrderBillingService::STATUS_NOT_APPLICABLE,
                'courseFormOrders' => collect(),
            ];
        }

        $courseFormOrders = CourseFormOrderBillingService::formOrdersForCourse($course);
        foreach ($courseFormOrders as $order) {
            if (trim((string) $order->ident) === '') {
                $order->ensureIdent();
            }
        }

        return [
            'billingStatus' => CourseFormOrderBillingService::resolveBillingStatus($course, $courseFormOrders),
            'courseFormOrders' => $courseFormOrders,
        ];
    }

    public function destroy(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        app(ClosedTrainingCaseService::class)->detachCourseBeforeSoftDelete($course, $request->user());

        // Sprawdzenie, czy instruktor ma zdjęcie
        if ($course->image && Storage::disk('public')->exists($course->image)) {
            Storage::disk('public')->delete($course->image);
        }
        // Usunięcie kursu z bazy danych
        $course->delete();

        return redirect()->route('courses.index')->with('success', 'Szkolenie usunięte.');
    }

    public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'offer_summary' => 'nullable|string|max:500',
            'offer_description_html' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'issue_date_certyficates' => 'nullable|date',
            'is_paid' => 'required|boolean',
            'type' => 'required|in:online,offline',
            'category' => 'required|in:open,closed',
            'instructor_id' => 'nullable|exists:instructors,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'is_active' => 'nullable|string',
            'certificate_format' => 'nullable|string|max:255',
            'certificate_template_id' => 'nullable|exists:certificate_templates,id',
            'certificate_download_status' => 'nullable|string|in:download_enabled,in_preparation,no_certificate',
            'certificate_registration_open' => 'nullable',
            'certificate_registration_starts_at' => 'nullable|date',
            'certificate_registration_ends_at' => 'nullable|date|after_or_equal:certificate_registration_starts_at',
            'recording_enrollment_open' => 'nullable',
            'recording_enrollment_ends_at' => 'nullable|date',
            'id_old' => 'nullable|string|max:255',
            'source_id_old' => 'nullable|string|max:255',
            'show_on_pnedu' => 'nullable|boolean',
            'registration_closed' => 'nullable|boolean',
            'registration_successor_course_id' => [
                'nullable',
                'integer',
                Rule::exists('courses', 'id'),
                Rule::notIn([(int) $course->id]),
            ],
            'registration_closed_message' => 'nullable|string|max:1000',
            'notatki' => 'nullable|string',
            'clickmeeting_event_id' => 'nullable|string|max:255',
            'live_room_mode' => 'nullable|in:clickmeeting,embed_pnedu',
            'embed_email_link_enabled' => 'sometimes|boolean',
            'sendy_suppression_list_id' => 'nullable|string|max:255',
            'post_end_access_duration_value' => 'nullable|integer|min:1|max:999',
            'post_end_access_duration_unit' => 'nullable|in:days,weeks,months,years',
            'save_action' => 'required|in:close,stay_editing',
        ]);

        $saveAction = $validated['save_action'];
        unset(
            $validated['save_action'],
            $validated['image'],
            $validated['live_room_mode'],
            $validated['embed_email_link_enabled'],
        );

        $validated['certificate_format'] = $validated['certificate_format'] ?? '{nr}/{course_id}/{year}/PNE'; //
        $validated['sendy_suppression_list_id'] = ! empty(trim((string) ($validated['sendy_suppression_list_id'] ?? '')))
            ? trim((string) $validated['sendy_suppression_list_id'])
            : null;
        $this->normalizePostEndAccessInput($request, $validated);
        // ✅ Poprawna obsługa `is_active`
        $validated['is_active'] = $request->has('is_active');
        $validated['show_on_pnedu'] = $request->boolean('show_on_pnedu');
        $validated['registration_closed_at'] = $request->boolean('registration_closed')
            ? ($course->registration_closed_at ?? now())
            : null;
        unset($validated['registration_closed']);
        $validated['certificate_download_status'] = $request->input('certificate_download_status', 'in_preparation');
        $certificateSharingJustEnabled = $validated['certificate_download_status'] === 'download_enabled'
            && ($course->certificate_download_status !== 'download_enabled');

        // Rejestracja zaświadczenia: checkbox + daty; token generowany przy pierwszym włączeniu
        $validated['certificate_registration_open'] = $request->has('certificate_registration_open');
        $validated['certificate_registration_starts_at'] = $request->filled('certificate_registration_starts_at')
            ? $request->input('certificate_registration_starts_at') : null;
        $validated['certificate_registration_ends_at'] = $request->filled('certificate_registration_ends_at')
            ? $request->input('certificate_registration_ends_at') : null;
        if ($validated['certificate_registration_open'] && empty($course->certificate_registration_token)) {
            $validated['certificate_registration_token'] = \Illuminate\Support\Str::random(64);
        }

        $validated['recording_enrollment_open'] = $request->has('recording_enrollment_open');
        $validated['recording_enrollment_ends_at'] = $request->filled('recording_enrollment_ends_at')
            ? $request->input('recording_enrollment_ends_at') : null;
        if ($validated['recording_enrollment_open'] && empty($course->recording_enrollment_token)) {
            $validated['recording_enrollment_token'] = \Illuminate\Support\Str::random(64);
        }

        $validated['certificate_registration_collect_birth_data'] = $request->boolean('certificate_registration_collect_birth_data');
        $validated['certificate_registration_birth_data_required'] = $request->boolean('certificate_registration_birth_data_required')
            && $validated['certificate_registration_collect_birth_data'];

        $surveyError = $course->assignCertificateRegistrationSurvey(
            (bool) $validated['certificate_registration_open'],
            $request->boolean('certificate_registration_survey_prompt'),
            $request->filled('certificate_registration_survey_link_id')
                ? (int) $request->input('certificate_registration_survey_link_id')
                : null,
            (string) $request->input('certificate_registration_survey_mode', Course::CERTIFICATE_REGISTRATION_SURVEY_BUTTON),
        );
        if ($surveyError !== null) {
            return back()->withInput()->withErrors([
                'certificate_registration_survey_link_id' => $surveyError,
            ]);
        }
        $validated['certificate_registration_survey_prompt'] = (bool) $course->certificate_registration_survey_prompt;
        $validated['certificate_registration_survey_mode'] = $course->certificate_registration_survey_mode;
        $validated['certificate_registration_survey_link_id'] = $course->certificate_registration_survey_link_id;

        // ✅ Sanityzacja HTML - dozwolone tagi Bootstrap 5 i standardowe HTML
        if (! empty($validated['offer_description_html'])) {
            $validated['offer_description_html'] = strip_tags($validated['offer_description_html'],
                '<p><br><br/><strong><b><em><i><u><ul><ol><li><h1><h2><h3><h4><h5><h6><a><img><div><span>'.
                '<section><article><header><footer><nav><main><aside>'.
                '<hr><hr/><button><code><pre><small><mark><del><ins><sub><sup>'.
                '<table><thead><tbody><tfoot><tr><td><th><caption><colgroup><col>'.
                '<blockquote><cite><abbr><dfn><time><address><q><samp><var><kbd>'.
                '<dl><dt><dd><fieldset><legend><label><input><select><option><textarea><form>'.
                '<details><summary><dialog><menu><menuitem><output><progress><meter>'.
                '<svg><canvas><audio><video><source><track><embed><object><param><iframe>'.
                '<style><link><meta><noscript><script><template><slot>');
        }

        // Usunięcie starego obrazka, jeśli użytkownik zaznaczył "Usuń obrazek"
        if ($request->has('remove_image')) {
            if ($course->image && Storage::disk('public')->exists($course->image)) {
                Storage::disk('public')->delete($course->image);
            }
            $validated['image'] = null;
        }

        $imageUploadWarning = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->saveCourseImageUpload($request, $course);
            if ($imagePath) {
                $validated['image'] = $imagePath;
            } else {
                $imageUploadWarning = 'Szkolenie zaktualizowano, ale nie udało się zapisać nowej grafiki na serwerze. Sprawdź uprawnienia katalogu storage/app/public/courses/images i wgraj obrazek ponownie.';
            }
        }

        // ✅ Aktualizacja kursu
        $course->update($validated);

        if ($certificateSharingJustEnabled) {
            app(\App\Services\ClosedTrainingCaseService::class)->recordLinkedCourseEvent(
                $course->fresh(),
                $request->user(),
                'Włączono udostępnienie zaświadczeń.'
            );
        }

        // ✅ Aktualizacja lokalizacji kursu offline
        if ($request->type === 'offline') {
            CourseLocation::updateOrCreate(
                ['course_id' => $course->id],
                [
                    'location_name' => $request->location_name,
                    'address' => $request->address,
                    'postal_code' => $request->postal_code,
                    'post_office' => $request->post_office,
                    'country' => $request->country ?? 'Polska',
                ]
            );

            // Jeśli kurs zmieniono na offline, usuwamy dane online
            CourseOnlineDetails::where('course_id', $course->id)->delete();
        }

        // ✅ Aktualizacja danych kursu online
        if ($request->type === 'online') {
            $liveRoomFlags = $this->resolveLiveRoomFlags($request);
            $clickMeetingEventId = $request->filled('clickmeeting_event_id')
                ? trim((string) $request->clickmeeting_event_id)
                : null;
            $onlinePayload = [
                'platform' => $request->platform,
                'meeting_link' => $request->meeting_link,
                'meeting_password' => $request->meeting_password,
                'clickmeeting_event_id' => $clickMeetingEventId,
                'clickmeeting_join_enabled' => $liveRoomFlags['clickmeeting_join_enabled'],
                'embed_on_pnedu' => $liveRoomFlags['embed_on_pnedu'],
                'embed_email_link_enabled' => $liveRoomFlags['embed_email_link_enabled'],
            ];
            if ($clickMeetingEventId === null) {
                $onlinePayload['presenter_meeting_link'] = null;
            }
            CourseOnlineDetails::updateOrCreate(
                ['course_id' => $course->id],
                $onlinePayload
            );

            // Jeśli kurs zmieniono na online, usuwamy lokalizację
            CourseLocation::where('course_id', $course->id)->delete();
        }

        $clickMeetingThankYouWarning = $this->syncClickMeetingThankYouPage($course, $request);
        $presenterWarning = $this->syncClickMeetingPresenterLink($course, $request);

        // Zachowaj parametry filtrów przekazane z formularza
        $queryParams = $this->extractFilterQueryParamsFromRequest($request);

        if ($saveAction === 'stay_editing') {
            $redirect = $this->redirectToCourseEdit((int) $course->id, $queryParams)
                ->with('success', 'Szkolenie zaktualizowane.');
        } else {
            $redirect = redirect()->route('courses.index', $queryParams)->with('success', 'Szkolenie zaktualizowane!');
        }

        return $this->appendCourseSaveWarnings(
            $redirect,
            $imageUploadWarning,
            $clickMeetingThankYouWarning,
            $presenterWarning,
        );
    }

    /* --------importFromPubligo------------ */

    public function importFromPubligo()
    {
        // Pobranie kursów z bazy certgen
        $szkolenia = DB::connection('mysql_certgen')->table('publigo')->get();

        $importedCount = 0;
        $skippedCount = 0;

        foreach ($szkolenia as $szkolenie) {
            // Sprawdzamy, czy kurs już istnieje w docelowej bazie
            $exists = DB::connection('mysql')->table('courses')
                ->where('id_old', $szkolenie->id_old)
                ->where('source_id_old', 'certgen_Publigo')
                ->exists();

            if ($exists) {
                $skippedCount++;

                continue;
            }

            // Oczyszczanie wartości `title` i `description`
            $title = strip_tags($szkolenie->title);
            $description = strip_tags($szkolenie->description);

            // Określenie, czy kurs jest online czy offline
            $courseType = ($szkolenie->type == 'online') ? 'online' : 'offline';

            // Wstawienie nowego kursu do `courses`
            $courseId = DB::connection('mysql')->table('courses')->insertGetId([
                'title' => $title,
                'description' => $description,
                'start_date' => $szkolenie->start_date,
                'end_date' => $szkolenie->end_date,
                'is_paid' => $szkolenie->is_paid,
                'type' => $courseType,
                'category' => $szkolenie->category,
                'instructor_id' => $szkolenie->instructor_id,
                'image' => $szkolenie->image,
                'is_active' => $szkolenie->is_active,
                'certificate_format' => $szkolenie->certificate_format,
                'id_old' => $szkolenie->id_old,
                'source_id_old' => 'certgen_Publigo', // Identyfikator źródła
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Jeśli kurs jest online, zapisujemy do `course_online_details`
            if ($szkolenie->type == 'online') {
                DB::connection('mysql')->table('course_online_details')->insert([
                    'course_id' => $courseId,
                    'platform' => $szkolenie->platform ?? 'ClickMeeting',
                    'meeting_link' => $szkolenie->meeting_link,
                    'meeting_password' => $szkolenie->meeting_password,
                ]);
            }
            // Jeśli kurs jest offline, zapisujemy do `course_locations`
            else {
                DB::connection('mysql')->table('course_locations')->insert([
                    'course_id' => $courseId,
                    'location_name' => $szkolenie->location_name,
                    'postal_code' => $szkolenie->postal_code,
                    'post_office' => $szkolenie->post_office,
                    'address' => $szkolenie->address,
                    'country' => $szkolenie->country ?? 'Polska',
                ]);
            }

            $importedCount++;
        }

        // Komunikat zwrotny
        $message = "Zaimportowano <b>{$importedCount}</b> kursów.";
        if ($skippedCount > 0) {
            $message .= " <br>Pominięto <b>{$skippedCount}</b>, ponieważ już istnieją.";
        }

        return redirect()->route('courses.index')->with('success', $message);
    }

    /* =========importFromPubligo=========== */

    /**
     * @return array<string, scalar>
     */
    private function extractFilterQueryParamsFromRequest(Request $request): array
    {
        $queryParams = [];

        foreach ($request->all() as $key => $value) {
            if (! str_starts_with($key, 'filter_') || $value === '' || $value === null) {
                continue;
            }

            $filterKey = str_replace('filter_', '', $key);
            if (is_array($value)) {
                continue;
            }

            $queryParams[$filterKey] = $value;
        }

        return $queryParams;
    }

    /**
     * @param  array<string, scalar>  $queryParams
     */
    private function redirectToCourseEdit(int|string $courseId, array $queryParams = []): RedirectResponse
    {
        $url = route('courses.edit', ['id' => $courseId]);
        if ($queryParams !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query($queryParams);
        }

        return redirect($url);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function normalizePostEndAccessInput(Request $request, array &$validated): void
    {
        $validated['post_end_access_rule'] = $request->boolean('post_end_access_unlimited')
            ? Course::POST_END_RULE_UNLIMITED
            : Course::POST_END_RULE_DURATION;

        if ($validated['post_end_access_rule'] === Course::POST_END_RULE_UNLIMITED) {
            $validated['post_end_access_duration_value'] = null;
            $validated['post_end_access_duration_unit'] = null;

            return;
        }

        $validated['post_end_access_duration_value'] = ! empty($validated['post_end_access_duration_value'])
            ? (int) $validated['post_end_access_duration_value']
            : null;
        $validated['post_end_access_duration_unit'] = $validated['post_end_access_duration_value']
            ? ($validated['post_end_access_duration_unit'] ?? 'months')
            : null;
    }

    /**
     * Zapisuje plik grafiki kursu na dysku public i zwraca ścieżkę względną; usuwa poprzedni plik po udanym zapisie.
     */
    private function saveCourseImageUpload(Request $request, Course $course): ?string
    {
        $file = $request->file('image');
        if (! $file) {
            return null;
        }

        $directory = storage_path('app/public/courses/images');
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            Log::error('Nie można utworzyć katalogu grafik kursów', [
                'course_id' => $course->id,
                'directory' => $directory,
            ]);

            return null;
        }

        $extension = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg';
        $randomSuffix = substr(md5(uniqid((string) mt_rand(), true)), 0, 6);
        $imageFileName = "course_{$course->id}_{$randomSuffix}.{$extension}";
        $imagePath = $file->storeAs('courses/images', $imageFileName, 'public');

        if (! $imagePath || ! Storage::disk('public')->exists($imagePath)) {
            Log::error('Błąd zapisu pliku grafiki kursu — plik nie istnieje po storeAs', [
                'course_id' => $course->id,
                'filename' => $imageFileName,
                'returned_path' => $imagePath,
            ]);

            return null;
        }

        if ($course->image && Storage::disk('public')->exists($course->image)) {
            Storage::disk('public')->delete($course->image);
        }

        return $imagePath;
    }

    /**
     * @param  array{
     *     event_id?: string,
     *     name?: string,
     *     start_date?: string|null,
     *     end_date?: string|null,
     *     platform?: string,
     *     meeting_link?: string|null
     * }|null  $sourceClickMeeting
     * @return array<string, mixed>
     */
    private function courseCreateFormData(
        ?TrainingOffer $sourceOffer = null,
        ?array $sourceClickMeeting = null,
        ?ClosedTrainingCase $sourceCase = null,
    ): array {
        return [
            'instructors' => Instructor::all(),
            'paymentDisplayOptions' => PaymentDisplayOption::getSettings(),
            'certificateTemplates' => CertificateTemplate::where('is_active', true)
                ->orderBy('name')
                ->get(),
            'sourceOffer' => $sourceOffer,
            'sourceClickMeeting' => $sourceClickMeeting,
            'sourceCase' => $sourceCase,
            'registrationSuccessorOptions' => Course::query()
                ->orderByDesc('start_date')
                ->limit(200)
                ->get(['id', 'title', 'start_date']),
        ];
    }

    /**
     * @param  array<string, mixed>  $conference
     * @return array{
     *     event_id: string,
     *     name: string,
     *     start_date: string|null,
     *     end_date: string|null,
     *     platform: string,
     *     meeting_link: string|null,
     *     presenter_meeting_link: string|null
     * }
     */
    private function clickMeetingCoursePrefill(
        array $conference,
        string $eventId,
        ClickMeetingService $clickMeetingService
    ): array {
        $startDate = $clickMeetingService->toWarsawDatetimeLocal(
            $conference['starts_at'] ?? $conference['start_time'] ?? null
        );
        $endDate = $clickMeetingService->toWarsawDatetimeLocal(
            $conference['ends_at'] ?? $conference['end_time'] ?? null
        );

        if ($startDate !== null && $endDate !== null && $endDate <= $startDate) {
            $endDate = null;
        }

        return [
            'event_id' => $eventId,
            'name' => trim((string) ($conference['name'] ?? '')),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'platform' => 'ClickMeeting',
            'meeting_link' => $clickMeetingService->extractRoomUrl($conference),
            'presenter_meeting_link' => $clickMeetingService->extractPresenterMeetingLink($conference),
        ];
    }

    /**
     * Kopiuje grafikę z oferty szkolenia do katalogu grafik kursu.
     */
    private function copyCourseImageFromTrainingOffer(int $trainingOfferId, Course $course): ?string
    {
        $offer = TrainingOffer::query()->find($trainingOfferId);
        if (! $offer || empty($offer->image) || ! Storage::disk('public')->exists($offer->image)) {
            return null;
        }

        $directory = storage_path('app/public/courses/images');
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            Log::error('Nie można utworzyć katalogu grafik kursów przy kopiowaniu z oferty', [
                'course_id' => $course->id,
                'training_offer_id' => $trainingOfferId,
                'directory' => $directory,
            ]);

            return null;
        }

        $extension = pathinfo($offer->image, PATHINFO_EXTENSION) ?: 'jpg';
        $randomSuffix = substr(md5(uniqid((string) mt_rand(), true)), 0, 6);
        $imageFileName = "course_{$course->id}_{$randomSuffix}.{$extension}";
        $imagePath = 'courses/images/'.$imageFileName;

        if (! Storage::disk('public')->copy($offer->image, $imagePath)) {
            Log::error('Nie udało się skopiować grafiki oferty do kursu', [
                'course_id' => $course->id,
                'training_offer_id' => $trainingOfferId,
                'source' => $offer->image,
                'target' => $imagePath,
            ]);

            return null;
        }

        return $imagePath;
    }

    /**
     * Radio „Wejście do pokoju”: dokładnie jedna opcja → dwie wzajemnie wykluczające flagi w DB.
     *
     * @return array{clickmeeting_join_enabled: bool, embed_on_pnedu: bool, embed_email_link_enabled: bool}
     */
    private function resolveLiveRoomFlags(\Illuminate\Http\Request $request): array
    {
        $mode = (string) $request->input('live_room_mode', 'clickmeeting');
        if (! in_array($mode, ['clickmeeting', 'embed_pnedu'], true)) {
            $mode = 'clickmeeting';
        }

        return [
            'clickmeeting_join_enabled' => $mode === 'clickmeeting',
            'embed_on_pnedu' => $mode === 'embed_pnedu',
            'embed_email_link_enabled' => $mode === 'embed_pnedu'
                && $request->boolean('embed_email_link_enabled'),
        ];
    }

    private function syncClickMeetingThankYouPage(Course $course, Request $request): ?string
    {
        if ($request->type !== 'online' || ! $this->isClickMeetingPlatform($request->platform)) {
            return null;
        }

        $eventId = $request->filled('clickmeeting_event_id')
            ? trim((string) $request->clickmeeting_event_id)
            : '';

        if ($eventId === '') {
            return null;
        }

        /** @var ClickMeetingService $clickMeeting */
        $clickMeeting = app(ClickMeetingService::class);
        $thankYouUrl = $clickMeeting->buildPostTrainingThankYouUrl((int) $course->id);
        $result = $clickMeeting->updateThankYouPageUrl($eventId, $thankYouUrl);

        if ($result['success'] ?? false) {
            return null;
        }

        Log::warning('CoursesController: ClickMeeting thank you page sync failed', [
            'course_id' => $course->id,
            'event_id' => $eventId,
            'thank_you_page_url' => $thankYouUrl,
            'error' => $result['error'] ?? 'unknown',
        ]);

        return 'Szkolenie zapisano, ale nie udało się ustawić strony podziękowania w ClickMeeting: '
            .($result['error'] ?? 'nieznany błąd API.');
    }

    private function syncClickMeetingPresenterLink(Course $course, Request $request): ?string
    {
        if ($request->type !== 'online' || ! $request->filled('clickmeeting_event_id')) {
            return null;
        }

        $course->unsetRelation('onlineDetails');
        $result = app(ClickMeetingCourseRoomUrlSyncService::class)->refreshPresenterLink($course);
        if ($result['success'] ?? false) {
            return null;
        }

        return 'Szkolenie zapisano, ale nie udało się pobrać linku prezentera z ClickMeeting: '
            .($result['error'] ?? 'nieznany błąd API.');
    }

    private function appendCourseSaveWarnings(
        RedirectResponse $redirect,
        ?string $imageUploadWarning,
        ?string $clickMeetingThankYouWarning,
        ?string $presenterWarning = null,
    ): RedirectResponse {
        $warnings = array_values(array_filter([
            $imageUploadWarning,
            $clickMeetingThankYouWarning,
            $presenterWarning,
        ]));

        if ($warnings === []) {
            return $redirect;
        }

        return $redirect->with('warning', implode(' ', $warnings));
    }

    private function isClickMeetingPlatform(mixed $platform): bool
    {
        return str_contains(strtolower(trim((string) $platform)), 'clickmeeting');
    }
}
