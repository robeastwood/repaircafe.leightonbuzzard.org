# Repair Cafe Leighton Buzzard

Website and event management app for the repair cafe: guests register items and book them into events, volunteers check them in, fixers record what happened, and admins manage people, events and reports.

Live site: https://repaircafe.leightonbuzzard.org

## Stack

PHP 8.6, Laravel 13, Inertia 3, Vue 3 with TypeScript, Tailwind CSS 4, MySQL 8.4, Pest.

## Set up locally

1. Copy `.env.example` to `.env` and set the database details.
2. `composer install && npm install`
3. `php artisan key:generate`
4. Create the database, then `php artisan migrate --seed`
5. `composer run dev`

With Laravel Herd the site is served from the folder name, for example http://repaircafe-rebuild.test.

## Checks

| Command | What it runs |
|---|---|
| `composer ci:check` | Everything CI runs |
| `php artisan test` | Tests only |
| `composer lint` | PHP formatting |
| `npm run check:fix` | Front-end lint and formatting |

## AI-assisted development

Laravel Boost is installed. Run `php artisan boost:install` once to generate the local agent files, which are not committed. Shared project rules live in `.ai/rules`.

## Emails, the queue and the scheduler

Emails are queued, so they only go out while a queue worker runs. `composer run dev` starts one, or run `php artisan queue:listen` on its own.

`MAIL_MAILER` decides where they go:

- `log` writes them to `storage/logs/laravel.log`
- `smtp` shows them in Laravel Herd's Mails window, with the host and port from `.env.example`
- `postmark` really sends them, and is for production only

The scheduler sends event reminders at 9:00 the day before, and tries again at 18:00. `composer run dev` runs it. To send them without waiting:

```
php artisan events:send-reminders
```

When someone adds a note to an item, its owner or fixer is emailed two minutes later, so that a few quick notes make one email. The queue does this, not the scheduler.

## Launching

See [docs/launch.md](docs/launch.md) for setting up Laravel Cloud, importing the old data and switching over.

## Earlier versions

The tags `legacy-v1` (Laravel 9, Livewire) and `legacy-filament` (Laravel 12, Filament) mark the versions this one replaces.

## Licence

[MIT](LICENSE)
