<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->enum('type', [
                'income',
                'expense'
            ]);

            $table->decimal('amount', 15, 2);

            $table->date('transaction_date');

            $table->string('description')->nullable();

            $table->string('payment_mode');

            $table->text('encrypted_notes')->nullable();

            $table->json('tags')->nullable();

            $table->timestamps();

            $table->softDeletes();

            // Indexes for faster filtering
            $table->index([
                'user_id',
                'transaction_date'
            ]);

            $table->index([
                'user_id',
                'type'
            ]);

            $table->index([
                'user_id',
                'category_id'
            ]);

            $table->index([
                'user_id',
                'payment_mode'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};