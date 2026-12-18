# Oferty Szkoleń Bez Terminu

Data utworzenia/aktualizacji: 2026-10-21  
Status: MVP wdrożone lokalnie

## Cel Funkcji

Funkcja `training_offers` wprowadza osobny katalog ofert/szablonów szkoleń bez ustalonego terminu. Oferty są zarządzane w `adm.pnedu.pl` (`pneadm`) i mogą być publikowane na `pnedu.pl` w menu `Szkolenia -> Szkolenia rad pedagogicznych`.

Oferta szkolenia nie jest jeszcze realnym szkoleniem terminowym. Realne szkolenia, uczestnicy, zamówienia, zaświadczenia i płatności nadal pozostają powiązane z tabelą `courses`.

## Różnica Między `training_offers` A `courses`

`training_offers`:

- opisuje propozycję szkolenia bez daty,
- może być widoczna publicznie jako oferta dla rad pedagogicznych,
- może mieć cenę indywidualną albo konkretną kwotę,
- nie ma uczestników, zamówień, certyfikatów ani linków do spotkania,
- w przyszłości może służyć jako szablon do utworzenia rekordu w `courses`.

`courses`:

- opisuje konkretne szkolenie z terminem,
- wymaga `start_date` i `end_date`,
- jest powiązane z uczestnikami, zamówieniami, wariantami cen, zaświadczeniami i dostępami,
- może być szkoleniem otwartym albo zamkniętym.

## Zakres MVP

W pierwszym etapie wdrożenia:

- dodana jest tabela `training_offers` w bazie `pneadm`,
- oferty są zarządzane w panelu `pneadm`,
- aktywne i opublikowane oferty są wyświetlane publicznie w `pnedu`,
- menu `Szkolenia -> Szkolenia rad pedagogicznych` prowadzi do katalogu ofert,
- każda oferta może mieć stronę szczegółową z adresem opartym o `slug`,
- strona szczegółowa ma prosty formularz zapytania wysyłający e-mail do adresu systemowego.

Publiczne widoki ofert używają struktury dopasowanej do szkoleń bez terminu. Nie powinny wyglądać jak archiwalne webinary ani konkretne wydarzenia z kalendarza. Na liście i stronie szczegółowej nacisk jest położony na temat, odbiorców, cenę, pełny opis oferty i kontakt w sprawie terminu. Pole `scope` (zakres/zagadnienia) jest przeznaczone głównie do zaświadczeń i nie jest wyświetlane publicznie, żeby nie sugerować zawężonego programu.

Uwaga redakcyjna: w publicznym katalogu nie należy używać grafik z datą, QR kodem lub komunikatem „Zapisz się”, jeśli oferta nie ma ustalonego terminu. Takie materiały mogą sugerować archiwalne wydarzenie zamiast aktualnej oferty dla placówki.

Formularz zapytania:

- działa tylko dla ofert aktywnych i opublikowanych na `pnedu`,
- zapisuje sprawę szkolenia zamkniętego w `pneadm` (`closed_training_cases`) i dopiero potem wysyła e-mail jako powiadomienie. Temat sprawy to wpis z formularza ogólnego albo tytuł oferty z chwili zapytania, osobno od treści wiadomości. Wymagany jest rodzaj placówki, a nazwa szkoły zostaje opcjonalna,
- obsługa jest na liście i karcie w ADM: `Szkolenia → Sprawy szkoleń zamkniętych` (WWW strony szkoły, podgląd wiadomości, ręczne powiązanie ze szkoleniem); przy **ręcznym tworzeniu** sprawy oraz przy edycji zapytania można wybrać ofertę z katalogu (jak na `/szkolenia-rad-pedagogicznych`); na create jest też cena dla szkoły (brutto) i checkbox **Potwierdzone ze szkołą** — trafiają do ustaleń sprawy; opcjonalna **Notatka** idzie do historii sprawy w ADM i nie trafia do panelu trenera,
- nie tworzy rekordu `courses` automatycznie — operator może utworzyć lub powiązać szkolenie z karty sprawy.

