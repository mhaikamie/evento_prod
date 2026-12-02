<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/RentalList.php';

$customerId = current_customer_id();
$list = new RentalList(db(), $customerId);
if ($customerId) {
    $list->mergeSession();
}

$flash = $_SESSION['rl_flash'] ?? '';
unset($_SESSION['rl_flash']);
$from = $_SESSION['rental_dates']['from'] ?? '';
$to = $_SESSION['rental_dates']['to'] ?? '';
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
$wantsJson = is_string($accept) && strpos($accept, 'application/json') !== false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = is_string($_POST['op'] ?? null) ? $_POST['op'] : '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $id = $id === false || $id === null ? 0 : $id;
    $ok = true;
    $message = '';

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $ok = false;
        $message = 'Your session expired. Please refresh the page.';
    } elseif ($operation === 'dates') {
        $newFrom = $_POST['from'] ?? '';
        $newTo = $_POST['to'] ?? '';
        if (is_string($newFrom) && is_string($newTo) && RentalList::validDates($newFrom, $newTo)) {
            $_SESSION['rental_dates'] = ['from' => $newFrom, 'to' => $newTo];
            $from = $newFrom;
            $to = $newTo;
        } else {
            $ok = false;
            $message = 'Choose a start date from today onward and a return date on or after it.';
        }
    } elseif (in_array($operation, ['inc', 'dec', 'set'], true)) {
        $current = $list->quantities()[$id] ?? 0;
        $postedQuantity = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);
        $quantity = $operation === 'inc'
            ? $current + 1
            : ($operation === 'dec' ? max(1, $current - 1) : ($postedQuantity === false || $postedQuantity === null ? 0 : $postedQuantity));
        [$ok, $message] = $list->setQuantity($id, $quantity, $from, $to);
    } elseif ($operation === 'remove') {
        $list->remove($id);
        $message = 'Item removed from your rental list.';
    } elseif ($operation === 'proceed') {
        if (!$customerId) {
            header('Location: login.php?next=rental_list.php');
            exit;
        }
        if ($list->state($from, $to)['canProceed']) {
            header('Location: rental_request.php');
            exit;
        }
        $ok = false;
        $message = 'Please choose valid dates and make sure every item is available before continuing.';
    } else {
        $ok = false;
        $message = 'That rental-list action is not available.';
    }

    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message] + $list->state($from, $to));
        exit;
    }
    $_SESSION['rl_flash'] = $message;
    header('Location: rental_list.php');
    exit;
}

