# Windows setup guide

Use **PowerShell**. Allow extra time: this code has not been run as a Laravel app yet, so you may hit errors.

## 1. Install the tools

1. **PHP and Composer:** the simplest route is [Laravel Herd for Windows](https://herd.laravel.com/windows). Choose PHP 8.3 or newer. (A manual PHP install plus [Composer](https://getcomposer.org/download/) also works. Older XAMPP releases have PHP 8.2, which is too old.)
2. **Node.js:** the current LTS from [nodejs.org](https://nodejs.org) (22.12 or newer).
3. **MySQL 8:** [MySQL Community Server](https://dev.mysql.com/downloads/installer/). Remember the root password.

Close and reopen PowerShell, then check:

```powershell
php -v
composer -V
node -v
npm -v
```

## 2. Configure PHP

```powershell
php --ini
```

Open the "Loaded Configuration File" in Notepad. If it says none, copy `php.ini-development` to `php.ini` in the PHP folder. Make sure these lines are enabled (no leading `;`). Some extensions may already be built in:

```ini
extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=exif
extension=openssl
extension=pdo_mysql
extension=zip

upload_max_filesize=12M
post_max_size=14M
max_execution_time=300
memory_limit=512M
```

(`exif` must come after `mbstring`.) Restart PowerShell and check:

```powershell
php -r "foreach (['curl','dom','fileinfo','gd','mbstring','openssl','pdo_mysql','zip','exif'] as `$e) echo `$e, ': ', extension_loaded(`$e) ? 'ok' : 'MISSING', PHP_EOL;"
php -r "echo ini_get('upload_max_filesize');"
```

## 3. Unzip the project

Download `ai-website-builder.zip` from the chat. Extract it to a short path outside OneDrive, such as `C:\projects\`.

```powershell
cd C:\projects\ai-website-builder
dir
```

You should see `artisan`, `composer.json` and `app`.

## 4. Create the databases

Open **MySQL 8.0 Command Line Client** (or MySQL Workbench), log in as root, and run the SQL below. Replace the password with your own.

```sql
CREATE DATABASE ai_website_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE ai_website_builder_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sitebuilder'@'localhost' IDENTIFIED BY 'choose-your-own-password';
GRANT ALL PRIVILEGES ON ai_website_builder.* TO 'sitebuilder'@'localhost';
GRANT ALL PRIVILEGES ON ai_website_builder_test.* TO 'sitebuilder'@'localhost';
```

## 5. Install and configure

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
notepad .env
```

In `.env`, set `DB_USERNAME=sitebuilder`, `DB_PASSWORD` (put quotes around it if it contains spaces or `#`), and `GEMINI_API_KEY` from [Google AI Studio](https://aistudio.google.com/apikey). Save.

**Stop if `composer install` fails.** Copy the whole error.

## 6. Create the tables

```powershell
php artisan config:clear
php artisan migrate --seed
php artisan migrate:status
```

Every migration should show **Ran**. Note the demo password that is printed.

## 7. Build the frontend

```powershell
npm ci
npm run build
```

## 8. Run the tests first

```powershell
php artisan test
```

Failures are possible on this first run. Copy the full output of the first failure. Never point tests at your main database.

To also save a record: `php artisan test 2>&1 | Tee-Object test-results.txt`

## 9. Run the app

```powershell
php artisan serve
```

Open http://127.0.0.1:8000 and keep this window open. `Ctrl+C` stops it.

## 10. Manual test, in order

Use a made-up business first, and delete it afterwards. Don't publish it publicly.

| # | Do this | Expect |
|---|---|---|
| 1 | Register, log out, log in | Empty dashboard |
| 2 | Create a project with name, city, phone `9876543210`; leave and return | Details saved |
| 3 | Upload a CSV: lines `item,price` and `Tea,20` | Progress, then file listed |
| 4 | Upload a JPG, describe it, tick "Use on website", save | Thumbnail shows |
| 5 | Upload a small text PDF containing the business name and a service | File listed |
| 6 | Add an Instagram link, run research | Link says "Needs your input"; CSV and PDF read |
| 7 | On Review facts, add a phone `9123456780` | Conflict appears |
| 8 | Resolve it; approve the pending facts | Conflict gone |
| 9 | Generate | Editor opens; **this is the first real Gemini test** |
| 10 | Check preview shows your photo; select it as the hero image | Photo shows |
| 11 | Edit a heading, save; move, hide, add and remove a section | Preview updates |
| 12 | Regenerate one section; discard, then regenerate and accept | Other sections unchanged |
| 13 | Desktop, Tablet, Mobile buttons | Width changes |
| 14 | Publish; open the link in a private window | Page and photo visible without login |
| 15 | Edit without republishing; refresh public page | Old text stays |
| 16 | Republish, then unpublish | New text, then "Page not found" |
| 17 | In a second account, paste the first project's editor address | "Page not found" |
| 18 | Set a wrong API key, `php artisan config:clear`, generate | Friendly error; website unchanged. Restore the key |
| 19 | Delete the test project | Confirmation, then removed |

Optional website test: enter a website you are allowed to read. A page naming another city should ask "Is this your business?"

## Common problems

| Symptom | Fix |
|---|---|
| `could not find driver` | Enable `pdo_mysql`; check the `php.ini` shown by `php --ini` |
| `Access denied for user` | Check `.env`, then `php artisan config:clear` |
| `cURL error 60` (in `storage\logs\laravel.log`), or AI always "did not respond" | Download `cacert.pem` from https://curl.se/docs/caextract.html and set `curl.cainfo="C:\php\cacert.pem"` and `openssl.cafile` to the same path in `php.ini`; restart |
| Upload fails or 413 | Check the upload limits in step 2; restart the server |
| `Vite manifest not found` | `npm run build` |
| Page has no styling | Delete `public\hot` if present, then build again |
| `419 Page Expired` on login | On plain http set `SESSION_SECURE_COOKIE=false`; clear config and cookies |
| AI says the model is unavailable | Set `GEMINI_MODEL` to a model your account offers |
| AI says the request was rejected | See the Gemini section in `README.md` |
| Any other error | Read the end of `storage\logs\laravel.log`. Remove keys, passwords and personal data before sharing it |

## Sharing a temporary public link (for the demo)

A [Cloudflare quick tunnel](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/do-more-with-tunnels/trycloudflare/) gives a temporary HTTPS address to the app on your laptop. It is for testing, not hosting. It works only while your laptop, the app and the tunnel are running.

1. Finish all testing. Use a strong password for every account; the **whole app, including registration, becomes reachable** by anyone with the link, and they could use your Gemini quota.
2. Install `cloudflared`: `winget install --id Cloudflare.cloudflared`, then reopen PowerShell.
3. Window 1: `cloudflared tunnel --url http://127.0.0.1:8000`. Copy the `https://….trycloudflare.com` address.
4. In `.env` set: `APP_URL=<that address>`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`.
5. Window 2: `php artisan config:clear`, `npm run build`, `php artisan serve`.
6. Use only the HTTPS address. Open a published site on your phone using mobile data to prove it is public.
7. Afterwards stop both and set `SESSION_SECURE_COOKIE=false`.

In the video, say it is a temporary tunnel to your laptop. For permanent access, deploy to a PHP 8.3+ host with MySQL.
