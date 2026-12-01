# Deploy: link do nagrania dla szkoły

Data: 2026-12-01  
Projekty: `pneadm` (migracja + karta szkolenia) i `pnedu` (strona odtwarzania).  
Wersje: adm **1.8**, pnedu **1.4**. Mail `changelog:notify-admins` — **nie**.  
Kanon: [RECORDING_SHARE_LINKS.md](../RECORDING_SHARE_LINKS.md). Ścieżki: [PRODUCTION_PATHS.md](./PRODUCTION_PATHS.md).

## Cel

Na karcie szkolenia da się utworzyć osobny link dla każdej szkoły. Nauczyciel otwiera nagranie na pnedu.pl bez konta. Link ma datę ważności, opcjonalne hasło i licznik odtworzeń.

## Migracja

Tylko baza `pneadm`, nowa tabela `course_recording_share_links`:

`2026_12_01_160000_create_course_recording_share_links_table.php`

Na pnedu nie ma migracji. Front czyta tę tabelę połączeniem `pneadm`.

## Po deployu

Najpierw panel (migracja), potem front. Zanim migracja przejdzie, karta szkolenia nadal się otwiera, ale bez formularza linku.

### Panel

```bash
cd /home/srv66127/domains/adm.pnedu.pl/pneadm
git pull origin main
/opt/alt/php82/usr/bin/php artisan migrate --force
/opt/alt/php82/usr/bin/php artisan optimize:clear
```

### Front

```bash
cd /home/srv66127/domains/pnedu.pl/app
git pull origin main
/opt/alt/php82/usr/bin/php artisan optimize:clear
```

## Sprawdzenie

1. Szkolenie z nagraniem → karta **Link do nagrania dla szkoły**.
2. Link bez hasła otwiera odtwarzacz na pnedu.pl. Kliknięcie play zwiększa licznik po odświeżeniu karty w panelu.
3. Link z hasłem nie pokazuje filmu przed hasłem.
4. **Wyłącz** zamyka adres od razu.

## Ryzyko

Adres filmu na YouTube albo Vimeo da się odczytać po wejściu na stronę. Hasło nie zamyka filmu w tamtym serwisie, jeśli jest publiczny albo ktoś skopiuje adres osadzenia.
