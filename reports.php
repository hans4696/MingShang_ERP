<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema_config.php';

$reports = [
    'low_stock' => [
        'title' => 'Low Stock Reorder Alerts',
        'category' => 'JOIN + Aggregate (SUM / HAVING)',
        'ur' => 'UR 4.3 & UR 7.3',
        'description' => 'Identifies all Raw Materials whose total remaining FIFO stock in INVENTORY is at or below their safety reorder_level.',
        'sql' => "SELECT rm.material_id,
       rm.material_name,
       rm.unit_of_measure,
       rm.reorder_level,
       COALESCE(SUM(i.remaining_quantity), 0) AS current_stock,
       (rm.reorder_level - COALESCE(SUM(i.remaining_quantity), 0)) AS shortage_qty,
       COUNT(i.inventory_id) AS active_lots
FROM RAW_MATERIAL rm
LEFT JOIN INVENTORY i
       ON i.material_id = rm.material_id
      AND i.item_type = 'RAW_MATERIAL'
      AND i.remaining_quantity > 0
GROUP BY rm.material_id, rm.material_name, rm.unit_of_measure, rm.reorder_level
HAVING COALESCE(SUM(i.remaining_quantity), 0) <= rm.reorder_level
ORDER BY shortage_qty DESC, rm.material_id ASC;",
    ],
    'supplier_iqc' => [
        'title' => 'Supplier IQC Defect Rates',
        'category' => 'Multi-Table JOIN + Aggregate (COUNT / SUM)',
        'ur' => 'UR 6.2',
        'description' => 'Evaluates vendor quality performance by aggregating IQC sample sizes, defects found, and pass/reject counts per Supplier.',
        'sql' => "SELECT s.supplier_id,
       s.supplier_name,
       COUNT(iqc.iqc_id) AS total_inspections,
       SUM(iqc.sample_size_inspected) AS total_sampled,
       SUM(iqc.defects_found) AS total_defects,
       ROUND(
           CASE WHEN SUM(iqc.sample_size_inspected) > 0
                THEN (SUM(iqc.defects_found) / SUM(iqc.sample_size_inspected)) * 100
                ELSE 0 END, 2
       ) AS defect_rate_pct,
       SUM(CASE WHEN iqc.overall_result = 'REJECT' THEN 1 ELSE 0 END) AS rejected_lots
FROM SUPPLIER s
JOIN PURCHASE_ORDER po ON po.supplier_id = s.supplier_id
JOIN IQC_INSPECTION iqc ON iqc.po_id = po.po_id
GROUP BY s.supplier_id, s.supplier_name
ORDER BY defect_rate_pct DESC, total_inspections DESC;",
    ],
    'overdue_ar' => [
        'title' => 'Overdue Customer AR Invoices',
        'category' => 'JOIN + Date Filter + Nested Subquery',
        'ur' => 'UR 10.2',
        'description' => 'Lists all UNPAID or PARTIAL Accounts Receivable invoices past their due_date, flagging invoices above the overall average billed amount.',
        'sql' => "SELECT ar.ar_invoice_id,
       ar.so_id,
       ar.do_id,
       c.company_name,
       c.credit_terms,
       ar.invoice_date,
       ar.due_date,
       DATEDIFF(CURDATE(), ar.due_date) AS days_overdue,
       ar.total_billed,
       ar.payment_status,
       CASE
           WHEN ar.total_billed > (SELECT AVG(total_billed) FROM ACCOUNTS_RECEIVABLE_INVOICE)
           THEN 'ABOVE AVG'
           ELSE 'STANDARD'
       END AS value_tier
FROM ACCOUNTS_RECEIVABLE_INVOICE ar
JOIN SALES_ORDER so ON so.so_id = ar.so_id
JOIN CUSTOMER c ON c.customer_id = so.customer_id
WHERE ar.payment_status IN ('UNPAID', 'PARTIAL')
  AND ar.due_date < CURDATE()
ORDER BY days_overdue DESC, ar.total_billed DESC;",
        'oracle_sql' => "SELECT ar.ar_invoice_id,
       ar.so_id,
       ar.do_id,
       c.company_name,
       c.credit_terms,
       ar.invoice_date,
       ar.due_date,
       (TRUNC(SYSDATE) - ar.due_date) AS days_overdue,
       ar.total_billed,
       ar.payment_status,
       CASE
           WHEN ar.total_billed > (SELECT AVG(total_billed) FROM ACCOUNTS_RECEIVABLE_INVOICE)
           THEN 'ABOVE AVG'
           ELSE 'STANDARD'
       END AS value_tier
FROM ACCOUNTS_RECEIVABLE_INVOICE ar
JOIN SALES_ORDER so ON so.so_id = ar.so_id
JOIN CUSTOMER c ON c.customer_id = so.customer_id
WHERE ar.payment_status IN ('UNPAID', 'PARTIAL')
  AND ar.due_date < TRUNC(SYSDATE)
ORDER BY days_overdue DESC, ar.total_billed DESC;",
    ],
    'ap_3way_audit' => [
        'title' => '3-Way Match AP Audit',
        'category' => '6-Table JOIN + Aggregate',
        'ur' => 'UR 10.1 & BR 7.3',
        'description' => 'Cross-checks Accounts Payable Vouchers against Purchase Orders, GRNs, IQC results, and approving Finance managers.',
        'sql' => "SELECT ap.ap_voucher_id,
       ap.supplier_invoice_no,
       s.supplier_name,
       po.po_id,
       po.total_cost AS po_total_cost,
       ap.invoice_amount,
       (ap.invoice_amount - po.total_cost) AS variance_rm,
       grn.grn_id,
       COUNT(grnl.line_no) AS grn_lines_matched,
       SUM(CASE WHEN iqc.overall_result IN ('PASS', 'CONDITIONAL_PASS') THEN 1 ELSE 0 END) AS iqc_accepted_lines,
       CONCAT(e.first_name, ' ', e.last_name) AS approved_by_name,
       ap.payment_status,
       ap.payment_due_date
FROM ACCOUNTS_PAYABLE_VOUCHER ap
JOIN PURCHASE_ORDER po ON po.po_id = ap.po_id
JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = ap.grn_id
LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id
LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id
JOIN EMPLOYEE e ON e.emp_id = ap.approved_by
GROUP BY ap.ap_voucher_id, ap.supplier_invoice_no, s.supplier_name,
         po.po_id, po.total_cost, ap.invoice_amount, grn.grn_id,
         e.first_name, e.last_name, ap.payment_status, ap.payment_due_date
ORDER BY ap.payment_due_date ASC;",
        'oracle_sql' => "SELECT ap.ap_voucher_id,
       ap.supplier_invoice_no,
       s.supplier_name,
       po.po_id,
       po.total_cost AS po_total_cost,
       ap.invoice_amount,
       (ap.invoice_amount - po.total_cost) AS variance_rm,
       grn.grn_id,
       COUNT(grnl.line_no) AS grn_lines_matched,
       SUM(CASE WHEN iqc.overall_result IN ('PASS', 'CONDITIONAL_PASS') THEN 1 ELSE 0 END) AS iqc_accepted_lines,
       (e.first_name || ' ' || e.last_name) AS approved_by_name,
       ap.payment_status,
       ap.payment_due_date
FROM ACCOUNTS_PAYABLE_VOUCHER ap
JOIN PURCHASE_ORDER po ON po.po_id = ap.po_id
JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = ap.grn_id
LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id
LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id
JOIN EMPLOYEE e ON e.emp_id = ap.approved_by
GROUP BY ap.ap_voucher_id, ap.supplier_invoice_no, s.supplier_name,
         po.po_id, po.total_cost, ap.invoice_amount, grn.grn_id,
         e.first_name, e.last_name, ap.payment_status, ap.payment_due_date
ORDER BY ap.payment_due_date ASC;",
    ],
    'mo_scrap_variance' => [
        'title' => 'MO Scrap Variance (AMR vs. Planned BOM)',
        'category' => 'Multi-Table JOIN + Nested Calculation',
        'ur' => 'UR 4.3 & BR 4.5',
        'description' => 'Compares unplanned scrap replenishment quantities requested via AMR against planned BOM material usage per Manufacturing Order.',
        'sql' => "SELECT mo.mo_id,
       p.product_name,
       mo.planned_quantity,
       rm.material_id,
       rm.material_name,
       ROUND(bd.quantity_required * mo.planned_quantity, 2) AS planned_bom_qty,
       COALESCE(SUM(amr.quantity_requested), 0) AS total_amr_scrap_qty,
       ROUND(
           (COALESCE(SUM(amr.quantity_requested), 0) / NULLIF(bd.quantity_required * mo.planned_quantity, 0)) * 100,
           2
       ) AS scrap_variance_pct,
       COUNT(amr.amr_id) AS amr_count
FROM MANUFACTURING_ORDER mo
JOIN PRODUCT p ON p.product_id = mo.product_id
JOIN BOM_DETAIL bd ON bd.bom_id = mo.bom_id
JOIN RAW_MATERIAL rm ON rm.material_id = bd.material_id
JOIN ADDITIONAL_MATERIAL_REQUISITION amr
     ON amr.mo_id = mo.mo_id
    AND amr.material_id = bd.material_id
GROUP BY mo.mo_id, p.product_name, mo.planned_quantity,
         rm.material_id, rm.material_name, bd.quantity_required
ORDER BY scrap_variance_pct DESC;",
    ],
    'above_avg_customers' => [
        'title' => 'High-Value B2B Customers (Nested Subquery)',
        'category' => 'Nested Subquery + GROUP BY / HAVING',
        'ur' => 'UR 2.3',
        'description' => 'Finds B2B customers whose total Sales Order revenue exceeds the average customer order value across the company.',
        'sql' => "SELECT c.customer_id,
       c.company_name,
       c.credit_terms,
       COUNT(so.so_id) AS order_count,
       SUM(so.total_amount) AS total_revenue_rm
FROM CUSTOMER c
JOIN SALES_ORDER so ON so.customer_id = c.customer_id
WHERE so.order_status <> 'CANCELLED'
GROUP BY c.customer_id, c.company_name, c.credit_terms
HAVING SUM(so.total_amount) >= (
    SELECT AVG(cust_total)
    FROM (
        SELECT SUM(total_amount) AS cust_total
        FROM SALES_ORDER
        WHERE order_status <> 'CANCELLED'
        GROUP BY customer_id
    ) AS customer_totals
)
ORDER BY total_revenue_rm DESC;",
        'oracle_sql' => "SELECT c.customer_id,
       c.company_name,
       c.credit_terms,
       COUNT(so.so_id) AS order_count,
       SUM(so.total_amount) AS total_revenue_rm
FROM CUSTOMER c
JOIN SALES_ORDER so ON so.customer_id = c.customer_id
WHERE so.order_status <> 'CANCELLED'
GROUP BY c.customer_id, c.company_name, c.credit_terms
HAVING SUM(so.total_amount) >= (
    SELECT AVG(cust_total)
    FROM (
        SELECT SUM(total_amount) AS cust_total
        FROM SALES_ORDER
        WHERE order_status <> 'CANCELLED'
        GROUP BY customer_id
    ) customer_totals
)
ORDER BY total_revenue_rm DESC;",
    ],
    'fifo_valuation' => [
        'title' => 'FIFO Inventory Valuation by Item Type & Zone',
        'category' => 'LEFT JOIN + Aggregate (SUM / COUNT)',
        'ur' => 'UR 7.3',
        'description' => 'Summarizes active warehouse inventory batches, oldest FIFO inbound date, and total valuation across storage locations.',
        'sql' => "SELECT i.item_type,
       i.storage_location,
       COUNT(i.inventory_id) AS lot_count,
       SUM(i.remaining_quantity) AS total_units_remaining,
       MIN(i.inbound_date) AS oldest_fifo_date,
       ROUND(SUM(
           i.remaining_quantity * COALESCE(rm.unit_cost, p.unit_price, 0)
       ), 2) AS estimated_value_rm
FROM INVENTORY i
LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
LEFT JOIN PRODUCT p ON p.product_id = i.product_id
WHERE i.remaining_quantity > 0
GROUP BY i.item_type, i.storage_location
ORDER BY i.item_type ASC, estimated_value_rm DESC;",
    ],
    'active_approvers' => [
        'title' => 'Authorized Active Approvers (BR 1.3)',
        'category' => 'JOIN + Filter (Staffing Governance)',
        'ur' => 'UR 1.2 & BR 1.3',
        'description' => 'Lists active supervisory/managerial employees authorized to approve PRs, AMRs, IQC sign-offs, and AP vouchers.',
        'sql' => "SELECT e.emp_id,
       CONCAT(e.first_name, ' ', e.last_name) AS employee_name,
       d.dept_name,
       e.job_title,
       e.email,
       e.employment_status
FROM EMPLOYEE e
JOIN DEPARTMENT d ON d.dept_id = e.dept_id
WHERE e.employment_status = 'ACTIVE'
  AND (
      e.job_title LIKE '%Manager%'
      OR e.job_title LIKE '%Supervisor%'
      OR e.job_title LIKE '%Head%'
      OR e.job_title LIKE '%Lead%'
      OR e.job_title LIKE '%Director%'
  )
ORDER BY d.dept_name ASC, e.emp_id ASC;",
        'oracle_sql' => "SELECT e.emp_id,
       (e.first_name || ' ' || e.last_name) AS employee_name,
       d.dept_name,
       e.job_title,
       e.email,
       e.employment_status
FROM EMPLOYEE e
JOIN DEPARTMENT d ON d.dept_id = e.dept_id
WHERE e.employment_status = 'ACTIVE'
  AND (
      e.job_title LIKE '%Manager%'
      OR e.job_title LIKE '%Supervisor%'
      OR e.job_title LIKE '%Head%'
      OR e.job_title LIKE '%Lead%'
      OR e.job_title LIKE '%Director%'
  )
ORDER BY d.dept_name ASC, e.emp_id ASC;",
    ],
];

