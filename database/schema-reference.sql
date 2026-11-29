-- LoyaltyLoop Customer Loyalty Rewards System
-- Import this file through phpMyAdmin. It creates and seeds loyalty_rewards.
-- Demo admin: admin@loyaltyloop.local / Admin@12345 (change before deployment).
-- Demo codes: DEMO-TEA-0001, DEMO-TEA-0002, DEMO-SNACK-0001 (single-use).

CREATE DATABASE IF NOT EXISTS loyalty_rewards CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loyalty_rewards;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS redemption_attempts;
DROP TABLE IF EXISTS points_transactions;
DROP TABLE IF EXISTS reward_redemptions;
DROP TABLE IF EXISTS product_codes;
DROP TABLE IF EXISTS rewards;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(20) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_users_email (email), KEY idx_users_role_status (role,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  sku VARCHAR(40) NOT NULL,
  description VARCHAR(500) NULL,
  points_value INT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_products_sku (sku), KEY idx_products_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rewards (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(500) NULL,
  points_cost INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_rewards_active_cost (is_active,points_cost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_codes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id BIGINT UNSIGNED NOT NULL,
  points_value INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  code_hint CHAR(4) NOT NULL,
  status ENUM('unused','redeemed','revoked') NOT NULL DEFAULT 'unused',
  generated_by BIGINT UNSIGNED NULL,
  redeemed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  redeemed_at DATETIME NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_product_codes_hash (code_hash), KEY idx_product_codes_product_status (product_id,status), KEY idx_product_codes_redeemed_by (redeemed_by),
  CONSTRAINT fk_codes_product FOREIGN KEY (product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_codes_generated_by FOREIGN KEY (generated_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_codes_redeemed_by FOREIGN KEY (redeemed_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reward_redemptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  reward_id BIGINT UNSIGNED NOT NULL,
  points_spent INT UNSIGNED NOT NULL,
  status ENUM('pending','fulfilled','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_by BIGINT UNSIGNED NULL,
  processed_at DATETIME NULL,
  PRIMARY KEY (id), KEY idx_redemptions_user (user_id,id), KEY idx_redemptions_status (status,id),
  CONSTRAINT fk_redemptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_redemptions_reward FOREIGN KEY (reward_id) REFERENCES rewards(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_redemptions_processor FOREIGN KEY (processed_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE points_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  transaction_type ENUM('earn','redeem','refund','adjustment') NOT NULL,
  points_change INT NOT NULL,
  reference_type VARCHAR(40) NULL,
  reference_id BIGINT UNSIGNED NULL,
  transaction_key VARCHAR(100) NOT NULL,
  description VARCHAR(255) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_points_transaction_key (transaction_key), KEY idx_points_user_created (user_id,created_at), KEY idx_points_reference (reference_type,reference_id),
  CONSTRAINT fk_points_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_points_creator FOREIGN KEY (created_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE redemption_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  ip_hash CHAR(64) NOT NULL,
  code_hash CHAR(64) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_redemption_attempt_user_time (user_id,created_at), KEY idx_redemption_attempt_ip_time (ip_hash,created_at),
  CONSTRAINT fk_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_login_attempt_email_ip_time (email,ip_hash,attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(50) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details LONGTEXT NULL,
  ip_hash CHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_audit_actor_time (actor_id,created_at), KEY idx_audit_entity (entity_type,entity_id),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Local classroom/demo admin. Password is password_hash('Admin@12345', PASSWORD_DEFAULT).
INSERT INTO users (id,name,email,password_hash,role,status) VALUES
(1,'Factory Administrator','admin@loyaltyloop.local','$2y$12$9gwaf5PrHrtA6pl.Nkd9tu5rdItIMghSKf8YPnR1K7x391JX4vEzu','admin','active');

INSERT INTO products (id,name,sku,description,points_value,is_active) VALUES
(1,'Classic Tea Box','TEA-CLASSIC','Demo tea product in a retail box.',10,1),
(2,'Premium Snack Box','SNACK-PREMIUM','Demo snack assortment box.',20,1),
(3,'Family Pack','FAMILY-PACK','Larger family product box.',30,1);

INSERT INTO rewards (id,name,description,points_cost,stock,is_active) VALUES
(1,'Branded Coffee Mug','A reusable mug with the factory brand.',50,100,1),
(2,'Discount Voucher','A voucher for a future purchase. Terms are set by the factory.',100,NULL,1),
(3,'Premium Gift Box','A curated selection of factory products.',250,20,1),
(4,'Thank-you Tote Bag','A reusable branded tote bag.',150,50,1);

-- DEMO ONLY: hashed sample codes. Delete these rows before production.
INSERT INTO product_codes (product_id,points_value,code_hash,code_hint,status,generated_by) VALUES
(1,10,SHA2('DEMO-TEA-0001',256),'0001','unused',1),
(1,10,SHA2('DEMO-TEA-0002',256),'0002','unused',1),
(2,20,SHA2('DEMO-SNACK-0001',256),'0001','unused',1);
