# Przegląd Architektury Systemu

Data utworzenia/aktualizacji: 2026-09-29
Status: wersja robocza, do potwierdzenia przez właściciela

## Cel Dokumentu

Dokument opisuje aktualną architekturę dwóch aplikacji Laravel: `pnedu.pl` i `adm.pnedu.pl`. Jest punktem odniesienia dla planowanej analityki eventowej w `pne_analytics`.

## Ogólny Układ Systemu

```text
użytkownik / klient
    ↓
pnedu.pl
    ├─ oferta szkoleń
    ├─ katalog nagranych kursów
    ├─ oferty szkoleń bez terminu
    ├─ opis szkolenia
    ├─ formularz zamówienia
    ├─ płatności online
    └─ panel uczestnika

adm.pnedu.pl
    ├─ szkolenia
    ├─ szkolenia ClickMeeting (lista API → prefill courses)
    ├─ panel live szkolenia (`/courses/{id}/live`)
    ├─ oferty szkoleń
    ├─ zamówienia
    ├─ kampanie
    ├─ uczestnicy
    ├─ certyfikaty
    ├─ faktury / iFirma / KSeF
    ├─ księgowość / windykacja
    └─ raporty

bazy danych
    ├─ pnedu
    ├─ pneadm
    ├─ certgen
    └─ pne_analytics (planowana)
```

## Aplikacje

### `pnedu.pl`

Publiczny portal i panel uczestnika.

Kluczowe obszary:

- strona główna,
- listy szkoleń,
- katalog i oferty nagranych kursów `/kursy`,
- katalog ofert szkoleń bez terminu,
- szczegóły szkolenia,
- formularz zamówienia,
- płatności PayU/Paynow,
- panel użytkownika,
- dostęp do nagrań i materiałów,
- certyfikaty,
- bramka ankiet `/ankieta/{token}` (native form + opcjonalna `/rekomendacja`, albo redirect external),
- newsletter,
- SEO.
- wersjonowane dokumenty prawne i dowody checkoutu.

Najważniejsze miejsca w kodzie:

- `routes/web.php`,
- `app/Http/Controllers/CourseController.php`,
- `app/Http/Controllers/TrainingOfferController.php`,
- `app/Http/Controllers/PaymentController.php`,
- `app/Http/Controllers/OnlineCourseStorefrontController.php`,
- `app/Http/Controllers/ProductCheckoutController.php`,
- `app/Http/Controllers/CertificateController.php`,
- `app/Services/OrderCampaignAttributionService.php` — first-party kod kampanii w bieżącej sesji zamówienia, niezależny od zgody GA,
- `app/Services/MarketingAttributionService.php`,
- `app/Services/MarketingCampaignLinkResolver.php`,
- `app/Services/MarketingCampaignLinkTracker.php`,
- `app/Services/CoursePageViewTracker.php`,
- `app/Services/LegalCheckoutService.php`,
- `app/Services/ProductOrderService.php`,
- `app/Services/ProductOrderFulfillmentService.php`,
- `app/Services/LegalDocumentService.php`,
- `resources/views/courses/show.blade.php`,
- `resources/views/training-offers/pedagogical-councils/`,
- `resources/views/courses/order-form.blade.php`.

### `adm.pnedu.pl`

Panel administracyjny i backoffice.

Kluczowe obszary:

- CRUD szkoleń,
- CRUD ofert szkoleń bez terminu,
- zarządzanie wariantami cen,
- trenerzy,
- uczestnicy,
- zamówienia,
- faktury,
- iFirma,
- KSeF,
- windykacja faktur (`accounting.collections.*`; źródło prawdy płatności odroczonych: iFirma),
- import CSV wyciągu mBank i ręczne dopasowania do spraw (`accounting.bank-imports.*`; lokalnie + opcjonalna rejestracja wpłaty w iFirma przy zgodnej kwocie),
- płatności,
- kampanie marketingowe,
- źródła marketingowe,
- raporty,
- certyfikaty,
- ankiety,
- użytkownicy i role.

Najważniejsze miejsca w kodzie:

