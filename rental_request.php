<?php
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/RentalList.php';

$customerId = current_customer_id();
if (!$customerId) {
    header('Location: login.php?next=rental_list.php');
    exit;
}

$list = new RentalList(db(), $customerId);
$list->mergeSession();
$from = $_SESSION['rental_dates']['from'] ?? '';
$to = $_SESSION['rental_dates']['to'] ?? '';
$submitted = ($_GET['submitted'] ?? '') === '1';
$state = $list->state($from, $to);
$error = '';

if (!$submitted && !$state['canProceed']) {
    header('Location: rental_list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please refresh the page.';
    } else {
        $state = $list->state($from, $to);
        if (!$state['canProceed']) {
            $error = 'Availability changed. Review your rental list before submitting.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $s = $pdo->prepare(
                "INSERT INTO rental_requests (customer_id, start_date, end_date, status)
                 VALUES (?, ?, ?, 'Pending')"
            );
            $s->execute([$customerId, $from, $to]);
            $requestId = (int) $pdo->lastInsertId();

            $itemInsert = $pdo->prepare(
                'INSERT INTO rental_request_items (request_id, equipment_id, quantity) VALUES (?, ?, ?)'
            );
            foreach ($state['items'] as $item) {
                $itemInsert->execute([$requestId, $item['id'], $item['qty']]);
            }

            $pdo->prepare('DELETE FROM rental_list_items WHERE customer_id = ?')->execute([$customerId]);
            $pdo->commit();
            $_SESSION['rental_dates'] = ['from' => $from, 'to' => $to];
            header('Location: rental_request.php?submitted=1');
            exit;
        }
    }
}

$title = 'Rental Request';
require __DIR__ . '/includes/header.php';
?>
<main>
  <section class="sec">
    <div class="wrap" style="max-width:760px">
      <header class="sec-h">
        <h2>Rental Request</h2>
        <p>Review your dates and equipment before sending your request.</p>
      </header>
      <?php if ($submitted): ?>
        <p class="note ok" role="status">Your rental request has been submitted and is waiting for approval.</p>
        <p class="center"><a class="btn dark" href="catalog.php">Continue browsing</a></p>
      <?php else: ?>
        <?php if ($error): ?><p class="note err" role="alert"><?=h($error)?></p><?php endif; ?>
        <p><strong>Rental dates:</strong> <?=h($from)?> to <?=h($to)?></p>
        <div class="prods">
          <?php foreach ($state['items'] as $item): ?>
            <article class="prod">
              <div class="pb">
                <h3><?=h($item['name'])?></h3>
                <p>Quantity: <strong><?=(int) $item['qty']?></strong></p>
                <p><?=peso($item['subtotal'])?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <p><strong>Estimated rental cost:</strong> <?=peso($state['total'])?></p>
        <p class="note">Submitting sends a pending request; it does not reserve stock. Availability changes when a request is approved.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?=h(csrf())?>">
          <button class="btn dark" type="submit">Submit rental request</button>
          <a class="btn ghost" href="rental_list.php">Back to rental list</a>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
