# Provision PNEDU z zamówienia formularza („Dodaj tylko do PNEDU”)

Data aktualizacji: 2026-09-12 (status operacyjny zamówień produktowych); wcześniej 2026-09-07 (wygląd nieaktywnych wierszy na `/courses`; strategia platform-first)

**Strategia produktowa:** uczestnik ma przechodzić przez **pnedu.pl**, a nie tylko przez ClickMeeting — [strategy/PNEDU_PLATFORM_FIRST.md](./strategy/PNEDU_PLATFORM_FIRST.md).

Runbook deploy: [deploy/2026-07-participant-live-access-and-tests.md](./deploy/2026-07-participant-live-access-and-tests.md)

Panel: `/form-orders/{id}` → przycisk **Dodaj tylko do PNEDU** (lub wariant z Sendy).

Serwis: `App\Services\FormOrderPneduProvisionService`  
Endpoint: `POST /form-orders/{id}/pnedu/provision`

## Kroki procesu (kolejność)

| Krok | Operacja | Uwagi |
|------|----------|--------|
| **1** | Rekord w `participants` + konto w `pnedu.users` (utworzenie lub powiązanie) | W jednej transakcji DB; **bez** wysyłki e-maila. Gdy uczestnik z tym e-mailem **już jest** na szkoleniu (np. po resecie statusu) — **ponowne powiązanie** zamiast błędu. |
| **2** | ClickMeeting (best-effort) | Tylko gdy `course_online_details.platform = clickmeeting` i jest `clickmeeting_event_id` |
| **3** | E-mail do uczestnika | Zawsze próbowany po kroku 2, niezależnie od wyniku ClickMeeting |

Status w panelu: `form_orders.pnedu_provisioned_at`, `pnedu_user_existed_before`, pola `pnedu_clickmeeting_*`.

Dla zamówień katalogowych (`order_kind = product`) to samo pole daty ustawia fulfillment produktu w pnedu. Lista `/form-orders` liczy wtedy dostęp po `order_fulfillments`, a nie po uczestnikach szkolenia live. Badge **U** na `/courses` nadal dotyczy wyłącznie `courses`.

Na karcie produktu operator nadaje i wycofuje dostęp per osoba albo wszystkim (jak przy szkoleniach, bez ClickMeeting). Wycofanie czyści enrollment i `pnedu_provisioned_at`; konto `pnedu.users` zostaje. Edycja e-mailu uczestnika w ADM aktualizuje `order_item_recipients` i — gdy dostęp był nadany — sama go wycofuje, żeby można było nadać go na poprawny adres.

## Tylko lista uczestników (bez PNEDU)

Przycisk **Dodaj wszystkich tylko do listy uczestników szkolenia** (`POST /form-orders/{id}/participants/course-list-only`) tworzy wiersze w `participants` z `roster_only = 1`.

Nie robi kroku 1 w części konta, ani kroków 2–3. Nie łączy `form_order_participants.participant_id` i nie ustawia `pnedu_provisioned_at`.

`isParticipantProvisioned` oraz SQL „czy jest na szkoleniu” pomijają `roster_only = 1`, więc zamówienie zostaje do zwykłego dodania do PNEDU. Zwykły provision, gdy znajdzie taki wiersz, używa go ponownie i ustawia `roster_only = 0`.

Osoba, która **już ma** konto na pnedu.pl, po tym dopisaniu widzi szkolenie tak jak każdy inny wiersz na liście uczestników — nowe konto nie powstaje i e-mail nie wychodzi.

## Liczniki na liście szkoleń

Panel `/courses`, kolumna **U**, pokazuje dwa niezależne liczniki operacyjne dla zamówień FORM danego szkolenia:

| Badge | Znaczenie | Link |
|-------|-----------|------|
| `U` | Ważne zamówienia bez uczestnika na szkoleniu **lub** bez formalnego provision PNEDU (`pnedu_provisioned_at` puste) | `/form-orders/{latestId}?filter_no_participant=1&course_id={courseId}` (najwyższe id z tego zbioru) |
| `FV` | Ważne zamówienia bez klasycznego numeru FV (`invoice_number`) i bez oznaczenia „Bezpłatny dostęp - bez FV” | `/form-orders/{latestId}?filter_no_invoice=1&course_id={courseId}` (najwyższe id z tego zbioru) |