- `routes/web.php`,
- `routes/api.php`,
- `app/Http/Controllers/ClickMeetingTrainingController.php`,
- `app/Http/Controllers/CoursesController.php`,
- `app/Http/Controllers/TrainingOfferController.php`,
- `app/Http/Controllers/FormOrdersController.php`,
- `app/Http/Controllers/MarketingCampaignController.php`,
- `app/Http/Controllers/MarketingFunnelController.php`,
- `app/Services/MarketingCampaignUrlBuilder.php`,
- `app/Services/MarketingCampaignStatsService.php`,
- `app/Services/CourseFunnelStatsService.php`,
- `app/Services/FormOrderPneduProvisionService.php`.
- `app/Services/PneduProductOrderFulfillmentService.php`.
- `app/Services/ParticipantLiveAccessService.php`.

Strategia produktowa (uczestnik przez pnedu.pl, CM jako fallback): [strategy/PNEDU_PLATFORM_FIRST.md](../strategy/PNEDU_PLATFORM_FIRST.md).  
Szczegóły tokenów ClickMeeting i provision: `docs/FORM_ORDERS_PNEDU_PROVISION.md`.

### Warstwa PNE Growth OS

PNE Growth OS jest planowany jako wydzielony, addytywny moduł wewnątrz `adm.pnedu.pl`, a nie trzecia aplikacja. Ma obejmować tematy, kampanie strategiczne, ekspertów, bibliotekę treści, approval, AI i integracje wykonawcze.

Stan na 2026-10-03: moduł działa za flagą w `adm.pnedu.pl`. Kampania, prowadzący, kierunek, koncepcja, decyzje, zadania i materiały zapisują się w bazie `pneadm`. Propozycje AI (Asystent planowania, asystent kierunku w projekcie, koncepcja, szkice materiałów) zostają w sesji HTTP. Kanon: [growth-os/CURRENT.md](../growth-os/CURRENT.md).

Granice architektoniczne:

- `pneadm` pozostaje source of truth dla stanu Growth OS,
- `pnedu.pl` nie zależy od włączonego modułu Growth,
- istniejący `MarketingCampaign` pozostaje kampanią atrybucyjną/linkową i nie jest automatycznie kampanią Growth,
- `Instructor` jest kotwicą przyszłego profilu eksperta,
- Growth OS nie wchodzi synchronicznie w zapis zamówień, płatności, faktur, certyfikatów ani provisioningu,
- moduł jest domyślnie wyłączony przez feature flag; w Etapie 0.1 dostęp ma tymczasowo tylko `super_admin`.

Kanon: [pne-growth-os/README.md](../pne-growth-os/README.md).

## Bazy Danych I Relacje

| Baza | Rola | Główne dane |
|---|---|---|
| `pnedu` | portal publiczny | użytkownicy, sesje, dane techniczne portalu |
| `pneadm` | główna baza biznesowa | kursy, zamówienia, uczestnicy, kampanie, certyfikaty, płatności |
| `certgen` | legacy / archiwum | historyczne dane certyfikatów i zamówień |
| `pne_analytics` | planowana analityka | eventy, sesje, agregaty, testy A/B, eksporty AI-safe |

`pnedu.pl` korzysta z własnej bazy `pnedu`, ale modele biznesowe czytają i zapisują dane w `pneadm`.

`adm.pnedu.pl` zarządza `pneadm` i ma połączenie do `pnedu` dla administracji użytkownikami portalu.

### Oferty Szkoleń Bez Terminu

Oferty szkoleń bez ustalonego terminu są przechowywane w tabeli `training_offers` w bazie `pneadm`. Panel `adm.pnedu.pl` zarządza ich treścią, statusem aktywności i publikacją. Portal `pnedu.pl` czyta aktywne i opublikowane oferty z połączenia `pneadm` i prezentuje je w katalogu `Szkolenia -> Szkolenia rad pedagogicznych`.

Z panelu administracyjnego można utworzyć szkolenie terminowe (`courses`) na podstawie oferty: formularz `courses/create` jest prefillowany, a `courses.training_offer_id` zapisuje źródło. Grafika oferty jest kopiowana do katalogu grafik szkolenia dopiero przy zapisie.

