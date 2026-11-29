# Verification report and requirement checklist

## Actually run

| Check | Result | What it does **not** prove |
|---|---|---|
| `php -l` on PHP files (PHP 8.3.6) | No syntax errors | That classes, methods or Laravel APIs behave correctly. Linting `.blade.php` does not compile Blade |
| `tests/Unit` with **PHPUnit 9.6.17** (Ubuntu package) and a small temporary autoloader | 33 tests, 160 assertions passed | They have not run under the project's PHPUnit 12. They cover `app/Core` only |
| `npm install` and `npm run build` | Build succeeded; npm reported 0 known vulnerabilities at install time | That Alpine behaviour works on the pages |
| Custom static check: route names, route actions, view names, project class imports, some Blade block pairs | No problems; it caught three deliberately planted faults | It is not a Blade compiler or type checker |
| Screenshots of the compiled **site CSS** on a hand-written sample page (1280 and 390 px viewed; 768 px captured) | No horizontal overflow at 1280, 768 or 390; viewed layouts looked correct | Blade templates, application screens, other styles |
| Palette contrast (in unit tests) | Tested colour pairs meet 4.5:1 | A full accessibility audit |
| Clean extraction of the packaged zip, then `npm ci` and `npm run build` (on Linux) | Succeeded | The same on Windows |
| Selected Laravel APIs and nested route-binding names read against `laravel/framework` 13.x source (commit `1f4b7cd`) | The items looked up exist as used | Most framework calls were not checked, and nothing was executed |
| Loading `config/database.php` on PHP 8.3.6 with small stand-ins for Laravel helpers | Loaded without error | A database connection |

The unit tests cover: URL blocking, robots rules, HTML and CSV extraction, hidden-text removal, injection filtering, evidence checks, conflicts, same-name matching, the claim check, section building, protection of facts from AI edits, and rejected-value detection.

## Not verified

- `composer install`, dependency resolution, application boot
- Migrations, seeder and MySQL schema (MySQL was installed here, but no schema was run)
- Every `tests/Feature` test (35 tests, written, never run)
- Blade rendering and all application screens
- Authentication, authorisation, CSRF, rate limits, headers in a running app
- Uploads, image processing, PDF parsing
- Live website fetching, including the IP pinning and size limit
- The live Gemini API: model name, request format and response handling
- Alpine interactions, upload progress, dialogs, device preview
- Publishing and public access, tunnel use, anything on Windows

The security design was reviewed by its author only. There has been no independent review or penetration test.

## Requirement checklist

**"Written"** means the code exists. Unless marked "core tested", it has **not** been run. Nothing is confirmed complete as a working feature yet.

### Written (awaiting verification)

| Requirement | Notes |
|---|---|
| Landing page with illustrative examples and no affiliation claim | |
| Register, login, logout, dashboard, ownership | Feature tests written |
| Multi-step intake, drafts, server validation | |
| Secure upload of PDF, images, CSV with progress | |
| Fact provenance fields | Extraction parts core tested |
| Conflict resolution with custom value | Detection core tested |
| Prompt-injection defences | Core tested |
| Gemini service: timeout, retry, quota, invalid reply, logging | Mocked feature tests written |
| Website sections and omission of unsupported ones | Core tested |
| Five styles, six palettes, category layouts | CSS partly viewed |
| Editor: edit, add, remove, reorder, theme, images, save status | |
| Section regeneration with review | |
| Desktop, tablet, mobile preview | |
| Publish, unpublish, republish, slug, meta, 404 | |
| Dashboard counts, previews, delete with confirmation | |
| Migrations with keys and indexes; seeder | |
| README, DECISIONS, `.env.example`, Windows guide, demo plan | README lacks screenshots |

### Partially implemented

| Requirement | What is missing |
|---|---|
| Research of public web pages | One linked page only; no search or crawling |
| Social media research | Never fetched; owner pastes text |
| Google Business listing research | Never fetched; owner pastes text; no official API |
| Duplicate business detection | Compares the owner's sources; does not discover other candidates |
| Use of selected photos in AI generation | Only photo descriptions are sent; the site displays the photos |
| Testing | Core tests run; feature tests never run |
| "Never invent facts" | Enforced for AI-placed structured fields; prose check is heuristic; owner edits are not checked |

### Not implemented or still to do by you

- Real application screenshots
- Demo video with two real businesses
- Public hosting (tunnel instructions only)
- `composer.lock`
