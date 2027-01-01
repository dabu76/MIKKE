# 次のセッションへの引き継ぎ（2027-01-01 午後 時点）

新しいセッションは、まずこのファイルと CLAUDE.md を読む。作業が進んだら、このファイルを書き換えて最新に保つ。
設計の正本は Notion「MIKKE｜プロダクト・システム設計」。直近の議事録は「2027-01-01｜記事の確認・管理画面での記事編集・候補の公開・PR #2 のマージ」。

## いまの状態

- PR #2 は main にマージ済み。その後の作業は feature/content-and-ops（PR #3）。PC の Git はまだ feature/osaka-candidates のまま（ファイルの中身は最新）。
- テスト：バックエンド 83 件すべて成功。フロントは `vue-tsc -b` と `vite build` が通る。
- 公開中の場所 52 件（もとの 19 件＋候補から公開 19 件＋2回目 14 件）。写真の状況は PC の `photo-report.log`（`fix-photos.bat` で作り直せる。Commons の写真は分類と撮影位置までの距離つき）。
  - 写真あり 25 件。写真なし 13 件：大丸心斎橋店、立花通り（オレンジストリート）、空堀商店街、惣、廣田神社、唯専寺、大乗坊と毘沙門天王立像、観音寺、大応寺、念仏寺、楞厳寺、成道寺、十三まいりの寺。自由ライセンスの写真が見つからないので、管理画面「場所の写真」から手動で上げる。
  - 千日前道具屋筋商店街（Osaka store.jpg）、日本工芸館（Japan folk art museum.jpg）の写真は、正しい場所か未確認。
- 記事 55 件（PC の DB）。2回目の 14 件は `backend/database/articles/osaka-second-batch.json`。
  - 場所ごとの記事 19 件と地域の記事 4 件：`backend/database/articles/osaka-place-articles.json`（6〜7 段落、事実確認済みの修正あり）。
  - 新しく公開した場所の記事 12 件：`backend/database/articles/osaka-new-places.json`。日本工芸館だけ記事なし（資料不足）。
  - 紹介文の下書きがあった神社 6 件は、公開と同時に下書きから記事を作った。
  - いずれも AI 下書きで、編集部のレビューは未実施。
- 管理画面で記事を作成・編集できる（/admin/contents）。新しい記事は下書きで作られ、本文を書いて「公開中」にすると出る。候補ページには「紹介する＝公開」の説明を表示。
- 管理画面の候補で「採用」を押すと、その候補が公開中の場所になる（エリア外の候補は場所にしない）。既存の場所と対応している候補は新しく作らない。
- 候補：596 件のうち 19 件を公開。どれを公開するかは `backend/database/curation/*.json` に書き、`mikke:publish-candidates` で反映する。
- 写真の自動取得：Wikidata → Commons（近く・検索）→ Openverse の順。Openverse は名前が4文字以上のときだけ使い、429 が返ったらその回は使わない。取り違えた写真は `mikke:remove-place-photos --source=…` で外す。
- Supabase（プロジェクト mikke、ap-northeast-1）：テーブルはまだない。Data API に public のテーブルを出さない既定権限を設定済み。スキーマとデータは GitHub Actions の「supabase」ワークフローで入れる（下記）。Supabase 上では RLS を全テーブルで有効にするマイグレーションが動く。
- Google Places：このプロジェクトの API キーでは写真（photos）が返らない。原因は未解決。Google の写真・内容は保存禁止（place_id のみ）。

## Supabase（ADR-018）

- GitHub Secrets の SUPABASE_DB_URL は登録済み。Actions「supabase」（手動）でマイグレーションと基本データまで入った（テーブル 38、RLS 有効、場所 19・記事 23）。
- 大阪市のサイトは GitHub のサーバーからはタイムアウトするので、毎日の自動実行は止めた。
- 取り込み・候補の公開・記事の反映は PC の `send-to-supabase.bat` で行う。接続先は `.env.supabase`、なければ `backend\.env` か `.env` の `SUPABASE_DB_URL=` 行（ユーザーが記入。Git には上がらない）。
- 写真は URL 方式：send-to-supabase.bat が PC の写真を `photo-links.json`（元の画像 URL＋撮影者・ライセンス）に書き出し、Supabase に「URL だけの写真」として付ける。PC のファイルはそのまま。
- 残り：Supabase 上の管理者アカウント（`create-admin` を Supabase 向けに。パスワードはユーザーが入力）、写真ファイルの置き場、定期実行（PC のタスクスケジューラで send-to-supabase.bat を回すか検討）。

