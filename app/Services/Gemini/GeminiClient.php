<?php

namespace App\Services\Gemini;

use App\Models\AiGenerationLog;
use App\Models\BusinessProject;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/** Transport only: sends a request and returns decoded JSON. No business rules live here. */
class GeminiClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @param  array<int,array>  $parts
     * @return array<mixed>
     *
     * @throws GeminiException
     */
    public function generateJson(BusinessProject $project, string $operation, string $system, array $parts, array $schema): array
    {
        $config = config('services.gemini');
        $started = microtime(true);
        $usage = [];
        try {
            if (! $this->isConfigured()) {
                throw GeminiException::make('not_configured');
            }
            if (! preg_match('/^[a-zA-Z0-9.\-_]+$/', $config['model'])) {
                throw GeminiException::make('model');
            }
            $body = $this->send($config, [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => [
                    'responseFormat' => ['text' => ['mimeType' => 'APPLICATION_JSON', 'schema' => $schema]],
                ],
            ]);
            $usage = $body['usageMetadata'] ?? [];
            $data = $this->decode($body);
            $this->log($project, $operation, 'success', null, $started, $usage);

            return $data;
        } catch (GeminiException $e) {
            $this->log($project, $operation, 'failed', $e->errorCode, $started, $usage);
            throw $e;
        }
    }

    private function send(array $config, array $payload): array
    {
        $attempts = max(1, min(4, $config['attempts']));
        for ($attempt = 1; ; $attempt++) {
            $code = null;
            try {
                // The key travels in a header so it can never appear in a logged URL.
                $response = Http::withHeaders(['x-goog-api-key' => $config['key']])
                    ->connectTimeout(10)->timeout($config['timeout'])->asJson()->acceptJson()
                    ->post("{$config['base_url']}/models/{$config['model']}:generateContent", $payload);

                if ($response->successful()) {
                    return (array) $response->json();
                }
                $status = $response->status();
                $code = match (true) {
                    $status === 429 => 'quota',
                    in_array($status, [401, 403], true) => 'auth',
                    $status === 404 => 'model',
                    $status >= 500 => 'unavailable',
                    default => 'bad_request',
                };
            } catch (ConnectionException) {
                $code = 'timeout';
            }

            // A timed-out call is not retried: it would exceed the web request's time budget.
            if ($attempt >= $attempts || ! in_array($code, ['quota', 'unavailable'], true)) {
                throw GeminiException::make($code);
            }
            Sleep::for($attempt * 2)->seconds();
        }
    }

    private function decode(array $body): array
    {
        $candidate = $body['candidates'][0] ?? null;
        if ($candidate === null) {
            throw GeminiException::make(isset($body['promptFeedback']['blockReason']) ? 'blocked' : 'invalid_response');
        }
        if (($candidate['finishReason'] ?? 'STOP') !== 'STOP') {
            throw GeminiException::make($candidate['finishReason'] === 'SAFETY' ? 'blocked' : 'invalid_response');
        }
        $text = '';
        foreach ($candidate['content']['parts'] ?? [] as $part) {
            if (empty($part['thought'])) {
                $text .= $part['text'] ?? '';
            }
        }
        $text = preg_replace('/^\s*```(?:json)?\s*|\s*```\s*$/', '', $text);
        $data = json_decode((string) $text, true);
        if (! is_array($data) || $data === []) {
            throw GeminiException::make('invalid_response');
        }

        return $data;
    }

    private function log(BusinessProject $project, string $operation, string $status, ?string $error, float $started, array $usage): void
    {
        // Prompts and responses are not stored: they contain business contact details.
        AiGenerationLog::create([
            'user_id' => $project->user_id,
            'business_project_id' => $project->id,
            'operation' => $operation,
            'model' => mb_substr((string) config('services.gemini.model'), 0, 80),
            'status' => $status,
            'error_code' => $error,
            'duration_ms' => (int) ((microtime(true) - $started) * 1000),
            'prompt_tokens' => $usage['promptTokenCount'] ?? null,
            'output_tokens' => $usage['candidatesTokenCount'] ?? null,
        ]);
    }
}
