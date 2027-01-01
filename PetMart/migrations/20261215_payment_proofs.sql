USE petmart_palembang;

ALTER TABLE orders
  MODIFY payment_method ENUM('bank','virtual_account','qris','ewallet','cash') NOT NULL;

ALTER TABLE payments
  ADD COLUMN proof_path VARCHAR(500) NULL AFTER provider_reference;