$state = $list->state($from, $to);
$labels = [
    'ok' => 'Available',
    'low' => 'Not enough stock',
    'out' => 'Unavailable for these dates',
    'nodates' => 'Select dates to check',
];
$title = 'Rental List';
$extraCss = 'rental_list.css';
$extraJs = 'rental_list.js';
require __DIR__ . '/includes/header.php';
?>
<main class="rl">
  <section class="rl-head wrap">
    <p class="rl-label">My Rental List</p>
    <h1>Your Selected Equipment</h1>
    <p>Review your selected equipment and prepare your rental request.</p>
  </section>

  <div class="wrap">
  <p class="rl-note <?= $flash ? '' : 'hide' ?>" id="rl-msg" role="status" aria-live="polite"><?=h($flash)?></p>
  <?php if (!$state['count']): ?>
    <section class="rl-empty">
      <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
      <h2>Your Rental List is Empty</h2>
      <p>You haven’t added any equipment yet. Explore our collection and find everything you need for your next event.</p>
      <a class="btn dark" href="catalog.php">Browse Equipment</a>
    </section>
  <?php else: ?>
    <div class="rl-grid" data-csrf="<?=h(csrf())?>">
      <section class="rl-items" aria-label="Selected equipment">
        <?php foreach ($state['items'] as $item): ?>
        <?php $imagePath = $item['image'] === 'placeholder.svg' ? 'images/placeholder.svg' : 'equipment_pics/' . $item['image']; ?>
        <article class="rl-item" data-id="<?=(int) $item['id']?>">
          <div class="rl-img" style="--img:url('<?=h($imagePath)?>')" role="img" aria-label="<?=h($item['name'])?>"></div>
          <div class="rl-info">
            <h3><?=h($item['name'])?></h3>
            <span class="rl-cat"><?=h($item['category'])?></span>
            <span class="rl-unit"><?=peso($item['price'])?> per unit / day</span>
            <span class="rl-status <?=h($item['status'])?>">
              <?=h($labels[$item['status']])?><?=$item['status'] === 'low' ? ' (' . (int) $item['available'] . ' left)' : ''?>
            </span>
          </div>
          <form class="rl-qty js-live" method="post" action="rental_list.php">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="id" value="<?=(int) $item['id']?>">
            <button name="op" value="dec" aria-label="Decrease quantity <?=h($item['name'])?>" <?=(int) $item['qty'] <= 1 ? 'disabled' : ''?>>−</button>
            <input type="number" name="qty" value="<?=(int) $item['qty']?>" min="1" max="<?=max((int) $item['max'], (int) $item['qty'])?>" aria-label="Quantity for <?=h($item['name'])?>">
            <button name="op" value="inc" aria-label="Increase quantity <?=h($item['name'])?>" <?=(int) $item['qty'] >= (int) $item['max'] ? 'disabled' : ''?>>+</button>
            <button class="rl-set" name="op" value="set">Update</button>
          </form>
          <div class="rl-sub"><small>Subtotal</small><strong><?=peso($item['subtotal'])?></strong></div>
          <form class="js-live" method="post" action="rental_list.php">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <input type="hidden" name="id" value="<?=(int) $item['id']?>">
            <button class="rl-remove" name="op" value="remove" data-name="<?=h($item['name'])?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i><span>Remove</span></button>
          </form>
        </article>
        <?php endforeach; ?>
      </section>

      <aside class="rl-sum" aria-labelledby="rl-sum-h">
        <h2 id="rl-sum-h">Rental Summary</h2>
        <form class="rl-dates js-live" method="post" action="rental_list.php">
          <input type="hidden" name="csrf" value="<?=h(csrf())?>">
          <input type="hidden" name="op" value="dates">
          <label>Rental start date<input type="date" name="from" min="<?=date('Y-m-d')?>" value="<?=h($state['from'])?>" required></label>
          <label>Rental return date<input type="date" name="to" min="<?=date('Y-m-d')?>" value="<?=h($state['to'])?>" required></label>
          <button class="btn ghost" type="submit">Update dates</button>
        </form>
        <dl>
          <div><dt>Selected items</dt><dd id="s-count"><?=(int) $state['count']?></dd></div>
          <div><dt>Total quantity</dt><dd id="s-qty"><?=(int) $state['totalQty']?></dd></div>
          <div><dt>Rental days</dt><dd id="s-days"><?=$state['hasDates'] ? (int) $state['days'] : '–'?></dd></div>
          <div class="tot"><dt>Estimated rental cost</dt><dd id="s-total"><?=peso($state['total'])?></dd></div>
        </dl>
        <p class="rl-hint">Estimate only. Stock is not reserved until your request is approved.</p>
        <form method="post" action="rental_list.php">
          <input type="hidden" name="csrf" value="<?=h(csrf())?>">
          <input type="hidden" name="op" value="proceed">
          <button class="btn dark wide" id="s-go" <?= $state['canProceed'] ? '' : 'disabled' ?>>Proceed to Rental Request</button>
        </form>
        <p class="rl-hint" id="s-why" <?= $state['canProceed'] ? 'hidden' : '' ?>>Choose valid dates and make sure every item is available to continue.</p>
        <a class="btn ghost wide" href="catalog.php">Continue Shopping</a>
      </aside>
    </div>
    <dialog id="rl-confirm" aria-labelledby="rl-c-h">
      <form method="dialog">
        <h3 id="rl-c-h">Remove this item?</h3>
        <p id="rl-c-p"></p>
        <div class="rl-c-btns">
          <button class="btn ghost" value="cancel">Keep it</button>
          <button class="btn dark" value="yes">Remove</button>
        </div>
      </form>
    </dialog>
  <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
