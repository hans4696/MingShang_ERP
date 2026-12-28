<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema_config.php';

/**
 * The 19 transactional / traceable tables supported by the Universal Document Tracker.
 */
const TRACEABLE_TABLES = [
    'SALES_ORDER'                     => 'Sales Order (SO)',
    'PURCHASE_REQUISITION'            => 'Purchase Requisition (PR)',
    'PURCHASE_ORDER'                  => 'Purchase Order (PO)',
    'IQC_INSPECTION'                  => 'Incoming QC (IQC)',
    'GOODS_RECEIPT_NOTE'              => 'Goods Receipt Note (GRN)',
    'RAW_MATERIAL_INBOUND'            => 'Raw Material Inbound (RMIN)',
    'MANUFACTURING_ORDER'             => 'Manufacturing Order (MO)',
    'MATERIAL_REQUISITION'            => 'Material Requisition (MRF)',
    'ADDITIONAL_MATERIAL_REQUISITION' => 'Additional Material Requisition (AMR)',
    'ENGINEERING_MATERIAL_REQUEST'    => 'Engineering Material Request (EMR)',
    'RAW_MATERIAL_OUTBOUND'           => 'Raw Material Outbound (RMOUT)',
    'FQC_INSPECTION'                  => 'Final QC (FQC)',
    'FINISHED_GOODS_INBOUND'          => 'Finished Goods Inbound (FGRN)',
    'INVENTORY'                       => 'Inventory Lot (RM / FG)',
    'DELIVERY_ORDER'                  => 'Delivery Order (DO)',
    'FINISHED_GOODS_OUTBOUND'         => 'Finished Goods Outbound (FGOUT)',
    'LOGISTICS_WAYBILL'               => 'Logistics Waybill (Waybill)',
    'ACCOUNTS_PAYABLE_VOUCHER'        => 'Accounts Payable Voucher (AP)',
    'ACCOUNTS_RECEIVABLE_INVOICE'     => 'Accounts Receivable Invoice (AR)',
];

