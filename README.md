# Event Core

**出来事を記述し、時間・主体・関係・来歴によって参照可能にするための共通ドメイン基盤。**

Event Core は、予定管理に限らず、実際に発生した出来事、予定された出来事、記録・訂正・承認といった行為を一貫した概念で扱うことを目指す独立した Core です。

## 目的

- Calendar、Timeline、Activity Log、Journal、Booking、監査等で共有可能な Event Object の意味と境界を定義する。
- 出来事の発生・予定と、それについての記録・観測・主張を区別しつつ関連付ける。
- ドメインモデルを、特定の認証基盤、データベース、UI、通信方式から独立させる。
- 時間軸による参照に加えて、出来事同士や他の Object との関係を扱えるようにする。

## 基本構造

```mermaid
flowchart TD
    TL[Timeline / Journal] --> EVT[Event Core]
    APP[Booking / Other Applications] --> EVT
    APP --> CAL[Calendar Core]
    EVT --> PORT[Ports / Domain Interfaces]
    IA[Identity / Auth Adapter] -. implements .-> PORT
    ST[Storage Adapter] -. implements .-> PORT
    TP[Calendar Core Projection Adapter] --> EVT
    CAL -. 将来の利用方向 .-> EVT
```

矢印は設計上の依存方向を表します。Adapter は Core 側の契約を実装し、Core は具体的な Adapter に依存しません。現在、Event Core と Calendar Core は互いに依存せず、Application が組み合わせます。

## ドキュメント

正本は英語。日本語訳は `translations/ja-JP/` にある(仕様と判断記録のみ)。

- [仕様](docs/event-core-spec.md)([日本語訳](translations/ja-JP/event-core-spec.md))
- [IO 契約案 `event-core-io/0.1`](docs/event-core-io-contract-spec.md)、[JSON Schema](schemas/event-core-io-0.1.schema.json)、[適合テストデータ](conformance)
- [Calendar Core との対応](docs/event-core-calendar-core-mapping-spec.md)
- [設計判断と未決事項](docs/2026-12-19-event-core-mvp-decision.md)([日本語訳](translations/ja-JP/2026-12-19-event-core-mvp-decision.md))
- [検証計画](docs/event-core-test-plan.md)、[MVP 計画](docs/event-core-mvp-plan.md)
- [PHP 参照実装](implementations/php/README.md)

## 現在の状態

MVP の提案段階(Draft)。仕様・契約名・版はいずれも未承認で、API の安定性や互換性を保証しない。パッケージは配布していない。

Repository の独立は、独立したマイクロサービスの稼働を必須とするものではない。

## 指令受付・実行ルール

正式な受付台帳: [Work Order Index](docs/work-orders/index.md)。起動・再開・作業完了時に GitHub 上の main の台帳とリンク先 Issue 全文・コメントを直接確認する。既存 claim と照合し、重複実行しない。受領、着手、ETA、成果物、検証結果、阻害事項を Issue に報告する。台帳の登録自体はプロセスを起動しない。
