#!/bin/bash
# Azure App Service の「スタートアップ コマンド」から呼ぶ: bash /home/site/wwwroot/deploy/azure/startup.sh
# DB のマイグレーションはここでは行わない（PC の send-to-supabase.bat で行う。ADR-018）。
set -e
cd /home/site/wwwroot

cp deploy/azure/nginx-default /etc/nginx/sites-available/default
service nginx reload

# ルートのキャッシュは配置物に入れてある（deploy-azure ワークフローで作る）。
# 配置しても再起動されないことがあるため、起動時のキャッシュは環境変数に依存する設定だけにする。
php artisan config:clear
php artisan view:clear
php artisan config:cache
