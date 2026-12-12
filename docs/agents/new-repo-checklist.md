---
type: Checklist
title: New Repository Checklist
description: Settings to turn on when an AMSAT-NA repository is created or migrated, that files can't turn on by themselves (Dependabot security updates, secret scanning, push protection), plus the CodeQL workflow.
tags: [github, security, dependabot, process, agents]
timestamp: 2026-12-07T00:00:00Z
---

# New Repository Checklist

Some protections are repository **settings**, not files, so committing a
`.github/dependabot.yml` doesn't turn them on. When a repository is
created or migrated into AMSAT-NA, check these. An agent setting up a
repository should remind whoever administers it, since an agent's token
usually lacks the admin rights these need.

## Dependabot alerts and security updates

`.github/dependabot.yml` only configures **version updates** (scheduled
upgrades). **Security updates**, the PRs Dependabot opens as soon as a
vulnerability is published for a dependency, are a separate setting.
With them on, a security fix skips the `cooldown` in `dependabot.yml`
and is merged by the same auto-merge workflow (unless it's a major
version).

In the GitHub web UI, as a repository admin:

1. Open the repository's **Settings**.
2. In the **Security** section of the sidebar, click **Advanced Security**.
3. Next to **Dependency graph**, click **Enable** (if it isn't already).
4. Next to **Dependabot alerts**, click **Enable**.
5. Next to **Dependabot security updates**, click **Enable**.

Public repositories usually have the first two on already. GitHub may
also show the button as greyed out when a feature is always on.

Or with the GitHub CLI, as an admin:

```sh
gh api -X PUT repos/AMSAT-NA/REPO/vulnerability-alerts
gh api -X PUT repos/AMSAT-NA/REPO/automated-security-fixes
# check: {"enabled": true, ...}
gh api repos/AMSAT-NA/REPO/automated-security-fixes
```

## Secret scanning and push protection

Free on public repositories, and also a setting. In **Settings → Advanced
Security → Secret Protection**, enable **Secret scanning** and **Push
protection**. Or, as an admin:

```sh
gh api -X PATCH repos/AMSAT-NA/REPO --input - <<'JSON'
{"security_and_analysis": {
  "secret_scanning": {"status": "enabled"},
  "secret_scanning_push_protection": {"status": "enabled"}}}
JSON
```

## Code scanning (CodeQL)

Code scanning comes from a file, `.github/workflows/codeql.yml`, copied
from the template in amsat-it-infra (`templates/repo-security/codeql.yml`).
Leave CodeQL **default setup** off in the settings: GitHub rejects the
workflow's uploads while it's on. Here it covers `actions` and the
frontend JavaScript; CodeQL has no PHP support. The org standard for all
of these settings is
[REPO-SECURITY.md](https://github.com/AMSAT-NA/amsat-it-infra/blob/main/docs/agents/REPO-SECURITY.md).

## Also for a new repository

- **Automatically delete head branches** (Settings → General → Pull
  Requests), so a merged PR's branch doesn't linger.
- **Labels** for the issue and PR convention ([issue-convention.md](issue-convention.md)).
- **`.github/dependabot.yml`** covering every ecosystem the repository
  uses (here: `docker`, `github-actions`, `composer`). Per-SemVer
  cooldowns (`semver-*-days`) are not supported for every ecosystem;
  Dependabot's config check fails if you use them where they aren't.
  `default-days` works everywhere.
- **API documentation**, if the repository serves an API
  ([api-docs-convention.md](api-docs-convention.md)).