Lista `/clickmeeting/trainings` pokazuje zaplanowane wydarzenia z API ClickMeeting i oznacza te, które mają już `course_online_details.clickmeeting_event_id`. Z listy można otworzyć prefill `/courses/create` (bez automatycznego zapisu). Na edycji szkolenia online bez ID jest **Utwórz wydarzenie w ClickMeeting**: pokój z tytułu, terminu i prowadzącego, potem zapis ID i linków. Link do pokoju (`meeting_link`) jest snapshotem `room_url`; obok jest `presenter_meeting_link` (adres prezentera, tylko dla prowadzącego). Przycisk sync na liście i na `/courses/{id}/edit` widać tylko przy rozjeździe `room_url`. Na liście widać start z `courses`, typ dostępu CM oraz ostrzeżenie, gdy szkolenie zamknięte nie ma w CM dostępu „Dla wszystkich”. Snapshot `participant_live_access.access_type` dopasowuje się w tle (lista, edycja, maile, `/transmisja`). Wysyłka maila live też odświeża `room_url`. Kanon: [`CLICKMEETING_TRAININGS.md`](../CLICKMEETING_TRAININGS.md).

Krótka historia wersji obu aplikacji jest w `CHANGELOG.md` (każde repo osobno) i w panelu ADM pod **Konto**, po linii, jako główne pozycje menu (czerwone kółko = nieprzeczytane punkty, stan w koncie operatora). Kanon: [`CHANGELOG_VERSIONING.md`](../CHANGELOG_VERSIONING.md).

To nie są rekordy `courses`. Rekord `courses` nadal oznacza konkretne szkolenie z terminem, uczestnikami, zamówieniami i certyfikatami. Mapowanie przyszłego kopiowania oferty do `courses` opisuje `docs/TRAINING_OFFERS.md`.

Planowany, jeszcze niezaimplementowany system spraw operacyjnych (zapytanie o szkolenie zamknięte ≠ `courses`) opisuje [operations-os/CURRENT.md](../operations-os/CURRENT.md). To nie jest moduł w kodzie.

## Moduły Biznesowe

| Moduł | Główne tabele | Główna aplikacja |
|---|---|---|
| szkolenia | `courses`, `course_price_variants` (w tym stała cena zamówienia `flat_order_price`), `course_online_details`, `course_instructor_notes` (jedna notatka o prowadzącym na szkolenie, tylko Super Administrator, osobno od `courses.notatki`), `course_recording_share_links` (link szkoły do nagrania bez konta: [RECORDING_SHARE_LINKS.md](../RECORDING_SHARE_LINKS.md)) | `adm.pnedu.pl`, widoczne w `pnedu.pl` |
| trenerzy | `instructors` | `adm.pnedu.pl` |
| zamówienia | `form_orders`, `form_order_participants` | oba |
| płatności | `online_payment_orders`, `payment_webhook_logs` | oba |
| kampanie | `marketing_campaigns`, `marketing_source_types` | `adm.pnedu.pl`, wejścia w `pnedu.pl` |
| statystyki obecne | `marketing_campaign_stats_daily`, `course_page_stats_daily` | oba |
| uczestnicy | `participants`, `participant_emails`, `participant_live_access` | `adm.pnedu.pl`, panel w `pnedu.pl`; dopisanie do nagrania (formularz z hasłem, konto pnedu od razu): [RECORDING_ENROLLMENT.md](../RECORDING_ENROLLMENT.md) |
| certyfikaty | `certificates`, `certificate_templates`, `certificate_email_logs` | oba |
| ankiety | `surveys`, `survey_questions`, `survey_responses`, `course_survey_links`, `survey_templates`, `survey_template_questions`, `survey_settings`, `survey_testimonials` | wyniki/import/szablony/moderacja: `adm.pnedu.pl`; wypełnianie native + bramka: `pnedu.pl` (`/ankieta/{token}`); szczegóły: `docs/SURVEYS.md` |
| LMS | `online_courses`, `online_course_modules`, `online_course_lessons` | oba |
| katalog i sprzedaż produktów | `products`, `product_offers`, `product_prices`, `order_items`, `order_item_recipients`, `order_fulfillments` | konfiguracja/obsługa: `adm.pnedu.pl`; oferta, checkout i fulfillment: `pnedu.pl` |
| historia cen (Omnibus) | `price_offer_histories` | zapis i korekta: `adm.pnedu.pl`; odczyt na `pnedu.pl` |

### Ewolucja sprzedaży produktów

Od 2026-09-11 nowy katalog produktowy jest rozwijany addytywnie obok stabilnej sprzedaży szkoleń. `form_orders.product_id` nadal oznacza `courses.id`; tej semantyki nie wolno rozszerzać o `online_courses.id`. Zamówienie katalogowe ma `form_orders.order_kind = product`, puste `product_id` i relację do `order_items`. Edycja w ADM rozdziela pola: szkolenie live → `course_id` / `courses`; kurs online → `catalog_product_id` / `products`.

