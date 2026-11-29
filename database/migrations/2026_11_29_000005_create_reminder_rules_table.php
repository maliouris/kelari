<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('days_before')->default(0);
            // Device-local wall-clock time, "HH:MM".
            $table->string('time', 5)->default('09:00');
            $table->boolean('is_default')->default(false);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_reminder_rule', function (Blueprint $table) {
            $table->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reminder_rule_id')->constrained()->cascadeOnDelete();
            $table->primary(['notification_id', 'reminder_rule_id']);
        });

        Schema::create('product_reminder_rule', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reminder_rule_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'reminder_rule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reminder_rule');
        Schema::dropIfExists('notification_reminder_rule');
        Schema::dropIfExists('reminder_rules');
    }
};
