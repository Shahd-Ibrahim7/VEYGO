# VEYGO Backend Phase 4
1. Export the `veygo` database from phpMyAdmin and commit your code.
2. Extract into the folder containing `artisan`, accept replacements.
3. `php artisan optimize:clear`
4. `php artisan migrate`   (one new migration; NEVER migrate:fresh or db:seed)
5. `composer run dev`
6. Replace the default dev password on every seeded account:  `php artisan veygo:set-seed-passwords`
   (asks for a 12+ character password; only accounts still using "password" are changed; running it again changes nothing)

Car photos are saved in public/images/cars (no storage:link needed). Staff can manage everything from Admin;
Employees is admin-only. Test logins: sara@example.com (/login), admin@veygo.test, manager1@veygo.test,
agent1.1@veygo.test (/staff/login); password `password` until you run step 6.
