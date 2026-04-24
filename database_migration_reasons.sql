-- Migration: Add Trade Reason Tagging System
-- Run this script to update your existing trades table and add reason tagging

-- Step 1: Add rr_quality column to trades table
ALTER TABLE trades ADD COLUMN rr_quality ENUM('good', 'okay', 'bad') AFTER profit;

-- Step 2: Create trade_reasons table
CREATE TABLE IF NOT EXISTS trade_reasons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL,
    type ENUM('setup', 'mistake') NOT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Step 3: Create trade_reason_map table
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

-- Step 4: Insert predefined reason tags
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