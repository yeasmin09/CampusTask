<?php
/**
 * CampusTask - Admin Proposal Management
 * 
 * Midnight Navy + Champagne Gold Theme
 * Matches the Student Dashboard & Admin layout:
 *  - Proposal Directory & Full Text Inspection
 *  - Multi-parameter filtering by proposal status, keyword search, and sorting
 *  - Clean modal to inspect cover letters and student bids
 */

$page_title = 'Proposal Management';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Strict backend check: Only ADMIN can access
require_admin();

// Search and Filter Parameters
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$sort = trim($_GET['sort'] ?? 'id_asc');

$sort_whitelist = [
    'id_asc'      => 'a.application_id ASC',
    'id_desc'     => 'a.application_id DESC',
    'newest'      => 'a.applied_at DESC',
    'oldest'      => 'a.applied_at ASC',
    'bounty_high' => 'a.proposed_budget DESC',
    'bounty_low'  => 'a.proposed_budget ASC'
];
$order_by = $sort_whitelist[$sort] ?? 'a.application_id ASC';

$where_clauses = [];
$params = [];

if ($search !== '') {
    $where_clauses[] = '(t.title LIKE :s1 OR applicant.full_name LIKE :s2 OR applicant.email LIKE :s3 OR poster.full_name LIKE :s4 OR a.proposal LIKE :s5)';
    $params[':s1'] = '%' . $search . '%';
    $params[':s2'] = '%' . $search . '%';
    $params[':s3'] = '%' . $search . '%';
    $params[':s4'] = '%' . $search . '%';
    $params[':s5'] = '%' . $search . '%';
}

