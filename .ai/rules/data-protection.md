---
paths:
  - "app/Console/**"
  - "database/**"
  - "tests/**"
---

# Data protection rules

- The `legacy` connection holds real people's data. Never print names, emails or notes from it, and never copy it into fixtures, seeders or tests.
- Test fixtures use invented data only.
