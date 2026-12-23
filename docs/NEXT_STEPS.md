# Następne Kroki

Data utworzenia/aktualizacji: 2026-12-23
Status: plan roboczy, do potwierdzenia przez właściciela

## Ostatnio (2026-12-23) — Świąteczna karta na stronie głównej pnedu.pl

Na stronie głównej, pod niebieskim paskiem akredytacji, jest interaktywna karta „Wesołych Świąt” z logo PNE. Baner jest szeroki, z kometą i melodią (flet, celesta, smyczki) po kliknięciu. W nieaktywnej zakładce dźwięk milknie. Karta jest widoczna do końca 6 stycznia 2027 (czas polski) i od 7 stycznia znika sama. Waldemar zaakceptował produkcję 2026-12-23. Kanon: [pnedu/docs/HOMEPAGE_CHRISTMAS_CARD.md](../../pnedu/docs/HOMEPAGE_CHRISTMAS_CARD.md). Deploy: [2026-12-homepage-christmas-card-deploy.md](./deploy/2026-12-homepage-christmas-card-deploy.md).

## Ostatnio (2026-12-18) — Utwórz wydarzenie ClickMeeting z edycji szkolenia

Na `/courses/{id}/edit`, gdy szkolenie jest online i nie ma ID ClickMeeting, jest **Utwórz wydarzenie w ClickMeeting**. Tworzy pokój z zapisanym tytułem, terminem i prowadzącym, zapisuje ID oraz linki, wysyła prowadzącemu zaproszenie. Zamknięte: dostęp „Dla wszystkich” i nazwa `RP: temat [prowadzący]`. Otwarte: tokeny i `temat [prowadzący]`. Przy limicie 100 znaków skraca się temat. Bez migracji. Kanon: [CLICKMEETING_TRAININGS.md](./CLICKMEETING_TRAININGS.md).

## Ostatnio (2026-12-17) — Losowa kolejność ofert rad pedagogicznych

Na [ofertach szkoleń](/training-offers) jest checkbox **kolejność losowa**. Po zaznaczeniu katalog `/szkolenia-rad-pedagogicznych` i blok „Zamów szkolenie dla rady pedagogicznej” na stronie głównej pnedu.pl pokazują oferty losowo. Ręczna kolejność zostaje i wraca po odznaczeniu. Migracja: `2026_12_17_180000_create_training_offer_display_settings_table`. Kanon: [TRAINING_OFFERS.md](./TRAINING_OFFERS.md).

## Ostatnio (2026-12-17) — Tylko lista uczestników z zamówienia

Na karcie zamówienia, w ramce uczestników, pod **Dodaj wszystkich naraz** (albo w tym miejscu, gdy przycisku nie ma) jest różowy **Dodaj wszystkich tylko do listy uczestników szkolenia**. Dopisuje osoby do listy szkolenia bez e-maila, bez konta pnedu.pl i bez oznaczenia „dodany do PNEDU”. Zwykłe dodanie do PNEDU zostaje. Migracja: `2026_12_17_140000_add_roster_only_to_participants_table`. Kanon: [FORM_ORDERS_PARTICIPANTS.md](./FORM_ORDERS_PARTICIPANTS.md).

## Ostatnio (2026-12-03) — E-mail po szkoleniu stacjonarnym

Na karcie sprawy szkolenia zamkniętego, w **Szkolenie (realizacja)**, przy szkoleniu stacjonarnym obok **Przygotuj e-mail z terminem** jest **E-mail po szkoleniu stacjonarnym**. Wstawia do formularza potwierdzenie przeprowadzenia (tytuł, data i godzina rozpoczęcia, imię i nazwisko prowadzącego), prośbę o przekazanie ankiety nauczycielom (tylko gdy na szkoleniu jest aktywna ankieta z adresem) oraz prośbę o listę uczestników do zaświadczeń: imię, nazwisko, data urodzenia i miejsce urodzenia. Po tej prośbie jest pusty wiersz. Przy szkoleniu online tego przycisku nie ma. Status sprawy się nie zmienia. Bez migracji. Kanon: [operations-os/CURRENT.md](./operations-os/CURRENT.md).

## Ostatnio (2026-12-01) — Temat i prowadzący przy opiniach

W **Ustawienia → Ankiety** są dwa checkboxy: **Temat szkolenia** i **Prowadzący**. Domyślnie wyłączone. Po zaznaczeniu na stronie głównej pnedu.pl, w „Opinie uczestników”, przy opinii widać tytuł szkolenia i osobę prowadzącą (przy kobiecie podpis „Prowadząca”). Opinia bez szkolenia nie dostaje pustej linii. To samo przy „Pokaż więcej”. Migracja: `2026_12_01_210000_add_testimonial_course_meta_flags_to_survey_settings`. Kanon: [SURVEYS.md](./SURVEYS.md). Deploy: [2026-12-testimonial-course-meta-deploy.md](./deploy/2026-12-testimonial-course-meta-deploy.md).

## Ostatnio (2026-12-01) — Ankieta po rejestracji zaświadczenia

Na edycji szkolenia, po włączeniu **Rejestracja zaświadczenia**, jest prośba o ankietę. Brak ankiety na szkoleniu: napis „Brak ankiety dla tego szkolenia”. Jedna ankieta jest wybrana od razu, kilka — z listy. Tryb: przycisk na stronie podziękowania albo automatyczne przejście. Uczestnik widzi to tylko, gdy ankieta jest aktywna i w terminie. Po ankiecie na pnedu.pl zostaje dotychczasowa prośba o rekomendację (można pominąć). Ankieta Google tego kroku nie ma. Imię z formularza rejestracji wchodzi na ankietę i na rekomendację; e-mail tylko gdy ankieta nie jest anonimowa. Migracja: `2026_12_01_180000_add_certificate_registration_survey_prompt_to_courses`. Kanon: [CERTIFICATES.md](./CERTIFICATES.md).

## Ostatnio (2026-12-01) — Link do nagrania dla szkoły

Na karcie szkolenia, gdy jest nagranie, jest **Link do nagrania dla szkoły**. Każda szkoła dostaje własny adres na pnedu.pl (`/nagranie/{token}`). Nauczyciel ogląda film bez konta i bez logowania. Link ma datę ważności (do końca wybranego dnia), opcjonalne hasło i licznik odtworzeń. Kliknięcie play zwiększa licznik. Wyłączenie zamyka adres od razu. To nie zakłada konta i nie dopisuje uczestnika — od tego zostaje **Dopisanie do nagrania**. Migracja: `2026_12_01_160000_create_course_recording_share_links_table`. Kanon: [RECORDING_SHARE_LINKS.md](./RECORDING_SHARE_LINKS.md). Deploy: [2026-12-recording-share-links-deploy.md](./deploy/2026-12-recording-share-links-deploy.md).

## Ostatnio (2026-11-27) — Notatka o instruktorze na liście szkoleń

Na `/courses`, w kolumnie instruktora pod rozliczeniem, jest link **Notatka**. Widzą go tylko Super Administratorzy, tak jak rozliczenie. Zapis otwiera okno Bootstrap. Po lewej, na wysokości Anuluj i Zapisz, jest **Generuj**: wstawia `SZKOLENIE: tytuł (data) ` ze spacją na końcu, a przy szkoleniu zamkniętym `SZKOLENIE RP: tytuł (data) `. Obok Anuluj jest **USUŃ**, które po potwierdzeniu kasuje notatkę. Po zapisaniu treści link zmienia się w karteczkę, a najechanie pokazuje treść. Puste pole usuwa notatkę. Rekord jest w `course_instructor_notes` i należy do szkolenia (`courses`), nie do instruktora. Pole „Notatki techniczne” na edycji szkolenia zostaje osobno. Migracja: `2026_11_27_100000_create_course_instructor_notes_table`. Kanon: [COURSE_INSTRUCTOR_NOTES.md](./COURSE_INSTRUCTOR_NOTES.md). Deploy: [2026-11-instructor-note-deploy.md](./deploy/2026-11-instructor-note-deploy.md).

## Ostatnio (2026-11-25) — Panel trenera na pnedu.pl

Administrator włącza panel na karcie instruktora i osobno SMS. Sprawa wchodzi do panelu dopiero po **Wyślij**. Trener widzi zapytanie, wiadomość administratora i wpisuje termin. Gdy sprawa ma powiązane szkolenie, widzi ustalony termin ze szkolenia i może zaproponować nową datę (bez zmiany daty w szkoleniu). Przy ustalonym terminie ma linki do Google i Apple (iCalendar), jak w mailu ze sprawy. Dzwonek i e-mail idą w obie strony. SMS idzie tylko do trenera, gdy jest włączony. Kanon: [TRAINER_PORTAL.md](./TRAINER_PORTAL.md). Deploy: [2026-11-trainer-portal-deploy.md](./deploy/2026-11-trainer-portal-deploy.md).

## Ostatnio (2026-11-17) — Jeden list o przeniesieniu kursów na pnedu.pl

Na liście kursów online jest **Informacje o przeniesieniu kursów z nowoczesna-edukacja.pl**. Strona pokazuje dwa wzory listu (bez konta i z kontem) oraz osoby z ważnym dostępem przeniesionym ze starej platformy, jedna linia na adres. Zbiorcza wysyłka idzie tylko do tych, którzy listu jeszcze nie dostali, i najpierw prosi o zatwierdzenie. Przy osobie jest podgląd jej wariantu. Filtr konta pnedu.pl: wszyscy, ma konto, brak konta. Filtr wysłanego e-maila: wszyscy, już wysłany, jeszcze nie wysłany. Filtr liczby kursów: wpisana liczba pokazuje tylko osoby z dokładnie tyloma kursami. List nie zakłada konta: bez konta jest link rejestracji na ten sam e-mail. Migracja: `2026_11_17_140000_create_online_course_migration_notices_table`. Deploy: [2026-11-online-course-migration-notice-deploy.md](./deploy/2026-11-online-course-migration-notice-deploy.md). Kanon: [ONLINE-COURSES.md](./ONLINE-COURSES.md).

## Ostatnio (2026-11-17) — Landing zapisu z AI

Na materiale **Formularz zapisu / landing** AI przygotowuje sam opis w HTML Bootstrap 5. Jest podgląd i kod do wklejenia na pnedu.pl. Przycisku „Zapisz się” nie ma, bo dodaje go pnedu.pl. Nic nie jest publikowane samo. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-11-17) — Edycja promptów systemowych Growth OS

Na karcie projektu prompty systemowe da się zapisać i później przywrócić do wersji z kodu. Zapisana treść idzie do API we wszystkich projektach. Akapit o wyszukiwaniu w sieci dopisuje aplikacja. Migracja: `2026_11_17_000001_create_growth_ai_prompts_table`. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-11-16) — Podgląd promptów systemowych Growth OS

Na karcie projektu, pod etapami, jest **Prompty systemowe do API**. Po rozwinięciu widać instrukcję wysyłaną do API na danym etapie. Tekst jest z tych samych klas, które budują żądanie. Podgląd niczego nie zapisuje. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-11-03) — Tytuł sprawy bez zmiany kodu SZ

Na karcie sprawy tytuł da się poprawić w nagłówku i w **Temat szkolenia**. Kod `[SZ-numer]` jest obok pola i nie jest edytowalny. Wpisanie go w tytuł jest przy zapisie obcinane.

## Ostatnio (2026-12-18) — Opis sprawy w propozycji tylko po checkboxie

**Przygotuj propozycję dla szkoły** nie wstawia już automatycznie treści z pola **Opis sprawy**. Checkbox **Dołącz opis sprawy do propozycji dla szkoły** (domyślnie wyłączony) trzeba zaznaczyć przed przygotowaniem maila. Bio prowadzącego nadal wchodzi do treści, gdy jest w kartotece.

## Ostatnio (2026-11-03) — Propozycja dla szkoły bez daty

Przycisk **Przygotuj propozycję dla szkoły** (tylko zanim sprawa ma szkolenie) wstawia tytuł, formę, cenę, czas trwania do uzupełnienia i prowadzącego. Termin pojawia się w mailu tylko wtedy, gdy jest wpisany na sprawie. Ten sam przycisk jest też nad **Zapisz ustalenia** (zielony, z kopertą). Osobnej treści oferty nie ma.

## Ostatnio (2026-11-02) — Stała cena wariantu szkolenia

