<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$token = trim((string) ($_GET['token'] ?? ''));
$ok = $token !== '' && Database::isReady() && (new Auth())->verifyEmailToken($token);

$pageTitle = 'Email Verification';
$extraCss = ['auth.css'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card text-center">
        <?php if ($ok): ?>
            <div class="dc-empty-icon mb-3" style="background:rgba(34,197,94,.16);color:#4ADE80;"><i class="fa-solid fa-circle-check"></i></div>
            <h1 class="h4 fw-bold mb-2">Email Verified!</h1>
            <p class="small mb-4">Your email address is confirmed. You're all set to collaborate.</p>
            <a href="<?= e(url(Auth::check() ? 'dashboard.php' : 'login.php')) ?>" class="btn btn-dc-primary px-4">Continue</a>
        <?php else: ?>
            <div class="dc-empty-icon mb-3" style="background:rgba(239,68,68,.16);color:#FCA5A5;"><i class="fa-solid fa-circle-xmark"></i></div>
            <h1 class="h4 fw-bold mb-2">Invalid or Expired Link</h1>
            <p class="small mb-4">This verification token could not be validated. Please check the link or request a new one from Settings.</p>
            <a href="<?= e(url('index.php')) ?>" class="btn btn-dc-secondary px-4">Return Home</a>
        <?php endif; ?>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
