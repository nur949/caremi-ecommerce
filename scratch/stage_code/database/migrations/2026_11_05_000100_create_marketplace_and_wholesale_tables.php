<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wholesale accounts (customers approved by admin) and the multi-vendor marketplace:
 * vendors, a sub-order per vendor, an earnings ledger and payout requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->string('wholesale_status', 10)->nullable()->index()->after('is_active');
            $t->string('business_name')->nullable()->after('wholesale_status');
            $t->string('business_address', 500)->nullable()->after('business_name');
            $t->string('trade_license')->nullable()->after('business_address');
            $t->string('wholesale_note', 500)->nullable()->after('trade_license');
            $t->timestamp('wholesale_requested_at')->nullable()->after('wholesale_note');
            $t->timestamp('wholesale_approved_at')->nullable()->after('wholesale_requested_at');
        });

        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->string('shop_name');
            $t->string('slug')->unique();
            $t->string('owner_name');
            $t->string('email')->unique();
            $t->string('phone', 20)->unique();
            $t->string('password');
            $t->rememberToken();
            $t->string('logo')->nullable();
            $t->string('address', 500)->nullable();
            $t->text('about')->nullable();
            $t->string('trade_license')->nullable();
            $t->string('status', 12)->default('pending')->index();
            $t->decimal('commission_rate', 5, 2)->nullable();
            $t->string('payout_method', 10)->nullable();
            $t->text('payout_account')->nullable();
            $t->string('admin_note', 500)->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->timestamps();
        });

        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('vendor_id')->nullable()->after('id')->constrained()->nullOnDelete();
            // Vendor products wait for admin review before they appear in the shop.
            $t->boolean('is_approved')->default(true)->after('is_active')->index();
        });

        Schema::table('order_items', function (Blueprint $t) {
            $t->foreignId('vendor_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $t->boolean('is_wholesale')->default(false)->after('total');
            $t->decimal('commission_rate', 5, 2)->default(0)->after('is_wholesale');
            $t->decimal('commission', 10, 2)->default(0)->after('commission_rate');
            $t->decimal('vendor_earning', 10, 2)->default(0)->after('commission');
        });

        Schema::create('vendor_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->decimal('items_total', 10, 2);
            $t->decimal('commission', 10, 2);
            $t->decimal('earning', 10, 2);
            $t->string('fulfillment', 12)->default('new');
            $t->timestamp('settled_at')->nullable();
            $t->timestamps();
            $t->unique(['order_id', 'vendor_id']);
            $t->index(['vendor_id', 'created_at']);
        });

        Schema::create('vendor_payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('method', 10);
            $t->text('account');
            $t->string('status', 10)->default('requested')->index();
            $t->string('reference', 100)->nullable();
            $t->string('note', 500)->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('vendor_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('type', 12);
            $t->decimal('amount', 10, 2);
            $t->string('note', 255)->nullable();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('vendor_payout_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['vendor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_ledger');
        Schema::dropIfExists('vendor_payouts');
        Schema::dropIfExists('vendor_orders');
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('vendor_id');
            $t->dropColumn(['is_wholesale', 'commission_rate', 'commission', 'vendor_earning']);
        });
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('vendor_id');
            $t->dropColumn('is_approved');
        });
        Schema::dropIfExists('vendors');
        Schema::table('customers', function (Blueprint $t) {
            $t->dropColumn(['wholesale_status', 'business_name', 'business_address', 'trade_license', 'wholesale_note', 'wholesale_requested_at', 'wholesale_approved_at']);
        });
    }
};
