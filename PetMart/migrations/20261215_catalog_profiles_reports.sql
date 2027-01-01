USE petmart_palembang;

ALTER TABLE categories
  ADD COLUMN parent_id INT UNSIGNED NULL AFTER id,
  ADD COLUMN sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER name,
  ADD INDEX category_parent_order(parent_id,sort_order),
  ADD CONSTRAINT categories_parent_fk FOREIGN KEY(parent_id) REFERENCES categories(id) ON DELETE SET NULL;

ALTER TABLE products
  ADD COLUMN discount_price DECIMAL(12,2) NULL AFTER price,
  ADD COLUMN unit VARCHAR(50) NULL AFTER stock,
  ADD COLUMN weight_grams INT UNSIGNED NULL AFTER unit,
  ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at,
  ADD UNIQUE KEY product_shop_name(petshop_id,name);

ALTER TABLE users
  ADD COLUMN avatar_url VARCHAR(500) NULL AFTER address,
  ADD COLUMN birth_date DATE NULL AFTER avatar_url;

ALTER TABLE orders
  ADD COLUMN discount_total DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total,
  ADD COLUMN shipping_total DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER discount_total,
  ADD COLUMN refunded_total DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER shipping_total;

CREATE TABLE IF NOT EXISTS seller_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  petshop_id BIGINT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  totals_json JSON NOT NULL,
  generated_by BIGINT UNSIGNED NOT NULL,
  generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY seller_report_period(petshop_id,period_start,period_end),
  FOREIGN KEY(petshop_id) REFERENCES petshops(id) ON DELETE CASCADE,
  FOREIGN KEY(generated_by) REFERENCES users(id),
  INDEX seller_report_date(petshop_id,generated_at)
);

