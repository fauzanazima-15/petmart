-- Run once on an existing PetMart database to enable gender-based default avatars.
ALTER TABLE users
  ADD COLUMN gender ENUM('male','female','unspecified') NOT NULL DEFAULT 'unspecified' AFTER birth_date;
