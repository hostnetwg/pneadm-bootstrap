# Szkolenia ClickMeeting → courses

Data utworzenia/aktualizacji: 2026-09-19  
Status: wdrożone lokalnie

## Cel

ClickMeeting jest źródłem prawdy dla płatnych szkoleń online. Są dwie ścieżki:

- najpierw wydarzenie w ClickMeeting, potem **Dodaj do szkoleń** z `/clickmeeting/trainings`,
- albo zapisane szkolenie online w ADM, a na `/courses/{id}/edit` przycisk **Utwórz wydarzenie w ClickMeeting** (tylko gdy pole ID jest puste).

Lista `/clickmeeting/trainings` pokazuje wydarzenia z API i oznacza, które mają już szkolenie w panelu. Z tej listy można otworzyć formularz `/courses/create` z częściowo uzupełnionymi danymi. Zapis nadal jest ręczny.

## Utworzenie wydarzenia z edycji szkolenia

Przycisk jest na `/courses/{id}/edit`, pod polem **ID wydarzenia ClickMeeting**, gdy szkolenie jest online i ID jest puste. Potwierdzenie w modalu Bootstrap. Bierze **zapisany** tytuł, `start_date` / `end_date` i prowadzącego — nie treść formularza, której jeszcze nie zapisano.

`POST /v1/conferences`: `room_type=webinar`, `permanent_room=0`, `timezone=Europe/Warsaw`, czas trwania z różnicy dat (`H:MM`). Szkolenie **zamknięte** dostaje `access_type=1` (Dla wszystkich), **otwarte** — `access_type=3` (Tokeny).

Nazwa pokoju: przy zamkniętym na początku `RP: `, potem temat, na końcu w nawiasach kwadratowych prowadzący z tytułem, jeśli jest w kartotece (`RP: Mobbing… [dr Roman Lorens]`). Otwarte bez `RP:`. Limit 100 znaków: skraca się temat, prowadzący zostaje w całości. Tytuł szkolenia w ADM się nie zmienia.

Po sukcesie panel zapisuje `clickmeeting_event_id`, `platform=ClickMeeting`, `meeting_link` i `presenter_meeting_link`, dociąga pokój z `GET /conferences/{id}`, ustawia stronę podziękowania i wysyła prowadzącemu zaproszenie `role=presenter` na e-mail z kartoteki. Brak prowadzącego, e-maila albo daty końca zatrzymuje akcję przed wywołaniem API. Błąd utworzenia nie zapisuje ID. Gdy pokój powstanie, a zaproszenie albo linki padną, ID zostaje i operator widzi ostrzeżenie.

Zwykły zapis szkolenia nie tworzy pokoju.

## Powiązanie

Powiązanie jest po `course_online_details.clickmeeting_event_id` = ID wydarzenia ClickMeeting.

- jeśli ID jest już w `courses` — na liście widać zieloną etykietę **W courses** i link do edycji; przycisk dodawania znika,
- jeśli ID nie występuje — przycisk **Dodaj do szkoleń** otwiera formularz w nowej karcie.

Wejście bezpośrednie na `/clickmeeting/trainings/{eventId}/create-course` przy istniejącym powiązaniu przekierowuje do edycji szkolenia.

## Prefill formularza

Źródło danych: `GET /v1/conferences/{id}` (nie lista, bo lista nie zawsze ma `ends_at` i `room_url`).

| Pole | Wartość |
|------|---------|
| Tytuł | `name` |
| Data rozpoczęcia | `starts_at` / `start_time` w `Europe/Warsaw`, format `datetime-local` |
| Data zakończenia | `ends_at` / `end_time`, jeśli jest i jest późniejsza niż start; **w przeciwnym razie puste** |
| Platforma | `ClickMeeting` |
| ID wydarzenia ClickMeeting | ID z API |
| Link do spotkania | `room_url` (uczestnicy) |
| Link prezentera | `room_url` + `/` + `access_role_hashes.presenter` |
| Płatność | Płatne |
| Kategoria | Otwarte |
| Rodzaj kursu | Online |
| Wejście do pokoju | Osadzony pokój na pnedu.pl |
| Pokaż na stronie głównej pnedu.pl | odznaczone |

