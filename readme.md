# Hustle Friends

Hustle Friends is a PHP and MySQL web application for managing a barbershop, in-store retail, memberships, and walk-in sales. It provides separate experiences for clients, staff, and owners.

## Current sales model

The public **Shop** section is a product showcase, not an online store. Customers cannot add products to a customer-facing cart or complete an online checkout. Product purchases and payments are handled in person by staff through the walk-in point-of-sale (POS) portal. The customer e-commerce and PayMongo checkout flows have been removed.

The staff POS may use an item tray/cart internally to build a walk-in sale; it is not an online customer shopping cart.

## Features

- **Public landing page:** Introduces the shop, barber services, coffee, and contact information. Product cards direct visitors to the physical store.
- **Client portal:** View membership plans, manage account details, review transactions and booking history, and book barber appointments when eligible membership sessions are available.
- **Staff portal:** Process walk-in cash sales, manage inventory and appointments, view payment history, and access messages, activity logs, and account settings.
- **Owner portal:** Manage users and membership plans, review bookings and payment history, oversee stock, and view sales statistics and available report downloads.
- **Authentication and account security:** Role-based portal access, email OTP verification, password recovery, profile settings, and activity logs.

## Technology

**Backend**
- PHP 8 with MySQL/MariaDB (`mysqli`)
- PHPMailer (SMTP email), phpdotenv (`.env` config)
- Google Sign-In (OAuth 2.0) and PayMongo Checkout

**Frontend**
- JavaScript, Tailwind CSS (CDN), custom CSS
- Boxicons, Google Fonts, SweetAlert2, Chart.js

**Hosting and tools**
- XAMPP (local), InfinityFree (live), Git and GitHub

## Local setup

1. Install a local PHP/MySQL environment such as XAMPP, then start Apache and MySQL.
2. Place the project inside your web server's document root (for XAMPP, `htdocs`).
3. Copy `.env.example` to `.env` if you do not already have a local `.env` file. Configure `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME`. The example defaults to the database name `hustle1`.
4. Configure the SMTP values in `.env` to enable email-based OTP and password recovery.
5. Create the configured database and import `database.sql` into an empty database before opening the app. The schema includes foreign keys and unique booking IDs. This file contains no accounts or application records; restore records from your own backup if needed. You must provision an owner account and add the plans, barbers, and products your shop uses. Re-importing this file does not alter tables that already exist.
6. Open the project in your browser. For example, if the folder is `htdocs/PhpProjects/Hustle`, use `http://localhost/PhpProjects/Hustle/`.

Keep `.env` private and do not commit real database or SMTP credentials.

## Project structure

```text
auth/       Login, registration, OTP verification, and password recovery
client/     Client dashboard, memberships, appointments, and transactions
staff/      Walk-in POS, inventory, bookings, payment history, and settings
owner/      User and membership management, reports, and operations
admin/      Administrative dashboard
sections/   Public landing-page sections
includes/   Shared landing-page layout
config/     Database, environment, and SMTP configuration
```

## Disclaimer

This project is an academic prototype and is not a commercially deployed application. Hustle Friends Co. and any associated branding materials belong to their respective owners.
