<?php

namespace Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An empty copy of the old site's tables, with helpers to add invented rows.
 */
class LegacyDatabase
{
    public static function create(): self
    {
        config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('legacy');
        $schema = Schema::connection('legacy');

        $schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('name');
            $table->string('email');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->boolean('is_admin')->nullable();
            $table->boolean('volunteer')->nullable();
            $table->boolean('fixer')->nullable();
        });

        foreach (['venues', 'categories', 'skills'] as $name) {
            $schema->create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->timestamps();
                $table->string('name');
                $table->text('description')->nullable();
                if ($name === 'categories') {
                    $table->text('powered');
                }
                if ($name !== 'skills') {
                    $table->softDeletes();
                }
            });
        }

        $schema->create('events', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->integer('venue_id');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->softDeletes();
        });

        $schema->create('items', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->integer('user_id')->nullable();
            $table->integer('category_id');
            $table->string('status');
            $table->text('description');
            $table->text('issue');
            $table->string('powered');
            $table->softDeletes();
        });

        $schema->create('notes', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->integer('item_id');
            $table->integer('user_id')->nullable();
            $table->string('status_orig');
            $table->string('status_new');
            $table->text('note');
        });

        $schema->create('event_item', function (Blueprint $table) {
            $table->integer('event_id');
            $table->integer('item_id');
            $table->integer('repairer_id')->nullable();
            $table->dateTime('checkedin')->nullable();
        });

        $schema->create('event_user', function (Blueprint $table) {
            $table->integer('event_id');
            $table->integer('user_id');
            $table->boolean('volunteer')->nullable();
            $table->boolean('fixer')->nullable();
        });

        $schema->create('skill_user', function (Blueprint $table) {
            $table->integer('skill_id');
            $table->integer('user_id');
        });

        $legacy = new self;
        $legacy->insert('venues', ['id' => 1, 'name' => 'Town Hall']);
        $legacy->insert('categories', ['id' => 1, 'name' => 'Lamps', 'powered' => 'mains']);

        return $legacy;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function insert(string $table, array $row): self
    {
        DB::connection('legacy')->table($table)->insert($row);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function user(int $id, array $attributes = []): self
    {
        return $this->insert('users', [
            'id' => $id,
            'name' => "Person {$id}",
            'email' => "person{$id}@example.com",
            'email_verified_at' => '2024-01-01 09:00:00',
            'password' => '$2y$10$invented-hash',
            'created_at' => '2024-01-01 09:00:00',
            ...$attributes,
        ]);
    }

    public function event(int $id, string $date): self
    {
        return $this->insert('events', [
            'id' => $id, 'venue_id' => 1, 'starts_at' => "{$date} 10:30:00", 'ends_at' => "{$date} 13:30:00",
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function item(int $id, array $attributes = []): self
    {
        return $this->insert('items', [
            'id' => $id, 'category_id' => 1, 'status' => 'broken', 'powered' => 'mains',
            'description' => 'Desk lamp', 'issue' => 'Flickers',
            ...$attributes,
        ]);
    }

    public function note(int $id, int $itemId, string $status, string $writtenAt, ?int $userId = null): self
    {
        return $this->insert('notes', [
            'id' => $id, 'item_id' => $itemId, 'user_id' => $userId, 'status_orig' => 'broken',
            'status_new' => $status, 'note' => 'Looked at it', 'created_at' => $writtenAt,
        ]);
    }
}