Pozostałe pola zostają domyślne. Operator uzupełnia trenera, opis, cenę, Sendy itd. i zapisuje ręcznie.

## Synchronizacja linku (etap 1)

Nazwa pokoju w ClickMeeting często się zmienia (limit znaków, doprecyzowanie). Wtedy CM generuje nowy `room_url`, a `course_online_details.meeting_link` zostaje stary.

**Synchronizujemy tylko link**, nie tytuł kursu (w `courses` jest publiczna pełna nazwa oferty).

Przycisk **Aktualizuj link z ClickMeeting**:

- na `/clickmeeting/trainings` tylko gdy `room_url` z API różni się od `meeting_link` (etykieta **Link nieaktualny** + przycisk),
- na `/courses/{id}/edit` obok pola „Link do spotkania”, też tylko przy rozjeździe.

Na liście, w kolumnie **Szkolenie w ADM**, widać też datę i godzinę startu z `courses.start_date`. Gdy różni się od terminu ClickMeeting (porównanie do minuty, CM w `Europe/Warsaw`, courses bez konwersji strefy) — etykieta **Termin się różni**. Bez automatycznej synchronizacji daty; operator poprawia w edycji szkolenia.

Kolumna **Dostęp CM** pokazuje aktualny `access_type` z ClickMeeting: **Dla wszystkich** (1), **Hasło** (2), **Tokeny** (3). Gdy lista nie ma pola, dla powiązanych szkoleń panel dociąga je z `GET /conferences/{id}`.

## Typ dostępu po powiązaniu szkolenia

Operator może zmienić dostęp w ClickMeeting już po wpisaniu `clickmeeting_event_id`. Panel **nie** zmienia ustawień w CM (brak automatycznego PUT).

Naprawa w tle (tylko snapshot u nas):

- lista `/clickmeeting/trainings` — dopasowuje `participant_live_access.access_type` do aktualnego CM,
- edycja szkolenia i sync linku / maile live — to samo po `GET conferences/{id}`,
- wejście na `/transmisja` (pnedu) — zapisuje aktualny `access_type` i `room_url` przed budową embedu. Przy „Dla wszystkich” nie wymaga tokenu.

## Szkolenia zamknięte (kategoria = Zamknięte)

Dla rad pedagogicznych i innych zamkniętych: dyrektor dostaje **jeden ogólny link** ClickMeeting i rozsyła nauczycielom. Listy uczestników na starcie nie ma (albo jest tylko dyrektor). Rejestracja obecności / zaświadczenia buduje listę dopiero w trakcie.

W ClickMeeting musi być dostęp **Dla wszystkich**. Tokeny albo hasło zablokują wejście osobom spoza listy. Panel pokazuje ostrzeżenie:

- na `/clickmeeting/trainings` (alert + etykieta **Zamknięte ≠ dla wszystkich**),
- na `/courses/{id}/edit` (żółty komunikat + podpis „Dostęp w ClickMeeting”).

Zmianę dostępu operator robi ręcznie w panelu ClickMeeting.

Osadzony pokój na pnedu.pl **bez logowania:** sekretny `/live/{token}` (formularz imię / nazwisko / e-mail → rekord uczestnika → pokój + belka). Link tylko w ADM (karta szkolenia + panel live). **Nie** w katalogu pnedu.pl, **nie** w sitemapie, **nie** w mailu z ADM (mail do dyrektora jeszcze nie). W ClickMeeting musi być **Dla wszystkich**. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Odświeżenie przy wysyłce maila (etap 2)

Akcja:

