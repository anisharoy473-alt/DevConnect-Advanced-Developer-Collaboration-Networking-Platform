<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$db = Database::getInstance();
$projSvc = new Project();
$devSvc = new Developer();
$matchSvc = new MatchingService();
$invSvc = new InvitationService();
$notifSvc = new NotificationService();

$myProjects = $projSvc->getByOwner($uid);
$myCollabs = $projSvc->getCollaborationsForUser($uid);
$pendingInvs = $invSvc->getReceived($uid);
$pendingCount = $invSvc->pendingReceivedCount($uid);
$unreadNotifs = $notifSvc->unreadCount($uid);
$recommendedProjects = $matchSvc->recommendProjectsForUser($uid, 4);
$recommendedDevs = [];
if (!empty($myProjects)) {
    $recommendedDevs = $matchSvc->matchDevelopersForProject((int) $myProjects[0]['id'], 4);
} else {
    $recommendedDevs = $devSvc->search(['exclude_id' => $uid], 1, 4)['items'];
}
$activities = ActivityLogger::forUser($uid, 8);
$ghReposCount = (int) $db->fetchValue('SELECT COUNT(*) FROM github_repositories WHERE user_id = ?', [$uid]);
$ghStars = (int) $db->fetchValue('SELECT COALESCE(SUM(stars_count), 0) FROM github_repositories WHERE user_id = ?', [$uid]);

