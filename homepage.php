<?php

$title = 'Home';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/RentalList.php';

// Dates drive availability. Defaults: tomorrow for one day.
$requestedFrom = $_GET['from'] ?? null;
$requestedTo = $_GET['to'] ?? null;
$from = is_string($requestedFrom) ? $requestedFrom : date('Y-m-d', strtotime('+1 day'));
$to = is_string($requestedTo) ? $requestedTo : $from;

if (!valid_dates($from, $to)) {
    $from = date('Y-m-d', strtotime('+1 day'));
    $to = $from;
    $dateErr = isset($_GET['from']);
}

// Add to Rental List (POST, CSRF-checked, quantity capped by live availability)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {

    $f = is_string($_POST['from'] ?? null) ? $_POST['from'] : '';
    $t = is_string($_POST['to'] ?? null) ? $_POST['to'] : '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $id = $id === false || $id === null ? 0 : $id;
    $q = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);
    $q = $q === false || $q === null ? 0 : $q;
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $isAjax = is_string($requestedWith) && strtolower($requestedWith) === 'xmlhttprequest';
    $success = false;
    $message = '';
    $customerId = current_customer_id();
    $list = new RentalList(db(), $customerId);
    $available = 0;
    $current = 0;

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $message = 'Session expired. Please try again.';
    } elseif (!valid_dates($f, $t) || $id < 1 || $q < 1) {
        $message = 'Choose valid rental dates and a quantity of at least 1.';
    } else {
        $current = $list->quantities()[$id] ?? 0;
        $available = available_for($id, $f, $t);

        if ($current + $q > $available) {
            $message = "Only $available available for those dates" . ($current ? " ($current already in your list)" : '') . '.';
        } else {
            $list->add($id, $q);
            $current += $q;
            $_SESSION['rental_dates'] = ['from' => $f, 'to' => $t];
            $success = true;
            $message = 'Added to your rental list.';
        }
    }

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

    $_SESSION['flash'] = $success ? ['ok', $message] : ['err', $message];

    $postCategory = is_string($_POST['category'] ?? null) ? $_POST['category'] : '';
    header('Location: homepage.php?from=' . urlencode($f ?: $from) . '&to=' . urlencode($t ?: $to) . '&category=' . urlencode($postCategory) . '#featured');
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$catNames = [
    'Sound System & Audio',
    'Tables & Chairs',
    'Lighting & Stage',
    'Tents & Decorations'
];

$requestedCategory = $_GET['category'] ?? '';
$cat = is_string($requestedCategory) && in_array($requestedCategory, $catNames, true) ? $requestedCategory : '';   // matches equipment.category

$items = $cat
    ? equipment_by_category($cat, $from, $to, 8)
    : equipment_with_availability(['PA Speaker', 'Wireless Microphone', 'Folding Table', 'Monoblock Chair'], $from, $to);
$listQuantities = (new RentalList(db(), current_customer_id()))->quantities();

$cats = [
    ['Sound System & Audio', '../equipment_pics/sound system and  audio 1.jpg', 'sound system and audio 1 '],
    ['Tables & Chairs', '../equipment_pics/tables and chairs 1 .jpg', 'tables and chairs 1'],
    ['Lighting & Stage', '../equipment_pics/lighting and stage 1.jpg', 'lighting and stage 1'],
    ['Tents & Decorations', '../equipment_pics/tents and decorations1 .jpg', 'tents and decorations1']
];

$ico = [
    'fa-solid fa-calendar-check',
    'fa-solid fa-star',
    'fa-hand-pointer',
    'fa-solid fa-file-invoice-dollar'
];

require __DIR__ . '/includes/header.php';

?>