## Google の写真が返らない件の切り分け

- Google の公式サンプルでは写真が出る（ユーザーの Chrome で確認済み）。同じ場所でも MIKKE のキーでは photos が空。
- 次の確認：Google Cloud で**制限なしの新しい API キーを一時的に作り**、ブラウザで
  `https://places.googleapis.com/v1/places/ChIJj61dQgK6j4AR4GeTYWZsKWw?fields=photos&key=新しいキー` を開く。
  - 写真が返る → いまのキーの制限や割り当ての設定が原因。
  - 返らない → プロジェクト側の問題の可能性が高いので、Google Maps Platform のサポートに問い合わせる。
  - 確認が終わったら、新しいキーは必ず削除する。

## Azure への公開（ADR-019）

- 手順は `docs/deploy-azure.md`。コード側（nginx 設定・startup.sh・画面を返すルート・deploy-azure ワークフロー）は準備済み。
- ユーザーの作業：App Service 作成、環境変数（APP_KEY は make-app-key.bat、DB_URL）、GitHub の AZURE_WEBAPP_NAME / AZURE_WEBAPP_PUBLISH_PROFILE / GOOGLE_MAPS_API_KEY。

## 次にやる候補（優先順）

1. PC の Git を main に切り替える（まだ feature/osaka-candidates のまま）。
2. （済）send-to-supabase.bat で Supabase に場所 52・記事 55（すべて公開中）・大阪市データ 596 行を反映した（2027-01-01）。接続先は PC の .env の SUPABASE_DB_URL 行。
3. PC で `remove-wrong-photos.bat` を実行して廣田神社の取り違え写真を外す（未実行）。日本工芸館・千日前道具屋筋の写真は確認済みで正しい。写真のない場所は撮影・許可取得して管理画面からアップロード。
4. AI が書いた記事 49 件の編集部レビュー（主な事実は出典で確認済み。根拠のない記述は削除済み）。
5. 日本工芸館の記事、残りの候補（石碑・史跡跡など）の扱い。
6. 本番のファイル置き場（Supabase Storage など）とホスティングの決定。

## ユーザーの PC（Windows）での進め方

- プロジェクト：`C:\Users\whght\eclipse-workspace\MIKKE`。画面は `http://localhost:5173`（API は 127.0.0.1:8000）。
- コマンドは bat ファイルをダブルクリックして実行する（ログは同じ名前の .log に出る）。
  - `start-backend.bat` / `start-frontend.bat`：サーバー起動
  - `update-site.bat`：マイグレーション → 候補の公開 → 記事の反映 → 写真探し（何度実行してもよい）
  - `import-osaka.bat`：大阪市データの取り込み → 下書き → Commons 写真
  - `find-place-photos.bat` / `load-articles.bat`：写真探し・記事の反映だけを行う
- AI が変更したファイルは PC にコピーして反映する。上書き前に、PC のファイルが前のコミットと同じか確認する。
- PC で main を使うには、ユーザーが Git で main に切り替えて pull する（AI からは PC の Git を操作できない）。
- 管理者ログインは PC の DB のアカウントで行う。パスワードはユーザーが入力する（AI は入力しない・聞かない）。

## 守ること（CLAUDE.md の要点）

- ユーザーへの返答は必ず韓国語。リポジトリ内の文書・コメントは日本語、コミットは英語。
- CSS はリキッドレイアウト（ADR-015）。サイズは rem、コンポーネントで vw / clamp() を使わない。
- 画面の文言は ja・ko・en すべてに追加。
- API キー・パスワード・接続文字列はコミットしない。`.env` / `.env.local` の中身は読まない・表示しない。
- DB の変更は新しいマイグレーションで。
- マージ、削除などの取り消せない操作、本番・Supabase の DB 変更は、ユーザーの承認を得てから。
