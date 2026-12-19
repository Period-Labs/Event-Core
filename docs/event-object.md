# Event Object(移行済み)

この文書の内容は PDM 型付きの正本へ統合した。重複する authority を残さないため、ここには移行先だけを記す。初期の原文は [baseline 4a5308a](https://github.com/Period-Labs/Event-Core/blob/4a5308ad4c6f675f156a268ac5893e143dfb6b6a/docs/event-object.md) にある。

| 旧節 | 移行先 |
| --- | --- |
| 1 出来事と記録 | [Specification](event-core-spec.md): Record(RC)、Relations(RL)。図の `produces` / `revises` は Record の `produced_by` と `revision` で表す |
| 2 予定と実際の出来事 | [Specification](event-core-spec.md): EV-03、[Decision record](2026-12-19-event-core-mvp-decision.md): EC-101、OQ-04 |
| 3 属性候補 | [Specification](event-core-spec.md): Event。Status / Assertion は `nature` と `provenance`、Extensions は `attributes`、Location は OQ-11 |
| 4 時間 | [Specification](event-core-spec.md): Time(TM) |
| 5 関係 | [Specification](event-core-spec.md): Relations(RL) |
| 6 初期設計の評価基準 | [Test plan](event-core-test-plan.md): Required scenarios |

日本語訳: [仕様](../translations/ja-JP/event-core-spec.md)