**Wydajność (2026-08):** pierwszy HTML listy zawiera tylko niebieskie/zielone/żółte badge uczestników (`withCount`). Czerwone **U**, żółte **FV**, cała kolumna **Lejek** oraz badge rozliczenia szkoleń zamkniętych ładują się **po** renderze przez `GET /courses/index-stats?ids[]=…` (live, bez cache) — ten sam wzorzec co `/form-orders/index-stats`.

**Nieaktywne szkolenia (2026-09):** wiersz z `is_active = 0` ma klasę `course-row-inactive` — szare tło całego wiersza, lewa krawędź, wyszarzony tekst, grafika w skali szarości. Badge **Nieaktywne** i przyciski akcji zostają w pełnym kolorze. Szkolenia zakończone, ale nadal aktywne, zostają przy dotychczasowym `table-secondary text-muted`. Gdy oba stany się pokrywają, wygrywa styl nieaktywnego.

**Tryb spotkania live (kolumna C, na dole, szkolenia online):** ikona — zielony `bi-broadcast` = bezpośredni ClickMeeting (`clickmeeting_join_enabled`), niebieski `bi-display` = osadzony pokój na pnedu.pl (`embed_on_pnedu`). Tooltip na nagłówku **C** i na ikonie.

Zamówienie może jednocześnie zwiększać oba liczniki, dopóki nie zostanie zamknięty zarówno dostęp uczestnika, jak i rozliczenie. Anulowane zamówienia (`cancelled_at`) oraz zamówienia zamknięte legacy (`legacy_handled_at`) nie są liczone w tych badge. Oznaczenie `invoice_exempt_at` zamyka tylko etap faktury; jeśli uczestnik nie został dodany, zamówienie nadal może widnieć w liczniku `U`. Licznik `FV` i filtr „bez wystawionej faktury” opierają się na `invoice_number` (źródło prawdy); samo `ifirma_invoice_id` bez numeru FV nadal trafia do kolejki (do uzupełnienia przez sync z iFirma).

## ClickMeeting

### Integracja API

- Serwis: `App\Services\ClickMeetingService`
- Konfiguracja: `.env` → `CLICKMEETING_API_TOKEN`, `CLICKMEETING_API_URL` (domyślnie `https://api.clickmeeting.com/v1/`)
- Dodanie uczestnika: `POST .../conferences/{event_id}/invitation/email/pl` (fallback: `POST .../registration`)
- Pobranie tokenu (gdy `access_type = 3`): `POST .../conferences/{event_id}/token` + fallback `GET .../tokens`
- Dane wydarzenia: `GET .../conferences/{event_id}` → `room_url`, `access_type`
- **Strona podziękowania po spotkaniu:** przy zapisie kursu online (platforma ClickMeeting + `clickmeeting_event_id`) adm wywołuje `PUT .../conferences/{event_id}` z `settings.thank_you_page_url` = `{PNEDU_FRONTEND_URL}/po-szkoleniu?course={course_id}`. Błąd API nie blokuje zapisu kursu — ostrzeżenie w flashu. Szczegóły strony na pnedu: `pnedu/docs/DASHBOARD_LIVE_EMBED.md`.

Stałe `access_type` (API ClickMeeting):

| Wartość | Znaczenie |
|---------|-----------|
| `1` | Otwarty dostęp |
| `2` | Hasło |
| `3` | Token (jednorazowy na uczestnika) |

`participant_live_access.access_type` to snapshot. Po zmianie dostępu w ClickMeeting panel dopasowuje go w tle (lista CM, edycja szkolenia, maile live, `/transmisja` na pnedu). Ustawień w CM nie nadpisujemy. Szkolenia zamknięte: w CM ma być `1` (Dla wszystkich). Kanon: [CLICKMEETING_TRAININGS.md](./CLICKMEETING_TRAININGS.md).

### Pola w bazie

**Snapshot na zamówieniu (`form_orders`)** — widoczny w kroku 2 panelu zamówienia:

