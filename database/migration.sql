-- Run this ONLY if you already imported the first version of schema.sql
USE classroom_db;
ALTER TABLE classes
  ADD COLUMN subject VARCHAR(100) NOT NULL DEFAULT '' AFTER name,
  ADD COLUMN section VARCHAR(50) NULL AFTER subject;
UPDATE classes SET subject = name WHERE subject = '';
