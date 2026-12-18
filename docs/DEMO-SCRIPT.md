# 10-minute demo script
1. **Customer** (/login, sara@example.com): search /cars with dates and filters > open a car > reserve > see it in My reservations.
2. **Manager** (/staff/login, manager1@veygo.test): Admin > Reservations > Pending review > approve > record a payment (partial, then the rest).
3. **Pick-up and return**: reserve a car for today first; Pick-up and return > Ready for pick-up > type the plate > Active rentals > Return at a different office. Show the car moved office.
4. **Cars**: edit a car, upload a photo, set Out of Service, restore it. Try to move a rented car (it is refused).
5. **Reports**: run the four reports, change the dates, open "Car status on a day" for an old date, export a CSV.
6. **Security**: sign in as agent1.1@veygo.test and open /admin/payments or /admin/employees (403). Open another customer's reservation URL as Sara (403).
Reset between demos: `php artisan migrate:fresh --seed` (this erases the database).
