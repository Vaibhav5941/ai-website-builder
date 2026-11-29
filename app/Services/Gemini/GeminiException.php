<?php

namespace App\Services\Gemini;

use RuntimeException;

/** The message is always safe to show to the user. */
class GeminiException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }

    public static function make(string $code): self
    {
        return new self($code, match ($code) {
            'not_configured' => 'AI is not set up yet. Add GEMINI_API_KEY to the .env file.',
            'quota' => 'The AI service quota or rate limit has been reached. Wait a while, then try again.',
            'auth' => 'The AI service rejected the API key or its permissions. Check GEMINI_API_KEY.',
            'model' => 'The configured AI model is not available. Check GEMINI_MODEL in .env.',
            'bad_request' => 'The AI service rejected the request. Check the model setting and file sizes.',
            'timeout' => 'The AI service did not respond in time. Please try again.',
            'invalid_response' => 'The AI returned a response that could not be used. Please try again.',
            'blocked' => 'The AI service declined to produce this content.',
            default => 'The AI service is temporarily unavailable. Please try again.',
        });
    }
}
