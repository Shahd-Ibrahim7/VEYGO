<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private const TODAY = '2026-12-17'; // fixed so the data is repeatable
    private array $rows = [];

    private function add(string $t, array $r): int {
        $r = ['id' => count($this->rows[$t] ?? []) + 1] + $r + ['created_at' => self::TODAY, 'updated_at' => self::TODAY];
        $this->rows[$t][] = $r;
        return $r['id'];
    }
    private function pick(array $a) { return $a[mt_rand(0, count($a) - 1)]; }
    private function day(string $d, int $n): string { return date('Y-m-d', strtotime("$d $n days")); }

    public function run(): void
    {
        mt_srand(2026);
        $password = Hash::make('password');
        $phone = fn () => '+20 1'.mt_rand(0, 2).' '.mt_rand(1000, 9999).' '.mt_rand(1000, 9999);
        $first = ['Ahmed','Mona','Youssef','Nour','Karim','Salma','Hassan','Farida','Liam','Emma','Omar','Layla','Daniel','Sofia','Mariam','Adam','Hana','Lucas','Yara','Tarek'];
        $last = ['Ali','Hassan','Ibrahim','Said','Mostafa','Fahmy','Nasser','Smith','Brown','Martin','Haddad','Khalil','Rossi','Muller','Saleh'];
        $name = fn () => $this->pick($first).' '.$this->pick($last);

        $places = [['Alexandria','Alexandria','Egypt','Corniche Road'],['Cairo','Cairo','Egypt','Tahrir Street'],['Dubai','Dubai','UAE','Sheikh Zayed Road'],['Giza','Giza','Egypt','Pyramids Road'],['Sharm El Sheikh','Sharm El Sheikh','Egypt','Peace Road'],['Riyadh','Riyadh','Saudi Arabia','King Fahd Road'],['Doha','Doha','Qatar','Al Corniche'],['London','London','United Kingdom','Park Lane']];
        foreach ($places as $i => [$n, $city, $country, $street]) {
            $this->add('offices', ['name'=>$n, 'city'=>$city, 'country'=>$country, 'address'=>mt_rand(5, 200)." $street", 'phone'=>$phone(), 'email'=>'office'.($i + 1).'@veygo.test']);
        }

        $agents = [];
        $staff = function (int $office, string $role, string $email) use (&$agents, $password, $phone, $name) {
            $id = $this->add('employees', ['office_id'=>$office, 'name'=>$name(), 'email'=>$email, 'phone'=>$phone(), 'password'=>$password, 'role'=>$role, 'hired_on'=>$this->day(self::TODAY, -mt_rand(100, 2000))]);
            if ($role === 'agent') $agents[$office][] = $id;
        };
        $staff(1, 'admin', 'admin@veygo.test'); $staff(2, 'admin', 'admin2@veygo.test');
        for ($o = 1; $o <= 8; $o++) {
            $staff($o, 'manager', "manager$o@veygo.test");
            for ($a = 1; $a <= 3; $a++) $staff($o, 'agent', "agent$o.$a@veygo.test");
        }

        $known = [['Sara Ali','sara@example.com','Egypt'],['Omar Hany','omar@example.com','Egypt'],['Lina Said','lina@example.com','UAE'],['John Smith','john@example.com','United Kingdom']];
        for ($i = 1; $i <= 120; $i++) {
            [$n, $email, $country] = $known[$i - 1] ?? [$name(), "customer$i@example.com", $this->pick(['Egypt','Egypt','UAE','Saudi Arabia','Qatar','United Kingdom','Germany','Italy'])];
            $this->add('customers', ['name'=>$n, 'email'=>$email, 'phone'=>$phone(), 'country'=>$country, 'license_number'=>'DL-'.(10000 + $i), 'password'=>$password]);
        }

        // brand, model, type, fuel, seats, price, transmission
        $specs = [['BMW','420i','Coupe','Petrol',4,95,'Automatic'],['Mercedes','C200','Sedan','Petrol',5,85,'Automatic'],['Range Rover','Sport','SUV','Diesel',5,140,'Automatic'],['Audi','A6','Sedan','Hybrid',5,80,'Automatic'],['Toyota','Corolla','Sedan','Petrol',5,40,'Manual'],['Tesla','Model Y','SUV','Electric',7,120,'Automatic'],['Hyundai','Tucson','SUV','Petrol',5,55,'Automatic'],['Kia','Sportage','SUV','Diesel',5,52,'Automatic'],['Nissan','Sunny','Sedan','Petrol',5,30,'Manual'],['Ford','Mustang','Coupe','Petrol',4,110,'Automatic'],['Porsche','911','Coupe','Petrol',4,220,'Automatic'],['Lexus','ES 300h','Sedan','Hybrid',5,100,'Automatic']];
        $images = ['BMW'=>'bmw.jpg','Mercedes'=>'mercedes.jpg','Range Rover'=>'range.jpg','Audi'=>'audi.jpg'];
        $demoPlates = ['ABC-1234','MRC-5521','RNG-7788','AUD-9090','TYT-3030','TSL-1111'];

        for ($c = 1; $c <= 60; $c++) {
            [$brand, $model, $type, $fuel, $seats, $price, $gear] = $specs[($c - 1) % count($specs)];
            $office = $c <= 6 ? [1,2,3,2,1,3][$c - 1] : ($c % 8) + 1;
            $price += $c > 6 ? mt_rand(-5, 10) : 0;
            $broken = $c % 12 === 4;
            $status = $broken ? 'out of service' : 'active';
            $odo = mt_rand(2000, 40000);
            $d = $this->day('2025-01-01', mt_rand(0, 20));
            $limit = $broken ? '2026-12-10' : '2027-02-28';

            while (true) {
                $start = $this->day($d, mt_rand(3, 25));
                $end = $this->day($start, $len = mt_rand(1, 10));
                if ($end >= $limit) break;
                $d = $end;
                if ($end < self::TODAY && mt_rand(1, 100) <= 4) {
                    $this->add('car_outages', ['car_id'=>$c, 'starts_on'=>$start, 'ends_on'=>$end, 'reason'=>$this->pick(['Scheduled service','Tyre replacement','Body repair','Engine check'])]);
                    continue;
                }
                $s = $end <= self::TODAY ? (mt_rand(1, 10) === 1 ? 'cancelled' : 'returned')
                    : ($start <= self::TODAY ? 'picked up' : $this->pick(['reserved','reserved','approved','approved','cancelled']));
                $out = in_array($s, ['returned','picked up']);
                $km = $len * mt_rand(40, 250);
                $booked = min($this->day($start, -mt_rand(1, 30)), self::TODAY);
                $return = mt_rand(1, 5) === 1 ? mt_rand(1, 8) : $office;
                $total = $len * $price;
                $id = $this->add('reservations', ['customer_id'=>mt_rand(1, 120), 'car_id'=>$c, 'pickup_office_id'=>$office, 'return_office_id'=>$return,
                    'employee_id'=>$out ? $this->pick($agents[$office]) : null, 'start_date'=>$start, 'end_date'=>$end, 'daily_rate'=>$price, 'total_amount'=>$total, 'status'=>$s,
                    'picked_up_on'=>$out ? $start : null, 'returned_on'=>$s === 'returned' ? $end : null,
                    'odometer_out'=>$out ? $odo : null, 'odometer_in'=>$s === 'returned' ? $odo + $km : null, 'notes'=>null]);
                if ($s === 'returned') $odo += $km;
                if ($s === 'picked up') $status = 'rented';

                $pay = match ($s) {
                    'returned', 'picked up' => 'paid',
                    'approved' => $this->pick(['paid','pending']),
                    'reserved' => $this->pick(['pending', null]),
                    'cancelled' => $this->pick(['refunded', null]),
                };
                if ($pay) $this->add('payments', ['reservation_id'=>$id, 'amount'=>$total, 'method'=>$this->pick(['Card','Card','Cash']), 'status'=>$pay, 'payment_date'=>$out ? $start : $booked]);
            }
            if ($broken) $this->add('car_outages', ['car_id'=>$c, 'starts_on'=>'2026-12-10', 'ends_on'=>null, 'reason'=>'Awaiting spare parts']);

            $this->add('cars', ['office_id'=>$office, 'brand'=>$brand, 'model'=>$model, 'year'=>mt_rand(2021, 2026), 'plate'=>$demoPlates[$c - 1] ?? 'VG-'.(1000 + $c),
                'type'=>$type, 'transmission'=>$gear, 'fuel'=>$fuel, 'seats'=>$seats, 'price_per_day'=>$price, 'status'=>$status, 'image'=>$images[$brand] ?? null]);
        }

        // Parents first, so every foreign key already exists.
        DB::transaction(function () {
            foreach (['offices','employees','customers','cars','car_outages','reservations','payments'] as $t) {
                foreach (array_chunk($this->rows[$t], 500) as $chunk) DB::table($t)->insert($chunk);
            }
        });
    }
}
