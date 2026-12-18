# VEYGO Backend Phase 2
1. Back up the database (phpMyAdmin > veygo > Export) and commit the code.
2. Extract into the folder containing `artisan`, accept replacements.
3. `php artisan optimize:clear`
4. `php artisan migrate`   (one new migration; NEVER migrate:fresh or db:seed)
5. `composer run dev`

Test logins, password `password`: sara@example.com / omar@example.com (/login);
admin@veygo.test, manager1@veygo.test, agent1.1@veygo.test (/staff/login).
Flow: customer reserves a car > manager opens Admin > Reservations > Pending review > approve >
record payment > customer opens the reservation and cancels > payment shows refunded.
