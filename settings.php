<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$userSvc = new User();
$devSvc = new Developer();
$oauth = new OAuthService();
$mailer = new EmailService();

$profile = $userSvc->findById($uid);
$userSkills = $devSvc->getSkills($uid);
$allSkills = $devSvc->getAllCatalogSkills();
$ghAccount = $userSvc->hasSocialAccount($uid, 'github');
$googleAccount = $userSvc->hasSocialAccount($uid, 'google');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Validation::verifyCsrf()) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect('settings.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'profile') {
        $res = $userSvc->updateProfile($uid, $_POST);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? "Profile updated! Completion: {$res['profile_completion']}%" : ($res['error'] ?? 'Update failed.'));
        redirect('settings.php');
    } elseif ($action === 'avatar') {
        $up = UploadService::uploadImage($_FILES['avatar'] ?? [], 'profiles');
        if ($up['ok']) {
            $userSvc->updateAvatar($uid, $up['path']);
            set_flash('success', 'Profile picture updated.');
        } else {
            set_flash('error', $up['error']);
        }
        redirect('settings.php');
    } elseif ($action === 'password') {
        $pwRes = $userSvc->changePassword($uid, (string) ($_POST['current_password'] ?? ''), (string) ($_POST['new_password'] ?? ''));
        set_flash($pwRes['ok'] ? 'success' : 'error', $pwRes['ok'] ? 'Password changed successfully.' : $pwRes['error']);
        redirect('settings.php#security');
    } elseif ($action === 'disconnect_github') {
        $ok = $userSvc->disconnectSocial($uid, 'github');
        set_flash($ok ? 'info' : 'error', $ok ? 'GitHub account disconnected.' : 'Set a password before disconnecting your only sign-in method.');
        redirect('settings.php#github');
    }
}

