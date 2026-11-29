# AI Builds My Website

A Laravel + MySQL application that turns a business owner's own information into a website they can review, edit and publish.

**Golden rule: never invent business facts.** Missing or conflicting information goes back to the owner.

> **Status: not yet run end to end.** This code was written where Composer's package registry was blocked, so Laravel was never installed. Migrations, Blade pages, Laravel tests and the live Gemini connection have **not** been run. See [docs/VERIFICATION.md](docs/VERIFICATION.md) before relying on or submitting this project.

## Features

- Registration, login, logout, dashboard, and per-project ownership checks
- Business form with saved drafts; PDF, CSV, JPG, PNG and WebP uploads with a progress bar
- Research from uploaded documents and the single public page behind a website link, respecting `robots.txt`
- Every fact stores its name, value, source, source type, extraction date, confidence and status
- Same-name business detection: doubtful sources are set aside until the owner decides
- Conflict resolution (choose a source's value or enter another)
- Gemini copywriting around approved facts, with a server-side check that rejects unsupported claims
- Editor: edit text, items, prices and contacts; add, remove, hide and reorder sections; change theme and images
- Regenerate one section, compare, then accept or discard
- Desktop, tablet and mobile preview
- Publish, unpublish and republish at `/sites/{name-city}`; draft edits stay private until republished

## Technology stack

| Layer | Choice |
|---|---|
| Backend | PHP 8.3+, Laravel 13 (`^13.17`) |
| Database | MySQL 8 |
| Frontend | Blade, Alpine.js 3, Tailwind CSS 4, Vite 8 |
| AI | Google Gemini API (`generateContent`) through the Laravel HTTP client |
| PDF text | `smalot/pdfparser` |
| Tests | PHPUnit 12 |

## Architecture

```
app/Core/        Plain PHP rules with no Laravel dependency (unit-tested)
  UrlGuard, RobotsRules          safe link fetching
  HtmlExtractor, CsvPriceList    extraction without AI
  UntrustedContent               prompt-injection defences
  IdentityMatcher                is this the same business?
  ConflictFinder, FactNormalizer conflicting values
  SiteComposer, SectionSchema    build sections from approved facts
  GroundingGuard                 reject unsupported AI claims
app/Services/    Gemini/ (transport, extraction, copywriting), Research/ (adapters, safe fetcher),
                 Files/, FactService, ResearchService, WebsiteService, PublishService
app/Http/        Thin controllers, form request, security headers
resources/views/ Application screens; sites/show.blade.php renders generated websites
```

Data flow: **sources → extracted facts (with provenance) → owner approval → composer → draft sections → published snapshot**.

A fact reaches the website only if it is approved, comes from a source treated as this business, and is not in an open conflict. Gemini writes only whitelisted copy fields. Code places contact details, prices, hours and testimonials. The owner can edit any field afterwards.

**To add a research provider** (for example an official Places API), implement `App\Services\Research\SourceAdapter` and add it to the tag list in `AppServiceProvider`.

**Database:** `users`, `business_projects`, `business_profiles`, `uploaded_files`, `business_sources`, `extracted_facts`, `fact_conflicts`, `website_pages`, `website_sections`, `website_versions`, `publication_records`, `ai_generation_logs`, plus Laravel's session and cache tables.

## Prerequisites

PHP 8.3 or newer, Composer 2, Node.js 22.12 or newer, MySQL 8.
PHP extensions: `curl`, `dom`, `exif` (recommended), `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `zip`.

**Windows users: follow [docs/WINDOWS_SETUP.md](docs/WINDOWS_SETUP.md).**

## Installation

```bash
composer install
cp .env.example .env            # PowerShell: Copy-Item .env.example .env
php artisan key:generate
# create the databases and edit .env (below), then:
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. No `storage:link` or queue worker is needed.

`composer.lock` is not included because Composer could not run. The first `composer install` creates it; commit it.

## `.env` configuration

| Variable | Purpose |
|---|---|
| `APP_KEY` | Created by `php artisan key:generate` |
| `APP_URL` | The address people use to open the app |
| `APP_DEBUG` | **Must be `false`** whenever others can reach the app |
| `DB_*` | MySQL connection |
| `SESSION_SECURE_COOKIE` | `true` only when served over HTTPS |
| `GEMINI_API_KEY` | Your key. Never commit it |
| `GEMINI_MODEL` | Default `gemini-3.6-flash` |
| `GEMINI_TIMEOUT`, `GEMINI_ATTEMPTS` | Seconds per call; attempts for quota and server errors |
| `DEMO_PASSWORD` | Optional password for the local demo account |

## MySQL setup

```sql
CREATE DATABASE ai_website_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE ai_website_builder_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sitebuilder'@'localhost' IDENTIFIED BY 'choose-your-own-password';
GRANT ALL PRIVILEGES ON ai_website_builder.* TO 'sitebuilder'@'localhost';
GRANT ALL PRIVILEGES ON ai_website_builder_test.* TO 'sitebuilder'@'localhost';
```

## Gemini API key

1. Create a key in [Google AI Studio](https://aistudio.google.com/apikey).
2. Put it in `.env` as `GEMINI_API_KEY=...`, then run `php artisan config:clear`.
3. Check that your account offers the model in `GEMINI_MODEL`, and review Google's current quota, pricing and data-use terms.

Research sends document text, files and pasted text to Gemini. Generation sends approved facts. Don't use confidential or personal records.

Without a key the app still accepts details, reads CSV files and structured web data, and lets you add facts. AI generation shows an error and keeps your data.

**If every AI call says the request was rejected:** the request format follows Google's structured-output documentation (`generationConfig.responseFormat`) but has not been tried live. Check `app/Services/Gemini/GeminiClient.php` against the [current documentation](https://ai.google.dev/gemini-api/docs/generate-content/structured-output).

## Migrations and seeding

```bash
php artisan migrate --seed       # tables plus the demo login
php artisan migrate:fresh --seed # DELETES all data, then rebuilds
```

## Tests

```bash
php artisan config:clear
php artisan test
```

Tests use the MySQL database `ai_website_builder_test` with your `.env` username and password. They stop if the database name does not end in `_test`. Gemini and websites are faked, so no API key is needed.

## Demo account

With `APP_ENV=local`, seeding creates `demo@example.com`. The password is `DEMO_PASSWORD` if set; otherwise a random one is printed once. No business data is seeded.

## Publishing and public access

"Publish" creates a public page **on the server running this app**. On `php artisan serve`, only your computer can open it. For a temporary public link or a real deployment, see the last section of the [Windows guide](docs/WINDOWS_SETUP.md). Custom domains and external hosting are not configured by this project.

## Known limitations

- Not yet run as a Laravel application (see the status note above).
- No web search. Only the links you give are considered.
- Only the single linked page is read. JavaScript-only pages usually yield nothing.
- Social and Google listing links are never fetched. Open them yourself and paste the text.
- The claim check is English-only pattern matching. It can miss invented wording or reject harmless wording. It does not check text you type yourself.
- Facts read from images and scanned PDFs cannot be machine-checked. They are marked low confidence.
- Identity matching is a heuristic. Check each source.
- Conflicts are detected by normalised value, so two valid phone numbers also appear as a conflict. Enter both as one custom value.
- Research and AI calls run inside the web request. Many files can exceed the 300-second limit. Use a few files at a time.
- A pricing or other list section holds at most 100 items; extra items are left out.
- Social links are stored as facts but not shown on generated websites.
- Photos reach Gemini only as their descriptions during website writing; it does not look at them.
- Regenerating the whole website saves a backup in the database, but there is no restore screen.
- No email verification or password reset.
- The interface and generated structure are in English.

## Security

- Laravel authentication, hashed passwords, login and registration rate limits, session regeneration, encrypted HTTP-only sessions
- One ownership policy for all project routes; nested IDs are scoped to their project; others receive 404
- CSRF protection, server-side validation, explicit fillable fields, Eloquent queries, escaped Blade output (no raw HTML output)
- Uploads: content-based type detection, extension and size limits, random names, private storage, images redrawn to strip metadata
- Link fetching: http/https only, ports 80/443, private and reserved addresses refused, connection pinned to the checked IP, each redirect rechecked, size and time limits
- Prompt injection: sources are delimited as untrusted data, the model has no tools, output is schema-requested and revalidated, text facts need a matching quote, and nothing is published without owner approval. These reduce risk; they cannot guarantee prevention
- API key read from the environment, sent in a header, never stored in the database or shown in pages; AI logs hold no prompts or replies
- Security headers: nosniff, frame restrictions, referrer and permissions policies, and a limited Content-Security-Policy (it does not restrict script sources, because Alpine.js needs evaluation)

Before a real production launch: use HTTPS, set `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`, point the web root at `public/`, add malware scanning for uploads, and restrict registration if needed.

## Screenshots

None yet, because the application has not run. After setup, save real screenshots in `docs/screenshots/` and link them here: landing page, dashboard, fact conflict, editor, mobile preview and a published site.

## AI usage disclosure

The application code, tests and documentation were generated by Claude, an AI model by Anthropic, working from the owner's written specification. *(Edit this section before submission to describe what you reviewed, tested and changed yourself.)* The running application uses Google Gemini to extract facts and write website copy; people approve facts and review text before publishing.
#   a i - w e b s i t e - b u i l d e r  
 