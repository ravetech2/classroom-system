USE classroom_db;
ALTER TABLE assignments ADD COLUMN attachment_path VARCHAR(255) NULL AFTER instructions;