$isDashboardLayout = true;
$pageTitle = 'Dashboard';
$extraCss = ['dashboard.css'];
$extraJs = ['dashboard.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="dash-layout">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <main class="dash-main">
        <!-- Welcome Banner -->
        <div class="dc-card p-4 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background:linear-gradient(135deg,rgba(139,124,255,.16),rgba(23,32,51,.95) 60%,rgba(66,214,197,.12));">
            <div>
                <h1 class="h3 fw-bold mb-1">Welcome back, <?= e(explode(' ', (string) $currentUser['full_name'])[0]) ?>!</h1>
                <p class="small mb-0">Here's your live project activity, teammate matches, and GitHub overview.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('create-project.php')) ?>" class="btn btn-dc-primary btn-sm px-3"><i class="fa-solid fa-plus me-1"></i>New Project</a>
                <a href="<?= e(url('developers.php')) ?>" class="btn btn-dc-secondary btn-sm px-3"><i class="fa-solid fa-users me-1"></i>Find Teammates</a>
            </div>
        </div>

        <!-- KPIs -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label mb-1">Profile Completion</div>
                        <div class="kpi-value"><?= (int) ($currentUser['profile_completion'] ?? 20) ?>%</div>
                        <div class="dc-progress mt-2" style="width:110px;"><div class="dc-progress-bar" style="width:<?= (int) ($currentUser['profile_completion'] ?? 20) ?>%;"></div></div>
                    </div>
                    <div class="kpi-icon kpi-icon-violet"><i class="fa-solid fa-user-check"></i></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label mb-1">My Projects</div>
                        <div class="kpi-value"><?= count($myProjects) ?></div>
                        <div class="small text-muted-dc mt-1"><?= count($myCollabs) ?> active collabs</div>
                    </div>
                    <div class="kpi-icon kpi-icon-teal"><i class="fa-solid fa-diagram-project"></i></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label mb-1">Pending Invitations</div>
                        <div class="kpi-value"><?= $pendingCount ?></div>
                        <div class="small text-muted-dc mt-1"><?= $unreadNotifs ?> unread alerts</div>
                    </div>
                    <div class="kpi-icon kpi-icon-amber"><i class="fa-solid fa-envelope-open-text"></i></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label mb-1">GitHub Status</div>
                        <div class="kpi-value fs-4 mt-1"><?= !empty($currentUser['github_username']) ? 'Synced' : 'Unlinked' ?></div>
                        <div class="small text-muted-dc mt-1"><?= $ghReposCount ?> repos · <?= $ghStars ?> stars</div>
                    </div>
                    <div class="kpi-icon kpi-icon-rose"><i class="fa-brands fa-github"></i></div>
                </div>
            </div>
        </div>

        <!-- 4 Dynamic Chart.js Charts -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="chart-card">
                    <h6 class="fw-bold mb-3">Projects Created Over Time</h6>
                    <div class="chart-wrap"><canvas id="dashProjectsChart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-card">
                    <h6 class="fw-bold mb-3">Skills Distribution</h6>
                    <div class="chart-wrap"><canvas id="dashSkillsChart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-card">
                    <h6 class="fw-bold mb-3">Invitation Statistics</h6>
                    <div class="chart-wrap"><canvas id="dashInvitesChart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-card">
                    <h6 class="fw-bold mb-3">Collaboration Overview</h6>
                    <div class="chart-wrap"><canvas id="dashCollabChart"></canvas></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- My Projects & Collaborations -->
            <div class="col-lg-7">
                <div class="dc-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold fs-6 mb-0">My Projects</h5>
                        <a href="<?= e(url('create-project.php')) ?>" class="small text-teal">+ New</a>
                    </div>
                    <?php if (empty($myProjects)): ?>
                        <p class="small text-muted-dc mb-0">You haven't published a project yet. Launch your first idea to start recruiting!</p>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach ($myProjects as $p): ?>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded-3" style="background:#111827;">
                                    <div>
                                        <a href="<?= e(url('project-details.php?id=' . (int) $p['id'])) ?>" class="fw-semibold small text-light"><?= e($p['title']) ?></a>
                                        <div class="text-muted-dc" style="font-size:12px;"><?= (int) $p['current_team_size'] ?>/<?= (int) $p['team_size'] ?> members · <?= (int) $p['open_positions'] ?> open</div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="<?= e(url('project-room.php?id=' . (int) $p['id'])) ?>" class="btn btn-dc-teal btn-sm">Room</a>
                                        <a href="<?= e(url('create-project.php?edit=' . (int) $p['id'])) ?>" class="btn btn-dc-secondary btn-sm">Edit</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dc-card p-4 mb-4">
                    <h5 class="fw-bold fs-6 mb-3">My Collaborations</h5>
                    <?php if (empty($myCollabs)): ?>
                        <p class="small text-muted-dc mb-0">Join an open project to collaborate with a team here.</p>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach ($myCollabs as $p): ?>
                                <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="background:#111827;">
                                    <div>
                                        <a href="<?= e(url('project-details.php?id=' . (int) $p['id'])) ?>" class="fw-semibold small text-light"><?= e($p['title']) ?></a>
                                        <div class="text-muted-dc" style="font-size:12px;">Role: <?= e($p['position_title']) ?> · Lead: <?= e($p['owner_name']) ?></div>
                                    </div>
                                    <a href="<?= e(url('project-room.php?id=' . (int) $p['id'])) ?>" class="btn btn-dc-teal btn-sm">Room</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dc-card p-4">
                    <h5 class="fw-bold fs-6 mb-3">Recommended Projects</h5>
                    <?php if (empty($recommendedProjects)): ?>
                        <p class="small text-muted-dc mb-0">Add skills in Settings to get personalized project recommendations.</p>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach ($recommendedProjects as $rp): ?>
                                <a href="<?= e(url('project-details.php?id=' . (int) $rp['id'])) ?>" class="d-flex justify-content-between align-items-center gap-3 p-3 rounded-3" style="background:#111827;border:1px solid rgba(255,255,255,.05);">
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-light text-truncate"><?= e($rp['title']) ?></div>
                                        <div class="text-muted-dc small text-truncate"><?= e($rp['category']) ?> · <?= (int) $rp['open_positions'] ?> open</div>
                                    </div>
                                    <span class="match-badge flex-shrink-0"><?= (int) $rp['match_score'] ?>%</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Rail -->
            <div class="col-lg-5">
                <div class="dc-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold fs-6 mb-0">Recommended Developers</h5>
                        <a href="<?= e(url('developers.php')) ?>" class="small text-teal">View all</a>
                    </div>
                    <div class="d-grid gap-2">
                        <?php foreach ($recommendedDevs as $rd): ?>
                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3" style="background:#111827;">
                                <a href="<?= e(url('developer-profile.php?id=' . (int) $rd['id'])) ?>" class="d-flex align-items-center gap-2 min-w-0">
                                    <img src="<?= e(avatar_url($rd['avatar'] ?? null, (string) $rd['full_name'])) ?>" alt="" class="mini-avatar" style="width:36px;height:36px;">
                                    <div class="min-w-0">
                                        <div class="small fw-semibold text-light text-truncate"><?= e($rd['full_name']) ?></div>
                                        <div class="text-muted-dc" style="font-size:11px;"><?= e($rd['developer_level'] ?? 'Developer') ?><?= isset($rd['match_score']) ? ' · ' . (int) $rd['match_score'] . '% match' : '' ?></div>
                                    </div>
                                </a>
                                <button type="button" class="btn btn-dc-teal btn-sm" data-open-invite data-dev-id="<?= (int) $rd['id'] ?>" data-dev-name="<?= e($rd['full_name']) ?>">Invite</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="dc-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold fs-6 mb-0">Pending Invitations</h5>
                        <a href="<?= e(url('invitations.php')) ?>" class="small text-teal">Manage</a>
                    </div>
                    <?php $pendOnly = array_filter($pendingInvs, fn($i) => $i['status'] === 'pending'); ?>
                    <?php if (empty($pendOnly)): ?>
                        <p class="small text-muted-dc mb-0">No pending invitations right now.</p>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach (array_slice($pendOnly, 0, 3) as $pi): ?>
                                <div class="p-2 rounded-3 small" style="background:#111827;">
                                    <strong class="text-light"><?= e($pi['sender_name']) ?></strong> → <span class="text-teal"><?= e($pi['project_title']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dc-card p-4">
                    <h5 class="fw-bold fs-6 mb-3">Recent Activity</h5>
                    <?php if (empty($activities)): ?>
                        <p class="small text-muted-dc mb-0">Your recent actions will appear here.</p>
                    <?php else: ?>
                        <div class="d-grid gap-2 small">
                            <?php foreach ($activities as $act): ?>
                                <div class="d-flex justify-content-between gap-2 pb-2 border-bottom border-subtle">
                                    <span class="text-secondary-dc"><?= e($act['description']) ?></span>
                                    <span class="text-muted-dc flex-shrink-0" style="font-size:11px;"><?= e(time_ago($act['created_at'])) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