if ($status_filter !== '' && in_array($status_filter, ['PENDING', 'ACCEPTED', 'REJECTED', 'WITHDRAWN'], true)) {
    $where_clauses[] = 'a.status = :status';
    $params[':status'] = $status_filter;
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$proposals_query = "
    SELECT 
        a.application_id,
        a.task_id,
        a.applicant_id,
        a.proposal,
        a.proposed_budget,
        a.status AS app_status,
        a.applied_at,
        t.title AS task_title,
        t.budget AS task_budget,
        t.status AS task_status,
        poster.full_name AS poster_name,
        poster.email AS poster_email,
        applicant.full_name AS applicant_name,
        applicant.email AS applicant_email
    FROM applications a
    JOIN tasks t ON a.task_id = t.task_id
    JOIN users poster ON t.poster_id = poster.user_id
    JOIN users applicant ON a.applicant_id = applicant.user_id
    $where_sql
    ORDER BY $order_by
";

$stmt = $pdo->prepare($proposals_query);
$stmt->execute($params);
$proposals = $stmt->fetchAll();

// Proposal statistics counts
$count_pending = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'PENDING'")->fetchColumn();
$count_accepted = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'ACCEPTED'")->fetchColumn();
$count_rejected = (int)$pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'REJECTED'")->fetchColumn();
$count_total = (int)$pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Admin Workspace Alignment & Layout Optimization */
.container.main-wrapper {
    max-width: 1380px !important;
    width: 100% !important;
}
.dash-layout {
    display: grid !important;
    grid-template-columns: 224px minmax(0, 1fr) !important;
    gap: 24px !important;
    align-items: start !important;
}
.dash-sidebar {
    position: sticky !important;
    top: 96px !important;
    z-index: 10 !important;
    width: 100% !important;
}
.dash-main {
    min-width: 0 !important;
    width: 100% !important;
}
</style>

<!-- Admin Layout Grid -->
<div class="dash-layout" style="margin-top: 15px; margin-bottom: 60px;">
    <!-- Dark Deep Sidebar -->
    <aside class="dash-sidebar">
        <div style="padding: 0 10px 18px 10px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 16px;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--gold); text-transform: uppercase; letter-spacing: 0.09em;">
                Administration
            </div>
            <div style="font-size: 1.18rem; font-weight: 800; color: var(--white); margin-top: 4px; display: flex; align-items: center; gap: 8px;">
                <span>🛡️</span> Command Desk
            </div>
        </div>

        <ul class="dash-nav-list">
            <li>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="dash-nav-link">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/users.php" class="dash-nav-link">
                    <span>👥</span> User Governance
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="dash-nav-link">
                    <span>📋</span> Task Supervision
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/proposals.php" class="dash-nav-link active">
                    <span>📄</span> Proposals
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/categories.php" class="dash-nav-link">
                    <span>📁</span> Categories
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/skills.php" class="dash-nav-link">
                    <span>⚡</span> Skills Tagging
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/reviews.php" class="dash-nav-link">
                    <span>★</span> Reviews &amp; Safety
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/profile.php" class="dash-nav-link">
                    <span>👤</span> Admin Profile
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/logout.php" class="dash-nav-link" style="color: #EF4444; margin-top: 22px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 16px;">
                    <span>🚪</span> Logout
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Workspace Area -->
    <main class="dash-main">
        <!-- Header Banner -->
        <div class="sr" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
            <div>
                <div style="font-size: 0.85rem; color: var(--gold); font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px;">
                    Marketplace Proposals
                </div>
                <h1 style="font-size: clamp(1.6rem, 3vw, 2.2rem); font-weight: 800; color: var(--white); margin: 0;">
                    Proposal Management
                </h1>
                <p style="font-size: 0.88rem; color: var(--muted); margin: 4px 0 0 0;">
                    Audit student applications, review proposed bounties, and inspect cover letters.
                </p>
            </div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="ct-pill ct-pill--dark ct-pill--sm">
                &larr; Admin Overview
            </a>
        </div>

        <!-- 4 KPI Stat Cards for Proposals -->
        <div class="stat-cards-grid sr sr-stagger" style="margin-bottom: 24px;">
            <div class="ct-stat-card stat-gold">
                <div class="ct-stat-number" data-count="<?= $count_total ?>"><?= $count_total ?></div>
                <div class="ct-stat-label">Total Submitted Proposals</div>
            </div>
            <div class="ct-stat-card stat-steel">
                <div class="ct-stat-number" data-count="<?= $count_pending ?>"><?= $count_pending ?></div>
                <div class="ct-stat-label">Pending Decision</div>
            </div>
            <div class="ct-stat-card stat-rose">
                <div class="ct-stat-number" data-count="<?= $count_accepted ?>"><?= $count_accepted ?></div>
                <div class="ct-stat-label">Accepted Gigs</div>
            </div>
            <div class="ct-stat-card stat-ivory">
                <div class="ct-stat-number" data-count="<?= $count_rejected ?>"><?= $count_rejected ?></div>
                <div class="ct-stat-label">Rejected / Withdrawn</div>
            </div>
        </div>

        <!-- Filter Dock in White Card -->
        <div class="ct-card sr" style="padding: 20px; margin-bottom: 24px;">
            <form action="<?= BASE_URL ?>/admin/proposals.php" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) auto auto; gap: 12px; align-items: flex-end;">
                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Search Proposal / Student / Task</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Search student or task..." 
                        value="<?= e($search) ?>"
                        style="height: 42px;"
                    >
                </div>

                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Proposal Status</label>
                    <select name="status" class="form-control" style="height: 42px;">
                        <option value="">All Statuses</option>
                        <option value="PENDING" <?= ($status_filter === 'PENDING') ? 'selected' : '' ?>>PENDING</option>
                        <option value="ACCEPTED" <?= ($status_filter === 'ACCEPTED') ? 'selected' : '' ?>>ACCEPTED</option>
                        <option value="REJECTED" <?= ($status_filter === 'REJECTED') ? 'selected' : '' ?>>REJECTED</option>
                        <option value="WITHDRAWN" <?= ($status_filter === 'WITHDRAWN') ? 'selected' : '' ?>>WITHDRAWN</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-size: 0.76rem;">Sort By</label>
                    <select name="sort" class="form-control" style="height: 42px;">
                        <option value="id_asc" <?= ($sort === 'id_asc') ? 'selected' : '' ?>>ID (Ascending #1, #2...)</option>
                        <option value="id_desc" <?= ($sort === 'id_desc') ? 'selected' : '' ?>>ID (Descending)</option>
                        <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest First</option>
                        <option value="oldest" <?= ($sort === 'oldest') ? 'selected' : '' ?>>Oldest First</option>
                        <option value="bounty_high" <?= ($sort === 'bounty_high') ? 'selected' : '' ?>>Offer: High to Low</option>
                        <option value="bounty_low" <?= ($sort === 'bounty_low') ? 'selected' : '' ?>>Offer: Low to High</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="ct-pill ct-pill--gold ct-pill--sm" style="height: 42px; padding: 0 18px; border: none; cursor: pointer;">
                        Apply Filter
                    </button>
                </div>

                <?php if ($search !== '' || $status_filter !== ''): ?>
                    <div>
                        <a href="<?= BASE_URL ?>/admin/proposals.php" class="ct-pill ct-pill--dark ct-pill--sm" style="height: 42px; padding: 0 14px; display: inline-flex; align-items: center;">
                            Reset
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Proposals Table -->
        <div class="ct-card sr">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 14px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">
                    Submitted Proposals (<?= count($proposals) ?>)
                </h3>
            </div>

            <?php if (empty($proposals)): ?>
                <div style="text-align: center; padding: 42px 16px; background: #FAF8F4; border-radius: 14px;">
                    <p style="color: var(--muted-dark); font-size: 0.95rem; margin: 0;">No proposals found matching filter criteria.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ct-table">
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Related Task</th>
                                <th>Applicant Student</th>
                                <th>Offered Bounty</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proposals as $prop): ?>
                                <?php 
                                    $st = strtoupper($prop['app_status'] ?? $prop['status'] ?? 'PENDING'); 
                                    $sClass = ($st === 'ACCEPTED') ? 'status-open' : (($st === 'PENDING') ? 'status-in-progress' : 'status-cancelled');
                                ?>
                                <tr>
                                    <td style="font-family: monospace; color: var(--muted-dark); font-size: 0.88rem;">
                                        #<?= (int)($prop['application_id'] ?? 0) ?>
                                    </td>

                                    <!-- Related Task -->
                                    <td style="max-width: 240px;">
                                        <a href="<?= BASE_URL ?>/student/task-details.php?id=<?= (int)($prop['task_id'] ?? 0) ?>" target="_blank" style="font-weight: 700; color: var(--ink); text-decoration: none; display: block; line-height: 1.35; margin-bottom: 2px;">
                                            <?= e($prop['task_title'] ?? 'Task') ?>
                                        </a>
                                        <div style="font-size: 0.74rem; color: var(--muted-dark);">
                                            Poster: <?= e($prop['poster_name'] ?? 'Student') ?> &bull; Budget: ৳<?= number_format((float)($prop['task_budget'] ?? $prop['proposed_budget'] ?? 0), 0) ?>
                                        </div>
                                    </td>

                                    <!-- Applicant Student -->
                                    <td>
                                        <strong style="color: var(--ink); font-size: 0.9rem;"><?= e($prop['applicant_name'] ?? 'Student') ?></strong>
                                        <div style="font-size: 0.74rem; color: var(--muted-dark);"><?= e($prop['applicant_email'] ?? '') ?></div>
                                    </td>

                                    <!-- Offered Bounty -->
                                    <td style="font-weight: 800; color: var(--ink); font-size: 1rem;">
                                        ৳<?= number_format((float)($prop['proposed_budget'] ?? 0), 0) ?>
                                    </td>

                                    <!-- Status Badge -->
                                    <td>
                                        <span class="status-badge <?= $sClass ?>">
                                            <?= e($st) ?>
                                        </span>
                                    </td>

                                    <!-- Applied Date -->
                                    <td style="color: var(--muted-dark); font-size: 0.85rem; white-space: nowrap;">
                                        <?= date('M d, Y', strtotime($prop['applied_at'] ?? date('Y-m-d'))) ?>
                                    </td>

                                    <!-- Action: View Proposal Modal -->
                                    <td style="text-align: right; white-space: nowrap;">
                                        <button 
                                            type="button" 
                                            class="ct-pill ct-pill--dark ct-pill--sm btn-view-proposal"
                                            data-id="<?= (int)($prop['application_id'] ?? 0) ?>"
                                            data-task="<?= e($prop['task_title'] ?? 'Task') ?>"
                                            data-applicant="<?= e($prop['applicant_name'] ?? 'Student') ?>"
                                            data-email="<?= e($prop['applicant_email'] ?? '') ?>"
                                            data-bounty="৳<?= number_format((float)($prop['proposed_budget'] ?? 0), 0) ?>"
                                            data-status="<?= e($st) ?>"
                                            data-date="<?= date('M d, Y H:i', strtotime($prop['applied_at'] ?? date('Y-m-d H:i:s'))) ?>"
                                            data-proposal="<?= e($prop['proposal'] ?? $prop['cover_letter'] ?? '') ?>"
                                            style="font-size: 11px; padding: 4px 12px; cursor: pointer;"
                                        >
                                            View Details
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal: Proposal Details Viewer -->
<div id="proposalModal" style="display: none; position: fixed; inset: 0; background: rgba(11, 16, 40, 0.75); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
    <div class="ct-card" style="max-width: 620px; width: 100%; max-height: 90vh; overflow-y: auto; background: #FFFFFF; border-radius: 18px; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); border: 1px solid var(--line);">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1.5px solid var(--line); padding-bottom: 14px; margin-bottom: 18px;">
            <div>
                <span class="ct-tag" style="font-size: 0.72rem; margin-bottom: 4px;">PROPOSAL INSPECTION</span>
                <h3 id="modalProposalId" style="font-size: 1.25rem; font-weight: 800; color: var(--ink); margin: 0;">Proposal Details</h3>
            </div>
            <button type="button" id="closeModalBtn" style="background: none; border: none; font-size: 1.5rem; color: var(--muted-dark); cursor: pointer; padding: 0 4px; line-height: 1;">&times;</button>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; background: #FAF9F6; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; font-size: 0.88rem;">
            <div>
                <span style="color: var(--muted-dark); font-size: 0.76rem; text-transform: uppercase; display: block;">Applicant</span>
                <strong id="modalApplicant" style="color: var(--ink);"></strong>
                <div id="modalEmail" style="color: var(--muted-dark); font-size: 0.75rem;"></div>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.76rem; text-transform: uppercase; display: block;">Offered Bounty</span>
                <strong id="modalBounty" style="color: var(--gold-text); font-size: 1.1rem; font-weight: 800;"></strong>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.76rem; text-transform: uppercase; display: block;">Task</span>
                <span id="modalTask" style="color: var(--ink); font-weight: 700;"></span>
            </div>
            <div>
                <span style="color: var(--muted-dark); font-size: 0.76rem; text-transform: uppercase; display: block;">Status &bull; Date</span>
                <span id="modalStatus" style="font-weight: 700;"></span> &bull; <span id="modalDate" style="color: var(--muted-dark); font-size: 0.76rem;"></span>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; font-size: 0.82rem; font-weight: 700; color: var(--ink); text-transform: uppercase; margin-bottom: 6px;">
                Cover Letter &amp; Proposal Message:
            </label>
            <div id="modalProposalText" style="background: #FAF8F4; border: 1px solid var(--line); border-radius: 10px; padding: 16px; font-size: 0.92rem; line-height: 1.6; color: var(--ink); white-space: pre-line; max-height: 240px; overflow-y: auto;">
            </div>
        </div>

        <div style="text-align: right;">
            <button type="button" id="closeModalBottomBtn" class="ct-pill ct-pill--dark ct-pill--sm" style="padding: 8px 22px; cursor: pointer;">
                Close
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('proposalModal');
    var closeBtn = document.getElementById('closeModalBtn');
    var closeBottomBtn = document.getElementById('closeModalBottomBtn');
    var viewButtons = document.querySelectorAll('.btn-view-proposal');

    function closeModal() {
        modal.style.display = 'none';
    }

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (closeBottomBtn) closeBottomBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });

    viewButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('modalProposalId').textContent = 'Proposal #' + this.getAttribute('data-id');
            document.getElementById('modalApplicant').textContent = this.getAttribute('data-applicant');
            document.getElementById('modalEmail').textContent = this.getAttribute('data-email');
            document.getElementById('modalBounty').textContent = this.getAttribute('data-bounty');
            document.getElementById('modalTask').textContent = this.getAttribute('data-task');
            document.getElementById('modalStatus').textContent = this.getAttribute('data-status');
            document.getElementById('modalDate').textContent = this.getAttribute('data-date');
            document.getElementById('modalProposalText').textContent = this.getAttribute('data-proposal');

            modal.style.display = 'flex';
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
