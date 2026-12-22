# My Planner

A lightweight personal web app for **daily tasks** and **budgeting**.
It's built for phones first, and it's plain PHP 8 with a single SQLite file, so it needs no database server, no build step and no Composer. It runs on any cPanel or Hostinger shared hosting plan.

## Features
- **Home:** what's left this month, payments and camps coming up, today's tasks, and recent entries. The **+** button adds anything from any page
- **Tasks:** due dates, priority, notes, repeating tasks (daily, weekly, monthly), and Today, Upcoming, All and Done views
- **Money:** income and expenses by category, month-by-month view, edit and delete, and a 6-month trend
- **Budgets:** a monthly limit per category (amber at 80%, red when over), "copy last month", and category management
- **Accounts:** everything you owe, are owed, or have invested
  - **Loans:** outstanding balance, installment, due day and roughly how many months are left
  - **Loans from friends:** who you borrowed from, what you've paid back, and when to pay the rest
  - **Gold pawning:** gold details, ticket number, monthly interest estimate, amount needed to redeem, and maturity date
  - **Credit cards:** balance, limit used, available credit, minimum payment and due day
  - **Money lent:** who owes you, what you've got back so far, and when it's expected back
  - **Business investments:** capital put in, profit received, current value and overall gain
  - Due and overdue payments appear on the dashboard, and any entry can also be copied into Money
- **Rides:** Uber / PickMe days with earnings, commission, fuel and costs, real profit, and profit per hour and per km
- **Camping:** bookings with dates, price, advance and balance to collect, costs per booking, general business costs, and monthly profit. Advances always go into Money; other payments and costs do unless you untick it
- **Bills:** things that repeat weekly, monthly or yearly (rent, electricity, salary), reminders on Home a week ahead, and one tap to record them in Money
- **Savings goals:** a target, an optional date, progress, and how much to put aside each month
- **Search:** find money entries and tasks from any month, with totals
- **Light or dark:** Auto, Light or Dark in More and Settings, remembered on each device
- **Settings:** change your password and currency label, CSV export, and a one-click full database backup
- **Phone-friendly:** bottom tab bar, dark mode, and you can add it to your home screen
- **Security:** hashed passwords, CSRF protection, a lockout after 5 failed logins, and a private database folder

## Requirements
- PHP **8.0+** with `pdo_sqlite` (enabled by default on cPanel and Hostinger)
- Apache with `.htaccess` (standard on shared hosting)

## Folder layout
```
config.php        ← settings (app name, timezone, currency)
public/           ← the ONLY web-visible folder (index.php, assets)
src/              ← bootstrap/helpers + schema.sql
pages/            ← page logic
views/            ← HTML templates
data/             ← app.db + sessions (private, created automatically)
scripts/backup.php← daily backup for cron
```

## Deploy on cPanel (recommended)
1. **Subdomains → Create** `app.yourdomain.com` and set its **Document Root** to `budget-app/public`.
2. In **File Manager**, upload the whole project into `/home/USER/budget-app/` (zip it, upload it, then extract).
3. Make sure `budget-app/data/` is writable (permission 755 is usually enough).
4. **SSL/TLS Status → Run AutoSSL** so the subdomain gets HTTPS.
5. **MultiPHP Manager:** set the subdomain to PHP 8.1 or newer.
6. Open `https://app.yourdomain.com` and create your account **straight away**. The setup page locks itself as soon as one account exists.

## Deploy on Hostinger (hPanel)
Hostinger usually creates the subdomain folder for you (for example `public_html/app`) and won't let you change it.
1. **Domains → Subdomains**, then create `app`.
2. Upload **the whole project** into that subdomain folder. The root `.htaccess` sends traffic into `public/` and blocks `data/`, `src/`, `config.php` and the other private paths.
3. **Advanced → PHP Configuration:** choose PHP 8.1+.
4. **Security → SSL:** install the free SSL certificate for the subdomain.
5. Visit the subdomain and create your account right away.

After deploying, check that `https://app.yourdomain.com/data/app.db` shows **403 Forbidden**.

## Daily backup (cron)
In cPanel **Cron Jobs** (or Hostinger **Advanced → Cron Jobs**), add a job that runs once a day:
```
php /home/USER/budget-app/scripts/backup.php
```
(use the folder your app is in, e.g. `/home/USER/domains/yourdomain.com/public_html/app/scripts/backup.php`)
It keeps the latest 30 copies in `backups/`, next to the database (`data/backups/` by default). You can also download a backup any time from **Settings → Download full backup**.

**To restore:** upload a backup `.db` file as `app.db` in the folder shown in Settings.

## Updating with git (recommended)
Your code lives in a **private** GitHub repository, and your host pulls it. The database, backups and
`config.local.php` are in `.gitignore`, so your records never go to GitHub.

**One-time setup on Hostinger**

Each Hostinger deploy deletes files that aren't in the repository, so your records must live outside the app folder.
1. In the live app: **Settings → Download full backup**. Keep the file.
2. In File Manager, create a folder named exactly `planner-data` next to (not inside) `public_html`:
   `/home/USER/domains/yourdomain.com/planner-data`
3. Upload the backup into it and rename it to `app.db`. The app finds this folder by itself.
4. **Websites → Manage site → Advanced → Git → Connect with GitHub**, and choose the repository and branch `main`.
5. Set the **root directory** to the folder that holds only this app, because other files in it are deleted.
   If the subdomain is its own website in Hostinger, that's `public_html`. If it shares a website, it's the subfolder,
   for example `public_html/app`. Click **Deploy**.
6. Log in, check your records, and check that Settings says "separate from the code".

**One-time setup on cPanel**

Create `/home/USER/planner-data` with your backup in it as `app.db`, clone the repository with
**Git Version Control → Create**, and point the subdomain at the clone's `public` folder.

Per-server settings can go in `planner-data/config.local.php`:
```php
<?php
return ['currency' => 'LKR'];
```

**Every update after that**
```
git add -A
git commit -m "What changed"
git push
```
Hostinger can deploy on every push. On cPanel, open the repository and choose **Pull or Deploy → Update from Remote**.
The database upgrades itself on the first visit, after saving a copy in `backups/` next to `app.db`.
If a page looks wrong right after a deploy, wait a few seconds and refresh.

## Updating by uploading a zip
1. **Download a backup first** (Settings → Download full backup).
2. Upload the new files over the old ones (extract the zip into the same folder, overwriting files).
   **Never upload or replace `data/app.db`**: it holds all your records.
3. Open the site. Database changes are applied automatically on the first visit, and your existing data stays as it is.

## Settings
Edit `config.php` (or put just the values you want to change in `planner-data/config.local.php` on the server):
- `app_name`: the title shown in the header
- `timezone`: sets what "today" means (default `Asia/Colombo`)
- `currency`: the default label (you can also change it in Settings)
- `base_path`: only needed if you install into a sub-folder instead of a subdomain

## Run locally (optional)
With Docker:
```
docker run --rm -p 8088:80 -v "$PWD":/var/www/html php:8.3-apache \
  bash -c "a2enmod rewrite && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf && apache2-foreground"
```
Then open http://localhost:8088.

## Ideas for later
- Offline support (service worker)
- Multiple users (the data is already separated per user; it just needs a sign-up page)
