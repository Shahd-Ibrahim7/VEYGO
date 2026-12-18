-- Run in phpMyAdmin > veygo > SQL, after seeding. Change the dates and id as needed.
-- 1. Reservations overlapping a period
SELECT r.*, cu.name, cu.email, cu.phone, cu.license_number, c.brand, c.model, c.year, c.plate
FROM reservations r JOIN customers cu ON cu.id=r.customer_id JOIN cars c ON c.id=r.car_id
WHERE r.start_date <= '2026-11-30' AND r.end_date >= '2026-11-01';
-- 2. Status of all cars on a day
SET @d='2026-11-15';
SELECT c.plate, c.brand, c.model, CASE
 WHEN EXISTS(SELECT 1 FROM car_outages o WHERE o.car_id=c.id AND o.starts_on<=@d AND (o.ends_on IS NULL OR o.ends_on>=@d)) THEN 'out of service'
 WHEN EXISTS(SELECT 1 FROM reservations r WHERE r.car_id=c.id AND r.picked_up_on<=@d AND (r.returned_on IS NULL OR r.returned_on>=@d)) THEN 'rented'
 ELSE 'active' END AS status
FROM cars c;
-- 3. One customer's reservations
SELECT cu.name, cu.email, cu.phone, cu.country, c.model, c.plate, r.start_date, r.end_date, r.status
FROM reservations r JOIN customers cu ON cu.id=r.customer_id JOIN cars c ON c.id=r.car_id WHERE cu.id=1;
-- 4. Daily payments (paid only)
SELECT payment_date, COUNT(*) AS payments, SUM(amount) AS total FROM payments
WHERE status='paid' AND payment_date BETWEEN '2026-11-01' AND '2026-11-30' GROUP BY payment_date ORDER BY payment_date;
