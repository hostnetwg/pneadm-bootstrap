<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\FormOrder;
use App\Models\OnlinePaymentOrder;
use App\Services\FormOrderAccessExtensionService;
use App\Services\FormOrderAdminParticipantService;
use App\Services\FormOrderCancellationService;
use App\Services\FormOrderPneduProvisionService;
use App\Services\IfirmaAccountingMonthSyncService;
use App\Services\IfirmaApiService;
use App\Services\IfirmaFormOrderKsefBackgroundService;
use App\Services\IfirmaFormOrderKsefSubmissionService;
use App\Services\PubligoApiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

class FormOrdersController extends Controller
{
    /**
     * Wyświetla listę zamówień z tabeli form_orders (baza pneadm)
     */
    public function index(Request $request)
    {
        // Liczba rekordów na stronę (domyślnie 50)
        $perPage = $request->get('per_page', 50);
        $search = $request->get('search', '');
        $invoiceSearch = trim((string) $request->get('invoice_search', ''));
        // Domyślnie dokładne dopasowanie (jak accounting/debtors), gdy formularz faktury jest używany.
        $invoiceSearchExact = $invoiceSearch !== ''
            ? $request->boolean('invoice_search_exact')
            : true;
        $orderIdFilter = trim((string) $request->get('order_id', ''));
        $courseIdFilter = trim((string) $request->get('course_id', ''));
        // Status przetwarzania — dwa NIEZALEŻNE źródła (nie łączymy ich AND):
        //  - 'quick'  => wyłącznie górne buttony. Brak parametru → domyślnie handling.
        //                Explicit: all | handling | processed | archival | cancelled
        //                (legacy: quick=new → handling; quick='' → all)
        //  - 'filter' => wyłącznie pole „Przetwarzanie” w formularzu (+ pozostałe pola formularza).
        //                Formularz zawsze wysyła quick=all, więc nie dziedziczy kolejki z buttonów.
        //                Dozwolone: '' | handling | new | needs_invoice | processed | cancelled | handling_all
        $filter = $request->get('filter', '');
        $filter = in_array($filter, ['new', 'needs_invoice', 'processed', 'cancelled', 'handling', 'handling_all'], true) ? $filter : '';
        $invoiceSearchActive = $invoiceSearch !== '';
        // Wyszukiwarka FV/KSeF zawsze w całej bazie — bez kolejki „Do obsługi” / innych filtrów przetwarzania.
        if ($invoiceSearchActive) {
            $filter = '';
        }
        $formSearchActive = $this->isFormSearchActive($request, $filter) || $invoiceSearchActive;
        // Przy aktywnym formularzu ignorujemy szybki filtr (nawet w starych URL z obu parametrami).
        $quickFilter = $formSearchActive ? '' : $this->resolveQuickFilter($request);
        if ($formSearchActive && $request->get('quick') !== 'all' && $request->get('quick') !== '') {
            // UI: po Szukaj pokaż „Szybki filtr: Wszystkie”, nie stary handling z buttona.
            $quickFilterForUi = '';
        } else {
            $quickFilterForUi = $formSearchActive ? '' : $quickFilter;
        }
        $quickFilter = $quickFilterForUi;

        // Osobny checkbox formularza: "Tylko archiwalne" = minęła data zakończenia szkolenia.
        // Łączy się (AND) z listą "Przetwarzanie" i pozostałymi filtrami — daje więcej kombinacji.
        // Przy wyszukiwaniu FV/KSeF wyłączamy też „tylko archiwalne”, żeby nie ucinać trafień.
        $archivalOnly = $invoiceSearchActive ? false : $request->boolean('archival');

        $orderIdForExact = (ctype_digit($orderIdFilter) && $orderIdFilter !== '' && (int) $orderIdFilter > 0)
            ? (int) $orderIdFilter
            : null;

        $courseIdForPanel = (ctype_digit($courseIdFilter) && $courseIdFilter !== '' && (int) $courseIdFilter > 0)
            ? (int) $courseIdFilter
            : null;

        // Budujemy zapytanie używając modelu Eloquent
        $query = FormOrder::query();

        // Albo szybki button, albo pole formularza „Przetwarzanie” — nigdy oba naraz.
        // invoice_search: bez filtra przetwarzania (cała baza).
        if ($invoiceSearchActive) {
            // brak scope processing
        } elseif ($formSearchActive) {
            $this->applyProcessingFilter($query, $filter);
        } else {
            $this->applyProcessingFilter($query, $quickFilter);
        }

        // Checkbox "Tylko archiwalne" z formularza — dokłada warunek po terminie szkolenia.
        if ($archivalOnly) {
            $this->applyArchivalScope($query);
        }

        // Konkretne ID zamówienia (priorytet nad polem „Wyszukaj”) — dokładnie jeden rekord lub brak
        if ($orderIdForExact !== null) {
            $query->whereKey($orderIdForExact);
        } elseif (! empty($search)) {
            // Wyszukiwanie jeśli podano frazę (m.in. uczestnicy z form_order_participants)
            $searchTrimmed = trim($search);
            $searchAsCourseId = (ctype_digit($searchTrimmed) && $searchTrimmed !== '') ? (int) $searchTrimmed : null;

            $query->where(function ($q) use ($search, $searchAsCourseId) {
                $q->whereHas('primaryParticipant', function ($pq) use ($search) {
                    $pq->where('participant_firstname', 'LIKE', "%{$search}%")
                        ->orWhere('participant_lastname', 'LIKE', "%{$search}%")
                        ->orWhere('participant_email', 'LIKE', "%{$search}%");
                })
                    ->orWhere('orderer_email', 'LIKE', "%{$search}%")
                    ->orWhere('product_name', 'LIKE', "%{$search}%")
                    ->orWhere('invoice_number', 'LIKE', "%{$search}%")
                    ->orWhere('ksef_number', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%")
                    ->orWhere('id', 'LIKE', "%{$search}%")
                    ->orWhere('publigo_product_id', 'LIKE', "%{$search}%")
                    ->when($searchAsCourseId !== null, function ($sub) use ($searchAsCourseId) {
                        return $sub->orWhere('product_id', $searchAsCourseId);
                    })
                    // Wyszukiwanie po danych nabywcy
                    ->orWhere('buyer_name', 'LIKE', "%{$search}%")
                    ->orWhere('buyer_address', 'LIKE', "%{$search}%")
                    ->orWhere('buyer_postal_code', 'LIKE', "%{$search}%")
                    ->orWhere('buyer_city', 'LIKE', "%{$search}%")
                    ->orWhere('buyer_nip', 'LIKE', "%{$search}%")
                    // Wyszukiwanie po danych odbiorcy
                    ->orWhere('recipient_name', 'LIKE', "%{$search}%")
                    ->orWhere('recipient_address', 'LIKE', "%{$search}%")
                    ->orWhere('recipient_postal_code', 'LIKE', "%{$search}%")
                    ->orWhere('recipient_city', 'LIKE', "%{$search}%")
                    ->orWhere('recipient_nip', 'LIKE', "%{$search}%")
                    ->orWhere('fb_source', 'LIKE', "%{$search}%")
                    ->orWhereHas('marketingCampaign', function ($mq) use ($search) {
                        $mq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('campaign_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Osobna wyszukiwarka numeru faktury (klasyczny + KSeF)
        if ($invoiceSearch !== '') {
            $query->where(function ($q) use ($invoiceSearch, $invoiceSearchExact) {
                if ($invoiceSearchExact) {
                    $q->where('invoice_number', $invoiceSearch)
                        ->orWhere('ksef_number', $invoiceSearch);
                } else {
                    $q->where('invoice_number', 'LIKE', "%{$invoiceSearch}%")
                        ->orWhere('ksef_number', 'LIKE', "%{$invoiceSearch}%");
                }
            });
        }

        // ID szkolenia w panelu (courses.id): form_orders.product_id lub publigo_product_id = courses.id_old
        if ($courseIdForPanel !== null) {
            $ot = (new FormOrder)->getTable();
            $query->where(function ($q) use ($courseIdForPanel, $ot) {
                $q->where($ot.'.product_id', $courseIdForPanel)
                    ->orWhereExists(function ($sub) use ($courseIdForPanel, $ot) {
                        $sub->select(DB::raw(1))
                            ->from('courses')
                            ->where('courses.id', $courseIdForPanel)
                            ->whereNotNull('courses.id_old')
                            ->where('courses.id_old', '!=', '')
                            ->whereColumn('courses.id_old', $ot.'.publigo_product_id');
                    });
            });
        }

        $settlementRaw = (string) $request->get('settlement', '');
        $settlementFilter = in_array($settlementRaw, ['deferred', 'online'], true) ? $settlementRaw : '';
        $formOrdersTable = (new FormOrder)->getTable();
        if ($settlementFilter === 'deferred') {
            $query->where(function ($q) use ($formOrdersTable) {
                $q->where($formOrdersTable.'.payment_mode', FormOrder::PAYMENT_MODE_DEFERRED_INVOICE)
                    ->orWhereNull($formOrdersTable.'.payment_mode');
            });
        } elseif ($settlementFilter === 'online') {
            $query->where($formOrdersTable.'.payment_mode', FormOrder::PAYMENT_MODE_ONLINE_GATEWAY);
        }

        /*
         * Podfiltr statusu płatności online — wyłącznie przy settlement=online.
         * Źródło: online_payment_orders.status (odpowiedź bramki), spójnie z /online-payment-orders.
         * - in_progress: pending + created (jeszcze możliwa dokończenie wpłaty)
         * - paid: opłacone
         * - cancelled_or_failed: anulowane lub błąd (zamknięte bez sukcesu)
         */
        $opoStatusRaw = (string) $request->get('opo_status', '');
        $allowedOpo = ['in_progress', 'paid', 'cancelled_or_failed'];
        $opoStatusFilter = ($settlementFilter === 'online' && in_array($opoStatusRaw, $allowedOpo, true))
            ? $opoStatusRaw
            : '';
        if ($opoStatusFilter === 'in_progress') {
            $query->whereHas('onlinePaymentOrders', function ($q) {
                $q->whereIn('status', [
                    OnlinePaymentOrder::STATUS_PENDING,
                    OnlinePaymentOrder::STATUS_CREATED,
                ]);
            });
        } elseif ($opoStatusFilter === 'paid') {
            $query->whereHas('onlinePaymentOrders', function ($q) {
                $q->where('status', OnlinePaymentOrder::STATUS_PAID);
            });
        } elseif ($opoStatusFilter === 'cancelled_or_failed') {
            $query->whereHas('onlinePaymentOrders', function ($q) {
                $q->whereIn('status', [
                    OnlinePaymentOrder::STATUS_CANCELLED,
                    OnlinePaymentOrder::STATUS_FAILED,
                ]);
            });
        }

        // Porzucona płatność online (Etap 4) — niezależnie od opo_status; AND z pozostałymi filtrami.
        $abandonedOnlineFilter = $request->boolean('abandoned_online');
        if ($abandonedOnlineFilter) {
            $query->abandonedUnpaidOnline();
        }

        $placementFilterRaw = (string) $request->get('placement', '');
        $allowedPlacementFilters = ['dashboard_sidebar', 'other'];
        $placementFilter = in_array($placementFilterRaw, $allowedPlacementFilters, true) ? $placementFilterRaw : '';
        if ($placementFilter !== '' && Schema::hasColumn($formOrdersTable, 'conversion_placement')) {
            if ($placementFilter === 'dashboard_sidebar') {
                $query->where($formOrdersTable.'.conversion_placement', FormOrder::CONVERSION_PLACEMENT_DASHBOARD_SIDEBAR);
            } elseif ($placementFilter === 'other') {
                $query->where(function ($q) use ($formOrdersTable) {
                    $q->whereNull($formOrdersTable.'.conversion_placement')
                        ->orWhere($formOrdersTable.'.conversion_placement', '')
                        ->orWhere($formOrdersTable.'.conversion_placement', '!=', FormOrder::CONVERSION_PLACEMENT_DASHBOARD_SIDEBAR);
                });
            }
        }

        $dateFromFilter = trim((string) $request->get('date_from', ''));
        $dateToFilter = trim((string) $request->get('date_to', ''));
        if ($dateFromFilter !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFromFilter)) {
            $dateFromFilter = '';
        }
        if ($dateToFilter !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateToFilter)) {
            $dateToFilter = '';
        }

        $dateRangeError = null;
        $orderDateTz = config('app.timezone', 'Europe/Warsaw');
        if ($dateFromFilter !== '' && $dateToFilter !== '') {
            $fromLocal = Carbon::parse($dateFromFilter, $orderDateTz)->startOfDay();
            $toLocal = Carbon::parse($dateToFilter, $orderDateTz)->startOfDay();
            if ($fromLocal->greaterThan($toLocal)) {
                $dateRangeError = 'Data „od” nie może być późniejsza niż data „do”.';
            }
        }

        // order_date w bazie = UTC; granice dnia liczymy w strefie aplikacji (jak statystyki „dziś/wczoraj”).
        if ($dateRangeError === null) {
            if ($dateFromFilter !== '') {
                $fromUtc = Carbon::parse($dateFromFilter, $orderDateTz)->startOfDay()->utc();
                $query->where($formOrdersTable.'.order_date', '>=', $fromUtc->format('Y-m-d H:i:s'));
            }
            if ($dateToFilter !== '') {
                $toUtc = Carbon::parse($dateToFilter, $orderDateTz)->endOfDay()->utc();
                $query->where($formOrdersTable.'.order_date', '<=', $toUtc->format('Y-m-d H:i:s'));
            }
        }

        // Pobieramy dane z paginacją lub wszystkie rekordy (primaryParticipant – dane uczestnika z form_order_participants)
        if ($perPage === 'all') {
            $zamowienia = $query->with(['marketingCampaign.sourceType', 'primaryParticipant', 'participants', 'onlinePaymentOrders', 'orderItems.recipients.fulfillments', 'course.instructor', 'activeDebtCases'])->orderByDesc('id')->get();
            // Tworzymy własny obiekt paginacji dla wszystkich rekordów
            $zamowienia = new \Illuminate\Pagination\LengthAwarePaginator(
                $zamowienia,
                $zamowienia->count(),
                $zamowienia->count(),
                1,
                ['path' => request()->url(), 'pageName' => 'page']
            );
        } else {
            $zamowienia = $query->with(['marketingCampaign.sourceType', 'primaryParticipant', 'participants', 'onlinePaymentOrders', 'orderItems.recipients.fulfillments', 'course.instructor', 'activeDebtCases'])->orderByDesc('id')->paginate($perPage);
        }

        // Pobierz informacje o duplikatach dla wyświetlanych zamówień (cache 60 s — pełny skan jest drogi)
        $duplicateInfo = [];
        $duplicateGroups = Cache::remember('form_orders.duplicate_groups.v2', 60, function () {
            return FormOrder::duplicates()->get();
        });
        foreach ($duplicateGroups as $group) {
            $orderIds = explode(',', $group->order_ids);
            foreach ($orderIds as $orderId) {
                $duplicateInfo[$orderId] = [
                    'count' => $group->duplicate_count,
                    'is_duplicate' => true,
                    'group_email' => $group->participant_email,
                    'group_product_id' => $group->duplicate_course_key,
                ];
            }
        }

        // Liczniki badge / pasek statystyk — dopiero po liście (AJAX /form-orders/index-stats).
        return view('form-orders.index', compact(
            'zamowienia',
            'perPage',
            'search',
            'invoiceSearch',
            'invoiceSearchExact',
            'orderIdFilter',
            'courseIdFilter',
            'quickFilter',
            'filter',
            'archivalOnly',
            'settlementFilter',
            'opoStatusFilter',
            'abandonedOnlineFilter',
            'placementFilter',
            'dateFromFilter',
            'dateToFilter',
            'dateRangeError',
            'duplicateInfo'
        ));
    }

    /**
     * JSON liczników szybkich filtrów i paska statystyk (ładowane po liście zamówień).
     */
    public function indexStats()
    {
        $badgeStats = $this->cachedIndexBadgeStats();
        $duplicateGroups = Cache::remember('form_orders.duplicate_groups.v2', 60, function () {
            return FormOrder::duplicates()->get();
        });

        return response()->json([
            'handling_count' => $badgeStats['handlingCount'],
            'processed_count' => $badgeStats['processedCount'],
            'archival_count' => $badgeStats['archivalCount'],
            'cancelled_count' => $badgeStats['cancelledCount'],
            'total_duplicate_groups' => $duplicateGroups->count(),
            'urgent_duplicates' => $this->countUrgentDuplicateGroups($duplicateGroups),
            'stats' => $badgeStats['stats'],
        ]);
    }

    /**
     * Brak ?quick → Do obsługi (aktywne). Explicit ?quick=all (lub '') → wszystkie.
     */
    private function resolveQuickFilter(Request $request): string
    {
        if (! $request->has('quick')) {
            return 'handling';
        }

        $quickFilter = (string) $request->get('quick', '');
        if ($quickFilter === 'new') {
            return 'handling';
        }
        if ($quickFilter === 'all' || $quickFilter === '') {
            return '';
        }

        return in_array($quickFilter, ['handling', 'processed', 'archival', 'cancelled'], true)
            ? $quickFilter
            : '';
    }

    /**
     * Czy użytkownik uruchomił wyszukiwanie przez formularz.
     * Jeśli tak, ignorujemy szybki filtr z buttonów (quick).
     */
    private function isFormSearchActive(Request $request, string $filter): bool
    {
        return $request->filled('search')
            || $request->filled('invoice_search')
            || $request->filled('order_id')
            || $request->filled('course_id')
            || $request->filled('settlement')
            || $request->filled('opo_status')
            || $request->boolean('abandoned_online')
            || $request->filled('placement')
            || $filter !== ''
            || $request->boolean('archival')
            || $request->filled('date_from')
            || $request->filled('date_to');
    }

    /**
     * @return array{archivalCount: int, handlingCount: int, processedCount: int, cancelledCount: int, stats: array<string, float|int>}
     */
    private function cachedIndexBadgeStats(): array
    {
        return Cache::remember('form_orders.index.badge_stats.v1', 30, function () {
            $archivalCount = FormOrder::needsHandling()
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('courses')
                        ->where('courses.end_date', '<', Carbon::now())
                        ->where(function ($match) {
                            $match->whereColumn('courses.id', 'form_orders.product_id')
                                ->orWhere(function ($legacy) {
                                    $legacy->where('courses.source_id_old', '=', 'certgen_Publigo')
                                        ->whereNotNull('courses.id_old')
                                        ->where('courses.id_old', '!=', '')
                                        ->whereColumn('courses.id_old', 'form_orders.publigo_product_id');
                                });
                        });
                })
                ->count();

            $handlingCount = FormOrder::needsActiveHandling()->count();
            $legacyBacklogCount = FormOrder::needsHandling()->count();
            $processedCount = FormOrder::processed()->count();
            $cancelledCount = FormOrder::cancelled()->count();

            $tz = config('app.timezone', 'Europe/Warsaw');
            $todayLocal = Carbon::today($tz);
            $yesterdayLocal = Carbon::yesterday($tz);
            $todayStartUtc = $todayLocal->copy()->startOfDay()->utc();
            $tomorrowStartUtc = $todayLocal->copy()->addDay()->startOfDay()->utc();
            $yesterdayStartUtc = $yesterdayLocal->copy()->startOfDay()->utc();

            $stats = [
                'total' => FormOrder::count(),
                'handling' => $handlingCount,
                'handling_backlog' => $legacyBacklogCount,
                'yesterday' => FormOrder::where('order_date', '>=', $yesterdayStartUtc->format('Y-m-d H:i:s'))
                    ->where('order_date', '<', $todayStartUtc->format('Y-m-d H:i:s'))
                    ->count(),
                'today' => FormOrder::where('order_date', '>=', $todayStartUtc->format('Y-m-d H:i:s'))
                    ->where('order_date', '<', $tomorrowStartUtc->format('Y-m-d H:i:s'))
                    ->count(),
                'archival' => $archivalCount,
                'sales_value' => (float) FormOrder::withInvoice()->sum('product_price'),
                'avg_price' => (float) (FormOrder::withInvoice()->avg('product_price') ?: 0),
            ];

            if (Schema::hasColumn((new FormOrder)->getTable(), 'conversion_placement')) {
                $sidebarPlacement = FormOrder::CONVERSION_PLACEMENT_DASHBOARD_SIDEBAR;
                $stats['dashboard_sidebar_total'] = FormOrder::where('conversion_placement', $sidebarPlacement)->count();
                $stats['dashboard_sidebar_invoiced'] = FormOrder::withInvoice()
                    ->where('conversion_placement', $sidebarPlacement)
                    ->count();
                $stats['dashboard_sidebar_sales'] = (float) FormOrder::withInvoice()
                    ->where('conversion_placement', $sidebarPlacement)
                    ->sum('product_price');
                $stats['other_placement_total'] = FormOrder::where(function ($q) use ($sidebarPlacement) {
                    $q->whereNull('conversion_placement')
                        ->orWhere('conversion_placement', '')
                        ->orWhere('conversion_placement', '!=', $sidebarPlacement);
                })->count();
                $stats['other_placement_invoiced'] = FormOrder::withInvoice()
                    ->where(function ($q) use ($sidebarPlacement) {
                        $q->whereNull('conversion_placement')
                            ->orWhere('conversion_placement', '')
                            ->orWhere('conversion_placement', '!=', $sidebarPlacement);
                    })
                    ->count();
            }

            return [
                'archivalCount' => $archivalCount,
                'handlingCount' => $handlingCount,
                'processedCount' => $processedCount,
                'cancelledCount' => $cancelledCount,
                'stats' => $stats,
            ];
        });
    }

    /**
     * Dokłada do zapytania warunek statusu przetwarzania zamówienia.
     * Wartości: '' (brak filtra) | 'new' (brak dostępu uczestnika(ów) na szkoleniu, nieanulowane)
     * | 'needs_invoice' (brak FV i brak zwolnienia z FV, nieanulowane)
     * | 'handling' (brak FV i/lub brak pełnego dostępu uczestników, nieanulowane)
     * | 'processed' (wszyscy uczestnicy na szkoleniu, nieanulowane)
     * | 'cancelled' (cancelled_at ustawione)
     * | 'archival' (do obsługi ORAZ po terminie — odpowiednik formularza:
     *   "Do obsługi" + zaznaczony checkbox "Archiwalne").
     */
    private function applyProcessingFilter($query, string $value): void
    {
        if ($value === 'new') {
            $query->new();
        } elseif ($value === 'needs_invoice') {
            $query->needsInvoice();
        } elseif ($value === 'handling') {
            $query->needsActiveHandling();
        } elseif ($value === 'handling_all') {
            $query->needsHandling();
        } elseif ($value === 'processed') {
            $query->processed();
        } elseif ($value === 'cancelled') {
            $query->cancelled();
        } elseif ($value === 'archival') {
            // Skrót przycisku = dokładnie to samo co formularz: Do obsługi + Archiwalne.
            $query->needsHandling();
            $this->applyArchivalScope($query);
        }
    }

    /**
     * Dokłada do zapytania wyłącznie warunek "archiwalne" = minęła data i godzina
     * zakończenia szkolenia (courses.end_date < teraz). Używane przez checkbox
     * formularza oraz jako część skrótu przycisku "Archiwalne". Nie nakłada warunku
     * faktury — dzięki temu łączy się dowolnie z filtrem przetwarzania.
     */
    private function applyArchivalScope($query): void
    {
        $query->whereExists(function ($sub) {
            $sub->select(DB::raw(1))
                ->from('courses')
                ->where('courses.end_date', '<', Carbon::now())
                ->where(function ($match) {
                    $match->whereColumn('courses.id', 'form_orders.product_id')
                        ->orWhere(function ($legacy) {
                            $legacy->where('courses.source_id_old', '=', 'certgen_Publigo')
                                ->whereNotNull('courses.id_old')
                                ->where('courses.id_old', '!=', '')
                                ->whereColumn('courses.id_old', 'form_orders.publigo_product_id');
                        });
                });
        });
    }

    /**
     * Endpoint AJAX do wyszukiwania kursów dla selecta szkolenia.
     * Zwraca listę kursów filtrowanych do źródła Publigo (spójność z create/store).
     */
    public function searchCourses(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $limit = (int) $request->input('limit', 30);
        $limit = max(1, min($limit, 100));
        $includeArchived = filter_var($request->input('include_archived', false), FILTER_VALIDATE_BOOLEAN);

        // Filtr archiwalnych kursów ignorujemy gdy admin coś wpisał — wyszukiwanie zawsze
        // przeszukuje pełen zbiór (inaczej szukanie po tytule/ID kursu z przeszłości
        // dawałoby pustą listę i frustrację).
        $applyArchivedFilter = ! $includeArchived && $q === '';

        $query = \App\Models\Course::query()
            ->with([
                'instructor:id,title,first_name,last_name',
                'priceVariants' => function ($q) {
                    $q->orderByDesc('is_active')->orderBy('id');
                },
            ])
            // Form-orders dotyczą płatnych szkoleń (zarówno nowych pneadm,
            // jak i historycznych z Publigo). Nie filtrujemy po source_id_old,
            // żeby były widoczne także nadchodzące kursy bez powiązania z Publigo.
            ->where('is_paid', 1)
            ->select('id', 'id_old', 'title', 'start_date', 'end_date', 'instructor_id');

        if ($q !== '') {
            $query->whereMatchesAdminSelectSearch($q);
        }

        $now = now();

        if ($applyArchivedFilter) {
            // Tylko upcoming (start w przyszłości) + ongoing (start w przeszłości,
            // end jeszcze nie minął). Brak start_date traktujemy jako bez kategorii.
            $query->where(function ($w) use ($now) {
                $w->where('start_date', '>=', $now)
                    ->orWhere(function ($w2) use ($now) {
                        $w2->whereNotNull('end_date')
                            ->where('start_date', '<=', $now)
                            ->where('end_date', '>=', $now);
                    });
            });
        }

        // Sortowanie: nadchodzące kursy najpierw (start_date >= dziś), potem najnowsze archiwalne,
        // na końcu te bez daty.
        $today = $now->format('Y-m-d');
        $courses = $query
            ->orderByRaw('start_date IS NULL')
            ->orderByRaw('CASE WHEN start_date >= ? THEN 0 ELSE 1 END', [$today])
            ->orderByRaw('CASE WHEN start_date >= ? THEN start_date END ASC', [$today])
            ->orderByRaw('CASE WHEN start_date <  ? THEN start_date END DESC', [$today])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'items' => $courses->map(function ($c) {
                $variants = $c->priceVariants ?? collect();
                $defaultVariant = $variants->firstWhere('is_active', true);
                if (! $defaultVariant && $variants->count() === 1) {
                    $defaultVariant = $variants->first();
                }

                $tz = config('app.timezone');

                return [
                    'value' => (string) $c->id,
                    'id' => (int) $c->id,
                    'id_hash' => '#'.$c->id,
                    'id_old' => (string) ($c->id_old ?? ''),
                    'title_text' => $c->plainTitle(''),
                    'title_html' => (string) $c->title,
                    'start_date' => $c->start_date ? $c->start_date->copy()->timezone($tz)->format('Y-m-d H:i') : null,
                    'end_date' => $c->end_date ? $c->end_date->copy()->timezone($tz)->format('Y-m-d H:i') : null,
                    'status' => $c->getLifecycleStatus(),
                    'instructor' => $c->instructor
                        ? trim(($c->instructor->title ? $c->instructor->title.' ' : '').$c->instructor->first_name.' '.$c->instructor->last_name)
                        : '',
                    'default_price' => $defaultVariant
                        ? number_format((float) $defaultVariant->getCurrentPrice(), 2, '.', '')
                        : null,
                    'default_price_flat' => (bool) ($defaultVariant->flat_order_price ?? false),
                    'default_variant_name' => $defaultVariant?->name,
                    'default_variant_active' => $defaultVariant ? (bool) $defaultVariant->is_active : null,
                ];
            })->values(),
        ]);
    }

    /**
     * Wyszukiwanie kursów online (katalog products) do edycji zamówienia produktowego.
     */
    public function searchCatalogProducts(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $limit = max(1, min((int) $request->input('limit', 30), 100));

        $query = \App\Models\Product::query()
            ->with(['defaultOffer.activePrices'])
            ->where('type', \App\Models\Product::TYPE_ONLINE_COURSE);

        if ($q !== '') {
            $query->where(function ($inner) use ($q) {
                $inner->where('name', 'like', '%'.$q.'%')
                    ->orWhere('slug', 'like', '%'.$q.'%')
                    ->orWhere('sku', 'like', '%'.$q.'%');
                if (ctype_digit($q)) {
                    $inner->orWhere('id', (int) $q)
                        ->orWhere('resource_id', (int) $q);
                }
            });
        } else {
            $query->where('is_active', true);
        }

        $products = $query
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return response()->json([
            'items' => $products->map(function (\App\Models\Product $product) {
                $prices = $this->catalogProductPriceOptions($product);
                $price = $prices[0] ?? null;

                return [
                    'value' => (string) $product->id,
                    'id' => (int) $product->id,
                    'id_hash' => '#'.$product->id,
                    'id_old' => '',
                    'title_text' => (string) $product->name,
                    'title_html' => (string) $product->name,
                    'start_date' => null,
                    'end_date' => null,
                    // Bez statusu cyklu życia (upcoming/ongoing/archived) — to ma sens tylko dla courses z datami.
                    'status' => '',
                    'instructor' => '',
                    'default_price' => $price['amount'] ?? null,
                    'default_price_id' => $price['id'] ?? null,
                    'default_variant_name' => $price['name'] ?? null,
                    'default_variant_active' => $price ? true : null,
                    'prices' => $prices,
                ];
            })->values(),
        ]);
    }

    /**
     * Aktywne (płatne) warianty ceny produktu katalogowego — do selecta w ADM.
     */
    public function catalogProductPrices(\App\Models\Product $product)
    {
        abort_unless($product->type === \App\Models\Product::TYPE_ONLINE_COURSE, 404);

        $product->load(['defaultOffer.activePrices', 'offers.activePrices']);

        return response()->json([
            'product_id' => (int) $product->id,
            'prices' => $this->catalogProductPriceOptions($product),
        ]);
    }

    /**
     * Wyświetla formularz tworzenia nowego zamówienia.
     */
    public function create(Request $request)
    {
        // Pobierz kursy z Publigo (source_id_old = 'certgen_Publigo')
        $courses = \App\Models\Course::where('source_id_old', 'certgen_Publigo')
            ->orderBy('start_date', 'desc')
            ->get();

        $prefill = [
            'order_kind' => 'training',
        ];
        $cloneSourceId = null;
        $cloneWarning = null;
        $participantsPrefill = [];
        $sourceOrder = null;

        $cloneFrom = (int) $request->integer('clone_from');
        if ($cloneFrom > 0) {
            $sourceOrder = FormOrder::with([
                'primaryParticipant',
                'participants',
                'orderItems.product',
            ])->find($cloneFrom);

            if (! $sourceOrder) {
                $cloneWarning = 'Nie znaleziono zamówienia do skopiowania.';
            } else {
                $cloneSourceId = $sourceOrder->id;
                $sourceItem = $sourceOrder->orderItems->first();
                $prefill = [
                    'order_kind' => $sourceOrder->isProductOrder() ? 'product' : 'training',
                    'course_id' => $sourceOrder->isProductOrder() ? null : $sourceOrder->product_id,
                    'catalog_product_id' => $sourceOrder->isProductOrder() ? $sourceItem?->product_id : null,
                    'product_price_id' => $sourceOrder->isProductOrder() ? $sourceItem?->product_price_id : null,
                    'product_price' => $sourceOrder->product_price,
                    'orderer_name' => $sourceOrder->orderer_name,
                    'orderer_phone' => $sourceOrder->orderer_phone,
                    'orderer_email' => $sourceOrder->orderer_email,
                    'buyer_name' => $sourceOrder->buyer_name,
                    'buyer_address' => $sourceOrder->buyer_address,
                    'buyer_postal_code' => $sourceOrder->buyer_postal_code,
                    'buyer_city' => $sourceOrder->buyer_city,
                    'buyer_nip' => $sourceOrder->buyer_nip,
                    'recipient_name' => $sourceOrder->recipient_name,
                    'recipient_address' => $sourceOrder->recipient_address,
                    'recipient_postal_code' => $sourceOrder->recipient_postal_code,
                    'recipient_city' => $sourceOrder->recipient_city,
                    'recipient_nip' => $sourceOrder->recipient_nip,
                    'invoice_notes' => $sourceOrder->invoice_notes,
                    'invoice_payment_delay' => $sourceOrder->invoice_payment_delay,
                    'notes' => $sourceOrder->notes,
                ];
                $participantsPrefill = app(FormOrderAdminParticipantService::class)->rowsFromFormOrder($sourceOrder);
            }
        }

        $requestedKind = (string) $request->input('order_kind', '');
        if (in_array($requestedKind, ['training', 'product'], true)) {
            $prefill['order_kind'] = $requestedKind;
        }
        $prefill['order_kind'] = old('order_kind', $prefill['order_kind'] ?? 'training');

        $courseIdFromQuery = (int) $request->integer('course_id');
        if ($courseIdFromQuery > 0 && empty($prefill['course_id']) && $prefill['order_kind'] === 'training') {
            $prefill['course_id'] = $courseIdFromQuery;
        }

        $selectedCourse = null;
        if ($prefill['order_kind'] === 'training' && ! empty($prefill['course_id'])) {
            $selectedCourse = \App\Models\Course::with(['priceVariants' => function ($q) {
                $q->where('is_active', true)->orderBy('id');
            }])->find((int) $prefill['course_id']);
            if ($selectedCourse && empty($prefill['product_price'])) {
                $variant = $selectedCourse->priceVariants->first();
                if ($variant && method_exists($variant, 'getCurrentPrice')) {
                    $prefill['product_price'] = $variant->getCurrentPrice();
                }
            }
        }

        $selectedCatalogProduct = null;
        $catalogPriceOptions = [];
        if ($prefill['order_kind'] === 'product' && ! empty($prefill['catalog_product_id'])) {
            $selectedCatalogProduct = \App\Models\Product::query()
                ->with(['defaultOffer.activePrices', 'offers.activePrices'])
                ->find((int) $prefill['catalog_product_id']);
            if ($selectedCatalogProduct) {
                $catalogPriceOptions = $this->catalogProductPriceOptions($selectedCatalogProduct);
                if (empty($prefill['product_price_id']) && ! empty($catalogPriceOptions[0]['id'])) {
                    $prefill['product_price_id'] = $catalogPriceOptions[0]['id'];
                }
                if (empty($prefill['product_price']) && ! empty($catalogPriceOptions[0]['amount'])) {
                    $prefill['product_price'] = $catalogPriceOptions[0]['amount'];
                }
            }
        }

        $flatOrderPrice = $sourceOrder
            ? (bool) $sourceOrder->flat_order_price
            : (bool) ($selectedCourse?->priceVariants->first()?->flat_order_price ?? false);

        $participantUnitPrice = null;
        if (! empty($prefill['product_price'])) {
            $count = max(1, count($participantsPrefill));
            $participantUnitPrice = ($prefill['order_kind'] === 'product' || $flatOrderPrice)
                ? round((float) $prefill['product_price'], 2)
                : round(((float) $prefill['product_price']) / $count, 2);

            if ($prefill['order_kind'] === 'product' && ! empty($prefill['product_price_id'])) {
                $selectedPriceAmount = collect($catalogPriceOptions)
                    ->firstWhere('id', (int) $prefill['product_price_id'])['amount'] ?? null;
                if ($selectedPriceAmount !== null) {
                    $participantUnitPrice = round((float) $selectedPriceAmount, 2);
                }
            }
        }

        return view('form-orders.create', compact(
            'courses',
            'prefill',
            'cloneSourceId',
            'cloneWarning',
            'selectedCourse',
            'selectedCatalogProduct',
            'catalogPriceOptions',
            'participantsPrefill',
            'participantUnitPrice',
            'flatOrderPrice'
        ));
    }

    /**
     * Zapisuje nowe zamówienie w bazie danych.
     */
    public function store(Request $request)
    {
        try {
            $participantService = app(FormOrderAdminParticipantService::class);
            $orderKind = (string) $request->input('order_kind', 'training');
            if (! in_array($orderKind, ['training', 'product'], true)) {
                $orderKind = 'training';
            }
            $isProduct = $orderKind === 'product';

            $request->validate(array_merge([
                'order_kind' => 'nullable|in:training,product',
                'course_id' => $isProduct ? 'nullable|integer|exists:courses,id' : 'required|exists:courses,id',
                'catalog_product_id' => $isProduct ? 'required|integer|exists:products,id' : 'nullable|integer|exists:products,id',
                'product_price_id' => $isProduct ? 'required|integer|exists:product_prices,id' : 'nullable|integer|exists:product_prices,id',
                'product_name' => 'nullable|string|max:255',
                'product_price' => 'nullable|numeric|min:0',
                'product_description' => 'nullable|string',

                // Dane zamawiającego
                'orderer_name' => 'required|string|max:255',
                'orderer_phone' => 'required|string|max:20',
                'orderer_email' => 'required|email:filter|max:255',

                // Dane nabywcy
                'buyer_name' => 'required|string|max:255',
                'buyer_address' => 'required|string|max:255',
                'buyer_postal_code' => 'required|string|max:10',
                'buyer_city' => 'required|string|max:100',
                'buyer_nip' => 'nullable|string|max:20',

                // Dane odbiorcy
                'recipient_name' => 'nullable|string|max:255',
                'recipient_address' => 'nullable|string|max:255',
                'recipient_postal_code' => 'nullable|string|max:10',
                'recipient_city' => 'nullable|string|max:100',
                'recipient_nip' => 'nullable|string|max:20',

                // Metadane KSeF Podmiot3 (ETAP 1) — patrz docs/KSEF_FORM_ORDERS.md
                'ksef_entity_source' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ENTITY_SOURCES),
                'ksef_additional_entity_role' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ADDITIONAL_ENTITY_ROLES),
                'ksef_additional_entity_id_type' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ADDITIONAL_ENTITY_ID_TYPES),
                'ksef_additional_entity_identifier' => 'nullable|string|max:50',
                'ksef_admin_note' => 'nullable|string',

                // Dane Publigo (opcjonalne)
                'publigo_product_id' => 'nullable|integer',
                'publigo_price_id' => 'nullable|integer',

                // Uwagi do faktury
                'invoice_notes' => 'nullable|string',
                'invoice_payment_delay' => 'nullable|integer|min:0|max:31',

                // Notatki
                'notes' => 'nullable|string',
            ], $participantService->validationRules()), array_merge($participantService->validationMessages(), [
                'catalog_product_id.required' => 'Wybierz kurs online nagrany z listy.',
                'product_price_id.required' => 'Wybierz wariant ceny kursu online.',
            ]));

