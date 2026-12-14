# Run report: spec 018 Feed scenario tests on the local WooCommerce
Date: 2026-12-14 · Size: M · Branch: feature/018-feed-scenario-tests · dc-dev-team version: 1.3.1
Kickoff: parallel specs = not asked (one spec), browser QA = not asked (no screen), hours estimated then = 5

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| supervisor | 1 | 240 | 83 | 358k | 10.80 |
| docs-writer | 1 | 0 | 7 | 39k | 0.13 |
| security-reviewer | 1 | 2 | 15 | 54k | 0.60 |
| code-reviewer | 2 | 9 | 48 | 128k | 2.35 |
| architect | 1 | 14 | 37 | 211k | 3.45 |
| performance-reviewer | 2 | 2 | 13 | 66k | 0.79 |
| implementer | 7 | 160 | 284 | 325k | 10.32 |
| **total** | 14 agent runs, 1 sessions | 428 | | | **28.46** |

## Flow
- Tasks in the spec: 6 (5 + Task 1b added at the checkpoint) · implementer runs: 7 (fixes among them: 1) · test-engineer runs: 0
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 0
- Returns from the quality gate: 0
- Review round 1: code BLOCK, security PASS, performance PASS
- Round 2: code-reviewer delta, PASS · Blockers: 1 · Follow-ups: 5 from review (F-UP-018-07..11) + 4 pinned suite behaviours (03..06)
- Browser QA: did not run (no screen)
- Docs writer: ran, spec/code differences found: 0 (the developer.md pinned list missed F-UP-018-05, fixed)
- Human interventions beyond the spec approval: 2 (checkpoint decisions R25–R27: fix F-UP-018-01/02 now, measurements at ≤ 500 products; "let the 3000-product seed run")
- Usage-limit messages: 0

## Task 6 (added by Theo after the PR was ready)
- Follow-ups fixed in the same PR: F-UP-018-05, -06, -07, -09, -10 (R28–R34); F-UP-018-03 accepted, -11 closed.
- Implementer runs: 4 (Task 6, R29 basis change, review fix, R34 fix) · reviews: code 3 (BLOCK, BLOCK, PASS), security 2 (PASS, PASS)
- Human interventions: 2 (which follow-ups to fix; approval of the round-2 BLOCK fix)
- Blockers found by review that the suite missed: R29 applied to the wrong groups (scenario covered only colour-only); doubled entities in term names (no fixture had `&` in a term name).

## What slowed us down
- R1 measurement: seeding 3000 variable products × 5 took ~0.2–0.4 products/s on the local site; two attempts were killed after ~70 min, settled on 800 products (Theo accepted). The spec asked 3000 without a timing check.
- wp-cron on WordPress 7.2 writes on `shutdown` and through a loopback request, which made the suite's final DB check fail intermittently until the runner waited for and suppressed cron.
- The R26 fix passed the suite in Task 1b only because the test profile had two size attributes; the code-reviewer caught the one-size case.

## Suggestion for the dc-dev-team plugin
- Fixes of output encoding need fixtures created the way WordPress stores data (terms escaped by `pre_term_name`), not raw strings with kses removed.
- When a spec asks a seeded-catalogue measurement, the architect should state a size the local site can seed in ≤ 10 minutes (measure one batch first), not a production-like size.
- For fixes of output (links, encodings), the brief should require a scenario per setting variant that changes the code path (e.g. one vs several configured attributes), not just the profile's default.

## What the human found in their own testing (filled in later)
- 
