# Launching on Laravel Cloud

How to set up hosting, carry the old site's data over and switch the domain. Written in December 2026 from Laravel Cloud's documentation: check https://cloud.laravel.com/docs if a screen looks different.

## Before you start

- [ ] Privacy policy in `resources/markdown/privacy-policy.md` approved by the group, and its date set
- [ ] Data processing agreements accepted with Laravel Cloud, Postmark and Cloudflare, which UK GDPR requires
- [ ] Postmark account approved, and the sending domain verified
- [ ] Turnstile widget created in Cloudflare for the live domain, giving a site key and a secret key
- [ ] The old site's `APP_KEY`, so that people with two-factor login keep it
- [ ] List of accounts the import will skip looked over (see "Rehearse")
- [ ] A launch date between events, and at least two days after the last one

## 1. Create the environments

Create an application from the GitHub repository, with three environments:

| Environment | Branch | For | Data |
|---|---|---|---|
| `develop` | `develop` | Trying out new work | Invented only |
| `staging` | `staging` | Rehearsing the import, and a last check before a release | A copy of the real data, until a week after launch |
| `production` | `staging` until launch, then `main` | The live site | Real |

Work moves from `develop` to `staging` to `main`, by pull request. `main` holds the old site until launch day, so `production` can't use it before then. `staging` holds an older version too: merge `develop` into it before creating its environment.

For each environment:

| Setting | Value |
|---|---|
| Region | London, `eu-west-2`. The database has to be in the same region |
| PHP | 8.6 |
| App compute | A Flex size, with **Scale to zero** on |
| Database | Laravel MySQL 8.4, in a Flex size so that it sleeps too, with an idle timeout of a few minutes. Set backups to at least 7 days for production |
| Queue | **Add compute**, then **Managed queue**, in a Flex size. It wakes by itself when there are emails to send, even while the site sleeps |
| Scheduler | On, for the App cluster. It sends event reminders |

Only Flex sizes sleep. You then pay for very little computing between events, and the site wakes when somebody visits. The scheduler also wakes it at 9:00 and 18:00, UK time. Keep any new scheduled task to those times (see `routes/console.php`), because each extra time is another wake-up.

Failed emails are listed under the managed queue in Cloud. `php artisan queue:failed` and `queue:retry` don't work with it.

Build commands:

```
composer install --no-dev
npm ci --audit false
npm run build
php artisan optimize
```

Deploy commands:

```
php artisan migrate --force
php artisan permissions:sync
```

Cloud restarts the queue by itself. Don't add `queue:restart`, `optimize:clear` or `storage:link`.

### Email, with Postmark

1. In Postmark, create a server for the live site.
2. Add the domain `leightonbuzzard.org`, and add the DNS records it shows you (DKIM and Return-Path). Wait until both are verified.
3. Ask Postmark to approve the account. New accounts may not be able to email other people's addresses until that is done, so allow a few days.
4. Tell them that organisers can email everyone signed up for an event, and ask whether that may use the transactional stream. If not, those messages need a broadcast stream, with an unsubscribe link, before they are used.
5. Copy the server's API token for the settings below.

Don't add Cloud's own **Emails** resource. It sets `MAIL_MAILER` to a different provider.

## 2. Environment variables

Cloud adds the database and queue settings. Add these, then redeploy:

