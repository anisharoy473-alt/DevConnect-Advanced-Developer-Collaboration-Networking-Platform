<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Explore Projects';
$extraJs = ['projects.js'];
$dbReady = Database::isReady();
$allSkills = $dbReady ? (new Developer())->getAllCatalogSkills() : [];

require BASE_PATH . '/includes/header.php';
?>
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow"><i class="fa-solid fa-diagram-project"></i> Collaboration Hub</div>
            <h1 class="h2 fw-bold mb-1">Explore Projects</h1>
            <p class="mb-0">Find open-source builds, startups, hackathons, and research projects actively recruiting.</p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="small text-secondary-dc" id="projResultsCount">Loading…</span>
            <a href="<?= e(url('create-project.php')) ?>" class="btn btn-dc-primary btn-sm px-3"><i class="fa-solid fa-plus me-1"></i>Publish Project</a>
        </div>
    </div>

    <div class="dc-card p-3 p-md-4 mb-4">
        <form id="projFilterForm" class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="projSearchQ">Search Projects</label>
                <div class="position-relative">
                    <i class="fa-solid fa-magnifying-glass position-absolute text-muted-dc" style="left:14px;top:50%;transform:translateY(-50%);"></i>
                    <input type="text" class="form-control dc-input ps-5" id="projSearchQ" name="q" placeholder="Title, tech stack, or keywords…">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="projCategory">Category</label>
                <select class="form-select dc-select" id="projCategory" name="category">
                    <option value="">All</option>
                    <?php foreach (Project::CATEGORIES as $c): ?>
                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="projType">Type</label>
                <select class="form-select dc-select" id="projType" name="project_type">
                    <option value="">All</option>
                    <?php foreach (Project::TYPES as $t): ?>
                        <option value="<?= e($t) ?>"><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="projSkill">Skill</label>
                <select class="form-select dc-select" id="projSkill" name="skill">
                    <option value="">All</option>
                    <?php foreach ($allSkills as $sk): ?>
                        <option value="<?= e($sk['slug']) ?>"><?= e($sk['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="projStatus">Status</label>
                <select class="form-select dc-select" id="projStatus" name="status">
                    <option value="">All Statuses</option>
                    <option value="open">Recruiting</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
        </form>
    </div>

    <div id="projResultsGrid" class="row g-4">
        <?php for ($i = 0; $i < 6; $i++): ?>
            <div class="col-md-6 col-lg-4">
                <div class="dc-card p-3"><div class="skeleton mb-3" style="height:160px;"></div><div class="skeleton mb-2" style="height:18px;width:70%;"></div><div class="skeleton" style="height:38px;"></div></div>
            </div>
        <?php endfor; ?>
    </div>

    <nav class="mt-5 d-flex justify-content-center" aria-label="Projects pagination">
        <ul class="pagination dc-pagination" id="projPagination"></ul>
    </nav>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
