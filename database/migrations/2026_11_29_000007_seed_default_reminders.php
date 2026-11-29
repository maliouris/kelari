<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /*
     * Ships the default reminders in a migration (not a seeder) because a seeder
     * is never run on the device: "1 week before" and "1 day before" at 09:00,
     * both using one friendly message.
     */
    public function up(): void
    {
        $now = now();

        $notificationId = DB::table('notifications')->insertGetId([
            'title' => '#{product} expires #{when}',
            'description' => 'Stored in #{location}. Use it up or plan a replacement.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([['1 week before', 7], ['1 day before', 1]] as [$name, $days]) {
            $ruleId = DB::table('reminder_rules')->insertGetId([
                'name' => $name,
                'days_before' => $days,
                'time' => '09:00',
                'is_default' => true,
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('notification_reminder_rule')->insert([
                'notification_id' => $notificationId,
                'reminder_rule_id' => $ruleId,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('notification_reminder_rule')->delete();
        DB::table('reminder_rules')->delete();
        DB::table('notifications')->delete();
    }
};
