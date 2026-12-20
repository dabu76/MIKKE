# MIKKE

位置情報と地域のストーリーを通じて、旅行者がまだ知らない地域の魅力を発見できるサービス。

設計の正本は Notion の「MIKKE｜プロダクト・システム設計」です。設計を変更するときは、コードだけでなく該当する Notion ページと ADR も更新します。

## 構成

```
MIKKE/
├─ backend/        Laravel 13 API（PHP 8.5、/api/v1）
├─ backend-tools/  プロジェクト専用の PHP 8.5 と php.ini、.env 設定スクリプト（Git 管理外のものあり）
├─ frontend/       Vue 3 + TypeScript + Vite（app / features / shared / stores）
├─ db/schema/      DBスキーマ（マイグレーションの元SQL）
├─ docs/           ADR・メモ
├─ start-backend.bat   Laravel を 127.0.0.1:8000 で起動（PHP 8.5 を使用）
├─ start-frontend.bat  Vite を localhost:5173 で起動（/api は 8000 へ中継）
├─ install-frontend.bat  フロントのパッケージを入れる（start-frontend.bat からも呼ばれる）
├─ artisan.bat         プロジェクト専用 PHP で artisan を実行（例: artisan.bat migrate:status）
├─ db-migrate.bat      .env を整えて migrate を実行
├─ phase1-setup.bat    テスト → migrate → サンプルデータ投入（再実行しても既存データは上書きしない）
└─ test-backend.bat    バックエンドのテストを mikke_test で実行（結果は test.log）
```

旅行者向けと管理者向けは、初期案では 1 つの Vue コードベース内でルート・レイアウト・権限境界を分けます（ADR-008、提案）。

## 開発環境

- PostgreSQL 17（ローカル、ポート 5432）+ PostGIS 3.7。データベース名は `mikke`（開発用）と `mikke_test`（テスト用、実行のたびに作り直される）。他のDB（CareMatchDb、ToDo など）には触れない。
- 接続情報は `backend/.env`（Git 管理外）に書く。パスワードをチャットやコードに書かない。雛形は `backend/.env.example`。
- `docker-compose.yml` と `db/init/` は Docker 用の雛形で、現在は使っていない（Docker 未導入）。

## 起動手順

1. `start-backend.bat` をダブルクリック（初回は PHP と Laravel を自動で用意）。
2. `start-frontend.bat` をダブルクリック（初回は `npm install`）。
3. `http://localhost:5173/` を開く。特集と挿絵が出れば、フロント・API・DB がつながっている。

API の疎通確認: `http://127.0.0.1:8000/api/v1/health`

## 公開API（/api/v1）

認証不要。公開済み（コンテンツは公開期間内のみ）のデータだけを返す。

| Method | Endpoint | 内容 |
| --- | --- | --- |
| GET | `/places` | 場所一覧（登録の新しい順） |
| GET | `/places/{id}` | 場所詳細 |
| GET | `/places/{id}/contents` | その場所の公開コンテンツ |
| GET | `/contents` | コンテンツ一覧（公開の新しい順） |
| GET | `/contents/{id}` | コンテンツ詳細（本文・出典・場所） |
| GET | `/categories` | カテゴリ一覧 |
| GET | `/regions` | 選べる地域（公開中の場所がある地域） |
| GET | `/collections/featured` | 特集コレクション（なければ `data` が `null`） |
| GET | `/collections` | 特集以外のコレクション（運営が決めた順） |
| GET | `/collections/{id}/contents` | コレクション内のコンテンツ（運営が決めた順） |
| GET | `/discovery/nearby` | 周辺の場所を近い順に。`latitude`・`longitude` 必須、`radius_m`（100〜5000、既定2000）、`limit`、`category` |

- `{id}` は公開ID（UUID）。内部の連番IDは使わない・返さない。
- 一覧のパラメータ: `limit`（1〜50、既定20）、`cursor`、`q`（部分一致、100文字まで）、`category`（slug）、`region`（slug、配下の地域を含む）。
- 一覧: `{ "data": [...], "meta": { "limit": 20, "next_cursor": "..." } }`。`next_cursor` が `null` なら終端。総件数は返さない。
- 単体: `{ "data": {...} }`。日時はUTCのISO 8601。
- エラー: `{ "error": { "code", "message", "details" } }`。`details` は入力エラー（422 `validation_error`）のときだけ項目別メッセージ。

