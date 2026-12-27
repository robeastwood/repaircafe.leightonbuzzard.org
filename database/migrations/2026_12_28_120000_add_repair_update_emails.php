<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            // Waiting to be included in an email. False for everything written
            // before these emails existed.
            $table->boolean('is_email_due')->default(false)->index()->after('note');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('wants_repair_updates')->default(true)->after('wants_event_reminders');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('wants_repair_updates'));
        Schema::table('notes', function (Blueprint $table) {
            $table->dropIndex(['is_email_due']);
            $table->dropColumn('is_email_due');
        });
    }
};
