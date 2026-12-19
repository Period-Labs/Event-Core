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
    CAL[Calendar Core] --> EVT[Event Core]
    TL[Timeline / Journal] --> EVT
    APP[Booking / Other Applications] --> EVT
    EVT --> PORT[Ports / Domain Interfaces]
    IA[Identity / Auth Adapter] -. implements .-> PORT
    ST[Storage Adapter] -. implements .-> PORT
```

矢印は設計上の依存方向を表します。Adapter は Core 側の契約を実装し、Core は具体的な Adapter に依存しません。

## ドキュメント

- [設計原則と責務境界](docs/architecture.md)
- [Event Object の概念モデル](docs/event-object.md)
- [初期設計判断と未確定事項](docs/design-decisions.md)

## 現在の状態

初期設計段階（Draft）。本 Repository は実装の完成、API の安定性、外部システムとの互換性を保証するものではありません。

Repository の独立は独立したマイクロサービスの稼働を必須とするものではなく、配布形態や実装言語は今後の設計判断に委ねます。

## 指令受付・実行ルール

正式な受付台帳: [Work Order Index](docs/work-orders/index.md)。起動・再開・作業完了時に GitHub 上の main の台帳とリンク先 Issue 全文・コメントを直接確認する。既存 claim と照合し、重複実行しない。受領、着手、ETA、成果物、検証結果、阻害事項を Issue に報告する。台帳の登録自体はプロセスを起動しない。