            $participantRows = $participantService->parseFromRequest($request);
            $participantService->assertEmailsUniqueOnOrder($participantRows);

            if ($isProduct) {
                $formOrder = FormOrder::create([
                    'ident' => FormOrder::generateIdent(),
                    'order_date' => now('UTC'),
                    'order_kind' => 'product',
                    'product_id' => null,
                    'product_name' => '',
                    'product_price' => $request->product_price ?? 0,
                    'flat_order_price' => false,
                    'product_description' => null,
                    'orderer_name' => $request->orderer_name,
                    'orderer_phone' => $request->orderer_phone,
                    'orderer_email' => $request->orderer_email,
                    'buyer_name' => $request->buyer_name,
                    'buyer_address' => $request->buyer_address,
                    'buyer_postal_code' => $request->buyer_postal_code,
                    'buyer_city' => $request->buyer_city,
                    'buyer_nip' => $request->buyer_nip,
                    'recipient_name' => $request->recipient_name,
                    'recipient_address' => $request->recipient_address,
                    'recipient_postal_code' => $request->recipient_postal_code,
                    'recipient_city' => $request->recipient_city,
                    'recipient_nip' => $request->recipient_nip,
                    'ksef_entity_source' => $request->input('ksef_entity_source', FormOrder::KSEF_ENTITY_SOURCE_RECIPIENT),
                    'ksef_additional_entity_role' => $request->input('ksef_additional_entity_role') ?: null,
                    'ksef_additional_entity_id_type' => $request->input('ksef_additional_entity_id_type') ?: null,
                    'ksef_additional_entity_identifier' => $request->input('ksef_additional_entity_identifier') ?: null,
                    'ksef_admin_note' => $request->input('ksef_admin_note') ?: null,
                    'publigo_product_id' => null,
                    'publigo_price_id' => null,
                    'course_price_variant_id' => null,
                    'invoice_notes' => $request->invoice_notes,
                    'invoice_payment_delay' => $request->invoice_payment_delay,
                    'notes' => $request->notes,
                    'payment_mode' => FormOrder::PAYMENT_MODE_DEFERRED_INVOICE,
                    'payment_status' => FormOrder::PAYMENT_STATUS_SUBMITTED,
                    'submission_source' => FormOrder::SUBMISSION_SOURCE_PNEADM_MANUAL,
                    'ip_address' => $request->ip(),
                ]);

                $catalogTotal = $this->syncCatalogProductOnOrder(
                    $formOrder,
                    (int) $request->input('catalog_product_id'),
                    max(1, count($participantRows)),
                    (int) $request->input('product_price_id')
                );
                if ($request->filled('product_price')) {
                    $formOrder->product_price = $request->input('product_price');
                } elseif ($catalogTotal !== null) {
                    $formOrder->product_price = $catalogTotal;
                }
                $formOrder->save();

                $participantService->sync($formOrder, $participantRows);

                return redirect()->route('form-orders.show', $formOrder->id)
                    ->with('success', 'Zamówienie produktowe zostało pomyślnie utworzone.');
            }

            // Pobierz dane kursu
            $course = \App\Models\Course::with(['priceVariants' => function ($q) {
                $q->where('is_active', true)->orderBy('id');
            }])->findOrFail($request->course_id);
            $flatOrderPrice = (bool) ($course->priceVariants->first()?->flat_order_price ?? false);

            // Ustaw dane Publigo na podstawie kursu
            $publigoProductId = $course->id_old; // ID produktu z Publigo
            $publigoPriceId = 1; // Domyślny price_id

            // Tworzenie nowego zamówienia
            $formOrder = FormOrder::create([
                'ident' => FormOrder::generateIdent(),
                'order_date' => now('UTC'),
                'order_kind' => 'training',
                'product_id' => $course->id, // ID kursu z bazy
                'product_name' => $course->title,
                'product_price' => $request->product_price ?? 0, // Można ustawić ręcznie
                'flat_order_price' => $flatOrderPrice,
                'product_description' => $course->description,
                'orderer_name' => $request->orderer_name,
                'orderer_phone' => $request->orderer_phone,
                'orderer_email' => $request->orderer_email,
                'buyer_name' => $request->buyer_name,
                'buyer_address' => $request->buyer_address,
                'buyer_postal_code' => $request->buyer_postal_code,
                'buyer_city' => $request->buyer_city,
                'buyer_nip' => $request->buyer_nip,
                'recipient_name' => $request->recipient_name,
                'recipient_address' => $request->recipient_address,
                'recipient_postal_code' => $request->recipient_postal_code,
                'recipient_city' => $request->recipient_city,
                'recipient_nip' => $request->recipient_nip,
                'ksef_entity_source' => $request->input('ksef_entity_source', FormOrder::KSEF_ENTITY_SOURCE_RECIPIENT),
                'ksef_additional_entity_role' => $request->input('ksef_additional_entity_role') ?: null,
                'ksef_additional_entity_id_type' => $request->input('ksef_additional_entity_id_type') ?: null,
                'ksef_additional_entity_identifier' => $request->input('ksef_additional_entity_identifier') ?: null,
                'ksef_admin_note' => $request->input('ksef_admin_note') ?: null,
                'publigo_product_id' => $publigoProductId,
                'publigo_price_id' => $publigoPriceId,
                'invoice_notes' => $request->invoice_notes,
                'invoice_payment_delay' => $request->invoice_payment_delay,
                'notes' => $request->notes,
                'submission_source' => FormOrder::SUBMISSION_SOURCE_PNEADM_MANUAL,
                'ip_address' => $request->ip(),
            ]);

            $participantService->sync($formOrder, $participantRows);

