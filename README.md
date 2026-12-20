# Color Prediction Gaming Platform

Real-money color prediction game (Red / Green / Violet, Big / Small, 0–9) with user + admin panels.

**Stack:** PHP + MySQL (backend), Vanilla PHP/HTML/CSS/JS (frontend), EasyPay payments

## Stack
- Backend: PHP 8+, PDO MySQL, Apache (.htaccess routing)
- Frontend User: PHP + HTML/CSS/JS — mobile-first, black/neon theme
- Frontend Admin: PHP + HTML/CSS — dashboard
- Payments: EasyPay (mock mode by default)

## Setup

### 1. Database
Start MySQL (XAMPP or any). Create/import schema:
```
mysql -u root < sql/schema.sql
```

### 2. Web Server
Place this project in your web root (e.g., `htdocs/Game/` for XAMPP).
Ensure Apache with PHP and mod_rewrite is running.

Edit `config/db.php` if your DB credentials differ from defaults.

### 3. Access URLs
- User site: `http://localhost/Game/user/home.php`
- Admin site: `http://localhost/Game/admin/login.php`
- Default admin: `admin` / `admin123`

### Deploying live
Upload the whole project **including `.env`** (FTP clients hide dotfiles by default — enable "show hidden files"). On the server:
1. `.env` me `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` set karo (ya host ke environment variables use karo).
2. `install.php` ek baar kholo (already-installed DB ho to admin login ke baad), phir usse delete kar do.
3. `admin/payment-methods.php` se apna UPI ID / QR add karo.
4. Wahi database par multiple copies mat chalana.

## Environment Variables
Database connection is configured through environment variables, optionally via a `.env` file in the project root (copy `.env.example` to `.env`):
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` — remote database (local XAMPP needs none)
- `EASYPAY_SECRET_KEY` — payment webhook signing secret
- `APP_DEBUG` — set to `1` only for local debugging

Game settings are managed via the Admin → Settings page:
- Round duration, Min/Max bet, Profit Mode, Min Profit

## Game Win Logic
- Profit Mode (default ON): round result chosen so admin profit >= MIN_PROFIT (1). Prefers highest profit, occasionally lower-profit profitable result for variance. Forced result (admin) overrides.
- Set Profit Mode=off in Admin → Settings for fair RNG.
- Admin result control: force next round result (one-time).

## ⚠️ Compliance
Profit mode = rigged outcome selection. Real-money deployment has legal risk. For production use licensed RNG + house-edge odds. This project is for learning/sandbox.