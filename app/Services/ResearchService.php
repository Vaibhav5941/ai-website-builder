<?php

namespace App\Services;

use App\Core\CsvPriceList;
use App\Core\IdentityMatcher;
use App\Models\BusinessProject;
use App\Models\BusinessSource;
use App\Models\UploadedFileRecord;
use App\Services\Gemini\AiFactExtractor;
use App\Services\Gemini\GeminiException;
use App\Services\Research\PlatformDetector;
use App\Services\Research\SourceAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;

class ResearchService
{
    /** @param iterable<SourceAdapter> $adapters */
    public function __construct(
        private FactService $facts,
        private AiFactExtractor $ai,
        private iterable $adapters,
    ) {}

    /** Records what the owner typed as confirmed facts. */
    public function syncOwnerFacts(BusinessProject $project): void
    {
        $profile = $project->profile()->firstOrFail();
        $values = [
            'business_name' => $project->name, 'description' => $profile->description, 'phone' => $profile->phone,
            'email' => $profile->email, 'address' => $profile->address, 'website' => $profile->website_url,
        ];
        $facts = [];
        foreach ($values as $key => $value) {
            if (filled($value)) {
                $facts[] = ['fact_key' => $key, 'value' => $value, 'confidence' => 'high', 'evidence' => 'Entered in the business form'];
            }
        }
        foreach ($profile->social_links ?? [] as $link) {
            $facts[] = ['fact_key' => 'social', 'value' => $link, 'confidence' => 'high', 'evidence' => 'Entered in the business form'];
        }
        $source = $project->sources()->firstOrCreate(['type' => 'user_form'],
            ['label' => 'Business form (provided by owner)', 'status' => 'read', 'match_status' => 'matched']);
        $source->update(['fetched_at' => now()]);
        $this->facts->replaceSourceFacts($project, $source, $facts, 'confirmed');
    }

    /** Reads every link and document. One failure never stops or erases the others. */
    public function run(BusinessProject $project): void
    {
        $this->syncOwnerFacts($project);
        $profile = $project->profile()->firstOrFail();

        $links = [];
        if ($profile->website_url) {
            $links[$profile->website_url] = 'website';
        }
        if ($profile->google_listing_url) {
            $links[$profile->google_listing_url] = 'google_listing';
        }
        foreach ($profile->social_links ?? [] as $url) {
            $links[$url] = 'social';
        }
        // Drop sources for links the owner has since removed (their facts cascade).
        $project->sources()->whereIn('type', ['website', 'social', 'google_listing'])
            ->whereNotIn('url', array_keys($links))->delete();

        foreach ($links as $url => $declared) {
            $this->researchLink($project, (string) $url, PlatformDetector::typeFor((string) $url, $declared));
        }
        foreach ($project->files()->whereIn('kind', ['document', 'price_list'])->get() as $file) {
            $this->researchFile($project, $file);
        }
        $this->facts->syncConflicts($project);
    }

    private function researchLink(BusinessProject $project, string $url, string $type): void
    {
        $source = $project->sources()->firstOrNew(['url' => $url]);
        // Text the owner pasted must not be wiped by running research again.
        if ($source->exists && $source->status === 'read' && str_starts_with((string) $source->status_message, 'Pasted')) {
            return;
        }
        $source->fill(['type' => $type, 'label' => $url, 'status' => $source->status ?: 'pending',
            'match_status' => $source->match_status ?: 'needs_confirmation'])->save();

        try {
            $adapter = collect($this->adapters)->first(fn (SourceAdapter $a) => $a->supports($type));
            $result = $adapter->research($url);
        } catch (Throwable $e) {
            Log::warning('Research adapter failed', ['source' => $source->id, 'exception' => $e::class]);
            $source->update(['status' => 'failed', 'status_message' => 'This link could not be processed. Paste the details instead.']);

            return;
        }
        if ($result->status !== 'read') {
            // Keep facts from an earlier successful read; say plainly that this attempt failed.
            $source->update(['status' => $result->status, 'status_message' => mb_substr($result->message, 0, 500), 'fetched_at' => now()]);

            return;
        }
        $this->ingestText($project, $source, $result->text, $result->identity, $result->facts, $result->message);
    }

    /** Text the owner copied from a page the app could not (or may not) read. */
    public function ingestPastedText(BusinessProject $project, BusinessSource $source, string $text): void
    {
        $this->ingestText($project, $source, $text, [], [], 'Pasted by the owner from this link; not read by the app.');
    }

    private function ingestText(BusinessProject $project, BusinessSource $source, string $text, array $identity, array $facts, string $message): void
    {
        if ($this->ai->isAvailable()) {
            try {
                $facts = array_merge($facts, $this->ai->fromText($project, $text));
            } catch (GeminiException $e) {
                $message .= ' AI extraction failed: '.$e->getMessage().' Run research again to retry.';
            }
        } else {
            $message .= ' AI is not configured, so only structured data was extracted.';
        }
        foreach (['business_name' => 'name', 'phone' => 'phone', 'address' => 'address'] as $key => $field) {
            $values = array_values(array_unique(array_column(array_filter($facts, fn ($f) => $f['fact_key'] === $key), 'value')));
            if (empty($identity[$field]) && count($values) === 1) {
                $identity[$field] = $values[0];
            }
        }
        $this->assessIdentity($project, $source, $identity);
        $source->fill(['status' => 'read', 'status_message' => mb_substr($message, 0, 500),
            'content' => mb_substr($text, 0, 20000), 'fetched_at' => now()])->save();
        $this->facts->replaceSourceFacts($project, $source, $facts);
    }