Na wariancie cenowym jest pole **Stała cena niezależnie od ilości uczestników w zamówieniu**. Przy nowym wariancie szkolenia zamkniętego jest zaznaczone, przy otwartym puste. Istniejące warianty zostają puste, dopóki nie zaznaczysz. Na formularzu zamówienia pnedu.pl suma, płatność i zapisane `product_price` zostają ceną wariantu. Faktura ma jedną sztukę. Zamówienia złożone wcześniej trzymają swoją kwotę. Kanon: [FORM_ORDERS_PARTICIPANTS.md](./FORM_ORDERS_PARTICIPANTS.md). Migracja: `2026_11_02_222000_add_flat_order_price_to_price_variants_and_form_orders`.

## Ostatnio (2026-11-02) — Link prezentera ClickMeeting

Szkolenie online z ID ClickMeeting zapisuje `course_online_details.presenter_meeting_link` (adres pokoju + kod roli prezentera). Dociąga go „Dodaj do szkoleń”, zapis szkolenia, otwarcie edycji i „Aktualizuj link z ClickMeeting”. Mail ze szczegółami dla prowadzącego używa tego adresu. Link uczestnika zostaje dla szkoły i uczestników. Migracja: `2026_11_02_210000_add_presenter_meeting_link_to_course_online_details_table`. Kanon: [CLICKMEETING_TRAININGS.md](./CLICKMEETING_TRAININGS.md).

## Ostatnio (2026-11-02) — Edytor szablonów zaświadczeń: przegląd + hotfix bezpieczeństwa

Nowy kanon: [CERTIFICATE_TEMPLATES.md](./CERTIFICATE_TEMPLATES.md) (edytor, JSON `config`, renderowanie, daty, kiedy widać zmianę szablonu, checklista rozbudowy).

Naprawione lokalnie (niezacommitowane, **do pilnego wdrożenia na prod**): galeria logo/tła `/api/admin/certificate-templates/*` przeniesiona do `routes/web.php` (logowanie + CSRF; wcześniej bez logowania i z możliwością usunięcia dowolnego pliku przez `../`), usuwanie tylko w katalogu galerii; `create` ma sekcję podpisu i stopki (wcześniej nowy/klonowany szablon je tracił); podgląd pokazuje numer i czas trwania; szablony 2, 3, 6–9 znów drukują datę rozpoczęcia, wymiar minut i „przez” (regresja od 2026-07-08, migracja danych). Testy: `--filter='CertificateTemplateEditorTest|CertificateLegacyEventTextTest|CertificatePdfRetentionTest'`.

Na prod po `git pull`, w tej kolejności:
1. `php artisan migrate --force` (jedna migracja: `2026_11_02_120000_add_start_date_variables_to_legacy_certificate_event_text`),
2. `php artisan optimize:clear` (trasy) + `php artisan view:clear`,
3. `php artisan certificates:audit-event-text --templates=2,3,6,7,8,9 --list`, potem to samo z `--delete-files` (pyta o potwierdzenie) — usuwa PDF-y z uciętym tekstem wygenerowane od 2026-07-08; odtworzą się przy pobraniu. Bez powiadamiania uczestników (decyzja Waldemara).

Ta sama migracja przestawia szablony 1 i 5 z `{data_konca}` na `{data_rozpoczecia}` (zasada: na zaświadczeniu szkolenia data rozpoczęcia). Szablon 10 (kursy online) bez zmian. Szczegóły: CERTIFICATE_TEMPLATES.md §12 pkt 2.

## Ostatnio (2026-11-01) — Retencja PDF zaświadczeń (30 dni) — WDROŻONE na prod i włączone

Stan: wdrożone, przebieg główny i osierocone pliki wykonane (12,9 GB zwolnione, `certificates` ok. 1,5 GB), automat włączony (codziennie 03:15). Szczegóły: [deploy/CERTIFICATE_PDF_RETENTION.md](./deploy/CERTIFICATE_PDF_RETENTION.md), sekcja „Stan wdrożenia”. Do zrobienia: usunąć `.env.bak-*` na prodzie po kilku dniach; sprawdzić w `storage/logs/laravel.log` pierwszy nocny przebieg. Opis poniżej to historia przygotowania.

Kod gotowy: komenda `certificates:cleanup-pdfs` (`--dry-run`, `--days`, `--limit`, `--orphans`), migracja uzupełniająca `issue_date` z `generated_at` (6889 zaświadczeń na kopii prod), harmonogram **wyłączony** domyślnie (`CERTIFICATE_PDF_CLEANUP_ENABLED`), testy (11), changelog ADM 1.5. Do zrobienia: wdrożenie krok po kroku z [deploy/CERTIFICATE_PDF_RETENTION.md](./deploy/CERTIFICATE_PDF_RETENTION.md) (migracja, `--dry-run`, próba `--limit=20`, pełny przebieg, osierocone pliki, włączenie automatu). Zyskamy ok. 15 GB na serwerze.

## Ostatnio (2026-11-01) — Synchronizacja PROD → DEV jedną komendą

`scripts/dev-sync/dev-pull.sh` odświeża kod (`git pull --ff-only`), bazy (najnowszy komplet zrzutów z nocnego backupu, import do lokalnego MySQL, potem `migrate`) i pliki `storage/app` (bez `certificates`, nigdy). Połączenie z produkcją tylko kluczem ograniczonym do odczytu (`command=` w `authorized_keys` → `~/bin/pne-devsync-readonly.sh`). Import odmawia, gdy lokalne płatności są w trybie produkcyjnym albo poczta nie idzie do Mailpita. Bez zmian w aplikacjach i bez migracji. Kanon i konfiguracja komputerów: [deploy/DEV_SYNC.md](./deploy/DEV_SYNC.md).

Pierwszy pełny `dev-pull --all` wykonany na PNE-YOGA (2026-11-01): 4 bazy zaimportowane, snapshot poprzednich baz w `~/pne-dev-sync/snapshots`, 994 + 15 plików. Następny krok: skonfigurować dwa pozostałe komputery (lokalnie `PAYU_SANDBOX`/`PAYNOW_SANDBOX` już `true`). Odłożone świadomie: rozdzielenie kluczy API dev/prod i rotacja kluczy produkcyjnych (m.in. Sendy z `.env.example` jest w historii gita), twardsza blokada integracji w `dev-pull`. Szczegóły: [deploy/DEV_SYNC.md](./deploy/DEV_SYNC.md), sekcja „Odłożone”.

## Ostatnio (2026-10-28) — Operacyjna atrybucja kampanii zamówień

Kod kampanii z pełnego UTM, legacy `fb` i `/l/{kod}` jest zachowywany w bieżącej sesji Laravel także bez zgody GA. Formularz odroczony, PayU i Paynow zapisują go w `form_orders.fb_source`; `pne_marketing` i GA/GTM nadal wymagają zgody. Bez migracji i nowego cookie. Kolumna „Zam.” w panelu została opisana jako liczba rekordów zamówień, nie płatności ani uczestników. Kanon: [MARKETING.md](./MARKETING.md), deploy: [2026-10-operational-campaign-attribution-deploy.md](./deploy/2026-10-operational-campaign-attribution-deploy.md).

Następny krok po produkcji: przez 7–14 dni porównać udział nowych zamówień z pustym `fb_source` oraz CR aktywnych kampanii. Historycznych braków nie uzupełniać automatycznie bez wiarygodnego klucza.

## Ostatnio (2026-10-09) — Faktura sprawy windykacyjnej a zamówienie

Wejście w sprawę porównuje numer faktury, KSeF i ID iFirma z aktualnym zamówieniem. Przy różnicy jest okno z notatką i przyciskiem aktualizacji. Pusta faktura w zamówieniu (korekta w toku) nie czyści sprawy. „Odśwież status z iFirma” nie przywraca anulowanej faktury. Migracja `2026_10_09_130000_add_ifirma_invoice_id_to_debt_cases_table.php`. Kanon: [WINDYKACJA.md](./WINDYKACJA.md).

## Ostatnio (2026-10-07) — Wiadomość do wszystkich uczestników szkolenia

Na liście uczestników (`/courses/{id}/participants`) jest **Wyślij wiadomość do wszystkich**: temat i treść do edycji, podgląd, potem wysyłka od razu na unikalne adresy. Startowa treść dotyczy awarii ClickMeeting. Bez migracji. Kanon: [FORM_ORDERS_PNEDU_PROVISION.md](./FORM_ORDERS_PNEDU_PROVISION.md).

## Ostatnio (2026-10-04) — Szablony i Tiptap na mailingu głównym (DEC-049)

Mailing główny ma edytor Tiptap i trzy szablony układu. AI pisze tekst, aplikacja składa HTML. Mailing przypominający bez tej zmiany. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-04) — Edytor treści maila (DEC-048)

Treść maila ma okno **Edycja** / **Kod HTML** i podstawowe formatowanie. Własny edytor, bez nowej biblioteki. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-04) — HTML mailingu głównego (DEC-047)

Na mailingu głównym **Profesjonalny HTML maila** jest domyślnie włączony. Treść do Sendy składa aplikacja. Mailing przypominający zostaje tekstem. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Reset dziennego limitu AI (DEC-046)

Przy komunikacie o wykorzystanym limicie jest **Zresetuj limit**. Działa na Zaplanuj webinar, w projekcie i na materiałach. Limit obrazów zostaje osobny. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Poprawka mailingu głównego (DEC-045)

Mailing główny ma te same trzy kroki co opis YouTube. Poprawka bierze temat, preheader i treść z pól. Mailing przypominający zostaje przy jednym przycisku. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Poprawka posta na Facebooku (DEC-044)

Post Facebook ma te same trzy kroki co opis YouTube. Głos komunikacji zostaje przy opisie YouTube. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Poprawka briefu, opisu i gotowego obrazu (DEC-043)

Na grafice głównej brief ma **Nowy brief** i **Popraw mój brief**. Opis obrazu poprawia się osobno. Nagłówek bierze się z tematu webinaru. **Popraw ten obraz** edytuje gotowe zdjęcie jedną uwagą. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Logo na grafice głównej (DEC-042)

Na grafice głównej logo Platformy i opcjonalne logo sponsora są dokładane na gotowy obraz. Wersja kwadratowa dostaje je po przekomponowaniu. Migracja `2026_10_03_120000`. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Kierunek przy każdej poprawce koncepcji (DEC-041)

Każda opcja **Wygeneruj lub zmień** dostaje zapisany **Pomysł i kierunek**. Poprawka nie układa koncepcji od nowa. **Zastosuj** nie zmienia kierunku. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Koncepcja z pomysłu i kierunku (DEC-040)

Na karcie **Koncepcja webinaru** lista nazywa się **Wygeneruj lub zmień**. Przy pustych polach pierwsza opcja to **Wygeneruj na podstawie pomysłu i kierunku**. Nowy tytuł koncepcji nie zmienia tematu w **Pomysł i kierunek**. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Asystent kierunku w otwartym projekcie (DEC-039)

Na karcie **Pomysł i kierunek** można poprawić kierunek z AI albo ręcznie. Propozycja nie nadpisuje pól, dopóki nie klikniesz **Zastosuj**. Przy statusie **Gotowe** najpierw **Cofnij zatwierdzenie**. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-03) — Usuwanie projektów webinaru (DEC-038)

Lista **Projekty** pokazuje wszystkie kampanie właściciela. **Usuń** kasuje projekt na stałe (modal Bootstrap). **Otwórz** wczytuje wybraną kampanię. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md).

## Ostatnio (2026-10-02) — Asystent planowania kierunku (DEC-037)

Na formularzu **Zaplanuj webinar** AI może sprawdzić aktualne informacje i zaproponować kierunek. Propozycja zostaje w sesji; projekt i zatwierdzenie są osobnymi krokami. Nowy projekt nie dostaje przykładowych treści Canva. Bez migracji. Kanon: [growth-os/CURRENT.md](./growth-os/CURRENT.md), [06-AI.md](./pne-growth-os/06-AI.md).

Następny krok: ręczna weryfikacja Waldemara na temacie NotebookLM (nie klikać prawdziwego AI bez potrzeby).

## Ostatnio (2026-09-30) — Ograniczenie requestów przy oczekiwaniu na KSeF

Strona zamówienia nie uruchamia już ciągłego pollingu co 5 sekund ani dodatkowych
requestów po licznik nawigacji i preferencje iFirma. Po wystawieniu wykonuje
najwyżej 3 lekkie kontrole w widocznej karcie. Niezależna kolejka dociąga numer
KSeF coraz rzadziej przez około 2 godziny i zapisuje plan następnej próby.
Kanon: [KSEF_FORM_ORDERS.md](./KSEF_FORM_ORDERS.md) oraz
[OPS_REPORTS.md](./OPS_REPORTS.md).

