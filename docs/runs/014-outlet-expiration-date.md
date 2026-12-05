# Run report: spec 014 Outlet and Expiration Date
Date: 2026-12-05 · Size: M · Branch: feature/014-outlet-expiration-date · dc-dev-team version: 1.3.1
Kickoff: parallel specs = not asked (the order 013 → 014 → 016 → 015 is sequential), browser QA = yes, in Theo's own Chrome, hours estimated then = not recorded

## Cost and time
| agent | runs | minutes | steps | max context | est. USD |
|---|---|---|---|---|---|
| docs-writer | 1 | 4 | 21 | 153k | 0.93 |
| supervisor | 1 | 312 | 77 | 302k | 8.95 |
| security-reviewer | 2 | 5 | 33 | 124k | 1.78 |
| test-engineer | 1 | 3 | 12 | 94k | 0.56 |
| code-reviewer | 2 | 9 | 57 | 204k | 3.55 |
| architect | 1 | 66 | 152 | 363k | 14.04 |
| performance-reviewer | 2 | 49 | 48 | 188k | 5.70 |
| browser-qa | 1 | 10 | 50 | 268k | 2.00 |
| implementer | 6 | 200 | 231 | 183k | 7.52 |
| **total** | 16 agent runs, 1 sessions | 658 | | | **45.03** |

Usage-limit messages: 0. Estimated at API list prices. Supervisor minutes are session length, not working time.

## Flow
- Tasks in the spec: 5 · implementer runs: 6 (fixes among them: 1) · test-engineer runs: 1
- Questions from the test-engineer: 0 · acceptance tests the implementer changed: 0. The test helper `get_tag_ids()`, added in task 1, had the wrong signature and made `ProductChecksTest` fatal; task 2 fixed it. In the fix round, `ProductFieldAbilitiesTest` (task 5) moved from message texts to error codes.
- Returns from the quality gate: 0
- Spec performance review: BLOCK once, then PASS after one revision. A delta after Theo added the write ability at approval: PASS with one minor, which the supervisor fixed in the spec.
- Review round 1: code PASS, security PASS, performance PASS
- Round 2: not needed. The in-place fixes of 6 non-blocking findings (Theo's standing rule) were re-checked in delta by code and security: PASS, PASS · Blockers: 0 · Follow-ups: 2
- Browser QA: PASS, steps 7/7 plus 4 ability acceptance items, fix needed: no
- Docs writer: ran, spec/code differences found: 0
- Human interventions beyond the spec approval: 0
- Usage-limit messages: 0

## What slowed us down
- Task 2's cost check, about 3 hours of the implementer's time. Most of it was waiting for background jobs: building the 1,000 × 10 fixtures and three full runs each on base and branch for two fixtures. The interim hand-back while it waited, then a context compaction, lost the final numbers, so a message had to ask for them again.
- The spec took one architect run of 66 minutes ($14). It included a performance BLOCK and a second delta after the write ability was added at approval.
- The storefront query count came out as 138 in task 2 and 92 in task 3, because the two tasks counted with different methods.

## Suggestion for the dc-dev-team plugin
- Measure a spec's cost once, after the last task: a "cost check" step before review, not inside an implementer task, with fixtures reused between specs of the same repo.
- Name one exact command for each number in the spec's performance budget (for example the storefront query count), so that two runs measure the same thing.
- Tell implementers to send their single hand-back only when their background jobs have ended, never an interim one.

## What the human found in their own testing (filled in later)
- 
