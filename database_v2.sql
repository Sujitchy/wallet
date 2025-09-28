-- Migration v2: contacts, payment requests, admin flag
USE wallet_db;

ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  address CHAR(36) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_contact (user_id, address),
  CONSTRAINT fk_contacts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  from_wallet_id INT NOT NULL, -- requester (will receive money)
  to_wallet_id INT NOT NULL,   -- payer (will pay money)
  amount DECIMAL(12,2) NOT NULL,
  note VARCHAR(255) NULL,
  status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  resolved_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_pr_from FOREIGN KEY (from_wallet_id) REFERENCES wallets(id) ON DELETE CASCADE,
  CONSTRAINT fk_pr_to FOREIGN KEY (to_wallet_id) REFERENCES wallets(id) ON DELETE CASCADE
) ENGINE=InnoDB;
