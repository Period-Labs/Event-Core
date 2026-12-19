---
pdm_version: "0.1"
id: event-core-mvp-plan
name: Event Core MVP Plan
slug: event-core-mvp-plan
type: planning.plan
status: draft
created_at: 2026-12-19
updated_at: 2026-12-19
owners: [period-labs]
scope: "WO-20261219-001 r1"
relations:
  - {type: related_to, target: event-core-spec}
  - {type: related_to, target: event-core-mvp-decision}
  - {type: related_to, target: event-core-test-plan}
---

# Event Core MVP Plan

## Objective

Show with executable tests that plans, occurrences, recordings, corrections and approvals can be expressed without depending on a calendar.

## Scope

Work order [WO-20261219-001 r1](https://github.com/Period-Labs/Event-Core/issues/1). Not included: merge to main, tag, release, package publication, deployment, changes to other repositories, real credentials or personal data.

## Steps

1. Specification, IO contract, schema and vectors — proposed.
2. PHP reference implementation, ports, fakes — implemented.
3. Implementer verification ([test plan](event-core-test-plan.md)) — evidence in the pull request.
4. Independent evaluation at an exact commit — **waiting**; evaluator B [accepted the task](https://github.com/Period-Labs/Event-Core/issues/1#issuecomment-7858031353).
5. Owner decision on the proposals and on merging — **waiting**.

## Dependencies

- Calendar Core `v0.1.0` and PDM, both read-only.
- Report of the independent evaluator, and Owner GO.

## Completion

The work order is complete when the evaluator has reported ACCEPT and the Owner has decided. A draft pull request alone is not completion.

Japanese Translation Companions exist for the specification and the decision record. The IO contract, mapping, test plan and this plan are not translated yet.
