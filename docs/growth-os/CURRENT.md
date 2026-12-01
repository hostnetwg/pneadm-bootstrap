# PNE Growth OS — Current State

Last updated: 2026-10-06 CEST<br>
Branch: main<br>
Commit: eb98db2<br>
Stage: v0.2 — Asystent planowania kierunku, szkice AI materiałów, generator obrazu, historia wersji, Sendy PNE, forma zwrotu Ty/Państwo, ustawienia modelu/reasoning, eksport PDF scenariusza do ChatGPT.com<br>
Current blocker: none (produkcja: migracje v0.1 `Ran`, `/growth` działa — [runbook](../deploy/2026-09-pne-growth-os-stage-0-1-deploy.md); DEC-050 wymaga migracji `registration_url` / `youtube_live_url`; DEC-051 wymaga migracji `address_form`; DEC-052 wymaga migracji `growth_ai_settings`)

## 1. Cel projektu

PNE Growth OS / PNE Rozwój to moduł w `adm.pnedu.pl`, który ma prowadzić właściciela krok po kroku przez planowanie i przygotowanie działań rozwojowych PNE: webinarów, treści, kampanii eksperckich, relacji i przyszłej analityki.

## Current UX snapshot

- Entry point: **PNE Rozwój → Zaplanuj webinar**.
- Main workspace: **Projekt webinaru**.
- Primary UX principle: zawsze widoczny **Następny krok**.
- Supporting views: **Dzisiaj / Projekty / Pomysły / Inbox**.
- **Projekty** (DEC-038): lista wszystkich zapisanych webinariów właściciela. „Otwórz” wczytuje wybraną kampanię do workspace. „Usuń” (modal) kasuje kampanię, materiały, historię i obrazy na stałe.
- Formularz **Zaplanuj webinar** (DEC-037): opcjonalny **Asystent planowania** sprawdza aktualne informacje i proponuje kierunek; projekt powstaje dopiero po „Utwórz projekt webinaru”. „Użyj tego kierunku” wstępnie wypełnia szkic, ale nie zatwierdza go. Nowy projekt ma puste pola kierunku i puste szkice materiałów (koncepcja tylko z tytułem = temat).
- Karta **Pomysł i kierunek** (DEC-039): po powstaniu projektu ten sam asystent zostaje w workspace. Temat jest edytowalny i zapisuje się razem z pięcioma polami kierunku. „Popraw propozycję” pokazuje nową wersję obok pól. „Zmień na” wstawia jeden fragment do pola, bez zapisu. Kierunek zapisuje się po „Zastosuj” i zostaje szkicem (tematu „Zastosuj” nie zmienia). Przy „Gotowe” najpierw trzeba cofnąć zatwierdzenie.
- Concept stage: edycja ręczna, cofnięcie zatwierdzenia, opcjonalna propozycja OpenAI jako wariant do przyjęcia/odrzucenia. Przy pustej koncepcji pierwsza opcja to „Wygeneruj na podstawie pomysłu i kierunku”. Lista ma też „Popraw zgodnie z moimi sugestiami” (wymaga pola sugestii). Każda opcja dostaje zapisany kierunek jako granicę sensu (DEC-041). Nowy tytuł nie zmienia tematu kierunku, a „Zastosuj” nie zmienia pól kierunku.
- Formularz webinaru i karta projektu (DEC-035 + DEC-051): „Prowadzący”, „Głos komunikacji” oraz **Forma zwrotu do odbiorcy** (`ty` / `panstwo`, domyślnie Ty). Forma obowiązuje wszystkie szkice AI; głos nie ją zmienia. Dodatkowa instrukcja może jawnie nadpisać formę tylko dla jednej propozycji.
- Materiał „Opis YouTube” (DEC-036): po zatwierdzeniu kierunku i koncepcji „Poproś AI o nowy szkic” (od zera) albo „Popraw mój szkic” (redakcja tekstu z pola, także niezapisanego). Na karcie propozycji „Co jeszcze poprawić?” i „Popraw ponownie”. Zastosuj / Odrzuć jak wcześniej; po odrzuceniu niezapisany tekst wraca do pola.
- Materiał „Post Facebook”: ten sam wzorzec, plus checkbox hashtagów; AI korzysta z opisu YouTube tylko zatwierdzonego i wstawia `[LINK DO ZAPISU]` zamiast linku.
- Materiał „Grafika główna”: „Poproś AI o szkic” daje tekstowy brief (nagłówek, termin z aplikacji, kierunek wizualny i opcjonalne elementy z checkboxami) dla formatów 16:9 i kwadrat, z zatwierdzonym opisem YouTube jako źródłem. Pod szkicem „Generator obrazu”: format, opis obrazu (wstępnie z briefu), checkbox „Dodaj nagłówek i termin na obrazie”, „Generuj obraz”, licznik dziennego limitu z „Zresetuj limit” i galeria z Pobierz / Wybierz jako grafikę główną / Usuń, a przy obrazie poziomym „Utwórz wersję kwadratową”.
- Materiał „Scenariusz prowadzącego” (DEC-034): „Poproś AI o nowy szkic” (od zera, **bez** obecnego scenariusza) albo „Popraw mój szkic” (redakcja tekstu z pola). Na karcie propozycji „Popraw ponownie”. Przełącznik „Czas trwania webinaru” (45, 60, 90 minut albo własna liczba minut). AI bierze kierunek i koncepcję — **bez** opisu YouTube. Większy budżet odpowiedzi (16k tokenów) pod długie scenariusze; „Sieć” zostaje (ograniczona w prompcie do 1–2 weryfikacji faktów, bez URL w draftcie). Obok przycisków AI: dwa PDF do ChatGPT.com (prompt+dane albo same dane). Scenariusz ma checklistę przed startem, bloki z godzinami, w każdym „Cel:”, „Do powiedzenia:” i „Przejście:”, pytania na czat, pytania i odpowiedzi oraz zakończenie z CTA.
- Karta projektu: przycisk „Zapisz do PDF aktualny stan projektu” — eksport zatwierdzonych elementów (kierunek, koncepcja, materiały) do pracy w ChatGPT.com / zewnętrznym AI.
- Szkice AI materiałów i asystent kierunku: niedozwolone URL z odpowiedzi modelu są usuwane (kierunek, mailing/YouTube/brief) albo zamieniane na `[LINK DO ZAPISU]` (Facebook/scenariusz), zamiast blokować całą propozycję.
- Każdy materiał: status „Nie dotyczy” wyłącza go w tym projekcie (wyszarzony na liście, bez wpływu na następny krok).
- Każdy materiał: „Historia wersji” pod szkicem (ostatnie 20 zmian treści), podgląd w modalu i „Przywróć tę wersję”.

