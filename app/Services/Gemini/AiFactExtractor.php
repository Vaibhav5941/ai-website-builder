<?php

namespace App\Services\Gemini;

use App\Core\FactCatalog;
use App\Core\UntrustedContent;
use App\Models\BusinessProject;
use Illuminate\Support\Str;

class AiFactExtractor
{
    public function __construct(private GeminiClient $client) {}

    public function isAvailable(): bool
    {
        return $this->client->isConfigured();
    }

    /** @return array<int,array> verified facts */
    public function fromText(BusinessProject $project, string $text): array
    {
        $nonce = Str::lower(Str::random(16));
        $parts = [['text' => $this->task($project)."\n\n".UntrustedContent::wrap($text, $nonce)]];

        return UntrustedContent::filterAiFacts($this->call($project, $parts), mb_substr($text, 0, 20000));
    }

    /** For images and scanned PDFs. Results cannot be machine-verified, so they are low confidence. */
    public function fromBinary(BusinessProject $project, string $bytes, string $mime): array
    {
        $parts = [
            ['text' => $this->task($project).' The attached file is the untrusted source.'],
            ['inlineData' => ['mimeType' => $mime, 'data' => base64_encode($bytes)]],
        ];

        return UntrustedContent::filterAiFacts($this->call($project, $parts), null);
    }

    private function task(BusinessProject $project): string
    {
        return 'Extract facts about the business named '.json_encode($project->name).' in '
            .json_encode($project->profile->city).'. For a price, set item_label to the item name and value to the price. '
            .'List each priced item\'s name as a service or product fact too. Use "highlight" only for claims stated outright. '
            .'Use "testimonial" only for text presented as a real customer\'s words.';
    }

    private function call(BusinessProject $project, array $parts): array
    {
        $schema = [
            'type' => 'object',
            'properties' => ['facts' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'properties' => [
                    'fact_key' => ['type' => 'string', 'enum' => array_keys(FactCatalog::TYPES)],
                    'item_label' => ['type' => 'string'],
                    'value' => ['type' => 'string'],
                    'evidence' => ['type' => 'string'],
                ],
                'required' => ['fact_key', 'value', 'evidence'],
            ]]],
            'required' => ['facts'],
        ];
        $data = $this->client->generateJson($project, 'extract_facts', UntrustedContent::SYSTEM_RULES, $parts, $schema);
        if (! is_array($data['facts'] ?? null)) {
            throw GeminiException::make('invalid_response');
        }

        return $data['facts'];
    }
}
