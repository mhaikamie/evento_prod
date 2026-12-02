
<?php

$title = 'Equipment';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/RentalList.php';

$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$from = $_SESSION['rental_dates']['from'] ?? '';
$to = $_SESSION['rental_dates']['to'] ?? '';

$items = $category
    ? equipment_by_category($category, $from, $to)
    : equipment_with_availability([], $from, $to);

$selectedId = (int) ($_GET['id'] ?? 0);
$selected = null;

foreach ($items as $item) {
    if ($item['id'] === $selectedId) {
        $selected = $item;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $id = $id === false || $id === null ? 0 : $id;
    $quantity = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);
    $quantity = $quantity === false || $quantity === null ? 0 : $quantity;
    $customerId = current_customer_id();
    $list = new RentalList(db(), $customerId);
    $from = $_SESSION['rental_dates']['from'] ?? '';
    $to = $_SESSION['rental_dates']['to'] ?? '';
    $current = $list->quantities()[$id] ?? 0;
    $available = $id > 0
        ? (RentalList::validDates($from, $to) ? $list->available($id, $from, $to) : available_for($id))
        : 0;
    $validCsrf = csrf_valid($_POST['csrf'] ?? null);
    $success = $validCsrf && $id > 0 && $quantity > 0 && $current + $quantity <= $available;

    if ($success) {
        $list->add($id, $quantity);
        $current += $quantity;
    }

    $message = $success
        ? 'Added to your rental list.'
        : ($validCsrf ? 'That quantity is no longer available.' : 'Your session expired. Please refresh the page.');
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $isAjax = is_string($requestedWith) && strtolower($requestedWith) === 'xmlhttprequest';

    if ($isAjax) {
        if (!$success) {
            http_response_code(409);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'cart_count' => rental_list_count(),
            'item_quantity' => $current,
            'remaining' => max(0, $available - $current),
        ]);
        exit;
    }

    if ($success) {
        $_SESSION['catalog_message'] = $message;
    } else {
        $_SESSION['catalog_error'] = $message;
    }

    header('Location: catalog.php' . ($category ? '?category=' . urlencode($category) : ''));
    exit;
}

$message = $_SESSION['catalog_message'] ?? '';
$error = $_SESSION['catalog_error'] ?? '';

unset($_SESSION['catalog_message'], $_SESSION['catalog_error']);
$rentalList = new RentalList(db(), current_customer_id());
$rentalQuantities = $rentalList->quantities();

require 'includes/header.php';

?>

<main>
    <section class="sec">
        <div class="wrap">

            <header class="sec-h">
                <h2>Equipment Catalog</h2>
                <p>Browse available event equipment and add your selections to your rental list.</p>
            </header>

            <p class="note" id="catalog-feedback" role="status" aria-live="polite" hidden></p>

            <?php if ($message): ?>
                <p class="note ok" role="status">
                    <?= h($message) ?>
                    <a href="rental_list.php">View rental list</a>
                </p>
            <?php endif; ?>

            <?php if ($error): ?>
                <p class="note err" role="alert">
                    <?= h($error) ?>
                </p>
            <?php endif; ?>

            <?php if ($category): ?>
                <p class="center">
                    <a class="chipf" href="catalog.php">Show all equipment</a>
                </p>
            <?php endif; ?>

            <div class="prods">

                <?php foreach ($items as $item): ?>

                    <?php
                    $currentQuantity = (int) ($rentalQuantities[$item['id']] ?? 0);
                    $remaining = max(0, (int) $item['available'] - $currentQuantity);
                    ?>

                    <article class="prod reveal" id="item-<?= (int)$item['id'] ?>">

                        <div class="ph" style="--img:url('<?= h($item['image']) ?>')"></div>

                        <div class="pb">

                            <h3><?= h($item['name']) ?></h3>

                            <div class="row">
                                <span class="price">
                                    <?= price_label($item) ?>
                                </span>

                                <span class="stock <?= $remaining ? 'in' : 'out' ?>" data-stock>
                                    <?= $remaining ?> available
                                </span>
                            </div>

                            <form method="post" class="add" data-cart-form>

                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int)$item['id'] ?>"
                                >

                                <div class="qty-control" data-qty-control>
                                    <button
                                        type="button"
                                        class="qty-step"
                                        data-qty-step="-1"
                                        aria-label="Decrease quantity for <?= h($item['name']) ?>"
                                        <?= $remaining ? '' : 'disabled' ?>
                                    >-</button>
                                    <input
                                        type="number"
                                        name="qty"
                                        value="1"
                                        min="1"
                                        max="<?= max(1, $remaining) ?>"
                                        aria-label="Quantity for <?= h($item['name']) ?>"
                                        <?= $remaining ? '' : 'disabled' ?>
                                    >
                                    <button
                                        type="button"
                                        class="qty-step"
                                        data-qty-step="1"
                                        aria-label="Increase quantity for <?= h($item['name']) ?>"
                                        <?= $remaining > 1 ? '' : 'disabled' ?>
                                    >+</button>
                                </div>

                                <button class="btn dark" type="submit" <?= $remaining ? '' : 'disabled' ?>>
                                    <i class="fa-solid fa-cart-plus" aria-hidden="true"></i>
                                    <span class="submit-label">Add to Rental List</span>
                                </button>

                            </form>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </div>
    </section>
</main>

<?php require 'includes/footer.php'; ?>