## 2. Aktualny etap

Etap v0.2. Pierwszy wycinek, szkic AI dla materiału `youtube-description` (DEC-024), Waldemar zweryfikował 2026-10-01, z prawdziwym AI i w symulacji. Drugi wycinek, szkic AI dla materiału `facebook-post` (DEC-026), Waldemar zweryfikował 2026-10-01. Historia wersji materiałów (DEC-027) działa na produkcji od 2026-10-01: migracja wykonana, Waldemar sprawdził ją ręcznie. Trzeci wycinek, brief grafiki głównej (DEC-028), oraz generator obrazu z briefem korzystającym z opisu YouTube (DEC-029), z modelem `gpt-image-2` i wersją kwadratową z obrazu poziomego (DEC-030), są w repozytorium od 2026-10-02. Waldemar testował generator lokalnie z prawdziwym OpenAI. Na produkcji czekają na migrację `growth_artifact_images`. Asystent planowania kierunku (DEC-037) jest w repozytorium od 2026-10-02, a ten sam asystent na karcie kierunku otwartego projektu (DEC-039) od 2026-10-03. Oba bez migracji, czekają na ręczną weryfikację. Model danych v0.1 działa na produkcji. Propozycje AI zostają w przeglądarce, w której powstały.

## 3. Co już działa

