---
pdm_version: "0.1"
id: event-core-calendar-core-mapping-spec
name: Event Core to Calendar Core Mapping Specification
slug: event-core-calendar-core-mapping-spec
type: specification.core
status: draft
created_at: 2026-12-19
updated_at: 2026-12-19
owners: [period-labs]
scope: "Adapter: projection of Event Core times to calendar-core-io/0.1"
relations:
  - {type: related_to, target: event-core-spec}
  - {type: related_to, target: event-core-io-contract-spec}
  - {type: related_to, target: event-core-test-plan}
---

# Mapping to Calendar Core

State: **Draft proposal**. Basis: Calendar Core `v0.1.0`, commit `30ffba07d5a8aba53028d49b1d7bdeebddc2fa91`, contract `calendar-core-io/0.1`. On 2026-12-19 its `main` (`0382ab7`) differed from that commit only in documentation.

## Purpose

State which Event Core times have a Calendar Core value, which do not, and what is lost.

## Scope

An adapter in this repository that uses only the published text forms. It contains no Calendar Core code and adds no dependency in either direction. Recurrence, availability and slots stay in Calendar Core and are not reimplemented. A future Calendar Core that uses Event Core is a possible direction, not part of this work.

## Requirements

| Event Core time | Calendar Core value | Remark |
| --- | --- | --- |
| `instant` | Instant | exact |
| `interval` | Interval | exact, both `[start, end)` |
| `date` | CivilDate | exact; an all-day DateRange is that day and the next |
| `date_range` | DateRange | exact |
| `local` with zone | input of `zone.resolve` | exact until resolved; the caller chooses the disambiguation for gaps and folds |
| `local` without zone | LocalDateTime | exact, but no point on the timeline until a zone is chosen |
| `local_interval` with zone | two inputs of `zone.resolve` | the resolved ends form an Interval only if start < end still holds after a zone transition |
| `local_interval` without zone | none | `not_convertible` |
| `open_interval` | Instant (start only) | loses `open_end` |
| `unknown` | none | `not_convertible`, always |
| any with `approximate` | as above | loses `approximate` |

- **CC-01** A convertible time yields the target type and a value in the text form of `calendar-core-io/0.1`.
- **CC-02** A time without a counterpart is `not_convertible`. It MUST NOT be replaced by `recorded_at`, today or an unbounded range.
- **CC-03** A conversion that would lose information is refused with `information_loss` unless the caller passes `allow_loss`. The result then lists what was lost.

Only the time is projected. Identity, nature, actor, relations and provenance have no place in Calendar Core values, so an application keeps the Event ID next to the projected value, for example as the `id` of an `interval.conflicts` item. In particular, Calendar Core cannot tell a plan from an occurrence.

In the other direction, Instant, Interval, CivilDate, DateRange and LocalDateTime are valid as `instant`, `interval`, `date`, `date_range` and `local` without conversion. An expanded recurrence becomes one planned Event per occurrence that the application chooses to keep. Calendar Core's Duration, LocalTime, WeeklyWindow and Rule have no counterpart.
