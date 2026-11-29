# Real Estate Centre

A Laravel 11 project that mirrors a Nigerian property marketplace experience with a public site and an admin dashboard.

## Features

- Public marketing site with search, featured companies, listings, market trends, and content pages
- Authentication with Bootstrap styling
- Admin area to manage listings, partners, locations, and site content

## Local setup

1. Copy the environment file: `.env.example` to `.env`.
2. Ensure `database/database.sqlite` exists (already created in this repo).
3. Run migrations:
   - `php artisan migrate`
4. Install frontend dependencies and build assets:
   - `npm install`
   - `npm run build`
5. Start the dev server:
   - `php artisan serve`

## Admin access

An admin user is seeded for you:

- Email: admin@gmail.com
- Password: 123456

You can change this user or create others in the admin panel later.

## Notes

This project uses Bootstrap for UI and Vite for asset bundling.

## Worlden Settlers ERP (`/erp`)

A staff-only module for property, client-account and payment management. It has
**its own login at `/erp/login` and its own staff accounts** (`erp_staff` table,
`erp` auth guard), so website admin accounts and ERP staff never share logins.

### Setting it up

1. `composer install` (adds `barryvdh/laravel-dompdf` for PDFs)
2. `php artisan migrate`
3. Create the Managing Director's login (the superuser):
   `php artisan erp:create-staff --role=md`
4. Sign in at `/erp/login`. The MD (or HR) creates everyone else under **Staff Accounts**.
5. Fill in the `ERP_COMPANY_*` settings in `.env` (see `.env.example`); they appear on receipts and documents.
6. Make sure `APP_URL` is the live domain. The QR codes on receipts and documents link to it.

To try it locally with sample data: `php artisan db:seed --class=ErpDemoSeeder`
(one account per role, `<role>@demo.test` / `password`; refuses to run in production).

### Entry points (roles)

Managing Director (superuser), Accountant, Human Resources, Head of Administration,
Site Supervisor, Manager, Staff, Attendance, Company Driver, Secretary. Who can use
what is set in `config/erp.php` under `permissions`; the MD can always do everything.

### Phase 1 features

- MD dashboard: estates, clients, transactions and their value, plot totals,
  defaulters, sales performance, broadcast messages to all staff
- Estates and plots (add one plot or a numbered run), list of plots, plot allocation
- Clients (add, edit, upload existing clients from CSV), purchases with instalment plans
- Payments with bank-teller upload, receipts (view, PDF, email) with QR verification
  and a Completed / Pending Verification stamp
- Offer Letter, Final Letter of Allocation, Deed of Assignment, Land Agreement
  (PDF, email, QR verification). Layouts are in `resources/views/erp/pdf`.
- Payment defaulters and sales performance reports

Next phase: HR records, attendance sign-in/out, site stock inventory, drivers,
staff weekly reports and queries.
