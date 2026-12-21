-- Run ONLY if you already imported an earlier version (after migration.sql)
USE classroom_db;
ALTER TABLE users MODIFY role ENUM('admin','teacher','student') NOT NULL;
CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
);
ALTER TABLE classes
  ADD COLUMN subject_id INT NULL AFTER teacher_id,
  ADD FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL;
INSERT INTO subjects (code, name)
  SELECT CONCAT('SUBJ', LPAD(ROW_NUMBER() OVER (ORDER BY subject), 3, '0')), subject
  FROM (SELECT DISTINCT subject FROM classes WHERE subject <> '') x;
UPDATE classes c JOIN subjects s ON s.name = c.subject SET c.subject_id = s.id;
INSERT INTO users (name,email,password,role) VALUES ('Administrator','admin@school.com','$2b$10$tm0FpAYkKcNKPcEBiUKys.MJc093mILhqjGlhBByNNc3.L5cKQUW6','admin');
