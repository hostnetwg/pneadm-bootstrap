# Deploy: świąteczna karta na stronie głównej pnedu.pl

Data: 2026-12-23  
Projekt: `pnedu` (front). Panel `pneadm` bez zmian w kodzie.  
Wersje: bez nowego numeru, dopóki Waldemar nie potwierdzi wpisu w CHANGELOG. Mail `changelog:notify-admins` — **nie**.  
Kanon: [pnedu/docs/HOMEPAGE_CHRISTMAS_CARD.md](../../../pnedu/docs/HOMEPAGE_CHRISTMAS_CARD.md). Ścieżki: [PRODUCTION_PATHS.md](./PRODUCTION_PATHS.md).

## Cel

Na [pnedu.pl](https://pnedu.pl/), pod niebieskim paskiem akredytacji, jest interaktywna karta „Wesołych Świąt” z logo PNE. Melodia startuje po przycisku. Karta znika sama 7 stycznia 2027 o 00:00 czasu polskiego.

## Migracja

Brak.

## Po deployu

Tylko front.

```bash
cd /home/srv66127/domains/pnedu.pl/app
git pull origin main
/opt/alt/php82/usr/bin/php artisan optimize:clear
```

## Sprawdzenie

1. [pnedu.pl](https://pnedu.pl/) — pod paskiem akredytacji jest karta z logo, „Wesołych Świąt” i przyciskiem **Włącz melodię**.
2. Klik w kartę wzbija śnieg. Przycisk włącza i wycisza melodię. Po przełączeniu na inną zakładkę albo okno dzwonki i melodia milkną; po powrocie melodia gra dalej, jeśli była włączona.
3. Na telefonie karta jest wyższa, tytuł i przycisk się mieszczą.
4. Od 7 stycznia 2027 karta znika sama; pasek akredytacji zostaje.

## Ryzyko

Goście mogą przez ok. minutę widzieć starą stronę główną z cache (`max-age=60`).