- Feature flag `PNE_GROWTH_OS_ENABLED` i dostęp tymczasowo tylko dla `super_admin`.
- Menu **PNE Rozwój**: Dzisiaj, Projekty, Pomysły, Inbox.
- Lista **Projekty** (DEC-038): wszystkie kampanie właściciela, otwieranie wybranej i trwałe usuwanie z modalem. Cudzej kampanii nie widać i nie da się usunąć.
- Formularz **Zaplanuj webinar**.
- **Wyszukiwanie w sieci** (DEC-053): checkbox w panelu ⚙ modelu/wysiłku, domyślnie włączony (kierunek, koncepcja, materiały). Soft-fail z komunikatem, gdy sieć nie zadziała. Osobny przycisk „szukaj w Internecie” usunięty.
- **Asystent planowania** (DEC-037 / DEC-039): zadanie `direction_planning`, prompt `direction_planning_v3`. Generate / iterate; search z checkboxa. Propozycja tylko w sesji.
- **Asystent kierunku w projekcie** (DEC-039 / DEC-053): na karcie „Pomysł i kierunek” generate / iterate oraz checkbox „Wyszukiwanie w sieci”. Propozycja w sesji projektu. „Zastosuj” zapisuje szkic, „Odrzuć” zostawia kierunek. Zatwierdzonego kierunku AI nie rusza.
- **Prompty systemowe do API**: na karcie projektu, pod etapami, instrukcje wysyłane do API. Da się je zapisać i przywrócić wersję z kodu. Zapis działa dla wszystkich projektów. Akapit o wyszukiwaniu w sieci zostaje dopisywany przez aplikację. Migracja `growth_ai_prompts`.
- **Formularz zapisu / landing** (DEC-055): „Poproś AI o nowy szkic” i „Popraw mój szkic”. Wynik to sam opis w HTML Bootstrap 5 do wklejenia na pnedu.pl. Przycisk zapisu dodaje pnedu.pl. Bez publikacji.
- Sesyjny projekt webinaru (`DemoTikWebinarProject`).
- Modele Eloquent v0.1 i relacje: właściciel, instruktor, materiał, zadanie, decyzja. Workspace używa kampanii, kierunku, koncepcji, decyzji przy kierunku i koncepcji, 9 zadań operacyjnych i 10 materiałów roboczych.
- Testy integralności: unikalny klucz materiału w kampanii, puste relacje, usuwanie kampanii razem z dziećmi, czyszczenie opcjonalnych powiązań.
- Utworzenie projektu zapisuje `growth_campaigns` razem z `host_name`, `primary_instructor_id` (gdy prowadzący jest z bazy) i `communication_voice_instructor_id` (`null` = głos PNE, DEC-035). „Zapisz prowadzącego i głos” zmienia te trzy pola, a odtworzenie projektu je przywraca. „Zapisz kierunek” i zatwierdzenie kierunku zapisują artifact `direction`. Ręczny zapis koncepcji i „Zastosuj” zapisują jeden artifact `concept`. „Odrzuć” i sama propozycja AI nie zapisują koncepcji.
- Workspace projektu z etapami, materiałami, checklistą czasową i jednym głównym CTA.
- Checklista pokazuje 9 zadań operacyjnych z checkboxem. Pozostałe punkty osi czasu są informacją i nie mają checkboxa.
- Dziesięć materiałów ma edytowalny szkic i status. „Zapisz materiał” zapisuje artifact `material`. Samo otwarcie ekranu nie tworzy wiersza.
- Status „Nie dotyczy” (DEC-031, `SKIPPED`, w bazie `archived`) wyłącza materiał w tym jednym projekcie. Materiał zostaje na swoim miejscu na liście, wyszarzony. Nie liczy się do „Następnego kroku” ani elementów krytycznych. Szkic jest tylko do odczytu, a „Poproś AI o szkic”, „Zastosuj”, przywracanie wersji i generator obrazu są zablokowane. Wyłączony opis YouTube nie jest źródłem dla posta i briefu grafiki. Zmiana statusu na inny włącza materiał ze szkicem sprzed wyłączenia.
- v0.2: brief AI grafiki głównej (DEC-028), trzeci profil `material_draft`: osobne pola, termin z dniem tygodnia liczony przez aplikację, opcjonalne elementy z checkboxami, formaty 16:9 i kwadrat.
- Historia wersji materiałów (DEC-027): tabela `growth_artifact_versions`, nowa wersja przy każdej zmianie treści („Zapisz materiał”, „Zastosuj” szkicu AI, przywrócenie), bez wersji przy samej zmianie statusu, ostatnie 20 na materiał. Materiał sprzed wdrożenia dostaje przy pierwszej zmianie wersję „Stan sprzed historii”. Przywrócenie po potwierdzeniu w modalu zapisuje stary tekst jako nową wersję ze statusem Draft. Wersja powtarzająca wcześniejszy tekst ma znaczek „ten sam tekst co vN”.
- Etap **Kierunek**: edycja pięciu pól, zatwierdzenie i cofnięcie. Stała podpowiedź AI nie jest zapisywana.
- Etap **Koncepcja**: edycja ręczna, status Do dopracowania / Gotowe, cofnięcie zatwierdzenia.
- **Poproś AI o zmianę**: przy wyłączonej fladze działa symulacja lokalna, a przy włączonej — ustrukturyzowana propozycja OpenAI.
- Propozycja AI nigdy nie nadpisuje bieżącej koncepcji aż do jawnego „Zastosuj”; można ją odrzucić.
- **Poproś AI o nowy szkic / Popraw mój szkic / Popraw ponownie** („Opis YouTube”, DEC-036; „Post Facebook” opisuje punkt niżej): wymaga zatwierdzonego kierunku i koncepcji. Zadanie `material_draft`, prompt `material_youtube_description_v3`, schema `material_youtube_description_schema_v1`. Wejście ma osobno `presenter.name` (prowadzący, `host_name` jak w DEC-025) i `voice` (zasady PNE `pne_voice_v1` oraz opcjonalnie imię i nazwisko z `ai_voice_profile` instruktora będącego głosem, DEC-035), a także `mode` z `author_draft` albo `previous_proposal`. Generate nie dostaje obecnego szkicu. Checkbox „Dodaj emotikony do opisu” (domyślnie wyłączony) wysyła `style.emojis`. Opcjonalna „Dodatkowa instrukcja dla AI” (do 1000 znaków, blokada danych osobowych) wysyła `instruction`; zasady promptu mają pierwszeństwo. Przy wyłączonej fladze — symulacja lokalna z tym samym UX. Propozycja w sesji, obok obecnego szkicu. „Zastosuj” sprawdza, czy kierunek, koncepcja, szkic i prowadzący (a dla opisu YouTube także głos komunikacji i jego profil) się nie zmienili, potem zapisuje szkic, status `DRAFT` i decyzję `material_ai_apply`. „Odrzuć” zapisuje tylko decyzję `material_ai_reject`. Sześć materiałów nie ma AI (mailing przypominający, landing, scenariusz, materiał dla uczestnika, intro OBS, follow-up).
- **Poproś AI o szkic** dla „Post Facebook” (DEC-026): prompt `material_facebook_post_v1`, ten sam UX, dodatkowo checkbox hashtagów. AI dostaje opis YouTube tylko ze statusem Zatwierdzone lub Opublikowane i wstawia `[LINK DO ZAPISU]`. Propozycje są w sesji osobno dla każdego materiału.
- **Poproś AI o szkic** dla „Grafika główna” (DEC-028, DEC-029): prompt `material_graphic_brief_v3` (nadpisywalny w Ustawieniach AI / `#system-prompts`). AI zwraca osobne pola briefu, aplikacja składa z nich szkic z etykietami i sama wstawia termin z dniem tygodnia oraz prowadzącego. Limit `visual_direction`: 2000 znaków (wcześniej 800 — za ciasno przy szczegółowym stylu cyklu TIK). Checkboxy: podtytuł, prowadzący, wezwanie do działania, opis obrazu dla AI, tekst alternatywny (domyślnie włączone). AI dostaje zatwierdzony opis YouTube, jeśli istnieje.
- **Poproś AI o szkic** dla „Mailing główny” (DEC-032, DEC-050): prompt `material_main_mail_v5`. AI zwraca 3 tematy, preheader i treść redakcyjną (wstęp, wartość, punkty) — bez greetingu Sendy, CTA, oferty i stopki. Aplikacja składa layout **Sendy PNE**, greeting `[Name,fallback=]`, kartę webinaru, CTA z `registration_url` / `youtube_live_url` kampanii, opcjonalne zaświadczenie i snapshot oferty płatnej. Przełącznik długości, emotikony, dodatkowa instrukcja bez zmian. Bez wysyłki i Sendy.
- **Poproś AI o szkic** dla „Mailing przypominający” (DEC-033): prompt `material_reminder_mail_v1`, ten sam format i te same pola co mailing główny. Przełącznik „Kiedy wysyłasz przypomnienie” (dzień przed, „jutro”, albo w dniu webinaru, „dziś”) i przełącznik długości (80–150 albo 180–280 słów). Dwa znaczniki: `[LINK DO POKOJU]` dla zapisanych i `[LINK DO ZAPISU]` dla pozostałych. AI dostaje zatwierdzony opis YouTube i zatwierdzony mailing główny, jeśli istnieją.
- **Generator obrazu** dla „Grafika główna” (DEC-029, DEC-030, DEC-042): OpenAI `gpt-image-2`, jakość `medium`, jeden obraz w formacie poziomym (natywnie 16:9, 1920×1080 bez przycinania) albo kwadratowym (1080×1080). Przy obrazie poziomym jest „Utwórz wersję kwadratową”: te same elementy przekomponowane do kwadratu przez edycję obrazu w OpenAI, z tymi samymi napisami co oryginał. Logo Platformy i opcjonalne logo sponsora aplikacja dokłada na gotowy obraz (także po wersji kwadratowej); model ich nie rysuje. Generator pokazuje dzisiejsze zużycie limitu i ma przycisk „Zresetuj limit” (modal, wpis w logu). Aplikacja dokleja do opisu zasady bez tekstu i bez logotypów rysowanych przez model. Z checkboxem dokleja nagłówek z briefu i termin. Nagłówek briefu bierze się z tematu webinaru (DEC-043). Brief ma „Nowy brief” / „Popraw mój brief”, a opis obrazu poprawia się osobno. „Popraw ten obraz” edytuje gotowe zdjęcie jedną uwagą; logo dokłada się potem. Pliki JPEG są prywatne (`storage/app/private/growth-os/images`), tabela `growth_artifact_images`, galeria 10 ostatnich (wybrana grafika zostaje zawsze), limit 10 obrazów dziennie, osobny obwód awaryjny, log bez opisu obrazu. Przy wyłączonej fladze powstaje obraz zastępczy bez OpenAI.
- Osobna, domyślnie wyłączona flaga `GROWTH_AI_ENABLED`; prawdziwe AI jest dostępne tylko dla `super_admin`.
- **Ustawienia AI** (DEC-052): `/growth/ai-settings` — domyślny model i wysiłek (general + research). Po migracji: Sol/medium i Sol/high. Przy każdym requestcie tekstowym lokalna kontrolka modelu/effort (nie zmienia globalnych). Iterate dziedziczy parametry z proposal. Katalog: Luna, Sol, Astra, gpt-5-mini, gpt-5.5. Image picker osobno, później.
- Provider i model są konfigurowane centralnie i widoczne w UI; logika Growth OS korzysta z abstrakcji providera.
- Walidacja structured output, allowlisty danych (kierunek: temat/cel/typ; koncepcja; opis YouTube z `host_name` — DEC-025; post Facebook dodatkowo z zatwierdzonym opisem YouTube — DEC-026; poza tym bez innych materiałów), blokada e-maili/telefonów/sekretów i linków spoza wejścia, timeout, jeden retry, limity wywołań i prosty circuit breaker. Limit dzienny i circuit breaker są wspólne dla zadań tekstowych (`direction_planning`, `concept_revision`, `material_draft`). `direction_planning` ma osobny model i timeout researchu.
- Osobny log techniczny zawiera tylko metadane wywołania (w tym `task_type`: `direction_planning`, `concept_revision`, `material_draft` albo `material_image`) — bez promptu, odpowiedzi, treści, PII i sekretów. `direction_planning` loguje też `web_search_used` i `source_count`.
- Prosta historia wersji koncepcji w sesji (do 5 pozycji).
- Lista Pomysłów to przykłady tematów, nie propozycje AI.
- Inbox prowadzi do miejsca w projekcie, nie jest głównym flow.