| Kolumna | Opis |
|---------|------|
| `pnedu_clickmeeting_status` | `success`, `failed`, `token_missing`, `skipped_not_clickmeeting`, `skipped_missing_event_id` |
| `pnedu_clickmeeting_synced_at` | Ostatnia próba integracji |
| `pnedu_clickmeeting_message` | Szczegóły dla panelu |

**Token i link na żywo (`participant_live_access`)** — źródło prawdy per uczestnik:

| Kolumna | Opis |
|---------|------|
| `participant_id` | FK → `participants` (unikalny rekord na uczestnika) |
| `form_order_id` | nullable — skąd przyszedł provision |
| `course_id` | FK → `courses` |
| `token` | Token CM (gdy `access_type = 3`) |
| `room_url`, `access_type`, `clickmeeting_event_id` | Kontekst linku |
| `status`, `message`, `synced_at` | Status integracji |
| `expires_at` | Koniec szkolenia — rekord kasowany przez `participants:cleanup-live-access` |

Serwis: `App\Services\ParticipantLiveAccessService`

Migracje: `2026_04_09_000003_*`, `2026_07_13_210000_create_participant_live_access_table.php`, `2026_07_13_210001_migrate_clickmeeting_tokens_to_participant_live_access.php`

**Token ClickMeeting:** przypisany do **e-maila uczestnika** — blokuje równoległe wejście tą samą parą e-mail+token; po wyjściu ze spotkania można użyć ponownie (zgodnie z testami prod/dev). Nie mylić z trybem „Hasło” / „Dostępny dla wszystkich”, gdzie link można swobodnie udostępniać.

### Panel uczestnika (pnedu)

Na `/dashboard/szkolenia` (oraz pasku live na homepage) uczestnik widzi przycisk **Dołącz do spotkania na żywo** — wariant zależy od radio w edycji kursu:

- **Pokój na ClickMeeting** — zewnętrzny URL CM (token z `participant_live_access`);
- **Osadzony pokój na pnedu.pl** — wejście na `/dashboard/szkolenia/{participant}/transmisja` (iframe / na mobile redirect do CM).

Szczegóły embed (tokeny, FS, anty-sharing, allowlista): **`pnedu/docs/DASHBOARD_LIVE_EMBED.md`**.

**Maile z tego provisionu** (oraz „Wyślij link do live” na liście uczestników) zależą od dodatkowego checkboxa widocznego przy trybie embed:

- zaznaczony **Link w e-mailu do osadzonego w PNEDU pokoju** → główny link w mailu prowadzi do `/dashboard/szkolenia/{participant}/transmisja?fullscreen=1`, a niżej jest alternatywny bezpośredni link ClickMeeting;
- odznaczony checkbox → treść jak dotychczas, czyli główny bezpośredni link ClickMeeting.

Dla nowego konta (uczestnik nie miał jeszcze hasła na pnedu.pl) przycisk **Ustaw hasło na pnedu.pl** jest pokazany przed sekcją spotkania. Link ustawienia hasła dostaje `redirect=/dashboard/szkolenia`; po poprawnym ustawieniu hasła pnedu automatycznie loguje użytkownika i otwiera listę szkoleń (przycisk „Dołącz do spotkania na żywo” aktywuje się 2 h przed startem — nie otwieramy pokoju od razu).

### Link do spotkania w e-mailu

Builder: `App\Services\PneduProvisionEmailContextBuilder`

- **ClickMeeting + sukces API:** `room_url` z API; przy `access_type = 3` link `{room_url}/{token}` (np. `https://pnedu.clickmeeting.com/wydarzenie-testowe/MCHK7N`)
- **Embed w mailu włączony:** dla istniejącego konta główny CTA = `PNEDU_FRONTEND_URL/dashboard/szkolenia/{participant}/transmisja?fullscreen=1`; dla nowego konta CTA = `/ustaw-haslo/{token}?email=…&redirect=/dashboard/szkolenia` (lista szkoleń, nie pokój). Bezpośredni link CM zostaje jako alternatywa w treści.
- **Fallback `room_url`:** `course_online_details.meeting_link` (gdy API nie zwróci URL)
- **Hasło:** `course_online_details.meeting_password` (gdy ustawione lub `access_type = 2`)
- **Inne platformy** (YouTube, Google Meet, Zoom…): `meeting_link` z kursu
- **Szkolenie zakończone** (`end_date` w przeszłości lub sam `start_date` minął bez `end_date`): **brak** sekcji spotkania na żywo — tylko materiały na pnedu.pl
- **ClickMeeting fail** lub brak tokenu przy evencie tokenowym: **brak** sekcji ClickMeeting w mailu (bez błędu dla uczestnika)

