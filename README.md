# Aquaholic Swim Club

Website and dashboard for Aquaholic Swim Club. Built with Laravel 13, React 19, Inertia.js v3 and MySQL.

## Run locally

1. Start MySQL (WAMP), then create the database `aquaholic`.
2. Check the `DB_*` settings in `.env`.
3. Install dependencies and set up the database:
   ```sh
   composer install
   npm install
   php artisan migrate --seed
   ```
   The seeder creates the admin account from `ADMIN_EMAIL` in `.env`. If `ADMIN_PASSWORD` is empty, it generates a password and prints it once.
4. Start the site: `composer run dev`, then open http://127.0.0.1:8000. You can also run `php artisan serve` and `npm run dev` in two terminals.

Run the tests with `php artisan test`.

## Accounts and roles

- **Admin**: can do everything (bookings, enquiries, coaches, news, prices and accounts).
- **Coach**: is linked to one coach profile and can edit only that profile and its weekly hours and time off.

Admins create coach accounts under Dashboard → Accounts. Sign in at `/login`.

## Folders

- `resources/js/pages`: Inertia pages (public site, `auth/`, `dashboard/`)
- `resources/js/layouts`, `components`, `lib`: shared React code
- `resources/css`: `app.css` (site) and `admin.css` (dashboard)
- `public/assets`: fixed images and the English/Khmer translation script (`assets/js/i18n.js`)
- `public/uploads`: images uploaded from the dashboard. They are saved directly here, with no `storage:link`. Back this folder up, because it is not in git.
- `config/aquaholic.php`: Telegram contact, booking rules, lesson lengths and package discounts
- `config/site-content.php`: the editable sections and fields of each website page, with the original text as defaults. Admins change them under Dashboard → Website pages, in English and Khmer.
