<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->string('provider_customer_reference')->nullable()->after('provider_reference');
            $table->string('billing_interval', 20)->nullable()->after('provider_customer_reference');
            $table->boolean('cancel_at_period_end')->default(false)->after('current_period_ends_at');
            $table->timestamp('canceled_at')->nullable()->after('cancel_at_period_end');
        });

        DB::table('subscriptions')
            ->where('status', 'trialing')
            ->whereNull('provider')
            ->whereNull('provider_reference')
            ->whereNull('trial_ends_at')
            ->update(['status' => 'early_access']);
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn([
                'provider_customer_reference',
                'billing_interval',
                'cancel_at_period_end',
                'canceled_at',
            ]);
        });
    }
};
