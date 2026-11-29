<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('expires_on');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->text('notes')->nullable();
            $table->timestamp('consumed_at')->nullable();
            // default | custom | off
            $table->string('reminder_mode')->default('default');
            $table->json('scheduled_notification_keys')->nullable();
            $table->timestamp('notification_scheduled_at')->nullable();
            $table->timestamps();

            $table->index(['consumed_at', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
