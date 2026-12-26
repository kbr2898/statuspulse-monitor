# StatusPulse — Uptime, SSL & Incident Status Monitor

A full-stack **Uptime, SSL Certificate, and Incident Monitoring** platform built with **Laravel 12** and [spatie/laravel-uptime-monitor](https://github.com/spatie/laravel-uptime-monitor) (MIT, 1,072+ GitHub stars).

## Features

- **Live HTTP & SSL Monitoring:** Add endpoints, run immediate HTTP health checks, track response latency (ms), and monitor SSL certificate expiry.
- **Automated Incident Lifecycle:** Automatically opens an incident when an endpoint returns a non-2xx/timeout error and auto-resolves it upon recovery.
- **Public Status Page & Ops Console:** System health banner, KPI metrics, 10-check visual uptime bars, outage simulation, and incident resolution UI.
- **REST API:** Endpoints for managing monitors (`/api/v1/monitors`), triggering live probes, and resolving incidents (`/api/v1/incidents`).
- **Automated Tests:** PHPUnit feature suite using `Http::fake()` to test outage detection, auto-recovery, and API CRUD.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, `spatie/laravel-uptime-monitor`
- **Frontend:** Blade, Bootstrap 5
- **Database:** MySQL / SQLite
- **Testing:** PHPUnit

## Getting Started

```bash
git clone https://github.com/kbr2898/statuspulse-monitor.git
cd statuspulse-monitor
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Run tests:

```bash
php artisan test
```

## License

This project is licensed under the [MIT License](LICENSE).
