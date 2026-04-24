-- Database Migration: Add stock_name column for Indian Market
-- Run this script to update your existing trades table

-- Step 1: Add stock_name column if it doesn't exist
ALTER TABLE trades ADD COLUMN stock_name VARCHAR(100) AFTER pair;

-- Step 2: Populate stock_name from pair for INDIAN market trades
UPDATE trades SET stock_name = pair WHERE market_type = 'INDIAN' AND stock_name IS NULL;

-- Step 3: Verify the changes (optional - view some records)
-- SELECT id, date, pair, stock_name, trade_type FROM trades WHERE market_type = 'INDIAN' LIMIT 5;