function query_all(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    if ($types === '' || empty($params)) {
        $res = $db->query($sql);
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

function query_in(mysqli $db, string $sqlBeforeIn, array $ids, string $sqlAfterIn = ''): array
{
    $ids = array_values(array_unique(array_filter($ids, static fn($v) => $v !== null && $v !== '')));
    if (empty($ids)) {
        return [];
    }
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $types = str_repeat('s', count($ids));
    return query_all($db, "{$sqlBeforeIn} ({$placeholders}) {$sqlAfterIn}", $types, $ids);
}

/**
 * Fetches SO header + lines.
 */
function fetch_so_bundle(mysqli $db, string $soId): ?array
{
    $soRows = query_all($db, "
        SELECT so.*, c.company_name, c.credit_terms,
               CONCAT(e.first_name, ' ', e.last_name) AS sales_rep_name
        FROM SALES_ORDER so
        JOIN CUSTOMER c ON c.customer_id = so.customer_id
        JOIN EMPLOYEE e ON e.emp_id = so.sales_rep_id
        WHERE so.so_id = ?
    ", 's', [$soId]);

    if (empty($soRows)) {
        return null;
    }
    $soLines = query_all($db, "
        SELECT sol.*, p.product_name
        FROM SALES_ORDER_LINE sol
        JOIN PRODUCT p ON p.product_id = sol.product_id
        WHERE sol.so_id = ?
        ORDER BY sol.line_no ASC
    ", 's', [$soId]);

    return ['so' => $soRows[0], 'so_lines' => $soLines];
}

/**
 * Builds Procurement Chain given PR IDs (or PO IDs directly).
 */
function build_procurement_chain(mysqli $db, array $prIds, ?array $limitPoIds = null): array
{
    $prs = query_in($db, "SELECT * FROM PURCHASE_REQUISITION WHERE pr_id IN", $prIds, "ORDER BY request_date ASC");
    $resolvedPrIds = array_column($prs, 'pr_id');

    $soIds = array_values(array_unique(array_filter(array_column($prs, 'so_id'))));
    $soBundle = !empty($soIds) ? fetch_so_bundle($db, $soIds[0]) : null;

    if ($limitPoIds !== null && !empty($limitPoIds)) {
        $pos = query_in($db, "
            SELECT po.*, s.supplier_name
            FROM PURCHASE_ORDER po
            JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
            WHERE po.po_id IN
        ", $limitPoIds, "ORDER BY po.po_date ASC");
    } else {
        $pos = query_in($db, "
            SELECT po.*, s.supplier_name
            FROM PURCHASE_ORDER po
            JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
            WHERE po.pr_id IN
        ", $resolvedPrIds, "ORDER BY po.po_date ASC");
    }
    $poIds = array_column($pos, 'po_id');

    $iqcs = query_in($db, "SELECT * FROM IQC_INSPECTION WHERE po_id IN", $poIds, "ORDER BY inspection_date ASC");
    $grns = query_in($db, "SELECT * FROM GOODS_RECEIPT_NOTE WHERE po_id IN", $poIds, "ORDER BY receipt_date ASC");
    $grnIds = array_column($grns, 'grn_id');

    $rmins = query_in($db, "SELECT * FROM RAW_MATERIAL_INBOUND WHERE grn_id IN", $grnIds, "ORDER BY inbound_date ASC");
    $rminIds = array_column($rmins, 'rm_in_id');

    $rmLots = query_in($db, "
        SELECT i.*, rm.material_name
        FROM INVENTORY i
        LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
        WHERE i.item_type = 'RAW_MATERIAL' AND i.rm_in_id IN
    ", $rminIds, "ORDER BY i.inbound_date ASC");

    $rmInvIds = array_column($rmLots, 'inventory_id');
    $rmouts = query_in($db, "
        SELECT DISTINCT rmo.*, modet.quantity_issued, modet.inventory_id
        FROM MATERIAL_OUTBOUND_DETAIL modet
        JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.rm_out_id = modet.rm_out_id
        WHERE modet.inventory_id IN
    ", $rmInvIds, "ORDER BY rmo.outbound_date ASC");

    $aps = query_in($db, "SELECT * FROM ACCOUNTS_PAYABLE_VOUCHER WHERE po_id IN", $poIds, "ORDER BY payment_due_date ASC");

    return [
        'so' => $soBundle['so'] ?? null,
        'so_lines' => $soBundle['so_lines'] ?? [],
        'prs' => $prs,
        'pos' => $pos,
        'iqcs' => $iqcs,
        'grns' => $grns,
        'rmins' => $rmins,
        'rm_lots' => $rmLots,
        'rmouts' => $rmouts,
        'aps' => $aps,
    ];
}

/**
 * Builds Production & Fulfillment Chain given MO IDs and/or DO IDs and/or SO ID.
 */
function build_production_fulfillment_chain(mysqli $db, array $moIds, ?string $soId = null, array $seedDoIds = []): array
{
    $mos = query_in($db, "
        SELECT mo.*, p.product_name, bh.revision_no, bh.is_active AS bom_active
        FROM MANUFACTURING_ORDER mo
        JOIN PRODUCT p ON p.product_id = mo.product_id
        JOIN BOM_HEADER bh ON bh.bom_id = mo.bom_id
        WHERE mo.mo_id IN
    ", $moIds, "ORDER BY mo.scheduled_start_date ASC");

    $resolvedMoIds = array_column($mos, 'mo_id');
    if ($soId === null && !empty($mos)) {
        $moSoIds = array_values(array_unique(array_filter(array_column($mos, 'so_id'))));
        $soId = $moSoIds[0] ?? null;
    }

    $soBundle = $soId ? fetch_so_bundle($db, $soId) : null;

    $mrfs = query_in($db, "SELECT * FROM MATERIAL_REQUISITION WHERE mo_id IN", $resolvedMoIds, "ORDER BY issue_date ASC");
    $mrfIds = array_column($mrfs, 'mrf_id');

    $amrs = query_in($db, "
        SELECT amr.*, rm.material_name
        FROM ADDITIONAL_MATERIAL_REQUISITION amr
        JOIN RAW_MATERIAL rm ON rm.material_id = amr.material_id
        WHERE amr.mo_id IN
    ", $resolvedMoIds, "ORDER BY amr.request_date ASC");
    $amrIds = array_column($amrs, 'amr_id');

    $rmouts = [];
    if (!empty($mrfIds)) {
        $rmouts = array_merge($rmouts, query_in($db, "SELECT * FROM RAW_MATERIAL_OUTBOUND WHERE mrf_id IN", $mrfIds));
    }
    if (!empty($amrIds)) {
        $rmouts = array_merge($rmouts, query_in($db, "SELECT * FROM RAW_MATERIAL_OUTBOUND WHERE amr_id IN", $amrIds));
    }
    $rmOutIds = array_column($rmouts, 'rm_out_id');

    $consumedRmLots = query_in($db, "
        SELECT i.*, rm.material_name, modet.quantity_issued, modet.rm_out_id
        FROM MATERIAL_OUTBOUND_DETAIL modet
        JOIN INVENTORY i ON i.inventory_id = modet.inventory_id
        LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
        WHERE modet.rm_out_id IN
    ", $rmOutIds, "ORDER BY i.inbound_date ASC");

    $fqcs = query_in($db, "SELECT * FROM FQC_INSPECTION WHERE mo_id IN", $resolvedMoIds, "ORDER BY inspection_date ASC");
    $fgrns = query_in($db, "SELECT * FROM FINISHED_GOODS_INBOUND WHERE mo_id IN", $resolvedMoIds, "ORDER BY inbound_date ASC");
    $fgrnIds = array_column($fgrns, 'fg_in_id');

    $fgLots = query_in($db, "
        SELECT i.*, p.product_name
        FROM INVENTORY i
        LEFT JOIN PRODUCT p ON p.product_id = i.product_id
        WHERE i.item_type = 'FINISHED_GOODS' AND i.fg_in_id IN
    ", $fgrnIds, "ORDER BY i.inbound_date ASC");
    $fgInvIds = array_column($fgLots, 'inventory_id');

    // Collect DOs linked either via FG lot allocation (DELIVERY_ORDER_LINE), seedDoIds, or SO
    $doIds = $seedDoIds;
    if (!empty($fgInvIds)) {
        $dolRows = query_in($db, "SELECT DISTINCT do_id FROM DELIVERY_ORDER_LINE WHERE inventory_id IN", $fgInvIds);
        $doIds = array_merge($doIds, array_column($dolRows, 'do_id'));
    }
    if ($soId && empty($doIds)) {
        $soDos = query_all($db, "SELECT do_id FROM DELIVERY_ORDER WHERE so_id = ?", 's', [$soId]);
        $doIds = array_merge($doIds, array_column($soDos, 'do_id'));
    }
    $doIds = array_values(array_unique(array_filter($doIds)));

    $dos = query_in($db, "SELECT * FROM DELIVERY_ORDER WHERE do_id IN", $doIds, "ORDER BY dispatch_date ASC");
    $fgouts = query_in($db, "SELECT * FROM FINISHED_GOODS_OUTBOUND WHERE do_id IN", $doIds, "ORDER BY outbound_date ASC");
    $waybills = query_in($db, "SELECT * FROM LOGISTICS_WAYBILL WHERE do_id IN", $doIds, "ORDER BY waybill_id ASC");
    $ars = query_in($db, "SELECT * FROM ACCOUNTS_RECEIVABLE_INVOICE WHERE do_id IN", $doIds, "ORDER BY invoice_date ASC");

    return [
        'so' => $soBundle['so'] ?? null,
        'so_lines' => $soBundle['so_lines'] ?? [],
        'mos' => $mos,
        'mrfs' => $mrfs,
        'amrs' => $amrs,
        'rmouts' => $rmouts,
        'consumed_rm_lots' => $consumedRmLots,
        'fqcs' => $fqcs,
        'fgrns' => $fgrns,
        'fg_lots' => $fgLots,
        'dos' => $dos,
        'fgouts' => $fgouts,
        'waybills' => $waybills,
        'ars' => $ars,
    ];
}

/**
 * Traces RM Inventory lots upstream to RMIN -> GRN -> IQC -> PO -> SUPPLIER.
 */
function trace_rm_lots_upstream(mysqli $db, array $rmLots): array
{
    $rminIds = array_column($rmLots, 'rm_in_id');
    $rmins = query_in($db, "SELECT * FROM RAW_MATERIAL_INBOUND WHERE rm_in_id IN", $rminIds, "ORDER BY inbound_date ASC");
    $grnIds = array_column($rmins, 'grn_id');
    $grns = query_in($db, "SELECT * FROM GOODS_RECEIPT_NOTE WHERE grn_id IN", $grnIds, "ORDER BY receipt_date ASC");
    $grnLines = query_in($db, "SELECT * FROM GOODS_RECEIPT_NOTE_LINE WHERE grn_id IN", $grnIds);
    $iqcIds = array_column($grnLines, 'iqc_id');
    $iqcs = query_in($db, "SELECT * FROM IQC_INSPECTION WHERE iqc_id IN", $iqcIds, "ORDER BY inspection_date ASC");
    $poIds = array_column($grns, 'po_id');
    $pos = query_in($db, "
        SELECT po.*, s.supplier_name
        FROM PURCHASE_ORDER po
        JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
        WHERE po.po_id IN
    ", $poIds, "ORDER BY po.po_date ASC");
    $prIds = array_column($pos, 'pr_id');
    $prs = query_in($db, "SELECT * FROM PURCHASE_REQUISITION WHERE pr_id IN", $prIds, "ORDER BY request_date ASC");
    $supIds = array_column($pos, 'supplier_id');
    $suppliers = query_in($db, "SELECT * FROM SUPPLIER WHERE supplier_id IN", $supIds, "ORDER BY supplier_id ASC");

    return [
        'rmins' => $rmins,
        'grns' => $grns,
        'iqcs' => $iqcs,
        'pos' => $pos,
        'prs' => $prs,
        'suppliers' => $suppliers,
    ];
}

try {
    $db = get_db();
    $action = (string) ($_GET['action'] ?? 'options');

    if ($action === 'options') {
        $docTypes = [];
        foreach (TRACEABLE_TABLES as $tbl => $label) {
            $cntRow = query_all($db, "SELECT COUNT(*) AS c FROM `{$tbl}`");
            $docTypes[] = [
                'table' => $tbl,
                'label' => $label,
                'count' => (int) ($cntRow[0]['c'] ?? 0),
            ];
        }
        $allLots = query_all($db, "
            SELECT i.lot_number, i.inventory_id, i.item_type, i.product_id, i.material_id,
                   COALESCE(p.product_name, rm.material_name) AS item_name,
                   i.storage_location, i.bin_location, i.inbound_date,
                   i.remaining_quantity, i.initial_quantity
            FROM INVENTORY i
            LEFT JOIN PRODUCT p ON p.product_id = i.product_id
            LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
            ORDER BY i.item_type ASC, i.inbound_date DESC, i.lot_number ASC
        ");
        $fgLots = array_values(array_filter($allLots, static fn($l) => $l['item_type'] === 'FINISHED_GOODS'));
        echo json_encode([
            'ok' => true,
            'doc_types' => $docTypes,
            'all_lots' => $allLots,
            'fg_lots' => $fgLots,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'records') {
        $type = strtoupper((string) ($_GET['type'] ?? ''));
        if (!isset(TRACEABLE_TABLES[$type]) || !isset(TABLES_SCHEMA[$type])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => "Unsupported document type: {$type}"]);
            exit;
        }
        $meta = TABLES_SCHEMA[$type];
        $pkCol = $meta['pk'][0];
        $displayExpr = $meta['display_expr'] ?? $pkCol;
        $orderBy = $meta['order_by'] ?? "`{$pkCol}` DESC";
        $rows = query_all($db, "SELECT `{$pkCol}` AS value, {$displayExpr} AS label FROM `{$type}` ORDER BY {$orderBy} LIMIT 300");
        echo json_encode(['ok' => true, 'type' => $type, 'records' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'inspect') {
        $table = strtoupper((string) ($_GET['table'] ?? ''));
        $pkVal = trim((string) ($_GET['pk'] ?? ''));
        if (!isset(TABLES_SCHEMA[$table])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => "Unknown table: {$table}"]);
            exit;
        }
        $schema = TABLES_SCHEMA[$table];
        $pkCol = $schema['pk'][0];
        if ($table === 'INVENTORY') {
            $rows = query_all($db, "SELECT * FROM `INVENTORY` WHERE `inventory_id` = ? OR `lot_number` = ?", 'ss', [$pkVal, $pkVal]);
        } else {
            $rows = query_all($db, "SELECT * FROM `{$table}` WHERE `{$pkCol}` = ?", 's', [$pkVal]);
        }
        if (empty($rows)) {
            echo json_encode(['ok' => false, 'error' => "Record '{$pkVal}' not found in {$table}."]);
            exit;
        }
        $record = $rows[0];
        $actualPk = (string) $record[$pkCol];

        $childMap = [
            'SALES_ORDER'             => ['table' => 'SALES_ORDER_LINE',               'fk' => 'so_id'],
            'PURCHASE_REQUISITION'    => ['table' => 'PURCHASE_REQUISITION_LINE',      'fk' => 'pr_id'],
            'PURCHASE_ORDER'          => ['table' => 'PURCHASE_ORDER_LINE',            'fk' => 'po_id'],
            'GOODS_RECEIPT_NOTE'      => ['table' => 'GOODS_RECEIPT_NOTE_LINE',        'fk' => 'grn_id'],
            'MATERIAL_REQUISITION'    => ['table' => 'MATERIAL_REQUISITION_LINE',      'fk' => 'mrf_id'],
            'RAW_MATERIAL_OUTBOUND'   => ['table' => 'MATERIAL_OUTBOUND_DETAIL',       'fk' => 'rm_out_id'],
            'DELIVERY_ORDER'          => ['table' => 'DELIVERY_ORDER_LINE',            'fk' => 'do_id'],
            'FINISHED_GOODS_OUTBOUND' => ['table' => 'FINISHED_GOODS_OUTBOUND_DETAIL', 'fk' => 'fg_out_id'],
            'BOM_HEADER'              => ['table' => 'BOM_DETAIL',                     'fk' => 'bom_id'],
        ];

        $childTable = null;
        $childRows  = [];
        if (isset($childMap[$table])) {
            $childTable = $childMap[$table]['table'];
            $childFk    = $childMap[$table]['fk'];
            $childRows  = query_all($db, "SELECT * FROM `{$childTable}` WHERE `{$childFk}` = ?", 's', [$actualPk]);
        }

        echo json_encode([
            'ok' => true,
            'table' => $table,
            'pk' => $actualPk,
            'dept' => $schema['dept'],
            'label' => $schema['label'],
            'record' => $record,
            'child_table' => $childTable,
            'children' => $childRows,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ==================== UNIVERSAL BIDIRECTIONAL TRACE ====================
    if ($action === 'trace') {
        $type = strtoupper(trim((string) ($_GET['type'] ?? '')));
        $id   = trim((string) ($_GET['id'] ?? ''));

        if (!isset(TRACEABLE_TABLES[$type])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => "Unsupported document type: {$type}"]);
            exit;
        }
        if ($id === '') {
            echo json_encode(['ok' => false, 'error' => "Please select or enter a record ID for {$type}."]);
            exit;
        }

        $safeId = str_replace("'", "''", $id);

        // 1. SALES_ORDER (Dual-Branch: Procurement + Production/Fulfillment)
        if ($type === 'SALES_ORDER') {
            $soBundle = fetch_so_bundle($db, $id);
            if (!$soBundle) {
                echo json_encode(['ok' => false, 'error' => "Sales Order '{$id}' not found."]);
                exit;
            }
            $prs = query_all($db, "SELECT pr_id FROM PURCHASE_REQUISITION WHERE so_id = ?", 's', [$id]);
            $branchA = build_procurement_chain($db, array_column($prs, 'pr_id'));

            $mos = query_all($db, "SELECT mo_id FROM MANUFACTURING_ORDER WHERE so_id = ?", 's', [$id]);
            $dos = query_all($db, "SELECT do_id FROM DELIVERY_ORDER WHERE so_id = ?", 's', [$id]);
            $branchB = build_production_fulfillment_chain($db, array_column($mos, 'mo_id'), $id, array_column($dos, 'do_id'));

            $sql = "-- Universal Dual-Branch Trace for SALES_ORDER '{$safeId}'\n"
                . "SELECT so.so_id, c.company_name, so.order_status,\n"
                . "       pr.pr_id, po.po_id, iqc.iqc_id, grn.grn_id, rmin.rm_in_id, ap.ap_voucher_id,\n"
                . "       mo.mo_id, mrf.mrf_id, fqc.fqc_id, fgrn.fg_in_id, fg_inv.lot_number AS fg_lot,\n"
                . "       d.do_id, fgout.fg_out_id, wb.waybill_id, ar.ar_invoice_id\n"
                . "FROM SALES_ORDER so\n"
                . "JOIN CUSTOMER c ON c.customer_id = so.customer_id\n"
                . "LEFT JOIN PURCHASE_REQUISITION pr ON pr.so_id = so.so_id\n"
                . "LEFT JOIN PURCHASE_ORDER po ON po.pr_id = pr.pr_id\n"
                . "LEFT JOIN IQC_INSPECTION iqc ON iqc.po_id = po.po_id\n"
                . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.po_id = po.po_id\n"
                . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.grn_id = grn.grn_id\n"
                . "LEFT JOIN ACCOUNTS_PAYABLE_VOUCHER ap ON ap.grn_id = grn.grn_id\n"
                . "LEFT JOIN MANUFACTURING_ORDER mo ON mo.so_id = so.so_id\n"
                . "LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mo_id = mo.mo_id\n"
                . "LEFT JOIN FQC_INSPECTION fqc ON fqc.mo_id = mo.mo_id\n"
                . "LEFT JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.mo_id = mo.mo_id\n"
                . "LEFT JOIN INVENTORY fg_inv ON fg_inv.fg_in_id = fgrn.fg_in_id\n"
                . "LEFT JOIN DELIVERY_ORDER d ON d.so_id = so.so_id\n"
                . "LEFT JOIN FINISHED_GOODS_OUTBOUND fgout ON fgout.do_id = d.do_id\n"
                . "LEFT JOIN LOGISTICS_WAYBILL wb ON wb.do_id = d.do_id\n"
                . "LEFT JOIN ACCOUNTS_RECEIVABLE_INVOICE ar ON ar.do_id = d.do_id\n"
                . "WHERE so.so_id = '{$safeId}';";

            echo json_encode([
                'ok' => true,
                'chain_type' => 'sales_order_dual',
                'focal' => ['table' => 'SALES_ORDER', 'pk' => $id],
                'standalone_badge' => null,
                'so' => $soBundle['so'],
                'so_lines' => $soBundle['so_lines'],
                'branch_a' => $branchA,
                'branch_b' => $branchB,
                'sql' => $sql,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 2. PROCUREMENT CHAIN TABLES
        if (in_array($type, ['PURCHASE_REQUISITION', 'PURCHASE_ORDER', 'IQC_INSPECTION', 'GOODS_RECEIPT_NOTE', 'RAW_MATERIAL_INBOUND', 'ACCOUNTS_PAYABLE_VOUCHER'], true)) {
            $prIds = [];
            $limitPoIds = null;

            if ($type === 'PURCHASE_REQUISITION') {
                $r = query_all($db, "SELECT pr_id FROM PURCHASE_REQUISITION WHERE pr_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "PR '{$id}' not found."]); exit; }
                $prIds = [$id];
            } elseif ($type === 'PURCHASE_ORDER') {
                $r = query_all($db, "SELECT po_id, pr_id FROM PURCHASE_ORDER WHERE po_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "PO '{$id}' not found."]); exit; }
                $prIds = [$r[0]['pr_id']];
                $limitPoIds = [$id];
            } elseif ($type === 'IQC_INSPECTION') {
                $r = query_all($db, "SELECT iqc.iqc_id, iqc.po_id, po.pr_id FROM IQC_INSPECTION iqc JOIN PURCHASE_ORDER po ON po.po_id = iqc.po_id WHERE iqc.iqc_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "IQC '{$id}' not found."]); exit; }
                $prIds = [$r[0]['pr_id']];
                $limitPoIds = [$r[0]['po_id']];
            } elseif ($type === 'GOODS_RECEIPT_NOTE') {
                $r = query_all($db, "SELECT g.grn_id, g.po_id, po.pr_id FROM GOODS_RECEIPT_NOTE g JOIN PURCHASE_ORDER po ON po.po_id = g.po_id WHERE g.grn_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "GRN '{$id}' not found."]); exit; }
                $prIds = [$r[0]['pr_id']];
                $limitPoIds = [$r[0]['po_id']];
            } elseif ($type === 'RAW_MATERIAL_INBOUND') {
                $r = query_all($db, "SELECT ri.rm_in_id, g.po_id, po.pr_id FROM RAW_MATERIAL_INBOUND ri JOIN GOODS_RECEIPT_NOTE g ON g.grn_id = ri.grn_id JOIN PURCHASE_ORDER po ON po.po_id = g.po_id WHERE ri.rm_in_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "RMIN '{$id}' not found."]); exit; }
                $prIds = [$r[0]['pr_id']];
                $limitPoIds = [$r[0]['po_id']];
            } elseif ($type === 'ACCOUNTS_PAYABLE_VOUCHER') {
                $r = query_all($db, "SELECT ap.ap_voucher_id, ap.po_id, po.pr_id FROM ACCOUNTS_PAYABLE_VOUCHER ap JOIN PURCHASE_ORDER po ON po.po_id = ap.po_id WHERE ap.ap_voucher_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "AP Voucher '{$id}' not found."]); exit; }
                $prIds = [$r[0]['pr_id']];
                $limitPoIds = [$r[0]['po_id']];
            }

            $chain = build_procurement_chain($db, $prIds, $limitPoIds);
            $standaloneBadge = $chain['so'] === null ? 'Standalone Safety-Stock PR (No Linked SO)' : null;

            $pkCol = TABLES_SCHEMA[$type]['pk'][0];
            $sql = "-- Bidirectional Procurement Trace starting from {$type} ('{$safeId}')\n"
                . "SELECT so.so_id, pr.pr_id, pr.pr_status, po.po_id, s.supplier_name, po.po_status,\n"
                . "       iqc.iqc_id, iqc.overall_result, grn.grn_id, rmin.rm_in_id,\n"
                . "       inv.inventory_id, inv.lot_number, inv.remaining_quantity, ap.ap_voucher_id, ap.payment_status\n"
                . "FROM PURCHASE_REQUISITION pr\n"
                . "LEFT JOIN SALES_ORDER so ON so.so_id = pr.so_id\n"
                . "LEFT JOIN PURCHASE_ORDER po ON po.pr_id = pr.pr_id\n"
                . "LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id\n"
                . "LEFT JOIN IQC_INSPECTION iqc ON iqc.po_id = po.po_id\n"
                . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.po_id = po.po_id\n"
                . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.grn_id = grn.grn_id\n"
                . "LEFT JOIN INVENTORY inv ON inv.rm_in_id = rmin.rm_in_id\n"
                . "LEFT JOIN ACCOUNTS_PAYABLE_VOUCHER ap ON ap.grn_id = grn.grn_id\n"
                . "WHERE " . ($type === 'PURCHASE_REQUISITION' ? 'pr' : ($type === 'PURCHASE_ORDER' ? 'po' : ($type === 'IQC_INSPECTION' ? 'iqc' : ($type === 'GOODS_RECEIPT_NOTE' ? 'grn' : ($type === 'RAW_MATERIAL_INBOUND' ? 'rmin' : 'ap'))))) . ".{$pkCol} = '{$safeId}';";

            echo json_encode([
                'ok' => true,
                'chain_type' => 'procurement',
                'focal' => ['table' => $type, 'pk' => $id],
                'standalone_badge' => $standaloneBadge,
                'data' => $chain,
                'sql' => $sql,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 3. R&D TESTING CHAIN (EMR, or RMOUT with source_type = 'EMR')
        if ($type === 'ENGINEERING_MATERIAL_REQUEST' || $type === 'RAW_MATERIAL_OUTBOUND') {
            $emrId = null;
            $rmOutRow = null;

            if ($type === 'ENGINEERING_MATERIAL_REQUEST') {
                $r = query_all($db, "SELECT emr_id FROM ENGINEERING_MATERIAL_REQUEST WHERE emr_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "EMR '{$id}' not found."]); exit; }
                $emrId = $id;
            } else {
                $r = query_all($db, "SELECT * FROM RAW_MATERIAL_OUTBOUND WHERE rm_out_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "RMOUT '{$id}' not found."]); exit; }
                $rmOutRow = $r[0];
                if ($rmOutRow['source_type'] === 'EMR') {
                    $emrId = $rmOutRow['emr_id'];
                }
            }

            if ($emrId !== null) {
                $emrRows = query_all($db, "
                    SELECT emr.*, rm.material_name, rm.unit_of_measure,
                           CONCAT(e.first_name, ' ', e.last_name) AS engineer_name
                    FROM ENGINEERING_MATERIAL_REQUEST emr
                    JOIN RAW_MATERIAL rm ON rm.material_id = emr.material_id
                    JOIN EMPLOYEE e ON e.emp_id = emr.engineer_id
                    WHERE emr.emr_id = ?
                ", 's', [$emrId]);
                $rmouts = query_all($db, "SELECT * FROM RAW_MATERIAL_OUTBOUND WHERE emr_id = ?", 's', [$emrId]);
                $rmOutIds = array_column($rmouts, 'rm_out_id');

                $rmLots = query_in($db, "
                    SELECT i.*, rm.material_name, modet.quantity_issued, modet.rm_out_id
                    FROM MATERIAL_OUTBOUND_DETAIL modet
                    JOIN INVENTORY i ON i.inventory_id = modet.inventory_id
                    LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
                    WHERE modet.rm_out_id IN
                ", $rmOutIds, "ORDER BY i.inbound_date ASC");

                $upstream = trace_rm_lots_upstream($db, $rmLots);

                $sql = "-- Independent R&D Testing Chain Trace for {$type} ('{$safeId}')\n"
                    . "SELECT emr.emr_id, emr.material_id, emr.quantity_used, emr.purpose_description,\n"
                    . "       rmo.rm_out_id, rmo.outbound_date, modet.quantity_issued,\n"
                    . "       inv.inventory_id, inv.lot_number, rmin.rm_in_id, grn.grn_id, iqc.iqc_id, po.po_id, s.supplier_name\n"
                    . "FROM ENGINEERING_MATERIAL_REQUEST emr\n"
                    . "LEFT JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.emr_id = emr.emr_id\n"
                    . "LEFT JOIN MATERIAL_OUTBOUND_DETAIL modet ON modet.rm_out_id = rmo.rm_out_id\n"
                    . "LEFT JOIN INVENTORY inv ON inv.inventory_id = modet.inventory_id\n"
                    . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.rm_in_id = inv.rm_in_id\n"
                    . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = rmin.grn_id\n"
                    . "LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id AND grnl.material_id = inv.material_id\n"
                    . "LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id\n"
                    . "LEFT JOIN PURCHASE_ORDER po ON po.po_id = grn.po_id\n"
                    . "LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id\n"
                    . "WHERE " . ($type === 'ENGINEERING_MATERIAL_REQUEST' ? "emr.emr_id" : "rmo.rm_out_id") . " = '{$safeId}';";

                echo json_encode([
                    'ok' => true,
                    'chain_type' => 'rd_emr',
                    'focal' => ['table' => $type, 'pk' => $id],
                    'standalone_badge' => 'Independent R&D Withdrawal (Bypasses SO & MO)',
                    'data' => array_merge([
                        'emr' => $emrRows[0] ?? null,
                        'rmouts' => $rmouts,
                        'rm_lots' => $rmLots,
                    ], $upstream),
                    'sql' => $sql,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            // Otherwise RMOUT is MRF or AMR -> falls through into Production & Fulfillment Chain below!
        }

        // 4. INVENTORY LOT (Bidirectional: Raw Material or Finished Goods)
        if ($type === 'INVENTORY') {
            $invRows = query_all($db, "
                SELECT i.*, p.product_name, rm.material_name
                FROM INVENTORY i
                LEFT JOIN PRODUCT p ON p.product_id = i.product_id
                LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
                WHERE i.inventory_id = ? OR i.lot_number = ?
            ", 'ss', [$id, $id]);

            if (empty($invRows)) {
                echo json_encode(['ok' => false, 'error' => "Inventory record or lot '{$id}' not found."]);
                exit;
            }
            $inv = $invRows[0];
            $invId = $inv['inventory_id'];
            $safeInvId = str_replace("'", "''", $invId);

            if ($inv['item_type'] === 'RAW_MATERIAL') {
                $upstream = trace_rm_lots_upstream($db, [$inv]);
                $prSoIds = array_values(array_unique(array_filter(array_column($upstream['prs'], 'so_id'))));
                $soBundle = !empty($prSoIds) ? fetch_so_bundle($db, $prSoIds[0]) : null;
                $standaloneBadge = ($soBundle === null && !empty($upstream['prs'])) ? 'Standalone Safety-Stock PR (No Linked SO)' : null;

                $rmouts = query_all($db, "
                    SELECT rmo.*, modet.quantity_issued
                    FROM MATERIAL_OUTBOUND_DETAIL modet
                    JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.rm_out_id = modet.rm_out_id
                    WHERE modet.inventory_id = ?
                    ORDER BY rmo.outbound_date ASC
                ", 's', [$invId]);

                $mrfIds = array_filter(array_column($rmouts, 'mrf_id'));
                $amrIds = array_filter(array_column($rmouts, 'amr_id'));
                $emrIds = array_filter(array_column($rmouts, 'emr_id'));

                $mrfs = query_in($db, "SELECT * FROM MATERIAL_REQUISITION WHERE mrf_id IN", $mrfIds);
                $amrs = query_in($db, "SELECT * FROM ADDITIONAL_MATERIAL_REQUISITION WHERE amr_id IN", $amrIds);
                $emrs = query_in($db, "SELECT * FROM ENGINEERING_MATERIAL_REQUEST WHERE emr_id IN", $emrIds);
                $moIds = array_values(array_unique(array_merge(array_column($mrfs, 'mo_id'), array_column($amrs, 'mo_id'))));
                $mos = query_in($db, "SELECT mo.*, p.product_name FROM MANUFACTURING_ORDER mo JOIN PRODUCT p ON p.product_id = mo.product_id WHERE mo.mo_id IN", $moIds);

                $sql = "-- Bidirectional Raw Material Lot Trace for INVENTORY ('{$safeInvId}')\n"
                    . "SELECT s.supplier_name, po.po_id, iqc.iqc_id, grn.grn_id, rmin.rm_in_id,\n"
                    . "       inv.inventory_id, inv.lot_number, inv.remaining_quantity,\n"
                    . "       rmo.rm_out_id, rmo.source_type, modet.quantity_issued, COALESCE(mrf.mo_id, amr.mo_id) AS mo_id, rmo.emr_id\n"
                    . "FROM INVENTORY inv\n"
                    . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.rm_in_id = inv.rm_in_id\n"
                    . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = rmin.grn_id\n"
                    . "LEFT JOIN PURCHASE_ORDER po ON po.po_id = grn.po_id\n"
                    . "LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id\n"
                    . "LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id AND grnl.material_id = inv.material_id\n"
                    . "LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id\n"
                    . "LEFT JOIN MATERIAL_OUTBOUND_DETAIL modet ON modet.inventory_id = inv.inventory_id\n"
                    . "LEFT JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.rm_out_id = modet.rm_out_id\n"
                    . "LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mrf_id = rmo.mrf_id\n"
                    . "LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.amr_id = rmo.amr_id\n"
                    . "WHERE inv.inventory_id = '{$safeInvId}';";

                echo json_encode([
                    'ok' => true,
                    'chain_type' => 'inventory_rm',
                    'focal' => ['table' => 'INVENTORY', 'pk' => $invId],
                    'standalone_badge' => $standaloneBadge,
                    'data' => array_merge($upstream, [
                        'so' => $soBundle['so'] ?? null,
                        'inventory' => $inv,
                        'rmouts' => $rmouts,
                        'mrfs' => $mrfs,
                        'amrs' => $amrs,
                        'emrs' => $emrs,
                        'mos' => $mos,
                    ]),
                    'sql' => $sql,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            } else {
                // FINISHED_GOODS lot: trace upstream to MO & raw materials/suppliers AND downstream to DO/FGOUT/Waybill/AR
                $fgrnRows = !empty($inv['fg_in_id'])
                    ? query_all($db, "SELECT * FROM FINISHED_GOODS_INBOUND WHERE fg_in_id = ?", 's', [$inv['fg_in_id']])
                    : [];
                $moIds = array_column($fgrnRows, 'mo_id');
                $dolRows = query_all($db, "SELECT DISTINCT do_id FROM DELIVERY_ORDER_LINE WHERE inventory_id = ?", 's', [$invId]);
                $chain = build_production_fulfillment_chain($db, $moIds, null, array_column($dolRows, 'do_id'));
                $rmOrigin = trace_rm_lots_upstream($db, $chain['consumed_rm_lots']);
                $standaloneBadge = ($chain['so'] === null && !empty($chain['mos'])) ? 'Make-to-Stock MO (No Linked SO)' : null;

                $sql = "-- Bidirectional Finished Goods Lot Trace for INVENTORY ('{$safeInvId}')\n"
                    . "SELECT s.supplier_name, po.po_id, grn.grn_id, rm_inv.lot_number AS rm_lot,\n"
                    . "       mo.mo_id, fqc.fqc_id, fgrn.fg_in_id, fg_inv.inventory_id, fg_inv.lot_number AS fg_lot,\n"
                    . "       d.do_id, fgout.fg_out_id, wb.waybill_id, ar.ar_invoice_id\n"
                    . "FROM INVENTORY fg_inv\n"
                    . "LEFT JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.fg_in_id = fg_inv.fg_in_id\n"
                    . "LEFT JOIN FQC_INSPECTION fqc ON fqc.fqc_id = fgrn.fqc_id\n"
                    . "LEFT JOIN MANUFACTURING_ORDER mo ON mo.mo_id = fgrn.mo_id\n"
                    . "LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mo_id = mo.mo_id\n"
                    . "LEFT JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.mrf_id = mrf.mrf_id\n"
                    . "LEFT JOIN MATERIAL_OUTBOUND_DETAIL modet ON modet.rm_out_id = rmo.rm_out_id\n"
                    . "LEFT JOIN INVENTORY rm_inv ON rm_inv.inventory_id = modet.inventory_id\n"
                    . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.rm_in_id = rm_inv.rm_in_id\n"
                    . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = rmin.grn_id\n"
                    . "LEFT JOIN PURCHASE_ORDER po ON po.po_id = grn.po_id\n"
                    . "LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id\n"
                    . "LEFT JOIN DELIVERY_ORDER_LINE dol ON dol.inventory_id = fg_inv.inventory_id\n"
                    . "LEFT JOIN DELIVERY_ORDER d ON d.do_id = dol.do_id\n"
                    . "LEFT JOIN FINISHED_GOODS_OUTBOUND fgout ON fgout.do_id = d.do_id\n"
                    . "LEFT JOIN LOGISTICS_WAYBILL wb ON wb.do_id = d.do_id\n"
                    . "LEFT JOIN ACCOUNTS_RECEIVABLE_INVOICE ar ON ar.do_id = d.do_id\n"
                    . "WHERE fg_inv.inventory_id = '{$safeInvId}';";

                echo json_encode([
                    'ok' => true,
                    'chain_type' => 'production_fulfillment',
                    'focal' => ['table' => 'INVENTORY', 'pk' => $invId],
                    'standalone_badge' => $standaloneBadge,
                    'data' => array_merge($chain, ['rm_origin' => $rmOrigin]),
                    'sql' => $sql,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // 5. PRODUCTION & FULFILLMENT CHAIN TABLES
        $moIds = [];
        $soId = null;
        $seedDoIds = [];

        if ($type === 'MANUFACTURING_ORDER') {
            $r = query_all($db, "SELECT mo_id, so_id FROM MANUFACTURING_ORDER WHERE mo_id = ?", 's', [$id]);
            if (empty($r)) { echo json_encode(['ok' => false, 'error' => "MO '{$id}' not found."]); exit; }
            $moIds = [$id];
            $soId = $r[0]['so_id'];
        } elseif ($type === 'MATERIAL_REQUISITION') {
            $r = query_all($db, "SELECT mrf_id, mo_id FROM MATERIAL_REQUISITION WHERE mrf_id = ?", 's', [$id]);
            if (empty($r)) { echo json_encode(['ok' => false, 'error' => "MRF '{$id}' not found."]); exit; }
            $moIds = [$r[0]['mo_id']];
        } elseif ($type === 'ADDITIONAL_MATERIAL_REQUISITION') {
            $r = query_all($db, "SELECT amr_id, mo_id FROM ADDITIONAL_MATERIAL_REQUISITION WHERE amr_id = ?", 's', [$id]);
            if (empty($r)) { echo json_encode(['ok' => false, 'error' => "AMR '{$id}' not found."]); exit; }
            $moIds = [$r[0]['mo_id']];
        } elseif ($type === 'RAW_MATERIAL_OUTBOUND') {
            // MRF or AMR source (EMR handled above)
            $r = query_all($db, "
                SELECT rmo.rm_out_id, COALESCE(mrf.mo_id, amr.mo_id) AS mo_id
                FROM RAW_MATERIAL_OUTBOUND rmo
                LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mrf_id = rmo.mrf_id
                LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.amr_id = rmo.amr_id
                WHERE rmo.rm_out_id = ?
            ", 's', [$id]);
            if (empty($r)) { echo json_encode(['ok' => false, 'error' => "RMOUT '{$id}' not found."]); exit; }
            if (!empty($r[0]['mo_id'])) $moIds = [$r[0]['mo_id']];
        } elseif ($type === 'FQC_INSPECTION') {
            $r = query_all($db, "SELECT fqc_id, mo_id FROM FQC_INSPECTION WHERE fqc_id = ?", 's', [$id]);
            if (empty($r)) { echo json_encode(['ok' => false, 'error' => "FQC '{$id}' not found."]); exit; }
            $moIds = [$r[0]['mo_id']];
        } elseif ($type === 'FINISHED_GOODS_INBOUND') {
            $r = query_all($db, "SELECT fg_in_id, mo_id FROM FINISHED_GOODS_INBOUND WHERE fg_in_id = ?", 's', [$id]);
            if (empty($r)) { echo json_encode(['ok' => false, 'error' => "FGRN '{$id}' not found."]); exit; }
            $moIds = [$r[0]['mo_id']];
        } elseif (in_array($type, ['DELIVERY_ORDER', 'FINISHED_GOODS_OUTBOUND', 'LOGISTICS_WAYBILL', 'ACCOUNTS_RECEIVABLE_INVOICE'], true)) {
            $doId = null;
            if ($type === 'DELIVERY_ORDER') {
                $r = query_all($db, "SELECT do_id, so_id FROM DELIVERY_ORDER WHERE do_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "DO '{$id}' not found."]); exit; }
                $doId = $r[0]['do_id'];
                $soId = $r[0]['so_id'];
            } elseif ($type === 'FINISHED_GOODS_OUTBOUND') {
                $r = query_all($db, "SELECT f.fg_out_id, f.do_id, d.so_id FROM FINISHED_GOODS_OUTBOUND f JOIN DELIVERY_ORDER d ON d.do_id = f.do_id WHERE f.fg_out_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "FGOUT '{$id}' not found."]); exit; }
                $doId = $r[0]['do_id'];
                $soId = $r[0]['so_id'];
            } elseif ($type === 'LOGISTICS_WAYBILL') {
                $r = query_all($db, "SELECT w.waybill_id, w.do_id, d.so_id FROM LOGISTICS_WAYBILL w JOIN DELIVERY_ORDER d ON d.do_id = w.do_id WHERE w.waybill_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "Waybill '{$id}' not found."]); exit; }
                $doId = $r[0]['do_id'];
                $soId = $r[0]['so_id'];
            } elseif ($type === 'ACCOUNTS_RECEIVABLE_INVOICE') {
                $r = query_all($db, "SELECT ar_invoice_id, do_id, so_id FROM ACCOUNTS_RECEIVABLE_INVOICE WHERE ar_invoice_id = ?", 's', [$id]);
                if (empty($r)) { echo json_encode(['ok' => false, 'error' => "AR Invoice '{$id}' not found."]); exit; }
                $doId = $r[0]['do_id'];
                $soId = $r[0]['so_id'];
            }
            $seedDoIds = [$doId];
            // Trace upstream from DO_LINE -> INVENTORY -> FGRN -> MO
            $moFromDo = query_all($db, "
                SELECT DISTINCT fgrn.mo_id
                FROM DELIVERY_ORDER_LINE dol
                JOIN INVENTORY i ON i.inventory_id = dol.inventory_id
                JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.fg_in_id = i.fg_in_id
                WHERE dol.do_id = ?
            ", 's', [$doId]);
            $moIds = array_column($moFromDo, 'mo_id');
            if (empty($moIds) && $soId) {
                $moFromSo = query_all($db, "SELECT mo_id FROM MANUFACTURING_ORDER WHERE so_id = ?", 's', [$soId]);
                $moIds = array_column($moFromSo, 'mo_id');
            }
        }

        $chain = build_production_fulfillment_chain($db, $moIds, $soId, $seedDoIds);
        $standaloneBadge = ($chain['so'] === null && !empty($chain['mos'])) ? 'Make-to-Stock MO (No Linked SO)' : null;

        $pkCol = TABLES_SCHEMA[$type]['pk'][0];
        $aliasMap = [
            'MANUFACTURING_ORDER' => 'mo',
            'MATERIAL_REQUISITION' => 'mrf',
            'ADDITIONAL_MATERIAL_REQUISITION' => 'amr',
            'RAW_MATERIAL_OUTBOUND' => 'rmo',
            'FQC_INSPECTION' => 'fqc',
            'FINISHED_GOODS_INBOUND' => 'fgrn',
            'DELIVERY_ORDER' => 'd',
            'FINISHED_GOODS_OUTBOUND' => 'fgout',
            'LOGISTICS_WAYBILL' => 'wb',
            'ACCOUNTS_RECEIVABLE_INVOICE' => 'ar',
        ];
        $alias = $aliasMap[$type] ?? 'mo';

        $sql = "-- Bidirectional Production & Fulfillment Trace starting from {$type} ('{$safeId}')\n"
            . "SELECT so.so_id, mo.mo_id, p.product_name, mo.mo_status,\n"
            . "       mrf.mrf_id, amr.amr_id, rmo.rm_out_id, fqc.fqc_id, fqc.result_status,\n"
            . "       fgrn.fg_in_id, fg_inv.inventory_id, fg_inv.lot_number,\n"
            . "       d.do_id, fgout.fg_out_id, wb.waybill_id, ar.ar_invoice_id\n"
            . "FROM MANUFACTURING_ORDER mo\n"
            . "LEFT JOIN SALES_ORDER so ON so.so_id = mo.so_id\n"
            . "JOIN PRODUCT p ON p.product_id = mo.product_id\n"
            . "LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mo_id = mo.mo_id\n"
            . "LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.mo_id = mo.mo_id\n"
            . "LEFT JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.mrf_id = mrf.mrf_id OR rmo.amr_id = amr.amr_id\n"
            . "LEFT JOIN FQC_INSPECTION fqc ON fqc.mo_id = mo.mo_id\n"
            . "LEFT JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.mo_id = mo.mo_id\n"
            . "LEFT JOIN INVENTORY fg_inv ON fg_inv.fg_in_id = fgrn.fg_in_id\n"
            . "LEFT JOIN DELIVERY_ORDER_LINE dol ON dol.inventory_id = fg_inv.inventory_id\n"
            . "LEFT JOIN DELIVERY_ORDER d ON d.do_id = dol.do_id OR (d.so_id IS NOT NULL AND d.so_id = mo.so_id)\n"
            . "LEFT JOIN FINISHED_GOODS_OUTBOUND fgout ON fgout.do_id = d.do_id\n"
            . "LEFT JOIN LOGISTICS_WAYBILL wb ON wb.do_id = d.do_id\n"
            . "LEFT JOIN ACCOUNTS_RECEIVABLE_INVOICE ar ON ar.do_id = d.do_id\n"
            . "WHERE {$alias}.{$pkCol} = '{$safeId}';";

        echo json_encode([
            'ok' => true,
            'chain_type' => 'production_fulfillment',
            'focal' => ['table' => $type, 'pk' => $id],
            'standalone_badge' => $standaloneBadge,
            'data' => $chain,
            'sql' => $sql,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ==================== BIDIRECTIONAL LOT TRACEABILITY (RM & FG) ====================
    if ($action === 'lot_trace' || $action === 'backward_lot') {
        $lot = trim((string) ($_GET['lot'] ?? ''));
        $invRows = query_all($db, "
            SELECT i.*, p.product_name, rm.material_name, rm.unit_of_measure
            FROM INVENTORY i
            LEFT JOIN PRODUCT p ON p.product_id = i.product_id
            LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
            WHERE i.lot_number = ? OR i.inventory_id = ?
        ", 'ss', [$lot, $lot]);

        if (empty($invRows)) {
            echo json_encode(['ok' => false, 'error' => "Lot or Inventory ID '{$lot}' not found in INVENTORY."]);
            exit;
        }
        $inv = $invRows[0];
        $invId = $inv['inventory_id'];
        $safeLot = str_replace("'", "''", $inv['lot_number']);
        $safeInvId = str_replace("'", "''", $invId);

        // ---------- CASE A: RAW MATERIAL LOT (Upstream Origin + Downstream Recall Impact) ----------
        if ($inv['item_type'] === 'RAW_MATERIAL') {
            $rmins = !empty($inv['rm_in_id'])
                ? query_all($db, "SELECT * FROM RAW_MATERIAL_INBOUND WHERE rm_in_id = ?", 's', [$inv['rm_in_id']])
                : [];
            $grnIds = array_column($rmins, 'grn_id');
            $grns = query_in($db, "SELECT * FROM GOODS_RECEIPT_NOTE WHERE grn_id IN", $grnIds);

            // Match GRN_LINE specifically for this raw material
            $grnLines = !empty($grnIds) && !empty($inv['material_id'])
                ? query_all($db, "
                    SELECT * FROM GOODS_RECEIPT_NOTE_LINE
                    WHERE grn_id = ? AND material_id = ?
                  ", 'ss', [$grnIds[0], $inv['material_id']])
                : [];
            $iqcIds = array_column($grnLines, 'iqc_id');
            $iqcs = query_in($db, "SELECT * FROM IQC_INSPECTION WHERE iqc_id IN", $iqcIds);

            $poIds = array_column($grns, 'po_id');
            $pos = query_in($db, "
                SELECT po.*, s.supplier_name
                FROM PURCHASE_ORDER po
                JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
                WHERE po.po_id IN
            ", $poIds);
            $supIds = array_column($pos, 'supplier_id');
            $suppliers = query_in($db, "SELECT * FROM SUPPLIER WHERE supplier_id IN", $supIds);
            $prIds = array_column($pos, 'pr_id');
            $prs = query_in($db, "SELECT * FROM PURCHASE_REQUISITION WHERE pr_id IN", $prIds);

            $soIds = array_values(array_unique(array_filter(array_column($prs, 'so_id'))));
            $soBundle = !empty($soIds) ? fetch_so_bundle($db, $soIds[0]) : null;
            $aps = query_in($db, "SELECT * FROM ACCOUNTS_PAYABLE_VOUCHER WHERE grn_id IN", $grnIds);

            // Downstream: Every MATERIAL_OUTBOUND_DETAIL consumption of this RM lot
            $consumptions = query_all($db, "
                SELECT modet.rm_out_id, modet.quantity_issued,
                       rmo.source_type, rmo.mrf_id, rmo.amr_id, rmo.emr_id, rmo.outbound_date
                FROM MATERIAL_OUTBOUND_DETAIL modet
                JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.rm_out_id = modet.rm_out_id
                WHERE modet.inventory_id = ?
                ORDER BY rmo.outbound_date ASC
            ", 's', [$invId]);

            $downstreamBranches = [];
            foreach ($consumptions as $c) {
                $branch = [
                    'rm_out_id' => $c['rm_out_id'],
                    'source_type' => $c['source_type'],
                    'quantity_issued' => $c['quantity_issued'],
                    'outbound_date' => $c['outbound_date'],
                    'source_doc' => null,
                    'mo' => null,
                    'fqcs' => [],
                    'fgrns' => [],
                    'fg_lots' => [],
                    'dos' => [],
                    'customers' => [],
                ];

                $moId = null;
                if ($c['source_type'] === 'MRF' && !empty($c['mrf_id'])) {
                    $r = query_all($db, "SELECT * FROM MATERIAL_REQUISITION WHERE mrf_id = ?", 's', [$c['mrf_id']]);
                    $branch['source_doc'] = $r[0] ?? null;
                    $moId = $branch['source_doc']['mo_id'] ?? null;
                } elseif ($c['source_type'] === 'AMR' && !empty($c['amr_id'])) {
                    $r = query_all($db, "SELECT * FROM ADDITIONAL_MATERIAL_REQUISITION WHERE amr_id = ?", 's', [$c['amr_id']]);
                    $branch['source_doc'] = $r[0] ?? null;
                    $moId = $branch['source_doc']['mo_id'] ?? null;
                } elseif ($c['source_type'] === 'EMR' && !empty($c['emr_id'])) {
                    $r = query_all($db, "
                        SELECT emr.*, CONCAT(e.first_name, ' ', e.last_name) AS engineer_name
                        FROM ENGINEERING_MATERIAL_REQUEST emr
                        JOIN EMPLOYEE e ON e.emp_id = emr.engineer_id
                        WHERE emr.emr_id = ?
                    ", 's', [$c['emr_id']]);
                    $branch['source_doc'] = $r[0] ?? null;
                }

                if ($moId) {
                    $moRows = query_all($db, "
                        SELECT mo.*, p.product_name
                        FROM MANUFACTURING_ORDER mo
                        JOIN PRODUCT p ON p.product_id = mo.product_id
                        WHERE mo.mo_id = ?
                    ", 's', [$moId]);
                    $branch['mo'] = $moRows[0] ?? null;
                    $branch['fqcs'] = query_all($db, "SELECT * FROM FQC_INSPECTION WHERE mo_id = ? ORDER BY inspection_date ASC", 's', [$moId]);
                    $branch['fgrns'] = query_all($db, "SELECT * FROM FINISHED_GOODS_INBOUND WHERE mo_id = ? ORDER BY inbound_date ASC", 's', [$moId]);
                    $fgrnIds = array_column($branch['fgrns'], 'fg_in_id');
                    $branch['fg_lots'] = query_in($db, "
                        SELECT i.*, p.product_name
                        FROM INVENTORY i
                        LEFT JOIN PRODUCT p ON p.product_id = i.product_id
                        WHERE i.item_type = 'FINISHED_GOODS' AND i.fg_in_id IN
                    ", $fgrnIds, "ORDER BY i.inbound_date ASC");

                    $fgInvIds = array_column($branch['fg_lots'], 'inventory_id');
                    if (!empty($fgInvIds)) {
                        $dolRows = query_in($db, "SELECT DISTINCT do_id FROM DELIVERY_ORDER_LINE WHERE inventory_id IN", $fgInvIds);
                        $doIds = array_column($dolRows, 'do_id');
                        $branch['dos'] = query_in($db, "
                            SELECT d.*, so.customer_id, c.company_name
                            FROM DELIVERY_ORDER d
                            JOIN SALES_ORDER so ON so.so_id = d.so_id
                            JOIN CUSTOMER c ON c.customer_id = so.customer_id
                            WHERE d.do_id IN
                        ", $doIds, "ORDER BY d.dispatch_date ASC");

                        $custMap = [];
                        foreach ($branch['dos'] as $dRow) {
                            $custMap[$dRow['customer_id']] = [
                                'customer_id' => $dRow['customer_id'],
                                'company_name' => $dRow['company_name'],
                                'so_id' => $dRow['so_id'],
                                'do_id' => $dRow['do_id'],
                            ];
                        }
                        $branch['customers'] = array_values($custMap);
                    }
                }

                $downstreamBranches[] = $branch;
            }

            $sql = "-- [UPSTREAM] Raw Material Lot Origin: RM Lot -> RMIN -> GRN/IQC -> PO -> Supplier -> PR -> SO + AP\n"
                . "SELECT rm_inv.lot_number, rmin.rm_in_id, grn.grn_id, iqc.iqc_id, iqc.overall_result,\n"
                . "       po.po_id, s.supplier_name, pr.pr_id, pr.so_id, ap.ap_voucher_id\n"
                . "FROM INVENTORY rm_inv\n"
                . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.rm_in_id = rm_inv.rm_in_id\n"
                . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = rmin.grn_id\n"
                . "LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id AND grnl.material_id = rm_inv.material_id\n"
                . "LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id\n"
                . "LEFT JOIN PURCHASE_ORDER po ON po.po_id = grn.po_id\n"
                . "LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id\n"
                . "LEFT JOIN PURCHASE_REQUISITION pr ON pr.pr_id = po.pr_id\n"
                . "LEFT JOIN ACCOUNTS_PAYABLE_VOUCHER ap ON ap.grn_id = grn.grn_id\n"
                . "WHERE rm_inv.lot_number = '{$safeLot}';\n\n"
                . "-- [DOWNSTREAM] Raw Material Recall Impact: RM Lot -> RMOUT (MRF/AMR/EMR) -> MO -> FG Lots -> DO -> Customer\n"
                . "SELECT modet.quantity_issued, rmo.rm_out_id, rmo.source_type, rmo.mrf_id, rmo.amr_id, rmo.emr_id,\n"
                . "       mo.mo_id, fqc.fqc_id, fgrn.fg_in_id, fg_inv.lot_number AS resulting_fg_lot,\n"
                . "       d.do_id, c.customer_id, c.company_name\n"
                . "FROM MATERIAL_OUTBOUND_DETAIL modet\n"
                . "JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.rm_out_id = modet.rm_out_id\n"
                . "LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mrf_id = rmo.mrf_id\n"
                . "LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.amr_id = rmo.amr_id\n"
                . "LEFT JOIN MANUFACTURING_ORDER mo ON mo.mo_id = COALESCE(mrf.mo_id, amr.mo_id)\n"
                . "LEFT JOIN FQC_INSPECTION fqc ON fqc.mo_id = mo.mo_id\n"
                . "LEFT JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.mo_id = mo.mo_id\n"
                . "LEFT JOIN INVENTORY fg_inv ON fg_inv.fg_in_id = fgrn.fg_in_id AND fg_inv.item_type = 'FINISHED_GOODS'\n"
                . "LEFT JOIN DELIVERY_ORDER_LINE dol ON dol.inventory_id = fg_inv.inventory_id\n"
                . "LEFT JOIN DELIVERY_ORDER d ON d.do_id = dol.do_id\n"
                . "LEFT JOIN SALES_ORDER so ON so.so_id = d.so_id\n"
                . "LEFT JOIN CUSTOMER c ON c.customer_id = so.customer_id\n"
                . "WHERE modet.inventory_id = '{$safeInvId}';";

            echo json_encode([
                'ok' => true,
                'item_type' => 'RAW_MATERIAL',
                'inventory' => $inv,
                'upstream' => [
                    'rmins' => $rmins,
                    'grns' => $grns,
                    'grn_lines' => $grnLines,
                    'iqcs' => $iqcs,
                    'pos' => $pos,
                    'suppliers' => $suppliers,
                    'prs' => $prs,
                    'so' => $soBundle['so'] ?? null,
                    'standalone_pr' => ($soBundle === null && !empty($prs)),
                    'aps' => $aps,
                ],
                'downstream' => [
                    'branches' => $downstreamBranches,
                ],
                'sql' => $sql,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // ---------- CASE B: FINISHED GOODS LOT (Upstream Build & Suppliers + Downstream Dispatch & AR) ----------
        $fgrn = null; $fqc = null; $mo = null; $so = null;
        $mrfs = []; $amrs = []; $rmouts = []; $rmLots = [];
        $rmUpstream = ['rmins' => [], 'grns' => [], 'iqcs' => [], 'pos' => [], 'prs' => [], 'suppliers' => []];

        if (!empty($inv['fg_in_id'])) {
            $fgrnRows = query_all($db, "SELECT * FROM FINISHED_GOODS_INBOUND WHERE fg_in_id = ?", 's', [$inv['fg_in_id']]);
            $fgrn = $fgrnRows[0] ?? null;
            if ($fgrn) {
                $fqcRows = query_all($db, "SELECT * FROM FQC_INSPECTION WHERE fqc_id = ?", 's', [$fgrn['fqc_id']]);
                $fqc = $fqcRows[0] ?? null;
                $moRows = query_all($db, "
                    SELECT mo.*, p.product_name, bh.revision_no
                    FROM MANUFACTURING_ORDER mo
                    JOIN PRODUCT p ON p.product_id = mo.product_id
                    JOIN BOM_HEADER bh ON bh.bom_id = mo.bom_id
                    WHERE mo.mo_id = ?
                ", 's', [$fgrn['mo_id']]);
                $mo = $moRows[0] ?? null;
            }
            if ($mo) {
                $moId = $mo['mo_id'];
                if (!empty($mo['so_id'])) {
                    $soB = fetch_so_bundle($db, $mo['so_id']);
                    $so = $soB['so'] ?? null;
                }
                $mrfs = query_all($db, "SELECT * FROM MATERIAL_REQUISITION WHERE mo_id = ?", 's', [$moId]);
                $amrs = query_all($db, "
                    SELECT amr.*, rm.material_name
                    FROM ADDITIONAL_MATERIAL_REQUISITION amr
                    JOIN RAW_MATERIAL rm ON rm.material_id = amr.material_id
                    WHERE amr.mo_id = ?
                ", 's', [$moId]);
                $rmouts = query_all($db, "
                    SELECT rmo.*
                    FROM RAW_MATERIAL_OUTBOUND rmo
                    LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mrf_id = rmo.mrf_id
                    LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.amr_id = rmo.amr_id
                    WHERE mrf.mo_id = ? OR amr.mo_id = ?
                    ORDER BY rmo.outbound_date ASC
                ", 'ss', [$moId, $moId]);
                $rmOutIds = array_column($rmouts, 'rm_out_id');
                $rmLots = query_in($db, "
                    SELECT i.*, rm.material_name, modet.quantity_issued, modet.rm_out_id
                    FROM MATERIAL_OUTBOUND_DETAIL modet
                    JOIN INVENTORY i ON i.inventory_id = modet.inventory_id
                    LEFT JOIN RAW_MATERIAL rm ON rm.material_id = i.material_id
                    WHERE modet.rm_out_id IN
                ", $rmOutIds, "ORDER BY i.inbound_date ASC");
                $rmUpstream = trace_rm_lots_upstream($db, $rmLots);
            }
        }

        // Downstream: DELIVERY_ORDER_LINE + FINISHED_GOODS_OUTBOUND_DETAIL for this FG lot
        $doLines = query_all($db, "SELECT * FROM DELIVERY_ORDER_LINE WHERE inventory_id = ?", 's', [$invId]);
        $doIds = array_values(array_unique(array_column($doLines, 'do_id')));
        $dos = query_in($db, "
            SELECT d.*, so.customer_id, c.company_name
            FROM DELIVERY_ORDER d
            JOIN SALES_ORDER so ON so.so_id = d.so_id
            JOIN CUSTOMER c ON c.customer_id = so.customer_id
            WHERE d.do_id IN
        ", $doIds, "ORDER BY d.dispatch_date ASC");

        $fgOutDetails = query_all($db, "
            SELECT fgod.fg_out_id, fgod.quantity_issued, fgo.do_id, fgo.outbound_date
            FROM FINISHED_GOODS_OUTBOUND_DETAIL fgod
            JOIN FINISHED_GOODS_OUTBOUND fgo ON fgo.fg_out_id = fgod.fg_out_id
            WHERE fgod.inventory_id = ?
            ORDER BY fgo.outbound_date ASC
        ", 's', [$invId]);

        $waybills = query_in($db, "SELECT * FROM LOGISTICS_WAYBILL WHERE do_id IN", $doIds);
        $ars = query_in($db, "SELECT * FROM ACCOUNTS_RECEIVABLE_INVOICE WHERE do_id IN", $doIds, "ORDER BY invoice_date ASC");

        $shippedSoIds = array_values(array_unique(array_column($dos, 'so_id')));
        $shippedSos = query_in($db, "
            SELECT so.*, c.company_name
            FROM SALES_ORDER so
            JOIN CUSTOMER c ON c.customer_id = so.customer_id
            WHERE so.so_id IN
        ", $shippedSoIds);

        $sql = "-- [UPSTREAM] Finished Goods Lot Origin: FG Lot -> FGRN/FQC -> MO -> RMOUT -> RM Lots -> RMIN -> GRN/IQC -> PO -> Supplier\n"
            . "SELECT fg_inv.lot_number AS fg_lot, p.product_name, fgrn.fg_in_id, fqc.fqc_id, mo.mo_id,\n"
            . "       rmo.rm_out_id, rm_inv.lot_number AS rm_lot, rm.material_name, modet.quantity_issued,\n"
            . "       rmin.rm_in_id, grn.grn_id, iqc.iqc_id, po.po_id, s.supplier_id, s.supplier_name\n"
            . "FROM INVENTORY fg_inv\n"
            . "JOIN PRODUCT p ON p.product_id = fg_inv.product_id\n"
            . "JOIN FINISHED_GOODS_INBOUND fgrn ON fgrn.fg_in_id = fg_inv.fg_in_id\n"
            . "JOIN FQC_INSPECTION fqc ON fqc.fqc_id = fgrn.fqc_id\n"
            . "JOIN MANUFACTURING_ORDER mo ON mo.mo_id = fgrn.mo_id\n"
            . "LEFT JOIN MATERIAL_REQUISITION mrf ON mrf.mo_id = mo.mo_id\n"
            . "LEFT JOIN ADDITIONAL_MATERIAL_REQUISITION amr ON amr.mo_id = mo.mo_id\n"
            . "LEFT JOIN RAW_MATERIAL_OUTBOUND rmo ON rmo.mrf_id = mrf.mrf_id OR rmo.amr_id = amr.amr_id\n"
            . "LEFT JOIN MATERIAL_OUTBOUND_DETAIL modet ON modet.rm_out_id = rmo.rm_out_id\n"
            . "LEFT JOIN INVENTORY rm_inv ON rm_inv.inventory_id = modet.inventory_id\n"
            . "LEFT JOIN RAW_MATERIAL rm ON rm.material_id = rm_inv.material_id\n"
            . "LEFT JOIN RAW_MATERIAL_INBOUND rmin ON rmin.rm_in_id = rm_inv.rm_in_id\n"
            . "LEFT JOIN GOODS_RECEIPT_NOTE grn ON grn.grn_id = rmin.grn_id\n"
            . "LEFT JOIN GOODS_RECEIPT_NOTE_LINE grnl ON grnl.grn_id = grn.grn_id AND grnl.material_id = rm_inv.material_id\n"
            . "LEFT JOIN IQC_INSPECTION iqc ON iqc.iqc_id = grnl.iqc_id\n"
            . "LEFT JOIN PURCHASE_ORDER po ON po.po_id = grn.po_id\n"
            . "LEFT JOIN SUPPLIER s ON s.supplier_id = po.supplier_id\n"
            . "WHERE fg_inv.lot_number = '{$safeLot}';\n\n"
            . "-- [DOWNSTREAM] Finished Goods Lot Dispatch & Billing: FG Lot -> DO -> FGOUT & Waybill -> AR Invoice -> Customer\n"
            . "SELECT dol.do_id, dol.quantity_shipped, d.dispatch_date, d.customer_sign_off_status,\n"
            . "       fgo.fg_out_id, fgod.quantity_issued, wb.waybill_id, wb.carrier_name, wb.shipment_status,\n"
            . "       ar.ar_invoice_id, ar.total_billed, ar.payment_status, so.so_id, c.company_name\n"
            . "FROM DELIVERY_ORDER_LINE dol\n"
            . "JOIN DELIVERY_ORDER d ON d.do_id = dol.do_id\n"
            . "JOIN SALES_ORDER so ON so.so_id = d.so_id\n"
            . "JOIN CUSTOMER c ON c.customer_id = so.customer_id\n"
            . "LEFT JOIN FINISHED_GOODS_OUTBOUND fgo ON fgo.do_id = d.do_id\n"
            . "LEFT JOIN FINISHED_GOODS_OUTBOUND_DETAIL fgod ON fgod.fg_out_id = fgo.fg_out_id AND fgod.inventory_id = dol.inventory_id\n"
            . "LEFT JOIN LOGISTICS_WAYBILL wb ON wb.do_id = d.do_id\n"
            . "LEFT JOIN ACCOUNTS_RECEIVABLE_INVOICE ar ON ar.do_id = d.do_id\n"
            . "WHERE dol.inventory_id = '{$safeInvId}';";

        echo json_encode([
            'ok' => true,
            'item_type' => 'FINISHED_GOODS',
            'inventory' => $inv,
            'upstream' => [
                'fgrn' => $fgrn,
                'fqc' => $fqc,
                'mo' => $mo,
                'so' => $so,
                'make_to_stock' => ($mo !== null && empty($mo['so_id'])),
                'mrfs' => $mrfs,
                'amrs' => $amrs,
                'rmouts' => $rmouts,
                'rm_lots' => $rmLots,
                'rmins' => $rmUpstream['rmins'],
                'grns' => $rmUpstream['grns'],
                'iqcs' => $rmUpstream['iqcs'],
                'pos' => $rmUpstream['pos'],
                'suppliers' => $rmUpstream['suppliers'],
            ],
            'downstream' => [
                'do_lines' => $doLines,
                'dos' => $dos,
                'fg_outs' => $fgOutDetails,
                'waybills' => $waybills,
                'ars' => $ars,
                'sales_orders' => $shippedSos,
            ],
            'sql' => $sql,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => "Unknown action: {$action}"]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
