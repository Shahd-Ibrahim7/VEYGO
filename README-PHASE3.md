# VEYGO Backend Phase 3 (pick-up, return, car status)
1. Export the `veygo` database from phpMyAdmin and commit your code.
2. Extract into the folder containing `artisan`, accept replacements.
3. `php artisan optimize:clear`
4. `php artisan migrate`   (one new migration; NEVER migrate:fresh or db:seed)
5. `composer run dev`

Logins (password `password`): sara@example.com (/login); admin@veygo.test, manager1@veygo.test, agent1.1@veygo.test (/staff/login).
Try it: as Sara reserve a car with pick-up TODAY at a later time > staff: approve it (Admin > Reservations)
> Admin > Pick-up and return > Ready for pick-up > Pick up (type the plate) > Active rentals > Return.
