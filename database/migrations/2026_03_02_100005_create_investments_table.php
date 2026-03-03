<?php

use App\Enums\InvestmentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default(InvestmentType::RENDA_FIXA->value);
            $table->string('institution')->nullable();
            $table->string('ticker')->nullable();
            $table->decimal('quantity', 18, 8)->default(0);
            $table->decimal('average_price', 12, 2)->default(0);
            $table->decimal('current_price', 12, 2)->default(0);
            $table->decimal('invested_amount', 12, 2)->default(0);
            $table->decimal('current_amount', 12, 2)->default(0);
            $table->decimal('annual_yield_rate', 8, 4)->nullable();
            $table->date('maturity_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'is_active']);
            $table->index('ticker');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};
