---
type: Checklist
title: New Repository Checklist
description: Settings to turn on when an AMSAT-NA repository is created or migrated, that a dependabot.yml can't turn on by itself, starting with Dependabot security updates.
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
