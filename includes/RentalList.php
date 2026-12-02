<?php
final class RentalList
{
    private const MAX_QTY = 9999;

    public function __construct(private PDO $db, private ?int $customerId) {}

    public static function validDates(string $from, string $to): bool
    {
        $start = DateTime::createFromFormat('!Y-m-d', $from);
        $end = DateTime::createFromFormat('!Y-m-d', $to);
        return $start !== false
            && $end !== false
            && $start->format('Y-m-d') === $from
            && $end->format('Y-m-d') === $to
            && $from >= date('Y-m-d')
            && $to >= $from;
    }

    public function mergeSession(): void
    {
        if (!$this->customerId || empty($_SESSION['rental_list'])) {
            return;
        }

        $exists = $this->db->prepare('SELECT 1 FROM equipment WHERE id = ?');
        foreach ($_SESSION['rental_list'] as $id => $quantity) {
            $id = (int) $id;
            $exists->execute([$id]);
            if ($id < 1 || !$exists->fetchColumn()) {
                unset($_SESSION['rental_list'][$id]);
                continue;
            }
            $this->add((int) $id, (int) $quantity);
        }
        unset($_SESSION['rental_list']);
    }

    /** @return array<int, int> equipment id => quantity */
    public function quantities(): array
    {
        if (!$this->customerId) {
            return array_map('intval', $_SESSION['rental_list'] ?? []);
        }

        $s = $this->db->prepare('SELECT equipment_id, quantity FROM rental_list_items WHERE customer_id = ? ORDER BY added_at');
        $s->execute([$this->customerId]);
        return array_map('intval', $s->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function add(int $id, int $quantity): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Equipment ID must be positive.');
        }

        $quantity = max(1, min(self::MAX_QTY, $quantity));
        if (!$this->customerId) {
            $_SESSION['rental_list'][$id] = min(self::MAX_QTY, ($_SESSION['rental_list'][$id] ?? 0) + $quantity);
            return;
        }

        $this->db->prepare(
            'INSERT INTO rental_list_items (customer_id, equipment_id, quantity) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ' . self::MAX_QTY . ')'
        )->execute([$this->customerId, $id, $quantity]);
    }

    /** @return array{0: bool, 1: string} */
    public function setQuantity(int $id, int $quantity, string $from, string $to): array
    {
        if (!array_key_exists($id, $this->quantities())) {
            return [false, 'That item is not in your rental list.'];
        }
        if ($quantity < 1 || $quantity > self::MAX_QTY) {
            return [false, 'Enter a quantity of 1 or more.'];
        }

        $s = $this->db->prepare('SELECT stock FROM equipment WHERE id = ?');
        $s->execute([$id]);
        $stock = $s->fetchColumn();
        if ($stock === false) {
            return [false, 'This equipment is no longer available.'];
        }

        $hasDates = self::validDates($from, $to);
        $max = $hasDates ? $this->available($id, $from, $to) : (int) $stock;
        if ($quantity > $max) {
            return [false, "Only $max available" . ($hasDates ? ' for your dates.' : '.')];
        }

        if (!$this->customerId) {
            $_SESSION['rental_list'][$id] = $quantity;
        } else {
            $this->db->prepare('UPDATE rental_list_items SET quantity = ? WHERE customer_id = ? AND equipment_id = ?')
                ->execute([$quantity, $this->customerId, $id]);
        }
        return [true, ''];
    }

    public function remove(int $id): void
    {
        if (!$this->customerId) {
            unset($_SESSION['rental_list'][$id]);
            return;
        }
        $this->db->prepare('DELETE FROM rental_list_items WHERE customer_id = ? AND equipment_id = ?')
            ->execute([$this->customerId, $id]);
    }

    public function available(int $id, string $from, string $to): int
    {
        $s = $this->db->prepare(
            "SELECT GREATEST(0, e.stock - COALESCE((
                SELECT SUM(i.quantity)
                FROM rental_request_items i
                JOIN rental_requests r ON r.id = i.request_id
                WHERE i.equipment_id = e.id
                  AND r.status = 'Approved'
                  AND r.start_date <= ?
                  AND r.end_date >= ?
            ), 0))
            FROM equipment e
            WHERE e.id = ?"
        );
        $s->execute([$to, $from, $id]);
        return (int) $s->fetchColumn();
    }

    public function state(string $from, string $to): array
    {
        $hasDates = self::validDates($from, $to);
        $days = $hasDates ? (int) ((strtotime($to) - strtotime($from)) / 86400) + 1 : 1;
        $quantities = $this->quantities();
        $items = [];
        $total = 0.0;
        $totalQuantity = 0;
        $canProceed = (bool) $quantities && $hasDates;

        if ($quantities) {
            $placeholders = implode(',', array_fill(0, count($quantities), '?'));
            $availableSql = $hasDates
                ? "GREATEST(0, e.stock - COALESCE((
                    SELECT SUM(i.quantity)
                    FROM rental_request_items i
                    JOIN rental_requests r ON r.id = i.request_id
                    WHERE i.equipment_id = e.id
                      AND r.status = 'Approved'
                      AND r.start_date <= ?
                      AND r.end_date >= ?
                ), 0))"
                : 'e.stock';
            $s = $this->db->prepare(
                "SELECT e.id, e.name, e.category, e.price_min AS price, e.image,
                        $availableSql AS available
                 FROM equipment e
                 WHERE e.id IN ($placeholders)"
            );
            $s->execute(array_merge($hasDates ? [$to, $from] : [], array_keys($quantities)));
            $rows = [];
            foreach ($s->fetchAll() as $row) {
                $rows[(int) $row['id']] = $row;
            }

            foreach ($quantities as $id => $quantity) {
                if (!isset($rows[$id])) {
                    $this->remove($id);
                    continue;
                }

                $row = $rows[$id];
                $available = (int) $row['available'];
                $subtotal = (float) $row['price'] * $quantity * $days;
                $status = !$hasDates ? 'nodates' : ($available < 1 ? 'out' : ($quantity > $available ? 'low' : 'ok'));
                if ($status !== 'ok') {
                    $canProceed = false;
                }

                $total += $subtotal;
                $totalQuantity += $quantity;
                $image = preg_match('/^[\w.\- ]+$/', (string) $row['image']) ? $row['image'] : 'placeholder.svg';
                $items[] = [
                    'id' => $id,
                    'name' => $row['name'],
                    'category' => $row['category'],
                    'price' => (float) $row['price'],
                    'image' => $image,
                    'qty' => $quantity,
                    'subtotal' => $subtotal,
                    'available' => $available,
                    'max' => $hasDates ? $available : 9999,
                    'status' => $status,
                ];
            }
        }

        return [
            'items' => $items,
            'count' => count($items),
            'totalQty' => $totalQuantity,
            'days' => $days,
            'hasDates' => $hasDates,
            'from' => $hasDates ? $from : '',
            'to' => $hasDates ? $to : '',
            'total' => $total,
            'canProceed' => $canProceed && (bool) $items,
        ];
    }
}