Kontekst maila: `App\Support\PneduProvisionLiveAccessContext`  
Formatowanie HTML: `App\Notifications\Concerns\FormatsPneduProvisionLiveAccess`

Notyfikacje: `PneduFormOrderProvisionedExistingUser`, `PneduFormOrderProvisionedNewUser` (nadawca systemowy: `UsesSystemMailSettings`).

## E-mail lokalnie (Mailpit)

W projekcie **pneadm** (Sail):

| Usługa | URL / port |
|--------|------------|
| Mailpit UI | http://localhost:8026 |
| SMTP (z kontenera Laravel) | `mailpit:1025` |
| SMTP (z hosta WSL) | `localhost:1027` |

Wymagane w `.env` (dev):

```env
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_SYSTEM_MAILER=smtp
```

Po zmianie: `sail artisan config:clear`

Maile provision używają **`MAIL_SYSTEM_MAILER`** — przy wartości `log` trafiają do `storage/logs/laravel.log`, nie do Mailpit.

## Reset statusu PNEDU

Admin / super_admin:

- **Per uczestnik** — **Wycofaj dostęp PNEDU** na karcie (`form_order_participant_id`).
- **Wycofaj dostęp PNEDU wszystkim** — gdy ≥2 osoby mają PNEDU (`reset_all=true`).
- Bez parametru — legacy: uczestnik główny.

Zawsze czyści `pnedu_provisioned_at`, `pnedu_user_existed_before`, pola `pnedu_clickmeeting_*` na zamówieniu.

**Checkbox (domyślnie zaznaczony):** „Czy usunąć uczestnika ze szkolenia?” — gdy jest zapisany token ClickMeeting: „…oraz token dostępowy?”.  
Parametr API: `remove_participant` (domyślnie `true`).

| Checkbox | Efekt (dla wskazanej osoby / każdej przy „wszyscy”) |
|----------|--------|
| ✓ | Soft-delete rekordu `participants`, `participant_id` w `form_order_participants` → `NULL`, unieważnienie tokenu CM w API (`DELETE …/tokens`, best-effort), usunięcie lokalnego `participant_live_access` |
| ☐ | Tylko reset pól PNEDU przy zamówieniu — uczestnik na liście szkolenia i token CM **bez zmian** |

**Nie usuwa** konta `pnedu.users`. E-mail może nadal widnieć w historii zaproszeń ClickMeeting (brak API do usunięcia z listy „Zaproszenia” w panelu CM).

**Activity log:** wpis „Reset statusu PNEDU” z `form_order_participant_id` oraz informacją o usunięciu uczestnika / tokenie.

Ponowne **Dodaj uczestnika do PNEDU** tworzy lub odnajduje uczestnika po `course_id` + e-mail, ustawia `pnedu_provisioned_at` (gdy wszyscy gotowi) i ponawia kroki ClickMeeting + e-mail.

### Badge **U** (filtr `filter_no_participant`, 2026-08)

Liczy ważne zamówienia, gdzie **brak uczestnika na szkoleniu** **lub** `pnedu_provisioned_at IS NULL` (formalny provision PNEDU nie wykonany). Po resecie z usunięciem uczestnika zamówienie wraca do kolejki **U** na `/courses`.

## Ponowna wysyłka e-maila (krok 3)

Na `/form-orders/{id}` przy **każdej** karcie provisionowanego uczestnika: **Prześlij dostęp ponownie**.

