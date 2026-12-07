# Abono API

Laravel REST API mobilajai lietotnei **Abonementu sekotājs (Abono)**. Lietotne palīdz sekot līdzi regulārajiem maksājumiem par abonementiem un laikus atgādina par tuvojošos norakstīšanu.

Lietotnes (Flutter) repozitorijs: https://github.com/edijssenbergs/finansulietotne

## Tehnoloģijas

- PHP 8.2, Laravel 12
- MySQL (datubāze `abono`)
- Laravel Sanctum (autentifikācija ar bearer tokeniem)

## Palaišana lokāli

1. Instalē atkarības: `composer install`
2. Izveido konfigurāciju: nokopē `.env.example` uz `.env` un izpildi `php artisan key:generate`
3. MySQL (piemēram, XAMPP) izveido datubāzi `abono` un `.env` failā norādi savienojumu (`DB_DATABASE=abono`, `DB_USERNAME`, `DB_PASSWORD`)
4. Izveido tabulas: `php artisan migrate`
5. Palaid serveri: `php artisan serve` (API būs pieejams `http://127.0.0.1:8000/api`)

Faili `.env` un mape `vendor` netiek glabāti repozitorijā.

## API pieejas punkti

Publiskie:

| Metode | Ceļš | Apraksts |
|---|---|---|
| POST | `/api/register` | Reģistrācija (e-pasts, parole, paroles apstiprinājums) |
| POST | `/api/login` | Pieteikšanās, atgriež tokenu |
| POST | `/api/forgot-password` | Nosūta 6 ciparu paroles atjaunošanas kodu uz e-pastu |
| POST | `/api/reset-password` | Nomaina paroli ar kodu (kods derīgs 30 minūtes) |

Ar pieteikšanos (`Authorization: Bearer <token>`):

| Metode | Ceļš | Apraksts |
|---|---|---|
| POST | `/api/logout` | Izrakstīšanās |
| GET | `/api/user` | Pašreizējais lietotājs |
| GET | `/api/subscriptions` | Sava abonementu saraksts |
| POST | `/api/subscriptions` | Pievienot abonementu |
| GET | `/api/subscriptions/{id}` | Viens abonements |
| PUT | `/api/subscriptions/{id}` | Rediģēt abonementu |
| DELETE | `/api/subscriptions/{id}` | Dzēst abonementu |
| GET | `/api/account/export` | Lejupielādēt savus datus (JSON) |
| DELETE | `/api/account` | Dzēst kontu un visus datus |

Lietotājs redz un maina tikai savus abonementus.

## E-pasta atgādinājumi

Komanda `php artisan subscriptions:send-reminders` nosūta e-pastu par abonementiem, kuriem norakstīšanas datums pienāk pēc lietotāja izvēlētā dienu skaita (1, 3, 7 vai 14 dienas iepriekš).

- Plānotājs to palaiž katru dienu plkst. 9:00 (`routes/console.php`).
- Lokāli plānotāju var palaist ar `php artisan schedule:work`.
- Īstā serverī jāpievieno sistēmas laika plānotājs: `* * * * * php artisan schedule:run`.
- Izstrādes laikā e-pasti netiek sūtīti, bet tiek rakstīti žurnālā `storage/logs/laravel.log` (`MAIL_MAILER=log`).

## Testi

```
php artisan test
```

Testi izmanto atmiņas datubāzi (SQLite), tāpēc īstie dati netiek aiztikti. Tie pārbauda reģistrāciju, pieteikšanos, abonementu darbības, citu lietotāju datu aizsardzību, datu eksportu, konta dzēšanu un paroles atjaunošanu.

## Datu aizsardzība (VDAR)

- Lietotājs var lejupielādēt savus datus (`/api/account/export`).
- Lietotājs var dzēst kontu, un kopā ar to tiek dzēsti visi viņa abonementi (`/api/account`).
- Paroles tiek glabātas šifrētas, paroles atjaunošanas kodi datubāzē tiek glabāti tikai šifrētā veidā.