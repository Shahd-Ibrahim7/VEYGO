<?php
namespace App\Support;

// Session-backed stand-in for Eloquent. Replace with models.
class Demo
{
    public static function all(string $k) { return collect(session("demo.$k") ?? config("demo.$k")); }
    public static function find(string $k, $id) { return self::all($k)->firstWhere('id', (int) $id); }
    public static function save(string $k, array $row): array {
        $rows = self::all($k);
        $row['id'] = (int) ($row['id'] ?? $rows->max('id') + 1);
        $rows = $rows->contains('id', $row['id']) ? $rows->map(fn ($r) => $r['id'] === $row['id'] ? array_merge($r, $row) : $r) : $rows->push($row);
        session(["demo.$k" => $rows->values()->all()]);
        return $row;
    }
    public static function delete(string $k, $id): void { session(["demo.$k" => self::all($k)->where('id', '!=', (int) $id)->values()->all()]); }
    public static function days($from, $to): int { return (int) ((strtotime($to) - strtotime($from)) / 86400); }
    public static function available(array $car, string $from, string $to, $ignore = null): bool {
        return $car['status'] !== 'out of service' && ! self::all('reservations')->contains(fn ($r) => $r['car_id'] === $car['id'] && $r['id'] != $ignore
            && in_array($r['status'], ['reserved','approved','picked up']) && $r['from'] < $to && $r['to'] > $from);
    }
    public static function statusOn(array $car, string $day): string {
        if (self::all('outages')->contains(fn ($o) => $o['car_id'] === $car['id'] && $o['from'] <= $day && (! $o['to'] || $o['to'] >= $day))) return 'out of service';
        return self::all('reservations')->contains(fn ($r) => $r['car_id'] === $car['id'] && $r['picked_on'] && $r['picked_on'] <= $day && (! $r['returned_on'] || $r['returned_on'] >= $day)) ? 'rented' : 'active';
    }
    public static function reservations() {
        $cars = self::all('cars')->keyBy('id'); $people = self::all('customers')->keyBy('id'); $pay = self::all('payments')->groupBy('reservation_id');
        return self::all('reservations')->map(fn ($r) => $r + [
            'customer' => $people[$r['customer_id']]['name'] ?? 'Deleted', 'car' => isset($cars[$r['car_id']]) ? $cars[$r['car_id']]['brand'].' '.$cars[$r['car_id']]['model'] : 'Deleted',
            'plate' => $cars[$r['car_id']]['plate'] ?? '', 'payment' => isset($pay[$r['id']]) ? $pay[$r['id']]->last()['status'] : 'unpaid']);
    }
}