1. `GET /v1/conferences/{event_id}` → `room_url` i `access_role_hashes.presenter`,
2. zapis do `course_online_details.meeting_link`,
3. zapis linku prezentera do `course_online_details.presenter_meeting_link` (gdy API przysłało `access_role_hashes`; brak kodu prezentera czyści pole, brak całego obiektu zostawia poprzednią wartość),
4. aktualizacja `participant_live_access.room_url` dla tego szkolenia (zostaje adres uczestnika, bez kodu prezentera),
5. synchronizacja Google Calendar, jeśli włączona.

Serwis: `App\Services\ClickMeetingCourseRoomUrlSyncService`.

## Odświeżenie przy wysyłce maila (etap 2)

Przy pierwszym provisionie ClickMeeting, przy ponownej wysyłce / podglądzie maila dostępu oraz przy „Wyślij link do live” panel pobiera aktualny `room_url` z API i zapisuje snapshot **zanim** zbuduje treść maila. Gdy API nie odpowie, zostaje poprzedni link — wysyłka nie pada.

Już wysłanych maili to nie poprawi. Maile z adresem pnedu.pl (`/transmisja`) nadal działają, bo pokój jest rozwiązywany w chwili wejścia.

## Link prezentera

Kolumna `course_online_details.presenter_meeting_link`. To stały adres z panelu ClickMeeting „dla prezentera” (`room_url` + kod roli `presenter`). Nie jest to autologin ani kod hosta / moderatora.

Dociągnięcie:

- **Dodaj do szkoleń** wpisuje go w formularz (pole tylko do odczytu) i zapisuje razem ze szkoleniem; po zapisie panel jeszcze raz bierze go z API,
- otwarcie `/courses/{id}/edit` zapisuje go, gdy wydarzenie ma ID ClickMeeting,
- **Aktualizuj link z ClickMeeting** oraz odświeżenie przy mailach uczestników i przy „E-mail ze szczegółami dla prowadzącego” zapisują go ponownie, razem ze zmianą nazwy pokoju.

Pole widać na karcie i w edycji szkolenia. Nie trafia do maila szkoły, do uczestników, do kalendarza sprawy ani na pnedu.pl (model publiczny ma to pole ukryte przy serializacji).

Gdy szkolenie ma ID ClickMeeting, mail do prowadzącego używa wyłącznie linku prezentera. Nad tym linkiem jest linia „Platforma:” z nazwą z karty szkolenia. Wynagrodzenie jest tuż pod terminem. Kontakt ze sprawy jest tuż pod placówką, nad platformą i linkiem. Gdy go nie ma, w treści jest informacja, że trzeba go uzupełnić — bez podstawiania linku uczestnika. Szkolenie online bez ID ClickMeeting zostaje przy dotychczasowym linku spotkania.

## Deploy

Migracja `2026_11_02_210000_add_presenter_meeting_link_to_course_online_details_table`. Po wrzuceniu kodu: `php artisan migrate --force`, potem `optimize:clear` na `pneadm`.

Smoke:

1. `/clickmeeting/trainings` — etykieta przy znanym szkoleniu, „Dodaj do szkoleń” przy nowym. Kolumna **Dostęp CM**.
2. Przy znanym szkoleniu widać **Start w courses**. Po zmianie daty w ClickMeeting — **Termin się różni**.
3. Szkolenie **Zamknięte** z tokenami w CM — alert **Zamknięte ≠ dla wszystkich**.
4. Zmień nazwę pokoju w ClickMeeting → na liście **Link nieaktualny** → aktualizacja.
5. To samo z `/courses/{id}/edit` (także ostrzeżenie zamknięte + podpis typu dostępu).
6. Provision / „Wyślij link do live” — w mailu nowy slug.
7. Szkolenie z ID ClickMeeting — na edycji jest **Link prezentera**. Mail do prowadzącego ma ten adres, mail do szkoły zostaje przy linku uczestnika.

## Testy

```bash
sail test --filter=ClickMeetingTrainingAdminTest
sail test --filter=ClickMeetingServiceTest
sail test --filter=ClickMeetingCourseCreateTest
sail test --filter=ParticipantLiveMeetingLinkMailServiceTest
```
