
<?php

/* =========================================
   PAGE CONFIGURATION
========================================= */

$title = 'Sign In';
$extraCss = 'login.css';
$extraJs = 'login.js';


/* =========================================
   REQUIRED FILES
========================================= */

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/RentalList.php';


/* =========================================
   REDIRECT LOGGED-IN CUSTOMERS
========================================= */

if (current_customer_id() !== null) {
    header('Location: account.php');
    exit;
}


/* =========================================
   INITIALIZE LOGIN VARIABLES
========================================= */

$nextInput = $_POST['next'] ?? $_GET['next'] ?? '';

$next = is_string($nextInput) && $nextInput === 'rental_list.php'
    ? 'rental_list.php'
    : 'account.php';

$email = '';
$errors = [];

$notice = isset($_GET['logout'])
    ? 'You have been signed out.'
    : '';


/* =========================================
   HANDLE LOGIN FORM SUBMISSION
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Retrieve Form Inputs */

    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    $email = is_string($emailInput)
        ? strtolower(trim($emailInput))
        : '';

    $password = is_string($passwordInput)
        ? $passwordInput
        : '';


    /* Validate CSRF Token */

    if (!csrf_valid($_POST['csrf'] ?? null)) {

        $errors['form'] = 'Your session expired. Please refresh the page and try again.';

    }

    /* Validate Email */

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {

        $errors['email'] = 'Please enter a valid email address.';

    }

    /* Validate Password */

    elseif ($password === '' || strlen($password) > 4096) {

        $errors['password'] = 'Please enter a valid password.';

    }

    /* =====================================
       VERIFY CUSTOMER ACCOUNT
    ===================================== */

    else {

        $s = db()->prepare(
            'SELECT id, name, password_hash
             FROM customers
             WHERE email = ?
             LIMIT 1'
        );

        $s->execute([$email]);

        $customer = $s->fetch();


        /* Check Email and Password */

        if (
            !$customer ||
            !password_verify($password, $customer['password_hash'])
        ) {

            $errors['form'] = 'The email or password is incorrect.';

        }

        /* =================================
           LOGIN SUCCESSFUL
        ================================= */

        else {

            // Regenerate session ID
            session_regenerate_id(true);

            // Store customer information
            $_SESSION['customer_id'] = (int) $customer['id'];
            $_SESSION['customer_name'] = $customer['name'];
            $_SESSION['auth_version'] = 1;

            // Merge guest rental list with customer rental list
            (new RentalList(
                db(),
                (int) $customer['id']
            ))->mergeSession();

            // Redirect customer
            header('Location: ' . $next);
            exit;

        }

    }

}


/* =========================================
   PAGE HEADER
========================================= */

require __DIR__ . '/includes/header.php';

?>


<!-- =========================================
     LOGIN PAGE
========================================= -->

<main class="lg">

    <!-- =====================================
         LEFT SIDE - LOGIN FORM
    ====================================== -->

    <section class="lg-form" aria-labelledby="lg-h">

        <!-- Heading -->

        <p class="lg-label">Welcome back</p>

        <h1 id="lg-h">Sign In to Evento</h1>

        <p class="lg-lead">
            Access your account to manage your equipment rentals and reservations.
        </p>


        <!-- =================================
             NOTIFICATION MESSAGES
        ================================== -->

        <?php if ($notice): ?>

            <p class="lg-alert ok" role="status">
                <?= h($notice) ?>
            </p>

        <?php endif; ?>


        <?php if (!empty($errors['form'])): ?>

            <p class="lg-alert no" role="alert">
                <?= h($errors['form']) ?>
            </p>

        <?php endif; ?>


        <!-- =================================
             LOGIN FORM
        ================================== -->

        <form method="post" action="login.php" novalidate>

            <!-- Security Token -->

            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf()) ?>"
            >

            <!-- Redirect Destination -->

            <input
                type="hidden"
                name="next"
                value="<?= h($next) ?>"
            >


            <!-- Email Address -->

            <label for="email">
                Email Address
            </label>

            <input
                id="email"
                name="email"
                type="email"
                class="<?= isset($errors['email']) ? 'bad' : '' ?>"
                placeholder="Enter your email"
                value="<?= h($email) ?>"
                autocomplete="email"
                required
                maxlength="254"
                aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                aria-describedby="e-email"
            >

            <span class="lg-err" id="e-email">
                <?= h($errors['email'] ?? '') ?>
            </span>


            <!-- Password -->

            <label for="password">
                Password
            </label>

            <div class="lg-pw">

                <input
                    id="password"
                    name="password"
                    type="password"
                    class="<?= isset($errors['password']) ? 'bad' : '' ?>"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                    maxlength="4096"
                    aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>"
                    aria-describedby="e-password"
                >

                <!-- Show / Hide Password -->

                <button
                    type="button"
                    id="toggle"
                    aria-label="Show password"
                    aria-pressed="false"
                >
                    <i
                        class="fa-regular fa-eye"
                        aria-hidden="true"
                    ></i>
                </button>

            </div>

            <span class="lg-err" id="e-password">
                <?= h($errors['password'] ?? '') ?>
            </span>


            <!-- =================================
                 SUBMIT BUTTON
            ================================== -->

            <button
                class="btn dark wide"
                type="submit"
            >
                <span>Sign In</span>
            </button>

        </form>


        <!-- =================================
             SIGN UP LINK
        ================================== -->

        <p class="lg-alt">
            Don’t have an account yet?
            <a href="signup.php">Create an Account</a>
        </p>

    </section>


    <!-- =====================================
         RIGHT SIDE - EVENT BACKGROUND
    ====================================== -->

    <aside class="lg-art" aria-hidden="true">

        <div class="lg-glass">

            <span></span>

            <p>
                Set the scene.<br>
                Make it unforgettable.
            </p>

        </div>

    </aside>

</main>


<!-- =========================================
     PAGE FOOTER
========================================= -->

<?php require __DIR__ . '/includes/footer.php'; ?>
