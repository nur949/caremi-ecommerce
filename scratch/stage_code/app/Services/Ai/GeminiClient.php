<?php

namespace App\Services\Ai;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/**
 * Thin client for the Gemini generateContent API with function calling, built for the free
 * tier: the model setting can list several free models, each one is throttled below its
 * per-minute limit, and a model that hits its quota is skipped until that quota resets.
 * The key lives encrypted in Settings > AI sales chat (or GEMINI_API_KEY in .env) and is
 * sent in a header, never in the URL, so it does not end up in access logs.
 */
class GeminiClient
{
    public const EXHAUSTED_AT = 'ai.gemini.exhausted_at';

    protected const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    protected const DEFAULT_MODEL = 'gemini-3.5-flash-lite';

    public static function configured(): bool
    {
        return self::key() !== null;
    }

    public static function key(): ?string
    {
        return secret_setting('gemini_api_key') ?: (config('services.gemini.key') ?: null);
    }

    /** @return list<string> models to try in order, from a comma separated setting */
    public static function models(): array
    {
        $models = collect(explode(',', (string) (setting('gemini_model') ?: config('services.gemini.model', self::DEFAULT_MODEL))))
            ->map(fn ($m) => trim($m))
            ->filter(fn ($m) => preg_match('/^[a-z0-9][a-z0-9.\-]{2,60}$/', $m))
            ->unique()->take(4)->values()->all();

        return $models ?: [self::DEFAULT_MODEL];
    }

    public static function model(): string
    {
        return self::models()[0];
    }

    public static function pauseKey(string $model): string
    {
        return 'ai.gemini.pause.'.$model;
    }

    /**
     * @param  list<array>  $contents  Gemini "contents" (role + parts)
     * @param  list<array>  $functions  function declarations
     * @return list<array> parts of the first candidate
     */
    public function generate(string $system, array $contents, array $functions = []): array
    {
        $key = self::key();
        if (! $key) {
            throw new RuntimeException('The AI assistant is not set up yet.');
        }

        $perMinute = max(1, (int) setting('ai_requests_per_minute', 10));
        $last = null;
        foreach (self::models() as $model) {
            if (Cache::has(self::pauseKey($model))) {
                continue;
            }
            // Stay under the free per-minute limit instead of finding it with a 429.
            if (RateLimiter::tooManyAttempts('gemini-rpm:'.$model, $perMinute)) {
                $last = new AiQuotaExceeded('The AI assistant is busy right now.');

                continue;
            }
            RateLimiter::hit('gemini-rpm:'.$model, 60);

            try {
                return $this->request($key, $model, $system, $contents, $functions);
            } catch (AiQuotaExceeded $e) {
                // Daily quotas reset at midnight Pacific time; per-minute ones within a minute.
                Cache::put(self::pauseKey($model), true, $e->daily ? CarbonImmutable::now('America/Los_Angeles')->addDay()->startOfDay() : now()->addMinute());
                $last = $e;
            } catch (RuntimeException $e) {
                $last = $e;
            }
        }

        $last ??= new AiQuotaExceeded('The AI assistant has reached its free limit for today.', daily: true);
        if ($last instanceof AiQuotaExceeded && $last->daily) {
            Cache::put(self::EXHAUSTED_AT, now()->toIso8601String(), now()->addDay());
        }

        throw $last;
    }

    protected function request(string $key, string $model, string $system, array $contents, array $functions): array
    {
        $body = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => $contents,
            'generationConfig' => array_filter(['temperature' => 0.4, 'maxOutputTokens' => 1024, 'thinkingConfig' => self::thinking($model)]),
            'safetySettings' => collect(['HARM_CATEGORY_HARASSMENT', 'HARM_CATEGORY_HATE_SPEECH', 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'HARM_CATEGORY_DANGEROUS_CONTENT'])
                ->map(fn ($c) => ['category' => $c, 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'])->all(),
        ];
        if ($functions) {
            $body['tools'] = [['functionDeclarations' => $functions]];
            $body['toolConfig'] = ['functionCallingConfig' => ['mode' => 'AUTO']];
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $key])
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout(30)
                // One retry for dropped connections and short "high demand" overloads. Quota
                // errors are never retried: on the free tier that only burns more quota.
                ->retry(2, 1000, fn ($e) => $e instanceof ConnectionException || ($e instanceof RequestException && $e->response->status() === 503), throw: false)
                ->post(sprintf(self::ENDPOINT, $model), $body);
        } catch (ConnectionException $e) {
            throw new RuntimeException('The AI assistant could not be reached.', 0, $e);
        }

        if ($response->status() === 429) {
            Log::notice('Gemini quota reached', ['model' => $model, 'quota' => $this->quotaId($response)]);

            throw new AiQuotaExceeded(daily: str_contains($this->quotaId($response), 'PerDay'));
        }
        if (! $response->successful()) {
            // Status and Google's error message only: the request body holds customer chat text.
            Log::warning('Gemini request failed', ['model' => $model, 'status' => $response->status(), 'error' => $response->json('error.message')]);

            throw new RuntimeException('The AI assistant is busy right now.', $response->status());
        }

        $parts = $response->json('candidates.0.content.parts');

        return is_array($parts) ? array_values($parts) : [];
    }

    protected function quotaId(Response $response): string
    {
        foreach ((array) $response->json('error.details', []) as $detail) {
            foreach ((array) ($detail['violations'] ?? []) as $violation) {
                if (! empty($violation['quotaId'])) {
                    return (string) $violation['quotaId'];
                }
            }
        }

        return '';
    }

    /**
     * A sales chat needs speed more than deep reasoning, so thinking is kept at the lowest
     * level each model family allows (2.5 Pro cannot switch it off completely). This also
     * keeps output tokens, and so free quota, low.
     */
    protected static function thinking(string $model): ?array
    {
        return match (true) {
            str_starts_with($model, 'gemini-3') => ['thinkingLevel' => str_contains($model, 'pro') ? 'low' : 'minimal'],
            str_starts_with($model, 'gemini-2.5-pro') => ['thinkingBudget' => 128],
            str_starts_with($model, 'gemini-2.5') => ['thinkingBudget' => 0],
            default => null,
        };
    }
}
