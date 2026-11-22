<?php
// Printable invoice (owner only). Open it, then use the browser's Print > "Save as PDF". Built fresh from the database; nothing is stored.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/billing.php';
requireLogin();
requirePermission('billing.manage');

$id = (int)($_GET['id'] ?? 0);
$inv = $id ? dbRow("SELECT i.*, p.name AS project_name, p.project_code, p.client_name, p.client_company, p.client_phone, p.client_email FROM project_invoices i JOIN client_projects p ON p.id = i.project_id WHERE i.id = ?", 'i', [$id]) : null;
if (!$inv) { http_response_code(404); exit('Invoice not found.'); }
$items = dbRows("SELECT * FROM project_invoice_items WHERE invoice_id = ? ORDER BY id", 'i', [$id]);
$paid = billInvoicePaid($id); $due = max(0, round((float)$inv['total'] - $paid, 2));
$billTo = $inv['bill_to'] !== null && $inv['bill_to'] !== '' ? $inv['bill_to'] : trim((string)$inv['client_name'] . ' ' . (string)$inv['client_company']);
header('Cache-Control: private, no-store'); header('X-Robots-Tag: noindex, nofollow');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Invoice <?php echo clean((string)$inv['invoice_no']); ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;background:#f3f4f6}
.sheet{max-width:780px;margin:20px auto;background:#fff;padding:36px;box-shadow:0 1px 6px rgba(0,0,0,.1)}
.top{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;border-bottom:2px solid #1a56db;padding-bottom:16px}
h1{margin:0;font-size:1.5rem;color:#1a56db} .muted{color:#666;font-size:.9rem}
table{width:100%;border-collapse:collapse;margin-top:22px} th,td{padding:9px 8px;border-bottom:1px solid #e5e7eb;text-align:left;font-size:.95rem} th{background:#f9fafb} .r{text-align:right}
.tot td{border:0;padding:4px 8px} .grand td{font-weight:700;font-size:1.1rem;border-top:2px solid #222}
.bar{max-width:780px;margin:16px auto 0;padding:0 12px;display:flex;gap:10px}.bar button,.bar a{padding:10px 18px;border-radius:8px;border:0;background:#1a56db;color:#fff;font:inherit;text-decoration:none;cursor:pointer}
.stamp{display:inline-block;border:2px solid;padding:2px 10px;border-radius:6px;font-weight:700;transform:rotate(-4deg)}
@media(max-width:600px){.sheet{padding:18px;margin:10px}table{font-size:.85rem}}
@media print{body{background:#fff}.sheet{box-shadow:none;margin:0;max-width:none}.bar{display:none}}
</style></head><body>
<div class="bar"><button type="button" onclick="window.print()">Print / Save as PDF</button><a href="project-billing.php?id=<?php echo (int)$inv['project_id']; ?>">← Back</a></div>
<div class="sheet">
 <div class="top"><div><h1><?php echo clean(SITE_NAME); ?></h1><div class="muted"><?php echo clean(SITE_ADDRESS); ?><br><?php echo clean(SITE_PHONE); ?> · <?php echo clean(SITE_EMAIL); ?></div></div>
  <div style="text-align:right"><div style="font-size:1.3rem;font-weight:700">INVOICE</div><div><?php echo clean((string)$inv['invoice_no']); ?></div><div class="muted">Date: <?php echo clean(fmtDate($inv['invoice_date'])); ?><?php echo $inv['due_date'] ? '<br>Due: ' . clean(fmtDate($inv['due_date'])) : ''; ?></div>
  <?php if ($inv['status'] === 'cancelled'): ?><div class="stamp" style="color:#b91c1c">CANCELLED</div><?php elseif ($due <= 0): ?><div class="stamp" style="color:#15803d">PAID</div><?php endif; ?></div></div>
 <p style="margin:18px 0 0"><b>Bill to</b><br><?php echo clean($billTo) ?: '—'; ?><?php echo $inv['client_phone'] ? '<br><span class="muted">' . clean($inv['client_phone']) . '</span>' : ''; ?></p>
 <p class="muted" style="margin:10px 0 0">Project: <?php echo clean($inv['project_name']); ?><?php echo $inv['project_code'] ? ' (' . clean($inv['project_code']) . ')' : ''; ?></p>
 <div style="overflow-x:auto"><table><thead><tr><th>#</th><th>Description</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr></thead><tbody>
 <?php foreach ($items as $n => $it): ?><tr><td><?php echo $n + 1; ?></td><td><?php echo clean($it['description']); ?></td><td class="r"><?php echo clean((string)(float)$it['qty']); ?></td><td class="r"><?php echo inr($it['rate']); ?></td><td class="r"><?php echo inr($it['amount']); ?></td></tr><?php endforeach; ?>
 </tbody></table></div>
 <table class="tot" style="width:320px;margin-left:auto">
  <tr><td>Subtotal</td><td class="r"><?php echo inr($inv['subtotal']); ?></td></tr>
  <?php if ((float)$inv['gst_pct'] > 0): ?><tr><td>GST (<?php echo clean((string)(float)$inv['gst_pct']); ?>%)</td><td class="r"><?php echo inr($inv['gst_amount']); ?></td></tr><?php endif; ?>
  <tr class="grand"><td>Total</td><td class="r"><?php echo inr($inv['total']); ?></td></tr>
  <tr><td>Paid</td><td class="r"><?php echo inr($paid); ?></td></tr>
  <tr><td><b>Balance due</b></td><td class="r"><b><?php echo inr($due); ?></b></td></tr>
 </table>
 <?php if ($inv['note']): ?><p class="muted" style="margin-top:20px;white-space:pre-line"><?php echo clean((string)$inv['note']); ?></p><?php endif; ?>
 <p class="muted" style="margin-top:30px;text-align:center">This is a computer-generated invoice. Thank you for your business.</p>
</div></body></html>
