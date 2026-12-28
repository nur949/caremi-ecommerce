<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * OpenAI Chat Completions with tool calling, used as the backup model. It takes and returns the
 * same Gemini-shaped data as GeminiClient (contents with functionCall / functionResponse parts),
 * so SalesAgent can switch between the two in the middle of a conversation.
 */
class OpenAiClient
{
    protected const ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    public static function configured(): bool
    {
        return self::key() !== null;
    }

    public static function key(): ?string
    {
        return secret_setting('openai_api_key') ?: (config('services.openai.key') ?: null);
    }

    public static function model(): string
    {
        $model = (string) (setting('openai_model') ?: config('services.openai.model', 'gpt-4.1-mini'));

        return preg_match('/^[a-z0-9][a-z0-9.\-]{2,60}$/', $model) ? $model : 'gpt-4.1-mini';
    }

    /**
     * @param  list<array>  $contents  Gemini "contents" (role + parts)
     * @param  list<array>  $functions  Gemini function declarations
     * @return list<array> Gemini-style parts
     */
    public function generate(string $system, array $contents, array $functions = []): array
    {
        $key = self::key();
        if (! $key) {
            throw new RuntimeException('The backup AI assistant is not set up.');
        }

        $model = self::model();
        $body = [
            'model' => $model,
            'messages' => [['role' => 'system', 'content' => $system], ...$this->messages($contents)],
            'max_completion_tokens' => 1024,
        ];
        // Reasoning models (gpt-5, o-series) only accept the default temperature.
        if (! preg_match('/^(gpt-5|o\d)/', $model)) {
            $body['temperature'] = 0.4;
        }
        if ($functions) {
            $body['tools'] = array_map(fn ($f) => ['type' => 'function', 'function' => [
                'name' => $f['name'],
                'description' => $f['description'] ?? '',
                'parameters' => $this->schema($f['parameters'] ?? ['type' => 'OBJECT', 'properties' => new \stdClass]),
            ]], $functions);
            $body['tool_choice'] = 'auto';
        }

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout(30)
                ->retry(2, 1500, fn ($e) => $e instanceof ConnectionException || ($e instanceof RequestException && in_array($e->response->status(), [429, 500, 503], true)), throw: false)
                ->post(self::ENDPOINT, $body);
        } catch (ConnectionException $e) {
            throw new RuntimeException('The backup AI assistant could not be reached.', 0, $e);
        }

        if (! $response->successful()) {
            Log::warning('OpenAI request failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            throw new RuntimeException('The backup AI assistant is busy right now.', $response->status());
        }

        $message = (array) $response->json('choices.0.message', []);
        $parts = [];
        if (filled($message['content'] ?? null)) {
            $parts[] = ['text' => (string) $message['content']];
        }
        foreach ((array) ($message['tool_calls'] ?? []) as $call) {
            $args = json_decode((string) ($call['function']['arguments'] ?? ''), true);
            $parts[] = ['functionCall' => ['name' => (string) ($call['function']['name'] ?? ''), 'args' => is_array($args) ? $args : []]];
        }

        return $parts;
    }

    /** Gemini contents to OpenAI messages. Tool call ids are rebuilt from position. */
    protected function messages(array $contents): array
    {
        $messages = [];
        foreach (array_values($contents) as $i => $content) {
            $parts = $content['parts'] ?? [];
            $text = trim(collect($parts)->reject(fn ($p) => ! empty($p['thought']))->pluck('text')->filter()->implode("\n"));
            $calls = array_values(array_filter($parts, fn ($p) => isset($p['functionCall']['name'])));
            $results = array_values(array_filter($parts, fn ($p) => isset($p['functionResponse']['name'])));

            if (($content['role'] ?? 'user') === 'model') {
                // OpenAI rejects a tool call without a matching result, so only keep the answered ones.
                $answered = count(array_filter($contents[$i + 1]['parts'] ?? [], fn ($p) => isset($p['functionResponse'])));
                $toolCalls = [];
                foreach (array_slice($calls, 0, $answered) as $n => $call) {
                    $toolCalls[] = ['id' => "call_{$i}_{$n}", 'type' => 'function', 'function' => [
                        'name' => $call['functionCall']['name'],
                        'arguments' => json_encode((object) ($call['functionCall']['args'] ?? []), JSON_UNESCAPED_UNICODE),
                    ]];
                }
                if ($text === '' && ! $toolCalls) {
                    continue;
                }
                $messages[] = array_filter(['role' => 'assistant', 'content' => $text !== '' ? $text : null, 'tool_calls' => $toolCalls ?: null], fn ($v) => $v !== null);

                continue;
            }

            foreach ($results as $n => $result) {
                $messages[] = ['role' => 'tool', 'tool_call_id' => 'call_'.($i - 1)."_{$n}",
                    'content' => json_encode($result['functionResponse']['response'] ?? [], JSON_UNESCAPED_UNICODE)];
            }
            if ($text !== '') {
                $messages[] = ['role' => 'user', 'content' => $text];
            }
        }

        return $messages;
    }

    /** Gemini schema types are upper case (OBJECT, STRING); JSON Schema wants lower case. */
    protected function schema(mixed $node): mixed
    {
        if (! is_array($node)) {
            return $node;
        }
        foreach ($node as $key => $value) {
            $node[$key] = $key === 'type' && is_string($value) ? strtolower($value) : $this->schema($value);
        }

        return $node;
    }
}
