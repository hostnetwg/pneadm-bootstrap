# Deploy: temat i prowadzący przy opiniach

Data: 2026-12-01  
Projekty: `pneadm` (migracja + checkboxy) i `pnedu` (karty na stronie głównej).  
Wersje: hotfix do adm **1.8** i pnedu **1.4**. Mail `changelog:notify-admins` — **nie**.  
Kanon: [SURVEYS.md](../SURVEYS.md). Ścieżki: [PRODUCTION_PATHS.md](./PRODUCTION_PATHS.md).

## Cel

W ustawieniach ankiet da się włączyć przy opiniach na pnedu.pl temat szkolenia i prowadzącego. Domyślnie oba pola są wyłączone.

## Migracja

Tylko baza `pneadm`, dwie kolumny w `survey_settings`:

`2026_12_01_210000_add_testimonial_course_meta_flags_to_survey_settings.php`

Na pnedu nie ma migracji. Front czyta te kolumny połączeniem `pneadm`.

## Po deployu

Najpierw panel (migracja), potem front. Zanim migracja przejdzie, strona główna zostaje po staremu. Zapis ustawień ankiet przed migracją skończy się błędem bazy.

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

1. [Ustawienia ankiet](https://adm.pnedu.pl/settings/ankiety) — checkboxy **Temat szkolenia** i **Prowadzący**.
2. Po zaznaczeniu i zapisie, na [pnedu.pl](https://pnedu.pl/) w „Opinie uczestników” pod cytatem jest temat i prowadzący. „Pokaż więcej” też.
3. Odznaczenie i zapis chowa te linie.

## Ryzyko

Włączenie pokazuje tytuł szkolenia i nazwisko prowadzącego przy opublikowanej opinii. To dane już widoczne przy szkoleniach.
