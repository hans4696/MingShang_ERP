-- =============================================================================
-- Ming Shang Technology (Malaysia) Sdn. Bhd. — SQL Queries for Oracle XE 21c
-- Covers:
--   Part 1: Standard CRUD & Constraint Testing Queries (Oracle Syntax)
--   Part 2: 8 Complex Analytical Reports (JOIN, Aggregate, GROUP BY/HAVING, Nested Subqueries)
--   Part 3: End-to-End Workflow & Bidirectional Lot Traceability Queries
-- =============================================================================

-- =============================================================================
-- PART 1: SAMPLE CRUD OPERATIONS (ORACLE XE 21c SYNTAX)
-- Differences from MySQL website preview:
--   1. No backticks (`)
--   2. Use TO_DATE('YYYY-MM-DD', 'YYYY-MM-DD') / TO_TIMESTAMP(...) for dates
--   3. Use || instead of 3-argument CONCAT()
-- =============================================================================

-- 1.1 INSERT with TO_DATE (Sales Order — UR 2.2)
INSERT INTO SALES_ORDER (
    so_id, customer_id, sales_rep_id, order_date, promised_delivery_date, total_amount, order_status
) VALUES (
    'SO-2026-999',
    'CUST-001',
    'EMP-002',
    TO_DATE('2026-12-15', 'YYYY-MM-DD'),
    TO_DATE('2026-12-30', 'YYYY-MM-DD'),
    37000.00,
    'CONFIRMED'
);

-- 1.2 UPDATE Order Status (Sales / PMC — UR 2.2 / UR 4.2)
UPDATE SALES_ORDER
SET order_status = 'IN_PLANNING'
WHERE so_id = 'SO-2026-999';

-- 1.3 SEARCH / SELECT with LIKE (HR Employee Search — UR 1.2)
SELECT emp_id,
       first_name || ' ' || last_name AS full_name,
       dept_id,
       job_title,
       employment_status
FROM EMPLOYEE
WHERE employment_status = 'ACTIVE'
  AND UPPER(job_title) LIKE '%MANAGER%'
ORDER BY emp_id ASC;

-- 1.4 DELETE Test Record
DELETE FROM SALES_ORDER
WHERE so_id = 'SO-2026-999';

ROLLBACK;


-- =============================================================================
-- PART 2: 8 COMPLEX QUERIES & OPERATIONAL REPORTS (ORACLE XE 21c)
-- Converted from reports.php to strictly comply with Oracle XE 21c SQL
-- =============================================================================

-- Report 1: Low Stock Reorder Alerts (LEFT JOIN + SUM + GROUP BY + HAVING) [UR 4.3 & UR 7.3]
SELECT rm.material_id,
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
ORDER BY shortage_qty DESC, rm.material_id ASC;


-- Report 2: Supplier IQC Defect Rates (Multi-Table JOIN + COUNT / SUM) [UR 6.2]
SELECT s.supplier_id,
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
ORDER BY defect_rate_pct DESC, total_inspections DESC;


-- Report 3: Overdue Customer AR Invoices (Oracle TRUNC(SYSDATE) + Nested Subquery) [UR 10.2]
-- [Oracle Conversion]: Replaced MySQL DATEDIFF(CURDATE(), due_date) with TRUNC(SYSDATE) - ar.due_date
SELECT ar.ar_invoice_id,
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
ORDER BY days_overdue DESC, ar.total_billed DESC;


-- Report 4: 3-Way Match AP Audit (6-Table JOIN + Aggregate) [UR 10.1 & BR 7.3]
-- [Oracle Conversion]: Replaced 3-arg CONCAT() with || string concatenation
SELECT ap.ap_voucher_id,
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
ORDER BY ap.payment_due_date ASC;


-- Report 5: MO Scrap Variance — AMR vs. Planned BOM (Multi-Table JOIN + Aggregate) [UR 4.3 & BR 4.5]
SELECT mo.mo_id,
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
ORDER BY scrap_variance_pct DESC;


-- Report 6: High-Value B2B Customers (Nested Subquery + GROUP BY / HAVING) [UR 2.3]
-- [Oracle Conversion]: Removed AS before derived table alias (Oracle forbids AS on table aliases)
SELECT c.customer_id,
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
ORDER BY total_revenue_rm DESC;


-- Report 7: FIFO Inventory Valuation by Item Type & Storage Location (LEFT JOIN + SUM / MIN) [UR 7.3]
SELECT i.item_type,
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
ORDER BY i.item_type ASC, estimated_value_rm DESC;


-- Report 8: Authorized Active Approvers (BR 1.3 Staffing Governance) [UR 1.2]
-- [Oracle Conversion]: Replaced 3-arg CONCAT() with || string concatenation
SELECT e.emp_id,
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
ORDER BY d.dept_name ASC, e.emp_id ASC;


-- =============================================================================
-- PART 3: WORKFLOW & BIDIRECTIONAL LOT TRACEABILITY QUERIES (ORACLE XE 21c)
-- =============================================================================

-- 3.1 Forward End-to-End Sales Order Trace (Branch A Procurement + Branch B Production/Fulfillment)
SELECT so.so_id,
       c.company_name,
       so.order_status,
       pr.pr_id,
       po.po_id,
       iqc.iqc_id,
       grn.grn_id,
       rmin.rm_in_id,
       ap.ap_voucher_id,
       mo.mo_id,
       mrf.mrf_id,
       fqc.fqc_id,
       fgrn.fg_in_id,
       fg_inv.lot_number AS fg_lot,
       d.do_id,
       fgout.fg_out_id,
       wb.waybill_id,
       ar.ar_invoice_id
FROM SALES_ORDER so
JOIN CUSTOMER c ON c.customer_id = so.customer_id
LEFT JOIN PURCHASE_REQUISITION pr ON pr.so_id = so.so_id
LEFT JOIN PURCHASE_ORDER po ON po.pr_id = pr.pr_id
LEFT JOIN IQC_INSPECTION iqc ON iqc.po_id = po.po_id
LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.po_id = po.po_id
LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.grn_id = grn.grn_id
LEFT JOIN ACCOUNTS_PAYABLE_VOUCHER ap ON ap.grn_id = grn.grn_id
LEFT JOIN MANUFACTURING_ORDER mo ON mo.so_id = so.so_id
LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mo_id = mo.mo_id
LEFT JOIN FQC_INSPECTION fqc ON fqc.mo_id = mo.mo_id
LEFT JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.mo_id = mo.mo_id
LEFT JOIN INVENTORY fg_inv ON fg_inv.fg_in_id = fgrn.fg_in_id
LEFT JOIN DELIVERY_ORDER d ON d.so_id = so.so_id
LEFT JOIN FINISHED_GOODS_OUTBOUND fgout ON fgout.do_id = d.do_id
LEFT JOIN LOGISTICS_WAYBILL wb ON wb.do_id = d.do_id
LEFT JOIN ACCOUNTS_RECEIVABLE_INVOICE ar ON ar.do_id = d.do_id
WHERE so.so_id = 'SO-2026-1212';


-- 3.2 Backward Finished Goods Lot Traceability (FG Lot -> FGRN/FQC -> MO -> RMOUT -> RM Lots -> Supplier)
SELECT fg_inv.lot_number AS fg_lot,
       p.product_name,
       fgrn.fg_in_id,
       fqc.fqc_id,
       fqc.result_status AS fqc_status,
       mo.mo_id,
       rmo.rm_out_id,
       rm_inv.lot_number AS rm_lot,
       rm.material_name,
       modet.quantity_issued,
       rmin.rm_in_id,
       grn.grn_id,
       iqc.iqc_id,
       po.po_id,
       s.supplier_id,
       s.supplier_name
FROM INVENTORY fg_inv
JOIN PRODUCT p ON p.product_id = fg_inv.product_id
JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.fg_in_id = fg_inv.fg_in_id
JOIN FQC_INSPECTION fqc ON fqc.fqc_id = fgrn.fqc_id
JOIN MANUFACTURING_ORDER mo ON mo.mo_id = fgrn.mo_id
LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mo_id = mo.mo_id
LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.mo_id = mo.mo_id
LEFT JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.mrf_id = mrf.mrf_id OR rmo.amr_id = amr.amr_id
LEFT JOIN MATERIAL_OUTBOUND_DETAIL modet ON modet.rm_out_id = rmo.rm_out_id
LEFT JOIN INVENTORY rm_inv ON rm_inv.inventory_id = modet.inventory_id
LEFT JOIN RAW_MATERIAL rm ON rm.material_id = rm_inv.material_id
LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.rm_in_id = rm_inv.rm_in_id
LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = rmin.grn_id
LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id AND grnl.material_id = rm_inv.material_id
LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id
LEFT JOIN PURCHASE_ORDER po ON po.po_id = grn.po_id
LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
WHERE fg_inv.item_type = 'FINISHED_GOODS';


-- 3.3 Forward Raw Material Recall Impact Trace (RM Lot -> RMOUT -> MO -> Resulting FG Lots -> DO -> Customer)
SELECT rm_inv.lot_number AS rm_lot,
       rm.material_name,
       modet.quantity_issued,
       rmo.rm_out_id,
       rmo.source_type,
       mo.mo_id,
       fqc.fqc_id,
       fgrn.fg_in_id,
       fg_inv.lot_number AS affected_fg_lot,
       d.do_id,
       c.customer_id,
       c.company_name
FROM INVENTORY rm_inv
JOIN RAW_MATERIAL rm ON rm.material_id = rm_inv.material_id
JOIN MATERIAL_OUTBOUND_DETAIL modet ON modet.inventory_id = rm_inv.inventory_id
JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.rm_out_id = modet.rm_out_id
LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mrf_id = rmo.mrf_id
LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.amr_id = rmo.amr_id
LEFT JOIN MANUFACTURING_ORDER mo ON mo.mo_id = COALESCE(mrf.mo_id, amr.mo_id)
LEFT JOIN FQC_INSPECTION fqc ON fqc.mo_id = mo.mo_id
LEFT JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.mo_id = mo.mo_id
LEFT JOIN INVENTORY fg_inv ON fg_inv.fg_in_id = fgrn.fg_in_id AND fg_inv.item_type = 'FINISHED_GOODS'
LEFT JOIN DELIVERY_ORDER_LINE dol ON dol.inventory_id = fg_inv.inventory_id
LEFT JOIN DELIVERY_ORDER d ON d.do_id = dol.do_id
LEFT JOIN SALES_ORDER so ON so.so_id = d.so_id
LEFT JOIN CUSTOMER c ON c.customer_id = so.customer_id
WHERE rm_inv.item_type = 'RAW_MATERIAL';


-- 3.4 PMC BOM Shortage Calculation (SO_LINE -> Active BOM vs. Current RM Stock) [UR 4.1]
-- [Oracle Conversion]: Removed AS before derived table alias inv
SELECT sol.so_id,
       bd.material_id,
       rm.material_name,
       rm.unit_of_measure,
       ROUND(SUM(sol.quantity_ordered * bd.quantity_required * (1 + bd.scrap_allowance_pct / 100)), 2) AS total_required,
       COALESCE(inv.on_hand, 0) AS current_stock,
       GREATEST(
           ROUND(SUM(sol.quantity_ordered * bd.quantity_required * (1 + bd.scrap_allowance_pct / 100)), 2) - COALESCE(inv.on_hand, 0),
           0
       ) AS net_shortage
FROM SALES_ORDER_LINE sol
JOIN BOM_HEADER bh ON bh.product_id = sol.product_id AND bh.is_active = 'Y'
JOIN BOM_DETAIL bd ON bd.bom_id = bh.bom_id
JOIN RAW_MATERIAL rm ON rm.material_id = bd.material_id
LEFT JOIN (
    SELECT material_id, SUM(remaining_quantity) AS on_hand
    FROM INVENTORY
    WHERE item_type = 'RAW_MATERIAL' AND remaining_quantity > 0
    GROUP BY material_id
) inv ON inv.material_id = bd.material_id
WHERE sol.so_id = 'SO-2026-1212'
GROUP BY sol.so_id, bd.material_id, rm.material_name, rm.unit_of_measure, inv.on_hand
ORDER BY net_shortage DESC, bd.material_id ASC;
