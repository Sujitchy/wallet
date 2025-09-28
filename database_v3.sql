-- Migration v3: user profile image
USE wallet_db;

ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image VARCHAR(255) NULL;
