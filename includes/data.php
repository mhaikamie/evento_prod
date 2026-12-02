<?php
require_once __DIR__ . '/../database.php';

session_start();

if (!isset($_SESSION['rental_list']) || !is_array($_SESSION['rental_list'])) {
    $_SESSION['rental_list'] = [];
}

const EVENTO_EMAIL = 'evento@gmail.com';
const EVENTO_PHONE = '+639123456789';
const EVENTO_ADDR = 'Cebu City, Philippines';
const EVENTO_FB = 'EVENTO event rental equipment';
const EVENTO_IG = 'evento.ph';

function h($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid($token): bool {
    return is_string($token) && hash_equals(csrf(), $token);
}

function current_customer_id(): ?int {
    if (($_SESSION['auth_version'] ?? null) !== 1) {
        return null;
    }

    $id = filter_var($_SESSION['customer_id'] ?? null, FILTER_VALIDATE_INT);
    return $id !== false && $id !== null && $id > 0 ? $id : null;
}

function valid_dates(string $from, string $to): bool {
    $start = DateTime::createFromFormat('!Y-m-d', $from);
    $end = DateTime::createFromFormat('!Y-m-d', $to);
    return $start !== false
        && $end !== false
        && $start->format('Y-m-d') === $from
        && $end->format('Y-m-d') === $to
        && $from >= date('Y-m-d')
        && $to >= $from;
}

function all_equipment(): array {
    $rows = db()->query('SELECT id, name, category, price_min, price_max, stock, image FROM equipment ORDER BY id')->fetchAll();
    return array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'alt' => $row['name'],
            'category' => $row['category'],
            'type' => $row['category'],
            'style' => '',
            'color' => '',
            'min_price' => (float) $row['price_min'],
            'max_price' => (float) $row['price_max'],
            'available' => (int) $row['stock'],
            'image' => $row['image'] ? 'equipment_pics/' . $row['image'] : 'images/placeholder.svg',
        ];
    }, $rows);
}

function equipment_with_availability(array $names = [], string $from = '', string $to = ''): array {
    $items = all_equipment();
    if ($names) {
        $items = array_values(array_filter($items, fn($item) => in_array($item['name'], $names, true)));
    }
    foreach ($items as &$item) {
        $item['available'] = available_for((int) $item['id'], $from, $to);
    }
    unset($item);
    return $items;
}

function equipment_by_category(string $category, string $from = '', string $to = '', int $limit = 8): array {
    $items = array_values(array_filter(all_equipment(), fn($item) => $item['category'] === $category));
    $items = array_slice($items, 0, $limit);
    foreach ($items as &$item) {
        $item['available'] = available_for((int) $item['id'], $from, $to);
    }
    unset($item);
    return $items;
}

function available_for(int $id, string $from = '', string $to = ''): int {
    require_once __DIR__ . '/RentalList.php';
    $list = new RentalList(db(), null);
    if (RentalList::validDates($from, $to)) {
        return $list->available($id, $from, $to);
    }
    $s = db()->prepare('SELECT stock FROM equipment WHERE id = ?');
    $s->execute([$id]);
    return (int) $s->fetchColumn();
}

function price_label(array $item): string {
    return '₱' . number_format($item['min_price']) . '–₱' . number_format($item['max_price']);
}

function peso(float $amount): string {
    return '₱' . number_format($amount, 2);
}

function rental_list_count(): int {
    $customerId = current_customer_id();
    if (!$customerId) {
        return array_sum(array_map('intval', $_SESSION['rental_list'] ?? []));
    }

    $s = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM rental_list_items WHERE customer_id = ?');
    $s->execute([$customerId]);
    return (int) $s->fetchColumn();
}