## Ostatnio (2026-09-30) — Korekta anulująca i nowa faktura iFirma/KSeF

Wyczyszczenie numeru faktury na zamówieniu usuwa także stare ID iFirma i komplet
metadanych KSeF, pozostawiając notatkę o korekcie. Nowa faktura z czerwonego
przycisku zapisuje nowe ID/numer i jest ponownie wysyłana do KSeF. Opóźnione
joby starego dokumentu nie dotykają nowego. Kanon:
[KSEF_FORM_ORDERS.md](./KSEF_FORM_ORDERS.md).

## PNE Growth OS — Etap 0.3 wdrożony lokalnie (2026-09-29)

Etap 0.3 zastępuje wcześniejszy prototyp 0.2 jako główny kierunek UX. Zamiast zaczynać od gotowego webinaru i Inboxa, użytkownik zaczyna od **Zaplanuj webinar TIK**:

- menu **PNE Rozwój** → Dzisiaj / Projekty / Pomysły / Inbox,
- formularz startowy webinaru TIK,
- workspace projektu: Pomysł i kierunek → Koncepcja → Materiały → Przygotowanie → LIVE → Follow-up,
- jedno główne CTA „Najważniejszy następny krok”,
- checklista czasowa względem daty live,
- wszystko tylko w sesji HTTP — bez bazy, AI, wysyłek i publikacji.

Następny krok: ręczna walidacja flow z Waldemarem: czy bez instrukcji wiadomo, jak utworzyć webinar, co jest gotowe, co wymaga decyzji, ile czasu zostało do live i czy webinar jest gotowy. Dopiero po tej walidacji decyzje do modelu danych (patrz [10-DECISIONS.md](./pne-growth-os/10-DECISIONS.md)).

## PNE Growth OS — Etap 0.1 wdrożony lokalnie (2026-09-29)

Etap 0 został zaakceptowany. Powstał kanon [pne-growth-os/README.md](./pne-growth-os/README.md): wizja, analiza obecnego systemu, architektura, logiczny model domenowy, UX, AI, integracje, bezpieczeństwo, roadmapa i rejestr decyzji.

Etap 0.1 dodaje w `pneadm` fail-closed flagę `PNE_GROWTH_OS_ENABLED`, chronioną trasę `/growth`, warunkowe menu i demonstracyjny pulpit. Dostęp tymczasowo ma tylko `super_admin`.

Nie utworzono tabel, modeli domenowych, AI, jobów, cronów ani integracji. `pnedu.pl` nie zostało zmienione w Etapie 0.1.

Runbook: [deploy/2026-09-pne-growth-os-stage-0-1-deploy.md](./deploy/2026-09-pne-growth-os-stage-0-1-deploy.md).

Następny najmniejszy krok po 0.1 został wykonany jako Etap 0.3 (sekcja powyżej).

## Ostatnio (2026-09-28) — Edycja danych użytkownika pnedu.pl w ADM

Na karcie `/admin/pnedu-users/{id}` można zmienić imię, nazwisko, e-mail, datę i miejsce urodzenia (uprawnienie „Edycja użytkowników”). Zmiana e-maila zeruje weryfikację i aktualizuje rekordy uczestników; zamówienia FORM zostają przy starym adresie. Kanon: [PNEDU_USERS_ADMIN.md](./PNEDU_USERS_ADMIN.md).

## Ostatnio (2026-09-28) — JST/VAT + IDWew bez NIP odbiorcy

Przy roli JST / grupa VAT i typie IDWew payload iFirma ma tylko `IdentyfikatorWewnetrznyZNip`. NIP szkoły nie jest wymagany (KSeF FA(3): NIP lub IDWew). Kanon: [KSEF_FORM_ORDERS.md](./KSEF_FORM_ORDERS.md). Deploy: [2026-09-ksef-idwew-without-recipient-nip-deploy.md](./deploy/2026-09-ksef-idwew-without-recipient-nip-deploy.md).

## Ostatnio (2026-09-23) — Dopisanie do nagrania po szkoleniu

Ręczny przełącznik na edycji każdego szkolenia. Link `/dostep-do-szkolenia/{token}`: hasło jest na tym formularzu. Nowy adres dostaje od razu konto na pnedu.pl i wejście do panelu szkoleń. Istniejące konto: hasła nie zmieniamy, prosimy o zalogowanie. Kanon: [RECORDING_ENROLLMENT.md](./RECORDING_ENROLLMENT.md). Deploy: [2026-09-recording-enrollment-deploy.md](./deploy/2026-09-recording-enrollment-deploy.md).

## Ostatnio (2026-09-21) — Omnibus na szkoleniach zakończonych

Karty w sekcji „Szkolenia zakończone” na `/szkolenia-indywidualne` pokazują cenę i linię Omnibus przy aktywnej promocji (jak nadchodzące). Też: formularz V2, `pay-online`, lista wariantów na stronie kursu. Test: `ArchivedCourseOmnibusTest`. Kanon: [LEGAL_CHECKOUT.md](./LEGAL_CHECKOUT.md).

## Ostatnio (2026-09-20) — Oferta: checkbox „Ukryj po 2 minutach”

Domyślnie zaznaczony. ON = auto-ukrycie po 120 s; OFF = oferta do ręcznego Ukryj. Kolumna `live_offer_auto_hide`. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-20) — Oferta live: auto-ukrycie 2 min + fix backdrop

Oferta „Wyświetl uczestnikom” sama znika po **2 minutach** (serwer: `live_offer_enabled_at`; panel ADM i okienko na `/transmisja`). Ręczne ukrycie nadal działa od razu. Po schowaniu okienka usuwany jest zostający backdrop Bootstrap (przyciemniony, nieklikalny live). Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md). Migracja: `live_offer_enabled_at`.

## Ostatnio (2026-09-20) — Belka i obecność po powrocie na kartę

Poll Materiałów/Ankiety/Zaświadczenia **nie ginie** po długim byciu na innej karcie: nie zatrzymujemy go przy `hidden`, wznawiamy na visibility/pageshow/focus + watchdog. Okno „Teraz na live” = 180 s. Przy wygasłej sesji (401/419) jedno auto-odświeżenie. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-20) — Oferta live jako okienko Bootstrap

Zamiast złotej belki: wyśrodkowane modal z pełną grafiką, tematem, datą, prowadzącym, ceną/promocją, skróconym opisem oraz **Zamawiam szkolenie** → formularz + **Opis szkolenia** → pełny opis na stronie kursu. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-20) — Lista „Teraz na osadzonym live”

Panel nie zdejmuje osoby przy przełączeniu karty na ADM (`pagehide` / bfcache). Heartbeat leci od razu po wejściu; poll belki też odświeża `embed_last_seen_at`. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-20) — Imię i nazwisko na stronie zaświadczenia (pnedu)

`/dashboard/zaswiadczenia/{course}` pokazuje **Zaświadczenie dla: Imię Nazwisko** z rekordu uczestnika (formularz urodzenia, podgląd, „Trwa pobieranie…”). Kanon: [pnedu/docs/CERTIFICATES.md](../../pnedu/docs/CERTIFICATES.md).

## Ostatnio (2026-09-20) — Token ClickMeeting przy ręcznym dodaniu / usunięciu uczestnika

Gdy pokój CM jest na **tokeny**: dodanie z `/participants/create` od razu rejestruje osobę w ClickMeeting i zapisuje token (jak przycisk ClickMeeting). Usunięcie najpierw próbuje unieważnić token w CM; błąd API (404 / brak wydarzenia) nie blokuje usunięcia. Kanon: [FORM_ORDERS_PNEDU_PROVISION.md](./FORM_ORDERS_PNEDU_PROVISION.md).

## Ostatnio (2026-09-20) — Kopiuj linki na czat ClickMeeting

Panel `/courses/{id}/live`: gotowy tekst (materiały / ankieta / zaświadczenie / oferta) + **Kopiuj na czat**. API CM nie umie wysłać czatu — operator wkleja ręcznie. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-20) — Formularz wejścia gościa (imię, nazwisko, e-mail)

Na `/live/{token}` najpierw formularz (jak lobby ClickMeeting, plus nazwisko) zapisuje / aktualizuje `participants`, potem iframe. Belka gościa bez przycisku rejestracji. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Live bez logowania (gość, A+B)

Szkolenie **zamknięte** + osadzony pokój + CM „Dla wszystkich”: sekretny `/live/{token}` (formularz → iframe + belka: materiały / ankieta / oferta; bez zaświadczenia). Link w ADM (karta + panel live). Bez katalogu pnedu.pl i bez maila z ADM. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md), [CLICKMEETING_TRAININGS.md](./CLICKMEETING_TRAININGS.md).

## Ostatnio (2026-09-19) — Kto jest teraz na live + szybsza belka

Panel `/courses/{id}/live` pokazuje imię i e-mail osób z otwartym `/transmisja` (`embed_last_seen_at`, okno **180 s**). Przełączniki belki dochodzą u uczestnika w ok. 5 s; po powrocie na kartę bez F5 belka i obecność wznawiają się same. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Wersje 1.1 (ADM + pnedu.pl)

Po potwierdzeniu Waldemara: `pneadm/CHANGELOG.md` i `pnedu/CHANGELOG.md` mają **1.1** (belka live + oferta). Mail do adminów tylko po osobnym „tak”: `sail artisan changelog:notify-admins adm` oraz `… pnedu`. Kanon: [CHANGELOG_VERSIONING.md](./CHANGELOG_VERSIONING.md).

## Ostatnio (2026-09-19) — Rejestracja na belce live ukryta

**Rejestracja: lista obecności** nie wychodzi na `/transmisja`: uczestnik jest już zalogowany i na liście. W panelu ADM przełącznik zostaje, ale jest nieaktywny (wróci przy live bez konta pnedu). Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Pobierz zaświadczenie na belce live

Czwarty przełącznik na `/courses/{id}/live`: **Pobierz zaświadczenie**. Aktywny tylko gdy Status zaświadczeń = „Udostępnij pobieranie zaświadczeń (link na pnedu.pl)”. Uczestnik otwiera `/dashboard/zaswiadczenia/{id}`. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Przełączniki belki tylko przy gotowym zasobie

Na `/courses/{id}/live` włączniki listy obecności, materiałów i ankiety są nieaktywne, dopóki dany zasób jest na szkoleniu (token rejestracji / link materiałów / aktywna ankieta). PATCH nie zapisze flagi ON bez zasobu. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Oferta kolejnego szkolenia na transmisji

Na `/courses/{id}/live` wybierasz inne szkolenie i włączasz **Wyświetl uczestnikom**. Na `/transmisja` pojawia się wyśrodkowane okienko (pełna grafika, tytuł, termin, prowadzący, cena/promocja, skrócony opis, **Zamawiam szkolenie** → formularz, **Opis szkolenia** → strona kursu). Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Oferta kolejnego szkolenia na panelu live (tylko ADM)

Selector na `/courses/{id}/live` **nie przełącza panelu**. Służy do wyboru **innego** szkolenia (bieżące jest wyłączone z listy) i przycisku **Wyświetl uczestnikom** / **Ukryj ofertę**. Stan jest w bazie; na `/transmisja` jeszcze nic nie wychodzi. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md).

## Ostatnio (2026-09-19) — Selector szkolenia na panelu live + naprawa TomSelect w FORM

`GET /form-orders/courses/search` nadal zwraca tylko płatne `courses`, nie katalog nagranych kursów. Jeśli Vite nie wstawi `initCourseSelect`, strona ładuje `public/js/course-select-fallback.js`. Selector na panelu live **nie** skacze między panelami — służy do oferty (zob. punkt wyżej).

## Ostatnio (2026-09-19) — Belka zasobów na transmisji (etap 1)

Panel ADM `/courses/{id}/live`: trzy niezależne przełączniki (lista obecności, materiały, ankieta). Na `/transmisja` przyciski wchodzą i schodzą bez odświeżania (poll `meeting-status`). Klik = nowa karta + zejście z pełnego ekranu. Zamknięte CM i harmonogram godzin — poza zakresem. Kanon: [LIVE_EMBED_RESOURCE_BAR.md](./LIVE_EMBED_RESOURCE_BAR.md), [INSTRUCTOR_PORTAL.md](./INSTRUCTOR_PORTAL.md).