Do tej sekcji wpisujemy wyłącznie rzeczy faktycznie istniejące w aktualnym kodzie/prototypie. Wizja, planowane API, przyszłe modele i pomysły konsultacyjne należą do `vision.md` albo `roadmap.md`.

## 4. Aktualny flow UX

```text
Zaplanuj webinar
→ Pomysł i kierunek
→ Koncepcja (edycja / AI / zatwierdź / cofnij)
→ Materiały
→ Przygotowanie
→ LIVE
→ Follow-up
```

## 5. Najważniejsze decyzje

- Start UX to **Zaplanuj webinar**, nie abstrakcyjny Topic.
- Projekt webinaru jest głównym workspace.
- Inbox jest pomocniczy.
- AI draftuje i sugeruje; człowiek zatwierdza.
- Propozycja AI dla koncepcji tworzy **wariant**, a nie nadpisuje od razu.
- OpenAI jest pierwszym providerem pilotażu, ale kod domenowy nie zależy bezpośrednio od jego API.
- Do AI trafia wyłącznie allowlista pól koncepcji; PII, dane klientów, zamówień i płatności są zabronione.
- Na górze projektu zawsze ma być widoczny najważniejszy następny krok.
- Nie budujemy dużego dashboardu ani pełnej platformy na zapas.