Kanon sprawy: [operations-os/CURRENT.md](./operations-os/CURRENT.md).

Poza MVP pozostają:

- zapis zapytań w bazie i panel obsługi w `pneadm` — wdrożone lokalnie jako sprawa szkolenia zamkniętego, bez pola `type` i bez tworzenia `courses`,
- analityka leadów i zdarzeń na ofertach.

Wyróżnianie na stronie głównej (`featured_on_homepage`) i tworzenie `courses` z oferty — wdrożone (patrz niżej / kontynuacja).

## Pola Tabeli `training_offers`

- `title` - nazwa oferty widoczna w panelu i publicznie.
- `slug` - unikalny adres publiczny oferty w `pnedu`.
- `summary` - krótki opis używany na liście ofert.
- `description_html` - pełny opis marketingowy oferty.
- `scope` - zakres/zagadnienia szkolenia, przydatne przy późniejszych zaświadczeniach.
- `audience` - grupa odbiorców, np. rady pedagogiczne, dyrektorzy szkół, nauczyciele.
- `price_mode` - tryb ceny: `individual` albo `fixed`.
- `price_amount` - konkretna cena brutto dla trybu `fixed`.
- `instructor_id` - opcjonalny trener z tabeli `instructors`.
- `image` - grafika oferty.
- `default_course_category` - domyślna kategoria przyszłego kursu: `open` albo `closed`; dla ofert rad pedagogicznych domyślnie `closed`.
- `is_active` - status administracyjny oferty.
- `show_on_pnedu` - publikacja w katalogu ofert na `pnedu.pl`.
- `featured_on_homepage` - wyróżnienie oferty w sekcji szkoleń rad pedagogicznych na stronie głównej `pnedu.pl`.
- `sort_order` - ręczna kolejność na publicznej liście ofert (katalog `/szkolenia-rad-pedagogicznych` i karuzela na stronie głównej). W ADM na liście `/training-offers` ustawiasz ją przeciąganiem wierszy albo strzałkami (jak przy kursach online); wymaga pustego wyszukiwania i filtra „Wszystkie”. Endpoint: `POST /training-offers/reorder`.
- Checkbox **kolejność losowa** na tej samej liście (`training_offer_display_settings.random_order`, `POST /training-offers/random-order`). Gdy włączony, katalog i blok na stronie głównej ignorują `sort_order` i pokazują oferty losowo. Kolejność jest stała w jednej wizycie, żeby stronicowanie i dociąganie karuzeli nie dublowały kart. Po odznaczeniu wraca ręczna kolejność.
- `meta_title` - tytuł SEO strony szczegółowej.
- `meta_description` - opis SEO strony szczegółowej.
- `internal_notes` - notatki administracyjne niewidoczne publicznie.
- `created_at`, `updated_at`, `deleted_at` - standardowe pola techniczne.

## Mapowanie Przy Przyszłym Kopiowaniu Do `courses`

Późniejszy przycisk „Utwórz szkolenie z oferty” powinien otwierać formularz tworzenia szkolenia z częścią pól wypełnioną automatycznie. Nie powinien tworzyć w pełni gotowego szkolenia bez udziału użytkownika, ponieważ `courses` wymaga daty rozpoczęcia i zakończenia.

## Tworzenie Szkolenia Z Oferty (wdrożone)

W `adm.pnedu.pl`:

- przycisk „Utwórz szkolenie z oferty” na podglądzie i liście ofert,
- przycisk „Usuń” na liście i podglądzie z potwierdzeniem w modalu Bootstrap (soft delete),
- trasa `GET /training-offers/{offer}/create-course`,
- formularz `courses/create` wypełniony danymi oferty,
- `courses.training_offer_id` zapisuje źródło oferty,
- grafika oferty jest tylko podglądana w formularzu i kopiowana do `courses/images` przy zapisie (jeśli zaznaczono i nie wgrano nowego pliku),
- `show_on_pnedu` dla nowego szkolenia jest domyślnie wyłączone,
- przy cenie indywidualnej i stałej `is_paid` ustawiane jest na płatne; wariant cenowy nie jest tworzony automatycznie.