## Ostatnio (2026-09-19) — Ochrona baz przed migrate:fresh

`migrate:fresh` na devie skasowało `pneadm`, bo `--env=testing` bez `.env.testing` bierze `.env`. Na prod przy zwykłym `git pull` + `migrate --force` tego ryzyka nie ma. W kodzie jest blokada `fresh`/`wipe` na bazach innych niż `testing`. Kanon: [DATA_SAFETY.md](./DATA_SAFETY.md).

## Ostatnio (2026-09-19) — Nocny mysqldump na SeoHost

SeoHost i tak robi dzienne/tygodniowe/miesięczne kopie w Backup Managerze (i 60 dni przez BOK). Dodatkowo skrypt `prod-mysql-nightly-backup.sh` zrzuca SQL do `~/backups/mysql` (14 nocy). Cron w DirectAdmin trzeba dodać ręcznie. Kanon: [deploy/MYSQL_BACKUP.md](./deploy/MYSQL_BACKUP.md).

## Ostatnio (2026-09-19) — Typ dostępu ClickMeeting + szkolenia zamknięte

Na `/clickmeeting/trainings` jest kolumna **Dostęp CM**. Szkolenie z kategorią **Zamknięte** musi mieć w ClickMeeting **Dla wszystkich** (jeden link dla dyrektora). Gdy jest inaczej — ostrzeżenie na liście i na `/courses/{id}/edit`. Panel nie zmienia ustawień w CM; dopasowuje tylko snapshot `access_type` w tle. Wejście na `/transmisja` też czyta aktualny typ z API. Kanon: [CLICKMEETING_TRAININGS.md](./CLICKMEETING_TRAININGS.md).

## Ostatnio (2026-09-19) — Link rejestracji zaświadczenia w mailu do prowadzącego

Na `/courses/{id}` w **Prześlij linki prowadzącemu** pierwszy punkt to `Lista obecności / zaświadczenie`, gdy na edycji kursu jest włączona **Rejestracja zaświadczenia**. Bez okna od–do. Kanon: [CERTIFICATES.md](./CERTIFICATES.md).

## Ostatnio (2026-09-18) — Historia wersji w ADM

W menu, pod **Konto** (po linii), są `adm.pnedu.pl v 1.0` i `pnedu.pl v 1.0`. Przy każdej pozycji czerwone kółko z liczbą nieprzeczytanych punktów (stan w koncie). Klik otwiera historię i gasi kółko tej aplikacji. Mail do adminów/superadminów tylko przy nowym numerze, po decyzji Waldemara: `sail artisan changelog:notify-admins adm`. Kanon: [CHANGELOG_VERSIONING.md](./CHANGELOG_VERSIONING.md).

## Ostatnio (2026-09-18) — ClickMeeting → courses + sync linku

Na `/clickmeeting/trainings` widać, które wydarzenia mają już szkolenie w `courses` oraz datę startu z courses. Przy rozjeździe terminu z ClickMeeting jest ostrzeżenie (bez automatycznego nadpisywania daty). Przycisk **Aktualizuj link z ClickMeeting** (lista i edycja kursu, tylko przy rozjeździe `room_url` vs `meeting_link`) zapisuje aktualny `room_url` do szkolenia, dostępów uczestników i kalendarza Google. Wysyłka maili live/provision też odświeża link z API. Tytułu kursu nie ruszamy. Kanon: [CLICKMEETING_TRAININGS.md](./CLICKMEETING_TRAININGS.md).

## Ostatnio (2026-09-15) — Recovery płatności kursu online (tylko ADM)

Na `/form-orders/{id}` kursu online z nieopłaconą bramką jest przycisk **Wyślij mail recovery płatności**, tak jak przy szkoleniu. Mail ma tylko **Zapłać ponownie** (bez FV odroczonej). Brak rekordu w `online_payment_orders` nie blokuje podglądu ani wysyłki. Cron godzinowy nadal wysyła recovery wyłącznie dla szkoleń live. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md), [pnedu/docs/ONLINE_PAYMENT_ABANDONMENT.md](../pnedu/docs/ONLINE_PAYMENT_ABANDONMENT.md).

## Wcześniej (2026-09-15) — Prefiks nazwy na FV iFirma

Checkbox na `/form-orders/{id}` nadal jest, ale etykieta i `NazwaPelna` zależą od produktu: szkolenie `SZKOLENIE:`, kurs online `KURS:`, e-book (na później) `E-BOOK:`. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md), [IFIRMA_API.md](./IFIRMA_API.md).

## Wcześniej (2026-09-15) — Dashboard: kolumna Produkt

Na `/` tabela **Ostatnie zamówienia FORM** pokazuje nazwę z `form_orders.product_name` (szkolenie albo kurs online) pod kolumną **Produkt**. Debug eventów i „Aktywni teraz” też mówią „Produkt”; tytuł może dojść ze snapshotu, zamówienia albo ścieżki `/kursy/{slug}`. Lejek analityki nadal nie emituje osobnych eventów checkoutu kursu (to osobny etap). Kanon: [DASHBOARD_ORDERS.md](./DASHBOARD_ORDERS.md).

## Ostatnio (2026-11-18) — Podgląd e-maila przy Nadaj dostęp (kurs online)

Na karcie zamówienia produktowego **Nadaj dostęp** / **wszystkim** / **Prześlij dostęp ponownie** otwiera modal z podglądem (jak przy szkoleniach) + **Kopiuj treść**. Fulfillment maile → Mailpit pnedu `:8025`. Link „Ustaw hasło” bierze host z `APP_URL` pnedu. Deploy: [2026-11-product-order-access-email-deploy.md](./deploy/2026-11-product-order-access-email-deploy.md). Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Ostatnio (2026-11-18) — ADM: tworzenie/klon/edycja zamówienia produktowego

Na `/form-orders/create`, `?clone_from=` i `/form-orders/{id}/edit` jest wybór **Szkolenie (courses)** albo **Kurs online nagrany** (z wariantem ceny jak `?price=`). Zapis produktowy buduje `order_kind=product` + `order_items` + recipients pod **Nadaj dostęp**. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Wcześniej (2026-09-15) — Edycja zamówienia kursu online w ADM

`/form-orders/{id}/edit` dla zamówienia produktowego nie używa już wymaganego selectu szkoleń live (`courses`). Jest osobne pole **Kurs online** z wyszukiwarką katalogu `products`. Zapis nie wymaga `course_id`; zmiana produktu aktualizuje `order_items` i zostawia `form_orders.product_id = null`. Szkolenia live bez zmian. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Wcześniej (2026-09-15) — KSeF w tle + raporty automatów

Czerwony przycisk na `/form-orders/{id}` po zwykłym numerze FV od razu puszcza dalej. Wysyłka do KSeF i numer MF idą w kolejce. Badge na zamówieniu; dźwięk tylko gdy nadal jesteś na tej karcie. Dziennik: **Admin → Raporty automatów**. Cron przypomnień o wygaśnięciu zapisuje przebieg (widać go też na liście uczestników). Migracja `ops_runs` / `ops_run_items`. Kanon: [OPS_REPORTS.md](./OPS_REPORTS.md), [KSEF_FORM_ORDERS.md](./KSEF_FORM_ORDERS.md).

## Ostatnio (2026-09-14) — Kolejność katalogu /kursy

Na `/online-courses` przeciągasz kursy (albo strzałki). Ta kolejność idzie na `/kursy`. Publiczna lista najpierw pokazuje sprzedaż otwartą, potem wyłączoną. Karta bez sprzedaży ma wyszarzony, nieaktywny przycisk „Sprzedaż zamknięta”. Migracja `2026_09_14_090000_add_catalog_sort_order_to_online_courses`.

## Ostatnio (2026-09-13) — Bezpłatny zapis na kurs nagrany

Na ofercie, obok płatnego wariantu: **„Zapisz się bezpłatnie”**. Krótki formularz, od razu konto + dostęp + mail. Nie przez checkout 0 zł. Flaga w ADM: **Bezpłatny zapis publiczny**. Migracja `2026_09_13_234500_add_is_complimentary_to_product_prices`.

## Wcześniej (2026-09-13) — Skrócenie copy na checkoutcie kursów nagranych

Tylko treści i prezentacja: krótki akapit 14 dni (osoba/JDG), nowe brzmienie oświadczenia kursu (`2026-09-13-course-v1`, zakres nadal usługa + treści cyfrowe), gwarancja jako „zgłoszenie” z liczbą dni z oferty. Bez checkboxa regulaminu, bez zmiany przycisku, bez nowej wersji Regulaminu. Otwarte: kwalifikacja prawna kursu i pełne zasady gwarancji.

## Wcześniej (2026-09-13) — Przygotowanie prawne sprzedaży kursów nagranych

Lokalnie: okno 14 dni vs planowany start (nie „data w przyszłości”), zapis treści oświadczenia, PDF potwierdzenia, checkout i odstąpienie, art. 14 w mailu uczestnika, snapshot przedłużenia, cofnięcie przedłużenia bez kasowania innych praw. Regulamin 2026-09-08 bez zmian. Projekt nowej wersji nieopublikowany. **Kursy nie są gotowe do produkcji** — decyzje: [LEGAL_PRODUCT_LAUNCH_DECISIONS.md](./LEGAL_PRODUCT_LAUNCH_DECISIONS.md).

## Wcześniej (2026-09-13) — Katalog bez sprzedaży (archiwum)

W ADM: **Pokazuj w katalogu /kursy** i **Można kupić** osobno. Kurs archiwalny widać na pnedu.pl z komunikatem „Sprzedaż wyłączona”, bez checkoutu, bez sitemapy (`noindex`). Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Wcześniej (2026-09-13) — Oferta kursu przy istniejącym dostępie

Na `/kursy` i `/kursy/{slug}` zalogowany uczestnik (e-mail enrollmentu) widzi „Przejdź do kursu”, datę końca albo „Dostęp od”. Przy dostępie czasowym te same warianty służą do przedłużenia (okres od obecnej daty końca). Bezterminowy chowa cennik. Po wygaśnięciu zwykły zakup. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Wcześniej (2026-09-13) — Domyślne zaświadczenia w ustawieniach serii

Na `/courses/series/{id}/edit` można ustawić format numeracji i szablon zaświadczeń. Nowe szkolenia dodane do serii dostają te wartości (tylko gdy mają jeszcze domyślne `/PNE`). Historycznych nie ruszamy. Dla TIK migracja wstępnie ustawia `{nr}/{course_id}/{year}/TIK` i szablon 5. Kanon: [CERTIFICATES.md](./CERTIFICATES.md).

## Strategia produktowa — platform-first

Kanon: **[strategy/PNEDU_PLATFORM_FIRST.md](./strategy/PNEDU_PLATFORM_FIRST.md)** — uczestnik ma przechodzić przez pnedu.pl (konto, dashboard, embed), ClickMeeting jako silnik + fallback. Przy nowych funkcjach live/dostępu sprawdzaj zgodność z tym dokumentem.

## Ostatnio (2026-09-13) — Omnibus z historią cen i korektą ręczną

Najniższa cena z 30 dni przed obniżką liczy się z `price_offer_histories` (kursy nagrane i szkolenia), nie z pola „cena regularna”. ADM: wyłączenie / przywrócenie wpisu z powodem. Harmonogram: `omnibus:sync-prices` co godzinę. Migracja `2026_09_13_163000_create_price_offer_histories_table`. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Wcześniej (2026-09-13) — Promocja kursów nagranych jak przy szkoleniach

Na `/kursy`, ofercie i checkoutcie wariant z aktywną promocją i datą końcową pokazuje „Promocja trwa do” oraz linię Omnibus. W ADM jest przełącznik **Pokaż licznik do końca promocji**. Migracja `2026_09_13_160000_add_show_promotion_countdown_to_product_prices`.

## Wcześniej (2026-09-12) — Przedsprzedaż i 30 dni gwarancji satysfakcji

Kursy nagrane: data startu i notatka na wariancie ceny; gwarancja (domyślnie 30 dni) na ofercie. Zegar gwarancji od faktycznego startu dostępu. Zwrot tylko ręcznie (mail/telefon + ADM). Oświadczenie 14-dniowe nie pokazuje się przy przyszłej dacie startu. Dashboard blokuje lekcje do dnia startu. Migracja `2026_09_12_104200_add_presale_and_satisfaction_guarantee`. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md), [LEGAL_CHECKOUT.md](./LEGAL_CHECKOUT.md).