## 6. Czego świadomie jeszcze NIE robimy

- Prototyp nie zapisuje jeszcze propozycji AI do bazy.
- Brak zapisu wywołań AI do DB; propozycja pozostaje w sesji HTTP.
- Brak Anthropic, Gemini, OpenRouter, automatycznego routingu modeli i fallbacku między providerami.
- Brak YouTube API.
- Brak Sendy API.
- Brak Meta / Canva API.
- Brak publikacji, wysyłek, jobów i biznesowych side effectów.
- Propozycje AI działają w sesji HTTP. Poza sesją zostaje kampania, prowadzący, zapisany kierunek, zapisana koncepcja, decyzje przy kierunku, koncepcji i szkicach AI materiałów, 9 zadań operacyjnych, 10 materiałów (po jawnym zapisie) z historią do 20 wersji i techniczny log metadanych AI.
- Brak AI poza Asystentem planowania na create, asystentem kierunku w otwartym projekcie (DEC-039), etapem Koncepcja oraz materiałami „Opis YouTube”, „Post Facebook”, „Grafika główna” (brief i obraz), „Mailing główny”, „Mailing przypominający”, „Formularz zapisu / landing” i „Scenariusz prowadzącego”. Innymi materiałami w kontekście AI są tylko zatwierdzony opis YouTube (dla posta, briefu grafiki, landingu i obu mailingów) oraz zatwierdzony mailing główny (dla przypomnienia). Scenariusz nie dostaje opisu YouTube.
- Brak czatu, odkrywania tematu i głosu komunikacji w Asystencie planowania.
- Brak wysyłki maili i integracji z Sendy: mailing główny to tekst do skopiowania.
- Brak integracji z Canvą i innych dostawców obrazów niż OpenAI. Edycja obrazu służy do wersji kwadratowej (DEC-030) i do jednej poprawki gotowego zdjęcia (DEC-043). Brak wariantów w jednym kliknięciu i obu formatów naraz.
- Brak ostrzeżenia na zapisanym materiale, że kierunek lub koncepcja zmieniły się po jego przygotowaniu (opcjonalne w DEC-024, nie zrobione).
- `Topic` i `Expert` nie należą do v0.1. Ekspert wskazuje opcjonalnie istniejący `Instructor` przez `primary_instructor_id`.