<main>

    <!-- ================= HERO SECTION ================= -->

    <section class="hero hero-video">

        <video
            class="hero-bg-video"
            autoplay
            muted
            loop
            playsinline
            preload="auto"
            aria-hidden="true"
        >
            <source src="logopics/evento%20homepage%20vid%20.mp4" type="video/mp4">
        </video>

        <div class="wrap hero-in">

            <p class="eyebrow">EVENTO - Event Rental Equipment</p>

            <h1>Your Event,<br><em>Our Equipment.</em></h1>

            <p class="lead">Quality event equipment for every celebration, gathering, and special occasion.</p>

            <div class="cta">

                <a class="btn acc" href="catalog.php">Explore Equipment</a>

                <a class="btn ghost-w" href="about.php">Discover Evento</a>

            </div>

        </div>

    </section>

    <!-- ================= PERKS SECTION ================= -->

    <section class="perks">

        <div class="wrap">

            <div class="perks-in">

                <?php foreach ([
                    ['fa-truck-fast', 'Free delivery', 'On orders over ₱5,000'],
                    ['fa-calendar-days', 'Flexible terms', 'Rent monthly, extend anytime'],
                    ['fa-circle-check', 'Quality checked', 'Cleaned before every rental'],
                    ['fa-rotate-left', 'Easy returns', 'We pick it up for you']
                ] as [$i, $t, $s]): ?>

                    <div class="perk">

                        <span class="ic">
                            <i class="fa-solid <?=$i?>" aria-hidden="true"></i>
                        </span>

                        <div>
                            <b><?=$t?></b>
                            <span><?=$s?></span>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

    <!-- ================= CATEGORIES SECTION ================= -->

    <section class="sec">

        <div class="wrap">

            <header class="sec-h categories-intro">

                <h2>Find what your event needs</h2>

                <p>Explore our collection of event essentials, carefully organized to make finding the right equipment easier.</p>

            </header>

            <div class="cats">

                <?php foreach ($cats as [$n, $img, $alt]): ?>

                    <a
                        class="cat has-photo reveal"
                        href="catalog.php?category=<?=urlencode($n)?>"
                    >

                        <img class="cat-img" src="images/<?=h($img)?>" alt="<?=h($alt)?>">

                        <span><?=h($n)?></span>

                        <small>
                            View equipment
                            <i class="fa-solid fa-arrow-right"></i>
                        </small>

                    </a>

                <?php endforeach; ?>

            </div>

            <p class="center">
                <a class="btn dark" href="catalog.php">View All Categories</a>
            </p>

        </div>

    </section>

    <!-- ================= FEATURED EQUIPMENT SECTION ================= -->

    <section class="sec alt" id="featured">

        <div class="wrap">

            <header class="sec-h">

                <h2>Essentials for every occasion</h2>

                <p>Discover our selection of event equipment available for your next celebration.</p>

            </header>

            <nav class="filters" aria-label="Filter equipment by category">

                <?php foreach (array_merge(['' => 'All'], array_combine($catNames, $catNames)) as $k => $n): ?>

                    <a
                        class="chipf <?=$cat === $k ? 'on' : ''?>"
                        href="homepage.php?<?=h(http_build_query(['category' => $k, 'from' => $from, 'to' => $to]))?>#featured"
                        <?=$cat === $k ? 'aria-current="true"' : ''?>
                    >
                        <?=h($n)?>
                    </a>

                <?php endforeach; ?>

            </nav>

            <!-- RENTAL DATE FILTER -->

            <form class="dates" method="get" action="homepage.php#featured">

                <input type="hidden" name="category" value="<?=h($cat)?>">

                <label>
                    Rental from
                    <input
                        type="date"
                        name="from"
                        min="<?=date('Y-m-d')?>"
                        value="<?=h($from)?>"
                        required
                    >
                </label>

                <label>
                    Rental to
                    <input
                        type="date"
                        name="to"
                        min="<?=date('Y-m-d')?>"
                        value="<?=h($to)?>"
                        required
                    >
                </label>

                <button class="btn dark">
                    <i class="fa-regular fa-calendar-check"></i>
                    Check availability
                </button>

            </form>

            <?php if (!empty($dateErr)): ?>

                <p class="note err" role="alert">Those dates are not valid. Showing tomorrow instead.</p>

            <?php endif; ?>

            <?php if ($flash): ?>

                <p class="note <?=$flash[0]?>" role="status">
                    <?=h($flash[1])?>
                    <?=$flash[0] == 'ok' ? '<a href="rental_list.php">View rental list</a>' : ''?>
                </p>

            <?php endif; ?>

            <p id="catalog-feedback" class="note" role="status" hidden></p>

            <?php if ($items === null): ?>

                <p class="note err">Equipment cannot be loaded right now. Check the database connection in includes/data.php.</p>

            <?php elseif (!$items): ?>

                <p class="note">
                    <?=$cat ? 'No equipment in this category yet.' : 'No featured equipment found. Add PA Speaker, Wireless Microphone, Folding Table and Monoblock Chair to the equipment table.'?>
                </p>

            <?php else: ?>

                <div class="prods">

                    <?php foreach ($items as $e): ?>

                        <?php
                        $av = (int) $e['available'];
                        $currentQty = (int) ($listQuantities[$e['id']] ?? 0);
                        $remaining = max(0, $av - $currentQty);
                        $image = $e['image'] ?: 'product-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($e['name'])), '-') . '.svg';
                        if (strpos($image, '/') === false) {
                            $image = 'images/' . $image;
                        }
                        ?>

                        <article class="prod featured-card reveal">

                            <a
                                class="ph featured-image-container"
                                href="catalog.php?id=<?=(int) $e['id']?>"
                                aria-label="<?=h($e['name'])?>"
                            >
                                <img
                                    class="featured-image"
                                    src="<?=h($image)?>"
                                    alt="<?=h($e['alt'])?>"
                                >
                            </a>

                            <div class="pb">

                                <h3><?=h($e['name'])?></h3>

                                <div class="row">

                                    <span class="price"><?=price_label($e)?></span>

                                    <span class="stock <?=$remaining ? 'in' : 'out'?>" data-stock>
                                        <?=$remaining ? "$remaining available" : ($av ? 'No additional units available' : 'Unavailable')?>
                                    </span>

                                </div>

                                <a class="btn ghost" href="catalog.php?id=<?=(int) $e['id']?>">View Details</a>

                                <?php if ($remaining): ?>

                                    <form method="post" class="add" data-cart-form>

                                        <input type="hidden" name="action" value="add">

                                        <input type="hidden" name="csrf" value="<?=csrf()?>">

                                        <input type="hidden" name="id" value="<?=(int) $e['id']?>">

                                        <input type="hidden" name="from" value="<?=h($from)?>">

                                        <input type="hidden" name="to" value="<?=h($to)?>">

                                        <input type="hidden" name="category" value="<?=h($cat)?>">

                                        <input
                                            type="number"
                                            name="qty"
                                            value="1"
                                            min="1"
                                            max="<?=$remaining?>"
                                            aria-label="Quantity for <?=h($e['name'])?>"
                                        >

                                        <button class="btn dark">
                                            <i class="fa-solid fa-cart-plus"></i>
                                            <span class="submit-label">Add to Rental List</span>
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <button class="btn dark" disabled><?=$av ? 'No additional quantity available' : 'Not available for these dates'?></button>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <p class="center">
                <a class="btn dark" href="catalog.php">Explore All Equipment</a>
            </p>

        </div>

    </section>

    <!-- ================= HOW IT WORKS SECTION ================= -->

    <section class="sec">

        <div class="wrap">

            <header class="sec-h">

                <h2>A simple way to rent</h2>

                <p>Renting event equipment has never been easier.</p>

            </header>

            <div class="steps">

                <?php foreach ([
                    ['Browse', 'Explore our collection and choose the equipment you need.'],
                    ['Select', 'Add your preferred equipment and specify the quantities.'],
                    ['Request', 'Choose your rental dates and submit your rental request.'],
                    ['Enjoy', 'Wait for approval and prepare for your upcoming event.']
                ] as $i => [$a, $b]): ?>

                    <div class="step reveal">

                        <span class="num">0<?=$i + 1?></span>

                        <h3><?=$a?></h3>

                        <p><?=$b?></p>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

    <!-- ================= WHY CHOOSE EVENTO SECTION ================= -->

    <section class="sec alt">

        <div class="wrap">

            <header class="sec-h">

                <h2>Why choose Evento?</h2>

                <p>Making equipment rental easier, more organized, and more convenient.</p>

            </header>

            <div class="why">

                <?php foreach ([
                    ['Availability checking', 'Check equipment availability based on your selected rental dates.'],
                    ['Quality equipment', 'Explore an organized collection of event equipment and inventory.'],
                    ['Easy reservations', 'Submit rental requests conveniently through the website.'],
                    ['Payment tracking', 'View payment records and rental history through your customer account.']
                ] as $i => [$a, $b]): ?>

                    <div class="w reveal">

                        <div class="why-icon">
                            <i class="fa-solid <?=$ico[$i]?>" aria-hidden="true"></i>
                            <span class="num s">0<?=$i + 1?></span>
                        </div>

                        <h3><?=$a?></h3>

                        <p><?=$b?></p>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

</main>

<?php

require __DIR__ . '/includes/footer.php';

?>
