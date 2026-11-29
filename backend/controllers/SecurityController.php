<?php

declare(strict_types=1);

final class SecurityController
{
    public static function dashboard(): array
    {
        require_security();
        ReservationLifecycleService::run();
        $spaces = Space::stats();
        $today = ReservationController::today();

        $movements = db()->prepare(
            'SELECT r.id,r.check_in_at,r.check_out_at,s.code AS space_code,v.plate,u.name AS driver_name
             FROM reservations r
             JOIN spaces s ON s.id=r.space_id
             JOIN vehicles v ON v.id=r.vehicle_id
             JOIN users u ON u.id=r.user_id
             WHERE DATE(r.check_in_at)=:today_in OR DATE(r.check_out_at)=:today_out
             ORDER BY GREATEST(COALESCE(r.check_in_at,\'1000-01-01\'),COALESCE(r.check_out_at,\'1000-01-01\')) DESC
             LIMIT 10'
        );
        $movements->execute(['today_in' => $today, 'today_out' => $today]);

        $counts = db()->prepare(
            "SELECT
                SUM(status IN ('confirmed','active') AND starts_on<=:today1 AND ends_on>=:today2) AS current_reservations,
                SUM(status='confirmed' AND starts_on<=:today3 AND ends_on>=:today4
                    AND payment_status='paid' AND cancellation_status<>'pending') AS pending_entry,
                SUM(DATE(check_in_at)=:today5) AS entries_today,
                SUM(DATE(check_out_at)=:today6) AS exits_today
             FROM reservations"
        );
        $counts->execute(array_fill_keys(
            ['today1', 'today2', 'today3', 'today4', 'today5', 'today6'],
            $today
        ));

        return [
            'spaces' => $spaces,
            'counts' => $counts->fetch() ?: [],
            'movements' => $movements->fetchAll(),
            'space_map' => Space::allDetailed(),
        ];
    }

    public static function spaces(): array
    {
        require_security();
        ReservationLifecycleService::run();
        return ['spaces' => Space::allDetailed(), 'summary' => Space::stats()];
    }

    public static function vehicles(array $input): array
    {
        require_security();
        $search = trim((string) ($input['search'] ?? ''));
        $sql = "SELECT v.id,v.plate,v.brand,v.model,v.color,v.type,u.name AS driver_name,
                    r.id AS reservation_id,r.status AS reservation_status,r.payment_status,
                    r.starts_on,r.ends_on,s.code AS space_code
                FROM vehicles v
                JOIN users u ON u.id=v.user_id
                LEFT JOIN reservations r ON r.id=(
                    SELECT r2.id FROM reservations r2 WHERE r2.vehicle_id=v.id
                    ORDER BY (r2.status IN ('confirmed','active')) DESC,r2.id DESC LIMIT 1
                )
                LEFT JOIN spaces s ON s.id=r.space_id";
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE v.plate LIKE :plate OR v.brand LIKE :brand OR v.model LIKE :model';
            $params = ['plate' => "%{$search}%", 'brand' => "%{$search}%", 'model' => "%{$search}%"];
        }
        $sql .= ' ORDER BY v.created_at DESC,v.id DESC LIMIT 100';
        $query = db()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }
}
