<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investment_id')->constrained()->cascadeOnDelete();
            $table->integer('year');
            $table->integer('month');
            $table->decimal('invested_amount', 12, 2);
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('net_amount', 12, 2);
            $table->decimal('quantity', 18, 8)->nullable();
            $table->timestamps();

            $table->unique(['investment_id', 'year', 'month']);
        });

        Schema::table('investments', function (Blueprint $table) {
            $table->unsignedTinyInteger('snapshot_day')->nullable()->after('maturity_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_snapshots');

        Schema::table('investments', function (Blueprint $table) {
            $table->dropColumn('snapshot_day');
        });
    }
};
