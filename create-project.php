<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$projSvc = new Project();
$allSkills = (new Developer())->getAllCatalogSkills();

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$existing = null;
$existingReq = [];
$existingPref = [];

if ($editId > 0) {
    $existing = $projSvc->findById($editId);
    if (!$existing) {
        set_flash('error', 'Project not found.');
        redirect('projects.php');
    }
    if ((int) $existing['owner_id'] !== $uid) {
        set_flash('error', 'You do not have permission to edit this project.');
        redirect('project-details.php?id=' . $editId);
    }
    foreach ($existing['skills'] as $sk) {
        if ($sk['importance'] === 'required') $existingReq[] = (int) $sk['id'];
        else $existingPref[] = (int) $sk['id'];
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Validation::verifyCsrf()) {
        $errors['general'] = 'Security token expired. Please try again.';
    } else {
        $coverPath = null;
        if (!empty($_FILES['cover_image']['name'])) {
            $up = UploadService::uploadImage($_FILES['cover_image'], 'projects');
            if (!$up['ok']) {
                $errors['cover_image'] = $up['error'];
            } else {
                $coverPath = $up['path'];
            }
        }

        if (empty($errors)) {
            if ($editId > 0) {
                $res = $projSvc->update($editId, $uid, $_POST, $coverPath);
                if ($res['ok']) {
                    set_flash('success', 'Project updated successfully!');
                    redirect('project-details.php?id=' . $editId);
                }
            } else {
                $res = $projSvc->create($uid, $_POST, $coverPath);
                if ($res['ok']) {
                    set_flash('success', 'Project published! Now check your recommended teammates.');
                    redirect('project-details.php?id=' . (int) $res['project_id']);
                }
            }
            $errors = $res['errors'] ?? ['general' => $res['error'] ?? 'Could not save project.'];
        }
    }
}

