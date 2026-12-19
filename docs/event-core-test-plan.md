---
pdm_version: "0.1"
id: event-core-test-plan
name: Event Core Test Plan
slug: event-core-test-plan
type: quality.test-plan
status: draft
created_at: 2026-12-19
updated_at: 2026-12-19
owners: [period-labs]
scope: "Verification of the specification and the PHP reference implementation"
relations:
  - {type: related_to, target: event-core-spec}
  - {type: related_to, target: event-core-io-contract-spec}
  - {type: related_to, target: event-core-calendar-core-mapping-spec}
  - {type: related_to, target: event-core-mvp-plan}
---

# Event Core Test Plan

## Scope

Conformance to the specification, the IO contract and the mapping; the PHP reference implementation; the dependency rule. Not covered: performance, concurrent writers, real authentication providers or databases, applications.

## Preconditions

- PHP 8.1 or later, 64-bit, with the default extensions. No Composer, network or time zone data is needed.
- For the schema check: Python 3 with `jsonschema`.
- For the Calendar Core check: a checkout of Calendar Core `v0.1.0`, which is only read.

## Cases

| Layer | Command | Checks |
| --- | --- | --- |
| Conformance, unit, traceability | `php implementations/php/tests/run.php [--verbose]` | All vectors and scenarios, limits, dependency scan, requirement IDs |
| Schema | `python3 tools/check_schema.py` | Schema is valid, accepts every valid document, and rejects those marked `"schema": "invalid"`. Independent of the PHP code |
| Calendar Core | `php implementations/php/tests/integration/calendar-core.php <checkout>` | Released Calendar Core accepts projected values and returns the expected results |

Expected values in `conformance/` were written by hand from the specification, not copied from output. An implementation in another language runs the same files: it compares `result` ignoring member order, or `error` by code.

### Required scenarios

| Work order item | Evidence (suite/case) |
| --- | --- |
| Occurrence, future plan, ongoing, unknown time, day, period | events/`actual-instant`, `planned-future`, `ongoing`, `unknown-occurrence-is-preserved-not-replaced-by-recorded-at`, `day-precision`, `date-range`, `interval-ending-exactly-at-recorded-at` |
| Recording after the fact; no substitution of unknown time | events/`recorded-after-the-fact`, `missing-occurrence-is-an-error-not-a-default` |
| Plan and occurrence distinct and linked | sets/`plan-and-realization-are-separate-events`, `realizes-needs-a-plan`; events/`planned-with-occurrence` |
| Purchase, recording, correction, approval | sets/`purchase-record-correct-approve`; scenario submission |
| No infinite regress of recordings | sets/`recording-does-not-require-more-events`, `recording-act-may-itself-be-recorded-explicitly` |
| Actor and subject differ | events/`actor-and-subject-are-different-references` |
| Invalid IDs, types, time bounds, references, relations | events, time, records, sets (error cases) |
| Calendar Core: exact, impossible, lossy | calendar-core-projection; integration check |
| Authentication, authorization, impersonation | scenario submission; unit BoundaryTest |
| Round trip, determinism, stable errors | every normalize vector runs twice; events/`canonical-bytes` |
| Core free of adapters and frameworks | unit BoundaryTest (DP-01) |

Each case lists the requirement IDs it covers in `req`. The runner fails if a requirement has no test or a test names an unknown requirement.

## Evidence

Command output, PHP versions and the exact commit are reported in the pull request and Issue #1, not stored here, so that this document does not go stale.

## Acceptance Criteria

- All three commands succeed at the commit under review, the first on PHP 8.1 to 8.5.
- An independent evaluator has repeated them and judged specification, dependency direction and safety: ACCEPT or REVISE.
- The implementer's own run does not replace that judgement.
