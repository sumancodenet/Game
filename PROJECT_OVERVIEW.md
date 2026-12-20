# Color Prediction Gaming Platform — Project Overview

A real-money color prediction game (Red / Green / Violet, Big / Small, numbers 0–9) with separate user and admin panels, built on Node.js + Express + Socket.io + MySQL (backend) and React + Vite frontends.

---

## 1. Project Structure

```
/D:/SELF/Game/
├── README.md                      # Quick-start setup & compliance warning
├── PROJECT_OVERVIEW.md            # This file
├── .gitignore
├── backend/                       # Node.js (ES6 modules) API server
│   ├── server.js                  # App entry point, CORS, routes, socket setup, admin seed
│   ├── .env.example               # Environment variables template
│   ├── package.json
│   ├── config/
│   │   ├── db.js                  # MySQL2 connection pool
│   │   └── migrate.js             # SQL migration runner (schema.sql, upd.sql)
│   ├── sql/
│   │   ├── schema.sql             # Full database schema + default settings
│   │   └── upd.sql                # Round duration override (60s)
│   ├── games/
│   │   └── colorPrediction.js     # Core game logic (result, win check, multipliers, profit mode)
│   ├── services/
│   │   ├── roundEngine.js         # Round lifecycle timer, betting close, settlement, profit logic
│   │   ├── wallet.js              # Credit/debit with row-locking transactions
│   │   ├── payment.js             # EasyPay client (create order, token, status, payout, HMAC)
│   │   └── webhookHandler.js      # EasyPay webhook/callback handler (idempotent)
│   ├── socket/
│   │   └── index.js               # Socket.io setup + chat broadcast
│   ├── middleware/
│   │   └── auth.js                # JWT auth, adminRequired, userRequired
│   ├── modules/
│   │   ├── user/
│   │   │   ├── auth.js            # Register / login
│   │   │   ├── wallet.js          # Balance, deposit, withdraw, verify-payment, order-status, history
│   │   │   ├── game.js            # Game history, current round, place bet
│   │   │   ├── history.js         # My bets, leaderboard
│   │   │   └── chat.js            # Chat messages (send/list)
│   │   ├── admin/
│   │   │   ├── auth.js            # Admin login
│   │   │   ├── users.js           # List users, adjust balance, block/unblock
│   │   │   ├── transactions.js    # All transactions
│   │   │   ├── withdrawals.js     # List, approve/reject withdrawals (refund on reject)
│   │   │   ├── settings.js        # Get/update settings
│   │   │   ├── resultControl.js   # Force next round result (one-time override)
│   │   │   ├── payments.js        # List payment orders
│   │   │   └── callback.js        # EasyPay callback endpoint (backward compat)
│   │   └── webhook.js             # EasyPay webhook endpoint
│   └── ...
├── frontend-user/                 # React (Vite) — mobile-first user app (port 3000)
│   ├── src/
│   │   ├── api.js                 # Fetch wrapper + JWT token helpers
│   │   ├── socket.js              # Socket.io client connection
│   │   ├── easypay.js             # EasyPay SDK loader + checkout helpers
│   │   ├── App.jsx                # Routes + PrivateRoute
│   │   ├── main.jsx
│   │   ├── styles.css
│   │   ├── pages/
│   │   │   ├── Home.jsx           # Dashboard: balance, quick actions, featured game, last result
│   │   │   ├── Game.jsx           # Main game: bet on number/color/size, timer, history tabs
│   │   │   ├── Wallet.jsx         # Deposit / withdraw via EasyPay, transaction list
│   │   │   ├── History.jsx        # (route exists in App but not listed in pages dir)
│   │   │   ├── Leaderboard.jsx
│   │   │   ├── Chat.jsx
│   │   │   ├── Login.jsx
│   │   │   └── Register.jsx
│   │   └── components/
│   │       ├── BackButton.jsx
│   │       └── BottomNav.jsx
│   ├── index.html
│   ├── package.json
│   └── vite.config.js
└── frontend-admin/                # React (Vite) — admin dashboard (port 3001)
    ├── src/
    │   ├── api.js                 # Fetch wrapper + admin token helpers
    │   ├── App.jsx                # Routes + Shell layout
    │   ├── main.jsx
    │   ├── styles.css
    │   ├── lib/
    │   │   ├── format.js          # INR formatting, compact numbers
    │   │   └── status.js          # Status tones, title case
    │   ├── components/
    │   │   ├── ui/                # Reusable UI components (Badge, Card, StatCard, etc.)
    │   │   ├── Header.jsx
    │   │   └── Sidebar.jsx
    │   └── pages/
    │       ├── Login.jsx
    │       ├── Dashboard.jsx      # Stats, activity chart, user donut, recent txns, pending withdrawals
    │       ├── Users.jsx
    │       ├── Transactions.jsx
    │       ├── Withdrawals.jsx    # Approve/reject withdrawal requests
    │       ├── Settings.jsx       # Game settings (round duration, min/max bet, profit mode, etc.)
    │       ├── ResultControl.jsx  # Force next round result
    │       └── Payments.jsx       # Payment orders list
    ├── index.html
    ├── package.json
    └── vite.config.js
```