## 7. Otwarte pytania

- Czy później dodać projekt w Canvie (Autofill) obok obrazu z OpenAI.

## 8. Następny krok

Ręczna weryfikacja asystenta kierunku w otwartym projekcie (DEC-039): „Popraw propozycję”, „Popraw propozycję — szukaj w Internecie”, „Zastosuj” / „Odrzuć”, oraz blokada przy „Gotowe”. **Nie klikać prawdziwego AI bez potrzeby — to kosztuje.** Przy `GROWTH_AI_ENABLED=false` widać symulację bez źródeł. Na produkcji: backup, `git pull`, `optimize:clear` / cache — **bez migracji**. Dalej: ręczna weryfikacja Asystenta planowania na create (DEC-037), briefu grafiki i generatora obrazu, mailingów, scenariusza, DEC-035 i DEC-036.

## 9. Ostatnie zmiany

- Data i godzina webinaru: na karcie projektu można je zmienić. Terminy checklisty operacyjnej przeliczają się od nowej daty. Zapisane materiały nie zmieniają się same. Bez migracji.

- Dodatkowa instrukcja dla AI na materiałach: limit 4000 znaków (było 1000) i wyższe pole. Opis obrazu na grafice głównej: 4000 znaków (było 2000). Bez migracji.

- Mailing główny i przypominający (DEC-050): jeden kanoniczny layout **Sendy PNE**. classic/personal/minimal = legacy (runtime mapowanie). Na karcie projektu: link do zapisów i YouTube. Main-mail: checkbox zaświadczenia i oferty płatnej ze snapshotem (max 5 kursów z `start_date > now`, ceny/Omnibus z ADM). Brak linku zapisów blokuje „Kopiuj HTML”. Reminder: ten sam layout, AI bez przebudowy. Migracja `growth_campaigns.registration_url` / `youtube_live_url`.

- Mailing główny (DEC-049, superseded): treść w Tiptap; dawne szablony Klasyczny/Osobisty/Minimalny.

- Treść maila (DEC-048): okno edycji z przełącznikiem Edycja / Kod HTML oraz pogrubieniem, kursywą, podkreśleniem, listami i linkiem. Własny edytor, bez zewnętrznej biblioteki. Od DEC-049 dotyczy mailingu przypominającego. Bez migracji.

- Mailing główny (DEC-047): checkbox „Profesjonalny HTML maila” jest domyślnie włączony. AI pisze tekst, aplikacja składa HTML z akapitami, listą i przyciskiem zapisu. Mailing przypominający zostaje tekstem. Bez migracji.

- Dzienny limit AI (DEC-046): przy komunikacie „Dzienny limit AI został wykorzystany” jest „Zresetuj limit” (okno potwierdzenia) na Zaplanuj webinar, w projekcie i na materiałach. Limit obrazów zostaje osobny. Bez migracji.

- Mailing główny (DEC-045): nowy szkic, poprawa tematu, preheadera i treści oraz kolejna poprawka propozycji. Mailing przypominający bez tej zmiany. Bez migracji.

- Post Facebook (DEC-044): nowy szkic, poprawa własnego tekstu i kolejna poprawka propozycji, tak jak opis YouTube. Bez głosu komunikacji. Bez migracji.

- Grafika główna (DEC-043): brief ma nowy szkic, poprawę szkicu i kolejną poprawkę. Nagłówek bierze się z tematu webinaru. Opis obrazu poprawia się osobno. „Popraw ten obraz” edytuje gotowe zdjęcie. Bez migracji.

- Listy w odpowiedzi AI: numeracja i wypunktowanie w polach tekstowych koncepcji, kierunku i szkicu materiału dostają złamanie linii przed kolejnym punktem. Karta propozycji je pokazuje. „Zastosuj” wstawia ten sam układ do pola. Bez migracji.

- Koncepcja i kierunek (DEC-041): każda opcja „Wygeneruj lub zmień” dostaje zapisany temat i pięć pól kierunku. Poprawka nie układa koncepcji od nowa. „Zastosuj” nie zmienia kierunku i nie cofa jego zatwierdzenia. Bez migracji.