1. Modal z podglądem treści (jak krok 3: konto bez hasła → link ustawienia hasła; konto aktywne → mail informacyjny) dla **wskazanej** osoby. Wariant zależy od **bieżącego** stanu konta w pnedu (`last_login_at`, `login_count`, czy hasło zostało ustawione), nie tylko od snapshotu `pnedu_user_existed_before` z momentu provisionu.
2. **Anuluj** / **Skopiuj treść** / **Wyślij**.
3. Endpoints: `GET …/pnedu/access-email-preview?form_order_participant_id=…`, `POST …/pnedu/resend-access-email` (body: `form_order_participant_id`).
4. Bez parametru — zachowanie legacy (uczestnik główny).
5. Przy „nowe konto” świeży token resetu hasła powstaje dopiero przy **Wyślij** (w podglądzie placeholder).  
   Ponowna wysyłka **unieważnia** poprzedni link ustawienia hasła (Laravel: jeden aktywny token na e-mail).

## Ważność linku „ustaw hasło”

Link w mailu dla **nowego konta** prowadzi na **pnedu.pl/ustaw-haslo/{token}** (ten sam token Laravel `password_reset_tokens` co reset).  
Na formularzu jest copy **„Ustaw hasło”**, nie „Resetowanie hasła” — to ten sam ekran technicznie, inna treść.

Stare maile z `/reset-password/{token}?email=…` nadal działają: jeśli użytkownik **nigdy się nie logował**, pnedu też pokazuje „Ustaw hasło”.  
Klasyczny „Nie pamiętam hasła” (konto, na które już się logowano) zostaje przy „Resetowanie hasła”.

Ważność: `PASSWORD_RESET_EXPIRE_MINUTES` w `.env` **pnedu** i **pneadm** (domyślnie **86400** = 60 dni ≈ **2 miesiące**).

- Walidacja przy kliknięciu odbywa się na **pnedu.pl** (`config/auth.php` → `passwords.users.expire`).
- Po zmianie na produkcji: ustaw `.env`, potem `php artisan config:clear` i ewentualnie `config:cache` na **obu** aplikacjach.
- Komunikat „link nieprawidłowy lub wygasł” obejmuje też: token już użyty, nowszy token z „Prześlij dostęp” / „Nie pamiętam hasła”, uszkodzony URL.

W mailu: informacja o 2 miesiącach + link awaryjny do `/forgot-password`.

## Uczestnicy kursu — ręczna rejestracja ClickMeeting

Lista: `/courses/{id}/participants` → przycisk **ClickMeeting** (gdy platforma = clickmeeting, jest event_id, szkolenie nie zakończone).

Ręczne **dodanie** uczestnika (`/courses/{id}/participants/create`): gdy szkolenie ma ID wydarzenia ClickMeeting **i** pokój ma dostęp **Tokeny** (`access_type = 3`), od razu ten sam krok co przycisk (rejestracja w CM + zapis tokenu). Przy „Dla wszystkich” / haśle — bez auto-rejestracji. Szkolenie zakończone — bez auto-kroku.

Ręczne **usunięcie** uczestnika: jeśli ma zapisany token, najpierw próba `DELETE` tokenu w ClickMeeting; potem zawsze soft-delete w ADM. Błąd API (HTTP 404 przy starym wydarzeniu, timeout, brak połączenia) **nie blokuje** usunięcia — na liście jest komunikat, że token w CM nie został unieważniony.

Route: `POST /courses/{course}/participants/{participant}/provision-live-access`

Gdy widoczny jest token (`CM: …`):

- **Unieważnij token** — `DELETE` w API ClickMeeting (`…/conferences/{event_id}/tokens` + lista tokenów), potem czyszczenie lokalnego `participant_live_access.token`. Status CM OK zostaje; ponowne pobranie przez przycisk CM OK.
- **Wyślij link do live** — e-mail systemowy (`ParticipantLiveMeetingLinkNotification`, log `certificate_email_logs.type = live_meeting_link`). Temat: `Dostęp do szkolenia: {tytuł} - spotkanie na żywo.` Przy embed (checkbox linku w mailu): notka → **Zaloguj się** (`/login?email=…`) → linki embed + fallback CM; bez embed: sekcja live + przycisk **Dołącz do spotkania na żywo**. Przed wysyłką odświeża `room_url` z API ClickMeeting (tak samo podgląd / ponowna wysyłka maila provisionu). Szczegóły: `pnedu/docs/DASHBOARD_LIVE_EMBED.md`.
- **CM pnedu (lista uczestników)** — gdy kurs ma tryb osadzonego pokoju, uczestnik z wejściem przez `/transmisja` dostaje badge **CM pnedu** w kolumnie **Data wygaśnięcia dostępu**. Zapis: `participant_live_access.embed_first_entered_at` / `embed_last_entered_at` (pnedu przy GET `/transmisja`).

