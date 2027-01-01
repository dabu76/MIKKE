# 技術的決定記録（ADR）

正本は Notion「08｜開発ロードマップ・技術的決定」。ここは参照用のコピーです。設計を変えるときは Notion 側も更新してください。

| ID | テーマ | 現時点の方針 | 状態 |
| --- | --- | --- | --- |
| ADR-001 | フロントエンド | Vue 3 + TypeScript | 合意済み |
| ADR-002 | バックエンド | Laravel | 提案 |
| ADR-003 | DB | PostgreSQL + PostGIS | 提案 |
| ADR-004 | 初期認証 | 旅行者ログイン不要、管理者ログイン必須 | 合意済み |
| ADR-005 | 組織モデル | 初期 1 組織、複数組織対応のデータ設計 | 合意済み |
| ADR-006 | コンテンツ対象 | 場所単位・地域単位の両方 | 合意済み |
| ADR-007 | 推薦軸・関心推定 | 距離・行動ベースの関心・発見価値・品質・多様性。初回の明示的な関心選択は必須にしない | 合意済み |
| ADR-008 | アプリ分割 | 1 コードベース内で領域分離を初期案とする | 提案 |
| ADR-009 | 公開ID | places / contents に UUID（v4）の public_id を持たせ、内部の連番IDは外部に出さない | 合意済み |
| ADR-010 | APIレスポンス | 成功は data / meta、エラーは error { code, message, details }。一覧はカーソル方式 | 合意済み |
| ADR-011 | テストDB | Feature テストは専用の mikke_test（PostgreSQL + PostGIS）で実行する | 合意済み |
| ADR-012 | 地図 | Google マップ（Maps JavaScript API） | 合意済み |
| ADR-013 | デザイン | 街の小冊子をイメージした独自スタイル。UIライブラリは使わない。写真がない間は自作の挿絵を使う | 合意済み |
| ADR-014 | コレクション | collections / collection_contents テーブルで管理し、公開中の特集は1件に限る | 合意済み |
| ADR-015 | レイアウト | リキッドレイアウト。ルートの font-size を `calc(16 / デザイン幅 * 100vw)`（スマホ 375px・PC 1440px）で決め、サイズは rem で書く。詳細は CLAUDE.md | 合意済み |
| ADR-016 | 写真 | Google Places の写真・内容は保存しない（place_id のみ）。掲載写真は自前アップロードと自由ライセンスの Commons 写真を保存し、撮影者・ライセンス・出典を表示する。記事に表紙がないときは場所の写真を使う | 合意済み |
| ADR-017 | 外部データ・記事 | 外部データは候補として取り込み、管理者の審査を経て公開する。記事は AI 下書きに出典を付け、`backend/database/articles/*.json` で一括反映し、公開後の修正は管理画面（/admin/contents）で行う。候補は採用すると公開中の場所になる | 合意済み |
| ADR-018 | 本番DB・取り込み | 本番DB は Supabase（mikke、東京リージョン）。全テーブルで RLS を有効にし、Data API には出さない。大阪市のサイトは GitHub のサーバーから接続できないため、取り込みと反映は PC の `send-to-supabase.bat`（接続先は Git 管理外の `.env.supabase`）で行う。写真は Commons などの元の画像 URL を media.remote_url に持ち、本番では storage_disk = 'remote' の行で URL を表示する（ファイルは置かない）。自前で撮った写真の置き場は未決定 | 合意済み |
| ADR-019 | 公開先 | Azure App Service（Linux、PHP 8.5、Japan East）。画面（Vue のビルド）と Laravel を同じアプリ・同じドメインに置き、Cookie・CSRF を同一オリジンで扱う。main への変更は GitHub Actions（deploy-azure）で配置する。手順は docs/deploy-azure.md | 合意済み |

## 未決定事項（実装者が独自に確定しない）

- 旅行者 Web と Admin Web のデプロイ単位
- API ドメイン、CORS、Cookie 方針
- 監視、ログ、バックアップ、障害復旧の構成
- 環境（local / staging / production）の分離方法
- Laravel / PHP / PostgreSQL / PostGIS の具体的バージョン

## 実装依頼のルール

実装を依頼するときは、対象機能とユーザーストーリー、関連する設計ページ、API・DB 仕様、変更してよい範囲、受け入れ条件、テスト要件をセットで渡す。
