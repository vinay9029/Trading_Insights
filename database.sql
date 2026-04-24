-- Trading Journal Analyzer database schema

CREATE DATABASE IF NOT EXISTS trading_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trading_app;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    currency ENUM('INR', 'USD') DEFAULT 'INR',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    market_type ENUM('INDIAN', 'FOREX') NOT NULL,
    date DATE NOT NULL,
    pair VARCHAR(50) NOT NULL,
    stock_name VARCHAR(100),
    entry_price DECIMAL(16, 6) NOT NULL,
    exit_price DECIMAL(16, 6) NOT NULL,
    lot_size DECIMAL(16, 6) NOT NULL,
    trade_type ENUM('BUY', 'SELL') NOT NULL,
    profit DECIMAL(16, 6) NOT NULL,
    rr_quality ENUM('good', 'okay', 'bad'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX(user_id, market_type)
) ENGINE=InnoDB;

-- Trade Reason Tagging System
CREATE TABLE IF NOT EXISTS trade_reasons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL,
    type ENUM('setup', 'mistake') NOT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trade_reason_map (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trade_id INT NOT NULL,
    reason_id INT NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trade_id) REFERENCES trades(id) ON DELETE CASCADE,
    FOREIGN KEY (reason_id) REFERENCES trade_reasons(id) ON DELETE CASCADE,
    UNIQUE KEY unique_trade_reason (trade_id, reason_id)
) ENGINE=InnoDB;

-- Insert predefined reason tags
INSERT IGNORE INTO trade_reasons (code, label, type, display_order) VALUES
-- Setup Tags
('liq_sweep', 'Liquidity Sweep', 'setup', 1),
('pullback_entry', 'Pullback Entry', 'setup', 2),
('breakout_entry', 'Breakout Entry', 'setup', 3),
('htf_bias_aligned', 'HTF Bias Aligned', 'setup', 4),
('session_open_entry', 'Session Open Entry', 'setup', 5),
-- Mistake Tags
('fomo', 'FOMO', 'mistake', 6),
('early_entry', 'Early Entry', 'mistake', 7),
('no_confirmation', 'No Confirmation', 'mistake', 8),
('counter_trend', 'Counter Trend', 'mistake', 9),
('news_trade', 'News Trade', 'mistake', 10);
