<?php

$title = 'Contact Us';
$extraCss = 'contact.css';
$extraJs = 'contact.js';

require_once __DIR__ . '/includes/data.php';

$fields = ['name', 'email', 'phone', 'subject', 'message'];
$values = array_fill_keys($fields, '');
$errors = [];
$sent = false;
$length = function ($value) {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $input = $_POST[$field] ?? '';
        $values[$field] = is_string($input) ? trim($input) : '';
    }

    $nameLength = $length($values['name']);
    if ($nameLength < 2 || $nameLength > 80) {
        $errors['name'] = 'Please enter your full name (2 to 80 characters).';
    }

    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($values['phone'] !== '' && !preg_match('/^[0-9+()\-\s]{7,20}$/', $values['phone'])) {
        $errors['phone'] = 'Use 7 to 20 digits, spaces, + or -.';
    }

    $subjectLength = $length($values['subject']);
    if ($subjectLength < 3 || $subjectLength > 120) {
        $errors['subject'] = 'Please tell us what your inquiry is about.';
    }

    $messageLength = $length($values['message']);
    if ($messageLength < 10 || $messageLength > 2000) {
        $errors['message'] = 'Your message should be 10 to 2000 characters.';
    }

    $sent = !$errors;
}

require 'includes/header.php';

?>

<main>
    <section class="ct-hero" aria-labelledby="ct-title">
        <div class="wrap">
            <p class="ct-label">Get in touch</p>
            <h1 id="ct-title">Contact Us</h1>
            <p>Have a question about your event rentals? Send us a message and our team will be happy to help.</p>
        </div>
    </section>

    <section class="ct-main">
        <div class="wrap">
            <div class="ct-grid">
                <section class="ct-info rv" aria-labelledby="ct-info-title">
                    <h2 id="ct-info-title">We Are Here to Assist You</h2>
                    <p>Reach out for help with equipment, reservations, or your upcoming event.</p>

                    <ul class="ct-list">
                        <li>
                            <span class="ct-ic" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
                            <div>
                                <small>Email us</small>
                                <a href="mailto:<?= h(EVENTO_EMAIL) ?>"><?= h(EVENTO_EMAIL) ?></a>
                            </div>
                        </li>
                        <li>
                            <span class="ct-ic" aria-hidden="true"><i class="fa-solid fa-phone"></i></span>
                            <div>
                                <small>Call us</small>
                                <a href="tel:<?= h(EVENTO_PHONE) ?>"><?= h(EVENTO_PHONE) ?></a>
                            </div>
                        </li>
                        <li>
                            <span class="ct-ic" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
                            <div>
                                <small>Visit us</small>
                                <span class="v"><?= h(EVENTO_ADDR) ?></span>
                            </div>
                        </li>
                    </ul>

                    <div class="ct-social">
                        <small>Follow Evento</small>
                        <?php if (EVENTO_FB !== ''): ?>
                            <a href="https://www.facebook.com/<?= rawurlencode(EVENTO_FB) ?>" target="_blank" rel="noopener">
                                <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
                                <?= h(EVENTO_FB) ?>
                            </a>
                        <?php endif; ?>
                        <?php if (EVENTO_IG !== ''): ?>
                            <a href="https://www.instagram.com/<?= rawurlencode(EVENTO_IG) ?>" target="_blank" rel="noopener">
                                <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                                <?= h(EVENTO_IG) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </section>

                <form id="form" class="ct-form rv" action="" method="post" novalidate>
                    <h2>Send us a message</h2>

                    <?php if ($sent): ?>
                        <p class="ct-note ok" role="status">Thank you! Your message has been received.</p>
                    <?php elseif ($errors): ?>
                        <p class="ct-note no" role="alert">Please correct the highlighted fields and submit again.</p>
                    <?php endif; ?>

                    <div class="ct-row">
                        <div>
                            <label for="contact-name">Name <em>(required)</em></label>
                            <input id="contact-name" type="text" name="name" autocomplete="name" maxlength="80" required value="<?= h($values['name']) ?>" class="<?= isset($errors['name']) ? 'bad' : '' ?>" aria-invalid="<?= isset($errors['name']) ? 'true' : 'false' ?>" aria-describedby="e-name">
                            <span class="ct-err" id="e-name" aria-live="polite"><?= h($errors['name'] ?? '') ?></span>
                        </div>
                        <div>
                            <label for="contact-email">Email <em>(required)</em></label>
                            <input id="contact-email" type="email" name="email" autocomplete="email" required value="<?= h($values['email']) ?>" class="<?= isset($errors['email']) ? 'bad' : '' ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" aria-describedby="e-email">
                            <span class="ct-err" id="e-email" aria-live="polite"><?= h($errors['email'] ?? '') ?></span>
                        </div>
                        <div>
                            <label for="contact-phone">Phone <em>(optional)</em></label>
                            <input id="contact-phone" type="tel" name="phone" autocomplete="tel" maxlength="20" value="<?= h($values['phone']) ?>" class="<?= isset($errors['phone']) ? 'bad' : '' ?>" aria-invalid="<?= isset($errors['phone']) ? 'true' : 'false' ?>" aria-describedby="e-phone">
                            <span class="ct-err" id="e-phone" aria-live="polite"><?= h($errors['phone'] ?? '') ?></span>
                        </div>
                        <div>
                            <label for="contact-subject">Subject <em>(required)</em></label>
                            <input id="contact-subject" type="text" name="subject" maxlength="120" required value="<?= h($values['subject']) ?>" class="<?= isset($errors['subject']) ? 'bad' : '' ?>" aria-invalid="<?= isset($errors['subject']) ? 'true' : 'false' ?>" aria-describedby="e-subject">
                            <span class="ct-err" id="e-subject" aria-live="polite"><?= h($errors['subject'] ?? '') ?></span>
                        </div>
                    </div>

                    <div>
                        <label for="contact-message">Message <em>(required)</em><span class="ct-count" id="count">0 / 2000</span></label>
                        <textarea id="contact-message" name="message" minlength="10" maxlength="2000" required class="<?= isset($errors['message']) ? 'bad' : '' ?>" aria-invalid="<?= isset($errors['message']) ? 'true' : 'false' ?>" aria-describedby="e-message count"><?= h($values['message']) ?></textarea>
                        <span class="ct-err" id="e-message" aria-live="polite"><?= h($errors['message'] ?? '') ?></span>
                    </div>

                    <button class="btn dark" type="submit">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        <span class="submit-label">Send Message</span>
                    </button>
                </form>
            </div>
        </div>
    </section>
</main>

<?php require 'includes/footer.php'; ?>
