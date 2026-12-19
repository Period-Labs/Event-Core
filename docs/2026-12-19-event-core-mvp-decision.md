---
pdm_version: "0.1"
id: event-core-mvp-decision
name: Event Core MVP Design Decision
slug: event-core-mvp-decision
type: architecture.decision
status: draft
created_at: 2026-12-19
updated_at: 2026-12-19
owners: [period-labs]
scope: "Initial policies, MVP proposals and open questions"
relations:
  - {type: related_to, target: event-core-spec}
  - {type: related_to, target: event-core-io-contract-spec}
  - {type: related_to, target: event-core-mvp-plan}
---

# Event Core MVP: decisions, proposals and open questions

State: **Draft**. This document replaces `design-decisions.md` as the authority for decisions.

## Context

The initial documents (baseline `4a5308a`) set directions and left ten questions open. WO-20261219-001 asks for a working MVP whose reversible choices are proposed with reasons and alternatives, not silently finalized.

### Policies carried over unchanged

| ID | Policy | Status |
| --- | --- | --- |
| EC-001 | Event Core is a repository independent of Calendar Core | adopted |
| EC-002 | Events cover occurrences, acts, changes and plans, not only appointments | adopted |
| EC-003 | The act of recording can be expressed as another Event | adopted |
| EC-004 | Calendar Core uses Event Core, with no dependency in the opposite direction | initial policy; read as a possible future direction, as the work order states |
| EC-005 | Authentication, external integration and persistence live in adapters | initial policy |
| EC-006 | Domain Events and technical delivery events have separate contracts | initial policy |
| EC-007 | Occurrence time and recording time are distinct | initial policy |
| EC-008 | Independent repository and independent deployment are separate decisions | initial policy |

"Adopted" reflects directions stated in conversation. It does not mean a frozen specification or an approved release.

## Decision

All of the following are **proposals awaiting Owner approval**.

| ID | Proposal | Reason | Alternative not taken |
| --- | --- | --- | --- |
| EC-101 | Plan and occurrence are separate Events linked by `realizes` | Either can exist without the other, and neither overwrites the other's time | One ID with a lifecycle status: shorter, but loses the plan when reality differs |
| EC-102 | Events are immutable; Records carry numbered revisions | Corrections stay visible, and an approval refers to exactly what was approved | Editing in place with an audit log: hides the domain meaning of a correction |
| EC-103 | Unknown time is an explicit value, and a missing time is an error | The omission cannot be filled in later by mistake | Optional member: invites defaulting to the recording time |
| EC-104 | Five relation types, with `relates_to` and a label for the rest | Only types with checkable rules earn a name | Open vocabulary: constraints could not be checked |
| EC-105 | Trust is derived from `actor` = `recorded_by`, not stored as a flag | A flag could be forged or go stale | `assurance` member on the actor |
| EC-106 | Acts require the actor to be the authenticated principal | Prevents approving in someone else's name | Delegation, see OQ-07 |
| EC-107 | Unknown members are rejected | Evidence must not be dropped silently | Ignoring them as Calendar Core does: easier to extend |
| EC-108 | Second precision and the text forms of `calendar-core-io/0.1` | Exact exchange without conversion | Sub-second precision, see OQ-03 |
| EC-109 | The language-neutral specification, schema and vectors are the Core; PHP is the first reference implementation, PHP 8.1 or later, without runtime dependencies | Same language, minimum version and layout as Calendar Core's reference implementation, so both can be combined in one process | TypeScript (browser use) or Python (PDM tooling): possible later, judged by passing the same vectors |
| EC-110 | No package metadata yet; use by path with `autoload.php`, or by process with `bin/event-core` | Distribution is not approved | Composer package, as Calendar Core does; a package per language |

## Consequences

- Applications create two Events for a plan that took place, and show corrected values by reading the latest Record revision.
- Adding an optional member needs a new contract version on both sides (EC-107).
- PHP 8.1 and 8.3.6 corrupt memory when a constructor throws inside a pending call whose arguments contain a first-class callable. The codec avoids this form, and the vectors crash on those versions if it returns. PHP 8.4 and 8.5 were not affected.

### Open questions

The number in parentheses is the corresponding item of the initial list.

| ID | Question | Position in the MVP |
| --- | --- | --- |
| OQ-01 (1) | Globally unique IDs across stores, and their scheme | Unique per store, opaque |
| OQ-02 (2) | Registry, schema and versioning of event types and attributes | Application-defined names, scalar values |
| OQ-03 (3) | Sub-second precision, margins of estimates, other calendars | Not expressible; only `approximate` |
| OQ-04 (4) | Cancelled, changed and unfulfilled plans; link from a plan to its recurrence rule | `relates_to` with a label; no own rules |
| OQ-05 (5) | Retraction, deletion duties and retention versus immutability | Not defined. To be settled before real personal data is stored |
| OQ-06 (6) | Temporal order of acts, e.g. approval before recording; further relation types | Not checked |
| OQ-07 (7) | Delegation, acting for an organization, visibility and tenant separation | Not defined; the policy sees principal, action, resource and context |
| OQ-08 (8) | Distribution, further languages, persistence contract, remote API | Port and in-memory adapter only |
| OQ-09 (9) | iCalendar and other external formats | Only Calendar Core values are mapped |
| OQ-10 (10) | Compatibility promise, licence, contribution policy | Unchanged, Owner decision |
| OQ-11 | Location as a member of its own | A participant or subject with an object reference |
| OQ-12 | Days, local times and approximate times that obviously lie in the future of `recorded_at` | Accepted (TM-08) |
| OQ-13 | Clock differences between the source and the recording system | An instant even one second ahead is rejected |
