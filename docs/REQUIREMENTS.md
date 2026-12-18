# Professor requirements -> where they are implemented
| Requirement | Where |
|---|---|
| Register a car (model, year, plate, specs) and update status | Admin > Cars (add/edit; status active, out of service, rented) |
| Multiple offices | Admin > Offices; each car, employee and reservation belongs to offices |
| Customer account and reservation from anywhere | /register, /login, /cars, car page > Reserve |
| Automate reserve, pick up, return, payment | Reservations, Pick-up and return, Payments sections |
| Search cars by any spec | /cars (brand, model, year, plate, type, transmission, fuel, seats, price, office, dates) |
| Report 1: reservations in a period with car and customer data | Admin > Reports > Reservations by period |
| Report 2: status of all cars on a day | Admin > Reports > Car status on a day |
| Report 3: reservations of one customer (customer info, model, plate) | Admin > Reports > Customer reservations |
| Report 4: daily payments in a period | Admin > Reports > Daily payments |
| Enough data for a full demo | `php artisan migrate:fresh --seed` (60 cars, 120 customers, 8 offices, about 2,260 reservations) |
