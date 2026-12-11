<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->text('line1');
            $table->text('line2')->nullable();
            $table->text('line3')->nullable();
            $table->text('city');
            $table->text('region')->nullable();
            $table->text('postcode');
            $table->char('country_code', 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
