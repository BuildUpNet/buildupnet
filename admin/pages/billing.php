<?php
// Billing overview (owner only): every project with price, received and balance due.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/billing.php';
requireLogin();
requirePermission('billing.manage');

$show = in_array($_GET['show'] ?? '', ['due', 'all'], true) ? $_GET['show'] : 'due';
$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);
$where = "p.price > 0"; $types = ''; $params = [];
if ($q !== '') { $where .= " AND (p.name LIKE ? OR p.client_name LIKE ? OR p.client_company LIKE ? OR p.project_code LIKE ?)"; $like = '%' . $q . '%'; $types = 'ssss'; $params = [$like, $like, $like, $like]; }
if ($show === 'due') $where .= " AND p.price > p.advance_paid AND p.status <> 'cancelled'";
$rows = dbRows("SELECT p.id, p.name, p.project_code, p.client_name, p.client_company, p.status, p.price, p.advance_paid FROM client_projects p WHERE $where ORDER BY (p.price - p.advance_paid) DESC, p.name LIMIT 300", $types, $params);
$tot = dbRow("SELECT COALESCE(SUM(price),0) AS pr, COALESCE(SUM(advance_paid),0) AS rc, COALESCE(SUM(GREATEST(price - advance_paid,0)),0) AS due FROM client_projects WHERE status <> 'cancelled'");
$month = billingReady() ? (float)(dbRow("SELECT COALESCE(SUM(amount),0) AS s FROM project_payments WHERE paid_on >= ?", 's', [date('Y-m-01')])['s'] ?? 0) : 0;

$pageTitle = 'Billing';
include __DIR__ . '/../includes/admin-header.php';
?>
<?php renderFlash(); ?>
<?php if (!billingReady()): ?><div class="flash flash-error" style="background:#FFF6E5;border-left:4px solid #E6A23C;color:#7a5200;">Run <b>upgrade-billing.sql</b> in phpMyAdmin once to switch on invoices and payments.</div><?php endif; ?>
<div class="stat-cards">
    <div class="stat-card"><div class="stat-card-icon blue"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div><div><div class="stat-card-num"><?php echo inr($tot['pr']); ?></div><div class="stat-card-label">Total project value</div></div></div>
    <div class="stat-card"><div class="stat-card-icon green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-card-num"><?php echo inr($tot['rc']); ?></div><div class="stat-card-label">Received</div></div></div>
    <div class="stat-card"><div class="stat-card-icon red"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div><div><div class="stat-card-num"><?php echo inr($tot['due']); ?></div><div class="stat-card-label">Balance to collect</div></div></div>
    <div class="stat-card"><div class="stat-card-icon orange"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div><div><div class="stat-card-num"><?php echo inr($month); ?></div><div class="stat-card-label">Received this month</div></div></div>
</div>
<div class="card">
    <div class="card-header"><h2>Project billing</h2><div class="btn-group">
        <a class="abtn abtn-outline abtn-sm" href="?show=due">Balance due</a><a class="abtn abtn-outline abtn-sm" href="?show=all">All projects</a></div></div>
    <form method="GET" class="filter-bar"><input type="hidden" name="show" value="<?php echo clean($show); ?>"><input type="search" name="q" value="<?php echo clean($q); ?>" placeholder="Search project or client"><button class="abtn abtn-outline" type="submit">Search</button></form>
    <div style="overflow-x:auto;"><table class="admin-table table-cards"><thead><tr><th>Project</th><th>Client</th><th>Price</th><th>Received</th><th>Balance</th><th></th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="6"><div class="empty-state"><h3>Nothing to show</h3><p>Projects need a price (set it in Edit project).</p></div></td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $bal = max(0, (float)$r['price'] - (float)$r['advance_paid']); ?>
        <tr><td data-label="Project" class="td-title"><?php echo clean($r['name']); ?><div class="td-muted"><?php echo clean((string)$r['project_code']); ?></div></td>
            <td data-label="Client"><?php echo clean(trim((string)$r['client_name'] . ' ' . (string)$r['client_company'])) ?: '—'; ?></td>
            <td data-label="Price"><?php echo inr($r['price']); ?></td>
            <td data-label="Received"><?php echo inr($r['advance_paid']); ?></td>
            <td data-label="Balance" style="font-weight:600;color:<?php echo $bal > 0 ? 'var(--a-warning)' : 'var(--a-success)'; ?>;"><?php echo $bal > 0 ? inr($bal) : 'Paid'; ?></td>
            <td data-label=""><a class="abtn abtn-primary abtn-sm" href="project-billing.php?id=<?php echo (int)$r['id']; ?>">Open billing</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
