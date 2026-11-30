# AI Website Builder

**Build professional business websites with AI — without writing code.**

AI Website Builder is a Laravel-based web application that helps business owners create, customise, preview and publish websites using their own business information.

Users can enter business details, upload documents, review extracted facts, generate website content with Google Gemini, edit individual sections and publish their websites.

**Core principle: AI must not invent business facts.** Only approved and verified information is used on the generated website.

---

## Project Overview

Small businesses often need a professional website but may not have the technical knowledge or resources to build one.

AI Website Builder simplifies this process through a guided seven-step workflow:

1. Enter business information.
2. Upload business documents, price lists or photos.
3. Research available business information.
4. Review and approve extracted facts.
5. Generate a website using AI.
6. Edit and customise website sections.
7. Preview, publish, republish or unpublish the website.

## Key Features

### Business Management
- User registration, login and logout.
- Dashboard for managing business projects.
- Business information forms and saved drafts.
- Individual project ownership and access protection.

### Document Upload and Research
- PDF, CSV, JPG, PNG and WebP uploads.
- Extract business information from supported documents.
- Read the single public webpage supplied by the business owner.
- Respect website `robots.txt` rules.
- Store facts with their source, confidence and approval status.

### Fact Verification
- Review and approve extracted business information.
- Detect possible duplicate businesses.
- Identify conflicting business information.
- Resolve conflicts using source values or custom information.
- Prevent unapproved or conflicting facts from reaching the website.

### AI Website Generation
- Google Gemini API integration.
- Generate website copy using approved business facts.
- Reject unsupported AI-generated claims.
- Regenerate individual sections.
- Review generated content before accepting changes.

### Website Editor
- Edit headings, descriptions, products, services and prices.
- Add, remove, hide and reorder sections.
- Customise design styles and colour palettes.
- Manage website content and images.
- Preview desktop, tablet and mobile layouts.

### Publishing
- Publish websites using unique business URLs.
- Edit and republish websites.
- Unpublish websites when required.
- Keep unpublished draft changes separate from published content.

---

## Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP, Laravel 13 |
| Database | MySQL 8 |
| Frontend | Blade, Alpine.js |
| Styling | Tailwind CSS 4 |
| Build Tool | Vite 8 |
| AI Integration | Google Gemini API |
| PDF Processing | smalot/pdfparser |
| Testing | PHPUnit 12 |

## Architecture

The application follows a modular Laravel architecture.

```text
app/
├── Core/
│   ├── FactNormalizer.php
│   ├── IdentityMatcher.php
│   ├── ConflictFinder.php
│   ├── GroundingGuard.php
│   ├── SiteComposer.php
│   ├── SectionSchema.php
│   └── UrlGuard.php
│
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   └── Requests/
│
├── Models/
│
└── Services/
    ├── Gemini/
    ├── Research/
    ├── Files/
    ├── FactService.php
    ├── ResearchService.php
    ├── WebsiteService.php
    └── PublishService.php

database/
├── migrations/
├── factories/
└── seeders/

resources/
├── css/
├── js/
└── views/

routes/
└── web.php

tests/
├── Feature/
└── Unit/
```

### Application Workflow

```text
Business Information
        |
        v
Document Upload & Research
        |
        v
Fact Extraction
        |
        v
Owner Review & Approval
        |
        v
AI Website Generation
        |
        v
Website Editor
        |
        v
Preview & Publishing
```

Only approved facts are passed into the website composition process. AI-generated content is validated before it can be accepted.

---

## Installation and Setup

### Prerequisites

- PHP 8.3 or newer
- Composer 2
- Node.js 22.12 or newer
- MySQL 8
- Required PHP extensions: curl, dom, exif, fileinfo, gd, mbstring, openssl, pdo_mysql and zip.

### 1. Clone the repository

```bash
git clone https://github.com/Vaibhav5941/ai-website-builder.git

cd ai-website-builder
```

### 2. Install dependencies

```bash
composer install
npm ci
```

### 3. Configure environment

```bash
cp .env.example .env
```

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 4. Create MySQL databases

```sql
CREATE DATABASE ai_website_builder
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

CREATE DATABASE ai_website_builder_test
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Update your `.env` file:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_website_builder
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password

GEMINI_API_KEY=your_gemini_api_key
```

Never commit your actual `.env` file or API key.

### 5. Run migrations and seed the database

```bash
php artisan migrate --seed
```

The seeder creates a local demo account and prints its generated password in the terminal.

### 6. Build frontend assets

```bash
npm run build
```

### 7. Start the application

```bash
php artisan serve
```

