# Odyssey X Vino — API

Backend for **Odyssey X Vino**: customer REST API, payment webhooks, and Filament staff panels for wine fulfillment and experience operations in Zambia (ZMW).

Monorepo overview and mobile app: see the [parent README](../README.md) and [DEV.md](../DEV.md).

## Features

- **Auth:** OTP + PIN (Sanctum tokens), registration with legal acceptance, PIN reset, account deletion
- **Commerce:** Wines, categories, promotions, cart, checkout, orders (customer cancel + refunds when allowed)
- **Delivery:** Zones, time slots, customer addresses
- **Experiences:** Packages with `at_customer` or `at_venue` location mode, chef availability, quotes, bookings (cancel + rebook)
- **Payments:** Lenco mobile money collections; `LENCO_MOCK_MODE` for local demos
- **Community:** Public feed; authenticated posts, comments, DMs, moderation hooks
- **Legal:** `GET /api/v1/legal/terms` and `.../privacy` (Markdown sources in `resources/legal/`)
- **Staff:** Filament panels — admin, chef, driver, operations, community (see `config/staff.php`)

## Requirements

- PHP 8.2+
- Composer
- PostgreSQL (see `.env.example`)
- Redis recommended for queues/cache in production

## Setup

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

Run the API (LAN-friendly for physical devices):

```powershell
.\serve.ps1 --host=0.0.0.0 --port=8000
# or: php artisan serve --host=0.0.0.0 --port=8000
```

Staff login entry: `/staff/login` → role-specific Filament dashboards.

## Configuration highlights

| Area | Env / config |
|------|----------------|
| Lenco | `LENCO_*`, `LENCO_MOCK_MODE` |
| Experience venue defaults | `EXPERIENCE_VENUE_*` in `config/experiences.php` |
| Legal app name | `LEGAL_APP_NAME` in `config/legal.php` |

## API surface

Versioned under `/api/v1` — see `routes/api.php`. Authenticated routes use `Authorization: Bearer <sanctum-token>`.

## Tests

```powershell
php artisan test
```

## Production notes

Run queue workers and scheduler, serve only `public/` behind HTTPS, set `APP_URL` to your API domain, disable mock Lenco, and register the Lenco webhook URL. Details are outlined in the monorepo [README](../README.md); add deployment docs to this repo as you finalize hosting (e.g. DigitalOcean).