## Wcześniej (2026-09-12) — Sprzedaż nagranych kursów online

Wdrożono lokalnie w obu aplikacjach pełny flow: menu **Kursy**, katalog `/kursy`, oferta, checkout dla wielu uczestników, faktura odroczona, PayU, PayNow oraz generyczne snapshoty `order_items`. Status `paid` automatycznie tworzy/wykorzystuje konto pnedu i nadaje dostęp. W ADM na `/form-orders/{id}` operator nadaje i wycofuje dostęp per osoba albo wszystkim (jak przy szkoleniach, bez ClickMeeting). Edycja e-mailu uczestnika synchronizuje odbiorców produktu. Lista `/form-orders` rozpoznaje zamówienia produktowe po `order_fulfillments`. Podsumowanie `/zamowienia-kursow/{ident}` pokazuje numer ID, PDF i edycję jak przy szkoleniach. Na `/dashboard/kursy-online` uczestnik (tylko e-mail z zamówienia) widzi zablokowaną kartę do czasu nadania dostępu; przy nieopłaconej płatności online ma **Dokończ płatność** albo rezygnację. Rezygnacja kasuje tylko jego kartę.

Przed produkcją pozostają: przegląd prawny treści cyfrowych, pełny smoke obu bramek w sandboxie oraz deploy obu aplikacji zgodnie z runbookiem. Kanon: [PRODUCT_COMMERCE.md](./PRODUCT_COMMERCE.md).

## Wcześniej (2026-09-11) — Fundament sprzedaży produktów i kursów online

Dodano addytywny katalog `products` → `product_offers` → `product_prices` oraz zakładkę **Sprzedaż** przy kursach nagranych. Administrator może skonfigurować slug/SKU/SEO, PayU, PayNow, fakturę odroczoną i warianty ceny za uczestnika z dostępem na rok, dwa lata, bezterminowo lub do daty. Nie zmieniono sprzedaży `courses` ani semantyki `form_orders.product_id`.

## Ostatnio (2026-09-11) — Wielu uczestników w create/edit zamówienia ADM

Formularze `/form-orders/create` i `/form-orders/{id}/edit` mają dodawanie i edycję wielu uczestników (jak pnedu.pl). Cena × liczba osób, klon kopiuje całą listę. Deploy: tylko `pneadm` (`git pull`, cache widoków; bez migracji). Kanon: `docs/FORM_ORDERS_PARTICIPANTS.md`.

## Ostatnio (2026-09-10) — E-mail o przeniesieniu kursu online na pnedu.pl

Na liście dostępów (`/online-courses/{id}/enrollments`) można wysłać e-mail pojedynczo i zbiorczo: kurs jest już na pnedu.pl. Widać, do kogo i kiedy poszedł (kolumna + karta). Podczas wysyłki zbiorczej jest żywy pasek postępu i przycisk przerwania (batch Laravel). Zbiorczo tylko osoby z ważnym dostępem. Nie tworzy kont. Deploy: `pneadm` (+ `pnedu` fillable telefon/ID Publigo) + migracje `phone`/`legacy_publigo_user_id` i `online_course_enrollment_email_logs` + `queue:restart`. Kanon: [ONLINE-COURSES.md](./ONLINE-COURSES.md), [deploy/2026-09-online-course-platform-migration-email-deploy.md](./deploy/2026-09-online-course-platform-migration-email-deploy.md).

## Ostatnio (2026-09-10) — Import CSV dostępów kursów online (Publigo)

Na liście dostępów kursu online (`/online-courses/{id}/enrollments`) jest import CSV z eksportu nowoczesna-edukacja.pl. Zapisuje e-mail, imię/nazwisko (nazwisko może być puste), telefon, ID Publigo i datę wygaśnięcia z wiersza (albo bezterminowo). Duplikaty e-mail pomijane. Checkbox „Pomiń już wygasłe”. Bez tworzenia kont pnedu i bez maili. Deploy: `pneadm` + migracja `phone` / `legacy_publigo_user_id`. Kanon: [ONLINE-COURSES.md](./ONLINE-COURSES.md), [deploy/2026-09-online-course-publigo-csv-import-deploy.md](./deploy/2026-09-online-course-publigo-csv-import-deploy.md).

## Ostatnio (2026-09-09) — Aktywni teraz vs zgoda cookies

Po legalnym checkoutcie baner cookies zablokował też własny lejek, więc w „Aktywni teraz” zostawały głównie złożone zamówienia. Naprawa na `pnedu`: first-party eventy formularza i sesja `pne_analytics_sid` znów działają bez „Akceptuję analityczne”. Google Analytics / GTM nadal tylko po zgodzie. Deploy: tylko `pnedu` (`git pull`, `optimize:clear`, `view:cache`, `queue:restart`; bez migracji).

## Ostatnio (2026-09-08) — minimalny legalny checkout

Wdrożono jeden warunkowy checkbox tylko dla osoby prywatnej/JDG niezawodowej przy szkoleniu rozpoczynającym się w ciągu 14 dni, wersjonowanie Regulaminu i dowodu zamówienia, trwałe potwierdzenia PDF, informację art. 14 dla uczestnika, operacyjne listy Sendy i minimalną zgodę analityczną cookies.

Przed produkcją: przegląd treści przez prawnika, wdrożenie obu repozytoriów i migracji według `docs/deploy/2026-09-minimal-legal-checkout-deploy.md`, następnie smoke czterech formularzy i wiadomości Mailpit. Kanon: `docs/LEGAL_CHECKOUT.md`.

## Ostatnio (2026-09-07) — nieaktywne szkolenia na liście `/courses`

Wiersze z `is_active = 0` mają klasę `course-row-inactive`: szare tło, lewa krawędź, wyszarzony tekst, przyciemniona grafika. Badge **Nieaktywne** i przyciski akcji zostają kolorowe. Zakończone, ale aktywne szkolenia bez zmiany (`table-secondary`). Deploy: tylko `pneadm` (`git pull`, cache widoków; bez migracji). Kanon: `docs/FORM_ORDERS_PNEDU_PROVISION.md`.

## Ostatnio (2026-09-02) — ręczne zamknięcie zapisów na pełną edycję

Panel `pneadm`: edycja szkolenia ma sekcję **Zapisy publiczne na pnedu.pl** — ręczne zamknięcie zapisów, wskazanie kolejnej edycji i opcjonalny komunikat. Publiczny `pnedu`: stara strona kursu zostaje dostępna z banerem, a formularze nowych zapisów kierują na następną edycję z informacją. Edycja istniejącego zamówienia nadal działa. Kanon: `docs/COURSE_REGISTRATION_CLOSURE.md`.

Poza MVP: automatyczne zamykanie po limicie miejsc. Ustalona definicja zajętego miejsca na przyszłość: uczestnicy już dodani + aktywne zamówienia, bez starych porzuconych płatności online.

## Ostatnio (2026-08-23) — Artykuły / blog pnedu.pl

Wdrożono moduł `Artykuły` w panelu `pneadm`: CRUD, kolejność (`sort_order`), licznik wyświetleń (`view_count`, zgodny z analityką), SEO pól meta. Publiczny `pnedu`: `/blog`, schema `BlogPosting`, sitemap dynamiczna, `llms.txt`, udostępnianie. **SEO po audycie 2026-08-23:** naprawa sitemap 500, meta kursów (540/548, Akademia Dyrektora), schema `Course`, checklista GSC.

Kanon:
- `docs/ARTICLES.md` — panel admin, workflow redakcyjny, wytyczne SEO artykułów
- `pnedu/docs/BLOG_ARTICLES.md` — front publiczny
- `pnedu/SEO.md` — wytyczne SEO serwisu
- `pnedu/docs/GSC_CHECKLIST.md` — Search Console

Następny etap treści: komentarze z moderacją; strony-filarowe SEO; TTFB; plan 90 dni (2 artykuły/tydzień).

## Ostatnio (2026-08-22) — termin w mailach dostępu

Maile provision, live, nagrania: data/godzina startu + czas trwania w nawiasie (bez daty/godziny zakończenia). Helper: `App\Support\CourseAccessEmailSchedule`.

## Ostatnio (2026-08-21) — formularz „Ustaw hasło” zamiast „Resetowanie” po provision

Nowe konto z „Dodaj uczestnika do PNEDU”: mail nadal mówi o ustawieniu hasła; link idzie na `pnedu.pl/ustaw-haslo/…`. Formularz i komunikat po zapisie nie używają słowa „resetowanie”. Stare linki `/reset-password/…` dla osób, które się jeszcze nie logowały, też pokazują „Ustaw hasło”. Deploy: **pnedu + pneadm** (`git pull`, cache widoków; bez migracji). Kanon: `docs/FORM_ORDERS_PNEDU_PROVISION.md`.

## Ostatnio (2026-08-21) — `/courses`: U / Lejek po załadowaniu strony

Lista szkoleń renderuje się bez ciężkich agregacji `form_orders`. Czerwone U, żółte FV, kolumna Lejek i billing zamkniętych ładują się przez `GET /courses/index-stats` (live). Niebieskie/zielone badge uczestników zostają w pierwszym HTML. Kanon: `docs/FORM_ORDERS_PNEDU_PROVISION.md`, `docs/MARKETING.md`.

## Ostatnio (2026-08-17) — numer FV ≠ ID iFirma

Przy wystawianiu FV przez API iFirma pole `invoice_number` / input „Numer faktury” zapisuje wyłącznie `PelnyNumer` (np. `56/8/2026`). ID dokumentu idzie do `ifirma_invoice_id`, numer KSeF do `ksef_number`. Odśwież przy ID iFirma zamienia omyłkowe ID w polu numeru na `PelnyNumer`. Kanon: `docs/KSEF_FORM_ORDERS.md`.

## Ostatnio (2026-08-16) — wielu uczestników: podsumowanie, PDF, lista ADM

- Podsumowanie zamówienia + PDF: lista wszystkich uczestników; nagłówek PDF „ZAMÓWIENIE nr {id}”.
- Lista `/form-orders`: wszyscy uczestnicy; szczegóły: kolejność dodania; ciemniejszy przycisk „Dodaj wszystkich naraz”.

## Ostatnio (2026-08-16) — wielu uczestników na jednym zamówieniu

- Formularz legacy + V2: dodawanie uczestników (szkoła/firma, limit 50), przeliczanie kwoty, blokada tego samego e-maila.
- Online: brak edycji listy po bramce; odroczona FV: edycja do wystawienia FV.
- ADM: karty uczestników + provision per osoba / wszystkich; iFirma `Ilosc` = N.
- Kanon: `docs/FORM_ORDERS_PARTICIPANTS.md`.

## Ostatnio (2026-08-11) — link „ustaw hasło” ważny 2 miesiące

Domyślnie `PASSWORD_RESET_EXPIRE_MINUTES=86400` (pneadm + pnedu). Mail provision informuje o terminie i podaje `/forgot-password`. Na prod: ustawić `.env` i odświeżyć config cache. Kanon: `docs/FORM_ORDERS_PNEDU_PROVISION.md`.

## Ostatnio (2026-08-09) — nowy zestaw 16 awatarów „nauczycielskich”

Zregenerowano SVG (DiceBear, jawne opcje płci/fryzury); stare pliki w `public/images/avatars/_legacy_dicebear_2026_08/`.
Ustawienia: checkboxy włączonych awatarów; migracja mapuje stare klucze w `survey_testimonials`.

## Ostatnio (2026-08-09) — wybór awatarów rekomendacji w ustawieniach

`Ankiety → Ustawienia`: które SVG pokazywać w formularzu. Kolumna `enabled_avatar_presets`.

## Ostatnio (2026-08-09) — homepage: 6 losowych rekomendacji + „Pokaż więcej”

Na `/` w sekcji opinii: 6 losowych opublikowanych; przy `total > 6` przycisk dociąga kolejne partie (fragment).

## Ostatnio (2026-08-09) — limit wielokrotnego wypełnienia per ankieta

Flaga `allow_multiple_responses` na `course_survey_links` (+ sync do `surveys`). W **Ankiety → Ustawienia** tylko **domyślna** wartość przy tworzeniu. Runtime (pnedu) czyta flagę z linku.

## Ostatnio (2026-08-09) — osobne menu Ankiety w adm