Open:

http://127.0.0.1:8000

For detailed Windows setup instructions, see [Windows Setup Guide](docs/WINDOWS_SETUP.md).

---

## Google Gemini API Configuration

The application uses Google Gemini for business fact extraction and website content generation.

1. Create an API key through [Google AI Studio](https://aistudio.google.com/apikey).
2. Add the key to your `.env` file.
3. Configure the Gemini model using `GEMINI_MODEL`.
4. Clear the Laravel configuration cache.

```bash
php artisan config:clear
```

Review Google's current API documentation, pricing and usage limits before using the integration.

Documents and relevant business information may be sent to the Gemini API. Do not upload confidential or sensitive records.

---

## Testing and Verification

The project has been tested locally.

| Verification | Result |
|---|---|
| Composer dependencies | Successful |
| Database migrations | Successful |
| Database seeding | Successful |
| Frontend dependencies | Successful |
| Vite production build | Successful |
| Laravel automated tests | 68 passed |
| Test assertions | 337 passed |
| Local application launch | Successful |
| Website creation and publishing | Manually verified |

Run automated tests:

```bash
php artisan config:clear
php artisan test
```

**Latest test result: 68 tests passed, 337 assertions.**

Tests use the separate `ai_website_builder_test` database. Never configure automated tests to use your main database.

See [Verification Details](docs/VERIFICATION.md).

---

## Demo Scenarios

The application supports different business categories.

### 1. Sharma Bakery
- Category: Retail Shop
- Location: Bhopal
- Business type: Product-based
- Example products: Chocolate Cake, Black Forest Cake, Pastries and Cookies.
- Demonstrates product listings, pricing and website publishing.

### 2. GlowUp Beauty Salon
- Category: Salon or Beauty
- Location: Bhopal
- Business type: Service-based
- Example services: Haircut, Hair Styling, Facial, Hair Spa and Bridal Makeup.
- Demonstrates service listings, design customisation and AI-generated website content.

All demonstration prices and business details should be treated as sample information unless independently verified.

---
## Screenshots

### Dashboard
![Dashboard](docs/screenshots/dashboard.png)

### Sharma Bakery Website
![Sharma Bakery](docs/screenshots/bakery-website.png)
![Sharma Bakery](docs/screenshots/bakery-website-offer.png)

### GlowUp Beauty Salon Website
![GlowUp Salon](docs/screenshots/salon-website.png)
![GlowUp Salon](docs/screenshots/salon-price.png)
![GlowUp Salon](docs/screenshots/salon-contact.png)
## Security Considerations

Security is an important part of the application.

- Laravel authentication and password hashing.
- Login and registration rate limiting.
- Project ownership and access control.
- CSRF protection and server-side validation.
- Secure file uploads with type and size validation.
- Random file names and private file storage.
- URL validation and protection against private-network requests.
- Prompt-injection safeguards for untrusted research content.
- Validation of AI-generated website content.
- API keys stored in environment variables.

These safeguards reduce risks but do not guarantee complete protection.

Before production deployment:
- Enable HTTPS.
- Set `APP_ENV=production`.
- Set `APP_DEBUG=false`.
- Configure secure session cookies.
- Restrict public registration if required.
- Configure production database credentials.
- Review upload security and API usage limits.

---

## Known Limitations

- Research reads only the single public page supplied by the owner; it does not perform general web searches.
- JavaScript-heavy websites may not provide extractable content.
- Social media and Google Business listing links are not automatically fetched.
- Fact verification includes heuristic checks and is not a guarantee of factual accuracy.
- AI features require a valid Gemini API key.
- Custom domains and external hosting are not configured automatically.
- The application interface and generated website structure are currently in English.

---

## Project Documentation

- [Windows Setup Guide](docs/WINDOWS_SETUP.md)
- [Verification Details](docs/VERIFICATION.md)
- [Technical Decisions](DECISIONS.md)
- [Demo Plan](docs/DEMO_PLAN.md)

---

## Future Improvements

- More research providers and official business data integrations.
- Additional website templates and themes.
- Improved multilingual website generation.
- Custom domain support.
- Enhanced image management.
- Production deployment and hosting automation.
- More advanced business analytics.

---

## Author

**Vaibhav Gupta**

GitHub: [Vaibhav5941](https://github.com/Vaibhav5941)

---

## AI Usage Disclosure

AI assistance was used during the development process. The application integrates Google Gemini to assist with fact extraction and website copy generation. Business owners remain responsible for reviewing and approving information before publication.

---

**AI Website Builder — Turning business information into professional websites.**
