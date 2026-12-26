<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_guest();

$oauth = new OAuthService();
$dbReady = Database::isReady();
$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Validation::verifyCsrf()) {
        $error = 'Security token expired. Please refresh and try again.';
    } else {
        $identifier = Validation::clean($_POST['identifier'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if ($identifier === '' || $password === '') {
            $error = 'Please enter both your email/username and password.';
        } else {
            try {
                $res = (new Auth())->attempt($identifier, $password);
                if ($res['ok']) {
                    $intended = (string) ($_SESSION['intended_url'] ?? '');
                    unset($_SESSION['intended_url']);
                    set_flash('success', 'Welcome back to DevConnect!');
                    if ($intended !== '' && str_starts_with($intended, '/') && !str_contains($intended, 'login.php')) {
                        header('Location: ' . $intended);
                        exit;
                    }
                    redirect('dashboard.php');
                }
                $error = $res['error'] ?? 'Invalid credentials.';
            } catch (Throwable $e) {
                error_log('[Login Error] ' . $e->getMessage());
                $error = 'Database connection failed. Make sure MySQL is running and install.php has been run.';
            }
        }
    }
}

$pageTitle = 'Sign In';
$extraCss = ['auth.css'];
$extraJs = ['auth.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-4">
            <h1 class="h3 fw-bold mb-1">Welcome Back</h1>
            <p class="small mb-0">Sign in to manage your projects, invitations & discussions.</p>
        </div>

        <?php if (!$dbReady): ?>
            <div class="alert border-0 small" style="background:rgba(245,158,11,.15);color:#FCD34D;">
                <i class="fa-solid fa-database me-1"></i>Database <code>devconnect_db</code> is not installed yet.
                <a href="<?= e(url('install.php')) ?>" class="text-teal fw-semibold text-decoration-underline ms-1">Run installer →</a>
            </div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert border-0 small" style="background:rgba(239,68,68,.16);color:#FCA5A5;">
                <i class="fa-solid fa-circle-exclamation me-1"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <a href="<?= e(url('auth/google-login.php?from=login')) ?>" class="btn-oauth w-100 <?= $oauth->isGoogleConfigured() ? '' : 'disabled-oauth' ?>" title="<?= e($oauth->isGoogleConfigured() ? 'Sign in with Google' : 'Google OAuth not configured yet — add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to .env') ?>">
                    <i class="fa-brands fa-google text-danger"></i><span>Google</span>
                </a>
            </div>
            <div class="col-6">
                <a href="<?= e(url('auth/github-login.php')) ?>" class="btn-oauth w-100 <?= $oauth->isGitHubConfigured() ? '' : 'disabled-oauth' ?>">
                    <i class="fa-brands fa-github"></i><span>GitHub</span>
                </a>
            </div>
        </div>
        <?php if (!$oauth->isGoogleConfigured()): ?>
            <div class="text-center text-muted-dc mb-2" style="font-size:11px;">
                Google sign-in activates once <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code> are added to <code>.env</code>.
            </div>
        <?php endif; ?>

        <div class="auth-divider">or sign in with password</div>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="loginId">Email or Username</label>
                <input type="text" class="form-control dc-input" id="loginId" name="identifier" value="<?= e($identifier) ?>" placeholder="you@example.com or username" required>
            </div>
            <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0" for="loginPassword">Password</label>
                    <a href="<?= e(url('forgot-password.php')) ?>" class="small text-teal">Forgot password?</a>
                </div>
                <div class="auth-input-icon">
                    <input type="password" class="form-control dc-input pe-5" id="loginPassword" name="password" placeholder="Enter password" required>
                    <button type="button" class="pw-toggle" data-target="loginPassword" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-dc-primary w-100 py-2 mt-3">Sign In</button>
        </form>

        <p class="text-center small mt-4 mb-0">
            New to DevConnect? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-teal">Create an account</a>
        </p>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
