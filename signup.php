<?php
$title = 'Sign Up';
$extraCss = 'login.css';
$extraJs = 'signup.js';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/RentalList.php';

if (current_customer_id() !== null) {
    header('Location: account.php');
    exit;
}

$values = [
    'name' => '',
    'email' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['name'] = trim((string) ($_POST['name'] ?? ''));
    $values['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors['form'] = 'Your session expired. Please refresh the page and try again.';
    } elseif (!preg_match('/^[\p{L}\p{M}\s.\'\-]{2,80}$/u', $values['name'])) {
        $errors['name'] = 'Please enter your full name (2 to 80 characters).';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
        $errors['email'] = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72 ||
        !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Use 8 to 72 characters with at least one letter and one number.';
    } elseif (!hash_equals($password, $confirm)) {
        $errors['confirm'] = 'The passwords do not match.';
    } else {
        try {
            $statement = db()->prepare(
                'INSERT INTO customers (name, email, password_hash) VALUES (?, ?, ?)'
            );
            $statement->execute([
                $values['name'],
                $values['email'],
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            $customerId = (int) db()->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $customerId;
            $_SESSION['customer_name'] = $values['name'];
            $_SESSION['auth_version'] = 1;

            (new RentalList(db(), $customerId))->mergeSession();

            header('Location: account.php');
            exit;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['form'] = 'An account with that email already exists.';
            } else {
                error_log('Evento signup failed: ' . $exception->getMessage());
                $errors['form'] = 'We could not create your account right now. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<main class="lg">
  <section class="lg-form wide" aria-labelledby="lg-h">
    <p class="lg-label">Join Evento</p>
    <h1 id="lg-h">Create Your Account</h1>
    <p class="lg-lead">Browse equipment, build your rental list and track your rental requests in one place.</p>

    <?php if (!empty($errors['form'])): ?>
      <p class="lg-alert no" role="alert"><?= h($errors['form']) ?></p>
    <?php endif; ?>

    <form method="post" action="signup.php" novalidate>
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

      <label for="name">Full Name</label>
      <input id="name" name="name" type="text" class="<?= isset($errors['name']) ? 'bad' : '' ?>" placeholder="Enter your full name" value="<?= h($values['name']) ?>" autocomplete="name" required maxlength="80" aria-describedby="e-name">
      <span class="lg-err" id="e-name"><?= h($errors['name'] ?? '') ?></span>

      <label for="email">Email Address</label>
      <input id="email" name="email" type="email" class="<?= isset($errors['email']) ? 'bad' : '' ?>" placeholder="Enter your email" value="<?= h($values['email']) ?>" autocomplete="email" required maxlength="254" aria-describedby="e-email">
      <span class="lg-err" id="e-email"><?= h($errors['email'] ?? '') ?></span>

      <label for="password">Password</label>
      <div class="lg-pw">
        <input id="password" name="password" type="password" class="<?= isset($errors['password']) ? 'bad' : '' ?>" placeholder="Create a password" autocomplete="new-password" required maxlength="72" aria-describedby="e-password pw-hint">
        <button type="button" class="tg" data-for="password" data-label="password" aria-label="Show password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
      </div>
      <div class="lg-meter" id="meter" data-s="0" aria-hidden="true"><i></i></div>
      <span class="lg-hint" id="pw-hint">Use 8 or more characters with letters and numbers.</span>
      <span class="lg-err" id="e-password"><?= h($errors['password'] ?? '') ?></span>

      <label for="confirm">Confirm Password</label>
      <div class="lg-pw">
        <input id="confirm" name="confirm" type="password" class="<?= isset($errors['confirm']) ? 'bad' : '' ?>" placeholder="Re-enter your password" autocomplete="new-password" required maxlength="72" aria-describedby="e-confirm">
        <button type="button" class="tg" data-for="confirm" data-label="confirm password" aria-label="Show confirm password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
      </div>
      <span class="lg-err" id="e-confirm"><?= h($errors['confirm'] ?? '') ?></span>

      <button class="btn dark wide" type="submit"><span>Create Account</span></button>
    </form>
    <p class="lg-alt">Already have an account? <a href="login.php">Sign In</a></p>
  </section>

  <aside class="lg-art" aria-hidden="true"><div class="lg-glass"><span></span><p>Set the scene.<br>Make it unforgettable.</p></div></aside>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
