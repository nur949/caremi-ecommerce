<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Picks the provider the admin chose in Settings > AI sales chat. Gemini (free tier) is the
 * default. OpenAI is paid, so it is only used when the admin selects it, or when the admin
 * has switched on "use OpenAI when Gemini fails". It is never used silently.
 */
class AiModel
{
    /** Once the backup answered, the rest of this message stays on it. */
    protected bool $onBackup = false;

    public function __construct(protected GeminiClient $gemini, protected OpenAiClient $openai) {}

    public static function provider(): string
    {
        return setting('ai_provider', 'gemini') === 'openai' ? 'openai' : 'gemini';
    }

    public static function configured(): bool
    {
        return self::provider() === 'openai' ? OpenAiClient::configured() : GeminiClient::configured();
    }

    protected static function backupAllowed(): bool
    {
        return self::provider() === 'gemini' && setting('ai_openai_fallback', '0') === '1' && OpenAiClient::configured();
    }

    public function generate(string $system, array $contents, array $functions = []): array
    {
        if (self::provider() === 'openai') {
            return $this->openai->generate($system, $contents, $functions);
        }

        if (! $this->onBackup) {
            try {
                return $this->gemini->generate($system, $contents, $functions);
            } catch (RuntimeException $e) {
                if (! self::backupAllowed()) {
                    throw $e;
                }
                Log::info('Gemini unavailable, answering with the OpenAI backup', ['code' => $e->getCode()]);
            }
        }

        $this->onBackup = true;

        return $this->openai->generate($system, $contents, $functions);
    }
}
