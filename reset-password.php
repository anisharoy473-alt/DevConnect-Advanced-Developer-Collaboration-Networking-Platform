<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenRow = ($token !== '' && Database::isReady()) ? (new Auth())->validateResetToken($token) : null;
$auth = Database::isReady() ? new Auth() : null;
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Validation::verifyCsrf()) {
        $error = 'Invalid security token.';
    } elseif (!$auth) {
        $error = 'Database is not initialized yet. Please run install.php first.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $v = new Validation();
        $v->passwordStrong('password', $password)
          ->matches('confirm_password', $password, $confirm, 'Passwords do not match.');
        if ($v->fails()) {
            $error = $v->firstError();
        } else {
            $res = $auth->resetPassword($token, $password);
            if ($res['ok']) {
                $success = true;
            } else {
                $error = (string) $res['error'];
            }
        }
    }
}

$pageTitle = 'Reset Password';
$extraCss = ['auth.css'];
$extraJs = ['auth.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card">
        <h1 class="h4 fw-bold text-center mb-3">Reset Your Password</h1>
        <?php if ($success): ?>
            <div class="alert border-0 small" style="background:rgba(34,197,94,.14);color:#86EFAC;">Your password has been updated! You can now sign in.</div>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-dc-primary w-100">Go to Sign In</a>
        <?php elseif (!$tokenRow): ?>
            <div class="alert border-0 small" style="background:rgba(239,68,68,.16);color:#FCA5A5;">This reset link is invalid or has expired.</div>
            <a href="<?= e(url('forgot-password.php')) ?>" class="btn btn-dc-secondary w-100">Request New Link</a>
        <?php else: ?>
            <?php if ($error !== ''): ?><div class="alert border-0 small" style="background:rgba(239,68,68,.16);color:#FCA5A5;"><?= e($error) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="mb-3">
                    <label class="form-label" for="regPassword">New Password</label>
                    <input type="password" class="form-control dc-input" id="regPassword" name="password" required>
                    <div class="pw-strength-meter"><div class="pw-strength-bar" id="pwStrengthBar"></div></div>
                    <div class="small mt-1 text-muted-dc" id="pwStrengthText"></div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="resetConfirm">Confirm New Password</label>
                    <input type="password" class="form-control dc-input" id="resetConfirm" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-dc-primary w-100">Update Password</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
