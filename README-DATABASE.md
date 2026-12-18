# VEYGO database
1. Back up the project. Merge this ZIP into the folder containing `artisan`.
2. Laragon: Start All (MySQL). In phpMyAdmin create database `veygo`, collation utf8mb4_unicode_ci.
3. In your own `.env` set: DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=veygo, DB_USERNAME=root, DB_PASSWORD= (your password). Keep your APP_KEY.
4. `php artisan config:clear`
5. `php artisan migrate:fresh --seed`  (WARNING: drops every table in `veygo`)
6. `composer run dev`

Seeded logins (for the future authentication step): admin@veygo.test / password.
The website still reads demo data from the session, so it does not show these rows yet.