$selectedKey = (string) ($_GET['report'] ?? 'low_stock');
if (!isset($reports[$selectedKey])) {
    $selectedKey = 'low_stock';
}
$activeReport = $reports[$selectedKey];

$rows  = [];
$error = null;
$execMs = 0.0;

try {
    $db = get_db();
    $start = microtime(true);
    $res = $db->query($activeReport['sql']);
    $execMs = round((microtime(true) - $start) * 1000, 2);
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$pageTitle  = 'Complex Queries & Reports — Ming Shang ERP';
$activePage = 'reports';
$activeDept = '';

require __DIR__ . '/nav.php';
?>

<main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

  <!-- Header -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-lg font-semibold text-slate-900">Complex SQL Queries &amp; Operational Reports</h1>
        <p class="text-xs text-slate-500 mt-0.5">
          Pre-built analytical queries demonstrating multi-table <span class="font-mono text-slate-700">JOIN</span>s, aggregate functions (<span class="font-mono text-slate-700">COUNT</span>, <span class="font-mono text-slate-700">SUM</span>, <span class="font-mono text-slate-700">AVG</span>), <span class="font-mono text-slate-700">GROUP BY / HAVING</span>, and nested subqueries against live <span class="font-mono text-slate-700">ming_shang_erp</span> data.
        </p>
      </div>
      <span class="px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
        <?= count($reports) ?> Pre-Built Reports
      </span>
    </div>

    <!-- Report Selector Buttons -->
    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
      <?php foreach ($reports as $key => $rep):
        $isSelected = ($key === $selectedKey);
      ?>
        <a href="reports.php?report=<?= urlencode($key) ?>"
           class="p-3 rounded-xl border text-left transition flex flex-col justify-between gap-1.5 <?= $isSelected ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-slate-50/70 text-slate-700 border-slate-200 hover:bg-white hover:border-indigo-300' ?>">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold leading-snug"><?= htmlspecialchars($rep['title'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="flex items-center justify-between gap-1 text-[10px]">
            <span class="<?= $isSelected ? 'text-indigo-100' : 'text-slate-500' ?>"><?= htmlspecialchars($rep['category'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-1.5 py-0.5 rounded font-semibold <?= $isSelected ? 'bg-white/20 text-white' : 'bg-white border border-slate-200 text-slate-600' ?>"><?= htmlspecialchars($rep['ur'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Active Report SQL Viewer -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2">
          <h2 class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($activeReport['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200"><?= htmlspecialchars($activeReport['category'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($activeReport['description'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="flex items-center gap-2">
        <div class="inline-flex p-0.5 rounded-lg bg-slate-200/80 border border-slate-200" role="group" aria-label="SQL Dialect">
          <button type="button" data-report-dialect="mysql" class="report-dialect-btn px-2.5 py-1 rounded-md text-xs font-semibold transition">MySQL</button>
          <button type="button" data-report-dialect="oracle" class="report-dialect-btn px-2.5 py-1 rounded-md text-xs font-semibold transition">Oracle XE 21c</button>
        </div>
        <button type="button" id="btnCopyReportSql" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
          Copy SQL
        </button>
      </div>
    </div>
    <div class="p-4 bg-slate-900 overflow-x-auto">
      <pre id="reportSqlCode" class="text-xs text-sky-300 font-mono leading-relaxed whitespace-pre"><?= htmlspecialchars($activeReport['sql'], ENT_QUOTES, 'UTF-8') ?></pre>
    </div>
  </section>

  <!-- Live Results Table -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200/80 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <h3 class="text-sm font-semibold text-slate-900">Query Results</h3>
        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
          <?= count($rows) ?> row<?= count($rows) === 1 ? '' : 's' ?>
        </span>
      </div>
      <span class="text-xs text-slate-400 font-mono">Execution time: <?= $execMs ?> ms</span>
    </div>

    <?php if ($error !== null): ?>
      <div class="p-5">
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 font-mono">
          <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
      </div>
    <?php elseif (empty($rows)): ?>
      <div class="px-5 py-10 text-center text-xs text-slate-400">
        Query executed successfully with <span class="font-semibold text-slate-600">0 matching rows</span>. Insert sample records across departments to populate this report!
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
          <thead class="bg-slate-50">
            <tr>
              <?php foreach (array_keys($rows[0]) as $col): ?>
                <th class="px-4 py-2.5 text-left font-mono text-[11px] uppercase tracking-wider text-slate-500 whitespace-nowrap">
                  <?= htmlspecialchars((string) $col, ENT_QUOTES, 'UTF-8') ?>
                </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            <?php foreach ($rows as $row): ?>
              <tr class="hover:bg-blue-50/40 transition">
                <?php foreach ($row as $col => $val): ?>
                  <td class="px-4 py-2.5 whitespace-nowrap text-slate-700">
                    <?php if ($val === null): ?>
                      <span class="text-slate-300 italic font-mono">NULL</span>
                    <?php elseif (isset(CLICKABLE_ID_MAP[$col])):
                      $map = CLICKABLE_ID_MAP[$col];
                      $href = ($col === 'lot_number' || $col === 'inventory_id')
                        ? 'tracker.php?tab=lot&lot=' . urlencode((string) $val)
                        : 'tracker.php?type=' . urlencode($map['table']) . '&id=' . urlencode((string) $val);
                    ?>
                      <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" class="font-mono font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200/80 px-2 py-0.5 rounded-md transition">
                        <?= htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') ?>
                      </a>
                    <?php else: ?>
                      <?= htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</main>

<script>
(() => {
  const mysqlSql = <?= json_encode($activeReport['sql']) ?>;
  const oracleSql = <?= json_encode($activeReport['oracle_sql'] ?? $activeReport['sql']) ?>;
  let dialect = localStorage.getItem('ms_erp_sql_dialect') || 'mysql';

  const codeEl = document.getElementById('reportSqlCode');
  const btns = document.querySelectorAll('.report-dialect-btn');

  function applyDialect() {
    if (codeEl) codeEl.textContent = dialect === 'oracle' ? oracleSql : mysqlSql;
    btns.forEach((b) => {
      const isAct = b.dataset.reportDialect === dialect;
      b.className = `report-dialect-btn px-2.5 py-1 rounded-md text-xs font-semibold transition ${
        isAct ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
      }`;
    });
  }

  btns.forEach((b) => {
    b.addEventListener('click', () => {
      dialect = b.dataset.reportDialect;
      localStorage.setItem('ms_erp_sql_dialect', dialect);
      applyDialect();
    });
  });

  applyDialect();

  document.getElementById('btnCopyReportSql')?.addEventListener('click', async (e) => {
    const code = codeEl?.textContent || '';
    try {
      await navigator.clipboard.writeText(code);
      e.target.textContent = 'Copied!';
      setTimeout(() => (e.target.textContent = 'Copy SQL'), 1400);
    } catch {
      e.target.textContent = 'Copy Failed';
    }
  });
})();
</script>
</body>
</html>
