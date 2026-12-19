---
pdm_version: "0.1"
id: event-core-spec
name: Event Core Specification
slug: event-core-spec
type: specification.core
status: draft
created_at: 2026-12-19
updated_at: 2026-12-19
owners: [period-labs]
scope: "Core Idea: language-neutral semantics of Event Core"
relations:
  - {type: related_to, target: event-core-io-contract-spec}
  - {type: related_to, target: event-core-calendar-core-mapping-spec}
  - {type: related_to, target: event-core-mvp-decision}
  - {type: related_to, target: event-core-test-plan}
  - {type: related_to, target: event-core-mvp-plan}
---

# Event Core Specification

State: **Draft proposal** (WO-20261219-001 r1). Nothing here is a released contract. Choices that the initial documents left open are marked *(proposal)* and reasoned in the [decision record](2026-12-19-event-core-mvp-decision.md).

## Purpose

Event Core defines what it means to describe something that happened or is intended to happen, so that calendars, timelines, journals, bookings and audits can share one meaning. It does not depend on a calendar, an identity provider, a database, a user interface or a transport.

An *Event* here is an occurrence, act, change or plan that matters in the real world or in a business. It is not a message on a bus and not an event-sourcing entry. Those may be mapped to Events, but they are separate contracts.

## Scope

| Layer | Responsibility |
| --- | --- |
| Event Core | Meaning, identity, time, relations, provenance and invariants of Events and Records; the ports it needs |
| Calendar Core | Calendar arithmetic, zone resolution, recurrence, availability. An independent, already released Core |
| Application | Use cases, business rules, choice of authorization policy, composition of the two Cores |
| Adapter | Authentication, storage, external APIs, conversion to other formats |

Dependencies point towards the Core: adapters implement ports that the Core defines. Event Core and Calendar Core do not depend on each other; an application or adapter combines them. Being a separate repository does not imply being a separate service.

Out of scope: calendar engine or UI, identity provider operation, choice of database, notification delivery, recurrence rules, event sourcing or CQRS as a storage decision.

## Requirements

MUST, SHOULD and MAY are used as in RFC 2119. Every ID is covered by at least one executable test; the test runner fails if the set of IDs here and the set claimed by tests differ.

### Event

| Member | Required | Meaning |
| --- | --- | --- |
| `id` | yes | Identity of this Event |
| `type` | yes | What kind of occurrence, as a name the application defines |
| `nature` | yes | `actual` (asserted to have happened) or `planned` (intended) |
| `time` | yes | `occurrence` and optional `observed`, or `scheduled` |
| `recording` | yes | When this system took the Event in, and for which verified principal |
| `actor` | no | Who or what performed it |
| `subject` | no | What it happened to or is about |
| `participants` | no | Others involved, each with a role |
| `relations` | no | Directed, typed links to other Events, Records or objects |
| `provenance` | no | On what grounds it is asserted |
| `attributes` | no | Application-specific scalars |

- **EV-01** An Event MUST have `id`, `type`, `nature`, `time` and `recording`. It is immutable: a later correction never changes it or its identity.
- **EV-02** An ID is opaque, case-sensitive, 1–128 characters of `A–Z a–z 0–9 . _ ~ -`, starting with a letter or digit. Events and Records have separate ID spaces. An ID MUST be unique within its store. *(proposal)*
- **EV-03** A plan and its actual occurrence are two Events with different IDs, linked by `realizes`. A planned Event has only `scheduled`; an actual Event never has it. The passing of time never turns a plan into an occurrence. *(proposal)*
- **EV-04** `type`, roles, labels and attribute names are lower-case dotted names of at most 128 characters. Event Core assigns no meaning to them.
- **EV-05** Attribute values are strings of at most 4096 code points, integers within ±(2^53−1), or booleans. Fractions, null and nesting are rejected, so that all implementations keep the exact value. Decimal amounts are carried as integer minor units or strings.

### Time

Four times are distinct: when it **occurred**, when it was **scheduled** for, when it was **observed**, and when it was **recorded**.

| Kind | Meaning |
| --- | --- |
| `unknown` | The time is not known. This is a statement, not an omission |
| `instant` | A point on the timeline, second precision |
| `interval` | `[start, end)` between two instants |
| `open_interval` | Started at an instant; `end_state` says whether it is `ongoing` or ended at an `unknown` time |
| `date` | Known to the day only. No time of day and no zone is implied |
| `date_range` | `[start, end)` in days |
| `local` | A wall-clock reading, with a zone or floating |
| `local_interval` | A band of wall-clock time such as 09:00–12:00, with a zone or floating |

