# My Planner

A lightweight personal web app for **daily tasks** and **budgeting**.
It's plain PHP 8 with a single SQLite file, so it needs no database server, no build step and no Composer. It runs on any cPanel or Hostinger shared hosting plan.

## Features
- **Dashboard:** today's tasks, this month's income, spending and balance, budget bars, and quick-add forms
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
It keeps the latest 30 copies in `backups/`, next to the database (`data/backups/` by default). You can also download a backup any time from **Settings → Download full backup**.

**To restore:** upload a backup `.db` file over `data/app.db`.

## Updating with git (recommended)
Your code lives in a **private** GitHub repository, and your host pulls it. The database, backups and
`config.local.php` are in `.gitignore`, so your records never go to GitHub.

**One-time setup**
1. Create an empty **private** repository on GitHub, then connect and push this folder:
   ```
   git remote add origin git@github.com:YOUR_NAME/planner.git
   git push -u origin main
   ```
2. In the live app, use **Settings → Download full backup**. Keep that file safe.
3. Connect the repository in your host's Git page (branch `main`), deploying to the app's folder.
   - Hostinger: **Advanced → Git**. If the folder already has files, move them out first; don't delete them.
   - cPanel: **Git Version Control → Create**, then point the subdomain at the new folder's `public`.
4. Keep the database outside the code folder. Create a folder such as `planner-data` outside `public_html`,
   upload your backup there as `app.db`, and create `config.local.php` next to `config.php` on the server:
   ```php
   <?php
   return ['db_path' => '/home/USER/planner-data/app.db'];
   ```
   Do this straight after step 3. Until it is done the site shows the first-time setup page.
5. Log in and check your records are there before removing the old files.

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
Edit `config.php` (or put just the values you want to change in `config.local.php` on the server):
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
- Savings goals
- Recurring bills that are logged automatically
- Offline support (service worker)
- Multiple users (the data is already separated per user; it just needs a sign-up page)