W sidebarze: **Ankiety** (Podsumowanie, Lista, Szablony, Rekomendacje, Ustawienia). Usunięte ze Szkolenia / Dashboard / Ustawienia.

## Ostatnio (2026-08-08) — modal ankiet na liście `/courses`

Modal z listy szkoleń ma ten sam UX co karta szkolenia: kanał **Natywna / Zewnętrzna**, szablon, anonimowość.

## Ostatnio (2026-08-08) — rekomendacja po ankiecie (osobny krok)

Decyzja Waldemara: prośba o rekomendację **po** wysłaniu ankiety (nie w formularzu).

**Wdrożone lokalnie (pnedu):**

- po `POST /ankieta/{token}` → `/ankieta/{token}/rekomendacja` (sesja 2h),
- formularz rekomendacji + „Pomiń” → `/dziekujemy`,
- główny formularz bez bloku rekomendacji/awatarów,
- kanon: `docs/SURVEYS.md`.

## Ostatnio (2026-08-08) — MVP ankiet natywnych (wdrożone lokalnie)

Decyzje Waldemara: anonimowość per ankieta; edycja pytań w szablonie; auto/ręcznie w ustawieniach; Google nadal do wyboru; rekomendacje na homepage.

**Wdrożone lokalnie (pneadm + pnedu):**

- migracja `2026_08_08_160000_create_native_survey_foundation` (szablony, settings, testimonials, rozszerzenia linków/surveys),
- `Ustawienia → Ankiety`, `Szkolenia → Szablony ankiet`, `Szkolenia → Rekomendacje`,
- modal na karcie szkolenia: kanał native/external + anonimowość,
- formularz `pnedu.pl/ankieta/{token}` (zapis od razu do `survey_responses`),
- homepage opinie z `survey_testimonials` (moderacja w adm),
- awatary DiceBear Avataaars (self-hosted) + upload,
- Google Forms + import CSV bez zmian (równolegle).

Kanon: `docs/SURVEYS.md`. **Deploy prod:** migracja pneadm + kod obu aplikacji.

## Ostatnio (2026-08-08 wcześniej) — dokumentacja ankiet

- Uzupełniono kanon `docs/SURVEYS.md`, `SYSTEM_OVERVIEW`, `PROJECT_CONTEXT`.

## Ostatnio (2026-08-04) — lejek na `/courses`

- Decyzja: 🛒 / FV w kolumnie Lejek na liście szkoleń = **cała historia** zamówień szkolenia (wariant B).
- Wejścia i % CR nadal z ostatnich `MARKETING_FUNNEL_STATS_DAYS` dni.
- Kod: `CourseFunnelStatsService::statsForCourses(..., ordersAllTime: true)` z `CoursesController`.
- Docs: `MARKETING.md` sekcja 4.

## Cel Dokumentu

Dokument określa najbliższe kroki po utworzeniu dokumentacji. Ma chronić projekt przed chaotycznym wdrożeniem analityki i przypominać, że obecny etap dotyczy dokumentacji, nie kodu.

## Ankiety natywne — MVP lokalnie / backlog (2026-08-08)

Stan: **`docs/SURVEYS.md`**. MVP działa lokalnie; Google pozostaje opcją.

**Backlog po MVP:**

1. Deploy prod (migracja pneadm + kod pnedu/pneadm).
2. Job/cron: auto-tworzenie ankiety po końcu szkolenia (nie tylko auto-daty przy ręcznym dodaniu).
3. Edycja pytań już utworzonej instancji Survey (nie tylko szablonu).
4. Testy automatyczne + deduplikacja odpowiedzi.

## Pakiet Rozliczenia — ZAMKNIĘTY NA R3 (2026-06-26)

Decyzja Waldemara: **zamykamy pakiet rozliczeń na R3**. R4 odłożone do backlogu.

```text
R1   — agregaty rozliczeń           → produkcja GO
R2   — dashboard Analityka→Rozliczenia → produkcja GO
R2.1 — przycisk Przelicz rozliczenia  → produkcja GO (deploy 2026-06-26)
R3   — CSV AI-safe rozliczeń          → produkcja GO (deploy 2026-06-26)
R4   — submit_intent / alerty         → ODŁOŻONE (backlog)
```

- Deploy R2.1+R3 wykonany na produkcji (2026-06-26, HEAD `12f1298`, `optimize:clear`). Runbook: sekcja 13 w `docs/deploy/2026-06-R1-R2-revenue-production-deploy.md`.
- **Backlog R4** — `submit_intent` + alerty: odłożone do czasu zebrania stabilniejszej próby danych po R1–R3 i obserwacji rozliczeń. Uzasadnienie: alerty wymagają baseline'u i większej próby; `submit_intent` poprawi semantykę formularza, ale nie był potrzebny do zamknięcia pakietu Rozliczenia.
- **Rekomendowany tryb dalszej pracy:** przez kilka dni obserwować dane rozliczeń i porzuceń; nie uruchamiać alertów przed zebraniem stabilniejszej próby.
- **Następny aktywny temat:** monitoring danych po wdrożeniu R3 (bez startu R4).

## Lokalny dev na nowym komputerze (checklist)

Po sklonowaniu ostatniego commita:

- [x] Sieć `pne-network` i kontener `pneadm-mysql` (wspólny MySQL dla obu projektów),
- [x] Baza `pne_analytics` w `pneadm-mysql`,
- [x] Zmienne `DB_ANALYTICS_*` / `ANALYTICS_*` w `.env` obu projektów,
- [x] Migracje analityczne uruchomione tylko z `pneadm` (`sail artisan migrate`),
- [x] Testy `sail artisan test --filter=Analytics` w obu projektach,
- [ ] Ręczna weryfikacja panelu `/analytics/debug-events` po zalogowaniu jako admin,
- [ ] Worker kolejki `analytics` (opcjonalnie lokalnie): `sail artisan queue:work redis --queue=analytics`.

Szczegóły: `docs/analytics/TRACKING_IMPLEMENTATION_PLAN.md` → sekcja „Lokalna konfiguracja `pne_analytics` na nowym komputerze developerskim”.

## Oferty Szkoleń Bez Terminu — Wdrożone Lokalnie (2026-07-28/29)

Moduł ofert szkoleń bez ustalonego terminu. Szczegóły koncepcji, pól i mapowania: `docs/TRAINING_OFFERS.md`.

Zakres wdrożony lokalnie (do deploy prod):

**pneadm:**
- tabela `training_offers` w bazie `pneadm` (migracja `2026_07_28_193500`),
- `courses.training_offer_id` FK z `nullOnDelete` (migracja `2026_07_29_090000`),
- `training_offers.featured_on_homepage` do ręcznego wyróżniania ofert na stronie głównej (migracja `2026_07_29_133000`),
- CRUD ofert w `adm.pnedu.pl` pod `Szkolenia -> Oferty szkoleń`,
- ręczna kolejność na liście (`sort_order`): przeciąganie / strzałki, `POST /training-offers/reorder` (jak `/online-courses`),
- przycisk „Utwórz szkolenie z oferty" na podglądzie i liście ofert,
- formularz `courses/create` z prefill z oferty (tytuł, opis, zakres, instruktor, kategoria, notatki),
- kopiowanie grafiki oferty do `courses/images` przy zapisie szkolenia.

**pnedu:**
- publiczna lista `/szkolenia-rad-pedagogicznych`,
- sekcja wyróżnionych ofert na stronie głównej (maks. 3 oferty z `featured_on_homepage`),
- strona szczegółowa `/szkolenia-rad-pedagogicznych/{slug}` (sticky CTA na desktop, dolny pasek na mobile),
- ogólny formularz zapytania `/szkolenia-rad-pedagogicznych/zapytanie` (bez kontekstu oferty),
- formularz zapytania na stronie szczegółowej (z kontekstem oferty),
- oba formularze wysyłają `TrainingOfferInquiryMail`, bez zapisu w bazie,
- link `Szkolenia → Szkolenia rad pedagogicznych` w menu i stopce,
- wpisy w dynamicznym sitemap.

**Deploy prod wymaga:**
1. `pneadm`: `git pull` → `php artisan migrate --force` (3 migracje: `training_offers`, `training_offer_id`, `featured_on_homepage`)
2. `pnedu`: `git pull` (brak migracji po stronie pnedu)

Dalsze kroki:

Kanon kolejności, zanim powstanie kod spraw: [operations-os/README.md](./operations-os/README.md).

1. ~~Dodać zapis zapytań w bazie i panel obsługi zapytań w `pneadm`, jeśli będzie potrzebny.~~ **Wdrożone lokalnie** (sprawy szkoleń zamkniętych). Kanon: [operations-os/CURRENT.md](./operations-os/CURRENT.md).
2. ~~Dodać możliwość wyróżniania wybranych ofert na stronie głównej.~~ **Wdrożone lokalnie** (`featured_on_homepage`).
3. Dodać analitykę wejść i zapytań ofertowych.

## Wdrożone lokalnie (2026-07-13) — do deploy prod adm

| Temat | Commit(y) | Docs / runbook |
|-------|-----------|----------------|
| `participant_live_access` (tokeny CM per uczestnik) | `e7f4389` | `docs/FORM_ORDERS_PNEDU_PROVISION.md`, `docs/deploy/2026-07-participant-live-access-and-tests.md` |
| KSeF dwufazowy + podgląd etapów po sukcesie | `9ef8045`, `97518ff` | `docs/KSEF_FORM_ORDERS.md` |
| KSeF Podmiot3 ETAP 1–3 w adm (`PodmiotyDodatkowe`, role 1/8/9, przyciski iFirma) | wdrożone lokalnie / prod wg deploy | `docs/KSEF_FORM_ORDERS.md` (status + proponowany kolejny krok) |
| Pełny `sail test` na zielono (510 passed) | `8963e23` | `docs/TESTING.md` |
| Windykacja MVP (sprawy, działania, kontakty, VIP, skróty, Poprzednia/Następna) | lokalnie → do deploy | `docs/WINDYKACJA.md`, `docs/deploy/2026-07-windykacja-mvp-deploy.md` |
| `form_orders.ifirma_invoice_id` (wewnętrzny ID iFirma obok FV i KSeF) | lokalnie → do deploy | `docs/KSEF_FORM_ORDERS.md`, `docs/deploy/2026-07-ifirma-invoice-id-deploy.md` |
| Sync statusu płatności iFirma → Windykacja (odczyt) | lokalnie → do deploy | `docs/WINDYKACJA.md`, `docs/deploy/2026-07-ifirma-payment-status-sync-deploy.md` |
| Import CSV mBank → Windykacja (MVP, lokalna akceptacja) | lokalnie → do deploy | `docs/WINDYKACJA.md`, `docs/deploy/2026-08-mbank-csv-import-deploy.md` |

**Prod adm — checklist:** `git pull` → `php artisan migrate --force` → `participants:cleanup-live-access --dry-run` → smoke provision + CM z listy uczestników.

**Backlog (uzgodnione, nie wdrożone):** wysyłka maili z linkiem live z listy uczestników (hurt/indywidualnie).

**Windykacja — kolejne etapy:** ~~synchronizacja statusów faktur z iFirma (odczyt)~~ **wdrożone lokalnie**; ~~import CSV mBank + ręczne dopasowania~~ **wdrożone lokalnie**; ~~opcjonalna rejestracja wpłat w iFirma po potwierdzeniu~~ **wdrożone lokalnie** (modal przy akceptacji, zgodna kwota); dalej: dopracowanie sugestii (nazwa/bulk), dyskretne ograniczenia płatności odroczonej w publicznym formularzu dla wysokiego ryzyka.

**KSeF / iFirma Podmiot3:** ETAP 1–3 wdrożone w **adm** (metadane + przyciski + `PodmiotyDodatkowe`). Publiczny formularz pnedu.pl — bez zmian. Kolejny krok: smoke test ścieżki fioletowej/czerwonej, potem decyzja ETAP 4.1 (A IdWew / B nowa rola / C tylko procedura / D pnedu później) — szczegóły w `docs/KSEF_FORM_ORDERS.md` sekcja „Proponowany kolejny krok operacyjny”.

## Najbliższe 10 Kroków