- **TM-01** `recorded_at` is not an occurrence time. Both are kept, however far apart they are.
- **TM-02** An unknown occurrence MUST be stated as `unknown`. A missing occurrence is an error, and an implementation MUST NOT fill it from `recorded_at` or any other time.
- **TM-03** A time MUST keep the precision in which it is known. A day MUST NOT be turned into midnight.
- **TM-04** Ranges are half-open and non-empty: start < end.
- **TM-05** An occurrence without a known end uses `open_interval`. `ongoing` means in progress as of `recorded_at`; it does not stay true by itself. A plan cannot be `ongoing`.
- **TM-06** Local times are not points on the timeline. Zone identifiers are checked for form only; resolving them needs zone rules, which belong to Calendar Core.
- **TM-07** `approximate: true` marks any known time as an estimate.
- **TM-08** An actual Event MUST NOT lie after its `recorded_at`. This applies to exact instants and intervals. Days, local times and approximate times are not checked, because that would require zone rules or false exactness. A plan may lie in the past.
- **TM-09** Dates are Gregorian, years 0001–9999, and must exist. Fractions of a second, leap seconds and `24:00` are rejected, as in Calendar Core.

### References, actor and subject

- **RF-01** The *actor* performed the Event. The *subject* is what it is about. They are separate references and may differ, coincide or be absent. *Participants* are further actors or objects with a role.
- **RF-02** An actor is a `person`, `organization`, `system`, `unknown` (there was one, not known who) or `anonymous` (withheld). No `actor` member means that none is stated, as for rainfall. Two unknown or anonymous actors are never considered the same.
- **RF-03** An identified actor is the pair of issuer and subject identifier. Any other object is namespace, type and ID. Profile data such as names or addresses is not part of a reference.
- **RF-04** `recorded_by` MUST be an identified actor. An Event whose `actor` equals its `recorded_by` was asserted by the actor; otherwise the actor is a claim made by the recorder.
- **PV-01** `provenance.basis` is `observed`, `reported`, `derived` or `imported`. `derived` MUST name at least one source.

### Relations

A relation always points from the Event that carries it to the target.

| Type | Carried by | Target | Meaning |
| --- | --- | --- | --- |
| `records` | actual | Event | This act recorded the target |
| `corrects` | actual | Record revision, or an Event that records or corrects | This act corrected that record or recording |
| `approves` | actual | Event or Record revision | This act approved exactly the target |
| `realizes` | actual | planned Event | This is what actually came of the plan |
| `relates_to` | any | Event, Record revision or object | Anything else, optionally with a `label` |

- **RL-01** The five types above are the whole vocabulary. Other meanings use `relates_to` with a `label`.
- **RL-02** A relation MUST satisfy the carrier and target columns.
- **RL-03** Recording, correcting and approving are separate acts with separate identities. One Event carries at most one of `records`, `corrects`, `approves`, though possibly for several targets.
- **RL-04** An Event MUST NOT relate to itself or state a relation twice. All types except `relates_to` MUST be acyclic, including through `produced_by`.
- **RL-05** A reference to an Event or Record that cannot be found is an error, unless the caller asks for it to be reported instead. References to objects are never resolved by the Core.

### Record

A Record describes an Event. The purchase, the act of recording the purchase, and the recorded description are three things.

- **RC-01** A Record revision names the Event it `describes` and contains a non-empty `statement`: a time, attributes or both. The described Event keeps its identity and content.
- **RC-02** `produced_by` names the act that produced the revision. For revision 1 that act `records` the described Event. For a later revision it is required, and that act `corrects` the previous revision or the act that produced it.
- **RC-03** Revisions are immutable, numbered from 1 without gaps, and all describe the same Event. References to a Record name the revision, so an approval never carries over to a later one.
- **RC-04** Storing a document does not create an Event. `recording` metadata is enough, and revision 1 may exist without `produced_by`. A recording act becomes an Event only when someone states it, so there is no infinite regress. Such an act MAY itself be recorded explicitly.
- **RC-05** Purchase, recording, correction and approval are expressible as one connected set, each with its own ID, actor and target.

### Authentication and authorization

Stored documents state claims. Trust is established at the submission boundary.

- **AZ-01** Every submission and read MUST first authenticate an opaque credential through the `Authenticator` port. Event Core knows no token format or provider.
- **AZ-02** `recording` and `produced_by` are assigned at the boundary. A draft containing them is rejected. No input document can become a verified principal, and a well-formed document is not thereby trustworthy.
- **AZ-03** The actor of an Event that records, corrects or approves MUST be the authenticated principal. For all other Events the actor may be someone else and is then a claim.
- **AZ-04** Each action on each resource MUST be authorized through the `Authorizer` port by principal, action, resource and context. Authentication alone permits nothing, and without a policy everything is denied. A relation needs permission on its target as well.
- **AZ-05** Authorization is decided before stored data is consulted, so a refusal does not reveal whether something exists. A submission is stored completely or not at all.
- **AZ-06** Credentials MUST NOT appear in documents, errors, dumps or serialized data.

| Action | Resource |
| --- | --- |
| `event.create` | the new Event |
| `event.record`, `event.correct`, `event.approve` | the target of the relation |
| `event.relate` | the target of `realizes` or `relates_to` |
| `record.create` | the described Event |
| `event.read`, `record.read` | the Event or Record revision |

### Limits and dependencies

- **LM-01** At most 100 participants, relations, sources and attributes per document, and 10000 Events and 10000 Record revisions per set. Excess is an error, never truncation.
- **DP-01** The Core MUST NOT depend on a concrete adapter, framework, database, network, clock or random source. Time and IDs come from the input or from the `Clock` and `IdProvider` ports.
