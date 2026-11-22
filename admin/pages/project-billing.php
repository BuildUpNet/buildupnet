<?php
// Billing of ONE project (owner only): invoices, payments received, balance. "Received" on the project is kept equal to the payments.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/billing.php';
requireLogin();
requirePermission('billing.manage');

$pid = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$project = $pid ? dbRow("SELECT * FROM client_projects WHERE id = ?", 'i', [$pid]) : null;
if (!$project) { http_response_code(404); exit('Project not found.'); }
$ready = billingReady();
$uid = currentUserId();
$today = date('Y-m-d');
$self = 'project-billing.php?id=' . $pid;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $act = (string)($_POST['action'] ?? '');
    $e = null; $ok = null;
    if (!$ready) $e = 'Billing is not switched on yet. Run upgrade-billing.sql in phpMyAdmin first.';

    elseif ($act === 'add_invoice') {
        $descs = (array)($_POST['desc'] ?? []); $qtys = (array)($_POST['qty'] ?? []); $rates = (array)($_POST['rate'] ?? []);
        $items = []; $sub = 0.0;
        for ($i = 0; $i < min(count($descs), 12); $i++) {
            $d = mb_substr(plainText((string)$descs[$i]), 0, 255); if ($d === '') continue;
            $q = max(0.01, min(100000, round((float)($qtys[$i] ?? 1), 2))); $r = billMoney($rates[$i] ?? 0);
            $a = round($q * $r, 2); if ($a <= 0) continue;
            $items[] = [$d, $q, $r, $a]; $sub += $a;
        }
        $gst = (float)($_POST['gst_pct'] ?? 0); if (!in_array((int)$gst, BILL_GST, true)) $gst = 0;
        $idate = billDate($_POST['invoice_date'] ?? '') ?? $today; $ddate = billDate($_POST['due_date'] ?? '');
        if ($ddate && $ddate < $idate) $e = 'Due date cannot be before the invoice date.';
        elseif (!$items) $e = 'Add at least one line with a description and an amount.';
        else {
            $gstAmt = round($sub * $gst / 100, 2); $total = round($sub + $gstAmt, 2);
            $billTo = mb_substr(plainText((string)($_POST['bill_to'] ?? '')), 0, 255); $note = mb_substr(plainText((string)($_POST['note'] ?? '')), 0, 500);
            $conn->begin_transaction();
            try {
                $st = $conn->prepare("INSERT INTO project_invoices (project_id, invoice_date, due_date, bill_to, gst_pct, subtotal, gst_amount, total, note, created_by_id) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $st->bind_param('isssddddsi', $pid, $idate, $ddate, $billTo, $gst, $sub, $gstAmt, $total, $note, $uid); $st->execute();
                $iid = (int)$conn->insert_id;
                $no = 'INV-' . date('Y', strtotime($idate)) . '-' . str_pad((string)$iid, 4, '0', STR_PAD_LEFT);
                $st = $conn->prepare("UPDATE project_invoices SET invoice_no = ? WHERE id = ?"); $st->bind_param('si', $no, $iid); $st->execute();
                $st = $conn->prepare("INSERT INTO project_invoice_items (invoice_id, description, qty, rate, amount) VALUES (?,?,?,?,?)");
                foreach ($items as [$d, $q, $r, $a]) { $st->bind_param('isddd', $iid, $d, $q, $r, $a); $st->execute(); }
                $conn->commit(); $ok = 'Invoice ' . $no . ' created.';
            } catch (Throwable $ex) { $conn->rollback(); error_log('invoice failed: ' . $ex->getMessage()); $e = 'Could not save the invoice.'; }
        }
    }

    elseif ($act === 'cancel_invoice') {
        $iid = (int)($_POST['invoice_id'] ?? 0);
        $inv = dbRow("SELECT id, status FROM project_invoices WHERE id = ? AND project_id = ?", 'ii', [$iid, $pid]);
        if (!$inv) $e = 'Invoice not found.';
        elseif (billInvoicePaid($iid) > 0) $e = 'This invoice already has payments. Delete those payments first.';
        else { $st = $conn->prepare("UPDATE project_invoices SET status = 'cancelled' WHERE id = ?"); $st->bind_param('i', $iid); $st->execute(); $ok = 'Invoice cancelled.'; }
    }

    elseif ($act === 'add_payment') {
        $amt = billMoney($_POST['amount'] ?? 0); $pd = billDate($_POST['paid_on'] ?? '');
        $mode = array_key_exists($_POST['mode'] ?? '', BILL_MODES) ? $_POST['mode'] : 'other';
        $ref = mb_substr(plainText((string)($_POST['reference'] ?? '')), 0, 120); $note = mb_substr(plainText((string)($_POST['note'] ?? '')), 0, 255);
        $iid = (int)($_POST['invoice_id'] ?? 0); $inv = null;
        if ($iid) { $inv = dbRow("SELECT id, total, status FROM project_invoices WHERE id = ? AND project_id = ?", 'ii', [$iid, $pid]); if (!$inv || $inv['status'] !== 'issued') $e = 'Choose an open invoice, or leave it as "Not for one invoice".'; }
        if (!$e) {
            if ($amt <= 0) $e = 'Enter the amount received.';
            elseif (!$pd || $pd > $today) $e = 'Choose the date the money was received (not a future date).';
            elseif ($inv && $amt > round((float)$inv['total'] - billInvoicePaid($iid), 2) + 0.001) $e = 'This is more than the balance of that invoice (' . inr((float)$inv['total'] - billInvoicePaid($iid)) . ').';
        }
        if (!$e) {
            billOpeningPayment($project, $uid);
            $iidN = $iid ?: null;
            $st = $conn->prepare("INSERT INTO project_payments (project_id, invoice_id, amount, paid_on, mode, reference, note, created_by_id) VALUES (?,?,?,?,?,?,?,?)");
            $st->bind_param('iidssssi', $pid, $iidN, $amt, $pd, $mode, $ref, $note, $uid); $st->execute();
            billSyncProject($pid); $ok = inr($amt) . ' payment saved.';
        }
    }

    elseif ($act === 'delete_payment') {
        $payId = (int)($_POST['payment_id'] ?? 0);
        $st = $conn->prepare("DELETE FROM project_payments WHERE id = ? AND project_id = ?"); $st->bind_param('ii', $payId, $pid); $st->execute();
        if ($st->affected_rows > 0) { billSyncProject($pid); $ok = 'Payment removed.'; } else $e = 'Payment not found.';
    }
    flashMessage($e ? 'error' : 'success', $e ?? $ok ?? 'Done.');
    header('Location: ' . $self); exit;
}