Kurs nagrany jest mapowany jako `products.type = online_course` i `products.resource_id = online_courses.id`. `order_items` przechowuje niezmienny snapshot sprzedaży, `order_item_recipients` osoby otrzymujące produkt, a `order_fulfillments` idempotencję i wynik dostawy. Płatność online uruchamia fulfillment w pnedu; ręczna akcja z adm nadaje albo wycofuje dostęp per osoba albo wszystkim (bez ClickMeeting). `FormOrderOperationalStatusService` dla `order_kind = product` liczy dostęp po fulfillmentach i synchronizuje `pnedu_provisioned_at`; szkolenia live zostają na `participants`. Pozwala to później obsłużyć ebooki, usługi i produkty fizyczne bez kopiowania checkoutu i płatności. Kanon: [`PRODUCT_COMMERCE.md`](../PRODUCT_COMMERCE.md).

## Obecne Integracje

- PayU,
- Paynow,
- Publigo,
- iFirma,
- KSeF,
- Sendy,
- ClickMeeting,
- Google Calendar,
- Formularze Google (obecnie: wypełnianie ankiet + ręczny import CSV do adm; docelowo do wycofania — zob. `docs/SURVEYS.md`),
- AWS SES,
- legacy `certgen`.

## Miejsca Krytyczne

### Zamówienia

Najważniejsze ryzyko: analityka nie może wpływać na formularz zamówienia, zapis `FormOrder`, płatność online ani fakturę.

Miejsca przyszłego backend trackingu:

- `CourseController@orderForm`,
- `CourseController@storeOrderForm`,
- tworzenie `FormOrder`,
- tworzenie `OnlinePaymentOrder`,
- webhooki PayU/Paynow,
- akcje fakturowe w `FormOrdersController`.

### Płatności

Tracking płatności powinien zapisywać wyłącznie identyfikatory i statusy:

- `payment_order_id`,
- `form_order_id`,
- `payment_gateway`,
- `payment_status`,
- `amount_snapshot`.

Nie zapisywać danych karty, danych płatnika ani szczegółów bramki zawierających dane osobowe.

Status płatności zamówienia formularza (`form_orders.payment_status`) jest synchronizowany z próbami bramkowymi w `online_payment_orders`.
Dla zamówień `payment_mode = online_gateway` obowiązuje reguła: jeśli dowolna powiązana próba ma `online_payment_orders.status = paid`, zamówienie formularza pozostaje `paid`.
Spóźnione webhooki `cancelled` / `failed` ze starszych prób nie mogą degradować opłaconego zamówienia, bo faktury, dostęp PNEDU i obsługa operacyjna korzystają z `form_orders.payment_status`.

### Faktury, KSeF I iFirma

Oficjalna dokumentacja API iFirma (kanon w repo): [docs/IFIRMA_API.md](../IFIRMA_API.md) → [https://api.ifirma.pl/](https://api.ifirma.pl/).

Czerwony przycisk w adm wystawia FV synchronicznie, a wysyłkę do KSeF i numer MF dociąga w kolejce. Dziennik: `/ops-reports` ([OPS_REPORTS.md](../OPS_REPORTS.md), [KSEF_FORM_ORDERS.md](../KSEF_FORM_ORDERS.md)).

Tracking powinien zapisywać tylko neutralne metadane:

- `invoice_path_type`,
- `ksef_option_selected`,
- `has_recipient`,
- `buyer_type`,
- `invoice_created`.

Nie zapisywać NIP, adresów, nazw instytucji ani danych fakturowych w `pne_analytics`.

### Kampanie

Obecnie kampanie mają `campaign_code` i `landing_target`. Docelowa analityka ma mierzyć skuteczność ścieżek:

- `course_description`,
- `order_form_direct`.

### Certyfikaty

Certyfikaty są krytyczne operacyjnie, ale nie są pierwszym zakresem MVP analityki eventowej.

## Do Aktualizacji Po Wdrożeniu

- Dopisać finalny connection name dla `pne_analytics`.
- Dopisać linki do migracji analitycznych po ich utworzeniu.
- Dopisać finalne klasy trackingowe i joby.
- Dopisać mapę dashboardów po wdrożeniu etapu 3.
