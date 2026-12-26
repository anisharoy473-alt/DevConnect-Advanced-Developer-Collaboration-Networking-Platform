<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_guest();

$oauth = new OAuthService();
$dbReady = Database::isReady();
$errors = [];
$old = ['full_name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Validation::verifyCsrf()) {
        $errors['general'] = 'Security token expired. Please try again.';
    } else {
        $fullName = Validation::clean($_POST['full_name'] ?? '');
        $username = strtolower(Validation::clean($_POST['username'] ?? ''));
        $email = strtolower(Validation::clean($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $old = ['full_name' => $fullName, 'username' => $username, 'email' => $email];

        $v = new Validation();
        $v->required('full_name', $fullName, 'Full name')
          ->minLength('full_name', $fullName, 2, 'Full name')
          ->maxLength('full_name', $fullName, 120, 'Full name')
          ->username('username', $username)
          ->email('email', $email)
          ->passwordStrong('password', $password)
          ->matches('confirm_password', $password, $confirm, 'Passwords do not match.');

        if ($v->fails()) {
            $errors = $v->errors();
        } else {
            try {
                $res = (new Auth())->register($fullName, $username, $email, $password);
                if ($res['ok']) {
                    set_flash('success', 'Welcome to DevConnect! Your account is ready.');
                    redirect('dashboard.php');
                }
                $errors = $res['errors'] ?? ['general' => 'Registration failed.'];
            } catch (Throwable $e) {
                error_log('[Register Error] ' . $e->getMessage());
                $errors['general'] = 'Unable to create account right now. Verify MySQL is running.';
            }
        }
    }
}

$pageTitle = 'Create Account';
$extraCss = ['auth.css'];
$extraJs = ['auth.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-4">
            <h1 class="h3 fw-bold mb-1">Join <span class="text-gradient">DevConnect</span></h1>
            <p class="small mb-0">Build your developer profile and find your next dream team.</p>
        </div>

        <?php if (!$dbReady): ?>
            <div class="alert border-0 small" style="background:rgba(245,158,11,.15);color:#FCD34D;">
                <i class="fa-solid fa-database me-1"></i>Database <code>devconnect_db</code> is not installed yet.
                <a href="<?= e(url('install.php')) ?>" class="text-teal fw-semibold text-decoration-underline ms-1">Run installer →</a>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert border-0 small" style="background:rgba(239,68,68,.16);color:#FCA5A5;">
                <i class="fa-solid fa-circle-exclamation me-1"></i><strong>Please fix the following:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    <?php foreach ($errors as $errMsg): ?>
                        <li><?= e($errMsg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <a href="<?= e(url('auth/google-login.php?from=register')) ?>" class="btn-oauth w-100 <?= $oauth->isGoogleConfigured() ? '' : 'disabled-oauth' ?>" title="<?= e($oauth->isGoogleConfigured() ? 'Continue with Google' : 'Google OAuth not configured yet — add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env') ?>">
                    <i class="fa-brands fa-google text-danger"></i><span>Google</span>
                </a>
            </div>
            <div class="col-6">
                <a href="<?= e(url('auth/github-login.php')) ?>" class="btn-oauth w-100 <?= $oauth->isGitHubConfigured() ? '' : 'disabled-oauth' ?>">
                    <i class="fa-brands fa-github"></i><span>GitHub</span>
                </a>
            </div>
        </div>
        <?php if (!$oauth->isGoogleConfigured() || !$oauth->isGitHubConfigured()): ?>
            <div class="text-center text-muted-dc mb-2" style="font-size:11px;">
                OAuth buttons activate once credentials are configured in <code>.env</code>.
            </div>
        <?php endif; ?>

        <div class="auth-divider">or register with email</div>

        <form method="post" id="registerForm" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="regFullName">Full Name</label>
                <input type="text" class="form-control dc-input" id="regFullName" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Alex Rivera" required>
                <?php if (!empty($errors['full_name'])): ?><div class="text-danger small mt-1"><?= e($errors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="regUsername">Username</label>
                <input type="text" class="form-control dc-input" id="regUsername" name="username" value="<?= e($old['username']) ?>" placeholder="e.g. alex_dev" data-check-availability="username" required>
                <div class="small mt-1" id="usernameFeedback"><?= !empty($errors['username']) ? '<span class="text-danger">' . e($errors['username']) . '</span>' : '' ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="regEmail">Email Address</label>
                <input type="email" class="form-control dc-input" id="regEmail" name="email" value="<?= e($old['email']) ?>" placeholder="alex@example.com" data-check-availability="email" required>
                <div class="small mt-1" id="emailFeedback"><?= !empty($errors['email']) ? '<span class="text-danger">' . e($errors['email']) . '</span>' : '' ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="regPassword">Password</label>
                <div class="auth-input-icon">
                    <input type="password" class="form-control dc-input pe-5" id="regPassword" name="password" placeholder="Min. 8 chars (A-Z, a-z, 0-9)" required>
                    <button type="button" class="pw-toggle" data-target="regPassword" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div class="pw-strength-meter"><div class="pw-strength-bar" id="pwStrengthBar"></div></div>
                <div class="small mt-1 text-muted-dc" id="pwStrengthText"><?= !empty($errors['password']) ? '<span class="text-danger">' . e($errors['password']) . '</span>' : 'Use uppercase, lowercase, numbers & symbols.' ?></div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="regConfirm">Confirm Password</label>
                <div class="auth-input-icon">
                    <input type="password" class="form-control dc-input pe-5" id="regConfirm" name="confirm_password" placeholder="Repeat password" required>
                    <button type="button" class="pw-toggle" data-target="regConfirm" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                </div>
                <?php if (!empty($errors['confirm_password'])): ?><div class="text-danger small mt-1"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-dc-primary w-100 py-2">Create Developer Account</button>
        </form>

        <p class="text-center small mt-4 mb-0">
            Already have an account? <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-teal">Sign in</a>
        </p>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
