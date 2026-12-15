<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->index();
            $table->timestamp('confirmation_sent_at')->nullable();
        });

        DB::table('newsletter_subscribers')
            ->whereNull('confirmed_at')
            ->update(['confirmed_at' => DB::raw('subscribed_at')]);
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropColumn(['confirmed_at', 'confirmation_sent_at']);
        });
    }
};
