CREATE DATABASE IF NOT EXISTS gaming_db;
USE gaming_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  phone VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') DEFAULT 'user',
  balance DECIMAL(12,2) DEFAULT 0.00,
  kyc_status ENUM('none','pending','verified') DEFAULT 'none',
  status ENUM('active','blocked') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('deposit','withdraw','bet','win','refund','bonus','adjust') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  balance_after DECIMAL(12,2) NOT NULL,
  ref_id VARCHAR(100),
  note VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS game_rounds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  game_type VARCHAR(30) NOT NULL,
  round_no INT NOT NULL,
  status ENUM('betting','closed','result') DEFAULT 'betting',
  result VARCHAR(50),
  started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  betting_ends_at TIMESTAMP NULL,
  ended_at TIMESTAMP NULL,
  INDEX idx_game_status (game_type, status)
);

CREATE TABLE IF NOT EXISTS bets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  round_id INT NOT NULL,
  game_type VARCHAR(30) NOT NULL,
  selection VARCHAR(50) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payout DECIMAL(12,2) DEFAULT 0.00,
  status ENUM('pending','won','lost','refunded') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (round_id) REFERENCES game_rounds(id)
);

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

CREATE TABLE IF NOT EXISTS withdraw_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  details TEXT,
  admin_note VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  processed_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS payment_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_id VARCHAR(100) UNIQUE NOT NULL,
  transaction_id VARCHAR(100),
  amount DECIMAL(12,2) NOT NULL,
  status ENUM('pending','initiated','success','failed') DEFAULT 'pending',
  gateway VARCHAR(30) DEFAULT 'easypay',
  raw_response TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) PRIMARY KEY,
  `value` TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(500) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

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

INSERT INTO settings (`key`,`value`) VALUES
  ('min_bet','10'),
  ('max_bet','10000'),
  ('round_duration','60'),
  ('coinflip_duration','30'),
  ('coinflip_max_players','30'),
  ('aviator_betting_duration','10'),
  ('aviator_result_pause','5'),
  ('aviator_house_edge','0.03'),
  ('aviator_growth_rate','0.09'),
  ('aviator_max_multiplier','100'),
  ('profit_mode','on'),
  ('min_profit','1'),
  ('profit_top_probability','0.7'),
  ('withdraw_window_start',''),
  ('withdraw_window_end',''),
  ('withdraw_fee_percent','0')
ON DUPLICATE KEY UPDATE `value`=`value`;

CREATE TABLE IF NOT EXISTS payment_methods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(100) NOT NULL,
  upi_id VARCHAR(100) NOT NULL,
  qr_image VARCHAR(255),
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS deposit_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method_id INT NULL,
  utr_number VARCHAR(50),
  screenshot VARCHAR(255),
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  admin_note VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  processed_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (method_id) REFERENCES payment_methods(id)
);