Mapowanie bezpośrednie:

- `training_offers.title` -> `courses.title`
- `training_offers.summary` -> `courses.offer_summary`
- `training_offers.description_html` -> `courses.offer_description_html`
- `training_offers.scope` -> `courses.description`
- `training_offers.instructor_id` -> `courses.instructor_id`
- `training_offers.image` -> `courses.image`
- `training_offers.internal_notes` -> `courses.notatki`
- `training_offers.default_course_category` -> `courses.category`

Mapowanie częściowe:

- `training_offers.price_mode` -> wpływa na `courses.is_paid`
- `training_offers.price_amount` -> przyszły domyślny rekord w `course_price_variants.price`

Pola wymagające decyzji użytkownika przy kopiowaniu:

- `courses.start_date`
- `courses.end_date`
- `courses.type`
- `courses.show_on_pnedu`
- ewentualne dane online lub lokalizacja stacjonarna
- warianty cenowe, jeśli oferta ma konkretną cenę

Pola bez kopiowania:

- `slug`
- `show_on_pnedu`
- `sort_order`
- `meta_title`
- `meta_description`
- `is_active`

## Przepływ Danych W MVP

```text
pneadm
    -> tworzenie i edycja ofert w panelu
    -> tabela training_offers w bazie pneadm

pnedu
    -> odczyt aktywnych i opublikowanych ofert z bazy pneadm
    -> lista /szkolenia-rad-pedagogicznych
    -> wyróżnione oferty featured_on_homepage na stronie głównej (karuzela)
    -> pierwsze 6 ofert w HTML; kolejne dociągane AJAX przy > 
      GET /fragments/featured-training-offers?offset=&limit=
    -> ogólny formularz zapytania GET/POST /szkolenia-rad-pedagogicznych/zapytanie
    -> szczegóły /szkolenia-rad-pedagogicznych/{slug}
    -> formularz POST /szkolenia-rad-pedagogicznych/{slug}/zapytanie
    -> oba formularze zapisują sprawę w pneadm (z rodzajem placówki i kopią oryginału), potem wysyłają e-mail (TrainingOfferInquiryMail)
```

## Karuzela wyróżnionych ofert (pnedu — wdrożone)

Na stronie głównej sekcja „Zamów szkolenie dla rady pedagogicznej”:

- źródło: `TrainingOffer` z `featured_on_homepage` + `publiclyVisible()`, kolejność `sort_order`, `title` — albo losowa, gdy w ADM jest włączona **kolejność losowa**;
- pierwszy HTML: max **6** kart (`FeaturedHomepageTrainingOffers::INITIAL_LIMIT`);
- przy kliknięciu „następne” karuzela dociąga kolejne **6** (`BATCH_LIMIT`) przez fragment HTML;
- widoczność: desktop 3 / tablet 2 / mobile 1 kartę;
- endpoint: `GET /fragments/featured-training-offers` (throttle 60/min), nagłówki `X-Featured-Offers-Total|Count|Offset`.

## Kontynuacja Po MVP

Kierunek „zapytanie → sprawa w ADM” jest opisany jako etap 1 przedsięwzięcia PNE Operations: [operations-os/README.md](./operations-os/README.md). Ten plik zostaje kanonem samych ofert.

Kolejne etapy powinny być wdrażane osobno:

1. ~~Zapis zapytań w bazie i lista zapytań w `pneadm`.~~ **Wdrożone w kodzie na GitHubie** jako sprawa szkolenia zamkniętego. Kanon: [operations-os/CURRENT.md](./operations-os/CURRENT.md).
2. ~~Wyróżnianie wybranych ofert na stronie głównej.~~ **Wdrożone** (`featured_on_homepage` + lazy karuzela AJAX).
3. ~~Tworzenie rekordu `courses` na podstawie oferty.~~ **Wdrożone lokalnie** (prefill + `training_offer_id` + kopiowanie grafiki przy zapisie).
4. Analityka wejść i zapytań ofertowych.
