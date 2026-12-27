---
paths:
  - "app/**"
  - "database/**"
  - "tests/**"
---

# Domain rules

- Authorise with permissions from `App\Enums\Permission` through policies. Never check a role name in code: roles are data that admins can rename and change.
- Dates are stored and shown in `Europe/London`. Do not convert event times to UTC.
- Item and event IDs are printed on repair cards and used in links. Never renumber them.
- Multi-step writes live in invokable-style action classes in `app/Actions` with a `handle()` method. Controllers stay thin and validate with Form Requests.
- Guests may only see their own items. Any query that lists items for a user without `items.view-any` must be scoped to that user.
