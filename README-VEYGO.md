# VEYGO frontend
Merge into the folder containing `artisan` (commit first). Then:
`php artisan config:clear` , `php artisan route:clear` , `composer run dev` -> http://127.0.0.1:8000 (admin: /admin)
Demo login: sara@example.com with any password. Demo data lives in the session; reset it from the admin dashboard.

## Professor requirements (frontend demo, not yet run in Laravel)
- [x] Register a car, edit it, change status (active / out of service / rented): /admin/cars
- [x] Multiple offices: /admin/offices
- [x] Customer account, profile, reservation: /register, /profile, /cars
- [x] Reserve, pick up, return, pay, cancel: car page, /my-reservations, /admin/handover
- [x] Search by specs, offices and dates: /cars
- [x] Reports (period, status on a day, customer, daily payments): /admin/reports
- [x] Sample data: 3 offices, 6 cars, 4 customers, 6 reservations, 5 payments (enlarge when seeding MySQL)

## Left for the backend
MySQL migrations, models and seeders; real authentication and admin protection; Form Requests;
database transactions against double booking; a real payment record history.
