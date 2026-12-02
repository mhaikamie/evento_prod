<?php
require_once __DIR__ . '/data.php';

$page = basename($_SERVER['PHP_SELF']);
$title = $title ?? 'Evento';

$links = [
    'homepage.php' => 'Home',
    'about.php' => 'About Us',
    'catalog.php' => 'Equipment',
    'contact.php' => 'Contact Us',
    'rental_list.php' => 'Rental List'
];

$count = rental_list_count();
$in = current_customer_id() !== null;
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= h($title) ?> · Evento Event Rental Equipment</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        crossorigin="anonymous"
        referrerpolicy="no-referrer"
    >

    <link rel="stylesheet" href="evento.css?v=<?= filemtime(__DIR__ . '/../evento.css') ?>">
    <?php if (!empty($extraCss)): ?>
        <link rel="stylesheet" href="<?= h($extraCss) ?>?v=<?= filemtime(__DIR__ . '/../' . $extraCss) ?>">
    <?php endif; ?>
</head>

<body>

    <header class="nav-wrap">
        <nav class="nav" aria-label="Main">

            <a class="logo" href="homepage.php" aria-label="Evento home">
                <img src="logopics/black evento_logo-removebg .png" alt="Black Evento Logo" width="150" height="40">
            </a>

            <button
                class="burger"
                aria-expanded="false"
                aria-controls="menu"
                aria-label="Menu"
            >
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>

            <ul id="menu">
                <?php foreach ($links as $f => $n): ?>
                    <li>
                        <a
                            href="<?= $f ?>"
                            class="<?= $page == $f ? 'on' : '' ?>"
                            <?= $page == $f ? 'aria-current="page"' : '' ?>
                        >
                            <?= $f == 'rental_list.php' ? '<i class="fa-solid fa-basket-shopping"></i>' : '' ?>
                            <?= $n ?>
                            <?php if ($f == 'rental_list.php'): ?>
                                <b class="count" data-cart-count aria-label="<?= (int)$count ?> items in rental list" <?= $count ? '' : 'hidden' ?>><?= (int)$count ?></b>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <li class="auth">
                    <?php if ($in): ?>
                        <a class="btn dark" href="account.php">
                            <i class="fa-regular fa-user"></i>
                            My Account
                        </a>
                    <?php else: ?>
                        <a class="btn dark" href="login.php">
                            <i class="fa-regular fa-user"></i>
                            Login / Sign Up
                        </a>
                    <?php endif; ?>
                </li>
            </ul>

        </nav>
    </header>
