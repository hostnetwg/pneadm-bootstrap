# Uczestnicy zamówień formularza (`form_orders`)

## Źródło danych

- Imię, nazwisko i e-mail uczestników są w tabeli **`form_order_participants`**.
- Pierwszy wiersz ma **`is_primary = 1`** (główny — używany m.in. przy wznowieniu checkoutu / kompatybilności).
- Kolumn **`participant_name`** i **`participant_email`** w **`form_orders` nie ma**.
- **`form_orders.product_price`** = kwota **całkowita**. Przy zwykłym wariancie jest to cena × liczba uczestników. Gdy wariant ma **stałą cenę** (`course_price_variants.flat_order_price`), suma zostaje ceną wariantu, a `form_orders.flat_order_price` zapamiętuje to na zamówieniu. Faktura ma wtedy jedną sztukę i pełną kwotę. Dopisanie nauczycieli na formularzu obecności nie tworzy nowego zamówienia.

## Publiczny formularz (pnedu)

- Legacy + V2: przycisk **Dodaj kolejnego uczestnika** (tylko szkoła/firma; osoba prywatna = max 1).
- Limit: `config/order_form.php` → `max_participants` (domyślnie **50**, env `ORDER_FORM_MAX_PARTICIPANTS`).
- Unikalność e-maila na szkoleniu i w ramach zamówienia — walidacja + ostrzeżenie live (`GET /courses/{id}/participant-email-availability`).
- Zapis: `OrderFormParticipantService::sync()` → `FormOrderParticipant::syncManyFromFormOrder()`.

### Edycja po złożeniu

| Tryb płatności | Edycja listy / ilości |
|----------------|------------------------|
| **Online (bramka)** | **Zablokowana** od razu po utworzeniu zamówienia (także awaiting / cancelled) |
| **Odroczona FV** | Do wystawienia faktury (`invoice_number`) / `status_completed` |

## Panel ADM — create / edit (`/form-orders/create`, `/form-orders/{id}/edit`)

- Lista kart uczestników z kopiowaniem danych na **podglądzie** zamówienia.
- **Rodzaj zamówienia** na create/klon/edycji: **Szkolenie (courses)** albo **Kurs online nagrany** (`order_kind`). Przy kursie online zapis buduje `order_items` + `order_item_recipients` pod **Nadaj dostęp**.
- **Dodawanie i edycja wielu uczestników** na create/edit — ten sam układ co publiczny formularz (imię, nazwisko, e-mail, „Dodaj kolejnego uczestnika”). Limit: `config/form_orders.php` → `max_participants` (domyślnie 50).
- Cena na create/edit: `product_price` = kwota całkowita. JS mnoży cenę jednostkową × liczbę osób, chyba że zamówienie albo wariant ma stałą cenę — wtedy pole Cena zostaje. Serwer zapisuje listę przez `FormOrderAdminParticipantService` → `FormOrderParticipant::syncManyFromFormOrder()` (dopasowanie po e-mailu zachowuje `participant_id`).
- Duplikat e-maila **w ramach jednego zamówienia** jest blokowany. Panel nie blokuje e-maili już zapisanych na szkoleniu (obsługa ręczna).
- Walidacja e-maila: `email:filter` (wymaga TLD w domenie; odrzuca np. `user@gminakrzeszowice`). Ta sama reguła na create/update ADM oraz na publicznym formularzu pnedu.
- Klonowanie zamówienia (`?clone_from=`) kopiuje **wszystkich** uczestników oraz rodzaj źródła (szkolenie / kurs online), z możliwością zmiany przed zapisem.
- Karta **STATUS ZAMÓWIENIA** (prawa kolumna, nad „Wystaw fakturę iFirma”): checklista uczestników na szkoleniu (PNEDU) i faktury. Gdy brakuje któregoś kroku, a zamówienie **nie** jest anulowane ani zamknięte legacy — wyraźne **Nieprzetworzone**. Anulowane/zamknięte nie dostają tej flagi. Partial AJAX: `GET /form-orders/{id}/operational-status`.
- Sekcja **Formularz zamówienia na PNEDU**: link edycji + **Pobierz PDF zamówienia** (`GET /form-orders/{id}/pdf`) — ten sam PDF co po złożeniu na pnedu.pl.
- **Dodaj uczestnika do PNEDU** przy każdej osobie + **Dodaj wszystkich naraz**.
- **Dodaj wszystkich tylko do listy uczestników szkolenia** (różowy przycisk pod „Dodaj wszystkich naraz”, a gdy tego przycisku nie ma — w jego miejscu). Dopisuje osoby do `participants` z `roster_only = 1`. Nie wysyła e-maila, nie zakłada konta na pnedu.pl, nie ustawia `participant_id` ani `pnedu_provisioned_at`. Karty zamówienia dalej pokazują **Dodaj uczestnika do PNEDU**. Późniejszy zwykły provision wykorzystuje ten wiersz i kasuje `roster_only`.
- Po provisionie / wycofaniu PNEDU: **bez przeładowania strony** — soft-refresh kart uczestników **oraz** panelu STATUS ZAMÓWIENIA (`0/N` → `1/N` … `N/N`, tytuł „Uczestnicy nie dodani / częściowo / dodani”). Status na karcie osoby: **zwijany** (`PNEDU OK · 3/3`). Po pełnym sukcesie ~2 s rozwinięty, potem zwija; przy problemie w kroku (np. CM) **zostaje rozwinięty** (ręczne zwinięcie możliwe). Krok 2 nie-OK także przy braku tokenu / nieudanym zapisie CM.
- Checkbox **Dodaj uczestnika do listy e-mailowej (Sendy)** — **per osoba** (widoczny tylko gdy e-mail ≠ zamawiający); przy „wszystkich naraz” respektowane są zaznaczenia z każdej karty.
- **Prześlij dostęp ponownie** — **per osoba** (na karcie provisionowanego uczestnika); podgląd/wysyłka z `form_order_participant_id`.
- Provision: `FormOrderPneduProvisionService::provision(..., $formOrderParticipantId)` / `provisionAll(..., $addToSendyByFopId)`.
- `pnedu_provisioned_at` ustawiane dopiero gdy **wszyscy** mają dostęp.
- **Wycofaj dostęp PNEDU** — **per osoba** (karta) + **Wycofaj dostęp PNEDU wszystkim** gdy ≥2 provisionowanych.