1. Otworzyć `adm.pnedu.pl -> Analityka -> Lejek sprzedaży` i zweryfikować dane po `analytics:aggregate-daily`.
2. Porównać nowe agregaty ze starymi `course_page_stats_daily` / `marketing_campaign_stats_daily` (tylko odczyt).
3. ~~Zaplanować cron produkcyjny dla `analytics:aggregate-daily` (np. 02:15 Europe/Warsaw).~~ **ZROBIONE** — wdrożony jako zwykły cron z `flock` w `pneadm` (02:15 czasu serwera = Europe/Warsaw; serwer działa w Europe/Warsaw, a komenda i tak liczy datę w tej strefie). NIE użyto Laravel Scheduler, bo pneadm nie ma `schedule:run`, a jego włączenie zdublowałoby worker kolejki. Catch-up i kontrola: `docs/deploy/2026-06-analytics-production-deploy.md` sekcja 8.6.
4. Wpisać produkcyjne hasło `pne_analytics` wyłącznie w `.env` produkcji obu aplikacji.
5. Po konfiguracji produkcji zrotować ujawnione w rozmowie hasło do bazy analitycznej.
6. Zweryfikować connection `analytics`, worker kolejki `analytics`, dashboard i panel debug na produkcji.
7. Przetestować filtry dashboardu (daty, kampania, kurs, landing target) na realnych danych.
8. ~~Taksonomia formularza v2 — Etap 2F (`traffic_channel` / atrybucja) wdrożony.~~ **ZROBIONE prod 2026-07-09** (`pnedu` `bc6deca`). **B4+ agregaty lejka** — **ZROBIONE prod** (`pneadm` `cb4d732`). Następny krok: obserwacja jakości danych od 09.07 (nie backfill historyczny atrybucji).
9. Rozważyć progi alertów dashboardu po pierwszych tygodniach obserwacji.
10. Skonsultować z ChatGPT kolejny etap (płatności, JS, porzucenia) po akceptacji właściciela.

## Następny Etap

Etap 0 został wdrożony lokalnie. Kolejnym krokiem jest konfiguracja produkcyjna i przygotowanie Etapu 1.

Etap 0:

- status: wdrożony lokalnie,
- connection `analytics` w obu projektach: wykonane,
- `.env.example` w obu projektach: wykonane,
- lokalna baza `pne_analytics` w MySQL `pneadm-mysql`: wykonane,
- migracje MVP w projekcie `pneadm`: wykonane lokalnie,
- modele analityczne: wykonane,
- enumy/stałe: wykonane,
- `AnalyticsPayloadSanitizer`: wykonane,
- `AnalyticsModeResolver`: wykonane,
- `AnalyticsService`: wykonane,
- `StoreAnalyticsEventJob`: wykonane,
- konfiguracja Redis queue `analytics`: wykonane,
- testy połączenia, sanitizera, mode resolvera i fail-silent: wykonane.

Etap 1:

- backend tracking krótkich linków: wdrożone w 1A,
- UTM: wdrożone w 1A,
- opis szkolenia: wdrożone w 1A,
- wejście w formularz: wdrożone w 1A,
- techniczny panel debug eventów w `adm.pnedu.pl`: wdrożone w 1A-Debug,
- submit: wdrożone w 1B-1,
- walidacja: wdrożone w 1B-1,
- tworzenie zamówienia: wdrożone w 1B-2 (`form_order_created`, deferred i online),
- agregaty dzienne: wdrożone w 1C (`analytics:aggregate-daily` w `adm.pnedu.pl`),
- dashboard lejka sprzedaży: wdrożony w 1D (`/analytics/sales-funnel`),
- wybór płatności: wdrożono w 2A-1 (`online_payment_selected`, `deferred_invoice_selected`),
- utworzenie zamówienia płatności online: wdrożono w 2A-2 (`payment_order_created`),
- status płatności: wdrożono w 2B-1 (`payment_status_changed`; webhook + return sync PayU/PayNow),
- zafakturowanie: wdrożono w 2C-1 (`invoice_created`; observer `FormOrderObserver` w `pneadm`, przejście invoice_number empty→present),
- taksonomia formularza v2: wdrożono pierwszy fundament (`AnalyticsEventContract`, `form_session_id`, endpoint JS akceptuje nowe eventy),
- agregaty/dashboard płatności i faktur: nie wdrożono.

### Decyzja terminologiczna: `invoice_number` = zafakturowane, nie opłacone (ADR-005) — ZAAKCEPTOWANA

Status: zaakceptowana (właściciel + ChatGPT, 2026-06-25). Dokumentacja, bez zmian kodu.

