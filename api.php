<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema_config.php';

/**
 * Formats a value for human-readable SQL display only (execution uses prepared statements).
 */
function format_sql_literal(mixed $val, string $type): string
{
    if ($val === null) {
        return 'NULL';
    }
    if (in_array($type, ['int', 'decimal'], true) && is_numeric((string) $val)) {
        return (string) $val;
    }
    return "'" . str_replace("'", "''", (string) $val) . "'";
}

/**
 * Converts empty string to null; normalizes datetime-local "T" to MySQL space.
 */
function normalize_value(mixed $raw, array $colDef): mixed
{
    if ($raw === null) {
        return null;
    }
    $str = trim((string) $raw);
    if ($str === '') {
        return null;
    }
    if ($colDef['type'] === 'datetime') {
        $str = str_replace('T', ' ', $str);
        if (strlen($str) === 16) {
            $str .= ':00';
        }
    }
    return $str;
}

/**
 * Returns mysqli bind_param type character.
 */
function bind_type(string $colType, mixed $val): string
{
    if ($val === null) {
        return 's';
    }
    if ($colType === 'int' && filter_var($val, FILTER_VALIDATE_INT) !== false) {
        return 'i';
    }
    if ($colType === 'decimal' && is_numeric((string) $val)) {
        return 'd';
    }
    return 's';
}

/**
 * Translates raw MySQLi errors into plain-English Business Rule explanations.
 */
function explain_db_error(int $errno, string $message, string $table): string
{
    foreach (CONSTRAINT_EXPLANATIONS as $constraint => $explanation) {
        if (stripos($message, $constraint) !== false) {
            return $explanation;
        }
    }

    if ($errno === 1062) {
        if (stripos($message, 'PRIMARY') !== false) {
            return "Entity Integrity Violation (Duplicate Primary Key): A record with this Primary Key already exists in {$table}.";
        }
        return "Uniqueness Constraint Violation: A UNIQUE column or composite key value already exists in {$table}.";
    }

    if ($errno === 1452) {
        return "Referential Integrity Violation (Foreign Key): The referenced parent record does not exist. Insert the parent record first or select a valid Foreign Key from the dropdown.";
    }

    if ($errno === 1451) {
        return "Referential Integrity Violation (Delete Restricted): This {$table} record is referenced by child records in another table. Delete or update dependent child records first.";
    }

    if ($errno === 1048) {
        return "Mandatory Field Violation (NOT NULL): One or more required columns in {$table} cannot be NULL.";
    }

    if ($errno === 4025 || $errno === 3819) {
        return "Domain / Business Rule CHECK Constraint Failed: One or more values violate a CHECK constraint on {$table}.";
    }

    if ($errno === 1265 || $errno === 1366 || $errno === 1292 || $errno === 1406) {
        return "Data Type / Format / Length Violation: Check numeric formats, date format (YYYY-MM-DD), or maximum column length on {$table}.";
    }

    return "Database rejected this operation on {$table} (MySQLi Error #{$errno}). Inspect the raw error above for the exact constraint.";
}

/**
 * Fetches FK dropdown options for all foreign keys in a table.
 */
function load_fk_options(mysqli $db, string $table): array
{
    $schema = TABLES_SCHEMA[$table];
    $fkOptions = [];

    foreach ($schema['columns'] as $colName => $colDef) {
        if (!isset($colDef['fk'])) {
            continue;
        }
        $parentTable = $colDef['fk']['table'];
        $parentCol   = $colDef['fk']['column'];
        if (!isset(TABLES_SCHEMA[$parentTable])) {
            continue;
        }
        $parentMeta  = TABLES_SCHEMA[$parentTable];
        $displayExpr = $parentMeta['display_expr'] ?? $parentCol;
        $orderBy     = $parentMeta['order_by'] ?? "`{$parentCol}` ASC";

        $sql = "SELECT `{$parentCol}` AS val, {$displayExpr} AS label FROM `{$parentTable}` ORDER BY {$orderBy} LIMIT 300";
        $res = $db->query($sql);
        $opts = [];
        while ($row = $res->fetch_assoc()) {
            $opts[] = [
                'value' => $row['val'],
                'label' => $row['label'],
            ];
        }
        $fkOptions[$colName] = $opts;
    }

    // Special helper: for IQC_INSPECTION.po_line_no, also return existing PURCHASE_ORDER_LINE pairs
    if ($table === 'IQC_INSPECTION') {
        $res = $db->query("SELECT po_id, line_no, material_id, quantity_ordered FROM PURCHASE_ORDER_LINE ORDER BY po_id, line_no LIMIT 300");
        $pairs = [];
        while ($row = $res->fetch_assoc()) {
            $pairs[] = $row;
        }
        $fkOptions['_po_lines'] = $pairs;
    }

    return $fkOptions;
}

/**
 * Fetches live row counts for all 35 tables.
 */
function get_table_counts(mysqli $db): array
{
    $counts = [];
    foreach (array_keys(TABLES_SCHEMA) as $tbl) {
        $res = $db->query("SELECT COUNT(*) AS cnt FROM `{$tbl}`");
        $row = $res->fetch_assoc();
        $counts[$tbl] = (int) ($row['cnt'] ?? 0);
    }
    return $counts;
}

/**
 * Fetches rows for a table.
 */
function fetch_table_rows(mysqli $db, string $table): array
{
    $schema = TABLES_SCHEMA[$table];
    if (isset($schema['order_by'])) {
        $orderBy = $schema['order_by'];
    } else {
        $pkOrder = array_map(static fn(string $c): string => "`{$c}` ASC", $schema['pk']);
        $orderBy = implode(', ', $pkOrder);
    }

    $sql = "SELECT * FROM `{$table}` ORDER BY {$orderBy} LIMIT 500";
    $res = $db->query($sql);
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    return [$rows, $sql];
}

