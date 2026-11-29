# Decisions

## Major decisions and reasons

**1. AI is not trusted as a source of facts.** Gemini writes only whitelisted copy fields. `SiteComposer` places approved contact details, prices, hours and testimonials. AI cannot add, rename or reprice list items. A prompt alone can't guarantee "never invent"; code can enforce it for structured fields. *Trade-off:* plainer copy, and `GroundingGuard` sometimes rejects harmless words. Free prose can still contain unsupported ideas it does not recognise, so owner review stays mandatory.

**2. Plain PHP core (`app/Core`).** The rules that matter most are easy to read and test alone. It also let them be tested while Laravel was unavailable.

**3. Evidence quotes for AI extraction.** For text, a fact survives only if its quote and value occur in the source. This blocks many hallucinations, but also drops facts the model reformatted. It proves the text is present, not that it is true or about this business.

**4. Fact approval is explicit.** What the owner types is approved. Everything extracted starts pending. *Trade-off:* extra clicks, eased by bulk approval.

**5. Identity matching leans towards asking.** A name alone never matches. A different city or detail sets a web source aside. A confirmed source's differing values then become conflicts.

**6. No automated reading of social networks or Google listings.** Their access restrictions and terms make scraping inappropriate. Pasting is honest and reliable. Pasted facts are labelled as pasted by the owner from that link; the app can't prove where the text came from.

**7. Published snapshot.** The public page renders a stored copy, so drafts can't leak and republishing is deliberate.

**8. Review before replacing a section.** Regeneration creates a proposal. It is refused if the section changed after the proposal was made.

**9. Synchronous requests, no queue.** Simpler to run and demo. *Trade-off:* long waits and a request time limit.

**10. Blade + Alpine.js, no starter kit.** Few moving parts. Authentication uses Laravel's own guard, hashing and throttling in one small controller.

**11. Explicit Save, not autosave.** Clear "Unsaved changes" status and a warning before losing edits.

**12. Private file storage.** Files are served by routes that check ownership or published membership, so no `storage:link` is needed on Windows.

**13. Publish checks.** Publishing is blocked by open conflicts, or a known rejected value still shown in a structured field, and needs a "checked as true" tick. Free text and values typed by the owner are the owner's responsibility.

**14. One added PHP dependency**, `smalot/pdfparser`. Scanned PDFs fall back to Gemini's visual reading.

## Intentionally cut

Web search and multi-page crawling; Google Places and social APIs; queues; custom domains and hosting automation; multi-page sites; drag-and-drop page building; version restore screen; email verification and password reset; teams; translation; analytics; contact-form submissions.

## Differences from the brief

- Tables are as suggested, with `AI_generation_logs` named `ai_generation_logs` by convention.
- "Possible matches" are the businesses described by the owner's own sources, each accepted or rejected. There is no search that discovers other candidates.
- A Google listing link is stored and classified, but its content must be pasted.

## Build constraint

Packagist was blocked in the build environment. The official `laravel/laravel` template (commit `f32d701`) supplied the framework skeleton. Laravel was never installed, so framework-dependent code is unverified. No `composer.lock` exists yet.

## What to build next

1. Run everything, fix what fails, commit `composer.lock`, add CI with MySQL.
2. Official Places API adapter, following its storage and attribution terms.
3. Queued research and generation with live progress.
4. Version history with restore.
5. Password reset and email verification.
6. A second AI review pass for unsupported claims, in more languages.
7. Production deployment with HTTPS and malware scanning.

## Interview talking points

- **"How do you stop invented facts?"** Approval gate, deterministic placement, copy-field whitelist, claim check, owner review. Say plainly that the claim check is heuristic.
- **"What about prompt injection?"** Assume the model may obey. Limit what it can do: no tools, no secrets in prompts, revalidated output, evidence matching, human approval.
- **"What is SSRF and how is it handled?"** A user link could target internal services. Read `UrlGuard` and `SafeFetcher`: address checks, IP pinning, redirect rechecks.
- **"How is one user kept out of another's data?"** `BusinessProjectPolicy` plus `scopeBindings()` in `routes/web.php`.
- **"What would you improve?"** Use the list above.

Read each file you mention, and describe only what you have personally run and understood.
