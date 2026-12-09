<?php

use App\Models\Customer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->char('email_hash', 64)->nullable()->unique()->after('email');
        });

        Schema::create('customer_magic_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Customer::query()->each(function (Customer $customer): void {
            $customer->forceFill([
                'uuid' => $customer->uuid ?: (string) Str::uuid(),
                'email_hash' => $customer->email
                    ? hash('sha256', Str::lower(trim($customer->email)))
                    : null,
            ])->save();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_magic_links');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropUnique(['email_hash']);
            $table->dropColumn(['uuid', 'email_hash']);
        });
    }
};
