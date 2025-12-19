<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('discount_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_discount_id')->nullable()->constrained()->onDelete('set null');
            $table->string('action');
            $table->decimal('original_amount', 10, 2)->nullable();
            $table->decimal('discount_amount', 10, 2)->nullable();
            $table->decimal('final_amount', 10, 2)->nullable();
            $table->string('idempotency_key')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['discount_id', 'action']);
            $table->index(['user_id', 'action']);
            $table->index(['user_id', 'idempotency_key', 'original_amount']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_audits');
    }
};
