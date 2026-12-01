# Link do nagrania dla szkoły

Data: 2026-12-01  
Projekty: `pneadm` + `pnedu`  
Deploy: [2026-12-recording-share-links-deploy.md](./deploy/2026-12-recording-share-links-deploy.md)

## Po co

Szkoła ma dostać jeden adres do nagrania szkolenia, które już się odbyło. Nauczyciele otwierają go na pnedu.pl bez konta i bez logowania. Każda kolejna szkoła dostaje osobny link, z własną datą ważności, opcjonalnym hasłem i licznikiem odtworzeń.

To nie jest **Dopisanie do nagrania**. Tamten link zakłada konto i dopisuje uczestnika. Ten tylko odtwarza filmy z karty szkolenia.

## Gdzie w panelu

Karta szkolenia → **Link do nagrania dla szkoły** (`#recording-share-links`).

Formularz jest widoczny, gdy szkolenie ma choć jedno nagranie (`course_videos`).

Pola:

- nazwa szkoły (żeby odróżnić linki),
- data ważności — link działa do końca tego dnia, czas Europe/Warsaw,
- hasło, opcjonalnie. Puste = wystarczy sam adres.

Po zapisie hasła nie da się podejrzeć. Jest tylko informacja „tak” albo „brak”.

Adres: `{PNEDU}/nagranie/{token}`

Przy linku:

- **Zapisz datę** — ten sam adres i ten sam licznik, nowy dzień ważności (także gdy poprzedni termin już minął),
- **Wyłącz** — link przestaje działać od razu. Licznik zostaje. Wyłączonego nie da się przedłużyć; trzeba utworzyć nowy.

## Co widzi nauczyciel

Strona ma górne menu pnedu.pl (w tym **Zaloguj się** i **Rejestracja**) oraz `noindex`. Nie ma jej w sitemapie. Nad filmem jest zielona belka: logo, „Dostęp do nagrania: nazwa szkoły (link wygasa: data)”, **Pełny ekran** / **Pomniejsz** i **Zamknij**. Pełny ekran obejmuje belkę razem z filmem. Przycisk pełnego ekranu Vimeo jest wyłączony (`fullscreen=0`), tak samo przycisk YouTube (`fs=0`).

- Bez hasła: od razu odtwarzacz.
- Z hasłem: najpierw pole hasła. Adres filmu nie jest w HTML, dopóki hasło nie jest poprawne. Poprawne hasło zostaje w sesji tej przeglądarki.
- Po terminie, po wyłączeniu, bez nagrań albo gdy szkolenie jest usunięte: komunikat, bez odtwarzacza.

Odtwarzacz to te same filmy YouTube/Vimeo co na karcie szkolenia. Materiałów, zaświadczeń i listy uczestników nie ma. Wejście nie tworzy uczestnika ani konta.

## Licznik

**Odtworzenia** na karcie szkolenia. Rośnie o 1 przy każdym kliknięciu play na stronie linku. Samo otwarcie adresu się nie liczy. Odświeżenie i ponowne kliknięcie liczy się jeszcze raz. Dwa filmy na stronie to dwa odtworzenia, gdy oba zostaną uruchomione.

## Czego ten link nie robi

- Nie chroni filmu w samym YouTube albo Vimeo. Po uruchomieniu adres serwisu da się odczytać ze strony. Hasło zamyka wejście na pnedu.pl.
- Nie zastępuje dopisania do nagrania ani konta uczestnika.
- Nie wysyła maila.

## Kod

| Miejsce | Plik |
|---|---|
| Migracja | `pneadm/database/migrations/2026_12_01_160000_create_course_recording_share_links_table.php` |
| Panel | `CourseRecordingShareLinkController`, karta na `courses/show` |
| Strona | pnedu `GET/POST /nagranie/{token}`, `POST /nagranie/{token}/odtworzenie` |

Testy: `sail artisan test --filter=CourseRecordingShareLinkTest` (pneadm) i `sail artisan test --filter=RecordingShareTest` (pnedu). Suit obu projektów nie odpalać równolegle — obie używają bazy `testing`.