---

## 2. Technology Stack

| Layer | Technology |
|-------|-----------|
| Backend | Node.js (ES6 modules), Express, Socket.io, MySQL2, bcryptjs, jsonwebtoken, dotenv |
| Frontend User | React 18, Vite, React Router DOM, Socket.io-client, React Toastify, Lucide React, Tailwind CSS 4 |
| Frontend Admin | React 18, Vite, React Router DOM, Lucide React, Tailwind CSS 4 |
| Payments | EasyPay (mock mode by default) |
| Database | MySQL (XAMPP or any MySQL server) |
| Ports | Backend 5000, User Frontend 3000, Admin Frontend 3001 |

---

## 3. Game Logic

### 3.1 Available Bet Types

| Selection | Description | Multiplier |
|-----------|-------------|------------|
| `red` | Color is red | 2x |
| `green` | Color is green | 2x |
| `violet` | Color is violet | 4.5x |
| `big` | Number ≥ 5 | 2x |
| `small` | Number < 5 | 2x |
| `0`–`9` | Exact number | 9x (0 and 5 are violet and pay the same as any number) |

### 3.2 Result Generation (`backend/games/colorPrediction.js`)

- A random number 0–9 is generated each round.
- **Color mapping:**
  - 0 or 5 → violet
  - Even numbers → red
  - Odd numbers → green
- **Size mapping:**
  - ≥ 5 → big
  - < 5 → small

### 3.3 Win Check (`isWin`)

Compares the user's selection against the result:
- Color selection wins if it matches `result.color`
- Size selection wins if it matches `result.size`
- Number selection wins if it equals `result.number`

### 3.4 Profit Mode (Rigged / House Edge) — Default ON

When `PROFIT_MODE=on` (default), the round result is **not purely random**. Instead:

1. All pending bets for the round are collected.
2. For each candidate number 0–9, the engine calculates:
   - `totalWagered` = sum of all bet amounts
   - `totalPayout` = sum of `amount × multiplier` for winning bets on that result
   - `profit = totalWagered − totalPayout`
3. Candidates with `profit ≥ MIN_PROFIT` (default 1) are considered "profitable".
4. With `topProbability` (default 0.7 = 70% chance), the **highest-profit** result is chosen. Otherwise a random profitable result is chosen.
5. If no profitable result exists, a fair random result is generated as fallback.

**Admin override:** An admin can force a specific result for the next round via `/api/admin/result-control`. The forced result is stored in settings as `forced_result_color_prediction`, applied once, then deleted.

Set `PROFIT_MODE=off` in `.env` for fair RNG.

### 3.5 Round Lifecycle (`backend/services/roundEngine.js`)

