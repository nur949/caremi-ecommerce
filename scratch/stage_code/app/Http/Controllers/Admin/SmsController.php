<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Support\Sms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SmsController extends Controller
{
    /** Recipient lists for "From List": key => label. */
    public const LISTS = ['customers' => 'All customer accounts', 'buyers' => 'Everyone who ordered (last 180 days)', 'delivered' => 'Customers with a delivered order'];

    public function index()
    {
        $from = today()->subDays(29);
        $stats = SmsLog::selectRaw("COUNT(*) total, SUM(status = 'sent') sent, SUM(status = 'failed') failed")->first();
        $usage = SmsLog::where('created_at', '>=', $from)->where('status', 'sent')
            ->selectRaw('DATE(created_at) d, SUM(parts) n')->groupBy('d')->pluck('n', 'd');

        return view('admin.sms.index', [
            'configured' => Sms::configured(),
            'balance' => Sms::configured() ? Cache::remember('sms_balance', 300, fn () => Sms::balance()) : null,
            'stats' => ['total' => (int) $stats->total, 'sent' => (int) $stats->sent, 'failed' => (int) $stats->failed],
            'templates' => SmsTemplate::orderByRaw('event IS NULL')->orderBy('id')->get(),
            'logs' => SmsLog::latest()->take(8)->get(),
            'usage' => collect(range(0, 29))->map(fn ($i) => [
                'd' => $from->copy()->addDays($i)->format('M d'),
                'n' => (int) ($usage[$from->copy()->addDays($i)->toDateString()] ?? 0),
            ]),
            'lists' => collect(self::LISTS)->map(fn ($label, $key) => $label.' ('.number_format($this->listNumbers($key)->count()).')'),
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:single,bulk,list',
            'phone' => 'required_if:mode,single|nullable|string|max:20',
            'phones' => 'required_if:mode,bulk|nullable|string|max:20000',
            'list' => 'required_if:mode,list|nullable|in:'.implode(',', array_keys(self::LISTS)),
            'message' => 'required|string|max:900',
            'type' => 'nullable|in:'.implode(',', array_keys(SmsLog::TYPES)),
        ]);
        $numbers = match ($data['mode']) {
            'single' => collect([$data['phone']]),
            'bulk' => collect(preg_split('/[\s,;]+/', (string) $data['phones'])),
            'list' => $this->listNumbers($data['list']),
        };
        $numbers = $numbers->map(fn ($n) => Sms::normalize((string) $n))->filter()->unique()->values();
        if ($numbers->isEmpty()) {
            return back()->withInput()->with('error', 'No valid Bangladesh mobile number to send to.');
        }
        if ($numbers->count() > 500) {
            return back()->withInput()->with('error', 'Send to 500 numbers or fewer at a time.');
        }

        $message = Sms::render($data['message']);
        $sent = $numbers->filter(fn ($n) => Sms::send($n, $message, $data['type'] ?? 'manual')->status === 'sent')->count();
        Cache::forget('sms_balance');
        $failed = $numbers->count() - $sent;

        return back()->with($failed && ! $sent ? 'error' : 'success', "SMS sent to {$sent} of {$numbers->count()} numbers.".($failed ? " {$failed} failed: see Recent SMS Logs." : ''));
    }

    public function saveTemplate(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|exists:sms_templates,id',
            'name' => 'required|string|max:80',
            'event' => 'nullable|in:'.implode(',', array_keys(SmsTemplate::EVENTS)),
            'body' => 'required|string|max:900',
        ]);
        $template = SmsTemplate::findOrNew($data['id'] ?? null);
        // Only one template per order event: picking an event that another template has moves it here.
        if (! empty($data['event'])) {
            SmsTemplate::where('event', $data['event'])->where('id', '!=', $template->id ?? 0)->update(['event' => null]);
        }
        $template->fill(['name' => $data['name'], 'event' => $data['event'] ?: null, 'body' => $data['body']])->save();

        return back()->with('success', 'Template saved.');
    }

    public function deleteTemplate(SmsTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }

    public function automation(Request $request)
    {
        foreach (array_keys(SmsTemplate::EVENTS) as $event) {
            Setting::updateOrCreate(['key' => 'sms_auto_'.$event], ['value' => $request->boolean($event) ? '1' : '0']);
        }
        Cache::forget('site_settings');

        return back()->with('success', 'Automatic SMS settings saved.');
    }

    protected function listNumbers(string $list)
    {
        return match ($list) {
            'customers' => Customer::where('is_active', true)->whereNotNull('phone')->pluck('phone'),
            'buyers' => Order::where('created_at', '>=', now()->subDays(180))->distinct()->pluck('phone'),
            'delivered' => Order::where('status', 'delivered')->distinct()->pluck('phone'),
            default => collect(),
        };
    }
}