try {
    $db = get_db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'schema';

        if ($action === 'schema') {
            echo json_encode([
                'ok' => true,
                'departments' => DEPARTMENTS,
                'tables' => TABLES_SCHEMA,
                'clickable_ids' => CLICKABLE_ID_MAP,
                'counts' => get_table_counts($db),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'list') {
            $table = strtoupper((string) ($_GET['table'] ?? ''));
            if (!isset(TABLES_SCHEMA[$table])) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'raw_error' => "Unknown table: {$table}"]);
                exit;
            }
            [$rows, $sql] = fetch_table_rows($db, $table);

            // Provide unit price / amount lookup maps for auto-calculation in frontend
            $lookups = [];
            if ($table === 'SALES_ORDER_LINE') {
                $r = $db->query("SELECT product_id, unit_price FROM PRODUCT");
                while ($row = $r->fetch_assoc()) $lookups['product_prices'][$row['product_id']] = (float) $row['unit_price'];
            } elseif ($table === 'PURCHASE_ORDER_LINE') {
                $r = $db->query("SELECT material_id, unit_cost FROM RAW_MATERIAL");
                while ($row = $r->fetch_assoc()) $lookups['material_costs'][$row['material_id']] = (float) $row['unit_cost'];
            } elseif ($table === 'ACCOUNTS_PAYABLE_VOUCHER') {
                $r = $db->query("SELECT po_id, total_cost FROM PURCHASE_ORDER");
                while ($row = $r->fetch_assoc()) $lookups['po_totals'][$row['po_id']] = (float) $row['total_cost'];
            } elseif ($table === 'ACCOUNTS_RECEIVABLE_INVOICE') {
                $r = $db->query("SELECT so_id, total_amount FROM SALES_ORDER");
                while ($row = $r->fetch_assoc()) $lookups['so_totals'][$row['so_id']] = (float) $row['total_amount'];
            } elseif ($table === 'SALES_ORDER') {
                $r = $db->query("SELECT so_id, COALESCE(SUM(subtotal), 0) AS line_sum FROM SALES_ORDER_LINE GROUP BY so_id");
                while ($row = $r->fetch_assoc()) $lookups['so_line_sums'][$row['so_id']] = (float) $row['line_sum'];
            } elseif ($table === 'PURCHASE_ORDER') {
                $r = $db->query("SELECT po_id, COALESCE(SUM(line_total), 0) AS line_sum FROM PURCHASE_ORDER_LINE GROUP BY po_id");
                while ($row = $r->fetch_assoc()) $lookups['po_line_sums'][$row['po_id']] = (float) $row['line_sum'];
            }

            echo json_encode([
                'ok' => true,
                'table' => $table,
                'rows' => $rows,
                'row_count' => count($rows),
                'fk_options' => load_fk_options($db, $table),
                'lookups' => $lookups,
                'sql' => $sql,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch active BOM materials for a Material Requisition (MRF -> MO -> Product -> Active BOM -> BOM_DETAIL)
        if ($action === 'mrf_bom_lines') {
            $mrfId = trim((string) ($_GET['mrf_id'] ?? ''));
            if ($mrfId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing mrf_id.']);
                exit;
            }
            $stmt = $db->prepare("
                SELECT mrf.mrf_id, mo.mo_id, mo.product_id, mo.bom_id AS mo_bom_id, mo.planned_quantity,
                       p.product_name,
                       COALESCE(active_bh.bom_id, mo.bom_id) AS resolved_bom_id,
                       COALESCE(active_bh.revision_no, mo_bh.revision_no) AS revision_no,
                       CASE WHEN active_bh.bom_id IS NOT NULL THEN 'Y' ELSE 'N' END AS used_active_bom
                FROM MATERIAL_REQUISITION mrf
                JOIN MANUFACTURING_ORDER mo ON mo.mo_id = mrf.mo_id
                JOIN PRODUCT p ON p.product_id = mo.product_id
                LEFT JOIN BOM_HEADER active_bh ON active_bh.product_id = mo.product_id AND active_bh.is_active = 'Y'
                LEFT JOIN BOM_HEADER mo_bh ON mo_bh.bom_id = mo.bom_id
                WHERE mrf.mrf_id = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $mrfId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "MRF '{$mrfId}' not found."]);
                exit;
            }

            $bomId = $hdr['resolved_bom_id'];
            $plannedQty = (int) $hdr['planned_quantity'];

            // Find next line_no for this MRF
            $stmtMax = $db->prepare("SELECT COALESCE(MAX(line_no), 0) AS max_line FROM MATERIAL_REQUISITION_LINE WHERE mrf_id = ?");
            $stmtMax->bind_param('s', $mrfId);
            $stmtMax->execute();
            $nextLine = (int) ($stmtMax->get_result()->fetch_assoc()['max_line'] ?? 0) + 1;
            $stmtMax->close();

            // Fetch BOM_DETAIL materials
            $stmtBom = $db->prepare("
                SELECT bd.material_id, rm.material_name, rm.unit_of_measure,
                       bd.quantity_required, bd.scrap_allowance_pct
                FROM BOM_DETAIL bd
                JOIN RAW_MATERIAL rm ON rm.material_id = bd.material_id
                WHERE bd.bom_id = ?
                ORDER BY bd.material_id ASC
            ");
            $stmtBom->bind_param('s', $bomId);
            $stmtBom->execute();
            $resBom = $stmtBom->get_result();
            $lines = [];
            while ($row = $resBom->fetch_assoc()) {
                $qtyPerUnit = (float) $row['quantity_required'];
                $scrapPct   = (float) $row['scrap_allowance_pct'];
                $calcQty    = round($qtyPerUnit * $plannedQty * (1.0 + ($scrapPct / 100.0)), 2);
                $lines[] = [
                    'line_no' => $nextLine++,
                    'material_id' => $row['material_id'],
                    'material_name' => $row['material_name'],
                    'unit_of_measure' => $row['unit_of_measure'],
                    'quantity_required_per_unit' => $qtyPerUnit,
                    'scrap_allowance_pct' => $scrapPct,
                    'quantity_requested' => $calcQty,
                ];
            }
            $stmtBom->close();

            echo json_encode([
                'ok' => true,
                'header' => $hdr,
                'lines' => $lines,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch PR Lines (Order-driven SO BOM shortage OR Standalone Safety-Stock below reorder_level)
        if ($action === 'pr_auto_lines') {
            $prId = trim((string) ($_GET['pr_id'] ?? ''));
            if ($prId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing pr_id.']);
                exit;
            }
            $stmt = $db->prepare("SELECT pr_id, so_id, pr_status, request_date, required_by_date FROM PURCHASE_REQUISITION WHERE pr_id = ? LIMIT 1");
            $stmt->bind_param('s', $prId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "PR '{$prId}' not found."]);
                exit;
            }

            $stmtMax = $db->prepare("SELECT COALESCE(MAX(line_no), 0) AS max_line FROM PURCHASE_REQUISITION_LINE WHERE pr_id = ?");
            $stmtMax->bind_param('s', $prId);
            $stmtMax->execute();
            $nextLine = (int) ($stmtMax->get_result()->fetch_assoc()['max_line'] ?? 0) + 1;
            $stmtMax->close();

            $lines = [];
            if (!empty($hdr['so_id'])) {
                // Order-driven PR: SO_LINE -> Active BOM -> BOM_DETAIL vs current RM INVENTORY
                $stmtSo = $db->prepare("
                    SELECT bd.material_id, rm.material_name, rm.unit_of_measure,
                           ROUND(SUM(sol.quantity_ordered * bd.quantity_required * (1 + bd.scrap_allowance_pct / 100)), 2) AS total_required,
                           COALESCE(inv.on_hand, 0) AS current_stock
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
                    WHERE sol.so_id = ?
                    GROUP BY bd.material_id, rm.material_name, rm.unit_of_measure, inv.on_hand
                    ORDER BY bd.material_id ASC
                ");
                $stmtSo->bind_param('s', $hdr['so_id']);
                $stmtSo->execute();
                $resSo = $stmtSo->get_result();
                while ($row = $resSo->fetch_assoc()) {
                    $req = (float) $row['total_required'];
                    $stk = (float) $row['current_stock'];
                    $shortage = max(0.0, round($req - $stk, 2));
                    $lines[] = [
                        'line_no' => $nextLine++,
                        'material_id' => $row['material_id'],
                        'material_name' => $row['material_name'],
                        'unit_of_measure' => $row['unit_of_measure'],
                        'quantity_requested' => $shortage > 0 ? $shortage : $req,
                        'checked' => $shortage > 0,
                        'note' => "Req: {$req} | Stock: {$stk} | Shortage: {$shortage}",
                    ];
                }
                $stmtSo->close();
                $hdr['mode'] = 'SO_BOM_SHORTAGE';
            } else {
                // Standalone Safety-Stock PR: materials where current stock <= reorder_level
                $resLow = $db->query("
                    SELECT rm.material_id, rm.material_name, rm.unit_of_measure, rm.reorder_level,
                           COALESCE(SUM(i.remaining_quantity), 0) AS current_stock
                    FROM RAW_MATERIAL rm
                    LEFT JOIN INVENTORY i ON i.material_id = rm.material_id AND i.item_type = 'RAW_MATERIAL' AND i.remaining_quantity > 0
                    GROUP BY rm.material_id, rm.material_name, rm.unit_of_measure, rm.reorder_level
                    HAVING COALESCE(SUM(i.remaining_quantity), 0) <= rm.reorder_level
                    ORDER BY (rm.reorder_level - COALESCE(SUM(i.remaining_quantity), 0)) DESC
                ");
                while ($row = $resLow->fetch_assoc()) {
                    $reorder = (float) $row['reorder_level'];
                    $stk = (float) $row['current_stock'];
                    $replenish = max(1.0, round($reorder - $stk, 2));
                    $lines[] = [
                        'line_no' => $nextLine++,
                        'material_id' => $row['material_id'],
                        'material_name' => $row['material_name'],
                        'unit_of_measure' => $row['unit_of_measure'],
                        'quantity_requested' => $replenish,
                        'checked' => true,
                        'note' => "Stock: {$stk} / Reorder: {$reorder}",
                    ];
                }
                $hdr['mode'] = 'SAFETY_STOCK';
            }

            echo json_encode(['ok' => true, 'header' => $hdr, 'lines' => $lines], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch GRN Lines from IQC-Passed PO Lines (BR 6.1: PASS / CONDITIONAL_PASS only, excluding REJECT & already received)
        if ($action === 'grn_iqc_lines') {
            $grnId = trim((string) ($_GET['grn_id'] ?? ''));
            if ($grnId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing grn_id.']);
                exit;
            }
            $stmt = $db->prepare("
                SELECT g.grn_id, g.po_id, g.supplier_do_no, g.storage_zone, po.supplier_id, s.supplier_name
                FROM GOODS_RECEIPT_NOTE g
                JOIN PURCHASE_ORDER po ON po.po_id = g.po_id
                JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
                WHERE g.grn_id = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $grnId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "GRN '{$grnId}' not found."]);
                exit;
            }

            $stmtMax = $db->prepare("SELECT COALESCE(MAX(line_no), 0) AS max_line FROM GOODS_RECEIPT_NOTE_LINE WHERE grn_id = ?");
            $stmtMax->bind_param('s', $grnId);
            $stmtMax->execute();
            $nextLine = (int) ($stmtMax->get_result()->fetch_assoc()['max_line'] ?? 0) + 1;
            $stmtMax->close();

            $stmtIqc = $db->prepare("
                SELECT pol.line_no AS po_line_no, pol.material_id, rm.material_name, pol.quantity_ordered,
                       iqc.iqc_id, iqc.overall_result, iqc.defects_found
                FROM PURCHASE_ORDER_LINE pol
                JOIN RAW_MATERIAL rm ON rm.material_id = pol.material_id
                JOIN IQC_INSPECTION iqc ON iqc.po_id = pol.po_id AND iqc.po_line_no = pol.line_no
                LEFT JOIN GOODS_RECEIPT_NOTE_LINE existing ON existing.iqc_id = iqc.iqc_id
                WHERE pol.po_id = ?
                  AND iqc.overall_result IN ('PASS', 'CONDITIONAL_PASS')
                  AND existing.iqc_id IS NULL
                ORDER BY pol.line_no ASC
            ");
            $stmtIqc->bind_param('s', $hdr['po_id']);
            $stmtIqc->execute();
            $resIqc = $stmtIqc->get_result();
            $lines = [];
            while ($row = $resIqc->fetch_assoc()) {
                $ord = (float) $row['quantity_ordered'];
                $rej = (float) $row['defects_found'];
                $rec = max(0.01, round($ord - $rej, 2));
                $lines[] = [
                    'line_no' => $nextLine++,
                    'material_id' => $row['material_id'],
                    'material_name' => $row['material_name'],
                    'iqc_id' => $row['iqc_id'],
                    'overall_result' => $row['overall_result'],
                    'quantity_received' => $rec,
                    'quantity_rejected' => $rej,
                    'note' => "PO #{$row['po_line_no']} · IQC {$row['overall_result']}",
                ];
            }
            $stmtIqc->close();

            echo json_encode(['ok' => true, 'header' => $hdr, 'lines' => $lines], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch Strict FIFO Raw Material Lots for MATERIAL_OUTBOUND_DETAIL (MRF / AMR / EMR -> INVENTORY inbound_date ASC)
        if ($action === 'rmout_fifo_lines') {
            $rmOutId = trim((string) ($_GET['rm_out_id'] ?? ''));
            if ($rmOutId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing rm_out_id.']);
                exit;
            }
            $stmt = $db->prepare("SELECT * FROM RAW_MATERIAL_OUTBOUND WHERE rm_out_id = ? LIMIT 1");
            $stmt->bind_param('s', $rmOutId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "RMOUT '{$rmOutId}' not found."]);
                exit;
            }

            // Collect required materials from MRF, AMR, or EMR
            $needed = [];
            if ($hdr['source_type'] === 'MRF' && !empty($hdr['mrf_id'])) {
                $s = $db->prepare("SELECT mrl.material_id, rm.material_name, mrl.quantity_requested AS qty FROM MATERIAL_REQUISITION_LINE mrl JOIN RAW_MATERIAL rm ON rm.material_id = mrl.material_id WHERE mrl.mrf_id = ? ORDER BY mrl.line_no ASC");
                $s->bind_param('s', $hdr['mrf_id']);
                $s->execute();
                $r = $s->get_result();
                while ($row = $r->fetch_assoc()) $needed[] = $row;
                $s->close();
            } elseif ($hdr['source_type'] === 'AMR' && !empty($hdr['amr_id'])) {
                $s = $db->prepare("SELECT amr.material_id, rm.material_name, amr.quantity_requested AS qty FROM ADDITIONAL_MATERIAL_REQUISITION amr JOIN RAW_MATERIAL rm ON rm.material_id = amr.material_id WHERE amr.amr_id = ?");
                $s->bind_param('s', $hdr['amr_id']);
                $s->execute();
                $r = $s->get_result();
                while ($row = $r->fetch_assoc()) $needed[] = $row;
                $s->close();
            } elseif ($hdr['source_type'] === 'EMR' && !empty($hdr['emr_id'])) {
                $s = $db->prepare("SELECT emr.material_id, rm.material_name, emr.quantity_used AS qty FROM ENGINEERING_MATERIAL_REQUEST emr JOIN RAW_MATERIAL rm ON rm.material_id = emr.material_id WHERE emr.emr_id = ?");
                $s->bind_param('s', $hdr['emr_id']);
                $s->execute();
                $r = $s->get_result();
                while ($row = $r->fetch_assoc()) $needed[] = $row;
                $s->close();
            }

            // Strict FIFO allocation (inbound_date ASC, inventory_id ASC)
            $lines = [];
            $shortages = [];
            $stmtInv = $db->prepare("
                SELECT inventory_id, lot_number, bin_location, remaining_quantity, inbound_date
                FROM INVENTORY
                WHERE item_type = 'RAW_MATERIAL' AND material_id = ? AND remaining_quantity > 0
                ORDER BY inbound_date ASC, inventory_id ASC
            ");
            foreach ($needed as $reqItem) {
                $remToIssue = (float) $reqItem['qty'];
                $stmtInv->bind_param('s', $reqItem['material_id']);
                $stmtInv->execute();
                $resInv = $stmtInv->get_result();
                while ($lot = $resInv->fetch_assoc()) {
                    if ($remToIssue <= 0) break;
                    $avail = (float) $lot['remaining_quantity'];
                    $take = round(min($avail, $remToIssue), 2);
                    if ($take > 0) {
                        $lines[] = [
                            'inventory_id' => $lot['inventory_id'],
                            'lot_number' => $lot['lot_number'],
                            'material_id' => $reqItem['material_id'],
                            'material_name' => $reqItem['material_name'],
                            'inbound_date' => $lot['inbound_date'],
                            'available_qty' => $avail,
                            'quantity_issued' => $take,
                            'note' => "FIFO {$lot['inbound_date']} · Bin {$lot['bin_location']} (Avail: {$avail})",
                        ];
                        $remToIssue = round($remToIssue - $take, 2);
                    }
                }
                if ($remToIssue > 0) {
                    $shortages[] = "{$reqItem['material_id']} short by {$remToIssue}";
                }
            }
            $stmtInv->close();

            echo json_encode(['ok' => true, 'header' => $hdr, 'lines' => $lines, 'shortages' => $shortages], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch Strict FIFO Finished Goods Lots for DELIVERY_ORDER_LINE (DO -> SO_LINE -> INVENTORY FG inbound_date ASC)
        if ($action === 'do_fifo_lines') {
            $doId = trim((string) ($_GET['do_id'] ?? ''));
            if ($doId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing do_id.']);
                exit;
            }
            $stmt = $db->prepare("
                SELECT d.do_id, d.so_id, d.packing_list_no, c.company_name
                FROM DELIVERY_ORDER d
                JOIN SALES_ORDER so ON so.so_id = d.so_id
                JOIN CUSTOMER c ON c.customer_id = so.customer_id
                WHERE d.do_id = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $doId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "DO '{$doId}' not found."]);
                exit;
            }

            $stmtMax = $db->prepare("SELECT COALESCE(MAX(line_no), 0) AS max_line FROM DELIVERY_ORDER_LINE WHERE do_id = ?");
            $stmtMax->bind_param('s', $doId);
            $stmtMax->execute();
            $nextLine = (int) ($stmtMax->get_result()->fetch_assoc()['max_line'] ?? 0) + 1;
            $stmtMax->close();

            $stmtSol = $db->prepare("
                SELECT sol.product_id, p.product_name, sol.quantity_ordered
                FROM SALES_ORDER_LINE sol
                JOIN PRODUCT p ON p.product_id = sol.product_id
                WHERE sol.so_id = ?
                ORDER BY sol.line_no ASC
            ");
            $stmtSol->bind_param('s', $hdr['so_id']);
            $stmtSol->execute();
            $resSol = $stmtSol->get_result();
            $needed = [];
            while ($row = $resSol->fetch_assoc()) $needed[] = $row;
            $stmtSol->close();

            $lines = [];
            $shortages = [];
            $stmtInv = $db->prepare("
                SELECT inventory_id, lot_number, bin_location, remaining_quantity, inbound_date
                FROM INVENTORY
                WHERE item_type = 'FINISHED_GOODS' AND product_id = ? AND remaining_quantity > 0
                ORDER BY inbound_date ASC, inventory_id ASC
            ");
            foreach ($needed as $reqProd) {
                $remToShip = (int) $reqProd['quantity_ordered'];
                $stmtInv->bind_param('s', $reqProd['product_id']);
                $stmtInv->execute();
                $resInv = $stmtInv->get_result();
                while ($lot = $resInv->fetch_assoc()) {
                    if ($remToShip <= 0) break;
                    $avail = (int) floor((float) $lot['remaining_quantity']);
                    $take = min($avail, $remToShip);
                    if ($take > 0) {
                        $lines[] = [
                            'line_no' => $nextLine++,
                            'inventory_id' => $lot['inventory_id'],
                            'lot_number' => $lot['lot_number'],
                            'product_id' => $reqProd['product_id'],
                            'product_name' => $reqProd['product_name'],
                            'quantity_shipped' => $take,
                            'note' => "FIFO {$lot['inbound_date']} · {$reqProd['product_id']} (Avail: {$avail})",
                        ];
                        $remToShip -= $take;
                    }
                }
                if ($remToShip > 0) {
                    $shortages[] = "{$reqProd['product_id']} short by {$remToShip} units";
                }
            }
            $stmtInv->close();

            echo json_encode(['ok' => true, 'header' => $hdr, 'lines' => $lines, 'shortages' => $shortages], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch FINISHED_GOODS_OUTBOUND_DETAIL directly from linked DELIVERY_ORDER_LINE (1:1 BR 7.1)
        if ($action === 'fgout_do_lines') {
            $fgOutId = trim((string) ($_GET['fg_out_id'] ?? ''));
            if ($fgOutId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing fg_out_id.']);
                exit;
            }
            $stmt = $db->prepare("
                SELECT f.fg_out_id, f.do_id, f.outbound_date, d.so_id, d.packing_list_no
                FROM FINISHED_GOODS_OUTBOUND f
                JOIN DELIVERY_ORDER d ON d.do_id = f.do_id
                WHERE f.fg_out_id = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $fgOutId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "FGOUT '{$fgOutId}' not found."]);
                exit;
            }

            $stmtDol = $db->prepare("
                SELECT dol.inventory_id, SUM(dol.quantity_shipped) AS qty_shipped,
                       i.lot_number, i.product_id, p.product_name, i.remaining_quantity, i.inbound_date
                FROM DELIVERY_ORDER_LINE dol
                JOIN INVENTORY i ON i.inventory_id = dol.inventory_id
                LEFT JOIN PRODUCT p ON p.product_id = i.product_id
                WHERE dol.do_id = ?
                GROUP BY dol.inventory_id, i.lot_number, i.product_id, p.product_name, i.remaining_quantity, i.inbound_date
                ORDER BY i.inbound_date ASC
            ");
            $stmtDol->bind_param('s', $hdr['do_id']);
            $stmtDol->execute();
            $resDol = $stmtDol->get_result();
            $lines = [];
            while ($row = $resDol->fetch_assoc()) {
                $lines[] = [
                    'inventory_id' => $row['inventory_id'],
                    'lot_number' => $row['lot_number'],
                    'product_id' => $row['product_id'],
                    'product_name' => $row['product_name'],
                    'quantity_issued' => (int) $row['qty_shipped'],
                    'note' => "From {$hdr['do_id']} · Stock Rem: {$row['remaining_quantity']}",
                ];
            }
            $stmtDol->close();

            echo json_encode(['ok' => true, 'header' => $hdr, 'lines' => $lines], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Auto-fetch PR lines for a Purchase Order (PO -> PR -> PR_LINE + RAW_MATERIAL.unit_cost)
        if ($action === 'po_pr_lines') {
            $poId = trim((string) ($_GET['po_id'] ?? ''));
            if ($poId === '') {
                echo json_encode(['ok' => false, 'raw_error' => 'Missing po_id.']);
                exit;
            }
            $stmt = $db->prepare("
                SELECT po.po_id, po.pr_id, po.supplier_id, s.supplier_name, pr.pr_status, pr.so_id
                FROM PURCHASE_ORDER po
                JOIN PURCHASE_REQUISITION pr ON pr.pr_id = po.pr_id
                JOIN SUPPLIER s ON s.supplier_id = po.supplier_id
                WHERE po.po_id = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $poId);
            $stmt->execute();
            $hdr = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$hdr) {
                echo json_encode(['ok' => false, 'raw_error' => "PO '{$poId}' not found."]);
                exit;
            }

            $prId = $hdr['pr_id'];

            $stmtMax = $db->prepare("SELECT COALESCE(MAX(line_no), 0) AS max_line FROM PURCHASE_ORDER_LINE WHERE po_id = ?");
            $stmtMax->bind_param('s', $poId);
            $stmtMax->execute();
            $nextLine = (int) ($stmtMax->get_result()->fetch_assoc()['max_line'] ?? 0) + 1;
            $stmtMax->close();

            $stmtPr = $db->prepare("
                SELECT prl.line_no AS pr_line_no, prl.material_id, rm.material_name,
                       rm.unit_of_measure, prl.quantity_requested, rm.unit_cost
                FROM PURCHASE_REQUISITION_LINE prl
                JOIN RAW_MATERIAL rm ON rm.material_id = prl.material_id
                WHERE prl.pr_id = ?
                ORDER BY prl.line_no ASC
            ");
            $stmtPr->bind_param('s', $prId);
            $stmtPr->execute();
            $resPr = $stmtPr->get_result();
            $lines = [];
            while ($row = $resPr->fetch_assoc()) {
                $qty  = (float) $row['quantity_requested'];
                $cost = (float) $row['unit_cost'];
                $lines[] = [
                    'line_no' => $nextLine++,
                    'material_id' => $row['material_id'],
                    'material_name' => $row['material_name'],
                    'unit_of_measure' => $row['unit_of_measure'],
                    'quantity_ordered' => $qty,
                    'unit_purchase_cost' => $cost,
                    'line_total' => round($qty * $cost, 2),
                ];
            }
            $stmtPr->close();

            echo json_encode([
                'ok' => true,
                'header' => $hdr,
                'lines' => $lines,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'raw_error' => "Unsupported GET action: {$action}"]);
        exit;
    }

    if ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '{}', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'raw_error' => 'Invalid JSON payload.']);
            exit;
        }

        $action = strtolower((string) ($payload['action'] ?? ''));
        $table  = strtoupper((string) ($payload['table'] ?? ''));
        $data   = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $pkData = is_array($payload['pk'] ?? null) ? $payload['pk'] : [];

        if (!isset(TABLES_SCHEMA[$table])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'raw_error' => "Unknown table: {$table}"]);
            exit;
        }

        $schema  = TABLES_SCHEMA[$table];
        $columns = $schema['columns'];
        $pkCols  = $schema['pk'];

        // -------------------- INSERT --------------------
        if ($action === 'insert') {
            $colNames     = [];
            $placeholders = [];
            $values       = [];
            $types        = '';
            $displayVals  = [];

            foreach ($columns as $colName => $colDef) {
                $val = normalize_value($data[$colName] ?? null, $colDef);
                $colNames[]     = "`{$colName}`";
                $placeholders[] = '?';
                $values[]       = $val;
                $types         .= bind_type($colDef['type'], $val);
                $displayVals[]  = format_sql_literal($val, $colDef['type']);
            }

            $sql = "INSERT INTO `{$table}` (" . implode(', ', $colNames) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $displaySql = "INSERT INTO `{$table}` (" . implode(', ', $colNames) . ")\nVALUES (" . implode(', ', $displayVals) . ");";

            $stmt = $db->prepare($sql);
            $stmt->bind_param($types, ...$values);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            [$rows] = fetch_table_rows($db, $table);

            echo json_encode([
                'ok' => true,
                'action' => 'insert',
                'table' => $table,
                'affected_rows' => $affected,
                'executed_sql' => $displaySql,
                'rows' => $rows,
                'counts' => get_table_counts($db),
                'fk_options' => load_fk_options($db, $table),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // -------------------- UPDATE --------------------
        if ($action === 'update') {
            $setParts    = [];
            $displaySets = [];
            $values      = [];
            $types       = '';

            foreach ($columns as $colName => $colDef) {
                if (in_array($colName, $pkCols, true)) {
                    continue;
                }
                $val = normalize_value($data[$colName] ?? null, $colDef);
                $setParts[]    = "`{$colName}` = ?";
                $displaySets[] = "`{$colName}` = " . format_sql_literal($val, $colDef['type']);
                $values[]      = $val;
                $types        .= bind_type($colDef['type'], $val);
            }

            if (empty($setParts)) {
                echo json_encode([
                    'ok' => false,
                    'raw_error' => "Table {$table} has no non-PK columns to update.",
                    'explanation' => 'Only non-primary-key columns can be updated.',
                ]);
                exit;
            }

            $whereParts    = [];
            $displayWheres = [];
            foreach ($pkCols as $pkCol) {
                $pkVal = normalize_value($pkData[$pkCol] ?? ($data[$pkCol] ?? null), $columns[$pkCol]);
                if ($pkVal === null) {
                    echo json_encode([
                        'ok' => false,
                        'raw_error' => "Missing Primary Key value for `{$pkCol}` in UPDATE WHERE clause.",
                        'explanation' => "Select a row or enter the Primary Key (`{$pkCol}`) to identify which record to update.",
                    ]);
                    exit;
                }
                $whereParts[]    = "`{$pkCol}` = ?";
                $displayWheres[] = "`{$pkCol}` = " . format_sql_literal($pkVal, $columns[$pkCol]['type']);
                $values[]        = $pkVal;
                $types          .= bind_type($columns[$pkCol]['type'], $pkVal);
            }

            $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);
            $displaySql = "UPDATE `{$table}`\nSET " . implode(",\n    ", $displaySets) . "\nWHERE " . implode(' AND ', $displayWheres) . ";";

            $stmt = $db->prepare($sql);
            $stmt->bind_param($types, ...$values);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            [$rows] = fetch_table_rows($db, $table);

            echo json_encode([
                'ok' => true,
                'action' => 'update',
                'table' => $table,
                'affected_rows' => $affected,
                'executed_sql' => $displaySql,
                'rows' => $rows,
                'counts' => get_table_counts($db),
                'fk_options' => load_fk_options($db, $table),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // -------------------- DELETE --------------------
        if ($action === 'delete') {
            $whereParts    = [];
            $displayWheres = [];
            $values        = [];
            $types         = '';

            foreach ($pkCols as $pkCol) {
                $pkVal = normalize_value($pkData[$pkCol] ?? ($data[$pkCol] ?? null), $columns[$pkCol]);
                if ($pkVal === null) {
                    echo json_encode([
                        'ok' => false,
                        'raw_error' => "Missing Primary Key value for `{$pkCol}` in DELETE WHERE clause.",
                        'explanation' => "Select a row or enter the Primary Key (`{$pkCol}`) to identify which record to delete.",
                    ]);
                    exit;
                }
                $whereParts[]    = "`{$pkCol}` = ?";
                $displayWheres[] = "`{$pkCol}` = " . format_sql_literal($pkVal, $columns[$pkCol]['type']);
                $values[]        = $pkVal;
                $types          .= bind_type($columns[$pkCol]['type'], $pkVal);
            }

            $sql = "DELETE FROM `{$table}` WHERE " . implode(' AND ', $whereParts);
            $displaySql = "DELETE FROM `{$table}`\nWHERE " . implode(' AND ', $displayWheres) . ";";

            $stmt = $db->prepare($sql);
            $stmt->bind_param($types, ...$values);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            [$rows] = fetch_table_rows($db, $table);

            echo json_encode([
                'ok' => true,
                'action' => 'delete',
                'table' => $table,
                'affected_rows' => $affected,
                'executed_sql' => $displaySql,
                'rows' => $rows,
                'counts' => get_table_counts($db),
                'fk_options' => load_fk_options($db, $table),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // -------------------- SEARCH (SELECT) --------------------
        if ($action === 'search') {
            $whereParts    = [];
            $displayWheres = [];
            $values        = [];
            $types         = '';

            foreach ($columns as $colName => $colDef) {
                $val = normalize_value($data[$colName] ?? null, $colDef);
                if ($val === null) {
                    continue;
                }
                if ($colDef['type'] === 'string') {
                    $whereParts[]    = "`{$colName}` LIKE ?";
                    $displayWheres[] = "`{$colName}` LIKE " . format_sql_literal('%' . $val . '%', 'string');
                    $values[]        = '%' . $val . '%';
                    $types          .= 's';
                } else {
                    $whereParts[]    = "`{$colName}` = ?";
                    $displayWheres[] = "`{$colName}` = " . format_sql_literal($val, $colDef['type']);
                    $values[]        = $val;
                    $types          .= bind_type($colDef['type'], $val);
                }
            }

            $orderBy = $schema['order_by'] ?? implode(', ', array_map(static fn(string $c): string => "`{$c}` ASC", $pkCols));

            if (empty($whereParts)) {
                $sql = "SELECT * FROM `{$table}` ORDER BY {$orderBy} LIMIT 500";
                $displaySql = "SELECT *\nFROM `{$table}`\nORDER BY {$orderBy};";
                $res = $db->query($sql);
            } else {
                $sql = "SELECT * FROM `{$table}` WHERE " . implode(' AND ', $whereParts) . " ORDER BY {$orderBy} LIMIT 500";
                $displaySql = "SELECT *\nFROM `{$table}`\nWHERE " . implode("\n  AND ", $displayWheres) . "\nORDER BY {$orderBy};";
                $stmt = $db->prepare($sql);
                $stmt->bind_param($types, ...$values);
                $stmt->execute();
                $res = $stmt->get_result();
            }

            $rows = [];
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            if (isset($stmt)) {
                $stmt->close();
            }

            echo json_encode([
                'ok' => true,
                'action' => 'search',
                'table' => $table,
                'affected_rows' => count($rows),
                'executed_sql' => $displaySql,
                'rows' => $rows,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // -------------------- BATCH INSERT (All 7 Auto-Fill Assistants) --------------------
        if ($action === 'batch_insert') {
            $batchRows = is_array($payload['rows'] ?? null) ? $payload['rows'] : [];
            $syncParentTotal = !empty($payload['sync_parent_total']);
            $deductInventory = !empty($payload['deduct_inventory']);

            if (empty($batchRows)) {
                echo json_encode([
                    'ok' => false,
                    'raw_error' => 'No rows provided for batch insert.',
                    'explanation' => 'Select at least one line item before executing batch insert.',
                ]);
                exit;
            }

            $colNames = [];
            $placeholders = [];
            foreach ($columns as $colName => $colDef) {
                $colNames[] = "`{$colName}`";
                $placeholders[] = '?';
            }
            $sql = "INSERT INTO `{$table}` (" . implode(', ', $colNames) . ") VALUES (" . implode(', ', $placeholders) . ")";

            $db->begin_transaction();
            $totalAffected = 0;
            $displaySqls = [];
            $parentIdForSync = null;

            try {
                $stmt = $db->prepare($sql);
                $deductStmt = $deductInventory
                    ? $db->prepare("UPDATE INVENTORY SET remaining_quantity = remaining_quantity - ? WHERE inventory_id = ?")
                    : null;

                foreach ($batchRows as $rowItem) {
                    $values = [];
                    $types = '';
                    $displayVals = [];
                    foreach ($columns as $colName => $colDef) {
                        $val = normalize_value($rowItem[$colName] ?? null, $colDef);
                        $values[] = $val;
                        $types .= bind_type($colDef['type'], $val);
                        $displayVals[] = format_sql_literal($val, $colDef['type']);
                    }
                    $stmt->bind_param($types, ...$values);
                    $stmt->execute();
                    $totalAffected += $stmt->affected_rows;
                    $displaySqls[] = "INSERT INTO `{$table}` (" . implode(', ', $colNames) . ") VALUES (" . implode(', ', $displayVals) . ");";

                    if ($deductStmt && in_array($table, ['MATERIAL_OUTBOUND_DETAIL', 'FINISHED_GOODS_OUTBOUND_DETAIL'], true)) {
                        $qtyIssued = (float) ($rowItem['quantity_issued'] ?? 0);
                        $invId = (string) ($rowItem['inventory_id'] ?? '');
                        if ($qtyIssued > 0 && $invId !== '') {
                            $deductStmt->bind_param('ds', $qtyIssued, $invId);
                            $deductStmt->execute();
                            $safeInv = str_replace("'", "''", $invId);
                            $displaySqls[] = "UPDATE `INVENTORY` SET `remaining_quantity` = `remaining_quantity` - {$qtyIssued} WHERE `inventory_id` = '{$safeInv}';";
                        }
                    }

                    if ($table === 'PURCHASE_ORDER_LINE' && !empty($rowItem['po_id'])) {
                        $parentIdForSync = (string) $rowItem['po_id'];
                    } elseif ($table === 'SALES_ORDER_LINE' && !empty($rowItem['so_id'])) {
                        $parentIdForSync = (string) $rowItem['so_id'];
                    }
                }
                $stmt->close();
                if ($deductStmt) $deductStmt->close();

                if ($syncParentTotal && $parentIdForSync !== null) {
                    if ($table === 'PURCHASE_ORDER_LINE') {
                        $syncStmt = $db->prepare("
                            UPDATE PURCHASE_ORDER
                            SET total_cost = (SELECT COALESCE(SUM(line_total), 0) FROM PURCHASE_ORDER_LINE WHERE po_id = ?)
                            WHERE po_id = ?
                        ");
                        $syncStmt->bind_param('ss', $parentIdForSync, $parentIdForSync);
                        $syncStmt->execute();
                        $syncStmt->close();
                        $safePid = str_replace("'", "''", $parentIdForSync);
                        $displaySqls[] = "UPDATE `PURCHASE_ORDER` SET `total_cost` = (SELECT COALESCE(SUM(`line_total`), 0) FROM `PURCHASE_ORDER_LINE` WHERE `po_id` = '{$safePid}') WHERE `po_id` = '{$safePid}';";
                    } elseif ($table === 'SALES_ORDER_LINE') {
                        $syncStmt = $db->prepare("
                            UPDATE SALES_ORDER
                            SET total_amount = (SELECT COALESCE(SUM(subtotal), 0) FROM SALES_ORDER_LINE WHERE so_id = ?)
                            WHERE so_id = ?
                        ");
                        $syncStmt->bind_param('ss', $parentIdForSync, $parentIdForSync);
                        $syncStmt->execute();
                        $syncStmt->close();
                        $safePid = str_replace("'", "''", $parentIdForSync);
                        $displaySqls[] = "UPDATE `SALES_ORDER` SET `total_amount` = (SELECT COALESCE(SUM(`subtotal`), 0) FROM `SALES_ORDER_LINE` WHERE `so_id` = '{$safePid}') WHERE `so_id` = '{$safePid}';";
                    }
                }

                $db->commit();
            } catch (Throwable $txErr) {
                $db->rollback();
                throw $txErr;
            }

            [$rows] = fetch_table_rows($db, $table);

            echo json_encode([
                'ok' => true,
                'action' => 'batch_insert',
                'table' => $table,
                'affected_rows' => $totalAffected,
                'executed_sql' => implode("\n", $displaySqls),
                'rows' => $rows,
                'counts' => get_table_counts($db),
                'fk_options' => load_fk_options($db, $table),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'raw_error' => "Unsupported POST action: {$action}"]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'raw_error' => 'Method not allowed.']);
} catch (mysqli_sql_exception $e) {
    $table = strtoupper((string) ($payload['table'] ?? ($_GET['table'] ?? '')));
    echo json_encode([
        'ok' => false,
        'errno' => $e->getCode(),
        'raw_error' => $e->getMessage(),
        'explanation' => explain_db_error((int) $e->getCode(), $e->getMessage(), $table),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'raw_error' => $e->getMessage(),
        'explanation' => 'Unexpected server error while processing request.',
    ], JSON_UNESCAPED_UNICODE);
}