            return redirect()->route('form-orders.show', $formOrder->id)
                ->with('success', 'Zamówienie zostało pomyślnie utworzone.');

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Wystąpił błąd podczas tworzenia zamówienia: '.$e->getMessage());
        }
    }

    /**
     * Wyświetla szczegóły zamówienia.
     */
    public function show(Request $request, $id)
    {
        $zamowienie = FormOrder::with([
            'marketingCampaign.sourceType',
            'primaryParticipant.participant.liveAccess',
            'participants.participant.liveAccess',
            'onlinePaymentOrders',
            'orderItems.product',
            'orderItems.recipients.fulfillments',
            'course.instructor',
            'coursePriceVariant',
            'cancelledByUser',
            'activeDebtCases',
        ])->find($id);

        if (! $zamowienie) {
            abort(404, 'Zamówienie nie zostało znalezione.');
        }

        $navFilters = $this->resolveShowNavigationFilters($request);
        $filterNoParticipant = $navFilters['filter_no_participant'];
        $filterNoInvoice = $navFilters['filter_no_invoice'];
        $filterNoKsef = $navFilters['filter_no_ksef'];
        $filterPaymentGateway = $navFilters['filter_payment_gateway'];
        $courseId = $navFilters['course_id'];

        // Pobieramy poprzednie i następne zamówienie (te same filtry co navigationFilterCount)
        $prevQuery = FormOrder::query()->where('id', '<', $id);
        $nextQuery = FormOrder::query()->where('id', '>', $id);
        $this->applyShowNavigationFilters(
            $prevQuery,
            $filterNoParticipant,
            $filterNoInvoice,
            $filterNoKsef,
            $filterPaymentGateway,
            $courseId
        );
        $this->applyShowNavigationFilters(
            $nextQuery,
            $filterNoParticipant,
            $filterNoInvoice,
            $filterNoKsef,
            $filterPaymentGateway,
            $courseId
        );
        $prevOrder = $prevQuery->orderByDesc('id')->first();
        $nextOrder = $nextQuery->orderBy('id')->first();

        $navigationCountQuery = FormOrder::query();
        $this->applyShowNavigationFilters(
            $navigationCountQuery,
            $filterNoParticipant,
            $filterNoInvoice,
            $filterNoKsef,
            $filterPaymentGateway,
            $courseId
        );
        $navigationFilterCount = (int) $navigationCountQuery->count();

        $ifirmaPreferenceKeys = [
            'ifirma_send_email_proforma',
            'ifirma_send_email_invoice',
            'ifirma_send_email_invoice_with_ksef',
            'ifirma_send_email_invoice_with_receiver',
            'ifirma_include_participant_in_remarks',
        ];
        $userPreferences = (array) ($request->user()?->preferences ?? []);
        $ifirmaPreferences = array_intersect_key($userPreferences, array_flip($ifirmaPreferenceKeys));

        $duplicateSiblingsCount = FormOrder::findDuplicatesFor($id)->count();

        $zamowienie->ensureIdent();
        $pneduOrderFormEditUrl = null;
        if ($zamowienie->product_id) {
            $courseForLink = $zamowienie->course ?? \App\Models\Course::find($zamowienie->product_id);
            if ($courseForLink) {
                $pneduOrderFormEditUrl = \App\Services\CourseFormOrderBillingService::editOrderFormUrl(
                    $courseForLink,
                    (string) $zamowienie->ident
                );
            }
        }

        return view('form-orders.show', compact(
            'zamowienie',
            'prevOrder',
            'nextOrder',
            'filterNoParticipant',
            'filterNoInvoice',
            'filterNoKsef',
            'filterPaymentGateway',
            'navigationFilterCount',
            'ifirmaPreferences',
            'duplicateSiblingsCount',
            'pneduOrderFormEditUrl'
        ));
    }

    /**
     * PDF potwierdzenia zamówienia (jak po złożeniu na pnedu.pl).
     */
    public function downloadPdf(int $id)
    {
        $zamowienie = FormOrder::with([
            'course',
            'primaryParticipant',
            'participants' => fn ($q) => $q->orderBy('id'),
        ])->findOrFail($id);

        $zamowienie->ensureIdent();

        $brandPublicUrl = rtrim((string) config('mail.brand.public_url', config('services.pnedu_frontend_url', 'https://pnedu.pl')), '/');
        $brandPublicLabel = (string) config('mail.brand.public_label', 'www.pnedu.pl');
        $contactEmail = (string) config('mail.system.reply_to_address', 'kontakt@pnedu.pl');

        $pdf = Pdf::loadView('form-orders.order-pdf', [
            'order' => $zamowienie,
            'course' => $zamowienie->course,
            'brandPublicUrl' => $brandPublicUrl !== '' ? $brandPublicUrl : 'https://pnedu.pl',
            'brandPublicLabel' => $brandPublicLabel !== '' ? $brandPublicLabel : 'www.pnedu.pl',
            'contactEmail' => $contactEmail !== '' ? $contactEmail : 'kontakt@pnedu.pl',
        ]);

        $fileName = 'zamowienie-'.$zamowienie->ident.'.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Licznik zamówień dla filtrów nawigacji na stronie szczegółów (AJAX, po załadowaniu UI).
     *
     * Query: filter_no_participant=1, filter_no_invoice=1, filter_no_ksef=1,
     * filter_payment_gateway=1, course_id=
     * (legacy: filter_new=1 → jak filter_no_invoice).
     */
    public function navigationFilterCount(Request $request)
    {
        // Fetch z Accept: json bez X-Requested-With Laravel traktuje jak zwykły GET
        // i zapisuje ten URL jako previous — potem back() (np. ustawianie hasła) ląduje na JSON-ie.
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        if ($request->hasSession()) {
            $request->session()->save();
        }

        $navFilters = $this->resolveShowNavigationFilters($request);

        $query = FormOrder::query();
        $this->applyShowNavigationFilters(
            $query,
            $navFilters['filter_no_participant'],
            $navFilters['filter_no_invoice'],
            $navFilters['filter_no_ksef'],
            $navFilters['filter_payment_gateway'],
            $navFilters['course_id']
        );

        return response()->json([
            'count' => (int) $query->count(),
            'filter_no_participant' => $navFilters['filter_no_participant'],
            'filter_no_invoice' => $navFilters['filter_no_invoice'],
            'filter_no_ksef' => $navFilters['filter_no_ksef'],
            'filter_payment_gateway' => $navFilters['filter_payment_gateway'],
            'course_id' => ($navFilters['course_id'] !== null && $navFilters['course_id'] !== '')
                ? (int) $navFilters['course_id']
                : null,
        ]);
    }

    /**
     * @return array{
     *     filter_no_participant: bool,
     *     filter_no_invoice: bool,
     *     filter_no_ksef: bool,
     *     filter_payment_gateway: bool,
     *     course_id: mixed
     * }
     */
    private function resolveShowNavigationFilters(Request $request): array
    {
        $filterNoParticipant = $request->boolean('filter_no_participant');
        $filterNoInvoice = $request->boolean('filter_no_invoice');
        $filterNoKsef = $request->boolean('filter_no_ksef');
        $filterPaymentGateway = $request->boolean('filter_payment_gateway');

        // Stare zakładki ?filter_new=1 → kolejka bez faktury
        $hasSplitFilters = $request->has('filter_no_participant') || $request->has('filter_no_invoice');
        if ($request->boolean('filter_new') && ! $hasSplitFilters) {
            $filterNoInvoice = true;
        }

        return [
            'filter_no_participant' => $filterNoParticipant,
            'filter_no_invoice' => $filterNoInvoice,
            'filter_no_ksef' => $filterNoKsef,
            'filter_payment_gateway' => $filterPaymentGateway,
            'course_id' => $request->input('course_id'),
        ];
    }

    /**
     * Query string filtrów show przy redirect po zapisie (bez legacy filter_new).
     *
     * @return array<string, string|int>
     */
    private function showNavigationRedirectParams(Request $request): array
    {
        $nav = $this->resolveShowNavigationFilters($request);
        $params = [];
        if ($nav['filter_no_participant']) {
            $params['filter_no_participant'] = '1';
        }
        if ($nav['filter_no_invoice']) {
            $params['filter_no_invoice'] = '1';
        }
        if ($nav['filter_no_ksef']) {
            $params['filter_no_ksef'] = '1';
        }
        if ($nav['filter_payment_gateway']) {
            $params['filter_payment_gateway'] = '1';
        }
        if ($nav['course_id'] !== null && $nav['course_id'] !== '') {
            $params['course_id'] = $nav['course_id'];
        }

        return $params;
    }

    /**
     * Filtry wspólne dla prev/next oraz navigationFilterCount na /form-orders/{id}.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\FormOrder>  $query
     */
    private function applyShowNavigationFilters(
        $query,
        bool $filterNoParticipant,
        bool $filterNoInvoice,
        bool $filterNoKsef,
        bool $filterPaymentGateway,
        mixed $courseId
    ): void {
        if ($filterNoParticipant) {
            // Brak uczestnika na szkoleniu (albo brak e-maila uczestnika) — jak lista „Nieprzetworzone”
            app(\App\Services\FormOrderOperationalStatusService::class)->scopeNeedsAttention($query);
        }

        if ($filterNoInvoice) {
            app(\App\Services\FormOrderOperationalStatusService::class)->scopeNeedsInvoice($query);
        }

        if ($filterNoKsef) {
            // Nabywca z NIP + klasyczna FV + brak NumerKSeF (kolejka do dogonięcia KSeF)
            $table = $query->getModel()->getTable();
            $query->where(function ($q) use ($table) {
                $q->whereNotNull("{$table}.invoice_number")
                    ->where("{$table}.invoice_number", '!=', '')
                    ->where("{$table}.invoice_number", '!=', '0');
            })->where(function ($q) use ($table) {
                $q->whereNull("{$table}.ksef_number")
                    ->orWhere("{$table}.ksef_number", '');
            })->whereNotNull("{$table}.buyer_nip")
                ->where("{$table}.buyer_nip", '!=', '')
                ->whereRaw("LENGTH(REGEXP_REPLACE(TRIM({$table}.buyer_nip), '[^0-9]', '')) > 0");
        }

        if ($filterPaymentGateway) {
            // Zamówienia z bramki (PayU/Paynow) — dowolny status płatności; bez anulowanych i bez FV odroczonej
            $table = $query->getModel()->getTable();
            $query->where("{$table}.payment_mode", FormOrder::PAYMENT_MODE_ONLINE_GATEWAY)
                ->whereNull("{$table}.cancelled_at");
        }

        if ($courseId !== null && $courseId !== '') {
            $query->where('product_id', (int) $courseId);
        }
    }

    /**
     * Aktualizuje zamówienie.
     */
    public function update(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return redirect()->route('form-orders.index')->with('error', 'Zamówienie nie zostało znalezione.');
            }

            $clearInvoiceIntegration = $request->has('invoice_number')
                && trim((string) $request->input('invoice_number')) === ''
                && $zamowienie->hasInvoiceIntegrationMetadata();
            $clearedInvoiceMetadata = $clearInvoiceIntegration ? [
                'invoice_number' => $zamowienie->invoice_number,
                'ifirma_invoice_id' => $zamowienie->ifirma_invoice_id,
                'ksef_number' => $zamowienie->ksef_number,
                'ksef_status' => $zamowienie->ksef_status,
            ] : null;

            // Analityka (ADR-005): ręczna edycja numeru faktury → invoice_path_type=manual.
            \App\Services\Analytics\InvoiceAnalyticsTracker::hintSource(
                \App\Services\Analytics\InvoiceAnalyticsTracker::PATH_MANUAL
            );

            // Sprawdzamy, skąd użytkownik przyszedł
            $isFromShowPage = $request->has('from_show_page') && $request->input('from_show_page') == '1';
            $isFromEditPage = $request->has('from_edit_page') && $request->input('from_edit_page') == '1';

            // Jeśli przychodzi z pełnej strony edycji, aktualizuj wszystkie pola
            if ($isFromEditPage) {
                $participantService = app(FormOrderAdminParticipantService::class);
                $requestedKind = (string) $request->input(
                    'order_kind',
                    $zamowienie->isProductOrder() ? 'product' : 'training'
                );
                if (! in_array($requestedKind, ['training', 'product'], true)) {
                    $requestedKind = $zamowienie->isProductOrder() ? 'product' : 'training';
                }
                $isProduct = $requestedKind === 'product';

                $request->validate(array_merge([
                    'order_kind' => 'nullable|in:training,product',
                    'course_id' => $isProduct ? 'nullable|integer|exists:courses,id' : 'required|integer|exists:courses,id',
                    'catalog_product_id' => $isProduct
                        ? 'required|integer|exists:products,id'
                        : 'nullable|integer|exists:products,id',
                    'product_price_id' => $isProduct
                        ? 'required|integer|exists:product_prices,id'
                        : 'nullable|integer|exists:product_prices,id',
                    'orderer_email' => 'required|email:filter|max:255',
                    'ksef_entity_source' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ENTITY_SOURCES),
                    'ksef_additional_entity_role' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ADDITIONAL_ENTITY_ROLES),
                    'ksef_additional_entity_id_type' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ADDITIONAL_ENTITY_ID_TYPES),
                    'ksef_additional_entity_identifier' => 'nullable|string|max:50',
                    'ksef_admin_note' => 'nullable|string',
                ], $participantService->validationRules()), array_merge($participantService->validationMessages(), [
                    'catalog_product_id.required' => 'Wybierz kurs online nagrany z listy.',
                    'catalog_product_id.exists' => 'Wybrany kurs online nie istnieje w katalogu.',
                    'product_price_id.required' => 'Wybierz wariant ceny kursu online.',
                    'course_id.required' => 'Wybierz szkolenie z listy.',
                    'orderer_email.email' => 'Podaj prawidłowy adres e-mail (z domeną, np. nazwa@szkola.pl).',
                ]));

                $participantRows = $participantService->parseFromRequest($request);
                $participantService->assertEmailsUniqueOnOrder($participantRows);

                $priceAfterCourseChange = null;
                $wasProduct = $zamowienie->isProductOrder();

                if ($isProduct) {
                    if (! $wasProduct) {
                        $zamowienie->order_kind = 'product';
                        $zamowienie->course_price_variant_id = null;
                        $zamowienie->flat_order_price = false;
                        if (empty($zamowienie->payment_mode)) {
                            $zamowienie->payment_mode = FormOrder::PAYMENT_MODE_DEFERRED_INVOICE;
                        }
                        if (empty($zamowienie->payment_status)) {
                            $zamowienie->payment_status = FormOrder::PAYMENT_STATUS_SUBMITTED;
                        }
                    }

                    $priceAfterCourseChange = $this->syncCatalogProductOnOrder(
                        $zamowienie,
                        (int) $request->input('catalog_product_id'),
                        max(1, count($participantRows)),
                        (int) $request->input('product_price_id')
                    );
                } else {
                    if ($wasProduct) {
                        $this->clearProductCatalogFromOrder($zamowienie);
                        $zamowienie->order_kind = 'training';
                    }

                    // Jeżeli zmieniono szkolenie, przepnij powiązane pola produktu (id/nazwa/publigo/wariant cenowy).
                    $newCourseId = (int) $request->input('course_id');
                    if ($newCourseId > 0 && ($wasProduct || $newCourseId !== (int) $zamowienie->product_id)) {
                        $newCourse = \App\Models\Course::with('priceVariants')->find((int) $newCourseId);
                        if ($newCourse) {
                            $previousVariantId = $zamowienie->course_price_variant_id
                                ? (int) $zamowienie->course_price_variant_id
                                : null;
                            $previousVariantName = null;
                            if ($previousVariantId) {
                                $previousVariantName = \App\Models\CoursePriceVariant::query()
                                    ->whereKey($previousVariantId)
                                    ->value('name');
                            }

                            $zamowienie->product_id = (int) $newCourse->id;
                            $zamowienie->product_name = (string) $newCourse->title;
                            $zamowienie->product_description = $newCourse->description;
                            $zamowienie->publigo_product_id = $newCourse->id_old ? (int) $newCourse->id_old : null;
                            if (empty($zamowienie->publigo_price_id)) {
                                $zamowienie->publigo_price_id = 1;
                            }

                            // Stary course_price_variant_id należy do poprzedniego szkolenia — inaczej
                            // publiczny formularz pnedu waliduje: „Wybierz prawidłowy wariant cenowy…”.
                            $matchedVariant = $this->matchPriceVariantForCourse(
                                $newCourse,
                                is_string($previousVariantName) ? $previousVariantName : null
                            );
                            $zamowienie->course_price_variant_id = $matchedVariant?->id;
                            $zamowienie->flat_order_price = (bool) ($matchedVariant?->flat_order_price ?? false);
                            if ($matchedVariant !== null) {
                                $unitPrice = $matchedVariant->getCurrentPrice();
                                $priceAfterCourseChange = $zamowienie->flat_order_price
                                    ? round((float) $unitPrice, 2)
                                    : round(((float) $unitPrice) * max(1, count($participantRows)), 2);
                                $zamowienie->product_price = $priceAfterCourseChange;
                            }
                        }
                    }
                }

                $zamowienie->fill([
                    // product_name nadpisujemy tylko jeśli nie nastąpiła zmiana kursu — w przeciwnym razie wartość ustawiona powyżej.
                    'product_name' => $zamowienie->product_name,
                    'product_price' => $priceAfterCourseChange ?? $request->input('product_price'),
                    'orderer_name' => $request->input('orderer_name'),
                    'orderer_phone' => $request->input('orderer_phone'),
                    'orderer_email' => $request->input('orderer_email'),
                    'buyer_name' => $request->input('buyer_name'),
                    'buyer_nip' => $request->input('buyer_nip'),
                    'buyer_address' => $request->input('buyer_address'),
                    'buyer_postal_code' => $request->input('buyer_postal_code'),
                    'buyer_city' => $request->input('buyer_city'),
                    'recipient_name' => $request->input('recipient_name'),
                    'recipient_address' => $request->input('recipient_address'),
                    'recipient_postal_code' => $request->input('recipient_postal_code'),
                    'recipient_city' => $request->input('recipient_city'),
                    'recipient_nip' => $request->input('recipient_nip'),
                    'ksef_entity_source' => $request->input('ksef_entity_source', FormOrder::KSEF_ENTITY_SOURCE_NONE),
                    'ksef_additional_entity_role' => $request->input('ksef_additional_entity_role') ?: null,
                    'ksef_additional_entity_id_type' => $request->input('ksef_additional_entity_id_type') ?: null,
                    'ksef_additional_entity_identifier' => $request->input('ksef_additional_entity_identifier') ?: null,
                    'ksef_admin_note' => $request->input('ksef_admin_note') ?: null,
                    'invoice_number' => $request->input('invoice_number'),
                    'invoice_payment_delay' => $request->input('invoice_payment_delay'),
                    'invoice_notes' => $request->input('invoice_notes'),
                    'notes' => $request->input('notes'),
                    'status_completed' => $request->has('status_completed') ? 1 : 0,
                ]);
            } else {
                // Aktualizacja podstawowych danych (z listy lub show)
                $zamowienie->invoice_number = $request->input('invoice_number');
                $zamowienie->notes = $request->input('notes');
                $zamowienie->status_completed = $request->has('status_completed') ? 1 : 0;
            }

            if ($clearInvoiceIntegration) {
                $zamowienie->clearInvoiceIntegrationMetadata();
            }

            $zamowienie->updated_manually_at = now();
            $zamowienie->save();

            if ($clearInvoiceIntegration) {
                \App\Models\ActivityLog::logCustom(
                    'Zamówienie FORM: wyczyszczono powiązanie faktury iFirma/KSeF',
                    'Wyczyszczono bieżącą fakturę dla zamówienia #'.$zamowienie->id
                        .'. Notatki pozostawiono bez zmian; można wystawić nową fakturę i wysłać ją do KSeF.',
                    [
                        'model_type' => FormOrder::class,
                        'model_id' => $zamowienie->id,
                        'model_name' => $zamowienie->ident,
                        'old_values' => $clearedInvoiceMetadata,
                        'new_values' => [
                            'invoice_number' => null,
                            'ifirma_invoice_id' => null,
                            'ksef_number' => null,
                            'ksef_status' => null,
                        ],
                    ]
                );
            }

            if ($isFromEditPage) {
                app(FormOrderAdminParticipantService::class)->sync($zamowienie, $participantRows);
            }

            // Jeśli nie ma ukrytego pola, sprawdzamy referer (fallback)
            if (! $isFromShowPage && ! $isFromEditPage) {
                $referer = $request->header('referer');
                if ($referer) {
                    $refererPath = parse_url($referer, PHP_URL_PATH);
                    $showPagePath = '/form-orders/'.$id;
                    $isFromShowPage = $refererPath === $showPagePath;
                }
            }

            // Przekierowanie w zależności od źródła
            if ($isFromEditPage) {
                return redirect()->route('form-orders.show', array_merge(
                    ['id' => $id],
                    $this->showNavigationRedirectParams($request)
                ))->with('success', 'Zamówienie zostało zaktualizowane.');
            } elseif ($isFromShowPage) {
                return redirect()->route('form-orders.show', array_merge(
                    ['id' => $id],
                    $this->showNavigationRedirectParams($request)
                ))->with('success', 'Zamówienie zostało zaktualizowane.');
            } else {
                // Wracamy do listy z zachowaniem parametrów
                $redirectParams = [];
                if ($request->has('per_page')) {
                    $redirectParams['per_page'] = $request->input('per_page');
                }
                if ($request->has('search')) {
                    $redirectParams['search'] = $request->input('search');
                }
                if ($request->filled('invoice_search')) {
                    $redirectParams['invoice_search'] = $request->input('invoice_search');
                    if ($request->boolean('invoice_search_exact')) {
                        $redirectParams['invoice_search_exact'] = 1;
                    }
                }
                if ($request->has('filter')) {
                    $redirectParams['filter'] = $request->input('filter');
                }
                if ($request->has('page')) {
                    $redirectParams['page'] = $request->input('page');
                }
                if ($request->filled('order_id')) {
                    $redirectParams['order_id'] = $request->input('order_id');
                }
                if ($request->filled('course_id')) {
                    $redirectParams['course_id'] = $request->input('course_id');
                }

                return redirect()->route('form-orders.index', $redirectParams)->with('success', 'Zamówienie zostało zaktualizowane.');
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            $isFromShowPage = $request->has('from_show_page') && $request->input('from_show_page') == '1';
            $isFromEditPage = $request->has('from_edit_page') && $request->input('from_edit_page') == '1';

            if (! $isFromShowPage && ! $isFromEditPage) {
                $referer = $request->header('referer');
                if ($referer) {
                    $refererPath = parse_url($referer, PHP_URL_PATH);
                    $showPagePath = '/form-orders/'.$id;
                    $isFromShowPage = $refererPath === $showPagePath;
                }
            }

            if ($isFromEditPage) {
                return redirect()->route('form-orders.edit', array_merge(
                    ['id' => $id],
                    $this->showNavigationRedirectParams($request)
                ))->with('error', 'Wystąpił błąd podczas aktualizacji zamówienia: '.$e->getMessage());
            } elseif ($isFromShowPage) {
                return redirect()->route('form-orders.show', array_merge(
                    ['id' => $id],
                    $this->showNavigationRedirectParams($request)
                ))->with('error', 'Wystąpił błąd podczas aktualizacji zamówienia.');
            } else {
                $redirectParams = [];
                if ($request->has('per_page')) {
                    $redirectParams['per_page'] = $request->input('per_page');
                }
                if ($request->has('search')) {
                    $redirectParams['search'] = $request->input('search');
                }
                if ($request->filled('invoice_search')) {
                    $redirectParams['invoice_search'] = $request->input('invoice_search');
                    if ($request->boolean('invoice_search_exact')) {
                        $redirectParams['invoice_search_exact'] = 1;
                    }
                }
                if ($request->has('filter')) {
                    $redirectParams['filter'] = $request->input('filter');
                }
                if ($request->has('page')) {
                    $redirectParams['page'] = $request->input('page');
                }
                if ($request->filled('order_id')) {
                    $redirectParams['order_id'] = $request->input('order_id');
                }
                if ($request->filled('course_id')) {
                    $redirectParams['course_id'] = $request->input('course_id');
                }

                return redirect()->route('form-orders.index', $redirectParams)->with('error', 'Wystąpił błąd podczas aktualizacji zamówienia.');
            }
        }
    }

    /**
     * Tworzy zamówienie w Publigo API na podstawie zamówienia z bazy
     */
    public function createPubligoOrder(Request $request, $id)
    {
        try {
            // Blokada wiersza: zapobiega równoległemu podwójnemu wysłaniu (wyścig → mylący błąd + duplikat w Publigo)
            return DB::connection('mysql')->transaction(function () use ($id) {
                $zamowienie = FormOrder::with(['primaryParticipant', 'course'])->lockForUpdate()->find($id);

                if (! $zamowienie) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Zamówienie nie zostało znalezione.',
                    ], 404);
                }

                $publigoProductId = $zamowienie->effectivePubligoProductId();
                $publigoPriceId = $zamowienie->effectivePubligoPriceId();

                // Sprawdzenie czy zamówienie ma dane Publigo (zamówienie lub fallback ze szkolenia)
                if ($publigoProductId === null || $publigoPriceId === null) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Brak danych produktu Publigo. Zamówienie nie może być przesłane do Publigo.',
                    ], 400);
                }

                // Sprawdzenie czy zamówienie już zostało wysłane do Publigo (po lock — aktualny stan)
                if ($zamowienie->publigo_sent == 1) {
                    return response()->json([
                        'success' => false,
                        'error' => 'To zamówienie zostało już wysłane do Publigo.',
                        'sent_at' => $zamowienie->publigo_sent_at ? $zamowienie->publigo_sent_at->format('d.m.Y H:i') : 'Nieznana data',
                    ], 400);
                }

                // Sprawdzenie czy ma wszystkie wymagane dane (uczestnik z form_order_participants)
                $missingFields = [];
                if (empty(trim($zamowienie->display_participant_email ?? ''))) {
                    $missingFields[] = 'participant_email';
                }
                if (empty(trim($zamowienie->display_participant_name ?? ''))) {
                    $missingFields[] = 'participant_name';
                }
                foreach (['buyer_address', 'buyer_postal_code', 'buyer_city'] as $field) {
                    if (empty($zamowienie->$field)) {
                        $missingFields[] = $field;
                    }
                }

                if (! empty($missingFields)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Brak wymaganych danych: '.implode(', ', $missingFields),
                    ], 400);
                }

                // Przygotowanie obiektu zgodnego z oczekiwaniami PubligoApiService
                // Musimy zmapować pola z nowego formatu na stary
                // Używamy danych NABYWCY zamiast ODBIORCY dla adresu wysyłkowego
                $orderDataForService = (object) [
                    'id' => $zamowienie->id, // Dodanie brakującego pola ID
                    'konto_email' => $zamowienie->display_participant_email,
                    'konto_imie_nazwisko' => $zamowienie->display_participant_name,
                    'odb_nazwa' => $zamowienie->buyer_name, // Używamy nazwy nabywcy
                    'odb_adres' => $zamowienie->buyer_address, // Używamy adresu nabywcy
                    'odb_kod' => $zamowienie->buyer_postal_code, // Używamy kodu pocztowego nabywcy
                    'odb_poczta' => $zamowienie->buyer_city, // Używamy miasta nabywcy
                    'idProdPubligo' => $publigoProductId,
                    'price_idProdPubligo' => $publigoPriceId,
                ];

                // Przygotowanie i wysłanie zamówienia do Publigo
                $publigoService = new PubligoApiService;
                $orderData = $publigoService->prepareOrderData($orderDataForService);
                $result = $publigoService->createOrder($orderData);

                // Zwrócenie odpowiedzi
                if ($result['success']) {
                    // Aktualizacja statusu zamówienia po udanym wysłaniu
                    $zamowienie->publigo_sent = 1;
                    $zamowienie->publigo_sent_at = now();
                    // Utrwal efektywne ID (np. z course.id_old), żeby historia zamówienia miała konkretne wartości
                    if (empty($zamowienie->publigo_product_id)) {
                        $zamowienie->publigo_product_id = $publigoProductId;
                    }
                    if (empty($zamowienie->publigo_price_id)) {
                        $zamowienie->publigo_price_id = $publigoPriceId;
                    }
                    if (! $zamowienie->save()) {
                        Log::error('FormOrdersController: publigo_sent — save() zwróciło false', ['form_order_id' => $zamowienie->id]);

                        return response()->json([
                            'success' => false,
                            'error' => 'Publigo przyjęło zamówienie, ale nie udało się zapisać statusu w bazie. Skontaktuj się z administratorem.',
                            'order_data' => $orderData,
                            'publigo_response' => $result['response'] ?? null,
                        ], 500);
                    }

                    return response()->json([
                        'success' => true,
                        'message' => $result['message'],
                        'order_data' => $orderData,
                        'publigo_response' => $result['response'],
                        'sent_at' => now()->format('d.m.Y H:i'),
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'error' => $result['error'],
                    'order_data' => $orderData,
                    'publigo_response' => $result['response'],
                    'http_code' => $result['http_code'],
                ]);
            });
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas przetwarzania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dodaje uczestnika w pneadm, konto (lub powiązanie) w pnedu.users oraz wysyła e-mail do uczestnika.
     * Opcjonalnie: form_order_participant_id — konkretny wiersz (domyślnie główny).
     */
    public function provisionPneduAccess(Request $request, int $id)
    {
        $fopId = $request->input('form_order_participant_id');
        $fopId = $fopId !== null && $fopId !== '' ? (int) $fopId : null;

        $result = app(FormOrderPneduProvisionService::class)->provision(
            $id,
            $request->boolean('add_participant_to_sendy'),
            $fopId
        );

        $http = (int) ($result['http_code'] ?? 500);
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Nadaje dostępy wynikające z generycznych pozycji zamówienia produktowego.
     */
    public function fulfillProductOrder(Request $request, int $id)
    {
        $order = FormOrder::query()->findOrFail($id);
        if (! $order->isProductOrder()) {
            return response()->json([
                'success' => false,
                'error' => 'To nie jest zamówienie z katalogu produktów.',
            ], 422);
        }

        $recipientId = $request->integer('recipient_id') ?: null;
        $result = app(\App\Services\PneduProductOrderFulfillmentService::class)->fulfill($id, $recipientId);
        $http = (int) ($result['http_code'] ?? (($result['success'] ?? false) ? 200 : 422));
        unset($result['http_code']);

        if (! $request->expectsJson()) {
            return redirect()
                ->back()
                ->with(
                    ($result['success'] ?? false) ? 'success' : 'error',
                    $result['message'] ?? $result['error'] ?? 'Nie udało się nadać dostępów.'
                );
        }

        return response()->json($result, $http);
    }

    /**
     * Podgląd e-maila dostępu do kursu online (bez wysyłki).
     */
    public function previewProductAccessEmail(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $order = FormOrder::query()->findOrFail($id);
        if (! $order->isProductOrder()) {
            return response()->json([
                'success' => false,
                'error' => 'To nie jest zamówienie z katalogu produktów.',
            ], 422);
        }

        $recipientId = $request->integer('recipient_id') ?: null;
        $bulk = $request->boolean('bulk');
        $result = app(\App\Services\PneduProductOrderFulfillmentService::class)
            ->previewAccessEmail($id, $recipientId, $bulk);
        $http = (int) ($result['http_code'] ?? (($result['success'] ?? false) ? 200 : 422));
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Ponowna wysyłka e-maila dostępu do kursu online (bez ponownego grantu).
     */
    public function resendProductAccessEmail(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $order = FormOrder::query()->findOrFail($id);
        if (! $order->isProductOrder()) {
            return response()->json([
                'success' => false,
                'error' => 'To nie jest zamówienie z katalogu produktów.',
            ], 422);
        }

        $recipientId = $request->integer('recipient_id');
        if ($recipientId <= 0) {
            return response()->json([
                'success' => false,
                'error' => 'Wskaż uczestnika (recipient_id).',
            ], 422);
        }

        $result = app(\App\Services\PneduProductOrderFulfillmentService::class)
            ->resendAccessEmail($id, $recipientId);
        $http = (int) ($result['http_code'] ?? (($result['success'] ?? false) ? 200 : 422));
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Wycofuje dostęp do kursu online (bez ClickMeeting) — jeden odbiorca albo wszyscy.
     */
    public function revokeProductAccess(Request $request, int $id)
    {
        if (! auth()->user()->hasRole('admin') && ! auth()->user()->hasRole('super_admin')) {
            return response()->json([
                'success' => false,
                'error' => 'Brak uprawnień do wycofania dostępu.',
            ], 403);
        }

        $order = FormOrder::query()
            ->with('orderItems.recipients.fulfillments')
            ->findOrFail($id);
        if (! $order->isProductOrder()) {
            return response()->json([
                'success' => false,
                'error' => 'To nie jest zamówienie z katalogu produktów.',
            ], 422);
        }

        $recipientId = $request->integer('recipient_id') ?: null;
        $result = app(\App\Services\ProductOrderAccessRevokeService::class)->revoke($order, $recipientId);

        if ($result['success'] ?? false) {
            \App\Models\ActivityLog::logCustom(
                'Wycofanie dostępu produktowego',
                $recipientId
                    ? "Wycofano dostęp produktowy w zamówieniu #{$id} dla odbiorcy #{$recipientId}."
                    : "Wycofano dostęp produktowy wszystkim odbiorcom zamówienia #{$id}.",
                [
                    'model_type' => FormOrder::class,
                    'model_id' => $id,
                    'model_name' => "Zamówienie #{$id}",
                    'new_values' => [
                        'recipient_id' => $recipientId,
                        'revoked' => $result['revoked'] ?? 0,
                    ],
                ]
            );
        }

        $http = ($result['success'] ?? false) ? 200 : 422;

        if (! $request->expectsJson()) {
            return redirect()
                ->back()
                ->with(
                    ($result['success'] ?? false) ? 'success' : 'error',
                    $result['message'] ?? $result['error'] ?? 'Nie udało się wycofać dostępu.'
                );
        }

        return response()->json($result, $http);
    }

    /**
     * Dodaje wszystkich nieobsłużonych uczestników zamówienia do PNEDU.
     */
    public function provisionPneduAccessAll(Request $request, int $id)
    {
        $sendyByFopId = [];
        $rawMap = $request->input('add_participant_to_sendy_by_fop_id', []);
        if (is_array($rawMap)) {
            foreach ($rawMap as $fopId => $flag) {
                $sendyByFopId[(int) $fopId] = filter_var($flag, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $result = app(FormOrderPneduProvisionService::class)->provisionAll(
            $id,
            $request->boolean('add_participant_to_sendy'),
            $sendyByFopId
        );

        $http = (int) ($result['http_code'] ?? 500);
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Dopisuje wszystkich uczestników zamówienia tylko do listy szkolenia.
     * Bez konta pnedu.pl, bez e-maila i bez oznaczenia dostępu PNEDU.
     */
    public function addParticipantsToCourseListOnly(Request $request, int $id)
    {
        $result = app(FormOrderPneduProvisionService::class)->addAllToCourseRosterOnly($id);

        $http = (int) ($result['http_code'] ?? 500);
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Podgląd e-maila z dostępem PNEDU (krok 3 provisionu) — bez wysyłki.
     */
    public function previewPneduAccessEmail(Request $request, int $id)
    {
        // Zwolnij lock sesji — inaczej równoległe AJAX na show mogą blokować ten request.
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $result = app(FormOrderPneduProvisionService::class)->previewProvisionAccessEmail(
            $id,
            $this->optionalFormOrderParticipantId($request)
        );
        $http = (int) ($result['http_code'] ?? 500);
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Ponowna wysyłka e-maila z dostępem PNEDU (krok 3).
     */
    public function resendPneduAccessEmail(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $result = app(FormOrderPneduProvisionService::class)->resendProvisionAccessEmail(
            $id,
            $this->optionalFormOrderParticipantId($request)
        );
        $http = (int) ($result['http_code'] ?? 500);
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Podgląd recovery e-mail płatności online (bez wysyłki) — pnedu internal API.
     */
    public function previewOnlinePaymentRecoveryEmail(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $order = FormOrder::find($id);
        if (! $order) {
            return response()->json([
                'success' => false,
                'error' => 'Zamówienie nie zostało znalezione.',
            ], 404);
        }

        if (! $order->isEligibleForOnlinePaymentRecoveryEmail()) {
            return response()->json([
                'success' => false,
                'error' => 'To zamówienie nie kwalifikuje się do recovery e-mail płatności online.',
            ], 422);
        }

        $result = app(\App\Services\PneduOnlinePaymentRecoveryService::class)->previewRecoveryEmail($id);
        $http = (int) ($result['http_code'] ?? (($result['success'] ?? false) ? 200 : 422));
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Ręczna wysyłka recovery e-mail płatności online (Etap 3 — wywołanie pnedu internal API).
     */
    public function sendOnlinePaymentRecoveryEmail(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $order = FormOrder::find($id);
        if (! $order) {
            return response()->json([
                'success' => false,
                'error' => 'Zamówienie nie zostało znalezione.',
            ], 404);
        }

        if (! $order->isEligibleForOnlinePaymentRecoveryEmail()) {
            return response()->json([
                'success' => false,
                'error' => 'To zamówienie nie kwalifikuje się do recovery e-mail płatności online.',
            ], 422);
        }

        $result = app(\App\Services\PneduOnlinePaymentRecoveryService::class)->sendRecoveryEmail($id, true);
        $http = (int) ($result['http_code'] ?? (($result['success'] ?? false) ? 200 : 422));
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    private function optionalFormOrderParticipantId(Request $request): ?int
    {
        $raw = $request->input('form_order_participant_id');
        if ($raw === null || $raw === '') {
            return null;
        }

        return (int) $raw;
    }

    /**
     * Anuluje zamówienie (void) — opcjonalnie wypisuje uczestników powiązanych przez participant_id.
     */
    public function cancelOrder(Request $request, int $id)
    {
        $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $order = FormOrder::with('participants')->find($id);
        if (! $order) {
            return response()->json(['success' => false, 'error' => 'Zamówienie nie zostało znalezione.'], 404);
        }

        $result = app(FormOrderCancellationService::class)->cancel(
            $order,
            $request->input('reason'),
            auth()->id()
        );

        $http = ($result['success'] ?? false) ? 200 : 422;

        return response()->json($result, $http);
    }

    /**
     * Cofa anulowanie zamówienia (bez automatycznego przywracania uczestników).
     */
    public function restoreOrder(int $id)
    {
        $order = FormOrder::find($id);
        if (! $order) {
            return response()->json(['success' => false, 'error' => 'Zamówienie nie zostało znalezione.'], 404);
        }

        $result = app(FormOrderCancellationService::class)->restore($order);
        $http = ($result['success'] ?? false) ? 200 : 422;

        return response()->json($result, $http);
    }

    /**
     * Oznacza zamówienie jako bez faktury (bezpłatny dostęp) — zamyka stronę rozliczeniową bez FV.
     */
    public function markInvoiceExempt(Request $request, int $id)
    {
        $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $order = FormOrder::find($id);
        if (! $order) {
            return response()->json(['success' => false, 'error' => 'Zamówienie nie zostało znalezione.'], 404);
        }

        $result = app(\App\Services\FormOrderInvoiceExemptService::class)->markExempt(
            $order,
            $request->input('reason'),
            auth()->id()
        );

        $http = ($result['success'] ?? false) ? 200 : 422;

        return response()->json($result, $http);
    }

    /**
     * Cofa oznaczenie „bez faktury”.
     */
    public function clearInvoiceExempt(int $id)
    {
        $order = FormOrder::find($id);
        if (! $order) {
            return response()->json(['success' => false, 'error' => 'Zamówienie nie zostało znalezione.'], 404);
        }

        $result = app(\App\Services\FormOrderInvoiceExemptService::class)->clearExempt($order);
        $http = ($result['success'] ?? false) ? 200 : 422;

        return response()->json($result, $http);
    }

    public function extendPneduAccess(Request $request, int $id)
    {
        $result = app(FormOrderAccessExtensionService::class)->extendByOrder($id);

        $http = (int) ($result['http_code'] ?? 500);
        unset($result['http_code']);

        return response()->json($result, $http);
    }

    /**
     * Resetuje status Publigo dla zamówienia (tylko dla administratorów)
     */
    public function resetPubligoStatus(Request $request, $id)
    {
        // Sprawdzenie uprawnień - tylko admin i super_admin
        if (! auth()->user()->hasRole('admin') && ! auth()->user()->hasRole('super_admin')) {
            return response()->json([
                'success' => false,
                'error' => 'Brak uprawnień do resetowania statusu Publigo.',
            ], 403);
        }

        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            // Resetowanie statusu Publigo
            $zamowienie->publigo_sent = 0;
            $zamowienie->publigo_sent_at = null;
            $updated = $zamowienie->save();

            if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Status Publigo został zresetowany. Zamówienie może być ponownie wysłane.',
                    'reset_at' => now()->format('d.m.Y H:i'),
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Nie udało się zresetować statusu Publigo.',
                ], 500);
            }

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas resetowania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Resetuje status PNEDU dla zamówienia (tylko dla administratorów).
     * Opcjonalnie: form_order_participant_id (jedna osoba) lub reset_all=true (wszyscy provisionowani).
     */
    public function resetPneduStatus(Request $request, $id)
    {
        if (! auth()->user()->hasRole('admin') && ! auth()->user()->hasRole('super_admin')) {
            return response()->json([
                'success' => false,
                'error' => 'Brak uprawnień do resetowania statusu PNEDU.',
            ], 403);
        }

        try {
            $zamowienie = FormOrder::with(['participants.participant.liveAccess', 'primaryParticipant.participant.liveAccess', 'course'])
                ->find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            $removeParticipant = $request->boolean('remove_participant', true);
            $resetAll = $request->boolean('reset_all', false);
            $fopId = $this->optionalFormOrderParticipantId($request);

            $service = app(FormOrderPneduProvisionService::class);
            $result = $resetAll
                ? $service->resetStatusAll($zamowienie, $removeParticipant)
                : $service->resetStatus($zamowienie, $removeParticipant, $fopId);

            if (! ($result['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Nie udało się zresetować statusu PNEDU.',
                ], $result['http_code'] ?? 500);
            }

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Status PNEDU został zresetowany.',
                'reset_at' => now()->format('d.m.Y H:i'),
                'warnings' => $result['warnings'] ?? [],
                'removed_participant' => $result['removed_participant'] ?? false,
                'token_invalidated' => $result['token_invalidated'] ?? false,
                'form_order_participant_id' => $result['form_order_participant_id'] ?? null,
                'reset' => $result['reset'] ?? null,
                'failed' => $result['failed'] ?? null,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas resetowania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Wystawia fakturę pro forma w iFirma.pl na podstawie zamówienia
     */
    public function createIfirmaProForma(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            // Sprawdzenie czy zamówienie ma wymagane dane nabywcy
            if (empty($zamowienie->buyer_name)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych nabywcy. Nie można wystawić faktury.',
                ], 400);
            }

            // Sprawdzenie czy zamówienie ma produkt i cenę
            if (empty($zamowienie->product_name) || empty($zamowienie->product_price)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych produktu lub ceny. Nie można wystawić faktury.',
                ], 400);
            }

            // Przygotowanie uwag do faktury
            // Sprawdź, czy użytkownik przesłał niestandardowe uwagi (edytowane w formularzu)
            // JavaScript zawsze wyśle to pole (nawet jako pusty string), więc sprawdzamy czy jest w request
            if ($request->has('custom_remarks')) {
                // Pole tekstowe było edytowane - użyj dokładnie tego co jest w polu
                // Jeśli użytkownik wyczyścił pole (pusty string), użyj pustego stringa (nie generuj danych odbiorcy)
                $uwagi = trim($request->input('custom_remarks', ''));
            } else {
                // Pole nie było przesłane w request - generuj automatycznie dane odbiorcy
                $recipientData = [];
                if (! empty($zamowienie->recipient_name)) {
                    $recipientData[] = $zamowienie->recipient_name;
                }
                if (! empty($zamowienie->recipient_address)) {
                    $recipientData[] = $zamowienie->recipient_address;
                }
                if (! empty($zamowienie->recipient_postal_code) && ! empty($zamowienie->recipient_city)) {
                    $recipientData[] = $zamowienie->recipient_postal_code.' '.$zamowienie->recipient_city;
                }
                if (! empty($zamowienie->recipient_nip)) {
                    $recipientData[] = 'NIP: '.preg_replace('/[^0-9]/', '', $zamowienie->recipient_nip);
                }

                $uwagi = "ODBIORCA:\n";
                if (! empty($recipientData)) {
                    $uwagi .= implode("\n", $recipientData);
                }
            }

            // ZAWSZE na końcu dodaj identyfikator zamówienia
            // Dzięki temu każda faktura pro-forma będzie miała powiązanie z zamówieniem
            if (! empty(trim($uwagi))) {
                $uwagi .= "\npnedu.pl #{$zamowienie->id}";
            } else {
                $uwagi = "pnedu.pl #{$zamowienie->id}";
            }

            // Przygotowanie danych kontrahenta (PRO-FORMA) — wspólny builder (ETAP 3).
            // Pro forma NIE dokleja OdbiorcaNaFakturze (publiczna dokumentacja iFirma
            // nie potwierdza obsługi tego pola dla fakturaproformakraj; pro forma nie
            // podlega też KSeF). Patrz docs/KSEF_FORM_ORDERS.md — sekcja „ETAP 3”.
            $kontrahent = (new \App\Services\IfirmaKontrahentBuilder)->buildForProForma($zamowienie);

            // Przygotowanie pozycji faktury
            // Zgodnie z dokumentacją API iFirma - pozycja powinna zawierać:
            // - NazwaPelna (wymagane) - nazwa produktu/usługi
            // - Ilosc (wymagane) - ilość jako float
            // - CenaJednostkowa (wymagane) - cena jednostkowa netto
            // - Jednostka (opcjonalne) - jednostka miary
            // - StawkaVat (wymagane jeśli podatnik VAT) - stawka VAT jako float (0.23 dla 23%)
            // - TypStawkiVat (wymagane) - typ stawki: 'PRC' dla procent, 'ZW' dla zwolnionego
            // Przygotowanie pozycji faktury pro forma
            // Zgodnie z dokumentacją API iFirma - próba z różnymi wariantami nazw pól
            $pozycja = [
                'NazwaPelna' => $this->ifirmaNazwaPelnaFromRequest($request, $zamowienie),
                'Ilosc' => (float) $zamowienie->invoiceLineQuantity(),
                'CenaJednostkowa' => $zamowienie->invoiceUnitPrice(),
                'Jednostka' => 'sztuk',
                'StawkaVat' => 0.23,
                'TypStawkiVat' => 'PRC',
            ];

            // Jeśli konto jest zwolnione z VAT (nievatowiec) – dostosuj stawkę
            if (config('services.ifirma.vat_exempt')) {
                // Zgodnie z dokumentacją dla zwolnienia: TypStawkiVat = 'ZW', usuń/wyzeruj StawkaVat i dodaj podstawę prawną
                unset($pozycja['StawkaVat']);
                $pozycja['TypStawkiVat'] = 'ZW';
                $pozycja['PodstawaPrawna'] = (string) config('services.ifirma.vat_exemption_basis', 'Art. 43 ust. 1 pkt 29 lit. b)');
            }

            // Przygotowanie danych faktury pro forma dla iFirma
            // Zgodnie z dokumentacją API: https://api.ifirma.pl/wystawianie-faktury-proforma/
            // Wymagane pola dla PRO FORMA (NIE są takie same jak dla zwykłej faktury!):
            // - LiczOd (NET/BRT) - TAK
            // - TypFakturyKrajowej (SPRZ/BUD/ZAL) - TAK
            // - DataWystawienia - TAK
            // - SposobZaplaty - TAK (wartości: GTK, POB, PRZ, KAR, PZA, CZK, KOM, BAR, DOT, PAL, ALG, P24, TPA, ELE)
            // - RodzajPodpisuOdbiorcy (OUP/UPO/BPO/BWO) - TAK
            // UWAGA: DataSprzedazy NIE jest używana w fakturach pro forma (tylko w zwykłych fakturach)!

            $invoiceData = [
                'LiczOd' => 'NET',
                'TypFakturyKrajowej' => 'SPRZ', // SPRZ = krajowa sprzedaż
                'DataWystawienia' => now()->format('Y-m-d'),
                // DataSprzedazy - NIE używamy dla pro forma (powoduje błąd walidacji)
                'SposobZaplaty' => 'PRZ', // PRZ = przelew
                'RodzajPodpisuOdbiorcy' => 'BWO', // brak podpisu odbiorcy i wystawcy
                'NumerZamowienia' => (string) $zamowienie->id,
                'Kontrahent' => $kontrahent,
                'Pozycje' => [$pozycja],
            ];

            // Termin płatności pro forma wg trybu rozliczenia (online opłacone vs odroczona vs domyślnie)
            $this->applyIfirmaProFormaPaymentTerms($invoiceData, $zamowienie);

            // Uwagi - dodajemy tylko jeśli są (nie pusty string)
            if (! empty(trim($uwagi ?? ''))) {
                $invoiceData['Uwagi'] = trim($uwagi);
            }

            // Numer konta bankowego - dodajemy tylko jeśli jest skonfigurowany
            $bankAccount = config('services.ifirma.bank_account', '');
            if (! empty(trim($bankAccount))) {
                $invoiceData['NumerKontaBankowego'] = trim($bankAccount);
            }

            // Logowanie danych przed wysłaniem do API
            Log::info('iFirma Pro Forma Request Data', [
                'order_id' => $zamowienie->id,
                'invoice_data' => $invoiceData,
                'invoice_data_json' => json_encode($invoiceData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            ]);

            if ($accountingMonthError = $this->syncIfirmaAccountingMonthBeforeIssue()) {
                return $accountingMonthError;
            }

            // Wystawienie faktury pro forma przez API iFirma
            $ifirmaService = new IfirmaApiService;
            $result = $ifirmaService->createProFormaInvoice($invoiceData);

            // Logowanie pełnej odpowiedzi dla debugowania
            Log::info('iFirma Pro Forma Response', [
                'order_id' => $zamowienie->id,
                'status' => $result['status'] ?? 'unknown',
                'status_code' => $result['status_code'] ?? null,
                'message' => $result['message'] ?? null,
                'full_response' => $result,
            ]);

            // Zwrócenie odpowiedzi
            if ($result['status'] === 'success') {
                // Pobierz Identyfikator z odpowiedzi
                $invoiceId = null;
                if (isset($result['data']['response']['Identyfikator'])) {
                    $invoiceId = $result['data']['response']['Identyfikator'];
                } elseif (isset($result['data']['Identyfikator'])) {
                    $invoiceId = $result['data']['Identyfikator'];
                }

                // Pobierz pełny numer faktury (np. "1/11/2025/ProForma") zamiast samego ID
                $invoiceNumber = null;
                $fullInvoiceData = null;

                if (! empty($invoiceId)) {
                    try {
                        // Pobierz szczegóły faktury z iFirma, aby uzyskać PelnyNumer
                        $invoiceDetails = $ifirmaService->getProFormaInvoice($invoiceId);

                        if ($invoiceDetails['status'] === 'success' && isset($invoiceDetails['data'])) {
                            $fullInvoiceData = $invoiceDetails['data'];

                            $invoiceNumber = $ifirmaService->extractPelnyNumerFromInvoicePayload($fullInvoiceData);
                        }

                        Log::info('iFirma Pro Forma - szczegóły pobrane', [
                            'invoice_id' => $invoiceId,
                            'invoice_number' => $invoiceNumber,
                            'details' => $fullInvoiceData,
                        ]);
                    } catch (Exception $e) {
                        Log::warning('Nie udało się pobrać pełnego numeru faktury', [
                            'invoice_id' => $invoiceId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                // Aktualizacja numeru PRO-FORMA w polu notes (Notatki)
                // PRO-FORMA zapisuje się w notes, nie w invoice_number!
                if (! empty($invoiceNumber)) {
                    // Dodaj numer PRO-FORMA na początku (na górze), spychając poprzednie wpisy w dół
                    $existingNotes = ! empty($zamowienie->notes) ? trim($zamowienie->notes) : '';
                    $proFormaNote = "PRO-FORMA: {$invoiceNumber}";

                    // Sprawdź czy numer PRO-FORMA już nie jest w notatkach
                    if (strpos($zamowienie->notes ?? '', $invoiceNumber) === false) {
                        // Nowy wpis na górze, poprzednie wpisy poniżej
                        $zamowienie->notes = $existingNotes
                            ? "{$proFormaNote}\n{$existingNotes}"
                            : $proFormaNote;
                        $zamowienie->save();
                    }
                }

                // Wysyłka e-mailem (jeśli zaznaczono checkbox)
                $sendEmail = $request->input('send_email', false);
                $emailsSent = [];
                $emailErrors = [];

                if ($sendEmail && ! empty($invoiceId)) {
                    // Zbierz unikalne adresy e-mail (małe litery, bez duplikatów)
                    $emails = [];

                    // E-mail zamawiającego
                    if (! empty($zamowienie->orderer_email)) {
                        $emails[] = strtolower(trim($zamowienie->orderer_email));
                    }

                    // E-mail uczestnika (jeśli różny od zamawiającego)
                    if (! empty(trim($zamowienie->display_participant_email ?? ''))) {
                        $participantEmail = strtolower(trim($zamowienie->display_participant_email));
                        if (! in_array($participantEmail, $emails)) {
                            $emails[] = $participantEmail;
                        }
                    }

                    // Wysyłka do wszystkich adresów
                    foreach ($emails as $email) {
                        try {
                            $sendResult = $ifirmaService->sendProFormaByEmail(
                                $invoiceId,
                                $email,
                                $invoiceNumber,
                                $zamowienie->id
                            );

                            if ($sendResult['status'] === 'success') {
                                $emailsSent[] = $email;
                                Log::info('Faktura pro forma wysłana e-mailem', [
                                    'invoice_id' => $invoiceId,
                                    'email' => $email,
                                ]);
                            } else {
                                $emailErrors[] = [
                                    'email' => $email,
                                    'error' => $sendResult['message'] ?? 'Nieznany błąd',
                                ];
                                Log::warning('Błąd wysyłki faktury pro forma', [
                                    'invoice_id' => $invoiceId,
                                    'email' => $email,
                                    'error' => $sendResult['message'] ?? 'Nieznany błąd',
                                ]);
                            }
                        } catch (Exception $e) {
                            $emailErrors[] = [
                                'email' => $email,
                                'error' => $e->getMessage(),
                            ];
                            Log::error('Exception podczas wysyłki faktury pro forma', [
                                'invoice_id' => $invoiceId,
                                'email' => $email,
                                'exception' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                // Przygotuj wiadomość dla użytkownika
                $message = 'Faktura pro forma została pomyślnie wystawiona w iFirma.pl';
                if (! empty($emailsSent)) {
                    $message .= ' i wysłana na: '.implode(', ', $emailsSent);
                }
                if (! empty($emailErrors)) {
                    $message .= ' (Błędy wysyłki: '.count($emailErrors).')';
                }

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'invoice_number' => $invoiceNumber,
                    'invoice_id' => $invoiceId,
                    'invoice_data' => $invoiceData,
                    'ifirma_response' => $result['data'] ?? $result['raw_response'] ?? null,
                    'emails_sent' => $emailsSent,
                    'email_errors' => $emailErrors,
                    'created_at' => now()->format('d.m.Y H:i'),
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $result['message'] ?? 'Nie udało się wystawić faktury pro forma',
                    'invoice_data' => $invoiceData,
                    'ifirma_response' => $result['raw_response'] ?? null,
                    'status_code' => $result['status_code'] ?? null,
                ], 500);
            }

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas przetwarzania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * HTML panelu statusu operacyjnego (show) — do odświeżenia AJAX po wystawieniu FV bez przeładowania strony.
     */
    /**
     * Partial HTML listy kart uczestników (soft-refresh po provision PNEDU bez reloadu strony).
     */
    public function participantsCardsPartial(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $zamowienie = FormOrder::with([
            'primaryParticipant.participant.liveAccess',
            'participants.participant.liveAccess',
            'course',
        ])->find($id);

        if (! $zamowienie) {
            return response('Zamówienie nie zostało znalezione.', 404);
        }

        $expandFopId = $request->integer('expand_fop_id') ?: null;

        return view('form-orders.partials.participants-cards', [
            'zamowienie' => $zamowienie,
            'expandFopId' => $expandFopId,
        ]);
    }

    /**
     * Partial HTML panelu dostępów produktowych (soft-refresh po nadaniu / wycofaniu).
     */
    public function productFulfillmentPartial(Request $request, int $id)
    {
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $zamowienie = FormOrder::with([
            'orderItems.product',
            'orderItems.recipients.fulfillments',
        ])->find($id);

        if (! $zamowienie) {
            return response('Zamówienie nie zostało znalezione.', 404);
        }

        return view('form-orders.partials.product-fulfillment', [
            'zamowienie' => $zamowienie,
        ]);
    }

    public function operationalStatusPartial(int $id)
    {
        $zamowienie = FormOrder::query()
            ->with(['participants', 'orderItems.recipients.fulfillments'])
            ->findOrFail($id);

        return view('form-orders.partials.operational-status-panel', [
            'zamowienie' => $zamowienie,
        ]);
    }

    /**
     * Sprawdza czy faktura już istnieje w bazie danych (przed wystawieniem)
     */
    public function checkInvoiceStatus($id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            // Sprawdź pole invoice_number w bazie danych (nie w formularzu!)
            $hasInvoice = $zamowienie->has_invoice;
            $invoiceNumber = $zamowienie->invoice_number;

            return response()->json([
                'success' => true,
                'has_invoice' => $hasInvoice,
                'invoice_number' => $invoiceNumber ?: null,
                'order_id' => $zamowienie->id,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas sprawdzania statusu faktury: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lekki status KSeF do pollingu na karcie zamówienia (bez wywołania iFirma).
     */
    public function ifirmaKsefStatus($id)
    {
        $zamowienie = FormOrder::find($id);

        if (! $zamowienie) {
            return response()->json([
                'success' => false,
                'error' => 'Zamówienie nie zostało znalezione.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'ksef_number' => $zamowienie->hasConfirmedKsef() ? $zamowienie->ksef_number : null,
            'ksef_status' => $zamowienie->ksef_status,
            'ksef_error' => $zamowienie->ksef_error,
            'ksef_email_pending' => (bool) $zamowienie->ksef_email_pending,
            'invoice_number' => $zamowienie->invoice_number,
            'awaiting' => $zamowienie->isAwaitingKsefNumber(),
        ]);
    }

    /**
     * Pobiera z iFirma NumerKSeF / daty FV / ifirma_invoice_id.
     * Preferuje zapisane ID; gdy brak lub prefer_number_lookup — wyszukuje po invoice_number.
     */
    public function syncIfirmaKsefMetadata(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            $invoiceNumberOverride = trim((string) $request->input('invoice_number', ''));
            if ($invoiceNumberOverride === '') {
                $invoiceNumberOverride = null;
            }

            $result = app(\App\Services\IfirmaFormOrderKsefSyncService::class)
                ->syncFromIfirmaInvoiceId(
                    $zamowienie,
                    $invoiceNumberOverride,
                    $request->boolean('prefer_number_lookup')
                );

            if (! ($result['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'error' => $result['message'] ?? 'Nie udało się zsynchronizować KSeF z iFirma.',
                    'ifirma_invoice_id' => $result['ifirma_invoice_id'] ?? $zamowienie->ifirma_invoice_id,
                    'ksef_number' => $result['ksef_number'] ?? $zamowienie->ksef_number,
                    'invoice_number' => $result['invoice_number'] ?? null,
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Zsynchronizowano KSeF z iFirma.',
                'ksef_number' => $result['ksef_number'] ?? null,
                'ifirma_invoice_id' => $result['ifirma_invoice_id'] ?? null,
                'invoice_number' => $result['invoice_number'] ?? null,
                'invoice_issue_date' => $result['invoice_issue_date'] ?? null,
                'invoice_due_date' => $result['invoice_due_date'] ?? null,
                'ksef_status' => $result['ksef_status'] ?? null,
                'changed' => $result['changed'] ?? false,
                'ksef_cleared' => $result['ksef_cleared'] ?? false,
                'metadata_cleared' => $result['metadata_cleared'] ?? false,
                'email_sent' => $result['email_sent'] ?? false,
                'emails_sent' => $result['emails_sent'] ?? [],
                'email_errors' => $result['email_errors'] ?? [],
                'ksef_email_pending' => $result['ksef_email_pending'] ?? (bool) $zamowienie->ksef_email_pending,
            ]);
        } catch (Exception $e) {
            Log::error('iFirma KSeF sync failed', [
                'order_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas synchronizacji KSeF: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Wystawia fakturę krajową (nie pro-forma) w iFirma.pl na podstawie zamówienia
     */
    public function createIfirmaInvoice(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            // ZAWSZE sprawdzamy bazę danych (nie formularz!)
            $hasInvoice = $zamowienie->has_invoice;
            $existingInvoiceNumber = $zamowienie->invoice_number;
            $force = $request->input('force', false);

            // Jeśli faktura już istnieje w bazie i nie ma parametru force, zwróć błąd
            if ($hasInvoice && ! $force) {
                // Logowanie próby ponownego wystawienia faktury
                \App\Models\ActivityLog::logCustom(
                    'Próba ponownego wystawienia faktury',
                    "Próba wystawienia faktury dla zamówienia #{$zamowienie->id}, które ma już fakturę: {$existingInvoiceNumber}",
                    [
                        'model_type' => FormOrder::class,
                        'model_id' => $zamowienie->id,
                        'model_name' => "Zamówienie #{$zamowienie->id}",
                        'old_values' => ['invoice_number' => $existingInvoiceNumber],
                    ]
                );

                return response()->json([
                    'success' => false,
                    'error' => 'Faktura dla tego zamówienia została już wystawiona.',
                    'existing_invoice_number' => $existingInvoiceNumber,
                    'message' => 'Aby wystawić nową fakturę, użyj opcji "Mimo to wystaw fakturę" w modalu ostrzeżenia.',
                ], 409); // 409 Conflict
            }

            // Sprawdzenie czy zamówienie ma wymagane dane nabywcy
            if (empty($zamowienie->buyer_name)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych nabywcy. Nie można wystawić faktury.',
                ], 400);
            }

            // Sprawdzenie czy zamówienie ma produkt i cenę
            if (empty($zamowienie->product_name) || empty($zamowienie->product_price)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych produktu lub ceny. Nie można wystawić faktury.',
                ], 400);
            }

            // Przygotowanie uwag do faktury
            // Sprawdź, czy użytkownik przesłał niestandardowe uwagi (edytowane w formularzu)
            // JavaScript zawsze wyśle to pole (nawet jako pusty string), więc sprawdzamy czy jest w request
            if ($request->has('custom_remarks')) {
                // Pole tekstowe było edytowane - użyj dokładnie tego co jest w polu
                // Jeśli użytkownik wyczyścił pole (pusty string), użyj pustego stringa (nie generuj danych odbiorcy)
                $uwagi = trim($request->input('custom_remarks', ''));
            } else {
                // Pole nie było przesłane w request - generuj automatycznie dane odbiorcy
                $recipientData = [];
                if (! empty($zamowienie->recipient_name)) {
                    $recipientData[] = $zamowienie->recipient_name;
                }
                if (! empty($zamowienie->recipient_address)) {
                    $recipientData[] = $zamowienie->recipient_address;
                }
                if (! empty($zamowienie->recipient_postal_code) && ! empty($zamowienie->recipient_city)) {
                    $recipientData[] = $zamowienie->recipient_postal_code.' '.$zamowienie->recipient_city;
                }
                if (! empty($zamowienie->recipient_nip)) {
                    $recipientData[] = 'NIP: '.preg_replace('/[^0-9]/', '', $zamowienie->recipient_nip);
                }

                $uwagi = "ODBIORCA:\n";
                if (! empty($recipientData)) {
                    $uwagi .= implode("\n", $recipientData);
                }
            }

            // ZAWSZE na końcu dodaj identyfikator zamówienia
            if (! empty(trim($uwagi))) {
                $uwagi .= "\npnedu.pl #{$zamowienie->id}";
            } else {
                $uwagi = "pnedu.pl #{$zamowienie->id}";
            }

            // Przygotowanie danych kontrahenta (FAKTURA KRAJOWA) — tylko nabywca, bez Podmiotu3.
            $kontrahent = (new \App\Services\IfirmaKontrahentBuilder)->buildForInvoice($zamowienie);

            // Sprawdzenie, czy konto jest na RYCZAŁCIE
            $isLumpSum = config('services.ifirma.is_lump_sum', false);
            $vatExempt = config('services.ifirma.vat_exempt', false);

            // Przygotowanie pozycji faktury krajowej
            // OBSERWACJA: W formularzu iFirma.pl (UI) NIE MA pola dla StawkaRyczaltu w pozycji faktury
            // To sugeruje, że dla nievatowców na ryczałcie StawkaRyczaltu jest automatycznie
            // pobierane z konfiguracji konta i NIE powinno być podawane explicite w pozycji!
            // Zgodnie z dokumentacją API iFirma dla nievatowców:
            // https://api.ifirma.pl/wystawianie-faktury-sprzedazy-krajowej-dla-nievatowca/

            // Przygotowanie pozycji faktury
            // WAŻNE: Na podstawie działającego kodu PHP kolejność pól jest kluczowa!
            // Kolejność z działającego kodu:
            // 1. PodstawaPrawna (jeśli VAT exempt)
            // 2. StawkaVat (null jeśli VAT exempt)
            // 3. Ilosc
            // 4. CenaJednostkowa
            // 5. NazwaPelna
            // 6. Jednostka
            // 7. TypStawkiVat (na końcu!)

            $cenaJednostkowa = $zamowienie->invoiceUnitPrice();

            $pozycja = [];

            // Dla zwolnionych z VAT: NAJPIERW PodstawaPrawna, POTEM StawkaVat = null
            if ($vatExempt) {
                $pozycja['PodstawaPrawna'] = (string) config('services.ifirma.vat_exemption_basis', 'Art. 43 ust. 1 pkt 29 lit. b)');
                $pozycja['StawkaVat'] = null; // EXPLICITE null (nie brak pola!)
            } else {
                $pozycja['StawkaVat'] = 0.23;
                if ($isLumpSum) {
                    $pozycja['StawkaRyczaltu'] = (float) config('services.ifirma.lump_sum_rate', 0.085);
                }
            }

            // Pozostałe pola w dokładnej kolejności jak w działającym kodzie
            $pozycja['Ilosc'] = (float) $zamowienie->invoiceLineQuantity();
            $pozycja['CenaJednostkowa'] = $cenaJednostkowa;
            $pozycja['NazwaPelna'] = $this->ifirmaNazwaPelnaFromRequest($request, $zamowienie);
            $pozycja['Jednostka'] = 'sztuk';

            // TypStawkiVat NA KOŃCU!
            $pozycja['TypStawkiVat'] = $vatExempt ? 'ZW' : 'PRC';

            // Przygotowanie danych faktury krajowej dla iFirma
            // Zgodnie z dokumentacją: https://api.ifirma.pl/wystawianie-faktury-krajowej/
            // RÓŻNICE vs PRO-FORMA:
            // - Endpoint: fakturakraj.json (nie fakturaproformakraj.json)
            // - DataSprzedazy jest WYMAGANA (w pro-forma jej nie ma)
            // - BRAK pola TypFakturyKrajowej (to pole jest TYLKO dla pro-forma!)
            // - RodzajPodpisuOdbiorcy może być opcjonalne

            // Przygotowanie danych faktury - DOKŁADNA KOLEJNOŚĆ z działającego kodu PHP!
            // WAŻNE: Na podstawie działającego kodu:
            // - LiczOd: 'BRT' dla nievatowców (nie 'NET'!)
            // - RodzajPodpisuOdbiorcy: 'BPO' (nie 'BWO'!)
            // - Kolejność pól jest ważna!

            $invoiceData = [
                'Zaplacono' => 0.00, // PIERWSZA - dokładnie 0.00
                'ZaplaconoNaDokumencie' => 0.00, // DRUGA - dokładnie 0.00
                'LiczOd' => 'BRT', // TRZECIA - BRT dla nievatowców!
                'NumerKontaBankowego' => null,
                'DataWystawienia' => now()->format('Y-m-d'),
                'MiejsceWystawienia' => 'Bieżuń',
                'DataSprzedazy' => now()->format('Y-m-d'),
                'FormatDatySprzedazy' => 'DZN',
                'SposobZaplaty' => 'PRZ',
                'RodzajPodpisuOdbiorcy' => 'BPO', // WAŻNE: BPO, nie BWO!
                'WidocznyNumerBdo' => false,
                'Numer' => null,
                'Pozycje' => [$pozycja],
                'Kontrahent' => $kontrahent,
            ];

            $this->applyIfirmaPaymentSettlementToInvoiceData($invoiceData, $zamowienie);

            // Uwagi
            if (! empty(trim($uwagi))) {
                $invoiceData['Uwagi'] = trim($uwagi);
            }

            // Numer konta bankowego
            $bankAccount = config('services.ifirma.bank_account', '');
            if (! empty(trim($bankAccount))) {
                $invoiceData['NumerKontaBankowego'] = trim($bankAccount);
            }

            $paymentDelay = ! empty($zamowienie->invoice_payment_delay) ? (int) $zamowienie->invoice_payment_delay : 14;

            Log::info('iFirma Invoice Request Data', [
                'order_id' => $zamowienie->id,
                'invoice_data' => $invoiceData,
                'payment_delay_days' => $this->ifirmaShouldMarkInvoiceAsPaid($zamowienie) ? null : $paymentDelay,
                'ifirma_paid_invoice' => $this->ifirmaShouldMarkInvoiceAsPaid($zamowienie),
            ]);

            if ($accountingMonthError = $this->syncIfirmaAccountingMonthBeforeIssue()) {
                return $accountingMonthError;
            }

            // Wystawienie faktury przez API iFirma
            $ifirmaService = new IfirmaApiService;
            $result = $ifirmaService->createInvoice($invoiceData);

            Log::info('iFirma Invoice Response', [
                'order_id' => $zamowienie->id,
                'status' => $result['status'] ?? 'unknown',
                'status_code' => $result['status_code'] ?? null,
                'message' => $result['message'] ?? null,
                'full_response' => $result,
            ]);

            if ($result['status'] === 'success') {
                // Pobierz Identyfikator z odpowiedzi
                $invoiceId = null;
                if (isset($result['data']['response']['Identyfikator'])) {
                    $invoiceId = $result['data']['response']['Identyfikator'];
                } elseif (isset($result['data']['Identyfikator'])) {
                    $invoiceId = $result['data']['Identyfikator'];
                }

                // Pobierz pełny numer faktury
                $invoiceNumber = null;
                $fullInvoiceData = null;

                if (! empty($invoiceId)) {
                    try {
                        $invoiceDetails = $ifirmaService->getInvoice($invoiceId);

                        if ($invoiceDetails['status'] === 'success' && isset($invoiceDetails['data'])) {
                            $fullInvoiceData = $invoiceDetails['data'];

                            $invoiceNumber = $ifirmaService->extractPelnyNumerFromInvoicePayload($fullInvoiceData);
                        }

                        Log::info('iFirma Invoice - szczegóły pobrane', [
                            'invoice_id' => $invoiceId,
                            'invoice_number' => $invoiceNumber,
                            'details' => $fullInvoiceData,
                        ]);
                    } catch (Exception $e) {
                        Log::warning('Nie udało się pobrać pełnego numeru faktury', [
                            'invoice_id' => $invoiceId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                // Aktualizacja numeru faktury w zamówieniu (pole invoice_number)
                // Faktura krajowa zapisuje się w invoice_number (nie w invoice_notes!)
                if (! empty($invoiceNumber)) {
                    $oldInvoiceNumber = $zamowienie->invoice_number;

                    // Aktualizuj numer faktury (nadpisz jeśli force=true, puste albo omyłkowe ID iFirma)
                    if ($ifirmaService->isMissingOrIfirmaDocumentId($oldInvoiceNumber) || $force) {
                        // Analityka (ADR-005): numer ustawiony przez iFirma → invoice_path_type=ifirma.
                        \App\Services\Analytics\InvoiceAnalyticsTracker::hintSource(
                            \App\Services\Analytics\InvoiceAnalyticsTracker::PATH_IFIRMA
                        );
                        $zamowienie->invoice_number = $invoiceNumber;
                        if (! empty($invoiceId)) {
                            $zamowienie->ifirma_invoice_id = (string) $invoiceId;
                        }
                        $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
                        $zamowienie->save();

                        // Logowanie operacji wystawienia faktury
                        $logDescription = $force && ! empty($oldInvoiceNumber)
                            ? "Wystawiono nową fakturę {$invoiceNumber} dla zamówienia #{$zamowienie->id} (nadpisano poprzednią fakturę: {$oldInvoiceNumber})"
                            : "Wystawiono fakturę {$invoiceNumber} dla zamówienia #{$zamowienie->id}";

                        \App\Models\ActivityLog::logCustom(
                            'Wystawienie faktury iFirma',
                            $logDescription,
                            [
                                'model_type' => FormOrder::class,
                                'model_id' => $zamowienie->id,
                                'model_name' => "Zamówienie #{$zamowienie->id}",
                                'old_values' => $oldInvoiceNumber ? ['invoice_number' => $oldInvoiceNumber] : null,
                                'new_values' => array_filter([
                                    'invoice_number' => $invoiceNumber,
                                    'ifirma_invoice_id' => ! empty($invoiceId) ? (string) $invoiceId : null,
                                    'invoice_issue_date' => $zamowienie->invoice_issue_date?->toDateString(),
                                    'invoice_due_date' => $zamowienie->invoice_due_date?->toDateString(),
                                ]),
                            ]
                        );
                    } elseif (! empty($invoiceId)) {
                        if (empty($zamowienie->ifirma_invoice_id)) {
                            $zamowienie->ifirma_invoice_id = (string) $invoiceId;
                        }
                        $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
                        $zamowienie->save();
                    }
                } elseif (! empty($invoiceId)) {
                    if (empty($zamowienie->ifirma_invoice_id)) {
                        $zamowienie->ifirma_invoice_id = (string) $invoiceId;
                    }
                    if ($ifirmaService->looksLikeIfirmaDocumentId((string) ($zamowienie->invoice_number ?? ''))) {
                        $zamowienie->invoice_number = null;
                    }
                    $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
                    $zamowienie->save();
                }

                // Wysyłka e-mailem (jeśli zaznaczono checkbox)
                $sendEmail = $request->input('send_email', false);
                $emailsSent = [];
                $emailErrors = [];

                if ($sendEmail && ! empty($invoiceId)) {
                    $emails = [];

                    if (! empty($zamowienie->orderer_email)) {
                        $emails[] = strtolower(trim($zamowienie->orderer_email));
                    }

                    if (! empty(trim($zamowienie->display_participant_email ?? ''))) {
                        $participantEmail = strtolower(trim($zamowienie->display_participant_email));
                        if (! in_array($participantEmail, $emails)) {
                            $emails[] = $participantEmail;
                        }
                    }

                    foreach ($emails as $email) {
                        try {
                            $sendResult = $ifirmaService->sendInvoiceByEmail(
                                $invoiceId,
                                $email,
                                $invoiceNumber,
                                $zamowienie->id,
                                'invoice'
                            );

                            if ($sendResult['status'] === 'success') {
                                $emailsSent[] = $email;
                                Log::info('Faktura wysłana e-mailem', [
                                    'invoice_id' => $invoiceId,
                                    'email' => $email,
                                ]);
                            } else {
                                $emailErrors[] = [
                                    'email' => $email,
                                    'error' => $sendResult['message'] ?? 'Nieznany błąd',
                                ];
                                Log::warning('Błąd wysyłki faktury', [
                                    'invoice_id' => $invoiceId,
                                    'email' => $email,
                                    'error' => $sendResult['message'] ?? 'Nieznany błąd',
                                ]);
                            }
                        } catch (Exception $e) {
                            $emailErrors[] = [
                                'email' => $email,
                                'error' => $e->getMessage(),
                            ];
                            Log::error('Exception podczas wysyłki faktury', [
                                'invoice_id' => $invoiceId,
                                'email' => $email,
                                'exception' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                $message = 'Faktura została pomyślnie wystawiona w iFirma.pl';
                if (! empty($emailsSent)) {
                    $message .= ' i wysłana na: '.implode(', ', $emailsSent);
                }
                if (! empty($emailErrors)) {
                    $message .= ' (Błędy wysyłki: '.count($emailErrors).')';
                }

                return response()->json(array_merge([
                    'success' => true,
                    'message' => $message,
                    'invoice_number' => $invoiceNumber,
                    'invoice_id' => $invoiceId,
                    'invoice_data' => $invoiceData,
                    'ifirma_response' => $result['data'] ?? $result['raw_response'] ?? null,
                    'emails_sent' => $emailsSent,
                    'email_errors' => $emailErrors,
                    'created_at' => now()->format('d.m.Y H:i'),
                ], $this->invoiceDocumentDatesJsonPayload($zamowienie)));
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $result['message'] ?? 'Nie udało się wystawić faktury',
                    'invoice_data' => $invoiceData,
                    'ifirma_response' => $result['raw_response'] ?? null,
                    'status_code' => $result['status_code'] ?? null,
                ], 500);
            }

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas przetwarzania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Wystawia fakturę w iFirma z nabywcą i odbiorcą jako osobne podmioty
     * Nabywca (buyer) - podmiot 2 (Kontrahent)
     * Odbiorca (recipient) - podmiot 3 (DodatkowyPodmiot)
     *
     * @param  int  $id  ID zamówienia
     * @return \Illuminate\Http\JsonResponse
     */
    public function createIfirmaInvoiceWithReceiver(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            // ZAWSZE sprawdzamy bazę danych (nie formularz!)
            $hasInvoice = $zamowienie->has_invoice;
            $existingInvoiceNumber = $zamowienie->invoice_number;
            $force = $request->input('force', false);

            // Jeśli faktura już istnieje w bazie i nie ma parametru force, zwróć błąd
            if ($hasInvoice && ! $force) {
                // Logowanie próby ponownego wystawienia faktury
                \App\Models\ActivityLog::logCustom(
                    'Próba ponownego wystawienia faktury z odbiorcą',
                    "Próba wystawienia faktury z odbiorcą dla zamówienia #{$zamowienie->id}, które ma już fakturę: {$existingInvoiceNumber}",
                    [
                        'model_type' => FormOrder::class,
                        'model_id' => $zamowienie->id,
                        'model_name' => "Zamówienie #{$zamowienie->id}",
                        'old_values' => ['invoice_number' => $existingInvoiceNumber],
                    ]
                );

                return response()->json([
                    'success' => false,
                    'error' => 'Faktura dla tego zamówienia została już wystawiona.',
                    'existing_invoice_number' => $existingInvoiceNumber,
                    'message' => 'Aby wystawić nową fakturę, użyj opcji "Mimo to wystaw fakturę" w modalu ostrzeżenia.',
                ], 409); // 409 Conflict
            }

            // Sprawdzenie czy zamówienie ma wymagane dane nabywcy
            if (empty($zamowienie->buyer_name)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych nabywcy. Nie można wystawić faktury.',
                ], 400);
            }

            // Sprawdzenie czy zamówienie ma produkt i cenę
            if (empty($zamowienie->product_name) || empty($zamowienie->product_price)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych produktu lub ceny. Nie można wystawić faktury.',
                ], 400);
            }

            // Uwagi - edytowalna textarea z UI + automatyczny identyfikator zamówienia.
            // Pozwala m.in. dodać linię „UCZESTNIK: …” / „UCZESTNICY: …” do faktury.
            $uwagi = $this->ifirmaCustomRemarksFromRequest($request, $zamowienie);

            // Kontrahent (nabywca) + PodmiotyDodatkowe (Podmiot3) — od 2026-08-04 iFirma wymaga
            // root `PodmiotyDodatkowe`, nie `Kontrahent.OdbiorcaNaFakturze`.
            try {
                [$kontrahent, $podmiotyDodatkowe] = $this->buildIfirmaKontrahentAndPodmiotyDodatkowe(
                    $zamowienie,
                    \App\Services\IfirmaKontrahentBuilder::PODMIOT3_MODE_INVOICE_WITH_RECEIVER
                );
            } catch (\InvalidArgumentException $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            } catch (\App\Services\IfirmaKontrahentException $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
            } catch (\RuntimeException $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            // Sprawdzenie, czy konto jest na RYCZAŁCIE
            $isLumpSum = config('services.ifirma.is_lump_sum', false);
            $vatExempt = config('services.ifirma.vat_exempt', false);

            // Przygotowanie pozycji faktury (Ilosc = liczba uczestników, CenaJednostkowa = cena za osobę)
            $cenaJednostkowa = $zamowienie->invoiceUnitPrice();

            $pozycja = [];

            // Dla zwolnionych z VAT: NAJPIERW PodstawaPrawna, POTEM StawkaVat = null
            if ($vatExempt) {
                $pozycja['PodstawaPrawna'] = (string) config('services.ifirma.vat_exemption_basis', 'Art. 43 ust. 1 pkt 29 lit. b)');
                $pozycja['StawkaVat'] = null;
            } else {
                $pozycja['StawkaVat'] = 0.23;
                if ($isLumpSum) {
                    $pozycja['StawkaRyczaltu'] = (float) config('services.ifirma.lump_sum_rate', 0.085);
                }
            }

            // Pozostałe pola
            $pozycja['Ilosc'] = (float) $zamowienie->invoiceLineQuantity();
            $pozycja['CenaJednostkowa'] = $cenaJednostkowa;
            $pozycja['NazwaPelna'] = $this->ifirmaNazwaPelnaFromRequest($request, $zamowienie);
            $pozycja['Jednostka'] = 'sztuk';
            $pozycja['TypStawkiVat'] = $vatExempt ? 'ZW' : 'PRC';

            // Przygotowanie danych faktury krajowej z Podmiotem3 w PodmiotyDodatkowe
            $invoiceData = [
                'Zaplacono' => 0.00,
                'ZaplaconoNaDokumencie' => 0.00,
                'LiczOd' => 'BRT',
                'NumerKontaBankowego' => null,
                'DataWystawienia' => now()->format('Y-m-d'),
                'MiejsceWystawienia' => 'Bieżuń',
                'DataSprzedazy' => now()->format('Y-m-d'),
                'FormatDatySprzedazy' => 'DZN',
                'SposobZaplaty' => 'PRZ',
                'RodzajPodpisuOdbiorcy' => 'BPO',
                'WidocznyNumerBdo' => false,
                'Numer' => null,
                'Pozycje' => [$pozycja],
                'Kontrahent' => $kontrahent,
            ];

            $this->attachIfirmaPodmiotyDodatkoweToInvoiceData($invoiceData, $podmiotyDodatkowe);

            $this->applyIfirmaPaymentSettlementToInvoiceData($invoiceData, $zamowienie);

            // Uwagi - tylko identyfikator zamówienia
            $invoiceData['Uwagi'] = $uwagi;

            // Numer konta bankowego - dodaj tylko jeśli istnieje
            $bankAccount = config('services.ifirma.bank_account', '');
            if (! empty(trim($bankAccount))) {
                $invoiceData['NumerKontaBankowego'] = trim($bankAccount);
            }

            $paymentDelay = ! empty($zamowienie->invoice_payment_delay) ? (int) $zamowienie->invoice_payment_delay : 14;

            // Logowanie szczegółowej struktury danych przed wysłaniem
            Log::info('iFirma Invoice With Receiver Request Data', [
                'order_id' => $zamowienie->id,
                'invoice_data' => $invoiceData,
                'kontrahent' => $kontrahent,
                'podmioty_dodatkowe' => $podmiotyDodatkowe,
                'payment_delay_days' => $this->ifirmaShouldMarkInvoiceAsPaid($zamowienie) ? null : $paymentDelay,
                'ifirma_paid_invoice' => $this->ifirmaShouldMarkInvoiceAsPaid($zamowienie),
                'json_preview' => json_encode($invoiceData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ]);

            if ($accountingMonthError = $this->syncIfirmaAccountingMonthBeforeIssue()) {
                return $accountingMonthError;
            }

            // Wystawienie faktury przez API iFirma
            $ifirmaService = new IfirmaApiService;
            $result = $ifirmaService->createInvoice($invoiceData);

            Log::info('iFirma Invoice With Receiver Response', [
                'order_id' => $zamowienie->id,
                'status' => $result['status'] ?? 'unknown',
                'status_code' => $result['status_code'] ?? null,
                'message' => $result['message'] ?? null,
                'full_response' => $result,
                'parsed_data' => $result['parsed_data'] ?? null,
            ]);

            // Sprawdź czy odpowiedź zawiera błąd (nawet jeśli status_code=200)
            // API iFirma może zwrócić Kod=200 z błędem walidacji w Informacja
            $hasError = false;
            if (isset($result['parsed_data']['response'])) {
                $apiResponse = $result['parsed_data']['response'];
                if (isset($apiResponse['Informacja']) &&
                    (stripos($apiResponse['Informacja'], 'niepoprawna') !== false ||
                     stripos($apiResponse['Informacja'], 'nie można') !== false)) {
                    $hasError = true;
                }
            }

            if ($result['status'] === 'success' && ! $hasError) {
                // Pobierz Identyfikator z odpowiedzi
                $invoiceId = null;
                if (isset($result['data']['response']['Identyfikator'])) {
                    $invoiceId = $result['data']['response']['Identyfikator'];
                } elseif (isset($result['data']['Identyfikator'])) {
                    $invoiceId = $result['data']['Identyfikator'];
                }

                // Pobierz pełny numer faktury
                $invoiceNumber = null;
                $fullInvoiceData = null;

                if (! empty($invoiceId)) {
                    try {
                        $invoiceDetails = $ifirmaService->getInvoice($invoiceId);

                        if ($invoiceDetails['status'] === 'success' && isset($invoiceDetails['data'])) {
                            $fullInvoiceData = $invoiceDetails['data'];

                            $invoiceNumber = $ifirmaService->extractPelnyNumerFromInvoicePayload($fullInvoiceData);
                        }

                        Log::info('iFirma Invoice With Receiver - szczegóły pobrane', [
                            'invoice_id' => $invoiceId,
                            'invoice_number' => $invoiceNumber,
                            'details' => $fullInvoiceData,
                        ]);
                    } catch (Exception $e) {
                        Log::warning('Nie udało się pobrać pełnego numeru faktury', [
                            'invoice_id' => $invoiceId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                // Aktualizacja numeru faktury w zamówieniu
                if (! empty($invoiceNumber)) {
                    $oldInvoiceNumber = $zamowienie->invoice_number;

                    // Aktualizuj numer faktury (nadpisz jeśli force=true, puste albo omyłkowe ID iFirma)
                    if ($ifirmaService->isMissingOrIfirmaDocumentId($oldInvoiceNumber) || $force) {
                        // Analityka (ADR-005): numer ustawiony przez iFirma → invoice_path_type=ifirma.
                        \App\Services\Analytics\InvoiceAnalyticsTracker::hintSource(
                            \App\Services\Analytics\InvoiceAnalyticsTracker::PATH_IFIRMA
                        );
                        $zamowienie->invoice_number = $invoiceNumber;
                        if (! empty($invoiceId)) {
                            $zamowienie->ifirma_invoice_id = (string) $invoiceId;
                        }
                        $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
                        $zamowienie->save();

                        // Logowanie operacji wystawienia faktury
                        $logDescription = $force && ! empty($oldInvoiceNumber)
                            ? "Wystawiono nową fakturę z odbiorcą {$invoiceNumber} dla zamówienia #{$zamowienie->id} (nadpisano poprzednią fakturę: {$oldInvoiceNumber})"
                            : "Wystawiono fakturę z odbiorcą {$invoiceNumber} dla zamówienia #{$zamowienie->id}";

                        \App\Models\ActivityLog::logCustom(
                            'Wystawienie faktury iFirma z odbiorcą',
                            $logDescription,
                            [
                                'model_type' => FormOrder::class,
                                'model_id' => $zamowienie->id,
                                'model_name' => "Zamówienie #{$zamowienie->id}",
                                'old_values' => $oldInvoiceNumber ? ['invoice_number' => $oldInvoiceNumber] : null,
                                'new_values' => array_filter([
                                    'invoice_number' => $invoiceNumber,
                                    'ifirma_invoice_id' => ! empty($invoiceId) ? (string) $invoiceId : null,
                                    'invoice_issue_date' => $zamowienie->invoice_issue_date?->toDateString(),
                                    'invoice_due_date' => $zamowienie->invoice_due_date?->toDateString(),
                                ]),
                            ]
                        );
                    } elseif (! empty($invoiceId)) {
                        if (empty($zamowienie->ifirma_invoice_id)) {
                            $zamowienie->ifirma_invoice_id = (string) $invoiceId;
                        }
                        $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
                        $zamowienie->save();
                    }
                } elseif (! empty($invoiceId)) {
                    if (empty($zamowienie->ifirma_invoice_id)) {
                        $zamowienie->ifirma_invoice_id = (string) $invoiceId;
                    }
                    if ($ifirmaService->looksLikeIfirmaDocumentId((string) ($zamowienie->invoice_number ?? ''))) {
                        $zamowienie->invoice_number = null;
                    }
                    $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
                    $zamowienie->save();
                }

                // Wysyłka e-mailem (jeśli zaznaczono checkbox)
                $sendEmail = $request->input('send_email', false);
                $emailsSent = [];
                $emailErrors = [];

                if ($sendEmail && ! empty($invoiceId)) {
                    $emails = [];

                    if (! empty($zamowienie->orderer_email)) {
                        $emails[] = strtolower(trim($zamowienie->orderer_email));
                    }

                    if (! empty(trim($zamowienie->display_participant_email ?? ''))) {
                        $participantEmail = strtolower(trim($zamowienie->display_participant_email));
                        if (! in_array($participantEmail, $emails)) {
                            $emails[] = $participantEmail;
                        }
                    }

                    foreach ($emails as $email) {
                        try {
                            $sendResult = $ifirmaService->sendInvoiceByEmail(
                                $invoiceId,
                                $email,
                                $invoiceNumber,
                                $zamowienie->id,
                                'invoice'
                            );

                            if ($sendResult['status'] === 'success') {
                                $emailsSent[] = $email;
                                Log::info('Faktura z odbiorcą wysłana e-mailem', [
                                    'invoice_id' => $invoiceId,
                                    'email' => $email,
                                ]);
                            } else {
                                $emailErrors[] = [
                                    'email' => $email,
                                    'error' => $sendResult['message'] ?? 'Nieznany błąd',
                                ];
                                Log::warning('Błąd wysyłki faktury z odbiorcą', [
                                    'invoice_id' => $invoiceId,
                                    'email' => $email,
                                    'error' => $sendResult['message'] ?? 'Nieznany błąd',
                                ]);
                            }
                        } catch (Exception $e) {
                            $emailErrors[] = [
                                'email' => $email,
                                'error' => $e->getMessage(),
                            ];
                            Log::error('Exception podczas wysyłki faktury z odbiorcą', [
                                'invoice_id' => $invoiceId,
                                'email' => $email,
                                'exception' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                $message = 'Faktura z odbiorcą została pomyślnie wystawiona w iFirma.pl';
                if (! empty($emailsSent)) {
                    $message .= ' i wysłana na: '.implode(', ', $emailsSent);
                }
                if (! empty($emailErrors)) {
                    $message .= ' (Błędy wysyłki: '.count($emailErrors).')';
                }

                return response()->json(array_merge([
                    'success' => true,
                    'message' => $message,
                    'invoice_number' => $invoiceNumber,
                    'invoice_id' => $invoiceId,
                    'invoice_data' => $invoiceData,
                    'ifirma_response' => $result['data'] ?? $result['raw_response'] ?? null,
                    'emails_sent' => $emailsSent,
                    'email_errors' => $emailErrors,
                    'created_at' => now()->format('d.m.Y H:i'),
                ], $this->invoiceDocumentDatesJsonPayload($zamowienie)));
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $result['message'] ?? 'Nie udało się wystawić faktury',
                    'invoice_data' => $invoiceData,
                    'ifirma_response' => $result['raw_response'] ?? null,
                    'status_code' => $result['status_code'] ?? null,
                ], 500);
            }

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas przetwarzania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Wyświetla formularz edycji zamówienia
     * Dane uczestnika: preferuje form_order_participants, fallback do form_orders
     */
    public function edit(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::with(['primaryParticipant', 'participants', 'orderItems.product'])->findOrFail($id);
            $participantService = app(FormOrderAdminParticipantService::class);
            $participantsPrefill = $participantService->rowsFromFormOrder($zamowienie);
            if ($participantsPrefill === []) {
                $participantsPrefill = [[
                    'first_name' => $zamowienie->display_participant_name
                        ? (explode(' ', trim((string) $zamowienie->display_participant_name), 2)[0] ?? '')
                        : '',
                    'last_name' => $zamowienie->display_participant_name
                        ? (explode(' ', trim((string) $zamowienie->display_participant_name), 2)[1] ?? '')
                        : '',
                    'email' => (string) ($zamowienie->display_participant_email ?? ''),
                ]];
            }

            $participantCount = max(1, count($participantsPrefill));
            $flatOrderPrice = (bool) $zamowienie->flat_order_price;
            $participantUnitPrice = $zamowienie->product_price !== null
                ? ($flatOrderPrice
                    ? round((float) $zamowienie->product_price, 2)
                    : round(((float) $zamowienie->product_price) / $participantCount, 2))
                : null;

            $participant = $zamowienie->primaryParticipant;

            $editCatalogItem = $zamowienie->orderItems->first();
            $selectedCatalogProduct = null;
            $catalogPriceOptions = [];
            $selectedProductPriceId = old('product_price_id', $editCatalogItem?->product_price_id);
            if ($zamowienie->isProductOrder() || old('order_kind') === 'product') {
                $catalogProductId = old('catalog_product_id', $editCatalogItem?->product_id);
                if ($catalogProductId) {
                    $selectedCatalogProduct = \App\Models\Product::query()
                        ->with(['defaultOffer.activePrices', 'offers.activePrices'])
                        ->withTrashed()
                        ->find((int) $catalogProductId);
                    if ($selectedCatalogProduct) {
                        $catalogPriceOptions = $this->catalogProductPriceOptions($selectedCatalogProduct);
                    }
                }
            }

            return view('form-orders.edit', compact(
                'zamowienie',
                'participant',
                'participantsPrefill',
                'participantUnitPrice',
                'flatOrderPrice',
                'selectedCatalogProduct',
                'catalogPriceOptions',
                'selectedProductPriceId'
            ));
        } catch (Exception $e) {
            return redirect()->route('form-orders.index')->with('error', 'Zamówienie nie zostało znalezione.');
        }
    }

    /**
     * Wystawia fakturę w iFirma, przesyła do KSeF i opcjonalnie wysyła na e-mail
     *
     * @param  int  $id  ID zamówienia
     * @return \Illuminate\Http\JsonResponse
     */
    public function createIfirmaInvoiceWithKsef(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::find($id);

            if (! $zamowienie) {
                return response()->json([
                    'success' => false,
                    'error' => 'Zamówienie nie zostało znalezione.',
                ], 404);
            }

            // ZAWSZE sprawdzamy bazę danych (nie formularz!)
            $hasInvoice = $zamowienie->has_invoice;
            $existingInvoiceNumber = $zamowienie->invoice_number;
            $force = $request->input('force', false);
            $phase = (string) $request->input('phase', 'full');

            if ($phase === 'ksef') {
                $invoiceId = trim((string) $request->input('invoice_id', ''));
                if ($invoiceId === '') {
                    return response()->json([
                        'success' => false,
                        'error' => 'Brak identyfikatora faktury iFirma do przesłania do KSeF.',
                        'step' => 'ksef_send',
                    ], 400);
                }

                if ((string) ($zamowienie->ifirma_invoice_id ?? '') !== $invoiceId) {
                    $zamowienie->clearInvoiceIntegrationMetadata();
                    $zamowienie->ifirma_invoice_id = $invoiceId;
                    $zamowienie->save();
                }

                return app(IfirmaFormOrderKsefSubmissionService::class)->submit(
                    $zamowienie,
                    new IfirmaApiService,
                    $invoiceId,
                    $zamowienie->invoice_number,
                    $request
                );
            }

            // Jeśli faktura już istnieje w bazie i nie ma parametru force, zwróć błąd
            if ($hasInvoice && ! $force) {
                return response()->json([
                    'success' => false,
                    'error' => 'Faktura dla tego zamówienia została już wystawiona.',
                    'existing_invoice_number' => $existingInvoiceNumber,
                    'message' => 'Aby wystawić nową fakturę, użyj opcji "Mimo to wystaw fakturę" w modalu ostrzeżenia.',
                ], 409);
            }

            // Sprawdzenie czy zamówienie ma wymagane dane nabywcy
            if (empty($zamowienie->buyer_name)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych nabywcy. Nie można wystawić faktury.',
                ], 400);
            }

            // Sprawdzenie czy zamówienie ma produkt i cenę
            if (empty($zamowienie->product_name) || empty($zamowienie->product_price)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Brak danych produktu lub ceny. Nie można wystawić faktury.',
                ], 400);
            }

            // Uwagi - edytowalna textarea z UI + automatyczny identyfikator zamówienia.
            // Pozwala m.in. dodać linię "UCZESTNIK: ..." / "UCZESTNICY: ..." do faktury.
            $uwagi = $this->ifirmaCustomRemarksFromRequest($request, $zamowienie);

            // Ten sam tryb Podmiotu3 co fioletowy przycisk — root `PodmiotyDodatkowe` (od 2026-08-04).
            try {
                [$kontrahent, $podmiotyDodatkowe] = $this->buildIfirmaKontrahentAndPodmiotyDodatkowe(
                    $zamowienie,
                    \App\Services\IfirmaKontrahentBuilder::PODMIOT3_MODE_INVOICE_WITH_RECEIVER
                );
            } catch (\InvalidArgumentException $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
            } catch (\App\Services\IfirmaKontrahentException $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
            } catch (\RuntimeException $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            // Sprawdzenie, czy konto jest na RYCZAŁCIE
            $isLumpSum = config('services.ifirma.is_lump_sum', false);
            $vatExempt = config('services.ifirma.vat_exempt', false);

            // Przygotowanie pozycji faktury (Ilosc = liczba uczestników, CenaJednostkowa = cena za osobę)
            $cenaJednostkowa = $zamowienie->invoiceUnitPrice();

            $pozycja = [];

            // Dla zwolnionych z VAT: NAJPIERW PodstawaPrawna, POTEM StawkaVat = null
            if ($vatExempt) {
                $pozycja['PodstawaPrawna'] = (string) config('services.ifirma.vat_exemption_basis', 'Art. 43 ust. 1 pkt 29 lit. b)');
                $pozycja['StawkaVat'] = null;
            } else {
                $pozycja['StawkaVat'] = 0.23;
                if ($isLumpSum) {
                    $pozycja['StawkaRyczaltu'] = (float) config('services.ifirma.lump_sum_rate', 0.085);
                }
            }

            // Pozostałe pola
            $pozycja['Ilosc'] = (float) $zamowienie->invoiceLineQuantity();
            $pozycja['CenaJednostkowa'] = $cenaJednostkowa;
            $pozycja['NazwaPelna'] = $this->ifirmaNazwaPelnaFromRequest($request, $zamowienie);
            $pozycja['Jednostka'] = 'sztuk';
            $pozycja['TypStawkiVat'] = $vatExempt ? 'ZW' : 'PRC';

            // Przygotowanie danych faktury krajowej z Podmiotem3 w PodmiotyDodatkowe
            $invoiceData = [
                'Zaplacono' => 0.00,
                'ZaplaconoNaDokumencie' => 0.00,
                'LiczOd' => 'BRT',
                'NumerKontaBankowego' => null,
                'DataWystawienia' => now()->format('Y-m-d'),
                'MiejsceWystawienia' => 'Bieżuń',
                'DataSprzedazy' => now()->format('Y-m-d'),
                'FormatDatySprzedazy' => 'DZN',
                'SposobZaplaty' => 'PRZ',
                'RodzajPodpisuOdbiorcy' => 'BPO',
                'WidocznyNumerBdo' => false,
                'Numer' => null,
                'Pozycje' => [$pozycja],
                'Kontrahent' => $kontrahent,
            ];

            $this->attachIfirmaPodmiotyDodatkoweToInvoiceData($invoiceData, $podmiotyDodatkowe);

            $this->applyIfirmaPaymentSettlementToInvoiceData($invoiceData, $zamowienie);

            // Uwagi - tylko identyfikator zamówienia
            $invoiceData['Uwagi'] = $uwagi;

            // Numer konta bankowego - dodaj tylko jeśli istnieje
            $bankAccount = config('services.ifirma.bank_account', '');
            if (! empty(trim($bankAccount))) {
                $invoiceData['NumerKontaBankowego'] = trim($bankAccount);
            }

            $paymentDelay = ! empty($zamowienie->invoice_payment_delay) ? (int) $zamowienie->invoice_payment_delay : 14;

            // Logowanie szczegółowej struktury danych przed wysłaniem
            Log::info('iFirma Invoice With KSeF Request Data', [
                'order_id' => $zamowienie->id,
                'invoice_data' => $invoiceData,
                'kontrahent' => $kontrahent,
                'podmioty_dodatkowe' => $podmiotyDodatkowe,
                'payment_delay_days' => $this->ifirmaShouldMarkInvoiceAsPaid($zamowienie) ? null : $paymentDelay,
                'ifirma_paid_invoice' => $this->ifirmaShouldMarkInvoiceAsPaid($zamowienie),
            ]);

            if ($accountingMonthError = $this->syncIfirmaAccountingMonthBeforeIssue()) {
                return $accountingMonthError;
            }

            // KROK 1: Wystawienie faktury krajowej przez API iFirma
            $ifirmaService = new IfirmaApiService;
            $result = $ifirmaService->createInvoice($invoiceData);

            Log::info('iFirma Invoice With KSeF Response', [
                'order_id' => $zamowienie->id,
                'status' => $result['status'] ?? 'unknown',
                'status_code' => $result['status_code'] ?? null,
                'message' => $result['message'] ?? null,
            ]);

            // Zwrócenie odpowiedzi
            if ($result['status'] !== 'success') {
                return response()->json([
                    'success' => false,
                    'error' => $result['message'] ?? 'Nie udało się wystawić faktury',
                    'step' => 'invoice_creation',
                    'details' => $result,
                ], $result['status_code'] ?? 500);
            }

            // Pobierz Identyfikator z odpowiedzi
            $invoiceId = null;
            if (isset($result['data']['response']['Identyfikator'])) {
                $invoiceId = $result['data']['response']['Identyfikator'];
            } elseif (isset($result['data']['Identyfikator'])) {
                $invoiceId = $result['data']['Identyfikator'];
            }

            if (empty($invoiceId)) {
                Log::error('iFirma Invoice With KSeF: Brak Identyfikatora w odpowiedzi', [
                    'order_id' => $zamowienie->id,
                    'response' => $result,
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'Nie udało się uzyskać identyfikatora faktury z odpowiedzi iFirma',
                    'step' => 'invoice_creation',
                    'details' => $result,
                ], 500);
            }

            // Pobierz pełny numer faktury
            $invoiceNumber = null;
            $fullInvoiceData = null;
            try {
                $invoiceDetails = $ifirmaService->getInvoice($invoiceId);
                if ($invoiceDetails['status'] === 'success' && isset($invoiceDetails['data'])) {
                    $fullInvoiceData = $invoiceDetails['data'];
                    $invoiceNumber = $ifirmaService->extractPelnyNumerFromInvoicePayload($fullInvoiceData);
                }
            } catch (Exception $e) {
                Log::warning('Nie udało się pobrać pełnego numeru faktury', [
                    'invoice_id' => $invoiceId,
                    'error' => $e->getMessage(),
                ]);
            }

            // Aktualizacja numeru faktury w bazie — invoice_number = PelnyNumer, nigdy Identyfikator iFirma.
            // Analityka (ADR-005): numer ustawiony przez iFirma (KSeF) → invoice_path_type=ifirma.
            $oldInvoiceNumber = $zamowienie->invoice_number;
            $oldIfirmaInvoiceId = trim((string) ($zamowienie->ifirma_invoice_id ?? ''));
            if ($oldIfirmaInvoiceId !== (string) $invoiceId) {
                // Nowy dokument nie może odziedziczyć numeru/statusu KSeF poprzedniej,
                // skorygowanej lub anulowanej faktury.
                $zamowienie->clearInvoiceIntegrationMetadata();
            }
            if ($invoiceNumber !== null && $invoiceNumber !== ''
                && ($ifirmaService->isMissingOrIfirmaDocumentId($oldInvoiceNumber) || $force)) {
                \App\Services\Analytics\InvoiceAnalyticsTracker::hintSource(
                    \App\Services\Analytics\InvoiceAnalyticsTracker::PATH_IFIRMA
                );
                $zamowienie->invoice_number = $invoiceNumber;
            } elseif ($ifirmaService->looksLikeIfirmaDocumentId((string) ($oldInvoiceNumber ?? ''))) {
                $zamowienie->invoice_number = null;
            }
            $zamowienie->ifirma_invoice_id = (string) $invoiceId;
            $this->applyInvoiceDocumentDatesFromPayload($zamowienie, $invoiceData, $fullInvoiceData);
            $zamowienie->save();

            $resolvedInvoiceNumber = $invoiceNumber
                ?? (! $ifirmaService->isMissingOrIfirmaDocumentId($zamowienie->invoice_number)
                    ? (string) $zamowienie->invoice_number
                    : null);

            if ($phase === 'create') {
                $sendEmail = filter_var($request->input('send_email', false), FILTER_VALIDATE_BOOLEAN);
                app(IfirmaFormOrderKsefBackgroundService::class)->queueAfterInvoice(
                    $zamowienie,
                    $sendEmail,
                    $request->user()?->id
                );
                $zamowienie->refresh();

                return response()->json(array_merge([
                    'success' => true,
                    'phase' => 'create',
                    'step' => 'invoice_created',
                    'ksef_queued' => true,
                    'message' => 'Faktura wystawiona w iFirma. Numer zapisany w zamówieniu. KSeF idzie w tle.',
                    'invoice_id' => $invoiceId,
                    'invoice_number' => $resolvedInvoiceNumber,
                    'invoice_created' => true,
                    'ksef_status' => $zamowienie->ksef_status,
                    'ksef_number' => $zamowienie->ksef_number,
                    'ksef_email_pending' => (bool) $zamowienie->ksef_email_pending,
                    'ifirma_response' => $result['data'] ?? null,
                ], $this->invoiceDocumentDatesJsonPayload($zamowienie)));
            }

            return app(IfirmaFormOrderKsefSubmissionService::class)->submit(
                $zamowienie,
                $ifirmaService,
                $invoiceId,
                $resolvedInvoiceNumber,
                $request
            );

        } catch (Exception $e) {
            Log::error('Exception podczas wystawiania faktury z KSeF', [
                'order_id' => $id,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas przetwarzania: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Usuwa zamówienie (soft delete)
     */
    public function destroy(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::findOrFail($id);

            // Soft delete (przeniesienie do kosza)
            $zamowienie->delete();

            // Parametry przekierowania
            $redirectParams = [];
            if ($request->has('per_page')) {
                $redirectParams['per_page'] = $request->input('per_page');
            }
            if ($request->has('search')) {
                $redirectParams['search'] = $request->input('search');
            }
            if ($request->filled('quick')) {
                $redirectParams['quick'] = $request->input('quick');
            }
            if ($request->has('filter')) {
                $redirectParams['filter'] = $request->input('filter');
            }
            if ($request->filled('archival')) {
                $redirectParams['archival'] = 1;
            }
            if ($request->has('page')) {
                $redirectParams['page'] = $request->input('page');
            }
            if ($request->filled('order_id')) {
                $redirectParams['order_id'] = $request->input('order_id');
            }
            if ($request->filled('course_id')) {
                $redirectParams['course_id'] = $request->input('course_id');
            }

            return redirect()->route('form-orders.index', $redirectParams)
                ->with('success', 'Zamówienie zostało usunięte i przeniesione do kosza.');
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Wystąpił błąd podczas usuwania zamówienia: '.$e->getMessage());
        }
    }

    /**
     * Wyświetla listę duplikatów zamówień
     */
    public function duplicates(Request $request)
    {
        // Liczba rekordów na stronę
        $perPage = $request->get('per_page', 25);

        // Pobierz grupy duplikatów
        $duplicateGroups = FormOrder::duplicates()->get();

        // Przygotuj dane do wyświetlenia
        $duplicates = collect();
        foreach ($duplicateGroups as $group) {
            $orderIds = explode(',', $group->order_ids);
            $orders = FormOrder::whereIn('id', $orderIds)
                ->with(['marketingCampaign.sourceType', 'primaryParticipant', 'onlinePaymentOrders', 'coursePriceVariant'])
                ->get()
                ->sortByDesc('priority'); // Sortuj według priorytetu (najważniejsze pierwsze)

            $extensionService = app(FormOrderAccessExtensionService::class);
            $orders->each(function (FormOrder $order) use ($extensionService): void {
                $order->access_extension_preview = $extensionService->preview($order);
            });

            $duplicates->push([
                'email' => $group->participant_email,
                'product_id' => $group->duplicate_course_key,
                'count' => $group->duplicate_count,
                'orders' => $orders,
                'recommended_order' => $orders->first(), // Najwyższy priorytet
                'oldest_order' => $orders->sortBy('id')->first(),
                'newest_order' => $orders->sortBy('id')->last(),
            ]);
        }

        // Paginacja dla grup duplikatów
        $currentPage = $request->get('page', 1);
        $perPage = min($perPage, 50); // Maksymalnie 50 grup na stronę
        $offset = ($currentPage - 1) * $perPage;
        $paginatedDuplicates = $duplicates->slice($offset, $perPage);

        // Tworzenie obiektu paginacji
        $duplicatesPaginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedDuplicates,
            $duplicates->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );

        // Statystyki
        $totalDuplicates = $duplicates->sum('count');
        $totalGroups = $duplicates->count();
        $totalOrders = $duplicates->sum(function ($group) {
            return $group['count'];
        });
        $urgentDuplicatesTotal = $this->countUrgentDuplicateGroups($duplicateGroups);

        return view('form-orders.duplicates', compact(
            'duplicatesPaginated',
            'perPage',
            'totalDuplicates',
            'totalGroups',
            'totalOrders',
            'urgentDuplicatesTotal'
        ));
    }

    /**
     * Usuwa duplikat (soft delete)
     */
    public function destroyDuplicate(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::with('primaryParticipant')->findOrFail($id);

            // Sprawdź czy to rzeczywiście duplikat
            $duplicates = FormOrder::findDuplicatesFor($id)->get();
            if ($duplicates->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'error' => 'To zamówienie nie ma duplikatów.',
                ], 400);
            }

            // Soft delete
            $zamowienie->delete();

            return response()->json([
                'success' => true,
                'message' => 'Duplikat został usunięty.',
                'remaining_duplicates' => $duplicates->count(),
                'email' => $zamowienie->display_participant_email,
                'product_id' => $zamowienie->resolveDuplicateGroupingCourseKey(),
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas usuwania duplikatu: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Usuwa wszystkie duplikaty dla konkretnej grupy (oprócz najstarszego)
     */
    public function destroyAllDuplicatesForGroup(Request $request, $email, $productId)
    {
        try {
            $courseKey = $this->resolveDuplicateGroupCourseKeyForUrlParameter($productId);

            // Znajdź wszystkie zamówienia w grupie duplikatów (e-mail + ten sam klucz szkolenia co na /duplicates)
            $orders = FormOrder::whereDuplicateGroupingCourseKey($courseKey)
                ->wherePrimaryParticipantEmailMatches($email)
                ->orderBy('id')
                ->get();

            if ($orders->count() < 2) {
                return response()->json([
                    'success' => false,
                    'error' => 'Nie znaleziono duplikatów dla tej grupy.',
                ], 400);
            }

            // Zostaw najstarsze zamówienie, usuń resztę
            $oldestOrder = $orders->first();
            $duplicatesToDelete = $orders->skip(1);

            $deletedCount = 0;
            foreach ($duplicatesToDelete as $duplicate) {
                $duplicate->delete();
                $deletedCount++;
            }

            return response()->json([
                'success' => true,
                'message' => "Usunięto {$deletedCount} duplikatów. Zachowano najstarsze zamówienie #{$oldestOrder->id}.",
                'kept_order_id' => $oldestOrder->id,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas usuwania duplikatów: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Usuwa wszystkie duplikaty oprócz wybranego zamówienia
     */
    public function destroyDuplicatesKeepSelected(Request $request, $email, $productId, $keepOrderId)
    {
        try {
            $courseKey = $this->resolveDuplicateGroupCourseKeyForUrlParameter($productId);

            // Znajdź wszystkie zamówienia w grupie duplikatów (e-mail + ten sam klucz szkolenia co na /duplicates)
            $orders = FormOrder::whereDuplicateGroupingCourseKey($courseKey)
                ->wherePrimaryParticipantEmailMatches($email)
                ->get();

            if ($orders->count() < 2) {
                return response()->json([
                    'success' => false,
                    'error' => 'Nie znaleziono duplikatów dla tej grupy.',
                ], 400);
            }

            // Znajdź zamówienie do zachowania
            $keepOrder = $orders->where('id', $keepOrderId)->first();
            if (! $keepOrder) {
                return response()->json([
                    'success' => false,
                    'error' => 'Nie znaleziono zamówienia do zachowania.',
                ], 400);
            }

            // Usuń wszystkie oprócz wybranego
            $duplicatesToDelete = $orders->where('id', '!=', $keepOrderId);

            $deletedCount = 0;
            foreach ($duplicatesToDelete as $duplicate) {
                $duplicate->delete();
                $deletedCount++;
            }

            return response()->json([
                'success' => true,
                'message' => "Usunięto {$deletedCount} duplikatów. Zachowano zamówienie #{$keepOrder->id}.",
                'kept_order_id' => $keepOrder->id,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas usuwania duplikatów: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Oznacz duplikat jako zakończony
     */
    public function markAsCompleted(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::findOrFail($id);

            // Sprawdź czy to rzeczywiście duplikat
            $duplicates = FormOrder::findDuplicatesFor($id)->get();
            if ($duplicates->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'error' => 'To zamówienie nie ma duplikatów.',
                ], 400);
            }

            // Oznacz jako zakończone (duplikat) — jednocześnie anulowanie operacyjne
            $zamowienie->status_completed = 1;
            $zamowienie->cancelled_at = now();
            $zamowienie->cancelled_reason = 'duplicate';
            $zamowienie->cancelled_by = auth()->id();

            // Dodaj notatkę jeśli podana
            $notes = $request->input('notes');
            if ($notes) {
                $zamowienie->notes = $notes;
            }

            $zamowienie->save();

            return response()->json([
                'success' => true,
                'message' => "Zamówienie #{$id} zostało oznaczone jako zakończone (duplikat) i nie będzie już wykrywane jako duplikat.",
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas oznaczania jako zakończone: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Aktualizuj notatkę zamówienia
     */
    public function updateNotes(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::findOrFail($id);

            $notes = $request->input('notes');
            $zamowienie->notes = $notes;
            $zamowienie->save();

            return response()->json([
                'success' => true,
                'message' => "Notatka dla zamówienia #{$id} została zaktualizowana.",
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Wystąpił błąd podczas zapisywania notatki: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Zapis metadanych KSeF Podmiot3 z widoku szczegółów (AJAX, bez przeładowania).
     */
    public function updateKsefSettings(Request $request, $id)
    {
        try {
            $zamowienie = FormOrder::findOrFail($id);

            $validated = $request->validate($this->ksefSettingsValidationRules());

            $zamowienie->fill([
                'ksef_entity_source' => $validated['ksef_entity_source'],
                'ksef_additional_entity_role' => ($validated['ksef_additional_entity_role'] ?? null) ?: null,
                'ksef_additional_entity_id_type' => ($validated['ksef_additional_entity_id_type'] ?? null) ?: null,
                'ksef_additional_entity_identifier' => ($validated['ksef_additional_entity_identifier'] ?? null) ?: null,
                'ksef_admin_note' => ($validated['ksef_admin_note'] ?? null) ?: null,
            ]);
            $zamowienie->updated_manually_at = now();
            $zamowienie->save();
            $zamowienie->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Ustawienia KSeF zostały zapisane.',
                'summary_html' => View::make('form-orders.partials.ksef-additional-entity-show', [
                    'zamowienie' => $zamowienie,
                ])->render(),
                'is_active' => $zamowienie->isKsefAdditionalEntityEnabled(),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Nieprawidłowe ustawienia KSeF.',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Wystąpił błąd podczas zapisywania ustawień KSeF: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dobierz aktywny wariant cenowy nowego szkolenia (po nazwie ze starego, inaczej najniższe ID).
     */
    private function matchPriceVariantForCourse(\App\Models\Course $course, ?string $preferredName = null): ?\App\Models\CoursePriceVariant
    {
        $courseEnded = $course->hasEnded();
        $variants = $course->priceVariants
            ->filter(fn (\App\Models\CoursePriceVariant $v) => (bool) $v->is_active)
            ->filter(fn (\App\Models\CoursePriceVariant $v) => $v->isAvailableForCourseEndState($courseEnded))
            ->sortBy(fn (\App\Models\CoursePriceVariant $v) => (int) $v->id)
            ->values();

        if ($variants->isEmpty()) {
            return null;
        }

        if (filled($preferredName)) {
            $needle = mb_strtolower(trim($preferredName));
            $byName = $variants->first(
                fn (\App\Models\CoursePriceVariant $v) => mb_strtolower(trim((string) $v->name)) === $needle
            );
            if ($byName) {
                return $byName;
            }
        }

        return $variants->first();
    }

    /**
     * Przepina pozycję katalogową zamówienia produktowego (form_orders.product_id zostaje null).
     */
    private function syncCatalogProductOnOrder(
        FormOrder $order,
        int $catalogProductId,
        int $participantCount,
        ?int $productPriceId = null
    ): ?float {
        $item = $order->orderItems()->first();
        if (
            $item
            && (int) $item->product_id === $catalogProductId
            && ($productPriceId === null || (int) $item->product_price_id === $productPriceId)
        ) {
            return null;
        }

        $product = \App\Models\Product::query()
            ->with(['defaultOffer.activePrices', 'offers.activePrices'])
            ->find($catalogProductId);

        if (! $product || $product->type !== \App\Models\Product::TYPE_ONLINE_COURSE) {
            throw ValidationException::withMessages([
                'catalog_product_id' => 'Wybrany kurs online nie istnieje w katalogu.',
            ]);
        }

        $price = $this->resolveCatalogProductPrice($product, $productPriceId);
        // Przy zmianie kursu stary product_price_id może należeć do poprzedniego produktu —
        // wtedy bierzemy domyślny aktywny wariant nowego kursu.
        if ($price === null && $productPriceId) {
            $price = $this->resolveCatalogProductPrice($product, null);
        }
        if ($price === null) {
            throw ValidationException::withMessages([
                'catalog_product_id' => 'Wybrany kurs online nie ma aktywnej ceny. Uzupełnij ofertę w katalogu albo wybierz inny kurs.',
            ]);
        }

        $price->loadMissing('offer');
        $quantity = max(1, $participantCount);
        $unitPrice = (float) $price->currentPrice();
        $lineTotal = round($unitPrice * $quantity, 2);
        $onlineCourse = $product->resource_id
            ? \App\Models\OnlineCourse::query()->find((int) $product->resource_id)
            : null;

        $order->order_kind = 'product';
        $order->product_id = null;
        $order->product_name = (string) $product->name;
        $order->product_description = $onlineCourse?->description;
        $order->product_price = $lineTotal;
        $order->publigo_product_id = null;
        $order->publigo_price_id = null;
        $order->course_price_variant_id = null;
        $order->flat_order_price = false;

        $snapshot = [
            'product_id' => (int) $product->id,
            'product_offer_id' => (int) $price->product_offer_id,
            'product_price_id' => (int) $price->id,
            'product_type' => $product->type,
            'product_name' => (string) $product->name,
            'product_sku' => $product->sku,
            'fulfillment_type' => $product->fulfillment_type,
            'requires_shipping' => (bool) $product->requires_shipping,
            'unit_price' => $price->currentPrice(),
            'quantity' => $quantity,
            'line_total' => number_format($lineTotal, 2, '.', ''),
            'currency' => $price->currency,
            'tax_treatment' => $price->tax_treatment,
            'tax_rate' => $price->tax_rate,
            'tax_exemption_basis' => $price->tax_exemption_basis,
            'access_policy' => $price->access_policy,
            'access_starts_at' => $price->access_starts_at,
            'access_note' => $price->access_note,
            'satisfaction_guarantee_days' => $price->offer?->satisfactionGuaranteeDays() ?: null,
            'access_duration_value' => $price->access_duration_value,
            'access_duration_unit' => $price->access_duration_unit,
            'access_expires_at' => $price->access_expires_at,
            'metadata' => array_merge($item?->metadata ?? [], [
                'online_course_id' => $product->resource_id,
                'offer_code' => $price->offer?->code,
                'price_name' => $price->name,
            ]),
        ];

        if ($item) {
            $item->update($snapshot);
        } else {
            $order->orderItems()->create($snapshot);
        }

        return $lineTotal;
    }

    /**
     * Usuwa pozycje katalogowe przy zamianie zamówienia produktowego na szkolenie (courses).
     */
    private function clearProductCatalogFromOrder(FormOrder $order): void
    {
        $order->load(['orderItems.recipients.fulfillments']);
        $revoke = app(\App\Services\ProductOrderAccessRevokeService::class);

        foreach ($order->orderItems as $item) {
            foreach ($item->recipients as $recipient) {
                $wasFulfilled = $recipient->fulfillments->contains(
                    fn ($fulfillment) => $fulfillment->status === \App\Models\OrderFulfillment::STATUS_SUCCEEDED
                );
                if ($wasFulfilled) {
                    $revoke->revokeRecipient($recipient);
                }
                $recipient->delete();
            }
            $item->delete();
        }

        $order->unsetRelation('orderItems');
        $revoke->syncProvisionedAt($order->fresh(['orderItems.recipients.fulfillments']) ?? $order);
    }

    /**
     * @return list<array{id:int,name:string,amount:string,label:string}>
     */
    private function catalogProductPriceOptions(\App\Models\Product $product): array
    {
        $offer = $product->defaultOffer ?? $product->offers->first();
        if (! $offer) {
            return [];
        }

        return $offer->activePrices
            ->reject(fn (\App\Models\ProductPrice $variant) => $variant->isComplimentary())
            ->sortBy(fn (\App\Models\ProductPrice $variant) => [(int) $variant->sort_order, (int) $variant->id])
            ->values()
            ->map(function (\App\Models\ProductPrice $variant) {
                $amount = number_format((float) $variant->currentPrice(), 2, '.', '');

                return [
                    'id' => (int) $variant->id,
                    'name' => (string) $variant->name,
                    'amount' => $amount,
                    'label' => trim($variant->name.' — '.$amount.' PLN'),
                ];
            })
            ->all();
    }

    private function resolveCatalogProductPrice(
        \App\Models\Product $product,
        ?int $productPriceId = null
    ): ?\App\Models\ProductPrice {
        if ($productPriceId) {
            $price = \App\Models\ProductPrice::query()
                ->with('offer')
                ->whereKey($productPriceId)
                ->where('is_active', true)
                ->whereHas('offer', function ($query) use ($product) {
                    $query->where('product_id', $product->id);
                })
                ->first();

            if (! $price || $price->isComplimentary()) {
                return null;
            }

            return $price;
        }

        $offer = $product->defaultOffer ?? $product->offers->first();
        if (! $offer) {
            return null;
        }

        return $offer->activePrices
            ->reject(fn (\App\Models\ProductPrice $variant) => $variant->isComplimentary())
            ->sortBy(fn (\App\Models\ProductPrice $variant) => (int) $variant->id)
            ->first();
    }

    /**
     * @return array<string, string>
     */
    private function ksefSettingsValidationRules(): array
    {
        return [
            'ksef_entity_source' => 'required|string|in:'.implode(',', FormOrder::KSEF_ENTITY_SOURCES),
            'ksef_additional_entity_role' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ADDITIONAL_ENTITY_ROLES),
            'ksef_additional_entity_id_type' => 'nullable|string|in:'.implode(',', FormOrder::KSEF_ADDITIONAL_ENTITY_ID_TYPES),
            'ksef_additional_entity_identifier' => 'nullable|string|max:50',
            'ksef_admin_note' => 'nullable|string',
        ];
    }

    /**
     * Grupy „pilne” — jak filtr „Wymaga oznaczenia duplikatów” / „za dużo faktur” na stronie duplikatów.
     *
     * @param  Collection<int, object>  $duplicateGroups
     */
    private function countUrgentDuplicateGroups(Collection $duplicateGroups): int
    {
        $urgent = 0;
        foreach ($duplicateGroups as $duplicate) {
            $orderIds = array_map('trim', explode(',', $duplicate->order_ids));
            $orders = FormOrder::whereIn('id', $orderIds)->get();

            $activeCount = 0;
            $mainCount = 0;

            foreach ($orders as $order) {
                if ($order->has_invoice) {
                    $mainCount++;
                } elseif (! $order->is_completed) {
                    $activeCount++;
                }
            }

            $needsAction = ($activeCount > 1) || ($mainCount > 0 && $activeCount > 0);
            $hasMultipleInvoices = ($mainCount > 1);

            if ($needsAction || $hasMultipleInvoices) {
                $urgent++;
            }
        }

        return $urgent;
    }

    /**
     * Parametr {productId} z URL akcji na duplikatach: zwykle courses.id z widoku /duplicates;
     * obsługa starych odwołań po samym id_old Publigo (np. 84075 zamiast 476).
     */
    private function resolveDuplicateGroupCourseKeyForUrlParameter(string|int $productId): int
    {
        $asInt = (int) $productId;
        if ($asInt < 0) {
            return 0;
        }
        if ($asInt > 0 && Course::query()->whereKey($asInt)->exists()) {
            return $asInt;
        }
        $byOld = Course::query()
            ->where('id_old', $productId)
            ->value('id');

        return $byOld !== null ? (int) $byOld : $asInt;
    }

    /**
     * Buduje Kontrahent (nabywca) oraz tablicę PodmiotyDodatkowe dla faktury krajowej iFirma.
     *
     * @return array{0: array<string,mixed>, 1: list<array<string,mixed>>}
     *
     * @throws \InvalidArgumentException
     * @throws \App\Services\IfirmaKontrahentException
     * @throws \RuntimeException
     */
    private function buildIfirmaKontrahentAndPodmiotyDodatkowe(FormOrder $zamowienie, string $podmiot3Mode): array
    {
        $builder = new \App\Services\IfirmaKontrahentBuilder;

        return [
            $builder->buildForInvoice($zamowienie),
            $builder->buildPodmiotyDodatkowe($zamowienie, ['podmiot3_mode' => $podmiot3Mode]),
        ];
    }

    /**
     * @param  list<array<string,mixed>>  $podmiotyDodatkowe
     * @param  array<string,mixed>  $invoiceData
     */
    private function attachIfirmaPodmiotyDodatkoweToInvoiceData(array &$invoiceData, array $podmiotyDodatkowe): void
    {
        if ($podmiotyDodatkowe !== []) {
            $invoiceData['PodmiotyDodatkowe'] = $podmiotyDodatkowe;
        }
    }

    /**
     * Kwota brutto dokumentu (LiczOd=BRT, ilość 1) – zgodna z CenaJednostkowa i product_price.
     */
    private function ifirmaBruttoTotalForOrder(FormOrder $zamowienie): float
    {
        return round((float) $zamowienie->product_price, 2);
    }

    /**
     * Zapisuje na zamówieniu daty FV.
     * Preferuje pola z GET faktury iFirma (jak sync KSeF); fallback: payload wysłany przy wystawieniu.
     *
     * @param  array<string, mixed>  $outboundInvoiceData
     * @param  array<string, mixed>|null  $fetchedInvoiceData  surowa odpowiedź getInvoice / data
     */
    private function applyInvoiceDocumentDatesFromPayload(
        FormOrder $zamowienie,
        array $outboundInvoiceData,
        ?array $fetchedInvoiceData = null
    ): void {
        $fetched = [];
        if ($fetchedInvoiceData !== null && $fetchedInvoiceData !== []) {
            $fetched = app(\App\Services\IfirmaApiService::class)->unwrapInvoicePayload($fetchedInvoiceData);
        }

        $issue = $fetched['DataWystawienia']
            ?? $fetched['DataWystawieniaFaktury']
            ?? $outboundInvoiceData['DataWystawienia']
            ?? null;
        $due = $fetched['TerminPlatnosci']
            ?? $outboundInvoiceData['TerminPlatnosci']
            ?? null;

        $zamowienie->applyInvoiceDocumentDates(
            $issue !== null && $issue !== '' ? (string) $issue : null,
            $due !== null && $due !== '' ? (string) $due : null
        );
    }

    /**
     * @return array{invoice_issue_date: ?string, invoice_due_date: ?string}
     */
    private function invoiceDocumentDatesJsonPayload(FormOrder $zamowienie): array
    {
        return [
            'invoice_issue_date' => $zamowienie->invoice_issue_date?->toDateString(),
            'invoice_due_date' => $zamowienie->invoice_due_date?->toDateString(),
        ];
    }

    /**
     * Faktura jako opłacona: płatność online (bramka) + status opłacone.
     */
    private function ifirmaShouldMarkInvoiceAsPaid(FormOrder $zamowienie): bool
    {
        return $zamowienie->payment_mode === FormOrder::PAYMENT_MODE_ONLINE_GATEWAY
            && $zamowienie->payment_status === FormOrder::PAYMENT_STATUS_PAID;
    }

    /**
     * Ustawia Zaplacono, ZaplaconoNaDokumencie, TerminPlatnosci wg trybu rozliczenia (faktura krajowa / fakturakraj.json).
     *
     * @param  array<string, mixed>  $invoiceData
     */
    private function applyIfirmaPaymentSettlementToInvoiceData(array &$invoiceData, FormOrder $zamowienie): void
    {
        $brutto = $this->ifirmaBruttoTotalForOrder($zamowienie);

        if ($this->ifirmaShouldMarkInvoiceAsPaid($zamowienie)) {
            $invoiceData['Zaplacono'] = $brutto;
            $invoiceData['ZaplaconoNaDokumencie'] = $brutto;
            $invoiceData['TerminPlatnosci'] = now()->format('Y-m-d');

            return;
        }

        $invoiceData['Zaplacono'] = 0.0;
        $invoiceData['ZaplaconoNaDokumencie'] = 0.0;

        $paymentDelay = ! empty($zamowienie->invoice_payment_delay) ? (int) $zamowienie->invoice_payment_delay : 14;
        $invoiceData['TerminPlatnosci'] = now()->addDays($paymentDelay)->format('Y-m-d');
    }

    /**
     * Termin płatności pro forma (endpoint pro formy – bez pól Zaplacono jak przy fakturze VAT).
     *
     * @param  array<string, mixed>  $invoiceData
     */
    private function applyIfirmaProFormaPaymentTerms(array &$invoiceData, FormOrder $zamowienie): void
    {
        if ($this->ifirmaShouldMarkInvoiceAsPaid($zamowienie)) {
            $invoiceData['TerminPlatnosci'] = now()->format('Y-m-d');

            return;
        }

        $paymentDelay = ! empty($zamowienie->invoice_payment_delay) ? (int) $zamowienie->invoice_payment_delay : 14;
        $invoiceData['TerminPlatnosci'] = now()->addDays($paymentDelay)->format('Y-m-d');
    }

    /**
     * Przed wystawieniem dokumentu w iFirma ustawia miesiąc księgowy zgodny z datą wystawienia (dziś).
     * Wymaga klucza API abonent (IFIRMA_KEY_ABONENT).
     */
    private function syncIfirmaAccountingMonthBeforeIssue(): ?\Illuminate\Http\JsonResponse
    {
        $result = app(IfirmaAccountingMonthSyncService::class)->ensureMatchesDate(now());
        if (($result['status'] ?? '') === 'success') {
            return null;
        }

        return response()->json([
            'success' => false,
            'error' => $result['message'] ?? 'Nie udało się zsynchronizować miesiąca księgowego iFirma.',
            'step' => 'accounting_month_sync',
            'details' => $result,
        ], 422);
    }

    /**
     * Nazwa pozycji (NazwaPelna) na fakturze iFirma — opcjonalny prefiks z UI
     * (SZKOLENIE / KURS / E-BOOK).
     */
    private function ifirmaNazwaPelnaFromRequest(Request $request, FormOrder $zamowienie): string
    {
        $productName = FormOrder::plainProductName((string) $zamowienie->product_name, '');

        if (! $request->boolean('prefix_szkolenie_in_product_name')) {
            return $productName;
        }

        return $zamowienie->withIfirmaInvoiceNamePrefix($productName);
    }

    /**
     * Buduje pole „Uwagi” iFirma na podstawie edytowalnej textarei z UI, dokleja
     * na końcu identyfikator zamówienia (`pnedu.pl #ID`). Używane przez ścieżki
     * „Wystaw Fakturę iFirma z Odbiorcą” i „… z Odbiorcą i prześlij do KSeF”,
     * gdzie wcześniej uwagi były na sztywno (frontend wysyłał `custom_remarks`,
     * a backend ignorował). Patrz issue: faktura bez „UCZESTNIK: …”.
     *
     * Gdy request nie zawiera `custom_remarks` (np. wywołanie API bez UI),
     * zachowujemy dotychczasowe minimalne zachowanie — same `pnedu.pl #ID`.
     */
    private function ifirmaCustomRemarksFromRequest(Request $request, FormOrder $zamowienie): string
    {
        $uwagi = $request->has('custom_remarks')
            ? trim((string) $request->input('custom_remarks', ''))
            : '';

        if ($uwagi !== '') {
            return $uwagi."\npnedu.pl #{$zamowienie->id}";
        }

        return "pnedu.pl #{$zamowienie->id}";
    }
}
