# Color Prediction Gaming Platform

Real-money color prediction game (Red/Green/Violet, Big/Small, 0-9) with user + admin panels.

## Stack
- Backend: Node.js (ES6 modules) + Express + Socket.io + MySQL
- Frontend User: React (Vite) — mobile-first, black/neon theme
- Frontend Admin: React (Vite) — dashboard
- Payments: EasyPay (mock mode by default)

## Setup

### 1. Database
Start MySQL (XAMPP or any). Create/import schema:
```
mysql -u root < backend/sql/schema.sql
```

### 2. Backend
```
cd backend
cp .env.example .env   # edit DB/keys as needed
npm install
npm start
```
Runs on http://localhost:5000. Admin seeded: username `admin`, password `admin123`.

### 3. User Frontend
```
cd frontend-user
npm install
npm run dev
```
Runs on http://localhost:3000

### 4. Admin Frontend
```
cd frontend-admin
npm install
npm run dev
```
Runs on http://localhost:3001

## Environment (.env)
All keys in `backend/.env`: DB_HOST/USER/PASSWORD/NAME, JWT_SECRET, EASYPAY_* (mock mode when empty), ADMIN_*, ports, ROUND_DURATION, MIN/MAX_BET, PROFIT_MODE, MIN_PROFIT.

## Game Win Logic
- Profit Mode (default ON): round result chosen so admin profit >= MIN_PROFIT (1). Prefers highest profit, occasionally lower-profit profitable result for variance. Forced result (admin) overrides.
- Set PROFIT_MODE=off for fair RNG.
- Admin result control: force next round result (one-time).

## ⚠️ Compliance
Profit mode = rigged outcome selection. Real-money deployment has legal risk. For production use licensed RNG + house-edge odds. This project is for learning/sandbox.