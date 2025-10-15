# Phase 1 — Backend Setup (Laravel + MySQL + Google Sheets)

Follow these steps to stand up the backend quickly.

## 1) Requirements
- PHP 8.2+ with extensions: mbstring, xml, curl, zip, pdo_mysql
- Composer 2.6+
- MySQL/MariaDB 10.6+
- Google Cloud service account JSON with Sheets API enabled

## 2) Install & scaffold
```bash
# If not already present
composer create-project laravel/laravel:^11 backend
```

This repo already contains `backend/` scaffolded.

## 3) Configure environment
Edit `backend/.env`:
```env
APP_ENV=local
APP_DEBUG=true

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=soc5_outbound
DB_USERNAME=laravel
DB_PASSWORD=secret

# Google Sheets
GOOGLE_SHEETS_SPREADSHEET_ID=16jyeUx8vprEftLeYmKXbuS3W7aw_sat96EKr3kuOJHQ
GOOGLE_APPLICATION_CREDENTIALS=/absolute/path/to/service-account.json
```

## 4) Install dependencies
```bash
cd backend
composer require google/apiclient:^2.17
```

## 5) Start MySQL and create DB
```bash
# Example (MariaDB on Ubuntu)
sudo service mariadb start
sudo mysql -e "CREATE DATABASE IF NOT EXISTS soc5_outbound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'laravel'@'localhost' IDENTIFIED BY 'secret'; GRANT ALL PRIVILEGES ON soc5_outbound.* TO 'laravel'@'localhost'; FLUSH PRIVILEGES;"
```

## 6) Run migrations
```bash
php artisan migrate --force
```

## 7) Test Google Sheets import
```bash
# Ensure GOOGLE_APPLICATION_CREDENTIALS points to your JSON file
php artisan sheets:import "outbound map"
php artisan sheets:import Hubs
php artisan sheets:import User
```

If credentials are missing, you'll see "Your default credentials were not found". Provide the JSON path in `.env` and retry.

## 8) Next steps (Phase 2)
- Implement API endpoints per PRD: lookups, auth, submit, verify, hubs CRUD
- Add request validation and policies (roles)
- Add CSV generation and Drive upload
- Add seeders and factories for local dev
