<?php

$title = 'About Us';
$extraCss = 'about.css';
$extraJs = 'about.js';

require_once __DIR__ . '/includes/header.php';

$cats = [
    ['Sound System & Audio Equipment', 'Sound System & Audio', 'equipment_pics/sound system and  audio 1.jpg', 'Sound system and audio equipment'],
    ['Tables & Chairs', 'Tables & Chairs', 'equipment_pics/tables and chairs 1 .jpg', 'Tables and chairs'],
    ['Lighting & Stage Equipment', 'Lighting & Stage', 'equipment_pics/lighting and stage 1.jpg', 'Lighting and stage equipment'],
    ['Tents & Decorations', 'Tents & Decorations', 'equipment_pics/tents and decorations1 .jpg', 'Event tents and decorations'],
];

$steps = [
    ['01', 'Browse', 'Explore our collection of event equipment.', 'fa-magnifying-glass'],
    ['02', 'Select', 'Choose the equipment that suits your event needs.', 'fa-hand-pointer'],
    ['03', 'Reserve', 'Submit your rental request and preferred event details.', 'fa-calendar-check'],
    ['04', 'Confirm', 'Wait for your rental request to be reviewed and confirmed.', 'fa-circle-check'],
];

?>
<main id="about-top">
    <section class="ab-hero" aria-labelledby="ab-h1">
        <div class="wrap ab-hero-in">
            <p class="ab-label">About Evento</p>
            <h1 id="ab-h1">Making Every Event Special</h1>
            <p class="ab-lead">Evento is an online event equipment rental platform that connects customers with essential event supplies through a convenient and organized reservation experience.</p>
            <a class="ab-link" href="#story">Discover our story <i class="fa-solid fa-arrow-down" aria-hidden="true"></i></a>
        </div>
        <video
            class="ab-hero-video"
            autoplay
            muted
            loop
            playsinline
            preload="auto"
            aria-hidden="true"
        >
            <source src="logopics/evento%20homepage%20vid%20.mp4" type="video/mp4">
        </video>
    </section>

    <section class="ab-sec" id="story" aria-labelledby="ab-b">
        <div class="wrap ab-two">
            <div class="rv">
                <p class="ab-label">Our story</p>
                <h2 id="ab-b">A Better Way to Prepare for Every Occasion</h2>
                <p>Evento is an event equipment rental platform that helps customers discover and reserve the equipment they need for different occasions. From intimate gatherings to grand celebrations, our platform makes event preparation more organized and convenient.</p>
            </div>
            <figure class="ab-fig rv">
                <img src="logopics/our story evento.png" alt="our story evento" loading="lazy" width="800" height="600">
            </figure>
        </div>
    </section>

    <section class="ab-sec" aria-labelledby="ab-c">
        <div class="wrap">
            <div class="ab-panel rv">
                <span class="ab-rule" aria-hidden="true"></span>
                <h2 id="ab-c">Our Purpose</h2>
                <p>Our purpose is to make renting event equipment easier by helping customers find the equipment they need, check if it is available, and send rental requests all in one place.</p>
                <p>We aim to make event preparation more convenient, efficient, and stress-free.</p>
            </div>
        </div>
    </section>

    <section class="ab-sec" aria-labelledby="ab-d">
        <div class="wrap">
            <div class="rv">
                <p class="ab-label">What we offer</p>
                <h2 id="ab-d">Everything for Your Event</h2>
                <p>Discover the essentials that help bring your event vision to life.</p>
            </div>
            <div class="ab-cards">
                <?php foreach ($cats as $category): ?>
                    <a class="cat has-photo rv" href="catalog.php?category=<?= urlencode($category[1]) ?>">
                        <img class="cat-img" src="<?= h($category[2]) ?>" alt="<?= h($category[3]) ?>" loading="lazy">
                        <span><?= h($category[0]) ?></span>
                        <small>View equipment <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="ab-sec" aria-labelledby="ab-e">
        <div class="wrap">
            <div class="rv">
                <p class="ab-label">How Evento works</p>
                <h2 id="ab-e">A Simple Way to Rent</h2>
            </div>
            <ol class="ab-steps">
                <?php foreach ($steps as $step): ?>
                    <li class="rv">
                        <span class="ab-num"><?= h($step[0]) ?></span>
                        <i class="fa-solid <?= h($step[3]) ?>" aria-hidden="true"></i>
                        <h3><?= h($step[1]) ?></h3>
                        <p><?= h($step[2]) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>

    <section class="ab-sec ab-commit" aria-labelledby="ab-f">
        <div class="wrap rv">
            <p class="ab-label">Our commitment</p>
            <h2 id="ab-f">Making Events Easiert</h2>
            <p>At Evento, we are committed to providing a convenient and organized rental experience through a simple and accessible platform.</p>
            <p>We believe every event deserves thoughtful preparation and the right essentials to make it memorable.</p>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
