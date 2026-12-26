<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_guest();

$message = '';
$error = '';
$devNotice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Validation::verifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = Validation::clean($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!Database::isReady()) {
            $error = 'Database is not initialized yet. Please run install.php first.';
        } else {
            $res = (new Auth())->requestPasswordReset($email);
            if ($res['ok']) {
                $message = (string) $res['message'];
                $devNotice = (string) ($res['dev_notice'] ?? '');
            } else {
                $error = (string) ($res['error'] ?? 'Request failed.');
            }
        }
    }
}

$pageTitle = 'Forgot Password';
$extraCss = ['auth.css'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="dc-empty-icon mb-3" style="width:54px;height:54px;"><i class="fa-solid fa-key"></i></div>
            <h1 class="h4 fw-bold mb-1">Forgot Password?</h1>
            <p class="small mb-0">Enter your email address and we'll send a secure reset link via PHPMailer.</p>
        </div>
        <?php if ($message !== ''): ?>
            <div class="alert border-0 small" style="background:rgba(34,197,94,.14);color:#86EFAC;"><?= e($message) ?></div>
            <?php if ($devNotice !== ''): ?>
                <div class="alert border-0 small" style="background:rgba(245,158,11,.14);color:#FCD34D;"><?= e($devNotice) ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert border-0 small" style="background:rgba(239,68,68,.16);color:#FCA5A5;"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="fpEmail">Email Address</label>
                <input type="email" class="form-control dc-input" id="fpEmail" name="email" placeholder="you@example.com" required>
            </div>
            <button type="submit" class="btn btn-dc-primary w-100 py-2">Send Reset Link</button>
        </form>
        <p class="text-center small mt-4 mb-0"><a href="<?= e(url('login.php')) ?>" class="text-teal"><i class="fa-solid fa-arrow-left me-1"></i>Back to Sign In</a></p>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