- Asystent kierunku w otwartym projekcie (DEC-039 / DEC-053): na karcie „Pomysł i kierunek” „Przygotuj od nowa”, „Popraw propozycję” oraz checkbox „Wyszukiwanie w sieci” (domyślnie ON, soft-fail z komunikatem). Propozycja obok pól; „Zastosuj” zapisuje szkic `DRAFT`. Przy „Gotowe” AI jest zablokowane. Bez migracji.

- Lista i usuwanie projektów (DEC-038): `/growth/projects` pokazuje wszystkie kampanie właściciela, „Otwórz” i trwałe „Usuń” z modalem. Bez migracji.

- Asystent planowania kierunku (DEC-037): zadanie `direction_planning` z `web_search` przy generate/refresh, propozycja tylko w sesji, „Użyj tego kierunku” jako szkic `DRAFT`. Domyślny model researchu `gpt-5.5` (`GROWTH_AI_RESEARCH_MODEL`). Nowy projekt bez przykładowych treści Canva. CTA „Zaplanuj webinar”. Bez migracji.

- Operator ≠ Prowadzący ≠ Głos komunikacji (DEC-035): migracje `2026_10_02_130000` (`growth_campaigns.communication_voice_instructor_id`) i `2026_10_02_130100` (`instructors.ai_voice_profile`), `GrowthPeople`, `PneVoice`, wybór prowadzącego z bazy lub spoza bazy oraz głosu w formularzu i na karcie projektu. Opis YouTube z trybami generate / refine / iterate (DEC-036), prompt `material_youtube_description_v3`, emotikony domyślnie wyłączone.

- Szkic AI scenariusza prowadzącego (DEC-034): szósty profil `material_draft` (`host_script_v1`, prompt `material_host_script_v3`), tryby generate/refine/iterate; bez YouTube w wejściu; PDF do ChatGPT.com; czas trwania z przełącznika albo własny; bez migracji.

- Szkic AI mailingu przypominającego (DEC-033): piąty profil `material_draft` (`reminder_mail_v1`), źródła opis YouTube i mailing główny, przełącznik „jutro” / „dziś”, dwa znaczniki linków, bez migracji.

- Szkic AI mailingu głównego (DEC-032): czwarty profil `material_draft` (`main_mail_v1`), osobne pola tematu, preheadera i treści, przełącznik długości, bez migracji.

- Status materiału „Nie dotyczy” (DEC-031): wyłączenie materiału w projekcie bez migracji (`SKIPPED` w payloadzie, `archived` w `growth_artifacts.status`), blokada edycji i AI, pomijanie w następnym kroku i elementach krytycznych.

- Generator obrazu grafiki głównej (DEC-029): nowa tabela `growth_artifact_images` (migracja `2026_10_02_000000`), `OpenAiImageProvider`, `GrowthImageService`, prywatne pliki JPEG, galeria z wyborem grafiki głównej. Brief grafiki korzysta z zatwierdzonego opisu YouTube (prompt `material_graphic_brief_v2`). DEC-030: domyślny model `gpt-image-2` z natywnym 16:9 oraz wersja kwadratowa z obrazu poziomego (`POST /images/edits`, kolumny `source_image_id`, `overlay_headline`, `overlay_date`).

- Historia wersji materiałów (DEC-027): nowa tabela `growth_artifact_versions` (migracja `2026_10_01_230000`), ostatnie 20 zmian treści na materiał, podgląd i przywracanie w modalu Bootstrap.
- v0.2: szkic AI dla materiału `facebook-post` (DEC-026), drugi profil zadania `material_draft`. Korzysta tylko z zatwierdzonego opisu YouTube, wstawia `[LINK DO ZAPISU]`, ma opcje emotikon i hashtagów. Propozycje AI są w sesji osobno dla każdego materiału.
- v0.2: szkic AI dla materiału `youtube-description` (zadanie `material_draft`, DEC-024). `GrowthAiService` obsługuje dwa zadania przez mały kontrakt `GrowthAiTask`; `concept_revision` działa bez zmian.
- Zatwierdzone karty „Pomysł i kierunek” i „Koncepcja”, gotowe etapy przygotowania oraz blok z tytułem (gdy wszystkie etapy są gotowe) mają jasnozielone tło i zielony pasek z lewej.
- Statusy materiałów mają kolory: zielony „✓ Zatwierdzone” z zielonym paskiem na liście, żółty „Do sprawdzenia”, niebieski „✓ Opublikowane / zaplanowane”, szary Draft i jasny „Nie rozpoczęto”.
- Opis YouTube: opcja emotikon i dodatkowa instrukcja dla AI (prompt v2). AI dostaje prowadzącego (`host_name`) i może go wymienić (DEC-025); zmiana prowadzącego unieważnia starą propozycję. Ekrany projektu i materiału mają czytelniejszy wygląd: szare tło strony, białe karty, wyraźne obramowanie pól i pogrubione etykiety (`growth-os/partials/readable-styles.blade.php`).
- Dodano Zastosuj / Odrzuć szkicu jako decyzje `material_ai_apply` / `material_ai_reject`; nieaktualna propozycja (zmieniony kierunek, koncepcja lub szkic) jest odrzucana.

