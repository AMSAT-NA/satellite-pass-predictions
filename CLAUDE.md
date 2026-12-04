# Instructions for AI agents

Read [docs/agents/](docs/agents/index.md) before opening an issue or PR. In short:

- **Titles and labels:** prefix issue and PR titles with `api-v1:`, `frontend-v1:` or `docs:` and apply
  the matching label (`docs` uses `documentation`). Work across both parts (CI/CD, compose, base images)
  has no prefix and both labels. Bugs keep the prefix and add `bug`. See
  [issue-convention.md](docs/agents/issue-convention.md).
- **CHANGELOG:** every PR adds an entry at the end of `CHANGELOG`, under `TBD:` until the PR is ready,
  then dated with the UTC merge date and the PR number. See
  [changelog-convention.md](docs/agents/changelog-convention.md).
- **Merge conflicts:** merge `main` into the branch. Don't rebase or force-push.
- **Public repo:** never commit secrets. Settings come from repository variables and secrets (see the README).
- **Licensing:** the application is MIT once PR #7 is in; `api/v1/predict/` stays GPL-2.0-or-later.
  Don't copy code from Apache-2.0 projects (such as satellite-status) into the GPL predict folder.
