#!/bin/bash
# Azure App Service の「スタートアップ コマンド」から呼ぶ: bash /home/site/wwwroot/deploy/azure/startup.sh
# DB のマイグレーションはここでは行わない（PC の send-to-supabase.bat で行う。ADR-018）。
set -e
cd /home/site/wwwroot

cp deploy/azure/nginx-default /etc/nginx/sites-available/default
service nginx reload

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