- A `tick()` runs every 1 second.
- If no betting round exists, a new round is created with status `betting` and `betting_ends_at = now + round_duration`.
- When `betting_ends_at` is reached, the round status changes to `closed` and settlement runs:
  1. Check for forced result (admin override) → applied and cleared.
  2. If profit mode: choose result via `profitResult()`. Else: random result.
  3. All pending bets are marked `won` or `lost`; winners are credited via wallet service.
  4. Socket event `round:result` is broadcast to all clients.
- Socket events:
  - `round:new` — new round created (roundId, bettingEnds)
  - `round:timer` — seconds remaining (every second while betting)
  - `round:result` — round settled with result
  - `chat:new` — new chat message broadcast

### 3.6 Wallet / Transactions

- `wallet.debit` / `wallet.credit` use MySQL `SELECT ... FOR UPDATE` row locking inside a transaction to prevent race conditions.
- Every balance change creates a row in `transactions` (type: deposit, withdraw, bet, win, refund, bonus, adjust).
- Insufficient balance → debit rolls back and returns error.

---

## 4. Database Schema (`backend/sql/schema.sql`)

| Table | Purpose |
|-------|---------|
| `users` | User accounts (username, email, phone, password_hash, role, balance, kyc_status, status) |
| `transactions` | Wallet ledger (deposit, withdraw, bet, win, refund, bonus, adjust) |
| `game_rounds` | Game rounds (game_type, round_no, status, result, started_at, betting_ends_at, ended_at) |
| `bets` | Individual bets (user_id, round_id, selection, amount, payout, status) |
| `withdraw_requests` | Withdrawal requests pending admin approval |
| `payment_orders` | EasyPay deposit/payout orders |
| `settings` | Key-value store (min_bet, max_bet, round_duration, profit_mode, min_profit, profit_top_probability, forced_result_*) |
| `chat_messages` | Global chat |
| `migrations` | Migration tracking table |

Default admin: `admin` / `admin123` (seeded on startup if not present).

---

## 5. API Endpoints