| Variable | Value |
|---|---|
| `APP_NAME` | `"Repair Cafe Leighton Buzzard"` |
| `APP_ENV` | `production` in all three, so that they behave the same |
| `APP_DEBUG` | `false` |
| `APP_KEY` | A new one from `php artisan key:generate --show`. Different for each environment |
| `APP_PREVIOUS_KEYS` | The old site's `APP_KEY`. Not needed on `develop` |
| `APP_URL` | The full address, starting `https://`. Passkeys and email links depend on it |
| `APP_LOCALE` | `en_GB` |
| `SESSION_SECURE_COOKIE` | `true` |
| `APP_MAINTENANCE_DRIVER`, `APP_MAINTENANCE_STORE` | `cache` and `database`. The default does not work on Cloud |
| `MAIL_MAILER` | `postmark` for production, `log` for `develop` and `staging` |
| `POSTMARK_API_KEY` | The Postmark server's API token. Production only |
| `MAIL_FROM_ADDRESS` | `repaircafe@leightonbuzzard.org` |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` |
| `MAIL_CONTACT_ADDRESS` | `repaircafe@leightonbuzzard.org`. Shown on the contact page, and where its messages and email replies go |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | From Cloudflare. `develop` can use the test keys in `.env.example`, but they stop no bots |
| `VITE_APP_NAME` | `"${APP_NAME}"` |

**`staging` must keep `MAIL_MAILER=log`.** It will hold real people's addresses, and this stops it emailing them. Its emails, and those from `develop`, appear in the environment's logs instead.

### Setting up `develop`

A new environment has no venues, categories or people, and `develop` never gets the import. To fill it in:

1. In the Commands tab, run `php artisan db:seed --force`. With `APP_ENV=production` this adds the venues, categories, skills and roles, but no demo people.
2. Register on the site.
3. Make yourself an admin, with your own address in this command:

```
php artisan tinker --execute '$user = App\Models\User::where("email", "you@example.com")->sole(); $user->markEmailAsVerified(); $user->assignRole(App\Models\Role::ADMIN);'
```

Anyone with the address can open the site, so use invented data. Never run `DemoSeeder` there: its admin's password is "password".

## 3. Rehearse on staging

1. Take a fresh dump of the old database. Keep it out of the repository.
2. In Cloud, turn on the database's public endpoint. Create a second database in the same cluster called `repaircafe_legacy`, and load the dump into it over SSL.
3. Set `LEGACY_DB_DATABASE=repaircafe_legacy` and redeploy.
4. In the Commands tab, run `php artisan legacy:import --dry-run` and read the report. Then run `php artisan legacy:import`.
5. Check:
   - [ ] The totals in the report add up
   - [ ] You can log in with your old password
   - [ ] Someone with two-factor login can log in
   - [ ] A few items, events and repair notes you know well are right, with the right times
   - [ ] Admin, then Reports, looks sensible for last year
   - [ ] On a real phone: register, add and book an item, check it in, record a repair
   - [ ] Item cards print properly
6. Turn the public endpoint off again.

The import only runs into an empty database. To rehearse again, create a new one.

The skipped accounts are listed in `storage/app/private/legacy-import/skipped-accounts.csv`. Cloud's disk is temporary, so read that file on your own computer from a local run.

## 4. Launch day

1. The day before: add the live domain to `production` in Cloud, and pre-verify it. Verified domains have to be connected within 48 hours. Lower the DNS record's TTL to 5 minutes.
2. Put the old site into maintenance mode.
3. Take the final dump and load it, as in the rehearsal, this time for `production`.
4. Run `php artisan legacy:import`, and check the report against the rehearsal's.
5. Log in as an admin at the Cloud address. Go to **Admin**, then **Offers to help**. The old site let anyone call themselves a fixer or volunteer, so they are all waiting for approval. Approve the ones you know. **Each person is emailed** when you do.
6. Send yourself a message through the contact form, and check that it arrives.
7. Switch the DNS record to the one Cloud gives you. Leave the `_acme-challenge` record in place for good, as it renews the certificate.
8. Check that https://repaircafe.leightonbuzzard.org shows the new site, and log in there.
9. Merge `staging` into `main`, and point `production` at `main`.

Everyone has to log in again once. Their passwords stay the same.

## If something is wrong

Until people start using the new site, point the DNS record back and take the old site out of maintenance mode. Nothing on it has changed.

After that, going back would lose new bookings, so fix the new site instead. Database backups are in Cloud under the database's Backups tab.

## On event days

Cloud backs the database up once a day, and restoring a backup loses everything since it was made. During an event, take one by hand at lunchtime and again at the end: open the database's **Backups**, then **New backup**.

## A week later

- [ ] Delete the `repaircafe_legacy` databases, the dumps and any local copies. They are personal data
- [ ] Remove `LEGACY_DB_DATABASE`
- [ ] Delete the real data on `staging`: give it a new, empty database, then delete the old one and its backups
- [ ] Remove `APP_PREVIOUS_KEYS` only once everyone with two-factor login has set it up again. It does no harm to keep it
- [ ] Turn off the old hosting
