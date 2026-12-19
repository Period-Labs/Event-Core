# Event Core Work Order Index

Updated: 2026-12-19 (JST)

## 指令受付・実行ルール

起動・再開・各作業完了時に GitHub 上の main の本 Index を直接取得し、未処理 Work Order とリンク先 Issue 全文・コメントを確認する。ローカルの古いファイルだけで判断しない。

受領したら Issue に担当・着手・ETA・予定成果物を報告し、作業中は定期的に進捗を報告する。完了時は PR・exact commit SHA・検証結果・阻害事項・残務を報告する。既存 claim を確認し、重複実行しない。指令台帳を確認できない場合はその旨を報告し、勝手に完了扱いにしない。実行中の作業を壊す pull/reset は禁止。

| Work Order | 対象 | 状態 | 指令 |
| --- | --- | --- | --- |
| WO-20261219-001 r1 | Event Core 最小ドメイン仕様・参照実装・Adapter・検証 | OPEN / 受領待ち | [Issue #1](https://github.com/Period-Labs/Event-Core/issues/1) |

個別指令の正本はリンク先 Issue 本文・コメント。実行者・独立 Evaluator は未割当。Index への登録は実行プロセスを自動起動するものではない。main merge、tag/release、配備、他 Repository の変更等は Owner の明示 GO まで禁止。
