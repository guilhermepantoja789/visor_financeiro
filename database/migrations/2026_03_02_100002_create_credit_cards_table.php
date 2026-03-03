<?php

use App\Enums\CreditCardFlag;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('flag')->default(CreditCardFlag::VISA->value);
            $table->string('last_four_digits', 4)->nullable();
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->tinyInteger('closing_day');
            $table->tinyInteger('due_day');
            $table->string('color', 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_cards');
    }
};
