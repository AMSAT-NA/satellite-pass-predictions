# Agents — Conventions & Guidance

Documents here record how work on this project is done, and why. They are
for any AI agent and for people alike, and follow the same structure as
[satellite-status](https://github.com/AMSAT-NA/satellite-status/tree/main/docs/agents).
Read them before opening an issue or PR.

# In short

- **Titles and labels:** prefix issue and PR titles with `api-v1:`, `frontend-v1:` or `docs:` and apply
  the matching label (`docs` uses `documentation`). Work across both parts (CI/CD, compose, base images)
  has no prefix and both labels. Bugs keep the prefix and add `bug`.
- **CHANGELOG:** every PR adds an entry at the end of `CHANGELOG`, under `TBD:` until the PR is ready,
  then dated with the UTC merge date and the PR number.
- **Merge conflicts:** merge `main` into the branch. Don't rebase or force-push.
- **Public repo:** never commit secrets. Settings come from repository variables and secrets (see the README).
- **Licensing:** `api/v1/predict/` is GPL-2.0-or-later, separate from the rest of the application
  (see the README's License section). Don't copy code from Apache-2.0 projects such as satellite-status
  into it.

# Concepts

* [issue-convention.md](issue-convention.md) - Issue and PR title prefixes (api-v1, frontend-v1, docs) and their matching labels
* [changelog-convention.md](changelog-convention.md) - How every PR adds a CHANGELOG entry, dated by merge date, and how to resolve CHANGELOG conflicts
