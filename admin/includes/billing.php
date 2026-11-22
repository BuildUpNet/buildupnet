<?php
// Project billing helpers (owner only). Invoices, payments and the "received so far" total of a project.
const BILL_MODES = ['upi' => 'UPI', 'bank' => 'Bank transfer', 'cash' => 'Cash', 'cheque' => 'Cheque', 'other' => 'Other'];
const BILL_GST   = [0, 5, 12, 18];

function billingReady(): bool {
    static $r = null;
    if ($r === null) { global $conn; try { $conn->query("SELECT 1 FROM project_payments LIMIT 1")->free(); $conn->query("SELECT 1 FROM project_invoices LIMIT 1")->free(); $r = true; } catch (Throwable $e) { $r = false; } }
    return $r;
}
function billMoney($v): float { return max(0, min(99999999, round((float)str_replace([',', '₹', ' '], '', (string)$v), 2))); }
function billDate($v): ?string { $v = trim((string)$v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null; }

/** Keeps client_projects.advance_paid equal to the sum of the recorded payments. */
function billSyncProject(int $pid): void {
    global $conn;
    $st = $conn->prepare("UPDATE client_projects SET advance_paid = (SELECT COALESCE(SUM(amount),0) FROM project_payments WHERE project_id = ?), updated_at = NOW() WHERE id = ?");
    $st->bind_param('ii', $pid, $pid); $st->execute();
}
/** Money the project already shows as received before billing was used becomes the first payment, so nothing is lost. */
function billOpeningPayment(array $project, int $uid): void {
    global $conn;
    $pid = (int)$project['id'];
    $has = dbRow("SELECT 1 AS x FROM project_payments WHERE project_id = ? LIMIT 1", 'i', [$pid]);
    if ($has || (float)$project['advance_paid'] <= 0) return;
    $amt = (float)$project['advance_paid']; $d = substr((string)($project['confirmed_on'] ?: $project['created_at']), 0, 10); $n = 'Received before billing was used';
    $st = $conn->prepare("INSERT INTO project_payments (project_id, amount, paid_on, mode, note, created_by_id) VALUES (?,?,?,'other',?,?)");
    $st->bind_param('idssi', $pid, $amt, $d, $n, $uid); $st->execute();
}
function billInvoicePaid(int $invoiceId): float {
    return (float)(dbRow("SELECT COALESCE(SUM(amount),0) AS s FROM project_payments WHERE invoice_id = ?", 'i', [$invoiceId])['s'] ?? 0);
}
