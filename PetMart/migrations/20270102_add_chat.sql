-- Run once on an existing PetMart database to add support and petshop chats.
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
