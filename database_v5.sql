-- Migration v5: add method column to transactions for top-up methods
USE wallet_db;

ALTER TABLE transactions
  ADD COLUMN IF NOT EXISTS method VARCHAR(20) NULL AFTER amount;
