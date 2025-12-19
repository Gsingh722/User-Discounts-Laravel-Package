<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('value', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->integer('max_usage_per_user')->nullable();
            $table->integer('max_total_usage')->nullable();
            $table->integer('current_total_usage')->default(0);
            $table->integer('stacking_priority')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'expires_at']);
            $table->index('stacking_priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
