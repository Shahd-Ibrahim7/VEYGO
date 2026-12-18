<?php // Temporary demo data: delete once MySQL is connected.
$rows = fn (string $keys, array $data) => array_map(fn ($v) => array_combine(explode(' ', $keys), $v), $data);
return [
'offices' => $rows('id name city phone', [[1,'Alexandria','Alexandria','0300000001'],[2,'Cairo','Cairo','0200000002'],[3,'Dubai','Dubai','0400000003']]),
'cars' => $rows('id brand model year plate type transmission fuel seats price office status image', [
 [1,'BMW','420i',2025,'ABC-1234','Coupe','Automatic','Petrol',4,95,'Alexandria','active','bmw.jpg'],
 [2,'Mercedes','C200',2024,'MRC-5521','Sedan','Automatic','Petrol',5,85,'Cairo','rented','mercedes.jpg'],
 [3,'Range Rover','Sport',2025,'RNG-7788','SUV','Automatic','Diesel',5,140,'Dubai','active','range.jpg'],
 [4,'Audi','A6',2023,'AUD-9090','Sedan','Automatic','Hybrid',5,80,'Cairo','out of service','audi.jpg'],
 [5,'Toyota','Corolla',2022,'TYT-3030','Sedan','Manual','Petrol',5,40,'Alexandria','active','toyota.jpg'],
 [6,'Tesla','Model Y',2025,'TSL-1111','SUV','Automatic','Electric',7,120,'Dubai','active','tesla.jpg']]),
'customers' => $rows('id name email phone country license', [[1,'Sara Ali','sara@example.com','01000000001','Egypt','DL-10001'],[2,'Omar Hany','omar@example.com','01000000002','Egypt','DL-10002'],[3,'Lina Said','lina@example.com','0500000003','UAE','DL-10003'],[4,'John Smith','john@example.com','07000000004','UK','DL-10004']]),
'reservations' => $rows('id customer_id car_id pickup return from to total status picked_on returned_on odometer_out odometer_in notes', [
 [101,1,1,'Alexandria','Cairo','2026-12-20','2026-12-23',285,'reserved',null,null,null,null,''],
 [102,2,2,'Cairo','Cairo','2026-12-15','2026-12-19',340,'picked up','2026-12-15',null,12000,null,''],
 [103,1,3,'Dubai','Dubai','2026-12-01','2026-12-03',280,'returned','2026-12-01','2026-12-03',8000,8300,'Clean'],
 [104,3,6,'Dubai','Dubai','2026-12-22','2026-12-24',240,'approved',null,null,null,null,''],
 [105,4,5,'Alexandria','Alexandria','2026-11-10','2026-11-14',160,'returned','2026-11-10','2026-11-14',30000,30450,''],
 [106,2,1,'Alexandria','Alexandria','2026-12-05','2026-12-07',190,'cancelled',null,null,null,null,'']]),
'payments' => $rows('id reservation_id date method amount status', [[501,102,'2026-12-15','Card',340,'paid'],[502,103,'2026-12-01','Cash',280,'paid'],[503,105,'2026-11-10','Card',160,'paid'],[504,104,'2026-12-16','Card',240,'pending'],[505,106,'2026-12-05','Card',190,'refunded']]),
'outages' => $rows('id car_id from to', [[1,4,'2026-12-10',null],[2,3,'2026-11-01','2026-11-05']]),
];