$invoices = $ready ? dbRows("SELECT i.*, (SELECT COALESCE(SUM(amount),0) FROM project_payments WHERE invoice_id = i.id) AS paid FROM project_invoices i WHERE i.project_id = ? ORDER BY i.id DESC", 'i', [$pid]) : [];
$payments = $ready ? dbRows("SELECT p.*, i.invoice_no FROM project_payments p LEFT JOIN project_invoices i ON i.id = p.invoice_id WHERE p.project_id = ? ORDER BY p.paid_on DESC, p.id DESC", 'i', [$pid]) : [];
$received = (float)$project['advance_paid']; $price = (float)$project['price'];
$invoiced = 0.0; foreach ($invoices as $i) if ($i['status'] === 'issued') $invoiced += (float)$i['total'];
$balance = max(0, $price - $received);
$openInv = array_values(array_filter($invoices, fn($i) => $i['status'] === 'issued' && round((float)$i['total'] - (float)$i['paid'], 2) > 0));
$billToDefault = trim(($project['client_name'] ?? '') . (($project['client_company'] ?? '') ? ', ' . $project['client_company'] : ''));

$pageTitle = 'Billing — ' . $project['name'];
include __DIR__ . '/../includes/admin-header.php';
?>
<?php renderFlash(); ?>
<?php if (!$ready): ?><div class="flash flash-error" style="background:#FFF6E5;border-left:4px solid #E6A23C;color:#7a5200;">Billing is not switched on yet. Run <b>upgrade-billing.sql</b> in phpMyAdmin once.</div><?php endif; ?>