### 5.1 User Routes (`/api/user/*`)

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/user/auth/register` | No | Register new user |
| POST | `/api/user/auth/login` | No | Login, returns JWT |
| GET | `/api/user/wallet/balance` | Yes | Get wallet balance |
| GET | `/api/user/wallet/easypay-config` | Yes | Get EasyPay base URL (keys never exposed) |
| POST | `/api/user/wallet/deposit` | Yes | Create deposit payment token (EasyPay) |
| POST | `/api/user/wallet/verify-payment` | Yes | Submit UTR/proof; order becomes "initiated" |
| GET | `/api/user/wallet/order-status/:orderId` | Yes | Check payment order status |
| POST | `/api/user/wallet/withdraw` | Yes | Request withdrawal (debits wallet, creates payout order) |
| GET | `/api/user/wallet/history` | Yes | Transaction history |
| GET | `/api/user/game/history` | Yes | Last 20 completed game rounds |
| GET | `/api/user/game/round` | Yes | Current/last round info |
| POST | `/api/user/game/bet` | Yes | Place a bet (debits wallet, inserts bet) |
| GET | `/api/user/history/bets` | Yes | User's bets (last 200) |
| GET | `/api/user/history/leaderboard` | Yes | Top users by balance |
| GET | `/api/user/chat/messages` | Yes | Last 50 chat messages |
| POST | `/api/user/chat/send` | Yes | Send chat message |

### 5.2 Admin Routes (`/api/admin/*`)

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/admin/auth/login` | No | Admin login |
| GET | `/api/admin/users` | Yes (admin) | List all users |
| PUT | `/api/admin/users/:id/balance` | Yes (admin) | Credit/debit user balance |
| PUT | `/api/admin/users/:id/status` | Yes (admin) | Block/unblock user |
| GET | `/api/admin/transactions` | Yes (admin) | All transactions |
| GET | `/api/admin/withdrawals` | Yes (admin) | All withdrawal requests |
| PUT | `/api/admin/withdrawals/:id` | Yes (admin) | Approve or reject (reject refunds wallet) |
| GET | `/api/admin/settings` | Yes (admin) | Get all settings |
| PUT | `/api/admin/settings` | Yes (admin) | Update settings |
| POST | `/api/admin/result-control` | Yes (admin) | Force next round result |
| DELETE | `/api/admin/result-control` | Yes (admin) | Clear forced result |
| GET | `/api/admin/payments` | Yes (admin) | Payment orders |

### 5.3 Webhook / Callback

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/webhook/easypay` | No | EasyPay webhook (payment.submitted, payment.status) |
| POST | `/api/admin/callback/easypay` | No | Backward-compat callback (same handler) |

### 5.4 Health

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/health` | Health check |

---

## 6. Authentication & Authorization

- **JWT** based, secret from `JWT_SECRET`, expires in `JWT_EXPIRES_IN` (default 7d).
- Token stored in `localStorage` on frontend; sent as `Authorization: Bearer <token>`.
- Middleware roles:
  - `authRequired` — valid JWT required
  - `adminRequired` — JWT + role `admin`
  - `userRequired` — JWT + role `user`
- Admin accounts are blocked from user endpoints and vice versa.

---

## 7. Payment Flow (EasyPay)

### Deposit (Payin)
1. User enters amount → POST `/api/user/wallet/deposit` → server calls EasyPay `createPaymentToken` → returns token + orderId.
2. Frontend loads EasyPay SDK, calls `EP.checkout({ token, orderId, amount, ... })`.
3. User completes payment. Webhook `payment.status` (signed HMAC-SHA256) → verifies signature → credits user wallet (`deposit` type) → marks order `success`.
4. Idempotent: already-success orders are not credited twice.
5. Mock mode: if no remote status and order is older than 10s, treated as success (dev fallback).

### Withdrawal (Payout)
1. User requests withdraw → POST `/api/user/wallet/withdraw` → server debits wallet, creates `withdraw_requests` (pending) and `payment_orders`.
2. Admin reviews at `/withdrawals` → approve (no further wallet change, already debited) or reject (wallet refunded).
3. Payout is executed via EasyPay server-side (`submitPayout`).

---

## 8. Socket.io Events

| Event | Direction | Payload | Description |
|-------|-----------|---------|-------------|
| `round:new` | Server → Client | `{ gameType, roundId, bettingEnds }` | New betting round started |
| `round:timer` | Server → Client | `{ gameType, roundId, secondsLeft }` | Countdown tick (every second) |
| `round:result` | Server → Client | `{ gameType, roundId, result }` | Round settled |
| `chat:send` | Client → Server | `{ user_id, message }` | Send chat message |
| `chat:new` | Server → Client | `{ user_id, message }` | New chat message broadcast |
| `disconnect` | Client → Server | — | Client disconnected |

---

## 9. Environment Variables (`backend/.env`)

| Variable | Default | Description |
|----------|---------|-------------|
| PORT | 5000 | Backend port |
| NODE_ENV | development | Environment |
| DB_HOST / DB_PORT / DB_USER / DB_PASSWORD / DB_NAME | localhost / 3306 / root / '' / gaming_db | MySQL connection |
| JWT_SECRET | change_me | JWT signing secret |
| JWT_EXPIRES_IN | 7d | Token expiry |
| EASYPAY_BASE_URL | https://easypay-sigma-two.vercel.app | EasyPay API base |
| EASYPAY_API_KEY / EASYPAY_SECRET_KEY | (empty) | EasyPay credentials |
| EASYPAY_MOCK | true | Mock mode |
| ADMIN_USERNAME / ADMIN_EMAIL / ADMIN_PASSWORD | admin / admin@gaming.local / admin123 | Seeded admin |
| USER_ORIGIN / ADMIN_ORIGIN | http://localhost:3000 / http://localhost:3001 | CORS origins |
| ROUND_DURATION | 60 | Seconds per betting round |
| MIN_BET | 10 | Minimum bet amount |
| MAX_BET | 10000 | Maximum bet amount |
| PROFIT_MODE | on | Profit mode on/off |
| MIN_PROFIT | 1 | Minimum admin profit per round |
| PROFIT_TOP_PROBABILITY | 0.7 | Chance to pick highest-profit result |

---

## 10. Frontend Pages

### User Frontend (port 3000)
| Page | Path | Description |
|------|------|-------------|
| Login | `/login` | User login |
| Register | `/register` | User registration |
| Home | `/` | Dashboard: balance, quick actions, featured game, last result |
| Game | `/game` | Main betting interface with timer, number/color/size bets, history tabs |
| Wallet | `/wallet` | Deposit/withdraw via EasyPay, transaction list |
| History | `/history` | (routed in App) |
| Leaderboard | `/leaderboard` | Top players by balance |
| Chat | `/chat` | Global chat |

### Admin Frontend (port 3001)
| Page | Path | Description |
|------|------|-------------|
| Login | `/login` | Admin login |
| Dashboard | `/` | Stats, activity chart, user donut, recent transactions, pending withdrawals |
| Users | `/users` | User management, balance adjust, block/unblock |
| Transactions | `/transactions` | All platform transactions |
| Withdrawals | `/withdrawals` | Approve/reject withdrawal requests |
| Settings | `/settings` | Game settings (round duration, bets, profit mode, etc.) |
| Result Control | `/result-control` | Force next round result |
| Payments | `/payments` | Payment orders list |

---

## 11. Setup Instructions

1. **Database:** Start MySQL, create/import schema:
   ```bash
   mysql -u root < backend/sql/schema.sql
   ```

2. **Backend:**
   ```bash
   cd backend
   cp .env.example .env   # edit DB/keys as needed
   npm install
   npm start
   ```
   Runs on http://localhost:5000. Admin seeded: `admin` / `admin123`.

3. **User Frontend:**
   ```bash
   cd frontend-user
   npm install
   npm run dev
   ```
   Runs on http://localhost:3000.

4. **Admin Frontend:**
   ```bash
   cd frontend-admin
   npm install
   npm run dev
   ```
   Runs on http://localhost:3001.

---

## 12. ⚠️ Compliance Warning

**Profit mode = rigged outcome selection.** The server selects round results to guarantee house profit ≥ MIN_PROFIT. This is **not fair RNG**.

Real-money deployment has significant legal risk. For production use:
- Use a licensed/certified RNG
- Use fair house-edge odds (not rigged result selection)
- Obtain appropriate gambling licenses in your jurisdiction
- Implement KYC/AML, responsible gambling, and geolocation restrictions

This project is for **learning/sandbox purposes only**.

---

## 13. Key Logic Files Summary

| File | Responsibility |
|------|---------------|
| `backend/games/colorPrediction.js` | Result generation, win check, multipliers, profit-mode result selection |
| `backend/services/roundEngine.js` | Round timer, betting close, settlement, socket broadcasting |
| `backend/services/wallet.js` | Credit/debit with transaction locking |
| `backend/services/payment.js` | EasyPay client integration |
| `backend/services/webhookHandler.js` | EasyPay webhook handling (idempotent, HMAC verified) |
| `backend/modules/user/game.js` | Place bet, get round, game history |
| `backend/modules/user/wallet.js` | Balance, deposit, withdraw, verify-payment, order status |
| `backend/modules/admin/resultControl.js` | Force/clear next round result |
| `backend/modules/admin/settings.js` | Get/update game settings |
| `frontend-user/src/pages/Game.jsx` | User game UI: bets, timer, history, socket listeners |
| `frontend-admin/src/pages/ResultControl.jsx` | Admin forced result UI |
| `backend/sql/schema.sql` | Full database schema |
