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
│   ├
