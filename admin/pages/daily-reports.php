<?php
// Daily progress reports of ALL developers in one place (owner / manager).
// Filter by date range, project and developer; also shows who has NOT sent a report yet for the chosen day.
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();
requirePermission('projects.view_all');

$ready = projFlowReady();
$today = date('Y-m-d');
$isDate = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false;
$from = $isDate($_GET['from'] ?? null) ? $_GET['from'] : $today;
$to   = $isDate($_GET['to'] ?? null)   ? $_GET['to']   : $from;
if ($to < $from) $to = $from;
if ((strtotime($to) - strtotime($from)) > 92 * 86400) $from = date('Y-m-d', strtotime($to . ' -92 days'));   // at most about 3 months at a time
$fProject = (int)($_GET['project'] ?? 0);
$fDev     = (int)($_GET['dev'] ?? 0);

$rows = []; $missing = []; $totalHours = 0.0;
if ($ready) {
    $where = "pu.kind = 'daily' AND pu.report_date BETWEEN ? AND ?"; $types = 'ss'; $params = [$from, $to];
    if ($fProject) { $where .= " AND pu.project_id = ?"; $types .= 'i'; $params[] = $fProject; }
    if ($fDev)     { $where .= " AND pu.user_id = ?";    $types .= 'i'; $params[] = $fDev; }
    $rows = dbRows("SELECT pu.*, u.name AS who, p.name AS project_name, p.project_code, p.progress_pct AS project_pct
                    FROM project_updates pu JOIN client_projects p ON p.id = pu.project_id LEFT JOIN admin_users u ON u.id = pu.user_id
                    WHERE $where ORDER BY pu.report_date DESC, u.name, p.name LIMIT 500", $types, $params);
    foreach ($rows as $r) $totalHours += (float)$r['hours'];
    if ($from === $to) {      // one day chosen: who has not reported yet (developers on projects that are in progress)
        $mw = ''; $mt = 's'; $mp = [$from];
        if ($fProject) { $mw .= " AND pd.project_id = ?"; $mt .= 'i'; $mp[] = $fProject; }
        if ($fDev)     { $mw .= " AND pd.user_id = ?";    $mt .= 'i'; $mp[] = $fDev; }
        $missing = dbRows("SELECT au.name AS who, p.id AS project_id, p.name AS project_name
                           FROM project_developers pd JOIN admin_users au ON au.id = pd.user_id AND au.role = 'developer' AND au.is_active = 1
                           JOIN client_projects p ON p.id = pd.project_id AND p.status = 'in_progress'
                           LEFT JOIN project_updates r ON r.project_id = pd.project_id AND r.user_id = pd.user_id AND r.kind = 'daily' AND r.report_date = ?
                           WHERE r.id IS NULL $mw ORDER BY au.name, p.name", $mt, $mp);
    }
}
$projectsAll = dbRows("SELECT id, name FROM client_projects ORDER BY name LIMIT 500");
$devsAll = staffList(['developer']);
$devCount = count(array_unique(array_map(fn($r) => (int)$r['user_id'], $rows)));
$qs = fn(array $o) => '?' . http_build_query(array_merge(['project' => $fProject ?: '', 'dev' => $fDev ?: ''], $o));

$pageTitle = 'Daily Reports';
include __DIR__ . '/../includes/admin-header.php';
?>
<?php renderFlash(); ?>
<?php if (!$ready): ?>
    <div class="flash flash-error" style="background:#FFF6E5;border-left:4px solid #E6A23C;color:#7a5200;">Daily reports are switched off on this server. Run <b>upgrade-project-flow.sql</b> in phpMyAdmin once, then developers can send reports and you will see them here.</div>
<?php endif; ?>

<div class="stat-cards">
    <div class="stat-card"><div class="stat-card-icon blue"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
        <div><div class="stat-card-num"><?php echo count($rows); ?></div><div class="stat-card-label">Reports sent</div></div></div>
    <div class="stat-card"><div class="stat-card-icon green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
        <div><div class="stat-card-num"><?php echo rtrim(rtrim(number_format($totalHours, 1), '0'), '.') ?: '0'; ?></div><div class="stat-card-label">Hours reported</div></div></div>
    <div class="stat-card"><div class="stat-card-icon orange"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
        <div><div class="stat-card-num"><?php echo $devCount; ?></div><div class="stat-card-label">Developers reporting</div></div></div>
    <?php if ($from === $to): ?>
    <div class="stat-card"><div class="stat-card-icon red"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
        <div><div class="stat-card-num"><?php echo count($missing); ?></div><div class="stat-card-label">Not sent yet</div></div></div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h2>Daily reports<?php echo $from === $to ? ' — ' . clean(fmtDate($from)) : ' — ' . clean(fmtDate($from)) . ' to ' . clean(fmtDate($to)); ?></h2>
        <div class="btn-group">
            <a class="abtn abtn-outline abtn-sm" href="<?php echo clean($qs(['from' => $today, 'to' => $today])); ?>">Today</a>
            <a class="abtn abtn-outline abtn-sm" href="<?php echo clean($qs(['from' => date('Y-m-d', strtotime('-1 day')), 'to' => date('Y-m-d', strtotime('-1 day'))])); ?>">Yesterday</a>
            <a class="abtn abtn-outline abtn-sm" href="<?php echo clean($qs(['from' => date('Y-m-d', strtotime('-6 days')), 'to' => $today])); ?>">Last 7 days</a>
        </div>
    </div>
    <form method="GET" class="filter-bar">
        <label class="td-muted" style="display:flex;align-items:center;gap:6px;">From <input type="date" name="from" value="<?php echo clean($from); ?>" max="<?php echo $today; ?>"></label>
        <label class="td-muted" style="display:flex;align-items:center;gap:6px;">To <input type="date" name="to" value="<?php echo clean($to); ?>" max="<?php echo $today; ?>"></label>
        <select name="project"><option value="0">All projects</option>
            <?php foreach ($projectsAll as $p): ?><option value="<?php echo (int)$p['id']; ?>" <?php echo $fProject === (int)$p['id'] ? 'selected' : ''; ?>><?php echo clean($p['name']); ?></option><?php endforeach; ?></select>
        <select name="dev"><option value="0">All developers</option>
            <?php foreach ($devsAll as $d): ?><option value="<?php echo (int)$d['id']; ?>" <?php echo $fDev === (int)$d['id'] ? 'selected' : ''; ?>><?php echo clean($d['name']); ?></option><?php endforeach; ?></select>
        <button type="submit" class="abtn abtn-outline">Show</button>
    </form>
    <div style="overflow-x:auto;">
        <table class="admin-table table-cards">
            <thead><tr><th>Date</th><th>Developer</th><th>Project</th><th>Work done</th><th>Hours</th><th>Project %</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6"><div class="empty-state"><h3>No reports for this selection</h3><p>Developers send them from the project page (project must be "In progress").</p></div></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Date" class="td-muted"><?php echo clean(fmtDate($r['report_date'])); ?></td>
                    <td data-label="Developer" class="td-title"><?php echo clean((string)($r['who'] ?? '—')); ?></td>
                    <td data-label="Project"><a href="project-view.php?id=<?php echo (int)$r['project_id']; ?>" style="color:var(--a-blue);"><?php echo clean($r['project_name']); ?></a></td>
                    <td data-label="Work done" style="white-space:pre-line;max-width:420px;"><?php echo clean((string)$r['note']); ?></td>
                    <td data-label="Hours"><?php echo $r['hours'] !== null ? clean((string)(float)$r['hours']) : '—'; ?></td>
                    <td data-label="Project %"><?php echo $r['progress_pct'] !== null ? (int)$r['progress_pct'] . '%' : '—'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($from === $to && $ready): ?>
<div class="card" style="margin-top:20px;">
    <div class="card-header"><h2>Not sent yet (<?php echo count($missing); ?>)</h2></div>
    <div class="card-body">
        <?php if (!$missing): ?><p class="td-muted" style="margin:0;">Every developer on a project in progress has sent a report for this day.</p>
        <?php else: ?><ul style="list-style:none;margin:0;padding:0;display:grid;gap:8px;">
            <?php foreach ($missing as $m): ?><li><b><?php echo clean($m['who']); ?></b> — <a href="project-view.php?id=<?php echo (int)$m['project_id']; ?>" style="color:var(--a-blue);"><?php echo clean($m['project_name']); ?></a></li><?php endforeach; ?>
        </ul><?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
