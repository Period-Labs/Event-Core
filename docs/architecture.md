# Architecture(移行済み)

この文書の内容は PDM 型付きの正本へ統合した。重複する authority を残さないため、ここには移行先だけを記す。初期の原文は [baseline 4a5308a](https://github.com/Period-Labs/Event-Core/blob/4a5308ad4c6f675f156a268ac5893e143dfb6b6a/docs/architecture.md) にある。

| 旧節 | 移行先 |
| --- | --- |
| 1 位置付け、2 責務境界、3 依存性の方向 | [Specification](event-core-spec.md): Purpose、Scope、DP-01 |
| 4 Identity / Authentication / Authorization | [Specification](event-core-spec.md): References、Authentication and authorization(RF、AZ) |
| 5 永続化と変更履歴 | [Specification](event-core-spec.md): Record(RC)、[Decision record](2026-12-19-event-core-mvp-decision.md): EC-102、OQ-05、OQ-08 |
| 6 実装対象外 | [Specification](event-core-spec.md): Scope |

日本語訳: [仕様](../translations/ja-JP/event-core-spec.md)