- Dodano opcjonalny OpenAI Responses API dla zadania `concept_revision`.
- Dodano abstrakcję providera i wersjonowany prompt/schema.
- Dodano structured output, walidację i bezpieczny zapis propozycji dopiero po pełnej walidacji.
- Dodano flagę, timeout, jeden retry, limity, circuit breaker i metadane kosztowe.
- Dodano AJAX: propozycja pojawia się bez przeładowania strony, spinner resetuje się, a dźwięk odtwarza się bezpośrednio po sukcesie.
- Zwiększono odporność parsera odpowiedzi OpenAI na różne formaty `output_text` i niepełne odpowiedzi.
- Prowadzący zapisuje się w `growth_campaigns.host_name` przy utworzeniu projektu i przy „Zapisz prowadzącego”. Nie tworzy powiązania z instruktorem.
- „Zapisz kierunek” utrwala pięć pól. „Zatwierdź kierunek” i cofnięcie zapisują decyzję `direction_approval`.
- „Zapisz materiał” utrwala status i szkic dziesięciu materiałów jako artifact `material`. Etykieta publikacji zostaje w payloadzie.
- Nowa kampania dostaje 9 zadań operacyjnych ze stabilnym `key`. Checkbox przełącza `todo` i `done`. Istniejące kampanie uzupełnia komenda `growth:seed-operational-tasks`.
- Zastosuj, Odrzuć, „Koncepcja gotowa” i cofnięcie zatwierdzenia zapisują decyzję człowieka.
- Zalogowanie bez sesji odtwarza ostatnią kampanię właściciela i artifact `concept`.
- Utworzenie projektu zapisuje kampanię, a zapis koncepcji i „Zastosuj” zapisują artifact `concept`.
- Dodano testy integralności v0.1: unikalność klucza, puste relacje, cascade kampanii, `nullOnDelete` i blokada usunięcia właściciela.
- Dodano modele `App\Models\GrowthOS` i relacje dla 4 tabel v0.1.
- Dodano migrację `2026_09_29_191500_create_growth_os_v0_1_tables` dla 4 tabel v0.1.
- Zmieniono zaakceptowany zakres modelu danych v0.1 na 4 tabele: GrowthCampaign, Artifact, Task i Decision.
- Topic i Expert przeniesiono poza pierwszą migrację; ekspert v0.1 opiera się o istniejący `Instructor`.
- Doprecyzowano kontrakt artifactu: `key`, `type`, `schema_version`, `payload`, bez osobnej tabeli wersji w v0.1.
- Zachowano symulację lokalną przy wyłączonym prawdziwym AI.
- Dodano automatyczne testy bez prawdziwych i płatnych requestów.
- Wcześniej: edycja, cofnięcie zatwierdzenia i historia koncepcji w sesji.
- Uporządkowano dokumentację `docs/growth-os/`.
- Wcześniej: sesyjny flow webinaru TIK od zera, menu Dzisiaj/Projekty/Pomysły/Inbox.

## 10. Pliki referencyjne

- [vision.md](./vision.md)
- [architecture.md](./architecture.md)
- [decisions.md](./decisions.md)
- [roadmap.md](./roadmap.md)
- [CONSULTING.md](./CONSULTING.md)
- [consultations/2026-09-growth-os-0-3-chatgpt-package.md](./consultations/2026-09-growth-os-0-3-chatgpt-package.md)
- [consultations/2026-09-29-growth-os-operational-tasks-decision.md](./consultations/2026-09-29-growth-os-operational-tasks-decision.md)
- [consultations/2026-09-29-growth-os-material-artifacts-decision.md](./consultations/2026-09-29-growth-os-material-artifacts-decision.md)
- [consultations/2026-09-29-growth-os-direction-decision.md](./consultations/2026-09-29-growth-os-direction-decision.md)
- [consultations/2026-09-29-growth-os-host-name-decision.md](./consultations/2026-09-29-growth-os-host-name-decision.md)
- [consultations/2026-10-01-growth-os-youtube-description-ai-draft.md](./consultations/2026-10-01-growth-os-youtube-description-ai-draft.md)

## Question for consultant

Current question: none
