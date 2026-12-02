
<footer class="foot">
    <div class="wrap grid4">

        <div>
            <a class="logo" href="homepage.php" aria-label="Evento home">
                <img src="logopics/white evento_logo-removebg .png" alt="White Evento Logo" width="150" height="40">
            </a>

            <p><b>EVENTO</b><br>Your trusted platform for event equipment rentals.</p>
        </div>

        <div>
            <h4>Equipment</h4>

            <?php foreach (['Sound System & Audio', 'Tables & Chairs', 'Lighting & Stage', 'Tents & Decorations'] as $category): ?>
                <a href="catalog.php?category=<?= urlencode($category) ?>">
                    <?= h($category) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div>
            <h4>Contact</h4>

            <a href="mailto:<?= h(EVENTO_EMAIL) ?>">
                <i class="fa-solid fa-envelope"></i>
                <?= h(EVENTO_EMAIL) ?>
            </a>

            <a href="tel:+639123456789">
                <i class="fa-solid fa-phone"></i>
                <?= h(EVENTO_PHONE) ?>
            </a>

            <span>
                <i class="fa-solid fa-location-dot"></i>
                <?= h(EVENTO_ADDR) ?>
            </span>

            <?php if (EVENTO_FB !== ''): ?>
                <a href="https://www.facebook.com/<?= rawurlencode(EVENTO_FB) ?>" target="_blank" rel="noopener">
                    <i class="fa-brands fa-facebook-f"></i>
                    <?= h(EVENTO_FB) ?>
                </a>
            <?php endif; ?>

            <?php if (EVENTO_IG !== ''): ?>
                <a href="https://www.instagram.com/<?= rawurlencode(EVENTO_IG) ?>" target="_blank" rel="noopener">
                    <i class="fa-brands fa-instagram"></i>
                    <?= h(EVENTO_IG) ?>
                </a>
            <?php endif; ?>
        </div>

    </div>

    <div class="wrap copy">
        © <?= date('Y') ?> Evento. All rights reserved.
    </div>
</footer>

<script src="evento.js?v=<?= filemtime(__DIR__ . '/../evento.js') ?>"></script>
<?php if (!empty($extraJs)): ?>
    <script src="<?= h($extraJs) ?>?v=<?= filemtime(__DIR__ . '/../' . $extraJs) ?>"></script>
<?php endif; ?>
</body>
</html>
