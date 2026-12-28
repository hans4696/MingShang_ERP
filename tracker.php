<?php
declare(strict_types=1);

$pageTitle  = 'Universal Workflow & Lot Traceability — Ming Shang ERP';
$activePage = 'tracker';
$activeDept = '';

$initMode = (string) ($_GET['tab'] ?? ($_GET['mode'] ?? 'universal'));
$initType = strtoupper((string) ($_GET['type'] ?? ''));
$initId   = (string) ($_GET['id'] ?? '');
// Legacy URL support
if ($initType === '' && !empty($_GET['so_id'])) {
    $initType = 'SALES_ORDER';
    $initId   = (string) $_GET['so_id'];
}
$initLot = (string) ($_GET['lot'] ?? '');

require __DIR__ . '/nav.php';
?>

<main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

  <!-- Header & Mode Switcher -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 flex flex-wrap items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2">
        <h1 class="text-lg font-semibold text-slate-900">Universal Bidirectional Document Tracker</h1>
        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">19 Traceable Tables</span>
      </div>
      <p class="text-xs text-slate-500 mt-1">
        Start from <span class="font-medium text-slate-700">any operational document</span> (SO, PR, PO, IQC, GRN, RMIN, MO, MRF, AMR, EMR, RMOUT, FQC, FGRN, INVENTORY, DO, FGOUT, Waybill, AP, AR) to trace both <span class="font-medium text-slate-700">upstream origin</span> and <span class="font-medium text-slate-700">downstream fulfillment/inventory/finance status</span>.
      </p>
    </div>

    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200">
      <button type="button" id="tabUniversal" class="px-4 py-2 rounded-lg text-xs font-semibold transition">Universal Document Tracker</button>
      <button type="button" id="tabBackward" class="px-4 py-2 rounded-lg text-xs font-semibold transition">Bidirectional Lot Traceability (RM &amp; FG)</button>
    </div>
  </section>

  <!-- Selector Bar -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-4">
    <!-- Universal Document Controls -->
    <div id="universalControls" class="flex flex-wrap items-end gap-3">
      <div class="space-y-1">
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">1. Document Type</label>
        <select id="docTypeSelect" class="min-w-[260px] px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500"></select>
      </div>

      <div class="space-y-1 flex-1 min-w-[240px]">
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">2. Select Existing Record</label>
        <select id="docRecordSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500"></select>
      </div>

      <div class="space-y-1">
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Or Enter ID Directly</label>
        <input type="text" id="docManualInput" placeholder="e.g. PO-2026-001, MO-2026-001" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 w-56" />
      </div>

      <button type="button" id="btnTraceDoc" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition h-[34px]">
        Trace Document
      </button>
    </div>

    <!-- Bidirectional Lot Controls (RM & FG) -->
    <div id="backwardControls" class="hidden flex-wrap items-end gap-3">
      <div class="space-y-1 flex-1 min-w-[320px]">
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Select Any Inventory Lot (Raw Material or Finished Goods)</label>
        <select id="lotSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500"></select>
      </div>
      <div class="space-y-1">
        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Or Enter Lot Number / Inventory ID</label>
        <input type="text" id="lotManualInput" placeholder="e.g. LOT-RM-2026-001 or INV-2026-001" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 w-64" />
      </div>
      <button type="button" id="btnTraceLot" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition h-[34px]">
        Trace Lot
      </button>
    </div>
  </section>

  <!-- Collapsible "View Traceability SQL" Bar -->
  <section id="sqlBarSection" class="hidden bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="w-full px-5 py-3 flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-slate-700 bg-slate-50">
      <button type="button" id="toggleSqlBar" class="flex items-center gap-2 hover:text-indigo-700 transition">
        <span class="px-2 py-0.5 rounded bg-slate-900 text-sky-300 font-mono text-[10px]">SQL</span>
        <span>View Traceability Multi-Table JOIN SQL Query</span>
        <span id="sqlToggleChevron" class="text-slate-400 ml-1">Show ▾</span>
      </button>
      <div class="flex items-center gap-2">
        <div class="inline-flex p-0.5 rounded-lg bg-slate-200/80 border border-slate-200" role="group" aria-label="SQL Dialect">
          <button type="button" data-trace-dialect="mysql" class="trace-dialect-btn px-2.5 py-0.5 rounded-md text-[11px] font-semibold transition">MySQL</button>
          <button type="button" data-trace-dialect="oracle" class="trace-dialect-btn px-2.5 py-0.5 rounded-md text-[11px] font-semibold transition">Oracle XE 21c</button>
        </div>
        <button type="button" id="btnCopyTraceSql" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
          Copy SQL
        </button>
      </div>
    </div>
    <div id="sqlBarContent" class="hidden p-4 bg-slate-900 border-t border-slate-800">
      <pre id="traceSqlCode" class="text-xs text-sky-300 font-mono leading-relaxed whitespace-pre-wrap overflow-x-auto"></pre>
    </div>
  </section>

  <!-- Error / Empty Notice -->
  <div id="trackerAlert" class="hidden rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-800"></div>

  <!-- UNIVERSAL TRACE CANVAS -->
  <section id="universalCanvas" class="hidden space-y-5"></section>

  <!-- BIDIRECTIONAL LOT TRACEABILITY CANVAS (RM & FG) -->
  <section id="backwardCanvas" class="hidden space-y-5">
    <div id="backwardChain" class="space-y-5"></div>
  </section>
</main>

<!-- RIGHT-SIDE SLIDE-OVER INSPECTOR DRAWER -->
<div id="drawerBackdrop" class="hidden fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-[1px] transition-opacity"></div>
<aside id="inspectorDrawer" class="fixed top-0 right-0 z-50 h-full w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 transform translate-x-full transition-transform duration-200 flex flex-col">
  <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
    <div>
      <span id="drawerTableBadge" class="font-mono text-[11px] font-semibold px-2 py-0.5 rounded bg-indigo-100 text-indigo-700">TABLE</span>
      <h3 id="drawerTitle" class="text-sm font-semibold text-slate-900 mt-1">Record Inspector</h3>
    </div>
    <button type="button" id="btnCloseDrawer" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition">✕</button>
  </div>

  <div id="drawerBody" class="flex-1 overflow-y-auto p-5 space-y-5 text-xs"></div>

  <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
    <button type="button" id="btnCloseDrawerFooter" class="px-3.5 py-2 rounded-xl text-xs font-medium border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 transition">Close</button>
    <a id="drawerJumpBtn" href="#" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 shadow-xs transition">
      Jump to Department to Edit →
    </a>
  </div>
</aside>

