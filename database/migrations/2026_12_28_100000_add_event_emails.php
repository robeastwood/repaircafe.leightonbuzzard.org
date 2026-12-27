<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience');
            $table->string('subject');
            $table->text('body');
            $table->unsignedInteger('recipients_count');
            $table->timestamps();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->timestamp('reminders_sent_at')->nullable()->after('ends_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('wants_event_reminders')->default(true)->after('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('wants_event_reminders'));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('reminders_sent_at'));
        Schema::dropIfExists('event_messages');
    }
};
