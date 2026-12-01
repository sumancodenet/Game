-- Migration: add admin_logs, last_login_at, and index optimizations
-- Run after schema.sql has been applied

-- Add last_login_at to users table
ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL AFTER created_at;

-- Create admin_logs table for audit trail
CREATE TABLE IF NOT EXISTS admin_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  action VARCHAR(100) NOT NULL,
  target_user_id INT NULL,
  details VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_action (action),
  INDEX idx_admin_target (target_user_id),
  INDEX idx_admin_created (created_at),
  FOREIGN KEY (admin_id) REFERENCES users(id),
  FOREIGN KEY (target_user_id) REFERENCES users(id)
);

-- Create index on users.status for faster lookups
CREATE INDEX IF NOT EXISTS idx_users_status ON users(status);

-- Create index on users.role for faster role-based queries
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

-- Create index on bets round_id and status for round/bet queries
CREATE INDEX IF NOT EXISTS idx_bets_round_status ON bets(round_id, status);

-- Create index on payment_orders status for payment flow queries
CREATE INDEX IF NOT EXISTS idx_payment_orders_status ON payment_orders(status);

-- Create index on withdraw_requests status for withdrawal flow queries
CREATE INDEX IF NOT EXISTS idx_withdraw_requests_status ON withdraw_requests(status);

-- Create index on transactions user_id and type for ledger queries
CREATE INDEX IF NOT EXISTS idx_transactions_user_type ON transactions(user_id, type);

-- Create index on chat_messages created_at for chat ordering
CREATE INDEX IF NOT EXISTS idx_chat_messages_created ON chat_messages(created_at);

-- Update settings with additional defaults if missing
INSERT IGNORE INTO settings (`key`,`value`) VALUES
  ('site_name','LuckyX'),
  ('support_email','support@luckyX.example'),
  ('maintenance_mode','off'),
  ('aviator_betting_duration','10'),
  ('aviator_result_pause','5'),
  ('aviator_house_edge','0.03'),
  ('aviator_growth_rate','0.09'),
  ('aviator_max_multiplier','100');

-- Create index on game_rounds for result queries
CREATE INDEX IF NOT EXISTS idx_game_rounds_type_result ON game_rounds(game_type, status, result(10));

-- Chicken Road solo game sessions
CREATE TABLE IF NOT EXISTS chickenroad_games (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  stake DECIMAL(12,2) NOT NULL,
  difficulty VARCHAR(20) NOT NULL DEFAULT 'medium',
  lane TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_lane TINYINT UNSIGNED NOT NULL DEFAULT 12,
  multiplier DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  crash_lane TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','won','lost') NOT NULL DEFAULT 'active',
  payout DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ended_at TIMESTAMP NULL,
  INDEX idx_cr_user_status (user_id, status),
  FOREIGN KEY (user_id) REFERENCES users(id)
);