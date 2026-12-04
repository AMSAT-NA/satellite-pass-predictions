---
type: Decision Record
title: CHANGELOG Convention for Agent Work
description: How AI agents update the root CHANGELOG. Same convention as satellite-status, except that conflicts are resolved by merging main into the branch.
tags: [changelog, agents, process]
timestamp: 2026-12-04T00:00:00Z
---

# CHANGELOG Convention for Agent Work

## Source file

[/CHANGELOG](/CHANGELOG)

This follows the
[satellite-status convention](https://github.com/AMSAT-NA/satellite-status/blob/main/docs/agents/changelog-convention.md).
The one difference is how conflicts are resolved (see the end).

## The convention

Any agent that completes a unit of work (a bug fix, a feature, a config
change, anything a person would want to know happened) adds an entry to
the root `CHANGELOG` in the same PR as the change. **Every PR gets an
entry unless the person directing the work says otherwise** for that PR.

An entry includes:

- The date (`YYYY-MM-DD`): **the date the PR merges** (UTC). See "Dating
  the entry" below.
- A short description of what changed and why, for someone who uses or
  runs the tool, not a list of files. The existing entries are the style
  guide.
- **The PR number**, required, e.g. `(PR #12)`, and the issue if the
  work traces to one, e.g. `(Issue #10, PR #12)`.

The file is a flat dated list, **oldest to newest**: new entries go at the
end. Same-date entries are bullets under one date line. Don't restructure
it as part of an unrelated change.

This is a documented convention, not a CI check, for the same reason as
in satellite-status: a "CHANGELOG was touched" check is easy to satisfy
with a meaningless entry and gives false confidence.

## Referencing the change: PR number, not commit SHA

Open the PR first, then add the entry with the now-known PR number and
push it to the same branch. Don't guess the next number in advance.
A commit SHA is an optional extra, added only when it is final (an entry
written after the merge). Never record a pre-merge branch SHA.

## Dating the entry

The person directing the work often merges right after saying so, with
no time for a last push. So:

- While the PR is a draft or still changing, the entry sits under a
  `TBD:` heading at the end of the file.
- **When the PR is ready to merge, replace `TBD:` with today's UTC date
  in the same push.** Use the existing heading if the file already ends
  with today's date.
- If it's still open on a later UTC day, re-date it before saying it's
  ready again.
- If a PR merges with `TBD:` or a stale date anyway, fix it in the next
  PR using the PR's `merged_at` (UTC), and say so in that PR's
  description. Don't open a PR just for the date.

`TBD:` on `main` is always a mistake.

## Two open PRs that both touch the CHANGELOG

Both append at the end, so the second to merge conflicts in `CHANGELOG`.
**Merge `main` into that branch** (no rebase, no force-push), keep both
entries, and check the file still ends with a newline. This differs from
satellite-status, which rebases.

## Relationship to deploy-time versioning

The footer's "Last updated … (commit …)" and `health.php` say what is
running now; CD stamps them automatically. The CHANGELOG says what
changed and why over time, and depends on this convention being
followed.
