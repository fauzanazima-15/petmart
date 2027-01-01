-- Canonical complete schema for a NEW PetMart database. Select/create the target database in the hosting panel before importing this file.
-- Existing installations should use the ordered upgrade scripts in migrations/ instead.
CREATE TABLE roles (id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(30) NOT NULL UNIQUE);
INSERT IGNORE INTO roles(name) VALUES ('super_admin'),('admin'),('seller'),('customer');
CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, role_id TINYINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, phone VARCHAR(30) NOT NULL,
 password VARCHAR(255) NOT NULL, address TEXT NULL, avatar_url VARCHAR(500) NULL, birth_date DATE NULL,
 gender ENUM('male','female','unspecified') NOT NULL DEFAULT 'unspecified',
 active TINYINT(1) NOT NULL DEFAULT 1,
 failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0, login_locked_at DATETIME NULL, must_change_password TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(role_id) REFERENCES roles(id)
);
CREATE TABLE customers (user_id BIGINT UNSIGNED PRIMARY KEY, avatar_url VARCHAR(500) NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE petshops (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL UNIQUE,
 name VARCHAR(160) NOT NULL, description TEXT NULL, address TEXT NOT NULL,
 lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, logo_url VARCHAR(500) NULL, cover_url VARCHAR(500) NULL,
 opening_time TIME NULL, closing_time TIME NULL,
 status ENUM('pending','approved','rejected','disabled') NOT NULL DEFAULT 'pending', is_open TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX petshops_status_open(status,is_open), INDEX petshops_location(lat,lng)
);
CREATE TABLE petshop_operating_hours (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, petshop_id BIGINT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL, opens_at TIME NULL, closes_at TIME NULL, is_closed TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY shop_weekday(petshop_id,weekday), FOREIGN KEY(petshop_id) REFERENCES petshops(id) ON DELETE CASCADE
);
CREATE TABLE categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, parent_id INT UNSIGNED NULL,
 name VARCHAR(100) NOT NULL UNIQUE, sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(parent_id) REFERENCES categories(id) ON DELETE SET NULL,
 INDEX category_parent_order(parent_id,sort_order)
);
CREATE TABLE products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, petshop_id BIGINT UNSIGNED NOT NULL, category_id INT UNSIGNED NULL,
 name VARCHAR(180) NOT NULL, description TEXT NULL, price DECIMAL(12,2) NOT NULL, discount_price DECIMAL(12,2) NULL,
 stock INT UNSIGNED NOT NULL DEFAULT 0, unit VARCHAR(50) NULL, weight_grams INT UNSIGNED NULL,
 image_url VARCHAR(500) NULL, requires_prescription TINYINT(1) NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(petshop_id) REFERENCES petshops(id),
 FOREIGN KEY(category_id) REFERENCES categories(id), INDEX product_shop_active(petshop_id,active), INDEX product_name(name),
 UNIQUE KEY product_shop_name(petshop_id,name)
);
CREATE TABLE product_images (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL, image_url VARCHAR(500) NOT NULL, sort_order SMALLINT UNSIGNED DEFAULT 0, FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE addresses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, label VARCHAR(80) NULL,
 recipient VARCHAR(120) NOT NULL, phone VARCHAR(30) NOT NULL, address TEXT NOT NULL,
 lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, is_default TINYINT(1) NOT NULL DEFAULT 0,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE carts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_id BIGINT UNSIGNED NOT NULL UNIQUE, petshop_id BIGINT UNSIGNED NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(customer_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(petshop_id) REFERENCES petshops(id));
CREATE TABLE cart_items (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, cart_id BIGINT UNSIGNED NOT NULL, product_id BIGINT UNSIGNED NOT NULL, quantity INT UNSIGNED NOT NULL, UNIQUE KEY cart_product(cart_id,product_id), FOREIGN KEY(cart_id) REFERENCES carts(id) ON DELETE CASCADE, FOREIGN KEY(product_id) REFERENCES products(id));
CREATE TABLE orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_no VARCHAR(32) NOT NULL UNIQUE,
 customer_id BIGINT UNSIGNED NOT NULL, petshop_id BIGINT UNSIGNED NOT NULL,
 recipient VARCHAR(120) NOT NULL, phone VARCHAR(30) NOT NULL, address TEXT NOT NULL,
 lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, note TEXT NULL,
 fulfillment ENUM('pickup','delivery') NOT NULL, payment_method ENUM('bank','virtual_account','qris','ewallet','cash') NOT NULL,
 payment_status ENUM('awaiting_payment','pending_verification','paid','failed','refunded') NOT NULL DEFAULT 'awaiting_payment',
 status ENUM('waiting','confirmed','processing','ready','shipping','completed','cancelled') NOT NULL DEFAULT 'waiting',
 total DECIMAL(12,2) NOT NULL, discount_total DECIMAL(12,2) NOT NULL DEFAULT 0,
 shipping_total DECIMAL(12,2) NOT NULL DEFAULT 0, refunded_total DECIMAL(12,2) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES users(id), FOREIGN KEY(petshop_id) REFERENCES petshops(id), INDEX order_customer_date(customer_id,created_at), INDEX order_shop_date(petshop_id,created_at)
);
CREATE TABLE order_items (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, product_id BIGINT UNSIGNED NOT NULL, product_name VARCHAR(180) NOT NULL, quantity INT UNSIGNED NOT NULL, unit_price DECIMAL(12,2) NOT NULL, FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY(product_id) REFERENCES products(id));
CREATE TABLE payments (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL UNIQUE, provider VARCHAR(40) NULL, provider_reference VARCHAR(190) NULL, proof_path VARCHAR(500) NULL, amount DECIMAL(12,2) NOT NULL, status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending', paid_at TIMESTAMP NULL, raw_notification JSON NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(order_id) REFERENCES orders(id));
CREATE TABLE reviews (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, customer_id BIGINT UNSIGNED NOT NULL, petshop_id BIGINT UNSIGNED NOT NULL, rating TINYINT UNSIGNED NOT NULL, body TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY one_review_per_order(order_id), FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(customer_id) REFERENCES users(id), FOREIGN KEY(petshop_id) REFERENCES petshops(id), CHECK(rating BETWEEN 1 AND 5));
CREATE TABLE notifications (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, title VARCHAR(180) NOT NULL, body TEXT NULL, read_at TIMESTAMP NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE complaints (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reporter_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NULL, subject VARCHAR(180) NOT NULL, body TEXT NOT NULL, status ENUM('open','in_review','resolved','rejected') NOT NULL DEFAULT 'open', admin_note TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY(reporter_id) REFERENCES users(id), FOREIGN KEY(order_id) REFERENCES orders(id), INDEX complaint_status_date(status,created_at));
CREATE TABLE banners (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, image_url VARCHAR(500) NOT NULL, target_url VARCHAR(500) NULL, starts_at DATETIME NULL, ends_at DATETIME NULL, active TINYINT(1) NOT NULL DEFAULT 1, sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0);
CREATE TABLE settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);
CREATE TABLE vouchers (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL UNIQUE, discount_type ENUM('fixed','percent') NOT NULL, discount_value DECIMAL(12,2) NOT NULL, starts_at DATETIME NULL, ends_at DATETIME NULL, active TINYINT(1) NOT NULL DEFAULT 1);
CREATE TABLE commissions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL UNIQUE, rate DECIMAL(5,2) NOT NULL, amount DECIMAL(12,2) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(order_id) REFERENCES orders(id));
CREATE TABLE seller_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, petshop_id BIGINT UNSIGNED NOT NULL,
 period_start DATE NOT NULL, period_end DATE NOT NULL, totals_json JSON NOT NULL,
 generated_by BIGINT UNSIGNED NOT NULL, generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY seller_report_period(petshop_id,period_start,period_end),
 FOREIGN KEY(petshop_id) REFERENCES petshops(id) ON DELETE CASCADE,
 FOREIGN KEY(generated_by) REFERENCES users(id), INDEX seller_report_date(petshop_id,generated_at)
);
CREATE TABLE prescriptions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, customer_id BIGINT UNSIGNED NOT NULL, product_id BIGINT UNSIGNED NOT NULL, private_path VARCHAR(500) NOT NULL, note TEXT NULL, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', reviewed_by BIGINT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(customer_id) REFERENCES users(id), FOREIGN KEY(product_id) REFERENCES products(id), FOREIGN KEY(reviewed_by) REFERENCES users(id));
CREATE TABLE transaction_histories (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NULL, from_status VARCHAR(40) NULL, to_status VARCHAR(40) NOT NULL, note TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(actor_id) REFERENCES users(id));
INSERT INTO categories(name,sort_order) VALUES ('Makanan kucing',1),('Makanan anjing',2),('Makanan burung',3),('Makanan ikan',4),('Aksesoris',5),('Pasir',6),('Kebersihan',7),('Vitamin',8),('Perawatan',9),('Kandang',10),('Perlengkapan grooming',11),('Perlengkapan aquarium',12),('Perlengkapan hewan kecil',13),('Obat dan kesehatan hewan',14),('Kebutuhan lainnya',15),('Perlengkapan reptil',16),('Transportasi hewan',17),('Mainan hewan',18),('Perlengkapan makan dan minum',19),('Pakaian hewan',20),('Perawatan gigi hewan',21),('Perawatan kutu dan parasit',22),('Perawatan mata dan telinga',23),('Perlengkapan burung',24),('Perlengkapan kelinci',25),('Perlengkapan hamster',26),('Dekorasi aquarium',27),('Perawatan air aquarium',28),('Pakan reptil',29);

-- Persistent support and customer-to-petshop conversations.
CREATE TABLE IF NOT EXISTS chat_conversations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 kind ENUM('admin','shop') NOT NULL,
 contact_user_id BIGINT UNSIGNED NULL, customer_id BIGINT UNSIGNED NULL, petshop_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY one_admin_conversation(contact_user_id), UNIQUE KEY one_shop_conversation(customer_id,petshop_id),
 FOREIGN KEY(contact_user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(customer_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(petshop_id) REFERENCES petshops(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS chat_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, conversation_id BIGINT UNSIGNED NOT NULL, sender_id BIGINT UNSIGNED NOT NULL,
 body TEXT NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, read_at TIMESTAMP NULL,
 INDEX conversation_messages(conversation_id,id),
 FOREIGN KEY(conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE,
 FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE
);
