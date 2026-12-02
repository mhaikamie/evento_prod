
<?php

$title = 'My Account';

require_once __DIR__ . '/includes/data.php';

if (($_GET['action'] ?? '') === 'logout') {

    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['auth_version']);

    header('Location: homepage.php');
    exit;
}

if (current_customer_id() === null) {

    header('Location: login.php');
    exit;
}

require 'includes/header.php';

?>

<main>
    <section class="sec">
        <div class="wrap" style="max-width:760px">

            <header class="sec-h">
                <h2>Welcome, <?= h($_SESSION['customer_name']) ?></h2>
                <p>Your Evento account overview.</p>
            </header>

            <div class="why">

                <a class="w" href="catalog.php">
                    <i class="fa-solid fa-chair"></i>
                    <h3>Browse Equipment</h3>
                    <p>Explore and add equipment to your rental list.</p>
                </a>

                <a class="w" href="rental_list.php">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <h3>Rental List</h3>
                    <p>View your selected equipment and quantities.</p>
                </a>

                <a class="w" href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <h3>Log Out</h3>
                    <p>End this account session securely.</p>
                </a>

            </div>

        </div>
    </section>
</main>

<?php require 'includes/footer.php'; ?>
