<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Order;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends SMS through the gateway set in Settings > SMS gateway and logs every attempt.
 * BulkSMSBD is built in; any other HTTP gateway works through the custom URL template.
 */
class Sms
{
    public const PROVIDERS = ['bulksmsbd' => 'BulkSMSBD', 'custom' => 'Other gateway (custom URL)'];

    public static function configured(): bool
    {
        return setting('sms_provider') === 'custom'
            ? (bool) setting('sms_custom_url')
            : (bool) setting('sms_api_key');
    }

    /** 8801XXXXXXXXX, or null when the number is not a Bangladesh mobile number. */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        $digits = preg_replace('/^(?:00)?880|^0/', '', $digits);

        return preg_match('/^1[3-9]\d{8}$/', $digits) ? '880'.$digits : null;
    }

    /** 160 characters per part for plain text, 70 when the message has Bangla or other Unicode. */
    public static function parts(string $message): int
    {
        $unicode = preg_match('/[^\x00-\x7F]/', $message);
        $len = mb_strlen($message);
        if ($len === 0) {
            return 0;
        }

        return $unicode ? ($len <= 70 ? 1 : (int) ceil($len / 67)) : ($len <= 160 ? 1 : (int) ceil($len / 153));
    }

    public static function send(string $phone, string $message, string $type = 'manual', ?int $orderId = null): SmsLog
    {
        $number = self::normalize($phone);
        $base = ['phone' => $number ?? mb_substr($phone, 0, 20), 'message' => $message, 'type' => $type, 'parts' => max(1, self::parts($message)), 'order_id' => $orderId, 'user_id' => auth()->id()];

        if (! $number) {
            return SmsLog::create($base + ['status' => 'failed', 'response' => 'Not a valid Bangladesh mobile number']);
        }
        if (! self::configured()) {
            return SmsLog::create($base + ['status' => 'failed', 'response' => 'SMS gateway is not set up']);
        }

        try {
            $res = setting('sms_provider') === 'custom'
                ? Http::timeout(15)->get(strtr((string) setting('sms_custom_url'), ['{number}' => $number, '{message}' => rawurlencode($message)]))
                : Http::timeout(15)->asForm()->post('http://bulksmsbd.net/api/smsapi', [
                    'api_key' => setting('sms_api_key'), 'type' => 'text', 'number' => $number,
                    'senderid' => setting('sms_sender_id'), 'message' => $message,
                ]);
            $body = mb_substr(trim($res->body()), 0, 500);
            // BulkSMSBD answers 200 with response_code 202 on success; other gateways are judged by HTTP status.
            $ok = $res->successful() && (setting('sms_provider') === 'custom' || (int) ($res->json('response_code') ?? 0) === 202);

            return SmsLog::create($base + ['status' => $ok ? 'sent' : 'failed', 'response' => $body]);
        } catch (\Throwable $e) {
            Log::warning('SMS send failed: '.$e->getMessage());

            return SmsLog::create($base + ['status' => 'failed', 'response' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }

    /** Remaining credit as the gateway reports it, or null when it cannot be read. */
    public static function balance(): ?string
    {
        if (setting('sms_provider') === 'custom' || ! setting('sms_api_key')) {
            return null;
        }
        try {
            $res = Http::timeout(8)->get('http://bulksmsbd.net/api/getBalanceApi', ['api_key' => setting('sms_api_key')]);
            $balance = $res->json('balance');

            return $balance !== null ? (string) $balance : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function render(string $body, ?Order $order = null, array $extra = []): string
    {
        return strtr($body, array_merge([
            '{customer_name}' => $order?->customer_name ? strtok($order->customer_name, ' ') : 'there',
            '{order_id}' => $order?->order_number ?? '',
            '{order_status}' => $order ? (Order::STATUSES[$order->status] ?? $order->status) : '',
            '{total}' => $order ? money($order->total) : '',
            '{courier}' => $order?->courier_label ?? '',
            '{tracking_id}' => $order?->tracking_code ?: ($order?->consignment_id ?? ''),
            '{site_name}' => (string) setting('site_name', 'Skin Rosy'),
        ], $extra));
    }

    /**
     * Automatic order SMS, sent after the response so checkout and status changes never wait on the gateway.
     */
    public static function forOrderEvent(Order $order, string $event): void
    {
        if (setting('sms_auto_'.$event) !== '1' || ! self::configured()) {
            return;
        }
        $template = SmsTemplate::where('event', $event)->first();
        if (! $template || ! $order->phone) {
            return;
        }
        $type = match ($event) {
            'shipped' => 'shipping',
            'delivered' => 'delivered',
            default => 'order',
        };
        $message = self::render($template->body, $order);
        dispatch(fn () => self::send($order->phone, $message, $type, $order->id))->afterResponse();
    }
}
