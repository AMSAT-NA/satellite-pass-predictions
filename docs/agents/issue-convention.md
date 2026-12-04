---
type: Convention
title: Issue and PR Titles and Labels
description: Prefix issue and PR titles with the part of the project they belong to (api-v1, frontend-v1, docs), and apply the matching label. Same convention as satellite-status.
tags: [issues, pull-requests, labels, process, agents]
timestamp: 2026-12-04T00:00:00Z
---

# Issue and PR Titles and Labels

This is the convention used across AMSAT-NA repositories, first set in
[satellite-status](https://github.com/AMSAT-NA/satellite-status/blob/main/docs/agents/issue-convention.md).
It applies to **issues and pull requests alike**.

Prefix each title with the part of the project it belongs to, then a
colon, and apply the matching label (the same name, except `docs`). Each
label exists in the repo:

| Prefix / label | Covers |
|---|---|
| `api-v1` | The PHP API (`api/v1`), including the predict engine (`api/v1/predict`) and the GP feed sync |
| `frontend-v1` | The PHP pages (`frontend/v1`) |
| `docs` | Documentation only. Uses GitHub's existing `documentation` label |

Example: `frontend-v1: Show the pass azimuth in the results table`,
labeled `frontend-v1` and `enhancement`.

- **Work that spans both parts** gets the prefix of the part that
  delivers it, and both labels.
- **Work that touches several parts without belonging to one**, such as
  the CI/CD workflows, the compose files or a PHP base-image bump, gets
  no prefix and is labeled with every part it affects (`api-v1` and
  `frontend-v1`).
- **Bugs** keep the prefix of where the bug is, plus GitHub's existing
  `bug` label, e.g. `api-v1: passes.php returns 503 for a valid grid`,
  labeled `api-v1` and `bug`. The prefix says where; the label says what
  kind. There is no `bug:` or `fix:` prefix.
- A **PR** takes the prefix and labels of the issue it closes, if any.
  Its description links the issue with `Closes #N` (or `Part of #N` when
  it doesn't finish it), so GitHub closes the issue on merge.
- The other usual GitHub labels (`enhancement`, `documentation` and so
  on) apply alongside these.
- Ask before adding a new prefix, and create its label at the same time.
- Why: one glance at the issue or PR list shows which part a task
  belongs to, the same way in every AMSAT-NA repo.
