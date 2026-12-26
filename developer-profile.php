<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$userObj = new User();
$devObj = new Developer();
$projObj = new Project();
$ghObj = new GitHubService();

$profileId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$username = trim((string) ($_GET['username'] ?? ''));

$profile = null;
if ($profileId > 0) {
    $profile = $userObj->findById($profileId);
} elseif ($username !== '') {
    $profile = $userObj->findByUsername($username);
} elseif (Auth::check()) {
    $profile = $userObj->findById((int) Auth::id());
}

if (!$profile) {
    http_response_code(404);
    $pageTitle = 'Developer Not Found';
    require BASE_PATH . '/includes/header.php';
    echo '<div class="container py-5"><div class="dc-empty-state"><div class="dc-empty-icon"><i class="fa-solid fa-user-slash"></i></div><h4>Developer not found</h4><p>This profile may have been removed.</p><a href="' . e(url('developers.php')) . '" class="btn btn-dc-primary">Browse Developers</a></div></div>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$uid = (int) $profile['id'];
$isSelf = Auth::check() && Auth::id() === $uid;
$skills = $devObj->getSkills($uid);
$ownedProjects = $projObj->getByOwner($uid);
$collabs = $projObj->getCollaborationsForUser($uid);
$repos = $ghObj->getStoredRepositories($uid, 12);
$langStats = $ghObj->getLanguageStats($uid);
$reviews = $devObj->getReviewsForUser($uid);
$reviewSummary = $devObj->getReviewSummary($uid);
$conn = (!$isSelf && Auth::check()) ? $devObj->getConnectionStatus((int) Auth::id(), $uid) : null;
$mutualCount = (!$isSelf && Auth::check()) ? $devObj->getMutualConnectionCount((int) Auth::id(), $uid) : 0;
$eligibleReviewProjects = (!$isSelf && Auth::check()) ? $devObj->getEligibleReviewProjects((int) Auth::id(), $uid) : [];

$totalStars = array_sum(array_map(fn($r) => (int) $r['stars_count'], $repos));
$totalForks = array_sum(array_map(fn($r) => (int) $r['forks_count'], $repos));

$pageTitle = $profile['full_name'];
require BASE_PATH . '/includes/header.php';
?>
<div class="container py-4 py-md-5">
    <!-- Profile Banner -->
    <div class="profile-banner mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
            <img src="<?= e(avatar_url($profile['avatar'] ?? null, (string) $profile['full_name'])) ?>" alt="<?= e($profile['full_name']) ?>" class="profile-avatar-lg">
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="h3 fw-bold mb-0"><?= e($profile['full_name']) ?></h1>
                    <?php if (!empty($profile['is_verified'])): ?><i class="fa-solid fa-circle-check text-teal" title="Verified Developer"></i><?php endif; ?>
                    <span class="status-pill <?= e(availability_badge_class((string) ($profile['availability_status'] ?? 'Available'))) ?>">
                        <?= e($profile['availability_status'] ?? 'Available') ?>
                    </span>
                </div>
                <div class="small text-secondary-dc mb-2">@<?= e($profile['username']) ?><?= !empty($profile['location']) ? ' · <i class="fa-solid fa-location-dot me-1"></i>' . e($profile['location']) : '' ?> · <?= e($profile['developer_level'] ?? 'Intermediate') ?> (<?= number_format((float) ($profile['years_experience'] ?? 0), 1) ?> yrs)</div>
                <p class="mb-2 text-light"><?= e($profile['headline'] ?: 'Developer on DevConnect') ?></p>
                <div class="d-flex flex-wrap align-items-center gap-3 small">
                    <?php if (!empty($profile['github_url'])): ?>
                        <a href="<?= e(safe_url($profile['github_url'])) ?>" target="_blank" rel="noopener" class="text-secondary-dc"><i class="fa-brands fa-github me-1"></i>GitHub</a>
                    <?php endif; ?>
                    <?php if (!empty($profile['linkedin_url'])): ?>
                        <a href="<?= e(safe_url($profile['linkedin_url'])) ?>" target="_blank" rel="noopener" class="text-secondary-dc"><i class="fa-brands fa-linkedin me-1"></i>LinkedIn</a>
                    <?php endif; ?>
                    <?php if (!empty($profile['portfolio_url'])): ?>
                        <a href="<?= e(safe_url($profile['portfolio_url'])) ?>" target="_blank" rel="noopener" class="text-secondary-dc"><i class="fa-solid fa-briefcase me-1"></i>Portfolio</a>
                    <?php endif; ?>
                    <?php if (!empty($profile['website_url'])): ?>
                        <a href="<?= e(safe_url($profile['website_url'])) ?>" target="_blank" rel="noopener" class="text-secondary-dc"><i class="fa-solid fa-globe me-1"></i>Website</a>
                    <?php endif; ?>
                    <?php if ($mutualCount > 0): ?>
                        <span class="text-teal"><i class="fa-solid fa-user-group me-1"></i><?= $mutualCount ?> mutual</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <?php if ($isSelf): ?>
                    <a href="<?= e(url('settings.php')) ?>" class="btn btn-dc-primary"><i class="fa-solid fa-pen me-1"></i>Edit Profile</a>
                <?php elseif (Auth::check()): ?>
                    <button type="button" class="btn btn-dc-primary" data-open-invite data-dev-id="<?= $uid ?>" data-dev-name="<?= e($profile['full_name']) ?>">
                        <i class="fa-solid fa-paper-plane me-1"></i>Invite to Project
                    </button>
                    <?php if (!$conn): ?>
                        <button type="button" class="btn btn-dc-secondary" data-connect-user="<?= $uid ?>"><i class="fa-solid fa-user-plus me-1"></i>Connect</button>
                    <?php elseif ($conn['status'] === 'pending' && (int) $conn['requester_id'] === Auth::id()): ?>
                        <button type="button" class="btn btn-dc-secondary" disabled><i class="fa-solid fa-clock me-1"></i>Requested</button>
                    <?php elseif ($conn['status'] === 'accepted'): ?>
                        <span class="btn btn-dc-teal"><i class="fa-solid fa-check me-1"></i>Connected</span>
                    <?php endif; ?>
                    <button type="button" class="btn btn-dc-ghost" data-open-report data-target-type="user" data-target-id="<?= $uid ?>" title="Report user"><i class="fa-regular fa-flag"></i></button>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-dc-primary">Sign in to Collaborate</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-4">
            <?php if ($isSelf): ?>
                <div class="dc-card p-4 mb-4">
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="fw-semibold">Profile Completion</span>
                        <span class="text-teal fw-bold"><?= (int) $profile['profile_completion'] ?>%</span>
                    </div>
                    <div class="dc-progress mb-2"><div class="dc-progress-bar" style="width:<?= (int) $profile['profile_completion'] ?>%;"></div></div>
                    <a href="<?= e(url('settings.php')) ?>" class="small text-accent">Improve profile & add skills →</a>
                </div>
            <?php endif; ?>

            <div class="dc-card p-4 mb-4">
                <h5 class="fw-bold fs-6 mb-3">About</h5>
                <p class="small mb-3" style="white-space:pre-line;"><?= e($profile['bio'] ?: 'No bio added yet.') ?></p>
                <div class="border-top border-subtle pt-3 small d-grid gap-2">
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Role Focus</span><span class="text-light fw-medium"><?= e($profile['role_focus'] ?? 'Full Stack') ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Preferred Collab</span><span class="text-light fw-medium"><?= e($profile['preferred_collab_type'] ?? 'Any') ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Member Since</span><span class="text-light fw-medium"><?= date('M Y', strtotime((string) $profile['created_at'])) ?></span></div>
                </div>
            </div>

            <div class="dc-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold fs-6 mb-0">Skills & Proficiency</h5>
                    <?php if ($isSelf): ?><a href="<?= e(url('settings.php#skills')) ?>" class="small text-teal">Manage</a><?php endif; ?>
                </div>
                <?php if (empty($skills)): ?>
                    <p class="small text-muted-dc mb-0">No skills added yet.</p>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($skills as $sk): ?>
                            <div class="d-flex align-items-center justify-content-between p-2 rounded-3" style="background:#111827;border:1px solid rgba(255,255,255,.05);">
                                <div class="small fw-semibold">
                                    <i class="<?= e($sk['icon_class'] ?: 'fa-solid fa-code') ?> text-accent me-2"></i><?= e($sk['name']) ?>
                                    <?php if (!empty($sk['is_primary'])): ?><span class="badge ms-1" style="background:rgba(66,214,197,.16);color:#42D6C5;font-size:10px;">Primary</span><?php endif; ?>
                                </div>
                                <span class="small text-secondary-dc"><?= e($sk['proficiency']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Ratings Summary -->
            <div class="dc-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold fs-6 mb-0">Collaboration Rating</h5>
                    <span class="stars-gold fw-bold"><i class="fa-solid fa-star me-1"></i><?= number_format((float) $reviewSummary['overall'], 1) ?></span>
                </div>
                <div class="small text-muted-dc mb-3"><?= (int) $reviewSummary['count'] ?> verified collaboration review(s)</div>
                <?php foreach ([['Reliability', $reviewSummary['reliability']], ['Communication', $reviewSummary['communication']], ['Technical', $reviewSummary['technical']]] as [$label, $val]): ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1"><span><?= e($label) ?></span><span><?= number_format((float) $val, 1) ?>/5</span></div>
                        <div class="dc-progress"><div class="dc-progress-bar" style="width:<?= ((float) $val / 5) * 100 ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
                <?php if (!empty($eligibleReviewProjects)): ?>
                    <button type="button" class="btn btn-dc-teal btn-sm w-100 mt-3" data-bs-toggle="modal" data-bs-target="#leaveReviewModal">
                        <i class="fa-regular fa-star me-1"></i>Leave Feedback
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-8">
            <!-- GitHub Activity & Repositories -->
            <div class="dc-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold fs-6 mb-0"><i class="fa-brands fa-github me-2"></i>GitHub Activity & Repositories</h5>
                        <div class="small text-muted-dc">
                            <?php if (!empty($profile['github_last_synced_at'])): ?>
                                Last synced <?= e(time_ago($profile['github_last_synced_at'])) ?> for @<?= e($profile['github_username']) ?>
                            <?php else: ?>
                                Real data pulled via GitHub REST API (never fabricated)
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($isSelf): ?>
                        <button type="button" class="btn btn-dc-secondary btn-sm" id="refreshGitHubBtn">
                            <i class="fa-solid fa-rotate me-1"></i>Refresh GitHub
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (empty($repos) && empty($profile['github_username'])): ?>
                    <div class="p-4 text-center rounded-3" style="background:#111827;border:1px dashed rgba(255,255,255,.1);">
                        <i class="fa-brands fa-github fs-2 text-muted-dc mb-2"></i>
                        <div class="small text-secondary-dc mb-2">No GitHub repositories synced yet.</div>
                        <?php if ($isSelf): ?>
                            <a href="<?= e(url('settings.php#github')) ?>" class="btn btn-dc-teal btn-sm">Connect or Sync GitHub</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="row g-3 mb-4">
                        <div class="col-4"><div class="p-3 rounded-3 text-center" style="background:#111827;"><div class="fw-bold fs-5 text-light"><?= (int) $profile['github_public_repos'] ?></div><div class="small text-muted-dc">Public Repos</div></div></div>
                        <div class="col-4"><div class="p-3 rounded-3 text-center" style="background:#111827;"><div class="fw-bold fs-5 text-teal"><?= $totalStars ?></div><div class="small text-muted-dc">Total Stars</div></div></div>
                        <div class="col-4"><div class="p-3 rounded-3 text-center" style="background:#111827;"><div class="fw-bold fs-5 text-accent"><?= $totalForks ?></div><div class="small text-muted-dc">Total Forks</div></div></div>
                    </div>

                    <?php if (!empty($langStats)): ?>
                        <div class="mb-4" style="height:210px;">
                            <canvas id="ghLangChart"></canvas>
                        </div>
                        <script id="gh-lang-data" type="application/json"><?= json_encode($langStats, JSON_HEX_TAG) ?></script>
                    <?php endif; ?>

                    <div class="row g-3">
                        <?php foreach (array_slice($repos, 0, 6) as $repo): ?>
                            <div class="col-md-6">
                                <div class="repo-card">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <a href="<?= e(safe_url($repo['html_url'])) ?>" target="_blank" rel="noopener" class="fw-bold small text-light text-truncate"><?= e($repo['name']) ?></a>
                                        <i class="fa-solid fa-arrow-up-right-from-square small text-muted-dc"></i>
                                    </div>
                                    <p class="small text-secondary-dc line-clamp-2 flex-grow-1 mb-3"><?= e($repo['description'] ?: 'No description provided.') ?></p>
                                    <div class="d-flex align-items-center justify-content-between small text-muted-dc">
                                        <span><span class="lang-dot me-1"></span><?= e($repo['language'] ?: 'Unknown') ?></span>
                                        <span class="d-flex gap-3">
                                            <span><i class="fa-regular fa-star me-1"></i><?= (int) $repo['stars_count'] ?></span>
                                            <span><i class="fa-solid fa-code-fork me-1"></i><?= (int) $repo['forks_count'] ?></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Projects & Collaboration History -->
            <div class="dc-card p-4 mb-4">
                <h5 class="fw-bold fs-6 mb-3">Projects & Collaborations</h5>
                <?php if (empty($ownedProjects) && empty($collabs)): ?>
                    <p class="small text-muted-dc mb-0">No projects published or joined yet.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($ownedProjects as $p): ?>
                            <div class="col-md-6">
                                <a href="<?= e(url('project-details.php?id=' . (int) $p['id'])) ?>" class="d-block p-3 rounded-3 h-100" style="background:#111827;border:1px solid rgba(255,255,255,.06);">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold small text-light"><?= e($p['title']) ?></span>
                                        <span class="badge" style="background:rgba(139,124,255,.18);color:#C4B5FD;font-size:10px;">Owner</span>
                                    </div>
                                    <p class="small text-secondary-dc line-clamp-2 mb-0"><?= e($p['short_description']) ?></p>
                                </a>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach ($collabs as $p): ?>
                            <div class="col-md-6">
                                <a href="<?= e(url('project-details.php?id=' . (int) $p['id'])) ?>" class="d-block p-3 rounded-3 h-100" style="background:#111827;border:1px solid rgba(255,255,255,.06);">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold small text-light"><?= e($p['title']) ?></span>
                                        <span class="badge" style="background:rgba(66,214,197,.15);color:#5EEAD4;font-size:10px;"><?= e($p['position_title']) ?></span>
                                    </div>
                                    <p class="small text-secondary-dc line-clamp-2 mb-0"><?= e($p['short_description']) ?></p>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Received Reviews -->
            <div class="dc-card p-4">
                <h5 class="fw-bold fs-6 mb-3">Received Reviews (<?= count($reviews) ?>)</h5>
                <?php if (empty($reviews)): ?>
                    <p class="small text-muted-dc mb-0">No collaboration reviews yet. Complete a project together to leave feedback.</p>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="p-3 rounded-3" style="background:#111827;border:1px solid rgba(255,255,255,.05);">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(avatar_url($rev['reviewer_avatar'] ?? null, (string) $rev['reviewer_name'])) ?>" alt="" class="mini-avatar">
                                        <div>
                                            <div class="small fw-semibold text-light"><?= e($rev['reviewer_name']) ?></div>
                                            <div class="text-muted-dc" style="font-size:11px;">on <?= e($rev['project_title']) ?> · <?= e(time_ago($rev['created_at'])) ?></div>
                                        </div>
                                    </div>
                                    <span class="stars-gold small fw-bold"><i class="fa-solid fa-star me-1"></i><?= (int) $rev['overall_rating'] ?>.0</span>
                                </div>
                                <p class="small text-secondary-dc mb-0"><?= e($rev['comment']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($eligibleReviewProjects)): ?>
<div class="modal fade" id="leaveReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content dc-modal">
            <div class="modal-header">
                <h5 class="modal-title font-heading">Review <?= e($profile['full_name']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="submitReviewForm">
                <div class="modal-body">
                    <input type="hidden" name="reviewee_id" value="<?= $uid ?>">
                    <div class="mb-3">
                        <label class="form-label">Completed Project</label>
                        <select name="project_id" class="form-select dc-select" required>
                            <?php foreach ($eligibleReviewProjects as $ep): ?>
                                <option value="<?= (int) $ep['id'] ?>"><?= e($ep['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label">Overall (1-5)</label><input type="number" name="overall_rating" class="form-control dc-input" min="1" max="5" value="5"></div>
                        <div class="col-6"><label class="form-label">Reliability (1-5)</label><input type="number" name="reliability_rating" class="form-control dc-input" min="1" max="5" value="5"></div>
                        <div class="col-6"><label class="form-label">Communication (1-5)</label><input type="number" name="communication_rating" class="form-control dc-input" min="1" max="5" value="5"></div>
                        <div class="col-6"><label class="form-label">Technical (1-5)</label><input type="number" name="technical_rating" class="form-control dc-input" min="1" max="5" value="5"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Written Feedback</label>
                        <textarea name="comment" class="form-control dc-textarea" rows="3" minlength="10" required placeholder="Share your collaboration experience…"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-dc-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dc-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$extraJs = ['profile.js'];
require BASE_PATH . '/includes/footer.php';
?>