<script>
(() => {
  'use strict';

  const initParams = {
    mode: <?= json_encode($initMode) ?>,
    type: <?= json_encode($initType) ?>,
    id: <?= json_encode($initId) ?>,
    lot: <?= json_encode($initLot) ?>,
  };

  let activeMode = initParams.mode === 'lot' ? 'lot' : 'universal';
  let currentFocal = { table: '', pk: '' };
  let sqlDialect = localStorage.getItem('ms_erp_sql_dialect') || 'mysql';
  let rawTraceSql = '';

  const el = {
    tabUniversal: document.getElementById('tabUniversal'),
    tabBackward: document.getElementById('tabBackward'),
    universalControls: document.getElementById('universalControls'),
    backwardControls: document.getElementById('backwardControls'),
    docTypeSelect: document.getElementById('docTypeSelect'),
    docRecordSelect: document.getElementById('docRecordSelect'),
    docManualInput: document.getElementById('docManualInput'),
    btnTraceDoc: document.getElementById('btnTraceDoc'),
    lotSelect: document.getElementById('lotSelect'),
    lotManualInput: document.getElementById('lotManualInput'),
    btnTraceLot: document.getElementById('btnTraceLot'),
    sqlBarSection: document.getElementById('sqlBarSection'),
    toggleSqlBar: document.getElementById('toggleSqlBar'),
    sqlToggleChevron: document.getElementById('sqlToggleChevron'),
    sqlBarContent: document.getElementById('sqlBarContent'),
    traceSqlCode: document.getElementById('traceSqlCode'),
    trackerAlert: document.getElementById('trackerAlert'),
    universalCanvas: document.getElementById('universalCanvas'),
    backwardCanvas: document.getElementById('backwardCanvas'),
    backwardChain: document.getElementById('backwardChain'),
    drawerBackdrop: document.getElementById('drawerBackdrop'),
    inspectorDrawer: document.getElementById('inspectorDrawer'),
    drawerTableBadge: document.getElementById('drawerTableBadge'),
    drawerTitle: document.getElementById('drawerTitle'),
    drawerBody: document.getElementById('drawerBody'),
    drawerJumpBtn: document.getElementById('drawerJumpBtn'),
    btnCloseDrawer: document.getElementById('btnCloseDrawer'),
    btnCloseDrawerFooter: document.getElementById('btnCloseDrawerFooter'),
  };

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function statusPill(val) {
    if (!val) return '';
    const s = String(val);
    const green = ['COMPLETED', 'CLOSED', 'PASS', 'PASSED', 'DELIVERED', 'PAID', 'SETTLED', 'APPROVED', 'ACTIVE', 'RECEIVED', 'FINISHED_GOODS'];
    const blue = ['IN_PLANNING', 'IN_PROGRESS', 'IN_INSPECTION', 'IN_TRANSIT', 'RELEASED', 'CONFIRMED', 'RAW_MATERIAL'];
    const amber = ['PENDING', 'ISSUED', 'PARTIAL', 'PARTIALLY_RECEIVED', 'CONDITIONAL_PASS', 'STAGED', 'REQUESTED', 'HOLD', 'REWORK_REQUIRED', 'UNPAID'];
    const red = ['REJECTED', 'REJECT', 'CANCELLED', 'SCRAPPED', 'FAILED'];
    let cls = 'bg-slate-100 text-slate-700 border-slate-200';
    if (green.includes(s)) cls = 'bg-emerald-50 text-emerald-700 border-emerald-200';
    else if (blue.includes(s)) cls = 'bg-blue-50 text-blue-700 border-blue-200';
    else if (amber.includes(s)) cls = 'bg-amber-50 text-amber-700 border-amber-200';
    else if (red.includes(s)) cls = 'bg-rose-50 text-rose-700 border-rose-200';
    return `<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border ${cls}">${esc(s)}</span>`;
  }

  function isFocal(table, pkVal) {
    return currentFocal.table === table && String(currentFocal.pk) === String(pkVal);
  }

  function stageCard(stepTitle, table, pkVal, subtitle, statusVal, extraLine = '') {
    const focal = isFocal(table, pkVal);
    const cardCls = focal
      ? 'ring-2 ring-indigo-500 border-indigo-400 bg-indigo-50/50 shadow-sm'
      : 'border-slate-200 bg-white hover:border-indigo-400 hover:shadow-sm';
    return `
      <div data-inspect-table="${esc(table)}" data-inspect-pk="${esc(pkVal)}"
           class="inspect-card cursor-pointer rounded-xl border p-3.5 transition flex items-start justify-between gap-3 ${cardCls}">
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="text-[10px] font-bold uppercase tracking-wider ${focal ? 'text-indigo-600' : 'text-slate-400'}">${esc(stepTitle)}</span>
            <span class="font-mono text-xs font-semibold text-indigo-700">${esc(pkVal)}</span>
            ${focal ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white shadow-xs">Currently Tracking</span>' : ''}
          </div>
          <p class="text-xs text-slate-700 mt-1 truncate">${esc(subtitle)}</p>
          ${extraLine ? `<p class="text-[11px] text-slate-500 mt-0.5">${esc(extraLine)}</p>` : ''}
        </div>
        <div class="shrink-0 flex flex-col items-end gap-1">
          ${statusPill(statusVal)}
          <span class="text-[10px] text-slate-400">Inspect →</span>
        </div>
      </div>
    `;
  }

  function ghostCard(stepTitle, pendingText) {
    return `
      <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/70 p-3.5 flex items-center justify-between gap-3">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">${esc(stepTitle)}</span>
          <p class="text-xs text-slate-500 italic mt-0.5">${esc(pendingText)}</p>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-400 border border-slate-200 shrink-0">PENDING</span>
      </div>
    `;
  }

  function rejectedCard(stepTitle, msg) {
    return `
      <div class="rounded-xl border border-rose-200 bg-rose-50/90 p-3.5 flex items-center justify-between gap-3">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600">${esc(stepTitle)}</span>
          <p class="text-xs font-medium text-rose-800 mt-0.5">${esc(msg)}</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white shrink-0">STOPPED / RTV</span>
      </div>
    `;
  }

  function standaloneBanner(text) {
    if (!text) return '';
    return `
      <div class="rounded-xl border border-sky-200 bg-sky-50/90 px-4 py-3 flex items-center gap-2.5 text-xs text-sky-900">
        <span class="px-2 py-0.5 rounded-md bg-sky-600 text-white font-semibold text-[10px] uppercase tracking-wider shrink-0">Independent</span>
        <span class="font-semibold">${esc(text)}</span>
      </div>
    `;
  }

  function stepConnector(label = '↓') {
    return `<div class="flex justify-center py-0.5"><span class="text-slate-300 text-xs font-bold">${esc(label)}</span></div>`;
  }

  function soHeaderCard(so, soLines = []) {
    if (!so) return '';
    const focal = isFocal('SALES_ORDER', so.so_id);
    const lineSummary = soLines.map((l) => `${l.product_id} × ${l.quantity_ordered}`).join(', ') || '';
    return `
      <div data-inspect-table="SALES_ORDER" data-inspect-pk="${esc(so.so_id)}"
           class="inspect-card cursor-pointer w-full rounded-2xl border-2 p-4 shadow-xs transition ${
             focal
               ? 'ring-2 ring-indigo-500 border-indigo-400 bg-gradient-to-r from-indigo-100/80 via-white to-blue-50'
               : 'border-indigo-200 bg-gradient-to-r from-indigo-50/70 via-white to-blue-50/60 hover:border-indigo-400'
           }">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 flex-wrap">
            <span class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-mono text-xs font-semibold">${esc(so.so_id)}</span>
            ${focal ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white">Currently Tracking</span>' : ''}
            <div>
              <div class="text-sm font-semibold text-slate-900">${esc(so.company_name || so.customer_id)}</div>
              <div class="text-xs text-slate-500">Order Date: ${esc(so.order_date)} · Promised: ${esc(so.promised_delivery_date)} · Total: RM ${esc(so.total_amount)}</div>
            </div>
          </div>
          <div class="flex items-center gap-2">
            ${statusPill(so.order_status)}
            <span class="text-[11px] text-indigo-600 font-medium">Inspect →</span>
          </div>
        </div>
        ${lineSummary ? `<div class="mt-2.5 pt-2.5 border-t border-indigo-100 text-xs text-slate-600"><span class="font-semibold text-slate-700">Ordered Lines:</span> ${esc(lineSummary)}</div>` : ''}
      </div>
    `;
  }

  /**
   * Renders the Procurement Chain stages (reusable for Branch A and standalone Procurement trace).
   */
  function renderProcurementStages(a) {
    const allRejected = a.iqcs.length > 0 && a.iqcs.every((i) => i.overall_result === 'REJECT') && a.grns.length === 0;
    const parts = [];

    parts.push(a.prs.length
      ? a.prs.map((r) => stageCard('1. Purchase Requisition (PR)', 'PURCHASE_REQUISITION', r.pr_id, `Requested: ${r.request_date} · Required by: ${r.required_by_date}`, r.pr_status)).join('')
      : ghostCard('1. Purchase Requisition (PR)', 'No order-driven PR issued (either sufficient stock or pending PMC planning)'));

    parts.push(stepConnector());
    parts.push(a.pos.length
      ? a.pos.map((r) => stageCard('2. Purchase Order (PO)', 'PURCHASE_ORDER', r.po_id, `Supplier: ${r.supplier_name} · Total: RM ${r.total_cost}`, r.po_status, `PO Date: ${r.po_date}`)).join('')
      : ghostCard('2. Purchase Order (PO)', 'Pending Purchasing conversion from approved PR'));

    parts.push(stepConnector());
    parts.push(a.iqcs.length
      ? a.iqcs.map((r) => stageCard('3. Incoming QC (IQC)', 'IQC_INSPECTION', r.iqc_id, `PO ${r.po_id} #${r.po_line_no} · Sample: ${r.sample_size_inspected}, Defects: ${r.defects_found}`, r.overall_result)).join('')
      : ghostCard('3. Incoming QC (IQC)', 'Pending QA/QC inspection upon supplier delivery'));

    parts.push(stepConnector());
    if (allRejected) {
      parts.push(rejectedCard('4. Goods Receipt Note (GRN)', 'Rejected at IQC — Return to Vendor (No GRN Generated per BR 6.1)'));
      return parts.join('');
    }

    parts.push(a.grns.length
      ? a.grns.map((r) => stageCard('4. Goods Receipt Note (GRN)', 'GOODS_RECEIPT_NOTE', r.grn_id, `Supplier DO: ${r.supplier_do_no} · Zone: ${r.storage_zone}`, 'RECEIVED', `Date: ${r.receipt_date}`)).join('')
      : ghostCard('4. Goods Receipt Note (GRN)', 'Pending Warehouse receipt after IQC PASS / CONDITIONAL_PASS'));

    parts.push(stepConnector());
    parts.push(a.rmins.length
      ? a.rmins.map((r) => stageCard('5. Raw Material Inbound (RMIN)', 'RAW_MATERIAL_INBOUND', r.rm_in_id, `GRN: ${r.grn_id} · Put-away: ${r.inbound_date}`, 'COMPLETED')).join('')
      : ghostCard('5. Raw Material Inbound (RMIN)', 'Pending Warehouse put-away slip'));

    parts.push(stepConnector());
    parts.push(a.rm_lots.length
      ? a.rm_lots.map((r) => stageCard('6. INVENTORY (Raw Material Lot)', 'INVENTORY', r.inventory_id, `Lot: ${r.lot_number} · ${r.material_name || r.material_id}`, 'RAW_MATERIAL', `Rem: ${r.remaining_quantity} / ${r.initial_quantity} · Bin: ${r.bin_location}`)).join('')
      : ghostCard('6. INVENTORY (Raw Material Lot)', 'Not yet stocked as FIFO Raw Material lot'));

    if (a.rmouts && a.rmouts.length) {
      parts.push(stepConnector('↓ Downstream Usage (FIFO Outbound)'));
      parts.push(a.rmouts.map((r) => stageCard('6b. Raw Material Outbound (RMOUT)', 'RAW_MATERIAL_OUTBOUND', r.rm_out_id, `Source: ${r.source_type} (${r.mrf_id || r.amr_id || r.emr_id}) · Issued: ${r.quantity_issued}`, 'ISSUED', `Date: ${r.outbound_date}`)).join(''));
    }

    parts.push(stepConnector());
    parts.push(a.aps.length
      ? a.aps.map((r) => stageCard('7. AP Voucher (3-Way Match)', 'ACCOUNTS_PAYABLE_VOUCHER', r.ap_voucher_id, `Invoice: ${r.supplier_invoice_no} · RM ${r.invoice_amount}`, r.payment_status, `Due: ${r.payment_due_date}`)).join('')
      : ghostCard('7. AP Voucher (Finance)', 'Pending 3-way match (PO + GRN + Supplier Invoice)'));

    return parts.join('');
  }

  /**
   * Renders the Production & Fulfillment Chain stages (reusable for Branch B and MO/DO/AR traces).
   */
  function renderProductionStages(b) {
    const fqcPassed = b.fqcs.some((f) => f.result_status === 'PASSED');
    const fqcAllFailed = b.fqcs.length > 0 && !fqcPassed;
    const doDelivered = b.dos.some((d) => d.customer_sign_off_status === 'DELIVERED');
    const parts = [];

    parts.push(b.mos.length
      ? b.mos.map((r) => stageCard('1. Manufacturing Order (MO)', 'MANUFACTURING_ORDER', r.mo_id, `${r.product_name} · Completed: ${r.completed_quantity}/${r.planned_quantity}`, r.mo_status, `BOM: ${r.bom_id}${r.revision_no ? ' (' + r.revision_no + ')' : ''}`)).join('')
      : ghostCard('1. Manufacturing Order (MO)', 'Pending PMC production release (or shipped directly from existing stock)'));

    parts.push(stepConnector());
    const mrfHtml = b.mrfs.length
      ? b.mrfs.map((r) => stageCard('2. Material Requisition (MRF)', 'MATERIAL_REQUISITION', r.mrf_id, `MO: ${r.mo_id} · Issue Date: ${r.issue_date}`, r.mrf_status)).join('')
      : ghostCard('2. Material Requisition (MRF)', 'Pending primary MRF generation for MO');
    const amrHtml = b.amrs.length
      ? b.amrs.map((r) => stageCard('2b. Scrap Replenishment (AMR)', 'ADDITIONAL_MATERIAL_REQUISITION', r.amr_id, `${r.material_name} (Qty: ${r.quantity_requested}) — ${r.scrap_reason}`, r.amr_status)).join('')
      : '';
    parts.push(`<div class="space-y-2">${mrfHtml}${amrHtml}</div>`);

    parts.push(stepConnector());
    const rmoutHtml = b.rmouts.length
      ? b.rmouts.map((r) => stageCard('3. Raw Material Outbound (RMOUT)', 'RAW_MATERIAL_OUTBOUND', r.rm_out_id, `Source: ${r.source_type} (${r.mrf_id || r.amr_id}) · Date: ${r.outbound_date}`, 'ISSUED')).join('')
      : ghostCard('3. Raw Material Outbound (RMOUT)', 'Pending FIFO raw material release from Warehouse');
    const consumedHtml = (b.consumed_rm_lots && b.consumed_rm_lots.length)
      ? `<div class="pl-4 border-l-2 border-indigo-100 space-y-1.5 mt-2">${b.consumed_rm_lots.map((r) => stageCard('FIFO RM Lot Consumed', 'INVENTORY', r.inventory_id, `Lot: ${r.lot_number} · ${r.material_name || r.material_id} · Issued: ${r.quantity_issued}`, 'RAW_MATERIAL', `Inbound: ${r.inbound_date}`)).join('')}</div>`
      : '';
    parts.push(rmoutHtml + consumedHtml);

    parts.push(stepConnector());
    parts.push(b.fqcs.length
      ? b.fqcs.map((r) => stageCard('4. Final QC (FQC)', 'FQC_INSPECTION', r.fqc_id, `Batch: ${r.batch_lot_number} · Passed: ${r.units_passed}, Failed: ${r.units_failed}`, r.result_status)).join('')
      : ghostCard('4. Final QC (FQC)', 'Pending QA/QC final batch inspection'));

    parts.push(stepConnector());
    if (fqcAllFailed && b.fgrns.length === 0) {
      parts.push(rejectedCard('5. Finished Goods Inbound (FGRN)', 'FQC Did Not Pass (REWORK_REQUIRED / SCRAPPED) — Cannot Put Away to Finished Goods Stock'));
    } else {
      parts.push(b.fgrns.length
        ? b.fgrns.map((r) => stageCard('5. Finished Goods Inbound (FGRN)', 'FINISHED_GOODS_INBOUND', r.fg_in_id, `MO: ${r.mo_id} · FQC: ${r.fqc_id}`, 'COMPLETED', `Inbound: ${r.inbound_date}`)).join('')
        : ghostCard('5. Finished Goods Inbound (FGRN)', fqcPassed ? 'FGRN — Pending Handover to Warehouse' : 'Pending Warehouse put-away of passed units'));

      parts.push(stepConnector());
      parts.push(b.fg_lots.length
        ? b.fg_lots.map((r) => stageCard('6. INVENTORY (Finished Goods Lot)', 'INVENTORY', r.inventory_id, `Lot: ${r.lot_number} · ${r.product_name || r.product_id}`, 'FINISHED_GOODS', `Rem: ${r.remaining_quantity} / ${r.initial_quantity} · Bin: ${r.bin_location}`)).join('')
        : ghostCard('6. INVENTORY (Finished Goods Lot)', 'INVENTORY — Not Yet in Finished Goods Stock'));
    }

    parts.push(stepConnector());
    parts.push(b.dos.length
      ? b.dos.map((r) => stageCard('7. Delivery Order (DO)', 'DELIVERY_ORDER', r.do_id, `Packing List: ${r.packing_list_no} · Dispatch: ${r.dispatch_date}`, r.customer_sign_off_status)).join('')
      : ghostCard('7. Delivery Order (DO)', 'Pending Logistics dispatch & packing list'));

    parts.push(stepConnector());
    const fgoutHtml = b.fgouts.length
      ? b.fgouts.map((r) => stageCard('8a. Finished Goods Outbound (FGOUT)', 'FINISHED_GOODS_OUTBOUND', r.fg_out_id, `DO: ${r.do_id} · Outbound: ${r.outbound_date}`, 'COMPLETED')).join('')
      : ghostCard('8a. Finished Goods Outbound (FGOUT)', 'Pending Warehouse FIFO dispatch deduction');
    const wbHtml = b.waybills.length
      ? b.waybills.map((r) => stageCard('8b. Logistics Waybill', 'LOGISTICS_WAYBILL', r.waybill_id, `${r.carrier_name} · Plate: ${r.vehicle_plate_no} · Driver: ${r.driver_name}`, r.shipment_status)).join('')
      : ghostCard('8b. Logistics Waybill', 'Pending carrier waybill assignment');
    parts.push(`<div class="grid grid-cols-1 gap-2">${fgoutHtml}${wbHtml}</div>`);

    parts.push(stepConnector());
    parts.push(b.ars.length
      ? b.ars.map((r) => stageCard('9. AR Tax Invoice (Finance)', 'ACCOUNTS_RECEIVABLE_INVOICE', r.ar_invoice_id, `DO: ${r.do_id} · Billed: RM ${r.total_billed}`, r.payment_status, `Due: ${r.due_date}`)).join('')
      : ghostCard('9. AR Tax Invoice (Finance)', doDelivered ? 'DO Delivered — Ready for Finance AR Billing' : 'Pending Customer Delivery Sign-Off (BR 7.4)'));

    return parts.join('');
  }

  function setMode(mode) {
    activeMode = mode;
    const isUni = mode === 'universal';
    el.tabUniversal.className = `px-4 py-2 rounded-lg text-xs font-semibold transition ${isUni ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'}`;
    el.tabBackward.className = `px-4 py-2 rounded-lg text-xs font-semibold transition ${!isUni ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'}`;
    el.universalControls.classList.toggle('hidden', !isUni);
    el.universalControls.classList.toggle('flex', isUni);
    el.backwardControls.classList.toggle('hidden', isUni);
    el.backwardControls.classList.toggle('flex', !isUni);
    el.universalCanvas.classList.add('hidden');
    el.backwardCanvas.classList.add('hidden');
    el.trackerAlert.classList.add('hidden');
  }

  function showAlert(msg) {
    el.trackerAlert.textContent = msg;
    el.trackerAlert.classList.remove('hidden');
  }

  function formatTraceSql(sql) {
    if (!sql) return '';
    if (sqlDialect === 'oracle') {
      return `-- [Oracle XE 21c Compatible SQL]\n` + sql
        .replace(/`/g, '')
        .replace(/\)\s+AS\s+(\w+)/gi, ') $1')
        .replace(/CURDATE\(\)/gi, 'TRUNC(SYSDATE)');
    }
    return `-- [MySQL Compatible SQL]\n` + sql;
  }

  function updateTraceDialectButtons() {
    document.querySelectorAll('.trace-dialect-btn').forEach((btn) => {
      const isAct = btn.dataset.traceDialect === sqlDialect;
      btn.className = `trace-dialect-btn px-2.5 py-0.5 rounded-md text-[11px] font-semibold transition ${
        isAct ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
      }`;
    });
    if (rawTraceSql) {
      el.traceSqlCode.textContent = formatTraceSql(rawTraceSql);
    }
  }

  function setSql(sql) {
    rawTraceSql = sql || '';
    el.traceSqlCode.textContent = formatTraceSql(rawTraceSql);
    el.sqlBarSection.classList.remove('hidden');
    updateTraceDialectButtons();
  }

  function bindInspectCards(container) {
    container.querySelectorAll('.inspect-card').forEach((card) => {
      card.addEventListener('click', () => {
        openInspector(card.dataset.inspectTable, card.dataset.inspectPk);
      });
    });
  }

  async function loadRecordsForType(type, preselectId = '') {
    el.docRecordSelect.innerHTML = '<option value="">Loading records...</option>';
    const res = await fetch(`tracker_api.php?action=records&type=${encodeURIComponent(type)}`);
    const json = await res.json();
    if (!json.ok) {
      el.docRecordSelect.innerHTML = '<option value="">Failed to load records</option>';
      return;
    }
    const recs = json.records || [];
    el.docRecordSelect.innerHTML = `<option value="">— Select from ${recs.length} ${type} record(s) —</option>`
      + recs.map((r) => `<option value="${esc(r.value)}">${esc(r.label)}</option>`).join('');
    if (preselectId) {
      el.docRecordSelect.value = preselectId;
      el.docManualInput.value = preselectId;
    }
  }

  async function traceDocument(type, id) {
    el.trackerAlert.classList.add('hidden');
    if (!type || !id) {
      showAlert('Select a Document Type and record ID (or type one directly) to run a bidirectional trace.');
      return;
    }

    const res = await fetch(`tracker_api.php?action=trace&type=${encodeURIComponent(type)}&id=${encodeURIComponent(id)}`);
    const json = await res.json();
    if (!json.ok) {
      el.universalCanvas.classList.add('hidden');
      showAlert(json.error || 'Document not found.');
      return;
    }

    currentFocal = json.focal || { table: type, pk: id };
    setSql(json.sql || '');

    // Sync URL
    const url = new URL(window.location.href);
    url.searchParams.delete('mode');
    url.searchParams.delete('so_id');
    url.searchParams.delete('lot');
    url.searchParams.set('type', type);
    url.searchParams.set('id', id);
    window.history.replaceState({}, '', url.toString());

    const ct = json.chain_type;

    if (ct === 'sales_order_dual') {
      el.universalCanvas.innerHTML = `
        <div class="max-w-3xl mx-auto">${soHeaderCard(json.so, json.so_lines)}</div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Branch A · Procure-to-Pay</span>
                <h2 class="text-sm font-semibold text-slate-900">PR → PO → IQC → GRN → RMIN → RM Lot → AP</h2>
              </div>
              <span class="text-[11px] text-slate-400">Click card to inspect</span>
            </div>
            <div class="space-y-2.5">${renderProcurementStages(json.branch_a)}</div>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Branch B · Order-to-Cash</span>
                <h2 class="text-sm font-semibold text-slate-900">MO → MRF/AMR → RMOUT → FQC → FGRN → FG Lot → DO → AR</h2>
              </div>
              <span class="text-[11px] text-slate-400">Click card to inspect</span>
            </div>
            <div class="space-y-2.5">${renderProductionStages(json.branch_b)}</div>
          </div>
        </div>
      `;
    } else if (ct === 'procurement') {
      const d = json.data;
      el.universalCanvas.innerHTML = `
        <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Bidirectional Procurement Chain</span>
              <h2 class="text-sm font-semibold text-slate-900">SO (Optional) ↔ PR ↔ PO ↔ IQC ↔ GRN ↔ RMIN ↔ RM Lot ↔ AP Voucher</h2>
            </div>
            <span class="text-[11px] text-slate-400">Upstream ↑ / Downstream ↓</span>
          </div>
          ${d.so ? soHeaderCard(d.so, d.so_lines) + stepConnector() : standaloneBanner(json.standalone_badge)}
          <div class="space-y-2.5">${renderProcurementStages(d)}</div>
        </div>
      `;
    } else if (ct === 'production_fulfillment') {
      const d = json.data;
      let rmOriginHtml = '';
      if (d.rm_origin && d.rm_origin.suppliers && d.rm_origin.suppliers.length) {
        rmOriginHtml = `
          <div class="mt-4 pt-4 border-t border-slate-100 space-y-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Upstream Raw Material Suppliers (Lot Traceability)</span>
            ${d.rm_origin.suppliers.map((s) => stageCard('Raw Material Supplier', 'SUPPLIER', s.supplier_id, `${s.supplier_name} · ${s.contact_person}`, s.payment_terms)).join('')}
          </div>
        `;
      }
      el.universalCanvas.innerHTML = `
        <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Bidirectional Production &amp; Fulfillment Chain</span>
              <h2 class="text-sm font-semibold text-slate-900">SO (Optional) ↔ MO ↔ MRF/AMR ↔ RMOUT ↔ FQC ↔ FGRN ↔ FG Lot ↔ DO ↔ Waybill/FGOUT ↔ AR</h2>
            </div>
            <span class="text-[11px] text-slate-400">Upstream ↑ / Downstream ↓</span>
          </div>
          ${d.so ? soHeaderCard(d.so, d.so_lines) + stepConnector() : standaloneBanner(json.standalone_badge)}
          <div class="space-y-2.5">${renderProductionStages(d)}</div>
          ${rmOriginHtml}
        </div>
      `;
    } else if (ct === 'rd_emr') {
      const d = json.data;
      const parts = [];
      parts.push(standaloneBanner(json.standalone_badge));
      parts.push(d.emr
        ? stageCard('1. Engineering Material Request (EMR)', 'ENGINEERING_MATERIAL_REQUEST', d.emr.emr_id, `${d.emr.material_name} (Qty: ${d.emr.quantity_used} ${d.emr.unit_of_measure}) — ${d.emr.purpose_description}`, 'REQUESTED', `Engineer: ${d.emr.engineer_name} · Date: ${d.emr.request_date}`)
        : ghostCard('1. EMR', 'EMR record not found'));
      parts.push(stepConnector('↓ Warehouse Release (source_type = EMR)'));
      parts.push(d.rmouts.length
        ? d.rmouts.map((r) => stageCard('2. Raw Material Outbound (RMOUT)', 'RAW_MATERIAL_OUTBOUND', r.rm_out_id, `Source: EMR (${r.emr_id}) · Outbound: ${r.outbound_date}`, 'ISSUED')).join('')
        : ghostCard('2. Raw Material Outbound (RMOUT)', 'Pending Warehouse FIFO release for R&D testing'));
      parts.push(stepConnector('↓ Depleted FIFO Raw Material Lot(s)'));
      parts.push(d.rm_lots.length
        ? d.rm_lots.map((r) => stageCard('3. INVENTORY (Raw Material Lot)', 'INVENTORY', r.inventory_id, `Lot: ${r.lot_number} · ${r.material_name || r.material_id} · Issued: ${r.quantity_issued}`, 'RAW_MATERIAL', `Remaining: ${r.remaining_quantity}/${r.initial_quantity} · Bin: ${r.bin_location}`)).join('')
        : ghostCard('3. INVENTORY (RM Lot)', 'No MATERIAL_OUTBOUND_DETAIL lot deduction logged yet'));

      if (d.rmins.length || d.grns.length || d.pos.length || d.suppliers.length) {
        parts.push(stepConnector('↑ Upstream Origin of Consumed Raw Material Lot(s)'));
        if (d.rmins.length) parts.push(d.rmins.map((r) => stageCard('Upstream · RMIN', 'RAW_MATERIAL_INBOUND', r.rm_in_id, `GRN: ${r.grn_id} · Date: ${r.inbound_date}`, 'COMPLETED')).join(''));
        if (d.grns.length) parts.push(d.grns.map((r) => stageCard('Upstream · GRN', 'GOODS_RECEIPT_NOTE', r.grn_id, `PO: ${r.po_id} · Supplier DO: ${r.supplier_do_no}`, 'RECEIVED')).join(''));
        if (d.iqcs.length) parts.push(d.iqcs.map((r) => stageCard('Upstream · IQC', 'IQC_INSPECTION', r.iqc_id, `PO ${r.po_id} #${r.po_line_no} · Defects: ${r.defects_found}/${r.sample_size_inspected}`, r.overall_result)).join(''));
        if (d.pos.length) parts.push(d.pos.map((r) => stageCard('Upstream · PO', 'PURCHASE_ORDER', r.po_id, `Supplier: ${r.supplier_name} · Total: RM ${r.total_cost}`, r.po_status)).join(''));
        if (d.suppliers.length) parts.push(d.suppliers.map((r) => stageCard('Upstream · Supplier', 'SUPPLIER', r.supplier_id, `${r.supplier_name} · Contact: ${r.contact_person}`, r.payment_terms)).join(''));
      }

      el.universalCanvas.innerHTML = `
        <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600">R&amp;D Testing Withdrawal Chain</span>
              <h2 class="text-sm font-semibold text-slate-900">EMR ↔ RMOUT ↔ FIFO RM Lot ↔ Upstream Origin (RMIN → GRN → IQC → PO → Supplier)</h2>
            </div>
          </div>
          <div class="space-y-2.5">${parts.join('')}</div>
        </div>
      `;
    } else if (ct === 'inventory_rm') {
      const d = json.data;
      const parts = [];
      if (d.so) parts.push(soHeaderCard(d.so));
      else if (json.standalone_badge) parts.push(standaloneBanner(json.standalone_badge));

      if (d.suppliers.length) parts.push(d.suppliers.map((r) => stageCard('Upstream · Supplier', 'SUPPLIER', r.supplier_id, `${r.supplier_name} · ${r.contact_person}`, r.payment_terms)).join(''));
      if (d.pos.length) parts.push(stepConnector() + d.pos.map((r) => stageCard('Upstream · PO', 'PURCHASE_ORDER', r.po_id, `Supplier: ${r.supplier_name} · RM ${r.total_cost}`, r.po_status)).join(''));
      if (d.iqcs.length) parts.push(stepConnector() + d.iqcs.map((r) => stageCard('Upstream · IQC', 'IQC_INSPECTION', r.iqc_id, `PO ${r.po_id} #${r.po_line_no}`, r.overall_result)).join(''));
      if (d.grns.length) parts.push(stepConnector() + d.grns.map((r) => stageCard('Upstream · GRN', 'GOODS_RECEIPT_NOTE', r.grn_id, `Supplier DO: ${r.supplier_do_no}`, 'RECEIVED')).join(''));
      if (d.rmins.length) parts.push(stepConnector() + d.rmins.map((r) => stageCard('Upstream · RMIN', 'RAW_MATERIAL_INBOUND', r.rm_in_id, `Put-away: ${r.inbound_date}`, 'COMPLETED')).join(''));

      parts.push(stepConnector('↓ Focal Inventory Batch'));
      parts.push(stageCard('INVENTORY (Raw Material Lot)', 'INVENTORY', d.inventory.inventory_id, `Lot: ${d.inventory.lot_number} · ${d.inventory.material_name || d.inventory.material_id}`, 'RAW_MATERIAL', `Remaining: ${d.inventory.remaining_quantity} / ${d.inventory.initial_quantity} · Bin: ${d.inventory.bin_location}`));

      parts.push(stepConnector('↓ Downstream FIFO Outbound Consumption'));
      parts.push(d.rmouts.length
        ? d.rmouts.map((r) => stageCard('Downstream · RMOUT', 'RAW_MATERIAL_OUTBOUND', r.rm_out_id, `Source: ${r.source_type} (${r.mrf_id || r.amr_id || r.emr_id}) · Issued: ${r.quantity_issued}`, 'ISSUED', `Date: ${r.outbound_date}`)).join('')
        : ghostCard('Downstream · RMOUT', 'Lot has not been issued to Production or R&D yet'));

      if (d.mos.length) {
        parts.push(stepConnector('↓ Consumed By Manufacturing Order(s)'));
        parts.push(d.mos.map((r) => stageCard('Downstream · MO', 'MANUFACTURING_ORDER', r.mo_id, `${r.product_name} · Completed: ${r.completed_quantity}/${r.planned_quantity}`, r.mo_status)).join(''));
      }
      if (d.emrs.length) {
        parts.push(stepConnector('↓ Consumed By R&D EMR'));
        parts.push(d.emrs.map((r) => stageCard('Downstream · EMR', 'ENGINEERING_MATERIAL_REQUEST', r.emr_id, `${r.purpose_description} (Qty: ${r.quantity_used})`, 'REQUESTED')).join(''));
      }

      el.universalCanvas.innerHTML = `
        <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Bidirectional Raw Material Lot Trace</span>
              <h2 class="text-sm font-semibold text-slate-900">Supplier → PO → IQC → GRN → RMIN → [RM Lot] → RMOUT → MO / EMR</h2>
            </div>
          </div>
          <div class="space-y-2.5">${parts.join('')}</div>
        </div>
      `;
    }

    el.universalCanvas.classList.remove('hidden');
    bindInspectCards(el.universalCanvas);
  }

  async function traceBackwardLot(lotNumber) {
    el.trackerAlert.classList.add('hidden');
    if (!lotNumber) {
      showAlert('Select or enter any Raw Material or Finished Goods lot_number / inventory_id to trace.');
      return;
    }

    const res = await fetch(`tracker_api.php?action=lot_trace&lot=${encodeURIComponent(lotNumber)}`);
    const json = await res.json();
    if (!json.ok) {
      el.backwardCanvas.classList.add('hidden');
      showAlert(json.error || 'Lot not found.');
      return;
    }

    const inv = json.inventory;
    currentFocal = { table: 'INVENTORY', pk: inv.inventory_id };
    setSql(json.sql || '');

    // Sync URL
    const url = new URL(window.location.href);
    url.searchParams.delete('type');
    url.searchParams.delete('id');
    url.searchParams.delete('mode');
    url.searchParams.set('tab', 'lot');
    url.searchParams.set('lot', inv.lot_number);
    window.history.replaceState({}, '', url.toString());

    const isRM = json.item_type === 'RAW_MATERIAL';
    const itemCode = isRM ? inv.material_id : inv.product_id;
    const itemName = isRM ? (inv.material_name || inv.material_id) : (inv.product_name || inv.product_id);

    // Central Focal Lot Card
    const focalCardHtml = `
      <div data-inspect-table="INVENTORY" data-inspect-pk="${esc(inv.inventory_id)}"
           class="inspect-card cursor-pointer max-w-3xl mx-auto rounded-2xl border-2 ring-2 ring-indigo-500 border-indigo-400 bg-gradient-to-r ${isRM ? 'from-blue-50/90 via-white to-sky-50/80' : 'from-emerald-50/90 via-white to-indigo-50/80'} p-5 shadow-sm transition">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white">FOCAL LOT · CURRENTLY TRACKING</span>
              ${statusPill(inv.item_type)}
              <span class="font-mono text-xs font-semibold text-slate-500">${esc(inv.inventory_id)}</span>
            </div>
            <h2 class="text-base font-bold text-slate-900 mt-2 font-mono">${esc(inv.lot_number)}</h2>
            <p class="text-xs text-slate-700 mt-0.5"><span class="font-mono font-semibold text-indigo-700">${esc(itemCode)}</span> — ${esc(itemName)}</p>
          </div>
          <div class="text-right space-y-1">
            <div class="text-xs font-semibold text-slate-900">Remaining: <span class="font-mono text-indigo-700">${esc(inv.remaining_quantity)}</span> / <span class="font-mono">${esc(inv.initial_quantity)}</span></div>
            <div class="text-[11px] text-slate-500">Storage: <span class="font-mono text-slate-700">${esc(inv.storage_location)}</span> · Bin: <span class="font-mono text-slate-700">${esc(inv.bin_location)}</span></div>
            <div class="text-[11px] text-slate-500">Inbound Date (FIFO): <span class="font-mono text-slate-700">${esc(inv.inbound_date)}</span></div>
          </div>
        </div>
      </div>
    `;

    let upstreamHtml = '';
    let downstreamHtml = '';

    if (isRM) {
      // ---------- RAW MATERIAL LOT ----------
      const u = json.upstream;
      const upParts = [];
      upParts.push(u.rmins.length
        ? u.rmins.map((r) => stageCard('1. Raw Material Inbound (RMIN)', 'RAW_MATERIAL_INBOUND', r.rm_in_id, `GRN: ${r.grn_id} · Put-away: ${r.inbound_date}`, 'COMPLETED')).join('')
        : ghostCard('1. RMIN', 'No linked RMIN found'));

      upParts.push(stepConnector('↑ Received Via'));
      const grnLineNote = u.grn_lines && u.grn_lines.length
        ? `Received: ${u.grn_lines[0].quantity_received}, Rejected: ${u.grn_lines[0].quantity_rejected}`
        : '';
      upParts.push(u.grns.length
        ? u.grns.map((r) => stageCard('2. Goods Receipt Note (GRN)', 'GOODS_RECEIPT_NOTE', r.grn_id, `PO: ${r.po_id} · Supplier DO: ${r.supplier_do_no}`, 'RECEIVED', grnLineNote)).join('')
        : ghostCard('2. GRN', 'No linked GRN found'));

      upParts.push(stepConnector('↑ Audited By IQC'));
      upParts.push(u.iqcs.length
        ? u.iqcs.map((r) => stageCard('3. Incoming QC (IQC)', 'IQC_INSPECTION', r.iqc_id, `PO ${r.po_id} #${r.po_line_no} · Sample: ${r.sample_size_inspected}, Defects: ${r.defects_found}`, r.overall_result)).join('')
        : ghostCard('3. IQC', 'No linked IQC record found'));

      upParts.push(stepConnector('↑ Ordered From Supplier'));
      upParts.push(u.pos.length
        ? u.pos.map((r) => stageCard('4. Purchase Order (PO)', 'PURCHASE_ORDER', r.po_id, `Supplier: ${r.supplier_name} · Total: RM ${r.total_cost}`, r.po_status, `PO Date: ${r.po_date}`)).join('')
        : ghostCard('4. PO', 'No linked PO found'));

      if (u.suppliers.length) {
        upParts.push(stepConnector('↑ Original Vendor'));
        upParts.push(u.suppliers.map((r) => stageCard('5. Supplier', 'SUPPLIER', r.supplier_id, `${r.supplier_name} · ${r.contact_person}`, r.payment_terms, `Lead Time: ${r.lead_time} days`)).join(''));
      }

      upParts.push(stepConnector('↑ Requested Via PR'));
      upParts.push(u.prs.length
        ? u.prs.map((r) => stageCard('6. Purchase Requisition (PR)', 'PURCHASE_REQUISITION', r.pr_id, `Request: ${r.request_date} · Required by: ${r.required_by_date}`, r.pr_status)).join('')
        : ghostCard('6. PR', 'No linked PR found'));

      upParts.push(stepConnector('↑ Demand Origin'));
      if (u.so) {
        upParts.push(stageCard('7. Sales Order (SO)', 'SALES_ORDER', u.so.so_id, `${u.so.company_name} · Total: RM ${u.so.total_amount}`, u.so.order_status));
      } else if (u.standalone_pr) {
        upParts.push(standaloneBanner('Standalone Safety-Stock PR (No Linked SO)'));
      } else {
        upParts.push(ghostCard('7. Sales Order', 'No linked Sales Order'));
      }

      if (u.aps && u.aps.length) {
        upParts.push(stepConnector('• Finance AP Settlement'));
        upParts.push(u.aps.map((r) => stageCard('AP Voucher (3-Way Match)', 'ACCOUNTS_PAYABLE_VOUCHER', r.ap_voucher_id, `Invoice: ${r.supplier_invoice_no} · RM ${r.invoice_amount}`, r.payment_status, `Due: ${r.payment_due_date}`)).join(''));
      }
      upstreamHtml = upParts.join('');

      // Downstream RM Recall Impact
      const branches = json.downstream.branches || [];
      if (!branches.length) {
        downstreamHtml = `
          <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 text-xs text-emerald-900 space-y-1">
            <div class="font-semibold flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
              Unused Stock — Still in Warehouse Bin (<span class="font-mono">${esc(inv.bin_location)}</span>)
            </div>
            <p class="text-emerald-800">No outbound deductions in <span class="font-mono">MATERIAL_OUTBOUND_DETAIL</span> yet. Full remaining balance (${esc(inv.remaining_quantity)}) is still in stock.</p>
          </div>
        `;
      } else {
        downstreamHtml = branches.map((br, idx) => {
          const bParts = [];
          bParts.push(stageCard(`Outbound #${idx + 1} · RMOUT (${br.source_type})`, 'RAW_MATERIAL_OUTBOUND', br.rm_out_id, `Issued Qty: ${br.quantity_issued} · Outbound Date: ${br.outbound_date}`, 'ISSUED'));

          if (br.source_type === 'EMR' && br.source_doc) {
            bParts.push(stepConnector('↓ Consumed By R&D Testing'));
            bParts.push(`<div class="mb-1">${standaloneBanner('Consumed by R&D Testing (EMR)')}</div>`);
            bParts.push(stageCard('Engineering Material Request (EMR)', 'ENGINEERING_MATERIAL_REQUEST', br.source_doc.emr_id, `Engineer: ${br.source_doc.engineer_name} (${br.source_doc.engineer_id}) — ${br.source_doc.purpose_description}`, 'REQUESTED'));
          } else {
            if (br.source_type === 'MRF' && br.source_doc) {
              bParts.push(stepConnector('↓ Primary Production Issue'));
              bParts.push(stageCard('Material Requisition (MRF)', 'MATERIAL_REQUISITION', br.source_doc.mrf_id, `MO: ${br.source_doc.mo_id} · Issue Date: ${br.source_doc.issue_date}`, br.source_doc.mrf_status));
            } else if (br.source_type === 'AMR' && br.source_doc) {
              bParts.push(stepConnector('↓ Scrap Replenishment Issue'));
              bParts.push(stageCard('Additional Material Req (AMR)', 'ADDITIONAL_MATERIAL_REQUISITION', br.source_doc.amr_id, `Scrap Reason: ${br.source_doc.scrap_reason}`, br.source_doc.amr_status));
            }

            if (br.mo) {
              bParts.push(stepConnector('↓ Assembled Into'));
              bParts.push(stageCard('Manufacturing Order (MO)', 'MANUFACTURING_ORDER', br.mo.mo_id, `${br.mo.product_name} · Completed: ${br.mo.completed_quantity}/${br.mo.planned_quantity}`, br.mo.mo_status));
            }
            if (br.fqcs.length) {
              bParts.push(stepConnector('↓ Final QC'));
              bParts.push(br.fqcs.map((r) => stageCard('FQC Inspection', 'FQC_INSPECTION', r.fqc_id, `Batch: ${r.batch_lot_number} · Passed: ${r.units_passed}, Failed: ${r.units_failed}`, r.result_status)).join(''));
            }
            if (br.fgrns.length) {
              bParts.push(stepConnector('↓ Finished Goods Put-Away'));
              bParts.push(br.fgrns.map((r) => stageCard('Finished Goods Inbound (FGRN)', 'FINISHED_GOODS_INBOUND', r.fg_in_id, `Inbound: ${r.inbound_date}`, 'COMPLETED')).join(''));
            }
            if (br.fg_lots.length) {
              bParts.push(stepConnector('↓ Resulting Finished Goods Lot(s)'));
              bParts.push(br.fg_lots.map((r) => stageCard('Resulting FG Lot (INVENTORY)', 'INVENTORY', r.inventory_id, `Lot: ${r.lot_number} · ${r.product_name || r.product_id}`, 'FINISHED_GOODS', `Rem: ${r.remaining_quantity}/${r.initial_quantity}`)).join(''));
            }
            if (br.dos.length) {
              bParts.push(stepConnector('↓ Dispatched To Customer (Recall Scope)'));
              bParts.push(br.dos.map((r) => stageCard('Delivery Order (DO)', 'DELIVERY_ORDER', r.do_id, `Customer: ${r.company_name} (${r.customer_id}) · SO: ${r.so_id}`, r.customer_sign_off_status, `Dispatch: ${r.dispatch_date}`)).join(''));
            }
          }

          return `<div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 space-y-2">${bParts.join('')}</div>`;
        }).join('');
      }
    } else {
      // ---------- FINISHED GOODS LOT ----------
      const u = json.upstream;
      const upParts = [];
      upParts.push(u.fgrn
        ? stageCard('1. Finished Goods Inbound (FGRN)', 'FINISHED_GOODS_INBOUND', u.fgrn.fg_in_id, `MO: ${u.fgrn.mo_id} · Inbound: ${u.fgrn.inbound_date}`, 'COMPLETED')
        : ghostCard('1. FGRN', 'No linked FGRN found'));

      upParts.push(stepConnector('↑ Passed Final QC'));
      upParts.push(u.fqc
        ? stageCard('2. Final QC (FQC)', 'FQC_INSPECTION', u.fqc.fqc_id, `Batch: ${u.fqc.batch_lot_number} · Passed: ${u.fqc.units_passed}, Failed: ${u.fqc.units_failed}`, u.fqc.result_status)
        : ghostCard('2. FQC', 'No linked FQC found'));

      upParts.push(stepConnector('↑ Built Under MO'));
      upParts.push(u.mo
        ? stageCard('3. Manufacturing Order (MO)', 'MANUFACTURING_ORDER', u.mo.mo_id, `${u.mo.product_name} · BOM: ${u.mo.bom_id} (${u.mo.revision_no || ''})`, u.mo.mo_status)
        : ghostCard('3. MO', 'No linked MO found'));

      if (u.make_to_stock) {
        upParts.push(standaloneBanner('Make-to-Stock MO (No Linked SO)'));
      } else if (u.so) {
        upParts.push(stageCard('3b. Originating Sales Order', 'SALES_ORDER', u.so.so_id, `${u.so.company_name}`, u.so.order_status));
      }

      if (u.mrfs.length || u.amrs.length) {
        upParts.push(stepConnector('↑ Material Requisitions'));
        upParts.push(
          u.mrfs.map((r) => stageCard('MRF', 'MATERIAL_REQUISITION', r.mrf_id, `Issue Date: ${r.issue_date}`, r.mrf_status)).join('')
          + u.amrs.map((r) => stageCard('AMR (Scrap)', 'ADDITIONAL_MATERIAL_REQUISITION', r.amr_id, `${r.material_name} — ${r.scrap_reason}`, r.amr_status)).join('')
        );
      }

      upParts.push(stepConnector('↑ FIFO Raw Material Outbound'));
      upParts.push(u.rmouts.length
        ? u.rmouts.map((r) => stageCard('4. RMOUT', 'RAW_MATERIAL_OUTBOUND', r.rm_out_id, `Source: ${r.source_type} (${r.mrf_id || r.amr_id}) · ${r.outbound_date}`, 'ISSUED')).join('')
        : ghostCard('4. RMOUT', 'No RMOUT records linked to this MO'));

      upParts.push(stepConnector('↑ Depleted Raw Material Lot(s)'));
      upParts.push(u.rm_lots.length
        ? u.rm_lots.map((r) => stageCard('5. Raw Material Lot', 'INVENTORY', r.inventory_id, `Lot: ${r.lot_number} · ${r.material_name || r.material_id} · Issued: ${r.quantity_issued}`, 'RAW_MATERIAL', `Inbound: ${r.inbound_date}`)).join('')
        : ghostCard('5. RM Lots', 'No depleted RM lots recorded'));

      if (u.rmins.length) {
        upParts.push(stepConnector('↑ Warehouse Inbound'));
        upParts.push(u.rmins.map((r) => stageCard('6. RMIN', 'RAW_MATERIAL_INBOUND', r.rm_in_id, `GRN: ${r.grn_id} · ${r.inbound_date}`, 'COMPLETED')).join(''));
      }
      if (u.grns.length || u.iqcs.length) {
        upParts.push(stepConnector('↑ GRN & Incoming QC'));
        upParts.push(
          u.grns.map((r) => stageCard('7a. GRN', 'GOODS_RECEIPT_NOTE', r.grn_id, `PO: ${r.po_id} · Supplier DO: ${r.supplier_do_no}`, 'RECEIVED')).join('')
          + u.iqcs.map((r) => stageCard('7b. IQC', 'IQC_INSPECTION', r.iqc_id, `PO ${r.po_id} #${r.po_line_no} · Defects: ${r.defects_found}/${r.sample_size_inspected}`, r.overall_result)).join('')
        );
      }
      if (u.pos.length) {
        upParts.push(stepConnector('↑ Purchase Order'));
        upParts.push(u.pos.map((r) => stageCard('8. PO', 'PURCHASE_ORDER', r.po_id, `Supplier: ${r.supplier_name} · RM ${r.total_cost}`, r.po_status)).join(''));
      }
      if (u.suppliers.length) {
        upParts.push(stepConnector('↑ Original Raw Material Supplier(s)'));
        upParts.push(u.suppliers.map((r) => stageCard('9. Supplier', 'SUPPLIER', r.supplier_id, `${r.supplier_name} · ${r.contact_person}`, r.payment_terms, `Lead Time: ${r.lead_time} days`)).join(''));
      }
      upstreamHtml = upParts.join('');

      // Downstream FG Dispatch & Billing
      const d = json.downstream;
      if (!d.dos.length && !d.fg_outs.length) {
        downstreamHtml = ghostCard('Finished Goods Dispatch', 'In Finished Goods Stock — Pending Delivery Order / Customer Dispatch');
      } else {
        const dnParts = [];
        dnParts.push(d.dos.length
          ? d.dos.map((r) => stageCard('1. Delivery Order (DO)', 'DELIVERY_ORDER', r.do_id, `Customer: ${r.company_name} · Packing List: ${r.packing_list_no}`, r.customer_sign_off_status, `Dispatch: ${r.dispatch_date}`)).join('')
          : ghostCard('1. Delivery Order', 'No DO found'));

        dnParts.push(stepConnector('↓ Warehouse Outbound & Carrier'));
        const fgoHtml = d.fg_outs.length
          ? d.fg_outs.map((r) => stageCard('2a. Finished Goods Outbound (FGOUT)', 'FINISHED_GOODS_OUTBOUND', r.fg_out_id, `DO: ${r.do_id} · Qty Issued: ${r.quantity_issued} · ${r.outbound_date}`, 'COMPLETED')).join('')
          : ghostCard('2a. FGOUT', 'Pending Warehouse FIFO outbound slip');
        const wbHtml = d.waybills.length
          ? d.waybills.map((r) => stageCard('2b. Logistics Waybill', 'LOGISTICS_WAYBILL', r.waybill_id, `${r.carrier_name} · Plate: ${r.vehicle_plate_no} · Driver: ${r.driver_name}`, r.shipment_status)).join('')
          : ghostCard('2b. Waybill', 'Pending carrier waybill assignment');
        dnParts.push(`<div class="space-y-2">${fgoHtml}${wbHtml}</div>`);

        dnParts.push(stepConnector('↓ Customer Billing'));
        dnParts.push(d.ars.length
          ? d.ars.map((r) => stageCard('3. AR Tax Invoice', 'ACCOUNTS_RECEIVABLE_INVOICE', r.ar_invoice_id, `SO: ${r.so_id} · Billed: RM ${r.total_billed}`, r.payment_status, `Due: ${r.due_date}`)).join('')
          : ghostCard('3. AR Tax Invoice', 'Pending Finance AR billing (requires DO DELIVERED)'));

        if (d.sales_orders.length) {
          dnParts.push(stepConnector('↓ Customer Sales Order'));
          dnParts.push(d.sales_orders.map((r) => stageCard('4. Sales Order & Customer', 'SALES_ORDER', r.so_id, `${r.company_name} (${r.customer_id}) · RM ${r.total_amount}`, r.order_status)).join(''));
        }
        downstreamHtml = dnParts.join('');
      }
    }

    el.backwardChain.innerHTML = `
      ${focalCardHtml}
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">← Upstream Origin</span>
              <h3 class="text-sm font-semibold text-slate-900">${isRM ? 'Where did this Raw Material come from?' : 'How was this Finished Goods lot built & sourced?'}</h3>
            </div>
            <span class="text-[11px] text-slate-400">Click card to inspect</span>
          </div>
          <div class="space-y-2.5">${upstreamHtml}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">→ Downstream Usage / Fulfillment</span>
              <h3 class="text-sm font-semibold text-slate-900">${isRM ? 'Where was this Raw Material consumed? (Recall Impact)' : 'Was this Finished Goods lot shipped & billed?'}</h3>
            </div>
            <span class="text-[11px] text-slate-400">Click card to inspect</span>
          </div>
          <div class="space-y-2.5">${downstreamHtml}</div>
        </div>
      </div>
    `;

    el.backwardCanvas.classList.remove('hidden');
    bindInspectCards(el.backwardCanvas);
  }

  async function openInspector(table, pkVal) {
    el.drawerBackdrop.classList.remove('hidden');
    el.inspectorDrawer.classList.remove('translate-x-full');
    el.drawerTableBadge.textContent = table;
    el.drawerTitle.textContent = `${pkVal} — Loading...`;
    el.drawerBody.innerHTML = '<div class="text-slate-400 py-6 text-center">Fetching live record details...</div>';

    const res = await fetch(`tracker_api.php?action=inspect&table=${encodeURIComponent(table)}&pk=${encodeURIComponent(pkVal)}`);
    const json = await res.json();
    if (!json.ok) {
      el.drawerBody.innerHTML = `<div class="p-3 rounded-xl bg-rose-50 text-rose-700 border border-rose-200">${esc(json.error)}</div>`;
      return;
    }

    el.drawerTitle.textContent = `${json.label} (${json.pk})`;
    el.drawerJumpBtn.href = `index.php?dept=${encodeURIComponent(json.dept)}&table=${encodeURIComponent(table)}&pk=${encodeURIComponent(json.pk)}`;

    const fieldRows = Object.entries(json.record).map(([k, v]) => `
      <tr class="border-b border-slate-100">
        <td class="py-2 pr-3 font-mono font-semibold text-slate-500 whitespace-nowrap">${esc(k)}</td>
        <td class="py-2 text-slate-900 break-all">${v === null || v === '' ? '<span class="text-slate-300 italic font-mono">NULL</span>' : esc(v)}</td>
      </tr>
    `).join('');

    let childHtml = '';
    if (json.child_table) {
      if (json.children && json.children.length) {
        const cCols = Object.keys(json.children[0]);
        childHtml = `
          <div class="space-y-2">
            <h4 class="font-semibold text-slate-800 flex items-center gap-2">
              Line Items <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600">${esc(json.child_table)}</span>
            </h4>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
              <table class="min-w-full text-[11px]">
                <thead class="bg-slate-50 border-b border-slate-200">
                  <tr>${cCols.map((c) => `<th class="px-2.5 py-2 text-left font-mono text-slate-500">${esc(c)}</th>`).join('')}</tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  ${json.children.map((row) => `<tr>${cCols.map((c) => `<td class="px-2.5 py-2 whitespace-nowrap text-slate-700">${esc(row[c] ?? 'NULL')}</td>`).join('')}</tr>`).join('')}
                </tbody>
              </table>
            </div>
          </div>
        `;
      } else {
        childHtml = `<div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-500">No child rows in <span class="font-mono">${esc(json.child_table)}</span>.</div>`;
      }
    }

    el.drawerBody.innerHTML = `
      <div class="space-y-2">
        <div class="flex items-center justify-between">
          <h4 class="font-semibold text-slate-800">Record Attributes</h4>
          <button type="button" id="btnReCenterTrace" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">Re-center Trace Here →</button>
        </div>
        <div class="rounded-xl border border-slate-200 px-3.5 py-1 bg-white">
          <table class="w-full">${fieldRows}</table>
        </div>
      </div>
      ${childHtml}
    `;

    document.getElementById('btnReCenterTrace')?.addEventListener('click', () => {
      closeInspector();
      setMode('universal');
      el.docTypeSelect.value = table;
      loadRecordsForType(table, json.pk).then(() => traceDocument(table, json.pk));
    });
  }

  function closeInspector() {
    el.inspectorDrawer.classList.add('translate-x-full');
    el.drawerBackdrop.classList.add('hidden');
  }

  async function init() {
    setMode(activeMode);

    const res = await fetch('tracker_api.php?action=options');
    const json = await res.json();
    if (!json.ok) return;

    el.docTypeSelect.innerHTML = (json.doc_types || []).map((dt) =>
      `<option value="${esc(dt.table)}">${esc(dt.label)} (${dt.count})</option>`
    ).join('');

    const allLots = json.all_lots || [];
    const rmLotsList = allLots.filter((l) => l.item_type === 'RAW_MATERIAL');
    const fgLotsList = allLots.filter((l) => l.item_type === 'FINISHED_GOODS');
    const rmOpts = rmLotsList.map((l) =>
      `<option value="${esc(l.lot_number)}">[RAW MATERIAL] ${esc(l.lot_number)} — ${esc(l.item_name || l.material_id)} (${esc(l.material_id)}) | Rem: ${esc(l.remaining_quantity)} / ${esc(l.initial_quantity)}</option>`
    ).join('');
    const fgOpts = fgLotsList.map((l) =>
      `<option value="${esc(l.lot_number)}">[FINISHED GOODS] ${esc(l.lot_number)} — ${esc(l.item_name || l.product_id)} (${esc(l.product_id)}) | Rem: ${esc(l.remaining_quantity)} / ${esc(l.initial_quantity)}</option>`
    ).join('');

    el.lotSelect.innerHTML = `<option value="">— Choose any Inventory Lot (${allLots.length} total: ${rmLotsList.length} RM, ${fgLotsList.length} FG) —</option>`
      + (rmOpts ? `<optgroup label="RAW MATERIAL Lots (${rmLotsList.length})">${rmOpts}</optgroup>` : '')
      + (fgOpts ? `<optgroup label="FINISHED GOODS Lots (${fgLotsList.length})">${fgOpts}</optgroup>` : '');

    const defaultType = initParams.type && (json.doc_types || []).some((d) => d.table === initParams.type)
      ? initParams.type
      : 'SALES_ORDER';
    el.docTypeSelect.value = defaultType;
    await loadRecordsForType(defaultType, initParams.id);

    if (activeMode === 'lot' && initParams.lot) {
      el.lotManualInput.value = initParams.lot;
      el.lotSelect.value = initParams.lot;
      traceBackwardLot(initParams.lot);
    } else if (initParams.type && initParams.id) {
      traceDocument(initParams.type, initParams.id);
    }
  }

  // Event Listeners
  el.tabUniversal.addEventListener('click', () => setMode('universal'));
  el.tabBackward.addEventListener('click', () => setMode('lot'));

  el.docTypeSelect.addEventListener('change', () => {
    el.docManualInput.value = '';
    loadRecordsForType(el.docTypeSelect.value);
  });

  el.docRecordSelect.addEventListener('change', () => {
    if (el.docRecordSelect.value) {
      el.docManualInput.value = el.docRecordSelect.value;
      traceDocument(el.docTypeSelect.value, el.docRecordSelect.value);
    }
  });

  el.btnTraceDoc.addEventListener('click', () => {
    const id = el.docManualInput.value.trim() || el.docRecordSelect.value;
    traceDocument(el.docTypeSelect.value, id);
  });

  el.docManualInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      el.btnTraceDoc.click();
    }
  });

  el.btnTraceLot.addEventListener('click', () => {
    const lot = el.lotManualInput.value.trim() || el.lotSelect.value;
    traceBackwardLot(lot);
  });
  el.lotManualInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      el.btnTraceLot.click();
    }
  });
  el.lotSelect.addEventListener('change', () => {
    if (el.lotSelect.value) {
      el.lotManualInput.value = el.lotSelect.value;
      traceBackwardLot(el.lotSelect.value);
    }
  });

  el.toggleSqlBar.addEventListener('click', () => {
    const isHidden = el.sqlBarContent.classList.toggle('hidden');
    el.sqlToggleChevron.textContent = isHidden ? 'Show ▾' : 'Hide ▴';
  });

  document.querySelectorAll('.trace-dialect-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      sqlDialect = btn.dataset.traceDialect;
      localStorage.setItem('ms_erp_sql_dialect', sqlDialect);
      updateTraceDialectButtons();
      if (el.sqlBarContent.classList.contains('hidden')) {
        el.sqlBarContent.classList.remove('hidden');
        el.sqlToggleChevron.textContent = 'Hide ▴';
      }
    });
  });

  document.getElementById('btnCopyTraceSql')?.addEventListener('click', async (e) => {
    try {
      await navigator.clipboard.writeText(el.traceSqlCode.textContent || '');
      e.target.textContent = 'Copied!';
      setTimeout(() => (e.target.textContent = 'Copy SQL'), 1400);
    } catch {
      e.target.textContent = 'Copy Failed';
    }
  });
  updateTraceDialectButtons();

  el.btnCloseDrawer.addEventListener('click', closeInspector);
  el.btnCloseDrawerFooter.addEventListener('click', closeInspector);
  el.drawerBackdrop.addEventListener('click', closeInspector);

  init();
})();
</script>
</body>
</html>
