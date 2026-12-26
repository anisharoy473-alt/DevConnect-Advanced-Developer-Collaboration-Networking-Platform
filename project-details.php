<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$projectId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$projSvc = new Project();
$project = $projectId > 0 ? $projSvc->findById($projectId) : null;

if (!$project) {
    http_response_code(404);
    $pageTitle = 'Project Not Found';
    require BASE_PATH . '/includes/header.php';
    echo '<div class="container py-5"><div class="dc-empty-state"><div class="dc-empty-icon"><i class="fa-solid fa-folder-open"></i></div><h4>Project not found</h4><a href="' . e(url('projects.php')) . '" class="btn btn-dc-primary mt-2">Browse Projects</a></div></div>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$projSvc->incrementViews($projectId);
$uid = Auth::id();
$isOwner = $uid !== null && (int) $project['owner_id'] === $uid;
$isMember = $uid !== null && $projSvc->isMember($projectId, $uid);

$existingApp = null;
if ($uid !== null && !$isMember) {
    $existingApp = Database::getInstance()->fetchOne(
        "SELECT id, status, direction FROM collaboration_invitations
         WHERE project_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
         ORDER BY id DESC LIMIT 1",
        [$projectId, $uid, (int) $project['owner_id'], (int) $project['owner_id'], $uid]
    );
}

$pageTitle = $project['title'];
$extraJs = ['projects.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="container py-4 py-md-5">
    <!-- Hero Cover -->
    <div class="project-hero-banner mb-4">
        <img src="<?= e(project_cover_url($project['cover_image'] ?? null, $projectId)) ?>" alt="<?= e($project['title']) ?>">
        <div class="project-hero-scrim">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="status-pill <?= e(project_status_class((string) $project['status'])) ?>"><?= e(project_status_label((string) $project['status'])) ?></span>
                <span class="badge rounded-pill" style="background:rgba(139,124,255,.25);color:#EDE9FE;"><?= e($project['category']) ?></span>
                <span class="badge rounded-pill" style="background:rgba(11,16,32,.75);color:#CBD5E1;"><?= e($project['project_type']) ?></span>
            </div>
            <h1 class="h2 fw-bold mb-1"><?= e($project['title']) ?></h1>
            <p class="mb-0 text-light opacity-75" style="max-width:720px;"><?= e($project['short_description']) ?></p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Content -->
        <div class="col-lg-8">
            <div class="dc-card p-4 mb-4">
                <h5 class="fw-bold fs-6 mb-3">Project Overview</h5>
                <p class="mb-4" style="white-space:pre-line;color:#CBD5E1;"><?= e($project['description']) ?></p>

                <h6 class="fw-bold small text-uppercase text-muted-dc mb-2">Required & Preferred Skills</h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($project['skills'] as $sk): ?>
                        <span class="skill-chip <?= $sk['importance'] === 'required' ? '' : 'skill-chip-muted' ?>">
                            <i class="<?= e($sk['icon_class'] ?: 'fa-solid fa-code') ?>"></i>
                            <?= e($sk['name']) ?>
                            <span class="opacity-75" style="font-size:10px;">(<?= e($sk['importance']) ?>)</span>
                        </span>
                    <?php endforeach; ?>
                    <?php if (empty($project['skills'])): ?>
                        <span class="small text-muted-dc">No specific skills listed yet.</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- GitHub Repository Integration Card -->
            <div class="dc-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="fw-bold fs-6 mb-0"><i class="fa-brands fa-github me-2"></i>Linked GitHub Repository</h5>
                    <?php if ($isOwner): ?>
                        <button type="button" class="btn btn-dc-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#linkRepoModal">
                            <i class="fa-solid fa-link me-1"></i><?= !empty($project['github_repo_url']) ? 'Change Repo' : 'Connect Repo' ?>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if (!empty($project['github_repo_url'])): ?>
                    <div class="p-3 rounded-3" style="background:#111827;border:1px solid rgba(255,255,255,.07);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="fw-bold text-light"><?= e($project['github_repo_full_name'] ?: $project['github_repo_url']) ?></span>
                            <a href="<?= e(safe_url($project['github_repo_url'])) ?>" target="_blank" rel="noopener" class="btn btn-dc-teal btn-sm">Open Repository <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a>
                        </div>
                        <?php if (!empty($project['github_repo_description'])): ?>
                            <p class="small text-secondary-dc mb-2"><?= e($project['github_repo_description']) ?></p>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap gap-3 small text-muted-dc">
                            <?php if (!empty($project['github_repo_language'])): ?><span><span class="lang-dot me-1"></span><?= e($project['github_repo_language']) ?></span><?php endif; ?>
                            <span><i class="fa-regular fa-star me-1"></i><?= (int) $project['github_repo_stars'] ?> stars</span>
                            <span><i class="fa-solid fa-code-fork me-1"></i><?= (int) $project['github_repo_forks'] ?> forks</span>
                            <?php if (!empty($project['github_repo_updated_at'])): ?><span>Updated <?= e(time_ago($project['github_repo_updated_at'])) ?></span><?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="small text-muted-dc mb-0">No GitHub repository linked yet. <?= $isOwner ? 'Connect a public GitHub repo so teammates can inspect code, stars, and language details.' : '' ?></p>
                <?php endif; ?>
            </div>

            <!-- Owner-only: Recommended Teammates (Weighted Skill Matching via AJAX) -->
            <?php if ($isOwner && in_array($project['status'], ['open','in_progress'], true)): ?>
                <div class="dc-card p-4 mb-4" id="matchingSection" data-match-project-id="<?= $projectId ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold fs-6 mb-0"><i class="fa-solid fa-wand-magic-sparkles text-teal me-2"></i>Recommended Teammates For Your Project</h5>
                            <div class="small text-muted-dc">Weighted matching: Required skills (55%), Preferred (15%), Proficiency (12%), Experience (10%), Availability (8%).</div>
                        </div>
                        <button type="button" class="btn btn-dc-secondary btn-sm" id="reloadMatchesBtn"><i class="fa-solid fa-rotate me-1"></i>Refresh</button>
                    </div>
                    <div id="recommendedTeammatesList" class="row g-3">
                        <div class="col-12 text-center py-4 small text-secondary-dc">Calculating compatibility scores…</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Actions Card -->
            <div class="dc-card p-4 mb-4">
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted-dc">Open Positions</span>
                    <span class="fw-bold text-teal"><?= (int) $project['open_positions'] ?> / <?= (int) $project['team_size'] ?></span>
                </div>
                <div class="dc-progress mb-3">
                    <?php $fillPct = (int) $project['team_size'] > 0 ? min(100, ((int) $project['current_team_size'] / (int) $project['team_size']) * 100) : 0; ?>
                    <div class="dc-progress-bar" style="width:<?= $fillPct ?>%;"></div>
                </div>

                <div class="d-grid gap-2 mb-3">
                    <?php if ($isMember): ?>
                        <a href="<?= e(url('project-room.php?id=' . $projectId)) ?>" class="btn btn-dc-primary"><i class="fa-solid fa-comments me-2"></i>Open Discussion Room</a>
                    <?php elseif (Auth::check() && (int) $project['open_positions'] > 0 && in_array($project['status'], ['open','in_progress'], true)): ?>
                        <?php if ($existingApp && $existingApp['status'] === 'pending'): ?>
                            <a href="<?= e(url('invitations.php')) ?>" class="btn btn-dc-teal"><i class="fa-solid fa-clock me-2"></i>Request Pending</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-dc-primary" data-bs-toggle="modal" data-bs-target="#applyProjectModal"><i class="fa-solid fa-rocket me-2"></i>Request to Join Project</button>
                        <?php endif; ?>
                    <?php elseif (!Auth::check()): ?>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-dc-primary">Sign In to Join Project</a>
                    <?php endif; ?>

                    <?php if ($isOwner): ?>
                        <a href="<?= e(url('create-project.php?edit=' . $projectId)) ?>" class="btn btn-dc-secondary btn-sm"><i class="fa-solid fa-pen me-1"></i>Edit Project</a>
                        <button type="button" class="btn btn-outline-danger btn-sm" data-delete-project="<?= $projectId ?>"><i class="fa-solid fa-trash me-1"></i>Delete Project</button>
                    <?php elseif (Auth::check()): ?>
                        <button type="button" class="btn btn-dc-ghost btn-sm text-secondary-dc" data-open-report data-target-type="project" data-target-id="<?= $projectId ?>"><i class="fa-regular fa-flag me-1"></i>Report Project</button>
                    <?php endif; ?>
                </div>

                <div class="border-top border-subtle pt-3 small d-grid gap-2">
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Experience</span><span class="text-light"><?= e($project['experience_required']) ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Duration</span><span class="text-light"><?= e($project['expected_duration']) ?></span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Collaboration</span><span class="text-light"><?= e($project['collaboration_type']) ?></span></div>
                    <?php if (!empty($project['application_deadline'])): ?>
                        <div class="d-flex justify-content-between"><span class="text-muted-dc">Deadline</span><span class="text-warning"><?= e($project['application_deadline']) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($project['project_website'])): ?>
                        <div class="d-flex justify-content-between"><span class="text-muted-dc">Website</span><a href="<?= e(safe_url($project['project_website'])) ?>" target="_blank" rel="noopener">Visit ↗</a></div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between"><span class="text-muted-dc">Views</span><span class="text-light"><?= (int) $project['views_count'] ?></span></div>
                </div>
            </div>

            <!-- Team Members Card -->
            <div class="dc-card p-4">
                <h5 class="fw-bold fs-6 mb-3">Team Members (<?= count($project['members']) ?>)</h5>
                <div class="d-grid gap-3">
                    <?php foreach ($project['members'] as $m): ?>
                        <a href="<?= e(url('developer-profile.php?id=' . (int) $m['user_id'])) ?>" class="d-flex align-items-center gap-3 text-decoration-none">
                            <img src="<?= e(avatar_url($m['avatar'] ?? null, (string) $m['full_name'])) ?>" alt="" class="nav-avatar" style="width:40px;height:40px;">
                            <div class="min-w-0">
                                <div class="small fw-semibold text-light text-truncate"><?= e($m['full_name']) ?></div>
                                <div class="text-muted-dc" style="font-size:11px;"><?= e($m['position_title']) ?> · <?= e(ucfirst($m['role'])) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Apply to Join Modal -->
<?php if (Auth::check() && !$isMember): ?>
<div class="modal fade" id="applyProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content dc-modal">
            <div class="modal-header">
                <h5 class="modal-title font-heading">Request to Join</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="applyProjectForm">
                <div class="modal-body">
                    <input type="hidden" name="project_id" value="<?= $projectId ?>">
                    <div class="mb-3">
                        <label class="form-label">Preferred Role</label>
                        <input type="text" name="role_offered" class="form-control dc-input" value="Contributor" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Introduce Yourself</label>
                        <textarea name="message" class="form-control dc-textarea" rows="3" placeholder="Share how your skills match this project…" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-dc-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dc-primary">Send Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Owner Link GitHub Repo Modal -->
<?php if ($isOwner): ?>
<div class="modal fade" id="linkRepoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content dc-modal">
            <div class="modal-header">
                <h5 class="modal-title font-heading">Connect GitHub Repository</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="linkRepoForm">
                <div class="modal-body">
                    <input type="hidden" name="project_id" value="<?= $projectId ?>">
                    <label class="form-label">Public Repository URL</label>
                    <input type="url" name="repo_url" class="form-control dc-input" value="<?= e($project['github_repo_url']) ?>" placeholder="https://github.com/owner/repository" required>
                    <div class="small text-muted-dc mt-2">DevConnect fetches read-only public metadata (stars, forks, language, last updated) via GitHub REST API.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-dc-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dc-primary">Link & Sync Repo</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
