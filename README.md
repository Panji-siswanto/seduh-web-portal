# Seduh Web Portal

Web platform for **Seduh** — a BINUS University Venture Creation startup producing dissolvable, zero-waste seaweed-based coffee milk sachets.

**Live site:** https://seduh.up.railway.app

**Note:** This is a university project, but payments are live and charge real funds. No physical products will be delivered (products are not ready for sale), and purchases are non-refundable.

If you want to try the payment flow, log in as Admin, open **Catalogue → Variants**, and temporarily set a variant price to Rp 1.000 or less.

## Modules

- **Company Profile**: Public brand portal, brewing guide, reviews, FAQ, and inquiry form.
- **Admin Module**: Product catalogue, variants and shared stock pools, website CMS, vouchers, review moderation, and user roles.
- **Manager Module**: Order queue with pickup QR verification, shipments, inventory and stock ledger, suppliers and restocks, financial reports, and contact inbox.
- **Customer Module**: Catalogue, cart, saved addresses, campus pick-up / courier checkout, Midtrans payment, PDF invoice, and order tracking.

## Tech Stack

Built with Laravel 13, Livewire v4, Tailwind CSS, Alpine.js, and MySQL, using Breeze and Socialite (Google) for authentication, Spatie Permission for roles, Midtrans for payments, Brevo for email, and deployed on Railway with Docker.

## Structure

- **Enums** (`app/Enums`): Fixed values such as `OrderStatus`, `PaymentStatus`, `FulfillmentMethod`, and `StockMovementType` are PHP backed enums. They are cast on models, used to control valid order status transitions, and provide translated labels for the UI.
- **Contracts & Services** (`app/Contracts`, `app/Services`): Business logic lives outside controllers, for example the `ShippingRateProvider` contract for shipping rates, `OrderStockReconciler` for stock, and `MidtransService` for payments.
- **Livewire** (`app/Livewire`): Interactive pages split into `Admin`, `Operations`, and `Customer` components.
- **Routes** (`routes/`): Separated into `web`, `auth`, `customer`, `admin`, and `manager`, each protected by role and permission middleware.

## Local Setup

```bash
git clone https://github.com/Panji-siswanto/seduh-web-portal.git
cd seduh-web-portal
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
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

## Seeded Accounts

Running `php artisan migrate --seed` creates these accounts (password: `password`):

| Role | Email |
| :--- | :--- |
| Admin | `admin@seduh.test` |
| Manager | `manager@seduh.test` |
| Customer | `customer@seduh.test` |
