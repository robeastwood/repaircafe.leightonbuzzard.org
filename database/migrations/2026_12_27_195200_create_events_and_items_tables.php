<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            // Local UK wall-clock times, see config('app.timezone').
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            // Null when the owner never registered or has deleted their account.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('status');
            $table->string('powered');
            $table->text('description');
            $table->text('issue');
            $table->timestamp('disclaimer_accepted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('event_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repairer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_in_at')->nullable();
            // The item's status when this event finished. items.status only holds the latest.
            $table->string('outcome')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'item_id']);
        });

        Schema::create('event_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('attendance');
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status_orig');
            $table->string('status_new');
            $table->text('note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
        Schema::dropIfExists('event_user');
        Schema::dropIfExists('event_item');
        Schema::dropIfExists('items');
        Schema::dropIfExists('events');
    }
};