$isDashboardLayout = true;
$pageTitle = 'Settings & GitHub';
$extraCss = ['dashboard.css'];
$extraJs = ['profile.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="dash-layout">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <main class="dash-main">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Profile Settings & Integrations</h1>
                <p class="small mb-0">Manage your public profile, skills, GitHub OAuth sync, and account security.</p>
            </div>
            <a href="<?= e(url('developer-profile.php?id=' . $uid)) ?>" class="btn btn-dc-secondary btn-sm"><i class="fa-regular fa-eye me-1"></i>View Public Profile</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Profile Details -->
                <div class="dc-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold fs-6 mb-0">Profile Information</h5>
                        <span class="badge rounded-pill" style="background:rgba(66,214,197,.15);color:#42D6C5;"><?= (int) $profile['profile_completion'] ?>% complete</span>
                    </div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control dc-input" value="<?= e($profile['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role Focus</label>
                                <select name="role_focus" class="form-select dc-select">
                                    <?php foreach (['Frontend','Backend','Full Stack','AI/ML','Mobile','DevOps','Security','UI/UX','Data Science','Other'] as $rf): ?>
                                        <option value="<?= e($rf) ?>" <?= ($profile['role_focus'] ?? '') === $rf ? 'selected' : '' ?>><?= e($rf) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Professional Headline</label>
                                <input type="text" name="headline" class="form-control dc-input" value="<?= e($profile['headline']) ?>" placeholder="e.g. Full-Stack PHP & JavaScript Developer">
                            </div>
                            <div class="col-12">
                                <label class="form-label">About Me</label>
                                <textarea name="bio" class="form-control dc-textarea" rows="4" placeholder="Tell other developers what you love building…"><?= e($profile['bio']) ?></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control dc-input" value="<?= e($profile['location']) ?>" placeholder="City, Country">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Developer Level</label>
                                <select name="developer_level" class="form-select dc-select">
                                    <?php foreach (['Beginner','Intermediate','Advanced','Lead'] as $lv): ?>
                                        <option value="<?= e($lv) ?>" <?= ($profile['developer_level'] ?? '') === $lv ? 'selected' : '' ?>><?= e($lv) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Years of Experience</label>
                                <input type="number" step="0.5" min="0" max="50" name="years_experience" class="form-control dc-input" value="<?= e($profile['years_experience'] ?? 0) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Availability Status</label>
                                <select name="availability_status" class="form-select dc-select">
                                    <?php foreach (['Available','Open to Offers','Busy','Unavailable'] as $av): ?>
                                        <option value="<?= e($av) ?>" <?= ($profile['availability_status'] ?? '') === $av ? 'selected' : '' ?>><?= e($av) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Preferred Collaboration</label>
                                <select name="preferred_collab_type" class="form-select dc-select">
                                    <?php foreach (['Open Source','Startup','Hackathon','Side Project','Research','Mentorship','Any'] as $ct): ?>
                                        <option value="<?= e($ct) ?>" <?= ($profile['preferred_collab_type'] ?? '') === $ct ? 'selected' : '' ?>><?= e($ct) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">GitHub Profile URL</label>
                                <input type="url" name="github_url" class="form-control dc-input" value="<?= e($profile['github_url']) ?>" placeholder="https://github.com/username">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">LinkedIn URL</label>
                                <input type="url" name="linkedin_url" class="form-control dc-input" value="<?= e($profile['linkedin_url']) ?>" placeholder="https://linkedin.com/in/username">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Portfolio URL</label>
                                <input type="url" name="portfolio_url" class="form-control dc-input" value="<?= e($profile['portfolio_url']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Personal Website</label>
                                <input type="url" name="website_url" class="form-control dc-input" value="<?= e($profile['website_url']) ?>">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="email_notifications" id="emailNotifChk" value="1" <?= !empty($profile['email_notifications']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="emailNotifChk">Receive email notifications for invitations and project updates</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dc-primary mt-4">Save Profile Changes</button>
                    </form>
                </div>

                <!-- Skills Manager (AJAX CRUD) -->
                <div class="dc-card p-4 mb-4" id="skills">
                    <h5 class="fw-bold fs-6 mb-3">Skills & Proficiency Management</h5>
                    <form id="addSkillForm" class="row g-2 align-items-end mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Skill</label>
                            <select name="skill_id" class="form-select dc-select" required>
                                <?php foreach ($allSkills as $sk): ?>
                                    <option value="<?= (int) $sk['id'] ?>"><?= e($sk['name']) ?> (<?= e($sk['category']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label">Proficiency</label>
                            <select name="proficiency" class="form-select dc-select">
                                <option>Beginner</option>
                                <option selected>Intermediate</option>
                                <option>Advanced</option>
                                <option>Expert</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">Years</label>
                            <input type="number" step="0.5" min="0" max="40" name="years_exp" class="form-control dc-input" value="1">
                        </div>
                        <div class="col-md-3">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="is_primary" id="skillPrimary" value="1">
                                <label class="form-check-label small" for="skillPrimary">Primary</label>
                            </div>
                            <button type="submit" class="btn btn-dc-teal w-100 btn-sm py-2"><i class="fa-solid fa-plus me-1"></i>Add Skill</button>
                        </div>
                    </form>

                    <div id="userSkillsList" class="d-flex flex-wrap gap-2">
                        <?php foreach ($userSkills as $sk): ?>
                            <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill" style="background:#111827;border:1px solid rgba(139,124,255,.3);" data-skill-row="<?= (int) $sk['skill_id'] ?>">
                                <i class="<?= e($sk['icon_class'] ?: 'fa-solid fa-code') ?> text-accent small"></i>
                                <span class="small fw-semibold"><?= e($sk['name']) ?></span>
                                <span class="text-muted-dc" style="font-size:11px;"><?= e($sk['proficiency']) ?> · <?= (float) $sk['years_exp'] ?>y</span>
                                <?php if (!empty($sk['is_primary'])): ?><span class="text-teal" style="font-size:10px;">★</span><?php endif; ?>
                                <button type="button" class="btn btn-link btn-sm p-0 text-danger ms-1" data-remove-skill="<?= (int) $sk['skill_id'] ?>" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($userSkills)): ?><p class="small text-muted-dc mb-0" id="noSkillsMsg">No skills added yet. Add skills to boost your match score!</p><?php endif; ?>
                    </div>
                </div>

                <!-- Security / Password -->
                <div class="dc-card p-4" id="security">
                    <h5 class="fw-bold fs-6 mb-3">Change Password</h5>
                    <form method="post" class="row g-3">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="password">
                        <div class="col-md-6">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control dc-input" placeholder="Leave blank if OAuth-only">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control dc-input" minlength="8" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-dc-secondary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Avatar & Integrations -->
            <div class="col-lg-4">
                <div class="dc-card p-4 mb-4 text-center">
                    <img src="<?= e(avatar_url($profile['avatar'] ?? null, (string) $profile['full_name'])) ?>" alt="Avatar preview" id="avatarPreview" class="profile-avatar-lg mb-3">
                    <h6 class="fw-bold mb-1">Profile Picture</h6>
                    <p class="small text-muted-dc mb-3">JPG, PNG, WebP or GIF up to <?= (int) env('UPLOAD_MAX_MB', 5) ?> MB.</p>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="avatar">
                        <input type="file" name="avatar" id="avatarFileInput" class="form-control dc-input form-control-sm mb-3" accept="image/*" required>
                        <button type="submit" class="btn btn-dc-primary btn-sm w-100">Upload Picture</button>
                    </form>
                </div>

                <!-- GitHub Integration Card -->
                <div class="dc-card p-4 mb-4" id="github">
                    <h5 class="fw-bold fs-6 mb-2"><i class="fa-brands fa-github me-2"></i>GitHub Integration</h5>
                    <?php if ($ghAccount): ?>
                        <div class="small text-teal mb-3"><i class="fa-solid fa-circle-check me-1"></i>Connected as @<?= e($ghAccount['provider_username']) ?></div>
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-dc-teal btn-sm" id="refreshGitHubBtn"><i class="fa-solid fa-rotate me-1"></i>Sync Repositories Now</button>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="disconnect_github">
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Disconnect GitHub</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <p class="small text-secondary-dc mb-3">Connect GitHub via OAuth 2.0 (minimum read-only scope) or save your GitHub URL above to sync public repositories.</p>
                        <div class="d-grid gap-2">
                            <a href="<?= e(url('auth/github-login.php?intent=connect')) ?>" class="btn btn-dc-primary btn-sm"><i class="fa-brands fa-github me-1"></i>Connect via GitHub OAuth</a>
                            <button type="button" class="btn btn-dc-secondary btn-sm" id="refreshGitHubBtn"><i class="fa-solid fa-rotate me-1"></i>Sync Public Profile URL</button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Environment / Config Status -->
                <div class="dc-card p-4">
                    <h6 class="fw-bold mb-3">Integration Status (.env)</h6>
                    <div class="small d-grid gap-2">
                        <div class="d-flex justify-content-between"><span>Google OAuth</span><span class="<?= $oauth->isGoogleConfigured() ? 'text-success' : 'text-warning' ?>"><?= $oauth->isGoogleConfigured() ? 'Configured' : 'Needs Keys' ?></span></div>
                        <div class="d-flex justify-content-between"><span>GitHub OAuth</span><span class="<?= $oauth->isGitHubConfigured() ? 'text-success' : 'text-warning' ?>"><?= $oauth->isGitHubConfigured() ? 'Configured' : 'Needs Keys' ?></span></div>
                        <div class="d-flex justify-content-between"><span>PHPMailer SMTP</span><span class="<?= $mailer->isConfigured() ? 'text-success' : 'text-warning' ?>"><?= $mailer->isConfigured() ? 'Enabled' : 'Log Mode' ?></span></div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
