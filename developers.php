<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Explore Developers';
$extraJs = ['developers.js'];
$dbReady = Database::isReady();
$allSkills = $dbReady ? (new Developer())->getAllCatalogSkills() : [];
$initialSkill = Validation::clean($_GET['skill'] ?? '');
$initialQ = Validation::clean($_GET['q'] ?? '');

require BASE_PATH . '/includes/header.php';
?>
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow"><i class="fa-solid fa-compass"></i> Developer Directory</div>
            <h1 class="h2 fw-bold mb-1">Explore Developers</h1>
            <p class="mb-0">Filter by stack, role focus, experience level, location, and live availability.</p>
        </div>
        <div class="small text-secondary-dc" id="devResultsCount">Loading developers…</div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="dc-card p-3 p-md-4 mb-4">
        <form id="devFilterForm" class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="devSearchQ">Search</label>
                <div class="position-relative">
                    <i class="fa-solid fa-magnifying-glass position-absolute text-muted-dc" style="left:14px;top:50%;transform:translateY(-50%);"></i>
                    <input type="text" class="form-control dc-input ps-5" id="devSearchQ" name="q" value="<?= e($initialQ) ?>" placeholder="Name, @username, skill, or bio…">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="devFilterRole">Role Focus</label>
                <select class="form-select dc-select" id="devFilterRole" name="role">
                    <option value="">All Roles</option>
                    <?php foreach (['Frontend','Backend','Full Stack','AI/ML','Mobile','DevOps','Security','UI/UX','Data Science'] as $r): ?>
                        <option value="<?= e($r) ?>"><?= e($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="devFilterSkill">Skill</label>
                <select class="form-select dc-select" id="devFilterSkill" name="skill">
                    <option value="">All Skills</option>
                    <?php foreach ($allSkills as $sk): ?>
                        <option value="<?= e($sk['slug']) ?>" <?= $initialSkill === $sk['slug'] ? 'selected' : '' ?>><?= e($sk['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="devFilterLevel">Experience</label>
                <select class="form-select dc-select" id="devFilterLevel" name="level">
                    <option value="">All Levels</option>
                    <?php foreach (['Beginner','Intermediate','Advanced','Lead'] as $lv): ?>
                        <option value="<?= e($lv) ?>"><?= e($lv) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="devFilterAvail">Availability</label>
                <select class="form-select dc-select" id="devFilterAvail" name="availability">
                    <option value="">Any Status</option>
                    <option value="Available">Available</option>
                    <option value="Open to Offers">Open to Offers</option>
                    <option value="Busy">Busy</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control dc-input form-control-sm" id="devFilterLocation" name="location" placeholder="Location (e.g. Berlin, India)">
            </div>
            <div class="col-md-9 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-2" id="devQuickChips">
                    <button type="button" class="filter-chip" data-quick-skill="php">PHP Devs</button>
                    <button type="button" class="filter-chip" data-quick-skill="python">Python Devs</button>
                    <button type="button" class="filter-chip" data-quick-skill="javascript">JavaScript</button>
                    <button type="button" class="filter-chip" data-quick-role="Frontend">Frontend</button>
                    <button type="button" class="filter-chip" data-quick-role="Backend">Backend</button>
                    <button type="button" class="filter-chip" data-quick-role="Full Stack">Full Stack</button>
                    <button type="button" class="filter-chip" data-quick-role="AI/ML">AI/ML</button>
                    <button type="button" class="filter-chip" data-quick-role="UI/UX">UI/UX</button>
                </div>
                <button type="button" class="btn btn-dc-ghost btn-sm text-teal" id="devResetFilters"><i class="fa-solid fa-rotate-left me-1"></i>Reset</button>
            </div>
        </form>
    </div>

    <!-- Results Grid -->
    <div id="devResultsGrid" class="row g-4">
        <?php for ($i = 0; $i < 6; $i++): ?>
            <div class="col-md-6 col-lg-4">
                <div class="dc-card p-4"><div class="skeleton mb-3" style="height:56px;"></div><div class="skeleton mb-2" style="height:16px;width:80%;"></div><div class="skeleton" style="height:40px;"></div></div>
            </div>
        <?php endfor; ?>
    </div>

    <!-- Pagination -->
    <nav class="mt-5 d-flex justify-content-center" aria-label="Developers pagination">
        <ul class="pagination dc-pagination" id="devPagination"></ul>
    </nav>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