- `form_orders.invoice_number` (niepuste, ≠ `''`, ≠ `'0'`) oznacza **zafakturowane / rozliczone operacyjnie**, NIE fizyczny wpływ przelewu.
- Online: źródło prawdy o opłaceniu = bramka (`payment_status_changed: paid` → `online_paid`).
- Odroczone: rozliczenie operacyjne = pierwsze pojawienie się `invoice_number` (przyszły `deferred_invoiced` / event `invoice_created`).
- Metryka łączna: `settled_orders_total = online_paid + deferred_invoiced`.
- Docelowe 3 metryki zamówień: `online_paid`, `deferred_invoiced`, `settled_orders_total` („Opłacone online", „Zafakturowane odroczone", „Rozliczone łącznie").
- Docelowe 4 metryki przychodu: `ordered_revenue_gross`, `online_paid_revenue_gross`, `deferred_invoiced_revenue_gross`, `settled_revenue_gross`.
- Wykrywanie odroczonych po `payment_mode` / `order_flow` (NIE po braku `OnlinePaymentOrder`).
- Edge case: online z późniejszą fakturą NIE liczone podwójnie (faktura = znacznik księgowy).
- Alias `orders_paid` w `CourseFunnelStatsService` zostaje dla kompatybilności (bez refaktoryzacji teraz); w nowych metrykach używamy `orders_invoiced` / `deferred_invoiced`.
- Poza zakresem (osobne przyszłe eventy): rekonsyliacja przelewów (`bank_payment_confirmed`), korekty/anulowanie faktur, zwroty, chargebacki, częściowe płatności, zaliczki, wiele faktur, KSeF. Szczegóły: `docs/decisions/ADR-005-invoice-number-means-invoiced-not-paid.md`.

## Decyzje Właściciela Do Podjęcia

- Czy produkcyjna baza `srv66127_pne_analytics` jest docelową nazwą na stałe?
- Czy po ujawnieniu hasła w rozmowie zostanie ono zrotowane przed końcowym uruchomieniem produkcyjnym?
- Czy lokalna baza ma nazywać się `pne_analytics`, a nie `pne_analytics_dev`?
- Jaka ma być retencja raw eventów? Rekomendacja: 180 dni.
- Jaka ma być retencja sesji formularza? Rekomendacja: 365 dni.
- Jaka ma być retencja agregatów? Rekomendacja: minimum 3 lata albo bezterminowo.
- Jaka ma być retencja eksportów AI-safe? Rekomendacja: 180-365 dni.
- Czy raw eventy mają być backupowane tak samo długo jak agregaty?
- Czy tracking własny wymaga zmian w polityce cookies?
- Czy domyślny tryb dla płatnych szkoleń to `standard`? Rekomendacja: tak.
- Czy strategiczne kampanie sprzedażowe mają mieć `full`? Rekomendacja: tak.
- Czy bezpłatne webinary dyrektorskie mają mieć `standard` czy `full`?
- Czy masowe webinary TIK mają mieć zawsze `aggregate_only`? Rekomendacja: tak.
- Czy eksporty AI-safe mają być dostępne tylko dla właściciela/admina? Rekomendacja: tak.
- Czy AI-doradca ma być dostępny tylko w `adm.pnedu.pl` dla administratorów?
- Czy łączenie zapisanych profili fakturowych z e-mailem wymaga dodatkowej zgody i analizy prawnej? Rekomendacja: tak.

## Czego Nie Robimy Na Razie

Na tym etapie nie robimy:

- endpointów,
- zmian w `.env`,
- zmian w formularzu zamówienia,
- zmian w płatnościach,
- zmian w fakturach,
- zmian w KSeF,
- zmian w iFirma,
- wdrożenia AI,
- publicznego asystenta,
- automatycznego odzyskiwania porzuconych formularzy,
- testów A/B w produkcji.

Uwaga: migracja MVP, modele analityczne i klasy bazowe zostały utworzone w Etapie 0. Powyższe ograniczenie dotyczy teraz Etapu 1 i oznacza: nie tworzyć nowych migracji ani modeli poza uzasadnioną korektą fundamentu bez osobnej decyzji.

## Rekomendowany Prompt Do ChatGPT Do Konsultacji

Ten prompt służy do konsultacji kolejnego etapu z ChatGPT na `https://chatgpt.com/`:

```text
Etap 0–1D analityki PNEdu zostały wdrożone lokalnie w Cursorze.

Wdrożono m.in.:
- backend eventy w pnedu.pl (1A, 1B),
- panel debug eventów,
- agregaty dzienne analytics:aggregate-daily (1C),
- dashboard Lejek sprzedaży /analytics/sales-funnel (1D).

Nie wdrożono jeszcze:
- eventów płatności i faktur,
- JS trackingu, porzuceń, A/B,
- AI, eksportów AI-safe.

Przygotuj plan Etapu 2: eventy płatności (payment_order_created, payment_status_changed)
albo rozbudowy agregacji landing_target per kampania.
```

## Zadanie Implementacyjne Dla Cursora

Kolejne zadanie po akceptacji właściciela:

```text
Na podstawie dokumentacji w docs/ wdroż eventy płatności analityki PNEdu (Etap 2):
payment_order_created, payment_status_changed. Nie wdrażaj faktur, JS, A/B, AI.
Zachowaj fail-silent i RODO. Wszystkie komendy Laravel/PHP uruchamiaj przez sail.
```

## Status Implementacji Etapu 0/1

Etap 0 jest wdrożony lokalnie i opisany w:

- `docs/analytics/TRACKING_IMPLEMENTATION_PLAN.md`,
- `docs/analytics/DATABASE_SCHEMA_PLAN.md`,
- `docs/analytics/ANALYTICS_ROADMAP.md`.

Najważniejsze ustalenia:

- connection w kodzie ma nazywać się `analytics`,
- baza dev ma być dostępna dla obu projektów,
- produkcyjne dane dostępowe nie trafiają do repozytorium,
- migracje MVP powstają w projekcie `pneadm`,
- brak FK do `pneadm`,
- pierwsza implementacja nie dotyka procesów sprzedaży,
- backend eventy są dopiero Etapem 1.

## Decyzje Nadal Wymagające Potwierdzenia

- retencja raw eventów,
- retencja sesji formularza,
- retencja agregatów,
- retencja eksportów AI-safe,
- domyślne tryby analityki,
- backup raw eventów,
- aktualizacja polityki cookies,
- zakres dostępu do eksportów AI-safe,
- analiza prawna profili fakturowych powiązanych z e-mailem.
- czy Etap 1A wdrażać jako pierwszy osobny commit,
- nazwa cookie dla `analytics_session_id`, rekomendacja `pne_analytics_sid`,
- czas życia `analytics_session_id`, rekomendacja 7-30 dni,
- sposób utrzymania `order_form_session_id`, rekomendacja 24h cookie/session per kurs,
- czy przy `ANALYTICS_ENABLED=false` tworzyć cookie sesji analitycznej; rekomendacja: nie.

## Zasady Aktualizacji Dokumentacji

Po każdym większym etapie należy zaktualizować:

- `docs/analytics/ANALYTICS_ROADMAP.md`,
- `docs/analytics/DATABASE_SCHEMA_PLAN.md`,
- `docs/analytics/TRACKING_IMPLEMENTATION_PLAN.md`,
- odpowiednie ADR-y,
- `docs/NEXT_STEPS.md`.

Po każdej decyzji właściciela należy:

- zmienić status w ADR,
- dopisać datę decyzji,
- opisać konsekwencje.

Po każdej implementacji należy:

- dopisać realne klasy i pliki,
- dopisać realne trasy,
- dopisać realne komendy,
- dopisać testy,
- oznaczyć rozbieżności między planem i kodem.

## Panel Ustawień Analityki — Runtime Override (wdrożone 2026-06-25)

- Wdrożono panel `Analityka -> Ustawienia` (`/analytics/settings`) — podgląd i zmiana trybu analityki.
- Wdrożono runtime override z bazy `pneadm` (tabela `analytics_settings`), wspólny dla `pneadm` i `pnedu`.
- `.env ANALYTICS_ENABLED=false` pozostaje **hard kill switch** (priorytet absolutny nad override).
- `sample_rate` na tym etapie jest **tylko podglądowe** (bez edycji).
- Stare `Ustawienia -> Analityka` przemianowane na `Ustawienia -> GA i lejek (cookie)`.
- Dodano baner ostrzegawczy stanu analityki w panelach `Analityka` (sales-funnel, debug-events, ustawienia):
  pokazuje `off` i hard kill switch (czerwony) oraz `aggregate_only`/`light` (żółty); brak dla `standard`/`full`.
  Panel nadal nie odpytuje `pnedu` (brak health endpointu) — `pnedu` może mieć własny `.env` hard kill switch.
- Uwaga dev: testy używają osobnej bazy `testing`. Nową migrację trzeba zastosować także tam, np.:
  `DB_DATABASE=testing php artisan migrate --path=database/migrations/2026_06_25_120000_create_analytics_settings_table.php` (wewnątrz kontenera Sail).

## Etap B — JS Tracking Formularza (B1 + B1a + B2 zacommitowane i pushed, 2026-06-25)

- **B1** — backendowy endpoint `POST /analytics/client-events` w `pnedu` (`6b32a4d`): batch ≤20 eventów, payload ≤10 KB, rate limit 60/min/IP, **fail-silent `204`**, 4 eventy MVP (`order_form_started`, `order_form_section_interacted`, `order_form_cta_clicked`, `order_form_submit_clicked`), whitelisty wartości (`section_key`/`cta_key`/`trigger`), tryby (standard = pełne MVP). CSRF-exempt dla wsparcia `navigator.sendBeacon`. Zero PII.
- **B1a — hardening** (w tym samym commicie `6b32a4d`):
  - dodano **same-origin guard** (porównanie po HOŚCIE z `Origin`/`Referer`; obcy host → `204` bez zapisu; oba puste → best-effort; nigdy `403`; bez logowania URL-i); CSRF-exempt **zostaje**;
  - klientowski `event_uuid` jest **tylko seedem deduplikacji**; finalny `event_uuid` generowany/namespacowany po stronie serwera (deterministyczny UUIDv5: `client_js|order_form_session_id|event_name|client_event_uuid`, mieści się w `char(36)`);
  - batch większy niż limit jest **ucinany do limitu** (best-effort, nie odrzucamy całości);
  - **whitelisty bez zmian** po audycie realnego formularza (`invoice` zostaje, NIE dodano `invoice_data`);
  - **porzucenia nadal poza zakresem** B1/B1a (planowane jako agregacja po 24 h w B3).
- **B2 — JS collector na formularzu** (`pnedu` `bdc74ca`, **zacommitowane i wypchnięte**):
  - inline, fail-silent collector ładowany **tylko** na stronie formularza zamówienia (layout nie używa `@vite`; styl projektu = inline + CDN + `@stack('scripts')`);
  - wysyła 4 eventy MVP do `POST /analytics/client-events`; sekcje/CTA przez `data-analytics-section`/`data-analytics-cta` (whitelista); zero wartości pól, zero PII w configu;
  - batch ≤20, debounce ~3 s, flush `submit`/`visibilitychange`/`pagehide` (`sendBeacon` + `fetch keepalive`); klientowski `event_uuid` = seed (UUIDv5 po stronie serwera);
  - **nie blokuje formularza** w żadnym scenariuszu (brak `preventDefault`); gdy hard kill switch — collector nie jest renderowany;
  - pliki: `resources/views/courses/partials/order-form-client-tracking.blade.php`, zmiany w `resources/views/courses/order-form.blade.php`, test `tests/Feature/AnalyticsOrderFormClientTrackingStageB2Test.php`.
- **Deploy produkcyjny B2:** **GO** (decyzja Waldemara 2026-06-25). Instrukcja: `docs/deploy/2026-06-analytics-production-deploy.md` sekcje 7.2, 7.3, 9.1. `pnedu`: `git pull` + `npm ci` + `npm run build` + cache + `queue:restart`. `pneadm`: `git pull` + cache (dokumentacja + linki w sales-funnel `60acc21`).
- Testy: `--filter=Analytics` → **110 passed** (pnedu), **98 passed** (pneadm); sanity formularza → **15 passed**; `npm run build` → OK.
- **B3 — agregacja porzuceń (wdrożone produkcyjnie 2026-06-25, `pneadm` `b0b4535`):** zakres **kurs + kampania**. Komenda `analytics:aggregate-abandonments`, domyślnie 2 dni wstecz. Klasyfikacja po `order_form_session_id`; kampania **first-touch**; bez PII. Catch-up prod 2026-06-25: 9 wierszy kursów, 6 kampanii. Cron 03:15 Europe/Warsaw.
- **B4 — dashboard porzuceń:** ✅ wdrożone produkcyjnie (`pneadm` `a6ee852`, 2026-06-26). Read-only, czyta wyłącznie agregaty B3, nie skanuje `analytics_events`; dane per kurs i per kampania; `lag=2`; first-event/first-touch attribution; brak PII. Route `analytics.form-abandonments.index`, menu `Analityka → Porzucenia formularza`.
- **B5 — CSV AI-safe export:** ✅ wdrożone produkcyjnie (`pneadm` `cb8046a`, 2026-06-26). Eksport CSV per kurs i per kampania, agregaty B3/B4, bez raw eventów/sesji/PII; przyciski w UI zachowują filtry.
- **B6 — wykres trendu dziennego + dzienny CSV:** ✅ wdrożone produkcyjnie (`pneadm` `5a2e2b5`, 2026-06-26).
- **Przycisk „Przelicz porzucenia”:** ✅ wdrożone produkcyjnie (`pneadm` `69d6e83`, 2026-06-26).
- **Predefiniowane zakresy dat (oba dashboardy):** ✅ wdrożone produkcyjnie (`pneadm` `9f9fd23`, 2026-06-26).
- **Healthcheck `analytics:abandonment-healthcheck`:** ✅ wdrożone produkcyjnie (`pneadm` `6608791`, 2026-06-26).
- **Porównanie okres-do-okresu (oba dashboardy):** ✅ wdrożone produkcyjnie (`pneadm` `5526e96`, 2026-06-26). Delty KPI vs poprzedni okres o tej samej długości.

## Form v2 + 2F + B4+ — wdrożone produkcyjnie (2026-07-09)

Runbook: [`docs/deploy/2026-07-B4-order-form-funnel-production-deploy.md`](deploy/2026-07-B4-order-form-funnel-production-deploy.md).

### pnedu (`bc6deca`)

- Form v2 eventy (`form_visible`, `form_first_interaction`, …), GUS tracking (`GusAnalyticsTracker`).
- **2F:** `TrafficChannelClassifier`, `OrderFormAttributionService`, zapis do `order_form_attributions` (connection `analytics`).
- Tracking JS = inline Blade — **npm nie wymagany** na prod do analityki formularza.
- Deploy prod: `git pull` + cache + `queue:restart` (wykonane).

### pneadm (`5d08134` … `cb4d732`)

- **B4+:** 5 tabel dziennych, `analytics:aggregate-order-forms`, dashboard `analytics.order-form-funnels.index`, CSV, healthcheck.
- Migracje + hotfix `tracking_schema_version` (`c18bb0a`).
- `pre_attribution_historical` dla dni przed `2026-07-09` (`7acdb69`).
- Dashboard `/`: fix pollingu po usunięciu zamówienia (`33ab603`); „Aktywni teraz” — UTM/direct w Wejściu (`cb4d732`).
- **B3 abandonments bez zmian** (osobna komenda i tabele).
- Testy lokalne przed push: `AnalyticsOrderFormFunnel*` — 25 passed.

### Produkcja — wykonane

- Backfill B4: `--from=2026-06-25 --to=2026-07-08` (14 dni; pierwszy **dzień lejka B1/B2** = 2026-06-25; **schema v2** od 2026-07-09).
- Backfill B3/R1: `--from=2026-06-20 --to=2026-07-08` (19 dni).
- Cron **03:45** `analytics:aggregate-order-forms` — OK.

### Obserwacja po wdrożeniu (nie blokery)

- Healthcheck na dniach **przed 09.07** — `pre_attribution_historical` / niski score: **oczekiwane**.
- Od **09.07** oczekuj rosnącej `attribution_coverage` i kanałów w dashboardzie B4.
- **09.07** = `warmup_or_deploy_window` (dzień deployu 2F) — nie traktuj 80% `orders_without_attribution` jako błąd kodu.
- **Pełna ocena:** `2026-07-10` po cronie `2026-07-12 03:45`.

### Dokumentacja

- Spec: `docs/analytics/STAGE_B4_ORDER_FORM_FUNNEL_AGGREGATES.md`
- Deploy: `docs/deploy/2026-07-B4-order-form-funnel-production-deploy.md`

## Form v2 + B4+ agregaty lejka (2026-07-09, lokalnie) — ARCHIWUM

> Sekcja zastąpiona przez „wdrożone produkcyjnie” powyżej. Zachowana dla historii PRzed prod.

- **2F traffic_channel / atrybucja (`pnedu`):** `TrafficChannelClassifier`, `OrderFormAttributionService`, tabela `order_form_attributions`, touch model, `conversion_reporting_channel`. Testy: 25 passed.
- **B4+ agregaty lejka (`pneadm`):** 5 tabel dziennych na `pne_analytics`, komenda `analytics:aggregate-order-forms`, dashboard `analytics.order-form-funnels.index`, CSV AI-safe. **B3 abandonments bez zmian.** Testy: `AnalyticsOrderFormFunnelAggregationTest` — 20 passed.

## Walidacja produkcyjna B2/B3 (2026-06-26)

- **Komenda `analytics:abandonment-healthcheck`** (read-only): sprawdza dopływ eventów lejka (w tym JS z B2), spójność kubełków B3 (`sessions_total == suma kubełków`, FAILURE gdy różnica ≠ 0) oraz kształt lejka + „ciemną strefę”. Opcje `--days` (domyślnie 7) lub `--from/--to`. Nic nie zapisuje.
- **Wynik walidacji na kopii produkcji (25–26.06):**
  - B3 spójność: ✅ `sesje=38 = kubełki=38, różnica=0`.
  - Backend spójny: `proba=7 = zamówienia=7`, `viewed=41`.
  - JS (B2) z 25.06 niski (`start=1–3`, `klik_submit=0`) — **oczekiwane**, bo B2 wdrożono 25.06; sesje sprzed wdrożenia wpadają do `viewed_not_started` (73,7%). 26.06 (po B2) `start=2`/`viewed=3` → JS działa.
  - **Do potwierdzenia za kilka dni** na danych czysto po-B2: czy `submit_clicked` zaczyna się pojawiać na realnym ruchu.
- **Wynik healthcheck na produkcji (26.06, `--days=14`):**
  - B3 spójność: ✅ 25.06 `38=38`, 26.06 `58=58`.
  - `submit_clicked=2` na 26.06 — end-to-end JS↔BE działa post-B2.
  - Prod HEAD: `5526e96` (potwierdzone `git log -1` na srv66127@h30).
- Użycie na produkcji: `php artisan analytics:abandonment-healthcheck --days=14`.

## Etap B — zamknięty (2026-06-26)

Cały Etap B (B1–B6 + recompute + presety + healthcheck + porównanie okresów) jest **wdrożony produkcyjnie**. Prod `pneadm` HEAD: `5526e96`.

**Następne etapy (do decyzji właściciela, poza obecnym wdrożeniem):**
- progi alertów na dashboardach (po kilku tygodniach obserwacji),
- ~~agregaty rozliczeń płatności (online paid + invoiced)~~ **R1 WDROŻONE lokalnie (2026-06-26)** — `analytics:aggregate-revenue` + tabele `analytics_daily_*_revenue_stats`.
- ~~dashboard Rozliczenia~~ **R2 WDROŻONE lokalnie (2026-06-26)** — `Analityka → Rozliczenia` (`/analytics/revenue`). Po deployu R1+R2: migracja, backfill partiami miesięcznymi (od najstarszego eventu do wczoraj), cron 03:30. Następne: **R3** CSV AI-safe, **R4** `submit_intent`/alerty.
- pakiet AI-safe „kopiuj do ChatGPT”,
- re-walidacja healthcheck za 3–5 dni na czystych danych post-B2.

## Do Aktualizacji Po Wdrożeniu

- Odhaczyć wykonane kroki.
- Dopisać decyzje właściciela.
- Dopisać linki do wdrożonych migracji i klas.
- Dopisać rekomendację kolejnego etapu po Etapie 1.