## Faktura iFirma

- Jedna pozycja: `Ilosc` = liczba uczestników, `CenaJednostkowa` = `invoiceUnitPrice()` (total / N).
- `NazwaPelna`: opcjonalny prefiks z checkboxa na karcie — szkolenie `SZKOLENIE:`, kurs online `KURS:`, e-book `E-BOOK:` (`FormOrder::ifirmaInvoiceNamePrefix()`).
- Uwagi FV: `UCZESTNIK:` / `UCZESTNICY:` z listy.
- Po wystawieniu FV przez API (krajowa / z odbiorcą / z KSeF): **bez przeładowania strony** — `applyIssuedInvoiceUi()` uzupełnia numer FV, ID iFirma, daty, numer KSeF (gdy jest) oraz odświeża panel STATUS ZAMÓWIENIA. Przycisk „Odśwież stronę” usunięty z komunikatu sukcesu.
- Licznik nawigacji (`GET /form-orders/navigation-filter-count`) jest AJAX (`X-Requested-With`) i **nie** może nadpisywać `url()->previous()` — inaczej `back()` (np. ustawienie hasła użytkownika pnedu) ląduje na surowym JSON-ie.

## Kod

| Obszar | Pliki |
|--------|--------|
| pnedu sync / cena | `OrderFormParticipantService`, `FormOrderParticipant`, `CourseController` |
| UI formularza | `order-form-participants*.blade.php`, `order-form.blade.php`, `order-form-v2.blade.php` |
| ADM create/edit | `form-orders/partials/participants-form*.blade.php`, `FormOrderAdminParticipantService` |
| ADM show | `form-orders/partials/participants-cards.blade.php`, `FormOrderPneduProvisionService` |
| Helpers FV | `FormOrder::invoiceLineQuantity()`, `invoiceUnitPrice()`, `ifirmaInvoiceNamePrefix()` |

## Provision PNEDU

Pełny opis: **[FORM_ORDERS_PNEDU_PROVISION.md](./FORM_ORDERS_PNEDU_PROVISION.md)**.
