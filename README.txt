CLASSROOM SYSTEM — SETUP (XAMPP)

1. Extract this folder into C:\xampp\htdocs\classroom-system
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import database/schema.sql into MySQL.
4. If your MySQL root account has a password, update includes/config.php.
5. Open http://localhost/classroom-system/

DEFAULT ADMIN ACCOUNT
Email: admin@school.com
Password: admin123

IMPORTANT: Sign in and immediately open Account / Change Password. Use a strong password.

PROJECT STRUCTURE
- pages/                 Application pages
- includes/              Shared PHP configuration, header and footer
- assets/css/            Stylesheets
- assets/js/             JavaScript files
- database/              SQL schema and migrations
- uploads/               Submitted file storage
- index.php              Application entry point

ROLES
Admin: manage teachers, subjects, assignments and sections.
Teacher: manage assignments, grade submissions and view gradebooks.
Student: join classes, submit work and view grades.

SECURITY
- Passwords are stored using PHP password_hash().
- Change the default administrator password immediately.
- Do not expose the installation publicly with default credentials.

TEACHER ACTIVITY FILES
- Teachers can attach one activity file (up to 10 MB) when posting an assignment.
- Students can open/download the activity and upload their completed work.
- Teachers can open/download each student's submitted file from the assignment page.
- For an existing database, import database/migration3.sql once in phpMyAdmin.
- For a fresh database, import database/schema.sql.

UPLOAD FOLDER PERMISSIONS (Linux)
---------------------------------
The web server must be able to write to the classroom-system/uploads folder.
From the project parent directory, identify the Apache/PHP worker user first:
  ps -eo user,comm | grep -E 'apache2|httpd' | grep -v grep

On Debian/Ubuntu Apache, the worker is commonly www-data:
  sudo chown -R www-data:www-data classroom-system/uploads
  sudo chmod 750 classroom-system/uploads

On XAMPP for Linux, the worker is commonly daemon (verify with the command above):
  sudo chown -R daemon:daemon /opt/lampp/htdocs/classroom-system/uploads
  sudo chmod 750 /opt/lampp/htdocs/classroom-system/uploads

Use only the command matching your actual Apache worker and project path.
Do not use chmod 777. Also ensure PHP upload_max_filesize and post_max_size
in php.ini allow at least 10M (for example 12M or 16M), then restart Apache.
