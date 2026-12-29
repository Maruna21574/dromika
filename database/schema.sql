-- Dromika e-shop – schéma databázy (MySQL 5.7+/MariaDB 10.3+, utf8mb4)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(80) NOT NULL DEFAULT '',
  last_name VARCHAR(80) NOT NULL DEFAULT '',
  phone VARCHAR(40) NOT NULL DEFAULT '',
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  street VARCHAR(160) NOT NULL DEFAULT '',
  city VARCHAR(100) NOT NULL DEFAULT '',
  zip VARCHAR(12) NOT NULL DEFAULT '',
  avatar VARCHAR(120) NOT NULL DEFAULT '',
  country CHAR(2) NOT NULL DEFAULT 'SK',
  company VARCHAR(160) NOT NULL DEFAULT '',
  ico VARCHAR(20) NOT NULL DEFAULT '',
  dic VARCHAR(20) NOT NULL DEFAULT '',
  ic_dph VARCHAR(20) NOT NULL DEFAULT '',
  points INT NOT NULL DEFAULT 0,
  points_lifetime INT NOT NULL DEFAULT 0,
  marketing_consent TINYINT(1) NOT NULL DEFAULT 0,
  reset_token CHAR(64) NULL,
  reset_expires DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id INT UNSIGNED NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  icon VARCHAR(30) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ean VARCHAR(14) NOT NULL UNIQUE,           -- čiarový kód = unikátny identifikátor produktu
  sku VARCHAR(40) NOT NULL DEFAULT '',
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  brand VARCHAR(100) NOT NULL DEFAULT '',
  category_id INT UNSIGNED NULL,
  description TEXT NULL,
  properties TEXT NULL,                        -- Vlastnosti (jeden riadok = jedna vlastnosť)
  ingredients TEXT NULL,                       -- Zloženie
  storage TEXT NULL,                           -- Skladovanie a upozornenia
  cost_price DECIMAL(10,2) NULL,               -- nákupná cena bez DPH
  unit_info VARCHAR(120) NOT NULL DEFAULT '',  -- napr. "80 PD (0,14 € za 1 PD)"
  price DECIMAL(10,2) NOT NULL,                -- predajná cena s DPH
  old_price DECIMAL(10,2) NULL,                -- pôvodná cena (zľava)
  vat_rate DECIMAL(4,1) NOT NULL DEFAULT 23.0,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(190) NOT NULL DEFAULT '',
  images TEXT NULL,                            -- JSON zoznam súborov
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sold_count INT NOT NULL DEFAULT 0,
  source_url VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (category_id), INDEX (brand), INDEX (price), INDEX (is_active),
  FULLTEXT KEY ft_search (name, brand),
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rewards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  type ENUM('fixed','percent','free_shipping','free_product') NOT NULL,
  value DECIMAL(10,2) NOT NULL DEFAULT 0,        -- € alebo % podľa typu
  product_id INT UNSIGNED NULL,                  -- pre free_product
  points_cost INT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(20) NOT NULL UNIQUE,
  access_token CHAR(40) NOT NULL,
  user_id INT UNSIGNED NULL,
  status ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  payment_method ENUM('gopay','stripe','cod','invoice') NOT NULL DEFAULT 'gopay',
  gopay_id VARCHAR(40) NULL,
  stripe_id VARCHAR(100) NULL,
  shipping_method VARCHAR(30) NOT NULL,
  shipping_label VARCHAR(80) NOT NULL DEFAULT '',
  pickup_point VARCHAR(200) NOT NULL DEFAULT '',
  tracking_number VARCHAR(80) NOT NULL DEFAULT '',
  subtotal DECIMAL(10,2) NOT NULL,
  shipping_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  points_earned INT NOT NULL DEFAULT 0,
  points_awarded TINYINT(1) NOT NULL DEFAULT 0,
  user_reward_id INT UNSIGNED NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  street VARCHAR(160) NOT NULL,
  city VARCHAR(100) NOT NULL,
  zip VARCHAR(12) NOT NULL,
  country CHAR(2) NOT NULL DEFAULT 'SK',
  company VARCHAR(160) NOT NULL DEFAULT '',
  ico VARCHAR(20) NOT NULL DEFAULT '',
  dic VARCHAR(20) NOT NULL DEFAULT '',
  ic_dph VARCHAR(20) NOT NULL DEFAULT '',
  note VARCHAR(1500) NOT NULL DEFAULT '',
  invoice_number VARCHAR(20) NULL UNIQUE,
  invoice_issued_at DATE NULL,
  invoice_due_at DATE NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (user_id), INDEX (status), INDEX (created_at), INDEX (gopay_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  ean VARCHAR(14) NOT NULL,
  name VARCHAR(255) NOT NULL,
  qty INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,           -- s DPH
  cost DECIMAL(10,2) NULL,                     -- nákupná cena bez DPH (kópia v čase objednávky)
  vat_rate DECIMAL(4,1) NOT NULL DEFAULT 23.0,
  is_gift TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_rewards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  reward_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  status ENUM('available','used') NOT NULL DEFAULT 'available',
  order_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  used_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (reward_id) REFERENCES rewards(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS points_ledger (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NULL,
  delta INT NOT NULL,
  reason VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(60) PRIMARY KEY,
  `value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NULL,
  rating TINYINT NOT NULL,
  title VARCHAR(120) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  author VARCHAR(80) NOT NULL DEFAULT '',
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_per_user (product_id, user_id),
  INDEX (product_id, status),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
