# Event Core PHP 参照実装

[仕様](../../docs/event-core-spec.md)と [IO 契約案](../../docs/event-core-io-contract-spec.md)の参照実装。PHP 8.1 以上(64-bit)、実行時依存なし。配布パッケージは無い。

## 実行

```sh
php implementations/php/tests/run.php            # 適合・単体・依存検査
echo '{"contract":"event-core-io/0.1","operation":"calendar_core.project","input":{"time":{"kind":"date","date":"2026-12-18"}}}' \
  | php implementations/php/bin/event-core       # 終了コード: 0 成功 / 1 契約エラー / 2 JSON 不正
```

すべての検証コマンドは[検証計画](../../docs/event-core-test-plan.md)にある。

## 構成

| 場所 | 内容 |
| --- | --- |
| `src/Event` `src/Record` `src/Reference` `src/Time` | ドメインの値。生成時に検証し、以後は不変 |
| `src/Graph` | 参照先が必要な規則(解決、循環、改訂の連続性) |
| `src/Io` | JSON との変換、正規化、操作の実行 |
| `src/Port` `src/Security` | 認証・認可・時計・ID・保存の契約。認可の既定は全拒否 |
| `src/Application` | `SubmissionService`: 認証 → 形式 → 認可 → 参照 → 保存 |
| `src/Adapter` | メモリ内の保存、Calendar Core への射影。Core からは参照しない |
| `tests/Fake` | テスト専用の認証・認可。本体に混入しないよう `src` の外に置く |

## 組み込み

`require 'implementations/php/autoload.php'` の後、`SubmissionService` に `Authenticator`、`EventStore`、`Clock`、`IdProvider`、`Authorizer` を渡す。`Authorizer` を省くと、すべての操作が拒否される。

`Codec` で復元した文書は、形式が正しいことしか保証しない。外部から届いた文書の `recorded_by` を信頼してはならず、下書きとして `SubmissionService` に渡す。