フロントからは `frontend/src/shared/api/`（`places.ts` / `contents.ts` / `categories.ts`）を使う。型は `shared/types/api.ts`。

## 画面

| パス | 内容 |
| --- | --- |
| `/` | 特集、街からさがす、テーマ別コレクション（その場で展開、自動で続きを読み込み） |
| `/explore` | 検索、街・カテゴリの絞り込み、現在地の近く、一覧と地図の切り替え |
| `/contents/{id}` | コンテンツ詳細（本文、訪ねる場所、参考資料） |
| `/places/{id}` | 場所詳細（住所、地図、その場所のコンテンツ） |

- デザインは、街で配られる2色刷りの小冊子がモチーフ。地域ごとに1色（`--area`）を割り当てる。UIライブラリは使わず、色と文字の基準は `frontend/src/app/styles/main.css` に置く。
- 写真がない間は、場所の種別に応じた挿絵（`shared/components/MotifArt.vue`）を出す。`cover` に写真が入ると自動で写真に替わる。
- 詳細から戻ると、開いていた一覧とスクロール位置が元に戻る（KeepAlive）。
- 現在地は、利用者が「現在地の近く」を選んだときだけ取得する。約100m単位に丸めて送り、保存しない。

### Googleマップを表示する

1. Google Cloud で課金を有効にし、Maps JavaScript API の APIキーを作る。
2. キーを、HTTPリファラー `http://localhost:5173/*` と Maps JavaScript API だけに制限する。
3. `frontend/.env.example` を `frontend/.env.local` にコピーし、`VITE_GOOGLE_MAPS_API_KEY` に書く（Git 管理外。チャットに書かない）。
4. `start-frontend.bat` を起動し直す。

キーがない間は、地図の代わりに案内文と「Googleマップで開く」リンクが出る。

## サンプルデータ

大阪4エリア（難波・心斎橋・堀江・空堀）の実在の場所19件、コンテンツ23件、コレクション6件（うち特集1件）。定義は `backend/database/seeders/data/osaka_sample.php`、投入は `artisan.bat db:seed`。公開資料をもとに書き起こした開発用の内容で、編集レビューは未実施。画像は含まない。本番環境には投入できない。

座標の一部は OpenStreetMap（© OpenStreetMap contributors, ODbL）による。公開時は帰属表示が必要。

## DBスキーマ

定義の正本は `db/schema/001_draft_schema.sql`（Notion「04｜データベース設計」の候補テーブル 24 個）。設計ページ上は確定スキーマではないため、未決事項に仮置きした箇所は `-- DECISION:` で示している。

Laravel のマイグレーション `2026_12_19_000001_create_mikke_schema` が、このSQLをそのまま実行する（geography 型・部分一意インデックス・`UNIQUE NULLS NOT DISTINCT` などを Blueprint で表せないため）。すでに手動適用済みのDBでは何もせず、実行記録だけを残す。スキーマを変えるときは、このSQLを書き換えず、新しいマイグレーションを追加する。

Laravel 標準の users マイグレーションは使わない（`users` が db/schema と衝突するため削除済み）。`User` モデルは `password_hash` 列を使い、`remember_token` は持たない。セッションは `sessions` テーブル（database ドライバ）。

## 進捗

- [x] 0段階: DB接続、スキーマのマイグレーション化、users 整理、フロント構造、`/api/v1/health`、フロント–API 連携
- [x] 1段階: 公開API（places / contents / categories）とサンプルデータ
- [x] 2段階: 旅行者画面（ホーム、地図・リスト、詳細）
- [ ] 3段階: 管理者（認証、CRUD、公開ワークフロー、メディア、組織）
- [ ] 4段階: 推薦と行動記録
- [ ] 5段階: 旅行コース保存
- [ ] 6段階: テスト・セキュリティ・デプロイ

## 未決事項（実装前に決める）

多言語対応、認証方式（Cookie・CSRF・CORS）、匿名IDの保存方式と保持期間。

## 方針

- 旅行者はログイン不要、管理者はログイン必須（ADR-004）。
- 初期は 1 組織、ただし複数組織に対応できるデータ設計にする（ADR-005）。
- 初期段階ではマイクロサービス、Kubernetes、推薦専用サービスを採用しない。
