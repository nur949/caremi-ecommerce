<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $order->order_number }} | {{ setting('site_name', config('app.name')) }}</title>
    @if (logo_url())
        <link rel="icon" type="image/png" href="{{ logo_url() }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Libre+Caslon+Text:wght@700&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #12171f; --muted: #6b7280; --line: #e5e7eb; }
        * { box-sizing: border-box; }
        body { font-family: Inter, Arial, sans-serif; color: var(--ink); background: #f3f4f6; margin: 0; padding: 32px 16px; font-size: 14px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 48px; border-radius: 6px; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; border-bottom: 2px solid var(--ink); padding-bottom: 24px; }
        .brand { display: flex; gap: 14px; align-items: center; }
        .brand img { height: 64px; }
        .brand .name { font-family: "Libre Caslon Text", Georgia, serif; font-size: 26px; letter-spacing: .04em; }
        .brand .meta { color: var(--muted); font-size: 12px; margin-top: 4px; line-height: 1.5; }
        h1 { font-size: 13px; letter-spacing: .3em; text-transform: uppercase; margin: 0 0 8px; text-align: right; }
        .right { text-align: right; color: var(--muted); line-height: 1.7; }
        .right strong { color: var(--ink); }
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 28px 0; }
        .label { font-size: 11px; letter-spacing: .18em; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; letter-spacing: .14em; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--line); padding: 10px 6px; }
        td { padding: 12px 6px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totals { margin-left: auto; width: 300px; margin-top: 16px; }
        .totals div { display: flex; justify-content: space-between; padding: 6px 0; }
        .totals .grand { border-top: 2px solid var(--ink); margin-top: 6px; padding-top: 10px; font-weight: 700; font-size: 17px; }
        .foot { margin-top: 40px; color: var(--muted); font-size: 12px; text-align: center; border-top: 1px solid var(--line); padding-top: 16px; }
        .actions { max-width: 820px; margin: 0 auto 16px; text-align: right; }
        .actions button { background: var(--ink); color: #fff; border: 0; padding: 10px 20px; border-radius: 8px; font: inherit; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .sheet { padding: 0; } .actions { display: none; } }
        @media (max-width: 640px) { .sheet { padding: 24px; } .top, .cols { display: block; } .right, h1 { text-align: left; margin-top: 16px; } .totals { width: 100%; } }
    </style>
</head>
<body>
<div class="actions"><button type="button" id="print-btn">Print invoice</button></div>
<div class="sheet">
    <div class="top">
        <div class="brand">
            @if (logo_url())<img src="{{ logo_url() }}" alt="">@endif
            <div>
                <div class="name">{{ setting('site_name', 'Skin Rosy') }}</div>
                <div class="meta">{{ setting('address') }}<br>{{ setting('phone') }} {{ setting('email') ? ' / '.setting('email') : '' }}</div>
            </div>
        </div>
        <div>
            <h1>Invoice</h1>
            <div class="right">
                <strong>{{ $order->order_number }}</strong><br>
                {{ dhaka_time($order->created_at) }}<br>
                {{ $order->payment_label }}, {{ ucfirst($order->payment_status) }}
            </div>
        </div>
    </div>

    <div class="cols">
        <div>
            <div class="label">Bill to</div>
            <strong>{{ $order->customer_name }}</strong><br>
            {{ $order->phone }}<br>
            @if ($order->email){{ $order->email }}<br>@endif
        </div>
        <div>
            <div class="label">Deliver to</div>
            {{ $order->address }}<br>
            {{ $order->city }} {{ $order->city ? '/' : '' }} {{ $order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka' }}
        </div>
    </div>

    <table>
        <thead><tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td><strong>{{ $item->name }}</strong><br><span style="color:var(--muted)">{{ collect([$item->sku, $item->variant, $item->color])->filter()->implode(' / ') }}</span></td>
                <td class="num">{{ money($item->price) }}</td>
                <td class="num">{{ $item->qty }}</td>
                <td class="num">{{ money($item->total) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
        @if ($order->bulk_discount > 0)
            <div><span>Buy more discount</span><span>- {{ money($order->bulk_discount) }}</span></div>
        @endif
        @if ($order->discount > 0)
            <div><span>Discount</span><span>- {{ money($order->discount) }}</span></div>
        @endif
        <div><span>Delivery</span><span>{{ money($order->shipping) }}</span></div>
        <div class="grand"><span>{{ $order->payment_status === 'paid' ? 'Total paid' : 'Amount to collect' }}</span><span>{{ money($order->total) }}</span></div>
    </div>

    <div class="foot">Thank you for shopping with {{ setting('site_name', 'Skin Rosy') }}.</div>
</div>
<script nonce="{{ $cspNonce ?? '' }}">document.getElementById('print-btn').addEventListener('click', () => window.print());</script>
</body>
</html>
