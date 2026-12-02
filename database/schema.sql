CREATE DATABASE IF NOT EXISTS evento_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE evento_app;

CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS equipment (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price_min DECIMAL(10,2) NOT NULL,
  price_max DECIMAL(10,2) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  image VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_equipment_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rental_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('Pending', 'Approved', 'Rejected', 'Cancelled', 'Completed') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rental_requests_dates_status (status, start_date, end_date),
  KEY idx_rental_requests_customer (customer_id),
  CONSTRAINT fk_rental_requests_customer
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rental_request_items (
  request_id BIGINT UNSIGNED NOT NULL,
  equipment_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  PRIMARY KEY (request_id, equipment_id),
  KEY idx_request_items_equipment (equipment_id),
  CONSTRAINT fk_request_items_request
    FOREIGN KEY (request_id) REFERENCES rental_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_request_items_equipment
    FOREIGN KEY (equipment_id) REFERENCES equipment (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rental_list_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  equipment_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customer_equipment (customer_id, equipment_id),
  CONSTRAINT fk_rental_list_customer
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
  CONSTRAINT fk_rental_list_equipment
    FOREIGN KEY (equipment_id) REFERENCES equipment (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO equipment (id, name, category, price_min, price_max, stock, image) VALUES
  (1, 'PA Speaker', 'Sound System & Audio', 500, 1500, 6, 'pa-speaker-1.jpg'),
  (2, 'Wireless Microphone', 'Sound System & Audio', 200, 500, 10, 'wireless microphone 1.jpg'),
  (3, 'Folding Table', 'Tables & Chairs', 100, 200, 30, 'folding table 1 .jpg'),
  (4, 'Monoblock Chair', 'Tables & Chairs', 10, 20, 200, 'monoblock chair1.jpg'),
  (5, 'LED Par Lights', 'Lighting & Stage', 300, 800, 20, 'led par lights1 .jpg'),
  (6, 'Stage Platform', 'Lighting & Stage', 800, 1500, 8, 'stage platform 1.jpg'),
  (7, 'Event Tent 6x12 m', 'Tents & Decorations', 3000, 6000, 4, 'event tent 6x12 m 1.jpg'),
  (8, 'Table Linen Set', 'Tents & Decorations', 150, 300, 25, 'table linen set 1.jpg');
