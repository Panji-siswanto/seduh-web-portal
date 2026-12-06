# Seduh Web Portal

Web platform for **Seduh** — a BINUS University Venture Creation startup producing dissolvable, zero-waste seaweed-based coffee milk sachets.

## Modules

- **Company Profile**: Public brand portal, brewing guide, reviews, FAQ, and inquiry form.
- **Admin Module**: Product catalogue management and website CMS.
- **Manager Module**: Inventory tracking, restock ledger, sales summary, and order fulfillment.
- **Customer Module**: Authenticated catalogue, cart, campus pick-up / delivery checkout, and order tracking.

## Tech Stack

- **Backend**: Laravel 13, PHP 8.5, MySQL
- **Frontend**: Blade, Livewire v4, Tailwind CSS, Alpine.js, Vite
- **Auth & Access Control**: Laravel Breeze, Laravel Socialite (Google OAuth), `MustVerifyEmail`, Spatie Laravel Permission

## Local Setup

```bash
git clone https://github.com/Panji-siswanto/seduh-web-portal.git
cd seduh-web-portal
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Run locally:

```bash
php artisan serve
npm run dev
```

Run tests:

```bash
php artisan test
```