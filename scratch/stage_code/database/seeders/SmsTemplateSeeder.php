<?php

namespace Database\Seeders;

use App\Models\SmsTemplate;
use Illuminate\Database\Seeder;

/** Starter SMS templates; existing ones (edited in the admin) are left alone. */
class SmsTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['Order Confirmation', 'order_placed', 'Hi {customer_name}, your {site_name} order #{order_id} ({total}) is confirmed. We will call you before dispatch.'],
            ['Order Shipped', 'shipped', 'Your order #{order_id} has been shipped via {courier}. Tracking: {tracking_id}. Thank you for shopping with {site_name}.'],
            ['Order Delivered', 'delivered', 'Great news! Your order #{order_id} has been delivered. Enjoy your skincare from {site_name}.'],
            ['Order Cancelled', 'cancelled', 'Your order #{order_id} has been cancelled. Questions? Reply or call {site_name}.'],
            ['Promotion / Offer', null, '{site_name} offer: selected K-beauty favourites are now on sale. Shop today while stock lasts.'],
        ];
        foreach ($templates as [$name, $event, $body]) {
            SmsTemplate::firstOrCreate($event ? ['event' => $event] : ['name' => $name], ['name' => $name, 'event' => $event, 'body' => $body]);
        }
    }
}
