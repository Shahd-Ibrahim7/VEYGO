# VEYGO database (ERD)
```mermaid
erDiagram
  offices ||--o{ cars : "current office"
  offices ||--o{ employees : "works at"
  offices ||--o{ reservations : "pick-up / return / actual return"
  customers ||--o{ reservations : books
  cars ||--o{ reservations : "is rented in"
  cars ||--o{ car_outages : "out of service periods"
  employees ||--o{ reservations : "approves / hands over / receives"
  reservations ||--o{ payments : "is paid by"
  offices { bigint id PK
    string name UK
    string city
    string country
    string address
    string phone
    string email UK
    bool is_active }
  employees { bigint id PK
    bigint office_id FK
    string name
    string email UK
    enum role "admin, manager, agent"
    date hired_on
    bool is_active }
  customers { bigint id PK
    string name
    string email UK
    string license_number UK
    string country
    bool is_active }
  cars { bigint id PK
    bigint office_id FK
    string brand
    string model
    smallint year
    string plate UK
    enum type
    enum transmission
    enum fuel
    tinyint seats
    decimal price_per_day
    enum status "active, rented, out of service"
    string image
    bool is_active }
  car_outages { bigint id PK
    bigint car_id FK
    date starts_on
    date ends_on "null while open"
    string reason }
  reservations { bigint id PK
    bigint customer_id FK
    bigint car_id FK
    bigint pickup_office_id FK
    bigint return_office_id FK
    bigint actual_return_office_id FK
    bigint employee_id FK
    bigint pickup_employee_id FK
    bigint return_employee_id FK
    date start_date
    date end_date
    time pickup_time
    time return_time
    decimal daily_rate "price at booking time"
    decimal total_amount
    enum status "reserved, approved, picked up, returned, cancelled, rejected"
    datetime picked_up_at
    datetime returned_at
    enum return_condition "Excellent, Good, Fair, Damaged" }
  payments { bigint id PK
    bigint reservation_id FK
    decimal amount
    enum method "Card, Cash"
    enum status "paid, pending, refunded"
    date payment_date }
```
Design notes: `daily_rate` and `total_amount` are stored on the reservation so later price changes never alter old bookings.
Car status history for report 2 comes from `car_outages` and the pick-up and return dates, never from the current `cars.status`.
Foreign keys use RESTRICT for history tables, so referenced records cannot be deleted; they are deactivated (`is_active`) instead.