Routes:

- `POST /courses/{course}/participants/{participant}/invalidate-live-access-token`
- `POST /courses/{course}/participants/{participant}/send-live-meeting-link`
- `POST /courses/{course}/participants/send-live-meeting-links-bulk` — zbiorcza wysyłka synchroniczna (tryby `unsent` / `resend_all`)
  - pokój z tokenami (`access_type = 3`): tylko uczestnicy z tokenem
  - pokój bez tokenu: wszyscy z e-mailem, wspólny `room_url` / `meeting_link`
  - kolejka: `SendLiveMeetingLinkEmailJob`, log `certificate_email_logs.type = live_meeting_link`
- `POST /courses/{course}/participants/send-custom-notice` — dowolna wiadomość do wszystkich uczestników szkolenia z prawidłowym adresem e-mail (jeden mail na unikalny adres). Na liście uczestników: **Wyślij wiadomość do wszystkich**. Temat i treść są edytowalne; przed wysłaniem jest podgląd. Startowa treść to informacja o awarii ClickMeeting — można ją w całości zastąpić. Checkbox **Dołącz link do spotkania ClickMeeting** wstawia `{link}`: przy wysyłce każdy dostaje swój adres z tokenem, ten sam co w mailu „Link do spotkania na żywo” (przy embed — bezpośredni link CM, nie pnedu.pl). Osoba bez tokenu jest pomijana. Wysyłka synchroniczna (bez workera kolejki), poczta systemowa. Log: `certificate_email_logs.type = custom_notice` (w meta tylko temat, bez treści).

## Cleanup tokenów po szkoleniu

```bash
sail artisan participants:cleanup-live-access
sail artisan participants:cleanup-live-access --dry-run
```

Cron: codziennie 04:15 (`routes/console.php`) — usuwa całe rekordy `participant_live_access` z `expires_at` w przeszłości.

## Testy

```bash
sail test --filter=ClickMeetingServiceTest
sail test --filter=PneduProvisionEmailContextBuilderTest
sail test --filter=ParticipantLiveAccessServiceTest
sail test --filter=ParticipantManualClickMeetingTest
sail test --filter=FormOrderPneduProvisionRelinkTest
sail test --filter=FormOrderPneduResetTest
sail test --filter=FormOrderPneduAccessEmailResendTest
sail test   # pełny suite — patrz docs/TESTING.md
```

Konfiguracja testów (izolacja bazy analityki, `is_active` w fabryce): **[TESTING.md](./TESTING.md)**.

## Konfiguracja kursu online

W **tworzeniu** kursu (`/courses/create`) domyślnie zaznaczone są: **Osadzony pokój na pnedu.pl** oraz **Link w e-mailu do osadzonego w PNEDU pokoju**. Przy wyborze **Pokój na ClickMeeting** checkbox linku e-mail jest ukrywany i odznaczany.

W edycji kursu (`/courses/{id}/edit`):

- **Platforma:** `clickmeeting` (małymi literami — wymagane przez provision)
- **ID wydarzenia ClickMeeting:** `room_id` z panelu CM
- **Wejście do pokoju dla uczestnika** (radio, dokładnie jedna opcja):
  - **Pokój na ClickMeeting** — przycisk zewnętrzny na pnedu
  - **Osadzony pokój na pnedu.pl** — przycisk embed na pnedu (`embed_on_pnedu`); dodatkowy checkbox decyduje, czy maile też mają prowadzić głównie do embed — zob. `pnedu/docs/DASHBOARD_LIVE_EMBED.md`
- **Link w e-mailu do osadzonego w PNEDU pokoju:** widoczny i zaznaczany przy opcji embed; przy ClickMeeting ukryty i odznaczony. Odznaczenie przy embed przywraca maile z bezpośrednim linkiem CM.
- **Link do spotkania:** opcjonalny fallback / inne platformy
- **Hasło do spotkania:** gdy wydarzenie na hasło
