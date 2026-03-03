<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            // yield_index: 'CDI', 'IPCA', 'PREFIXADO', 'SELIC' — what the rate is based on
            $table->string('yield_index')->nullable()->after('annual_yield_rate');
            // yield_rate: percentage of the index, e.g. 110 means 110% of CDI
            $table->decimal('yield_rate', 8, 2)->nullable()->after('yield_index');
            // start_date: when the investment started (for yield calculation)
            $table->date('start_date')->nullable()->after('yield_rate');
            // last_yield_at: last time yields were calculated
            $table->timestamp('last_yield_at')->nullable()->after('start_date');
        });
    }

    public function down(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn(['yield_index', 'yield_rate', 'start_date', 'last_yield_at']);
        });
    }
};
