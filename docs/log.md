# Knowledge Bundle Update Log

## 2026-12-07 (2)
* **Creation**: Added [agents/new-repo-checklist](/docs/agents/new-repo-checklist.md): settings a new repository needs
  that files can't turn on, starting with Dependabot alerts and security updates.

## 2026-12-07
* **Creation**: Added [agents/api-docs-convention](/docs/agents/api-docs-convention.md): the API documentation
  setup shared with satellite-status, and why the OpenAPI document is generated (swagger-php) and checked in CI.
* **Update**: `api.md` removed; the API documentation is now served by the API (`overview.php`, `docs.php`).

## 2026-12-04
* **Initialization**: Created the `docs/` knowledge bundle, following satellite-status.
* **Creation**: Added [agents/issue-convention](/docs/agents/issue-convention.md): issue and PR title
  prefixes and labels, the same convention as satellite-status.
* **Creation**: Added [agents/changelog-convention](/docs/agents/changelog-convention.md): every PR adds a
  CHANGELOG entry, dated by merge date; conflicts are resolved by merging `main` into the branch.
  The CHANGELOG was reordered oldest to newest to match satellite-status.
