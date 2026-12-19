---
pdm_version: "0.1"
id: event-core-io-contract-spec
name: Event Core IO Contract Specification
slug: event-core-io-contract-spec
type: specification.core
status: draft
created_at: 2026-12-19
updated_at: 2026-12-19
owners: [period-labs]
scope: "Core Idea: proposed language-neutral data and operation contract event-core-io/0.1"
relations:
  - {type: related_to, target: event-core-spec}
  - {type: related_to, target: event-core-calendar-core-mapping-spec}
  - {type: related_to, target: event-core-mvp-decision}
  - {type: related_to, target: event-core-test-plan}
---

# Event Core IO Contract (proposal: event-core-io/0.1)

State: **Draft proposal**. The name and version are proposed, unpublished and may change without compatibility handling until the Owner releases them.

## Purpose

Fix a data and operation contract that applications and implementations in any language can share. Meaning is defined in the [specification](event-core-spec.md); this document defines its JSON form. The machine-readable counterparts are [`schemas/event-core-io-0.1.schema.json`](../schemas/event-core-io-0.1.schema.json) and [`conformance/`](../conformance).

## Scope

Envelopes, value forms, operations, error codes and version rules. The transport is not prescribed. The JSON Schema covers structure only; order of ranges, existence of dates, comparison with `recorded_at`, self-reference and all rules across documents need an implementation.

## Requirements

Implementations and applications follow the envelopes, values, operations, error codes and version rules below.

### Envelopes

```json
{"contract": "event-core-io/0.1", "operation": "<name>", "input": {}}
{"ok": true,  "result": {}}
{"ok": false, "error": {"code": "<stable>", "message": "<for humans, not stable>"}}
```

- **IO-01** Another contract identifier or an unknown operation is `unsupported`.
- **IO-02** Every JSON request gets one of the two response envelopes. A defect is reported as `internal_error` without internal details.
- **IO-03** Unknown members are rejected with `unknown_field`. This differs from Calendar Core, which ignores them: an Event is kept as evidence, and dropping part of it silently would be a loss nobody notices.
- **IO-04** Types are strict. Nothing is coerced, `null` is never a value, and `{}` and `[]` are different.
- **IO-05** Output is normalized: instants in UTC with `Z`, local times with seconds; empty lists, empty attributes and `approximate: false` omitted. Array order is preserved. Normalizing twice changes nothing. The original offset is not kept; use `local` with a zone when it matters.
- **IO-06** The canonical bytes of a document are UTF-8 JSON with members sorted by name in byte order, no insignificant whitespace, and only `"`, `\` and control characters escaped. Equal documents have equal bytes.
- **IO-07** With the same input, clock and IDs, every operation gives the same output.

JSON with duplicate member names is outside the contract. The PHP implementation cannot detect it and keeps the last one.

### Values

| Value | Form |
| --- | --- |
| Instant | RFC 3339, second precision, `Z` or `±HH:MM`; 0001-01-01T00:00:00Z to 9999-12-31T23:59:59Z |
| Date, local time, zone | `YYYY-MM-DD`; `YYYY-MM-DDTHH:MM[:SS]`; `UTC` or `Area/Location` |
| Time | `{"kind": ...}` with `at` (instant), `date` (date), `local` and optional `zone` (local), `start` and `end` (ranges), `end_state` (open_interval); optional `approximate` except for `unknown` |
| Actor reference | `{"kind": "person"\|"organization"\|"system", "issuer", "subject"}` or `{"kind": "unknown"\|"anonymous"}` |
| Object reference | `{"kind": "object", "namespace", "type", "id"}` |
| Event, Record reference | `{"kind": "event", "id"}`; `{"kind": "record", "id", "revision"}` |

```json
{"id": "e3", "type": "purchase_corrected", "nature": "actual",
 "time": {"occurrence": {"kind": "instant", "at": "2026-12-19T02:00:00Z"}},
 "actor": {"kind": "person", "issuer": "idp.example", "subject": "bob"},
 "relations": [{"type": "corrects", "target": {"kind": "record", "id": "r1", "revision": 1}}],
 "recording": {"recorded_at": "2026-12-19T03:00:00Z",
               "recorded_by": {"kind": "person", "issuer": "idp.example", "subject": "bob"}}}
```

### Operations

| Operation | Input | Result |
| --- | --- | --- |
| `event.normalize` | `event` | `event` |
| `record.normalize` | `record` | `record` |
| `set.validate` | `events`?, `records`?, `allow_unresolved`? (default false) | `events`, `records` (counts), `unresolved` (references) |
| `calendar_core.project` (adapter, optional) | `time`, `allow_loss`? (default false) | `target`, `value`, `losses` |

Submission and reading are not envelope operations, because they need a credential that only the application's own channel can supply. Their behaviour is fixed by [`conformance/scenarios/`](../conformance/scenarios): input is `{"event"?: draft, "record"?: draft}`, where a draft is the document without `recording` and `produced_by` and with an optional `id`.

### Error codes

| Code | Meaning |
| --- | --- |
| `invalid_value`, `missing_field`, `unknown_field` | Form of a document |
| `server_assigned_field` | A draft contains a member that the boundary assigns |
| `invalid_time` | Malformed, non-existent or out-of-range time, or an empty range |
| `nature_time_mismatch` | A time that does not belong to the Event's nature |
| `future_occurrence` | An actual Event after its `recorded_at` |
| `invalid_reference` | Unknown reference kind, or a kind not allowed there |
| `unresolved_reference` | Referenced Event or Record not found |
| `relation_constraint`, `relation_cycle` | RL-02 to RL-04 |
| `record_constraint` | RC-02, RC-03 |
| `duplicate_id` | Event ID or Record revision already exists |
| `limit_exceeded` | LM-01 |
| `unauthenticated`, `forbidden`, `actor_mismatch` | AZ-01, AZ-04, AZ-03 |
| `not_found` | Permitted read of something that does not exist |
| `not_convertible`, `information_loss` | CC-02, CC-03 |
| `unsupported`, `internal_error` | IO-01, IO-02 |

When a document has several faults, which one is reported is not specified.

### Versions

Once released, `MAJOR.MINOR` applies: MINOR only adds, MAJOR may change meaning or codes. Because unknown members are rejected, a receiver accepts only the versions it knows, and producers state the version they use.
