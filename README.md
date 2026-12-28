# CareMi E-Commerce

Multi-vendor skincare and beauty e-commerce platform with vendor payouts, live chat, SMS alerts, and order lifecycle management.

![PHP 8.2+](https://img.shields.io/badge/PHP_8_2_-18181b?style=flat-square) ![Laravel](https://img.shields.io/badge/Laravel-18181b?style=flat-square) ![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-18181b?style=flat-square) ![Vite](https://img.shields.io/badge/Vite-18181b?style=flat-square)

---

## Tech Stack

- **PHP 8.2+**
- **Laravel**
- **Tailwind CSS**
- **Vite**

## Domain Modules

Core Eloquent models (`49` total): `AdminActivity`, `AdminLogin`, `Article`, `Banner`, `BlockedEntry`, `Brand`, `Category`, `ChatAnswer`, `ChatConversation`, `ChatMessage`, `Concern`, `ContactMessage`, `Coupon`, `Customer`, `Faq`, `HomeSection`, `HomeTile`, `IncompleteOrder`, and `31` more.

## Local Setup

```bash
git clone https://github.com/nur949/caremi-ecommerce.git
cd caremi-ecommerce
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

## Author

**Nur Jamal Babu** — [GitHub (@nur949)](https://github.com/nur949)