<p style="margin:0 0 14px;"><a href="project-view.php?id=<?php echo $pid; ?>" style="color:var(--a-blue);">← <?php echo clean($project['name']); ?></a> · <a href="billing.php" style="color:var(--a-blue);">All billing</a></p>

<div class="stat-cards">
    <div class="stat-card"><div class="stat-card-icon blue"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div><div><div class="stat-card-num"><?php echo inr($price); ?></div><div class="stat-card-label">Project price</div></div></div>
    <div class="stat-card"><div class="stat-card-icon orange"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><div><div class="stat-card-num"><?php echo inr($invoiced); ?></div><div class="stat-card-label">Invoiced</div></div></div>
    <div class="stat-card"><div class="stat-card-icon green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-card-num"><?php echo inr($received); ?></div><div class="stat-card-label">Received</div></div></div>
    <div class="stat-card"><div class="stat-card-icon red"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div><div><div class="stat-card-num"><?php echo inr($balance); ?></div><div class="stat-card-label">Balance due</div></div></div>
</div>

<?php if ($ready): ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><h2>Invoices</h2></div>
    <div style="overflow-x:auto;"><table class="admin-table table-cards"><thead><tr><th>No.</th><th>Date</th><th>Total</th><th>Paid</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$invoices): ?><tr><td colspan="6"><div class="empty-state"><h3>No invoice yet</h3><p>Create the first one below.</p></div></td></tr><?php endif; ?>
    <?php foreach ($invoices as $i): $due = round((float)$i['total'] - (float)$i['paid'], 2);
        [$lbl, $cls] = $i['status'] === 'cancelled' ? ['Cancelled', 'abadge-grey'] : ($due <= 0 ? ['Paid', 'abadge-green'] : ((float)$i['paid'] > 0 ? ['Part paid', 'abadge-orange'] : ($i['due_date'] && $i['due_date'] < $today ? ['Overdue', 'abadge-red'] : ['Unpaid', 'abadge-orange']))); ?>
        <tr>
            <td data-label="No." class="td-title"><?php echo clean((string)$i['invoice_no']); ?></td>
            <td data-label="Date" class="td-muted"><?php echo clean(fmtDate($i['invoice_date'])); ?><?php echo $i['due_date'] ? '<div>Due ' . clean(fmtDate($i['due_date'])) . '</div>' : ''; ?></td>
            <td data-label="Total"><?php echo inr($i['total']); ?></td>
            <td data-label="Paid"><?php echo inr($i['paid']); ?></td>
            <td data-label="Status"><span class="abadge <?php echo $cls; ?>"><?php echo $lbl; ?></span></td>
            <td data-label="Actions"><div class="btn-group">
                <a class="abtn abtn-outline abtn-sm" href="invoice-print.php?id=<?php echo (int)$i['id']; ?>" target="_blank" rel="noopener">View / Print</a>
                <?php if ($i['status'] === 'issued' && (float)$i['paid'] <= 0) echo postButton($self, ['action' => 'cancel_invoice', 'invoice_id' => $i['id']], 'Cancel', 'abtn abtn-outline abtn-sm', 'Cancel this invoice?'); ?>
            </div></td>
        </tr>
    <?php endforeach; ?></tbody></table></div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><h2>Payments received</h2></div>
    <div class="card-body">
        <form method="POST" action="<?php echo clean($self); ?>"><?php echo csrfField(); ?><input type="hidden" name="action" value="add_payment"><input type="hidden" name="id" value="<?php echo $pid; ?>">
            <div class="bill-grid">
                <input type="text" inputmode="decimal" name="amount" placeholder="Amount ₹" required>
                <input type="date" name="paid_on" value="<?php echo $today; ?>" max="<?php echo $today; ?>" required>
                <select name="mode"><?php foreach (BILL_MODES as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo clean($v); ?></option><?php endforeach; ?></select>
                <select name="invoice_id"><option value="0">Not for one invoice</option><?php foreach ($openInv as $i): ?><option value="<?php echo (int)$i['id']; ?>"><?php echo clean($i['invoice_no']) . ' — due ' . clean(inr((float)$i['total'] - (float)$i['paid'])); ?></option><?php endforeach; ?></select>
                <input type="text" name="reference" maxlength="120" placeholder="Reference / UTR (optional)">
                <input type="text" name="note" maxlength="255" placeholder="Note (optional)">
                <button class="abtn abtn-primary" type="submit">Save payment</button>
            </div>
        </form>
    </div>
    <div style="overflow-x:auto;"><table class="admin-table table-cards"><thead><tr><th>Date</th><th>Amount</th><th>Mode</th><th>For</th><th>Reference</th><th></th></tr></thead><tbody>
    <?php if (!$payments): ?><tr><td colspan="6"><div class="empty-state"><h3>No payment recorded</h3></div></td></tr><?php endif; ?>
    <?php foreach ($payments as $p): ?>
        <tr><td data-label="Date" class="td-muted"><?php echo clean(fmtDate($p['paid_on'])); ?></td>
            <td data-label="Amount" class="td-title"><?php echo inr($p['amount']); ?></td>
            <td data-label="Mode"><?php echo clean(BILL_MODES[$p['mode']] ?? 'Other'); ?></td>
            <td data-label="For"><?php echo $p['invoice_no'] ? clean($p['invoice_no']) : '—'; ?></td>
            <td data-label="Reference" class="td-muted"><?php echo clean(trim((string)$p['reference'] . ' ' . (string)$p['note'])) ?: '—'; ?></td>
            <td data-label=""><?php echo postButton($self, ['action' => 'delete_payment', 'payment_id' => $p['id']], 'Delete', 'abtn abtn-outline abtn-sm', 'Delete this payment? The received amount of the project will go down.'); ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>

<div class="card">
    <div class="card-header"><h2>New invoice</h2></div>
    <div class="card-body">
        <form method="POST" action="<?php echo clean($self); ?>"><?php echo csrfField(); ?><input type="hidden" name="action" value="add_invoice"><input type="hidden" name="id" value="<?php echo $pid; ?>">
            <div class="bill-grid" style="margin-bottom:12px;">
                <label class="td-muted" style="display:flex;flex-direction:column;gap:4px;">Invoice date <input type="date" name="invoice_date" value="<?php echo $today; ?>"></label>
                <label class="td-muted" style="display:flex;flex-direction:column;gap:4px;">Due date <input type="date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>"></label>
                <label class="td-muted" style="display:flex;flex-direction:column;gap:4px;">GST <select name="gst_pct"><?php foreach (BILL_GST as $g): ?><option value="<?php echo $g; ?>"><?php echo $g ? $g . '%' : 'No GST'; ?></option><?php endforeach; ?></select></label>
                <label class="td-muted" style="display:flex;flex-direction:column;gap:4px;">Bill to <input type="text" name="bill_to" maxlength="255" value="<?php echo clean($billToDefault); ?>"></label>
            </div>
            <?php for ($n = 0; $n < 6; $n++): ?>
            <div class="bill-item">
                <input type="text" name="desc[]" maxlength="255" placeholder="Item <?php echo $n + 1; ?> — e.g. Website design (advance)">
                <input type="text" inputmode="decimal" name="qty[]" value="1" placeholder="Qty">
                <input type="text" inputmode="decimal" name="rate[]" placeholder="Rate ₹">
            </div>
            <?php endfor; ?>
            <div class="bill-grid" style="margin:6px 0 12px;grid-template-columns:1fr;"><input type="text" name="note" maxlength="500" placeholder="Note on the invoice (optional) — e.g. bank / UPI details"></div>
            <button class="abtn abtn-primary" type="submit">Create invoice</button>
        </form>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