$isDashboardLayout = true;
$pageTitle = $editId > 0 ? 'Edit Project' : 'Create Project';
$extraCss = ['dashboard.css'];
$extraJs = ['projects.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="dash-layout">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <main class="dash-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1"><?= $editId > 0 ? 'Edit Project' : 'Publish a New Project' ?></h1>
                <p class="small mb-0">Describe your vision and select required technologies to unlock weighted teammate matching.</p>
            </div>
            <a href="<?= e(url($editId > 0 ? 'project-details.php?id=' . $editId : 'projects.php')) ?>" class="btn btn-dc-secondary btn-sm">Cancel</a>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert border-0 small" style="background:rgba(239,68,68,.16);color:#FCA5A5;"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="dc-card p-4">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Project Title *</label>
                    <input type="text" name="title" class="form-control dc-input" value="<?= e($_POST['title'] ?? ($existing['title'] ?? '')) ?>" required maxlength="160" placeholder="e.g. OpenPulse Status Monitor">
                    <?php if (!empty($errors['title'])): ?><div class="text-danger small mt-1"><?= e($errors['title']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select dc-select">
                        <?php $curSt = $_POST['status'] ?? ($existing['status'] ?? 'open'); ?>
                        <?php foreach (Project::STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $curSt === $st ? 'selected' : '' ?>><?= e(project_status_label($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Short Description * <span class="text-muted-dc">(shown on cards, max 320 chars)</span></label>
                    <input type="text" name="short_description" class="form-control dc-input" value="<?= e($_POST['short_description'] ?? ($existing['short_description'] ?? '')) ?>" maxlength="320" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Detailed Description *</label>
                    <textarea name="description" class="form-control dc-textarea" rows="5" required placeholder="Outline goals, architecture, milestones, and what teammates will own…"><?= e($_POST['description'] ?? ($existing['description'] ?? '')) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select dc-select">
                        <?php $curCat = $_POST['category'] ?? ($existing['category'] ?? 'Web Development'); ?>
                        <?php foreach (Project::CATEGORIES as $c): ?>
                            <option value="<?= e($c) ?>" <?= $curCat === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Project Type</label>
                    <select name="project_type" class="form-select dc-select">
                        <?php $curType = $_POST['project_type'] ?? ($existing['project_type'] ?? 'Open Source'); ?>
                        <?php foreach (Project::TYPES as $t): ?>
                            <option value="<?= e($t) ?>" <?= $curType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Experience Required</label>
                    <select name="experience_required" class="form-select dc-select">
                        <?php $curExp = $_POST['experience_required'] ?? ($existing['experience_required'] ?? 'Intermediate'); ?>
                        <?php foreach (Project::EXPERIENCE_LEVELS as $lv): ?>
                            <option value="<?= e($lv) ?>" <?= $curExp === $lv ? 'selected' : '' ?>><?= e($lv) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label">Total Team Size</label>
                    <input type="number" name="team_size" min="2" max="50" class="form-control dc-input" value="<?= e($_POST['team_size'] ?? ($existing['team_size'] ?? 4)) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Current Size</label>
                    <input type="number" name="current_team_size" min="1" max="50" class="form-control dc-input" value="<?= e($_POST['current_team_size'] ?? ($existing['current_team_size'] ?? 1)) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Expected Duration</label>
                    <input type="text" name="expected_duration" class="form-control dc-input" value="<?= e($_POST['expected_duration'] ?? ($existing['expected_duration'] ?? '1-3 months')) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Collaboration Type</label>
                    <select name="collaboration_type" class="form-select dc-select">
                        <?php $curCt = $_POST['collaboration_type'] ?? ($existing['collaboration_type'] ?? 'Remote'); ?>
                        <?php foreach (Project::COLLAB_TYPES as $ct): ?>
                            <option value="<?= e($ct) ?>" <?= $curCt === $ct ? 'selected' : '' ?>><?= e($ct) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Required Technologies (55% match weight)</label>
                    <div class="skill-select-grid">
                        <?php foreach ($allSkills as $sk): ?>
                            <label class="skill-pick-label">
                                <input type="checkbox" class="form-check-input mt-0" name="required_skills[]" value="<?= (int) $sk['id'] ?>" <?= in_array((int) $sk['id'], $existingReq, true) ? 'checked' : '' ?>>
                                <span><?= e($sk['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Preferred / Nice-to-Have (15% match weight)</label>
                    <div class="skill-select-grid">
                        <?php foreach ($allSkills as $sk): ?>
                            <label class="skill-pick-label">
                                <input type="checkbox" class="form-check-input mt-0" name="preferred_skills[]" value="<?= (int) $sk['id'] ?>" <?= in_array((int) $sk['id'], $existingPref, true) ? 'checked' : '' ?>>
                                <span><?= e($sk['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">GitHub Repository URL</label>
                    <input type="url" name="github_repo_url" class="form-control dc-input" value="<?= e($_POST['github_repo_url'] ?? ($existing['github_repo_url'] ?? '')) ?>" placeholder="https://github.com/owner/repo">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Project Website</label>
                    <input type="url" name="project_website" class="form-control dc-input" value="<?= e($_POST['project_website'] ?? ($existing['project_website'] ?? '')) ?>" placeholder="https://...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Application Deadline</label>
                    <input type="date" name="application_deadline" class="form-control dc-input" value="<?= e($_POST['application_deadline'] ?? ($existing['application_deadline'] ?? '')) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Project Cover Image (JPG/PNG/WebP)</label>
                    <input type="file" name="cover_image" class="form-control dc-input" accept="image/*">
                    <?php if (!empty($errors['cover_image'])): ?><div class="text-danger small mt-1"><?= e($errors['cover_image']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-dc-primary px-4"><?= $editId > 0 ? 'Save Changes' : 'Publish Project' ?></button>
                <a href="<?= e(url('projects.php')) ?>" class="btn btn-dc-secondary">Cancel</a>
            </div>
        </form>
    </main>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
