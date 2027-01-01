# Azure App Service への公開手順（ADR-019）

画面（Vue）と API（Laravel）を 1 つの App Service に置く。DB は Supabase（ADR-018）。

## 1. App Service を作る（Azure ポータル）

- 「App Service」→「作成」→「Web アプリ」
- 公開：コード／ランタイム スタック：**PHP 8.5**／OS：**Linux**／地域：**Japan East**
- 料金プラン：Free F1（ポートフォリオ用。1 日の CPU 時間に上限あり）
- 作成後、「構成」→「全般設定」
  - スタートアップ コマンド：`bash /home/site/wwwroot/deploy/azure/startup.sh`
  - **SCM 基本認証の発行資格情報：オン**（発行プロファイルでの配置に必要）

## 2. 環境変数（「設定」→「環境変数」→「アプリ設定」）

| 名前 | 値 |
|---|---|
| APP_NAME | MIKKE |
| APP_ENV | production |
| APP_DEBUG | false |
| APP_KEY | PC で `make-app-key.bat` を実行して出た `base64:...`（人に見せない） |
| APP_URL | `https://<アプリ名>.azurewebsites.net` |
| DB_CONNECTION | pgsql |
| DB_URL | GitHub の SUPABASE_DB_URL と同じ接続文字列 |
| SESSION_DRIVER | database |
| SESSION_SECURE_COOKIE | true |
| CACHE_STORE | database |
| QUEUE_CONNECTION | sync |
| LOG_CHANNEL | stderr |

## 3. GitHub の設定（Settings → Secrets and variables → Actions）

- Variables：`AZURE_WEBAPP_NAME` = App Service の名前
- Secrets：`AZURE_WEBAPP_PUBLISH_PROFILE` = App Service の「概要」→「発行プロファイルのダウンロード」で得たファイルの中身
- Secrets：`GOOGLE_MAPS_API_KEY` = 地図用のキー（Google Cloud で HTTP リファラーに `https://<アプリ名>.azurewebsites.net/*` を追加）

## 4. 配置

main に変更が入ると「deploy-azure」ワークフローが自動で配置する。手動なら Actions → deploy-azure → Run workflow。

## メモ

- マイグレーションとデータの反映は PC の `send-to-supabase.bat` で行い、App Service では行わない。
- 写真は元の画像 URL を表示する（ファイルは置かない）。
- 管理者アカウントは Supabase 側に別に作る（パスワードはユーザーが入力）。