    private function researchFile(BusinessProject $project, UploadedFileRecord $file): void
    {
        $source = $project->sources()->firstOrCreate(['uploaded_file_id' => $file->id],
            ['type' => 'upload', 'label' => $file->original_name, 'status' => 'pending', 'match_status' => 'matched']);
        if ($source->status === 'read') {
            return; // Uploaded files never change, so a successful read is not repeated.
        }
        try {
            $bytes = Storage::disk('local')->get($file->disk_path);
            if ($bytes === null) {
                throw new \RuntimeException('Stored file is missing.');
            }
            if ($file->mime_type === 'text/csv') {
                $facts = CsvPriceList::parse($bytes);
                $message = $facts ? 'CSV price list read.' : 'No rows found. The CSV needs "item" (or "name") and "price" columns.';
                $this->finishFile($project, $file, $source, $facts, $message, $facts !== []);

                return;
            }
            $text = $file->mime_type === 'application/pdf' ? $this->pdfText($bytes) : '';
            if (! $this->ai->isAvailable()) {
                $this->finishFile($project, $file, $source, [], 'AI is not configured, so facts could not be extracted from this file.', false);

                return;
            }
            if (mb_strlen($text) >= 30) {
                $this->assessIdentity($project, $source, [], true);
                $facts = $this->ai->fromText($project, $text);
                $names = array_column(array_filter($facts, fn ($f) => $f['fact_key'] === 'business_name'), 'value');
                if (count($names) === 1) {
                    $this->assessIdentity($project, $source, ['name' => $names[0]], true);
                }
                $source->content = mb_substr($text, 0, 20000);
                $message = 'Text read and facts extracted.';
            } else {
                $facts = $this->ai->fromBinary($project, $bytes, $file->mime_type);
                $names = array_column(array_filter($facts, fn ($f) => $f['fact_key'] === 'business_name'), 'value');
                $this->assessIdentity($project, $source, count($names) === 1 ? ['name' => $names[0]] : [], true);
                $message = 'Read visually by AI. These facts cannot be machine-checked: compare each one with the file.';
            }
            $this->finishFile($project, $file, $source, $facts, $message, true);
        } catch (GeminiException $e) {
            $this->finishFile($project, $file, $source, null, $e->getMessage().' Your file is saved; run research again to retry.', false);
        } catch (Throwable $e) {
            Log::warning('File processing failed', ['file' => $file->id, 'exception' => $e::class]);
            $this->finishFile($project, $file, $source, null, 'This file could not be processed. Add its details as facts yourself.', false);
        }
    }

    private function finishFile(BusinessProject $project, UploadedFileRecord $file, BusinessSource $source, ?array $facts, string $message, bool $ok): void
    {
        $status = $ok ? 'read' : 'failed';
        $source->fill(['status' => $status, 'status_message' => mb_substr($message, 0, 500), 'fetched_at' => now()])->save();
        $file->update(['status' => $ok ? 'processed' : 'failed', 'status_message' => mb_substr($message, 0, 500)]);
        if ($facts !== null) {
            $this->facts->replaceSourceFacts($project, $source, $facts);
        }
    }

    private function pdfText(string $bytes): string
    {
        $config = new Config;
        $config->setRetainImageContent(false);
        $config->setDecodeMemoryLimit(20 * 1024 * 1024);
        try {
            return trim(mb_substr((new Parser([], $config))->parseContent($bytes)->getText(), 0, 20000));
        } catch (Throwable) {
            return ''; // Unparseable or scanned: fall back to visual reading.
        }
    }

    /**
     * Quarantines sources that may describe another business. An owner's earlier decision is kept.
     * Owner uploads are trusted unless they clearly name something else.
     */
    private function assessIdentity(BusinessProject $project, BusinessSource $source, array $identity, bool $ownerUpload = false): void
    {
        if (($source->match_details['decided_by_owner'] ?? false) === true) {
            return;
        }
        $profile = $project->profile()->firstOrFail();
        $result = IdentityMatcher::compare([
            'name' => $project->name, 'city' => $profile->city, 'phone' => $profile->phone, 'address' => $profile->address,
            'domain' => $profile->website_url,
        ], $identity);
        // For the owner's own website the domain "match" is circular, so it does not count as proof.
        if ($source->url !== null && $source->url === $profile->website_url) {
            $result = IdentityMatcher::compare(['name' => $project->name, 'city' => $profile->city,
                'phone' => $profile->phone, 'address' => $profile->address], $identity);
        }
        $trusted = $ownerUpload ? $result['differing'] === [] : $result['verdict'] === IdentityMatcher::MATCH;
        $source->identity = $identity;
        $source->match_details = $result;
        $source->match_status = $trusted ? 'matched' : 'needs_confirmation';
    }
}
