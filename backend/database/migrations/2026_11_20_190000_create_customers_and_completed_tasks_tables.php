<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->text('name');
            $table->text('email')->nullable();
            $table->char('email_hash', 64)->nullable()->unique();
            $table->text('phone')->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->text('access_token');
            $table->char('access_token_hash', 64)->unique();
            $table->timestamps();
        });

        Schema::create('completed_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->text('title');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->boolean('is_complete')->default(false);
            $table->date('completed_on')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3);
            $table->date('paid_on');
            $table->timestamps();
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('completed_task_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->timestamps();

            $table->unique(['payment_id', 'completed_task_id']);
        });

        Schema::create('customer_magic_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_magic_links');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('completed_tasks');
        Schema::dropIfExists('customers');
    }
};
