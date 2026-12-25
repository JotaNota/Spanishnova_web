# Backlog

Status: Draft
Date updated: 2026-05-28

## Purpose

Track what needs to be done.

GitHub Issues are the source of truth for user stories.

This file is a planning view. Do not use it as a replacement for GitHub Issues.

## Source of truth

- Repository: `https://github.com/JotaNota/Spanishnova_web.git`
- User stories: GitHub Issues
- Local planning view: this file
- Current state: `docs/current-state.md`
- Roadmap: `docs/roadmap.md`

## Issue rules

Each user story must be a GitHub Issue.

Each issue should include:

- User story
- Goal
- Acceptance criteria
- Scope
- Out of scope
- Agent owner
- Verification
- Related docs

## Labels

Recommended labels:

- `type: story`
- `type: task`
- `type: bug`
- `area: theme`
- `area: content`
- `area: seo`
- `area: ux-ui`
- `area: devops`
- `area: docs`
- `status: backlog`
- `status: ready`
- `status: in-progress`
- `status: blocked`
- `status: done`
- `priority: high`
- `priority: medium`
- `priority: low`

## Backlog view

| ID | GitHub Issue | Title | Area | Priority | Status | Agent | Notes |
|---|---|---|---|---|---|---|---|
| BL-001 | TBD | Create GitHub Issue labels | docs | High | Backlog | project-coordinator | Required before issue triage. |
| BL-002 | TBD | Populate initial GitHub user stories | docs | High | Backlog | project-coordinator | Convert roadmap items into issues. |
| BL-003 | TBD | Configure GitHub branch protection for `main` | docs | High | Backlog | project-coordinator | Require PRs before merge. |
| BL-004 | TBD | Confirm active WordPress theme and plugins | devops | High | Backlog | devops-release-agent | Needed for accurate current state. |
| BL-005 | TBD | Define internal linking rules | seo | High | Backlog | content-architect | Supports SEO-first content. |
| BL-006 | TBD | Define SEO metadata rules | seo | High | Backlog | seo-editorial-agent | Titles, descriptions, schema TBD. |
| BL-007 | TBD | Create practice content agent | content | Medium | Backlog | content-production-agent | CPT exists; agent missing. |
| BL-008 | TBD | Create resources content agent | content | Medium | Backlog | content-production-agent | CPT exists; agent missing. |
| BL-009 | TBD | Define newsletter/signup integration | marketing | Medium | Backlog | seo-editorial-agent | Integration TBD. |
| BL-010 | TBD | Audit archive and single templates | ux-ui | High | Backlog | ux-ui-agent | Reading experience and responsive QA. |
| BL-011 | TBD | Run WordPress theme QA checklist | qa | High | Backlog | qa-verifier | Before launch readiness. |
| BL-012 | TBD | Align WordPress taxonomies with content model | theme/content | High | In progress | content-architect | Code updated; wp-admin validation pending. |
| BL-013 | TBD | Clean up content pilot production docs | docs/content | Medium | Done | project-coordinator | Lightweight templates, pilot queue, log, and agent instructions aligned on `feature/content-pilot`. |
| BL-014 | [#33](https://github.com/JotaNota/Spanishnova_web/issues/33) | Implement Grammar lesson visual | ux-ui | High | Ready | unassigned | Weekly goal: implement the agreed two-column lesson layout and optional resource sidebar. |

| BL-015 | TBD | Correct Explore topic links and add level filters; improve lesson search | ux-ui | High | In progress | wp-theme-developer | Code implemented; PHP lint and LocalWP integration pending. |

| BL-016 | TBD | Visitor navigation recovery, moderated questions, lesson actions, diagnostic, local study and newsletter | ux-ui | High | In progress | wp-theme-developer | Implementation committed; PHP and LocalWP integration, email delivery and visual QA pending. |

| BL-017 | TBD | Unify visual components, simplify mobile navigation and lesson actions | ux-ui | High | In progress | ux-ui-agent | Implemented in theme; actual desktop/mobile LocalWP rendering and PHP lint pending. |

| BL-018 | TBD | Shared catalog, learner progress, route navigation, account study, contact and newsletter campaign | ux-ui | High | In progress | wp-theme-developer | Theme implementation; PHP/runtime, account registration settings, mail delivery and podcast media pending. |

| BL-019 | [#22](https://github.com/JotaNota/Spanishnova_web/issues/22) | Reject ambiguous importer rows and generated HTML | theme/content | High | In progress | wp-theme-developer | Regression tests offline; LocalWP verification pending. |
| BL-020 | TBD | Automate PHP, JS, CSV and offline regression checks | qa | High | In progress | qa-verifier | GitHub Actions workflow added; hosted run and LocalWP runtime checks pending. |

| BL-021 | TBD | Pre-release functional, SEO and performance remediation | qa/seo/theme | High | In progress | project-coordinator | Code and offline tests; LocalWP runtime, actual redirects and plugin metadata, mail and performance measurements remain pending before release. |

## Maintenance

- Add new work as GitHub Issues first.
- Update this file when issues are created, reprioritized, started, or completed.
- Update `docs/current-state.md` when work lands.
- Update `docs/roadmap.md` when sequence changes.

## Taxonomy cleanup

Goal: align WordPress taxonomy registration with the official content model.

Official custom taxonomy names:

```txt
level_tax
grammar_tax
topic_tax
```

Native WordPress tags:

```txt
post_tag
```

Important:

`post_tag` is the native WordPress tag taxonomy. Do not register a new custom taxonomy named `post_tag`.

Tasks:

- [x] Replace `level` with `level_tax`.
- [x] Replace `topic` with `topic_tax`.
- [x] Register `grammar_tax`.
- [x] Register `topic_tax`.
- [x] Register `level_tax`.
- [x] Associate native WordPress tags (`post_tag`) with all relevant CPTs.
- [x] Do not create a custom taxonomy named `post_tag`.
- [x] Confirm no code registers `vocabulary_tax`.
- [x] Confirm no code registers `reading_tax`.
- [x] Confirm `header.php` already resolves grammar links against `grammar_tax`.
- [x] Rename taxonomy templates for `level_tax` and `topic_tax`.
- [ ] Confirm taxonomy archive URLs.
- [ ] Flush rewrite rules after taxonomy changes.
- [ ] Validate WP admin taxonomy boxes for each CPT.

Acceptance criteria:

- `grammar_tax` exists and works in the WordPress admin.
- `topic_tax` exists and works in the WordPress admin.
- `level_tax` exists and works in the WordPress admin.
- Native WordPress tags are available for relevant CPTs.
- No custom taxonomy named `post_tag` is registered.
- `header.php` links do not fall back to `/grammar/` because of missing taxonomy registration.
- No documentation recommends `vocabulary_tax` or `reading_tax`.
- No code registers generic `level` or `topic` taxonomies.

