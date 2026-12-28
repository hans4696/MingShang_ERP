(() => {
  'use strict';

  const state = {
    departments: {},
    tables: {},
    clickableIds: {},
    counts: {},
    currentDept: window.ERP_INIT?.dept || 'hr',
    currentTable: window.ERP_INIT?.table || 'DEPARTMENT',
    initialPk: window.ERP_INIT?.pk || '',
    mode: 'insert', // insert | update | delete | search
    sqlDialect: localStorage.getItem('ms_erp_sql_dialect') || 'mysql', // 'mysql' | 'oracle'
    testInvalid: false,
    fkOptions: {},
    lookups: {},
    rows: [],
    selectedPk: {},
    hasLoadedRecordForUpdate: false,
    lastAffectedPkKey: null,
    isFilteredSearch: false,
    userTouchedRemainingQty: false,
    // Batch Auto-Fill state (MRF Lines / PO Lines)
    batchType: null, // 'mrf' | 'po' | null
    batchParentId: '',
    batchRows: [],
  };

  const el = {
    deptBadge: document.getElementById('deptBadge'),
    deptFullName: document.getElementById('deptFullName'),
    deptRole: document.getElementById('deptRole'),
    urList: document.getElementById('urList'),
    tableTabs: document.getElementById('tableTabs'),
    activeTableName: document.getElementById('activeTableName'),
    activeTableLabel: document.getElementById('activeTableLabel'),
    activeTableBR: document.getElementById('activeTableBR'),
    crudForm: document.getElementById('crudForm'),
    testInvalidToggle: document.getElementById('testInvalidToggle'),
    btnClearForm: document.getElementById('btnClearForm'),
    pkPickerBar: document.getElementById('pkPickerBar'),
    pkPickerTitle: document.getElementById('pkPickerTitle'),
    pkPickerHint: document.getElementById('pkPickerHint'),
    pkPickerSelect: document.getElementById('pkPickerSelect'),
    batchAssistantPanel: document.getElementById('batchAssistantPanel'),
    batchBadge: document.getElementById('batchBadge'),
    batchTitle: document.getElementById('batchTitle'),
    batchSubtitle: document.getElementById('batchSubtitle'),
    batchParentSelect: document.getElementById('batchParentSelect'),
    btnBatchFetch: document.getElementById('btnBatchFetch'),
    btnBatchAddRow: document.getElementById('btnBatchAddRow'),
    batchMetaBanner: document.getElementById('batchMetaBanner'),
    batchTableWrap: document.getElementById('batchTableWrap'),
    batchTableHead: document.getElementById('batchTableHead'),
    batchTableBody: document.getElementById('batchTableBody'),
    batchFooterBar: document.getElementById('batchFooterBar'),
    batchGrandTotal: document.getElementById('batchGrandTotal'),
    batchSyncTotalWrap: document.getElementById('batchSyncTotalWrap'),
    batchSyncTotalChk: document.getElementById('batchSyncTotalChk'),
    batchSyncLabel: document.getElementById('batchSyncLabel'),
    btnBatchExecute: document.getElementById('btnBatchExecute'),
    preValidationBox: document.getElementById('preValidationBox'),
    preValidationList: document.getElementById('preValidationList'),
    sqlPreview: document.getElementById('sqlPreview'),
    btnCopySql: document.getElementById('btnCopySql'),
    copySqlLabel: document.getElementById('copySqlLabel'),
    btnExecute: document.getElementById('btnExecute'),
    executeBtnText: document.getElementById('executeBtnText'),
    btnRefreshTable: document.getElementById('btnRefreshTable'),
    dbSuccessPanel: document.getElementById('dbSuccessPanel'),
    dbSuccessTitle: document.getElementById('dbSuccessTitle'),
    dbSuccessDetail: document.getElementById('dbSuccessDetail'),
    dbErrorPanel: document.getElementById('dbErrorPanel'),
    dbRawError: document.getElementById('dbRawError'),
    dbErrorExplanation: document.getElementById('dbErrorExplanation'),
    gridTableName: document.getElementById('gridTableName'),
    gridRowCount: document.getElementById('gridRowCount'),
    searchFilterBadge: document.getElementById('searchFilterBadge'),
    quickFilterInput: document.getElementById('quickFilterInput'),
    dataTableHead: document.getElementById('dataTableHead'),
    dataTableBody: document.getElementById('dataTableBody'),
    docIdPopover: document.getElementById('docIdPopover'),
    popColLabel: document.getElementById('popColLabel'),
    popDocId: document.getElementById('popDocId'),
    popCloseBtn: document.getElementById('popCloseBtn'),
    popJumpDeptBtn: document.getElementById('popJumpDeptBtn'),
    popTrackBtn: document.getElementById('popTrackBtn'),
  };

  function escHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function quoteIdent(name) {
    return state.sqlDialect === 'oracle' ? name : `\`${name}\``;
  }

  function formatSqlLiteral(val, type) {
    if (val === null || val === undefined || String(val).trim() === '') {
      return 'NULL';
    }
    const s = String(val).trim();
    if ((type === 'int' || type === 'decimal') && /^-?\d+(\.\d+)?$/.test(s)) {
      return s;
    }
    if (state.sqlDialect === 'oracle') {
      if (type === 'date') {
        return `TO_DATE('${s.replace(/'/g, "''")}', 'YYYY-MM-DD')`;
      }
      if (type === 'datetime') {
        let norm = s.replace('T', ' ');
        if (norm.length === 16) norm += ':00';
        return `TO_TIMESTAMP('${norm.replace(/'/g, "''")}', 'YYYY-MM-DD HH24:MI:SS')`;
      }
    }
    const normalized = type === 'datetime' ? s.replace('T', ' ') : s;
    return `'${normalized.replace(/'/g, "''")}'`;
  }

  function updateDialectButtons() {
    document.querySelectorAll('.dialect-btn').forEach((btn) => {
      const isAct = btn.dataset.dialect === state.sqlDialect;
      btn.className = `dialect-btn px-2 py-0.5 rounded-md text-[11px] font-semibold transition ${
        isAct ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-500 hover:text-slate-800'
      }`;
    });
  }

  function getRowPkKey(row) {
    const schema = state.tables[state.currentTable];
    if (!schema) return '';
    return schema.pk.map((p) => String(row[p] ?? '')).join('||');
  }

  function getFormValues() {
    const schema = state.tables[state.currentTable];
    const data = {};
    if (!schema) return data;
    Object.keys(schema.columns).forEach((col) => {
      const input = el.crudForm.querySelector(`[data-col="${col}"]`);
      data[col] = input ? input.value.trim() : '';
    });
    return data;
  }

  function setFormValues(row) {
    const schema = state.tables[state.currentTable];
    if (!schema) return;
    Object.entries(schema.columns).forEach(([col, def]) => {
      const input = el.crudForm.querySelector(`[data-col="${col}"]`);
      if (!input) return;
      let val = row[col] ?? '';
      if (def.type === 'datetime' && val) {
        val = String(val).replace(' ', 'T').slice(0, 16);
      }
      input.value = val;
    });
    state.selectedPk = {};
    schema.pk.forEach((pkCol) => {
      state.selectedPk[pkCol] = row[pkCol] ?? '';
    });
    state.hasLoadedRecordForUpdate = true;
    state.userTouchedRemainingQty = true;

    // Sync PK picker dropdown
    const pkKey = getRowPkKey(row);
    if (el.pkPickerSelect) {
      el.pkPickerSelect.value = pkKey;
    }

    runPreValidation();
    updateSqlPreview();
  }

  function clearForm() {
    const schema = state.tables[state.currentTable];
    if (!schema) return;
    Object.entries(schema.columns).forEach(([col, def]) => {
      const input = el.crudForm.querySelector(`[data-col="${col}"]`);
      if (!input) return;
      if (state.mode === 'insert' && def.default !== undefined && !state.testInvalid) {
        input.value = def.default;
      } else {
        input.value = '';
      }
    });
    state.selectedPk = {};
    state.hasLoadedRecordForUpdate = false;
    state.userTouchedRemainingQty = false;
    if (el.pkPickerSelect) el.pkPickerSelect.value = '';
    runPreValidation();
    updateSqlPreview();
  }

  function hideStatusPanels() {
    el.dbSuccessPanel.classList.add('hidden');
    el.dbErrorPanel.classList.add('hidden');
  }

  function showSuccess(title, detail) {
    el.dbErrorPanel.classList.add('hidden');
    el.dbSuccessTitle.textContent = title;
    el.dbSuccessDetail.textContent = detail;
    el.dbSuccessPanel.classList.remove('hidden');
  }

  function showError(rawErr, explanation) {
    el.dbSuccessPanel.classList.add('hidden');
    el.dbRawError.textContent = rawErr || 'Unknown database error';
    el.dbErrorExplanation.textContent = explanation || 'Inspect the raw MySQLi error above.';
    el.dbErrorPanel.classList.remove('hidden');
  }

  // ==================== UPDATE / DELETE PK PICKER ====================
  function renderPkPicker() {
    const showPicker = state.mode === 'update' || state.mode === 'delete';
    el.pkPickerBar.classList.toggle('hidden', !showPicker);
    if (!showPicker) return;

    const schema = state.tables[state.currentTable];
    if (!schema) return;

    if (state.mode === 'update') {
      el.pkPickerTitle.textContent = `Select Existing ${state.currentTable} Record to Update (Auto-loads all values)`;
      el.pkPickerHint.textContent = 'Untouched fields keep their existing database values';
    } else {
      el.pkPickerTitle.textContent = `Select Existing ${state.currentTable} Record to Delete`;
      el.pkPickerHint.textContent = 'Review loaded fields before clicking Execute DELETE';
    }

    const cols = Object.keys(schema.columns);
    const nonPkCols = cols.filter((c) => !schema.pk.includes(c)).slice(0, 2);

    const opts = [
      `<option value="">— Choose a record (${state.rows.length} available) —</option>`,
      ...state.rows.map((r) => {
        const key = getRowPkKey(r);
        const pkLabel = schema.pk.map((p) => r[p]).join(' | ');
        const summary = nonPkCols.map((c) => r[c]).filter((v) => v !== null && v !== '').join(' · ');
        const label = summary ? `${pkLabel} — ${summary}` : pkLabel;
        return `<option value="${escHtml(key)}">${escHtml(label)}</option>`;
      }),
    ].join('');

    const prevKey = schema.pk.every((p) => state.selectedPk[p])
      ? schema.pk.map((p) => String(state.selectedPk[p])).join('||')
      : '';
    el.pkPickerSelect.innerHTML = opts;
    if (prevKey) {
      el.pkPickerSelect.value = prevKey;
    }
  }

  // ==================== BATCH AUTO-FILL ASSISTANT (ALL 7 APPLICABLE TABLES) ====================
  const BATCH_CONFIGS = {
    PURCHASE_REQUISITION_LINE: {
      type: 'pr',
      parentCol: 'pr_id',
      endpoint: 'pr_auto_lines',
      badge: 'AUTO-FILL SHORTAGES (UR 4.1 / 4.3)',
      title: 'Auto-Calculate Required Materials (SO Active BOM Shortage or Safety-Stock Reorder)',
      subtitle: 'If linked to an SO, calculates BOM demand minus current stock. If standalone, fetches materials below reorder_level.',
      btnText: 'Insert All Selected PR Lines',
      selectPlaceholder: '— Select Purchase Requisition (PR) —',
      syncOption: null,
    },
    MATERIAL_REQUISITION_LINE: {
      type: 'mrf',
      parentCol: 'mrf_id',
      endpoint: 'mrf_bom_lines',
      badge: 'AUTO-FILL FROM ACTIVE BOM (BR 4.4)',
      title: 'Auto-Fetch Required Materials from MO → Product → Active BOM',
      subtitle: 'Select an MRF to automatically load all raw materials & planned quantities from the product\'s active BOM.',
      btnText: 'Insert All Selected MRF Lines',
      selectPlaceholder: '— Select Material Requisition (MRF) —',
      syncOption: null,
    },
    PURCHASE_ORDER_LINE: {
      type: 'po',
      parentCol: 'po_id',
      endpoint: 'po_pr_lines',
      badge: 'AUTO-FILL FROM PR LINES (BR 5.1)',
      title: 'Auto-Fetch PO Lines from Linked Purchase Requisition (PR)',
      subtitle: 'Copies all PR lines with standard unit costs & auto-calculated totals. Modify any line or add new items.',
      btnText: 'Insert All Selected PO Lines',
      selectPlaceholder: '— Select Purchase Order (PO) —',
      syncOption: { kind: 'po_total', label: 'Auto-update PURCHASE_ORDER.total_cost' },
    },
    GOODS_RECEIPT_NOTE_LINE: {
      type: 'grn',
      parentCol: 'grn_id',
      endpoint: 'grn_iqc_lines',
      badge: 'AUTO-FILL IQC-PASSED LINES (BR 6.1)',
      title: 'Auto-Fetch IQC-Passed PO Lines Ready for Warehouse Receipt',
      subtitle: 'Automatically pulls PASS / CONDITIONAL_PASS IQC lines (excluding REJECT and already-received IQC records).',
      btnText: 'Insert All Selected GRN Lines',
      selectPlaceholder: '— Select Goods Receipt Note (GRN) —',
      syncOption: null,
    },
    MATERIAL_OUTBOUND_DETAIL: {
      type: 'rmout',
      parentCol: 'rm_out_id',
      endpoint: 'rmout_fifo_lines',
      badge: 'STRICT FIFO AUTO-ALLOCATOR (BR 6.3)',
      title: 'Auto-Allocate Oldest FIFO Raw Material Lots (inbound_date ASC)',
      subtitle: 'Reads required materials from the linked MRF, AMR, or EMR and splits quantities across the oldest available INVENTORY lots.',
      btnText: 'Insert All FIFO Outbound Lines',
      selectPlaceholder: '— Select Raw Material Outbound (RMOUT) —',
      syncOption: { kind: 'deduct_inv', label: 'Auto-deduct INVENTORY.remaining_quantity (FIFO)' },
    },
    DELIVERY_ORDER_LINE: {
      type: 'do',
      parentCol: 'do_id',
      endpoint: 'do_fifo_lines',
      badge: 'FIFO FINISHED GOODS ALLOCATOR (BR 7.1)',
      title: 'Auto-Allocate Oldest FIFO Finished Goods Lots for Sales Order',
      subtitle: 'Reads ordered products from the linked SO and allocates oldest available FINISHED_GOODS lots in INVENTORY.',
      btnText: 'Insert All Selected DO Lines',
      selectPlaceholder: '— Select Delivery Order (DO) —',
      syncOption: null,
    },
    FINISHED_GOODS_OUTBOUND_DETAIL: {
      type: 'fgout',
      parentCol: 'fg_out_id',
      endpoint: 'fgout_do_lines',
      badge: '1:1 COPY FROM DELIVERY ORDER (BR 7.1)',
      title: 'Auto-Fetch Allocated Lots from Linked Delivery Order Lines',
      subtitle: 'Copies all FINISHED_GOODS lots allocated on the linked Delivery Order directly into Finished Goods Outbound.',
      btnText: 'Insert All FGOUT Lines',
      selectPlaceholder: '— Select Finished Goods Outbound (FGOUT) —',
      syncOption: { kind: 'deduct_inv', label: 'Auto-deduct INVENTORY.remaining_quantity (FIFO)' },
    },
  };

  function renderBatchAssistantVisibility() {
    const cfg = state.mode === 'insert' ? BATCH_CONFIGS[state.currentTable] : null;
    if (!cfg) {
      state.batchType = null;
      state.batchRows = [];
      el.batchAssistantPanel.classList.add('hidden');
      return;
    }

    state.batchType = cfg.type;
    el.batchAssistantPanel.classList.remove('hidden');
    el.batchMetaBanner.classList.add('hidden');
    el.batchTableWrap.classList.add('hidden');
    el.batchFooterBar.classList.add('hidden');
    state.batchRows = [];

    el.batchBadge.textContent = cfg.badge;
    el.batchTitle.textContent = cfg.title;
    el.batchSubtitle.textContent = cfg.subtitle;
    el.btnBatchExecute.textContent = cfg.btnText;

    if (cfg.syncOption) {
      el.batchSyncTotalWrap.classList.remove('hidden');
      el.batchSyncLabel.textContent = cfg.syncOption.label;
      el.batchSyncTotalChk.checked = true;
    } else {
      el.batchSyncTotalWrap.classList.add('hidden');
    }

    const parentOpts = state.fkOptions[cfg.parentCol] || [];
    el.batchParentSelect.innerHTML = `<option value="">${escHtml(cfg.selectPlaceholder)}</option>`
      + parentOpts.map((o) => `<option value="${escHtml(o.value)}">${escHtml(o.label)}</option>`).join('');
  }

  async function fetchBatchLines() {
    const cfg = BATCH_CONFIGS[state.currentTable];
    if (!cfg) return;
    const parentId = el.batchParentSelect.value;
    if (!parentId) {
      showError('Please select a parent document first.', 'Choose a record from the Auto-Fill Assistant dropdown.');
      return;
    }
    hideStatusPanels();
    state.batchParentId = parentId;

    const formFkInput = el.crudForm.querySelector(`[data-col="${cfg.parentCol}"]`);
    if (formFkInput) formFkInput.value = parentId;

    const res = await fetch(`api.php?action=${encodeURIComponent(cfg.endpoint)}&${encodeURIComponent(cfg.parentCol)}=${encodeURIComponent(parentId)}`);
    const json = await res.json();
    if (!json.ok) {
      showError(json.raw_error, 'Could not auto-fetch lines for this document.');
      return;
    }

    const h = json.header || {};
    const shortages = json.shortages || [];
    const shortageHtml = shortages.length
      ? `<div class="mt-1 text-rose-700 font-semibold">⚠ Stock Shortages: ${escHtml(shortages.join(' · '))}</div>`
      : '';

    if (cfg.type === 'pr') {
      el.batchMetaBanner.innerHTML = h.mode === 'SO_BOM_SHORTAGE'
        ? `<span class="font-semibold text-blue-800">Mode:</span> Order-Driven BOM Shortage (<span class="font-mono">${escHtml(h.so_id)}</span>) · Items with shortage > 0 are pre-checked.`
        : `<span class="font-semibold text-blue-800">Mode:</span> Standalone Safety-Stock Replenishment (Materials at or below <span class="font-mono">reorder_level</span>).`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: l.checked !== false,
        pr_id: parentId,
        line_no: l.line_no,
        material_id: l.material_id,
        quantity_requested: l.quantity_requested,
        note: l.note,
      }));
    } else if (cfg.type === 'mrf') {
      el.batchMetaBanner.innerHTML = `
        <span class="font-semibold text-blue-800">MO:</span> <span class="font-mono">${escHtml(h.mo_id)}</span> ·
        <span class="font-semibold text-blue-800">Product:</span> ${escHtml(h.product_name)} (<span class="font-mono">${escHtml(h.product_id)}</span>) ·
        <span class="font-semibold text-blue-800">Planned Qty:</span> <span class="font-mono font-bold">${escHtml(h.planned_quantity)}</span> ·
        <span class="font-semibold text-blue-800">Active BOM:</span> <span class="font-mono">${escHtml(h.resolved_bom_id)} (${escHtml(h.revision_no || '')})</span>`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: true,
        mrf_id: parentId,
        line_no: l.line_no,
        material_id: l.material_id,
        quantity_requested: l.quantity_requested,
        note: `${l.quantity_required_per_unit}/unit + ${l.scrap_allowance_pct}% scrap`,
      }));
    } else if (cfg.type === 'po') {
      el.batchMetaBanner.innerHTML = `
        <span class="font-semibold text-blue-800">PO:</span> <span class="font-mono">${escHtml(h.po_id)}</span> ·
        <span class="font-semibold text-blue-800">Linked PR:</span> <span class="font-mono">${escHtml(h.pr_id)}</span> [${escHtml(h.pr_status)}] ·
        <span class="font-semibold text-blue-800">Supplier:</span> ${escHtml(h.supplier_name)}`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: true,
        po_id: parentId,
        line_no: l.line_no,
        material_id: l.material_id,
        quantity_ordered: l.quantity_ordered,
        unit_purchase_cost: l.unit_purchase_cost,
        line_total: l.line_total,
      }));
    } else if (cfg.type === 'grn') {
      el.batchMetaBanner.innerHTML = `
        <span class="font-semibold text-blue-800">GRN:</span> <span class="font-mono">${escHtml(h.grn_id)}</span> ·
        <span class="font-semibold text-blue-800">PO:</span> <span class="font-mono">${escHtml(h.po_id)}</span> ·
        <span class="font-semibold text-blue-800">Supplier:</span> ${escHtml(h.supplier_name)} · Only IQC PASS/CONDITIONAL_PASS lines shown.`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: true,
        grn_id: parentId,
        line_no: l.line_no,
        material_id: l.material_id,
        iqc_id: l.iqc_id,
        quantity_received: l.quantity_received,
        quantity_rejected: l.quantity_rejected,
        note: l.note,
      }));
    } else if (cfg.type === 'rmout') {
      const srcDoc = h.mrf_id || h.amr_id || h.emr_id || '';
      el.batchMetaBanner.innerHTML = `
        <span class="font-semibold text-blue-800">RMOUT:</span> <span class="font-mono">${escHtml(h.rm_out_id)}</span> ·
        <span class="font-semibold text-blue-800">Source:</span> ${escHtml(h.source_type)} (<span class="font-mono">${escHtml(srcDoc)}</span>) ·
        Allocated strictly in FIFO order (<span class="font-mono">inbound_date ASC</span>).${shortageHtml}`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: true,
        rm_out_id: parentId,
        inventory_id: l.inventory_id,
        quantity_issued: l.quantity_issued,
        note: `${l.material_id} · ${l.note}`,
      }));
    } else if (cfg.type === 'do') {
      el.batchMetaBanner.innerHTML = `
        <span class="font-semibold text-blue-800">DO:</span> <span class="font-mono">${escHtml(h.do_id)}</span> ·
        <span class="font-semibold text-blue-800">SO:</span> <span class="font-mono">${escHtml(h.so_id)}</span> (${escHtml(h.company_name)}) ·
        Allocated oldest FIFO Finished Goods lots.${shortageHtml}`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: true,
        do_id: parentId,
        line_no: l.line_no,
        inventory_id: l.inventory_id,
        quantity_shipped: l.quantity_shipped,
        note: l.note,
      }));
    } else if (cfg.type === 'fgout') {
      el.batchMetaBanner.innerHTML = `
        <span class="font-semibold text-blue-800">FGOUT:</span> <span class="font-mono">${escHtml(h.fg_out_id)}</span> ·
        <span class="font-semibold text-blue-800">Linked DO:</span> <span class="font-mono">${escHtml(h.do_id)}</span> (Packing List: <span class="font-mono">${escHtml(h.packing_list_no)}</span>)`;
      state.batchRows = (json.lines || []).map((l) => ({
        checked: true,
        fg_out_id: parentId,
        inventory_id: l.inventory_id,
        quantity_issued: l.quantity_issued,
        note: `${l.product_id || ''} · ${l.note}`,
      }));
    }

    el.batchMetaBanner.classList.remove('hidden');
    if (!state.batchRows.length) {
      el.batchMetaBanner.innerHTML += `<div class="mt-1 text-amber-700 font-medium">No eligible lines found automatically. You can still click "+ Add New Item" to add lines manually.</div>`;
    }
    renderBatchTable();
  }

  function addCustomBatchRow() {
    const cfg = BATCH_CONFIGS[state.currentTable];
    if (!cfg) return;
    const parentId = el.batchParentSelect.value || state.batchParentId;
    if (!parentId) {
      showError('Select a parent document first.', 'Choose a parent record before adding a custom line item.');
      return;
    }
    state.batchParentId = parentId;
    const maxLine = state.batchRows.reduce((m, r) => Math.max(m, Number(r.line_no) || 0), 0);
    const firstMat = (state.fkOptions.material_id || [])[0]?.value || '';
    const firstInv = (state.fkOptions.inventory_id || [])[0]?.value || '';
    const firstIqc = (state.fkOptions.iqc_id || [])[0]?.value || '';
    const defaultCost = state.lookups.material_costs?.[firstMat] ?? 0;

    if (cfg.type === 'pr') {
      state.batchRows.push({ checked: true, pr_id: parentId, line_no: maxLine + 1, material_id: firstMat, quantity_requested: 1, note: 'Custom item' });
    } else if (cfg.type === 'mrf') {
      state.batchRows.push({ checked: true, mrf_id: parentId, line_no: maxLine + 1, material_id: firstMat, quantity_requested: 1, note: 'Custom item' });
    } else if (cfg.type === 'po') {
      state.batchRows.push({ checked: true, po_id: parentId, line_no: maxLine + 1, material_id: firstMat, quantity_ordered: 1, unit_purchase_cost: defaultCost, line_total: Number(defaultCost.toFixed(2)) });
    } else if (cfg.type === 'grn') {
      state.batchRows.push({ checked: true, grn_id: parentId, line_no: maxLine + 1, material_id: firstMat, iqc_id: firstIqc, quantity_received: 1, quantity_rejected: 0, note: 'Manual line' });
    } else if (cfg.type === 'rmout') {
      state.batchRows.push({ checked: true, rm_out_id: parentId, inventory_id: firstInv, quantity_issued: 1, note: 'Manual lot' });
    } else if (cfg.type === 'do') {
      state.batchRows.push({ checked: true, do_id: parentId, line_no: maxLine + 1, inventory_id: firstInv, quantity_shipped: 1, note: 'Manual lot' });
    } else if (cfg.type === 'fgout') {
      state.batchRows.push({ checked: true, fg_out_id: parentId, inventory_id: firstInv, quantity_issued: 1, note: 'Manual lot' });
    }
    renderBatchTable();
  }

  function renderBatchTable() {
    if (!state.batchRows.length) {
      el.batchTableWrap.classList.add('hidden');
      el.batchFooterBar.classList.add('hidden');
      updateSqlPreview();
      return;
    }

    const makeFkSelect = (fkCol, selectedVal, idx) => {
      const opts = state.fkOptions[fkCol] || [];
      return `
        <select data-batch-idx="${idx}" data-batch-field="${fkCol}" class="w-full min-w-[180px] px-2 py-1 rounded-lg border border-slate-200 text-xs bg-white">
          ${opts.map((o) => `<option value="${escHtml(o.value)}" ${o.value === selectedVal ? 'selected' : ''}>${escHtml(o.label)}</option>`).join('')}
        </select>
      `;
    };

    const selectedCount = state.batchRows.filter((r) => r.checked).length;

    if (state.batchType === 'pr' || state.batchType === 'mrf') {
      el.batchTableHead.innerHTML = `
        <tr>
          <th class="px-2.5 py-2 text-center">Use</th>
          <th class="px-2.5 py-2 text-left">Line #</th>
          <th class="px-2.5 py-2 text-left">Raw Material</th>
          <th class="px-2.5 py-2 text-left">Calculation Basis</th>
          <th class="px-2.5 py-2 text-left">Qty Requested</th>
          <th class="px-2.5 py-2"></th>
        </tr>`;
      el.batchTableBody.innerHTML = state.batchRows.map((r, idx) => `
        <tr class="${r.checked ? '' : 'opacity-45 bg-slate-50'}">
          <td class="px-2.5 py-2 text-center"><input type="checkbox" data-batch-idx="${idx}" data-batch-field="checked" ${r.checked ? 'checked' : ''} class="rounded text-blue-600" /></td>
          <td class="px-2.5 py-2"><input type="number" min="1" data-batch-idx="${idx}" data-batch-field="line_no" value="${escHtml(r.line_no)}" class="w-14 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2">${makeFkSelect('material_id', r.material_id, idx)}</td>
          <td class="px-2.5 py-2 text-[11px] text-slate-500 whitespace-nowrap">${escHtml(r.note || '')}</td>
          <td class="px-2.5 py-2"><input type="number" step="0.01" min="0.01" data-batch-idx="${idx}" data-batch-field="quantity_requested" value="${escHtml(r.quantity_requested)}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2 py-2 text-right"><button type="button" data-batch-del="${idx}" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-1">✕</button></td>
        </tr>`).join('');
      el.batchGrandTotal.textContent = `${selectedCount} material line(s) ready to insert`;
    } else if (state.batchType === 'po') {
      el.batchTableHead.innerHTML = `
        <tr>
          <th class="px-2.5 py-2 text-center">Use</th>
          <th class="px-2.5 py-2 text-left">Line #</th>
          <th class="px-2.5 py-2 text-left">Raw Material</th>
          <th class="px-2.5 py-2 text-left">Qty Ordered</th>
          <th class="px-2.5 py-2 text-left">Unit Cost (RM)</th>
          <th class="px-2.5 py-2 text-left">Line Total (Auto)</th>
          <th class="px-2.5 py-2"></th>
        </tr>`;
      el.batchTableBody.innerHTML = state.batchRows.map((r, idx) => `
        <tr class="${r.checked ? '' : 'opacity-45 bg-slate-50'}">
          <td class="px-2.5 py-2 text-center"><input type="checkbox" data-batch-idx="${idx}" data-batch-field="checked" ${r.checked ? 'checked' : ''} class="rounded text-blue-600" /></td>
          <td class="px-2.5 py-2"><input type="number" min="1" data-batch-idx="${idx}" data-batch-field="line_no" value="${escHtml(r.line_no)}" class="w-14 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2">${makeFkSelect('material_id', r.material_id, idx)}</td>
          <td class="px-2.5 py-2"><input type="number" step="0.01" min="0.01" data-batch-idx="${idx}" data-batch-field="quantity_ordered" value="${escHtml(r.quantity_ordered)}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2"><input type="number" step="0.01" min="0" data-batch-idx="${idx}" data-batch-field="unit_purchase_cost" value="${escHtml(r.unit_purchase_cost)}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2"><input type="number" step="0.01" data-batch-idx="${idx}" data-batch-field="line_total" value="${escHtml(Number(r.line_total || 0).toFixed(2))}" class="w-28 px-2 py-1 rounded-lg border border-emerald-200 bg-emerald-50/50 font-mono text-xs font-semibold text-emerald-800" /></td>
          <td class="px-2 py-2 text-right"><button type="button" data-batch-del="${idx}" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-1">✕</button></td>
        </tr>`).join('');
      const grand = state.batchRows.filter((r) => r.checked).reduce((s, r) => s + (parseFloat(r.line_total) || 0), 0);
      el.batchGrandTotal.textContent = `PO Lines Total: RM ${grand.toFixed(2)}`;
    } else if (state.batchType === 'grn') {
      el.batchTableHead.innerHTML = `
        <tr>
          <th class="px-2.5 py-2 text-center">Use</th>
          <th class="px-2.5 py-2 text-left">Line #</th>
          <th class="px-2.5 py-2 text-left">Material</th>
          <th class="px-2.5 py-2 text-left">IQC Ref</th>
          <th class="px-2.5 py-2 text-left">Qty Received</th>
          <th class="px-2.5 py-2 text-left">Qty Rejected</th>
          <th class="px-2.5 py-2"></th>
        </tr>`;
      el.batchTableBody.innerHTML = state.batchRows.map((r, idx) => `
        <tr class="${r.checked ? '' : 'opacity-45 bg-slate-50'}">
          <td class="px-2.5 py-2 text-center"><input type="checkbox" data-batch-idx="${idx}" data-batch-field="checked" ${r.checked ? 'checked' : ''} class="rounded text-blue-600" /></td>
          <td class="px-2.5 py-2"><input type="number" min="1" data-batch-idx="${idx}" data-batch-field="line_no" value="${escHtml(r.line_no)}" class="w-14 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2">${makeFkSelect('material_id', r.material_id, idx)}</td>
          <td class="px-2.5 py-2">${makeFkSelect('iqc_id', r.iqc_id, idx)}</td>
          <td class="px-2.5 py-2"><input type="number" step="0.01" min="0.01" data-batch-idx="${idx}" data-batch-field="quantity_received" value="${escHtml(r.quantity_received)}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2"><input type="number" step="0.01" min="0" data-batch-idx="${idx}" data-batch-field="quantity_rejected" value="${escHtml(r.quantity_rejected)}" class="w-20 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2 py-2 text-right"><button type="button" data-batch-del="${idx}" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-1">✕</button></td>
        </tr>`).join('');
      el.batchGrandTotal.textContent = `${selectedCount} IQC-passed GRN line(s) ready`;
    } else if (state.batchType === 'rmout' || state.batchType === 'fgout') {
      const step = state.batchType === 'fgout' ? '1' : '0.01';
      el.batchTableHead.innerHTML = `
        <tr>
          <th class="px-2.5 py-2 text-center">Use</th>
          <th class="px-2.5 py-2 text-left">FIFO Inventory Lot</th>
          <th class="px-2.5 py-2 text-left">Allocation Note</th>
          <th class="px-2.5 py-2 text-left">Qty Issued</th>
          <th class="px-2.5 py-2"></th>
        </tr>`;
      el.batchTableBody.innerHTML = state.batchRows.map((r, idx) => `
        <tr class="${r.checked ? '' : 'opacity-45 bg-slate-50'}">
          <td class="px-2.5 py-2 text-center"><input type="checkbox" data-batch-idx="${idx}" data-batch-field="checked" ${r.checked ? 'checked' : ''} class="rounded text-blue-600" /></td>
          <td class="px-2.5 py-2">${makeFkSelect('inventory_id', r.inventory_id, idx)}</td>
          <td class="px-2.5 py-2 text-[11px] text-slate-500 whitespace-nowrap">${escHtml(r.note || '')}</td>
          <td class="px-2.5 py-2"><input type="number" step="${step}" min="${step}" data-batch-idx="${idx}" data-batch-field="quantity_issued" value="${escHtml(r.quantity_issued)}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2 py-2 text-right"><button type="button" data-batch-del="${idx}" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-1">✕</button></td>
        </tr>`).join('');
      el.batchGrandTotal.textContent = `${selectedCount} FIFO lot deduction(s) ready`;
    } else if (state.batchType === 'do') {
      el.batchTableHead.innerHTML = `
        <tr>
          <th class="px-2.5 py-2 text-center">Use</th>
          <th class="px-2.5 py-2 text-left">Line #</th>
          <th class="px-2.5 py-2 text-left">FIFO Finished Goods Lot</th>
          <th class="px-2.5 py-2 text-left">Allocation Note</th>
          <th class="px-2.5 py-2 text-left">Qty Shipped</th>
          <th class="px-2.5 py-2"></th>
        </tr>`;
      el.batchTableBody.innerHTML = state.batchRows.map((r, idx) => `
        <tr class="${r.checked ? '' : 'opacity-45 bg-slate-50'}">
          <td class="px-2.5 py-2 text-center"><input type="checkbox" data-batch-idx="${idx}" data-batch-field="checked" ${r.checked ? 'checked' : ''} class="rounded text-blue-600" /></td>
          <td class="px-2.5 py-2"><input type="number" min="1" data-batch-idx="${idx}" data-batch-field="line_no" value="${escHtml(r.line_no)}" class="w-14 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2.5 py-2">${makeFkSelect('inventory_id', r.inventory_id, idx)}</td>
          <td class="px-2.5 py-2 text-[11px] text-slate-500 whitespace-nowrap">${escHtml(r.note || '')}</td>
          <td class="px-2.5 py-2"><input type="number" step="1" min="1" data-batch-idx="${idx}" data-batch-field="quantity_shipped" value="${escHtml(r.quantity_shipped)}" class="w-24 px-2 py-1 rounded-lg border border-slate-200 font-mono text-xs" /></td>
          <td class="px-2 py-2 text-right"><button type="button" data-batch-del="${idx}" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-1">✕</button></td>
        </tr>`).join('');
      el.batchGrandTotal.textContent = `${selectedCount} Delivery Order line(s) ready`;
    }

    el.batchTableWrap.classList.remove('hidden');
    el.batchFooterBar.classList.remove('hidden');

    el.batchTableBody.querySelectorAll('[data-batch-field]').forEach((inp) => {
      const handler = () => {
        const idx = Number(inp.dataset.batchIdx);
        const field = inp.dataset.batchField;
        const row = state.batchRows[idx];
        if (!row) return;

        if (field === 'checked') {
          row.checked = inp.checked;
          renderBatchTable();
          return;
        }
        row[field] = inp.value;

        if (state.batchType === 'po') {
          if (field === 'material_id') {
            const cost = state.lookups.material_costs?.[inp.value];
            if (cost !== undefined) {
              row.unit_purchase_cost = cost;
              row.line_total = Number(((parseFloat(row.quantity_ordered) || 0) * cost).toFixed(2));
              renderBatchTable();
              return;
            }
          }
          if (field === 'quantity_ordered' || field === 'unit_purchase_cost') {
            const q = parseFloat(row.quantity_ordered) || 0;
            const u = parseFloat(row.unit_purchase_cost) || 0;
            row.line_total = Number((q * u).toFixed(2));
            const totalInput = el.batchTableBody.querySelector(`[data-batch-idx="${idx}"][data-batch-field="line_total"]`);
            if (totalInput) totalInput.value = row.line_total.toFixed(2);
            const grand = state.batchRows.filter((x) => x.checked).reduce((s, x) => s + (parseFloat(x.line_total) || 0), 0);
            el.batchGrandTotal.textContent = `PO Lines Total: RM ${grand.toFixed(2)}`;
          }
        }
        updateSqlPreview();
      };
      inp.addEventListener('input', handler);
      inp.addEventListener('change', handler);
    });

    el.batchTableBody.querySelectorAll('[data-batch-del]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.batchRows.splice(Number(btn.dataset.batchDel), 1);
        renderBatchTable();
      });
    });

    updateSqlPreview();
  }

  async function executeBatchInsert() {
    hideStatusPanels();
    const cfg = BATCH_CONFIGS[state.currentTable];
    const selected = state.batchRows.filter((r) => r.checked);
    if (!cfg || !selected.length) {
      showError('No rows selected for batch insert.', 'Check at least one line item in the Auto-Fill table.');
      return;
    }

    const schema = state.tables[state.currentTable];
    const cols = Object.keys(schema.columns);
    const payloadRows = selected.map((r) => {
      const obj = {};
      cols.forEach((c) => { obj[c] = r[c]; });
      return obj;
    });

    const syncParentTotal = cfg.syncOption?.kind === 'po_total' && el.batchSyncTotalChk.checked;
    const deductInventory = cfg.syncOption?.kind === 'deduct_inv' && el.batchSyncTotalChk.checked;

    el.btnBatchExecute.disabled = true;
    el.btnBatchExecute.classList.add('opacity-70');

    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'batch_insert',
          table: state.currentTable,
          rows: payloadRows,
          sync_parent_total: syncParentTotal,
          deduct_inventory: deductInventory,
        }),
      });
      const json = await res.json();
      if (!json.ok) {
        showError(json.raw_error, json.explanation);
        return;
      }
      if (json.executed_sql && state.sqlDialect === 'mysql') el.sqlPreview.textContent = json.executed_sql;
      else updateSqlPreview();
      if (json.counts) state.counts = json.counts;
      if (json.fk_options) state.fkOptions = json.fk_options;
      state.rows = json.rows || [];
      state.batchRows = [];
      renderBatchTable();
      renderTableTabs();
      renderDataGrid();
      const extraNote = syncParentTotal
        ? ' and PURCHASE_ORDER.total_cost synced automatically'
        : (deductInventory ? ' and INVENTORY.remaining_quantity deducted in FIFO order' : '');
      showSuccess('Batch INSERT Succeeded', `${json.affected_rows} line(s) inserted into ${state.currentTable}${extraNote}.`);
    } catch (err) {
      showError(String(err), 'Network error during batch insert.');
    } finally {
      el.btnBatchExecute.disabled = false;
      el.btnBatchExecute.classList.remove('opacity-70');
    }
  }

  // ==================== UNIVERSAL AUTO-CALCULATION ENGINE ====================
  function applyAutoCalculations(changedCol) {
    if (state.mode === 'search' || state.mode === 'delete') return;
    const tbl = state.currentTable;
    const getEl = (c) => el.crudForm.querySelector(`[data-col="${c}"]`);

    // 1. SALES_ORDER_LINE: product -> unit_selling_price; qty * unit_selling_price -> subtotal
    if (tbl === 'SALES_ORDER_LINE') {
      if (changedCol === 'product_id') {
        const prodId = getEl('product_id')?.value;
        const price = state.lookups.product_prices?.[prodId];
        if (price !== undefined && getEl('unit_selling_price')) {
          getEl('unit_selling_price').value = Number(price).toFixed(2);
        }
      }
      if (changedCol === 'product_id' || changedCol === 'quantity_ordered' || changedCol === 'unit_selling_price') {
        const q = parseFloat(getEl('quantity_ordered')?.value);
        const p = parseFloat(getEl('unit_selling_price')?.value);
        if (!Number.isNaN(q) && !Number.isNaN(p) && getEl('subtotal')) {
          getEl('subtotal').value = (q * p).toFixed(2);
        }
      }
    }

    // 2. PURCHASE_ORDER_LINE: material -> unit_purchase_cost; qty * unit_purchase_cost -> line_total
    if (tbl === 'PURCHASE_ORDER_LINE') {
      if (changedCol === 'material_id') {
        const matId = getEl('material_id')?.value;
        const cost = state.lookups.material_costs?.[matId];
        if (cost !== undefined && getEl('unit_purchase_cost')) {
          getEl('unit_purchase_cost').value = Number(cost).toFixed(2);
        }
      }
      if (changedCol === 'material_id' || changedCol === 'quantity_ordered' || changedCol === 'unit_purchase_cost') {
        const q = parseFloat(getEl('quantity_ordered')?.value);
        const c = parseFloat(getEl('unit_purchase_cost')?.value);
        if (!Number.isNaN(q) && !Number.isNaN(c) && getEl('line_total')) {
          getEl('line_total').value = (q * c).toFixed(2);
        }
      }
    }

    // 3. INVENTORY: initial_quantity -> remaining_quantity (in INSERT mode if user hasn't manually edited remaining_quantity)
    if (tbl === 'INVENTORY' && state.mode === 'insert') {
      if (changedCol === 'remaining_quantity') {
        state.userTouchedRemainingQty = true;
      } else if (changedCol === 'initial_quantity' && !state.userTouchedRemainingQty) {
        const initVal = getEl('initial_quantity')?.value;
        if (getEl('remaining_quantity')) {
          getEl('remaining_quantity').value = initVal;
        }
      }
    }

    // 4. ACCOUNTS_PAYABLE_VOUCHER: po_id -> invoice_amount from PURCHASE_ORDER.total_cost
    if (tbl === 'ACCOUNTS_PAYABLE_VOUCHER' && changedCol === 'po_id') {
      const poId = getEl('po_id')?.value;
      const tot = state.lookups.po_totals?.[poId];
      if (tot !== undefined && getEl('invoice_amount')) {
        getEl('invoice_amount').value = Number(tot).toFixed(2);
      }
    }

    // 5. ACCOUNTS_RECEIVABLE_INVOICE: so_id -> total_billed from SALES_ORDER.total_amount
    if (tbl === 'ACCOUNTS_RECEIVABLE_INVOICE' && changedCol === 'so_id') {
      const soId = getEl('so_id')?.value;
      const tot = state.lookups.so_totals?.[soId];
      if (tot !== undefined && getEl('total_billed')) {
        getEl('total_billed').value = Number(tot).toFixed(2);
      }
    }

    // 6. If user types a matching PK directly while in UPDATE/DELETE mode, auto-load that record!
    if (state.mode === 'update' || state.mode === 'delete') {
      const schema = state.tables[tbl];
      if (schema && schema.pk.includes(changedCol)) {
        const vals = getFormValues();
        if (schema.pk.every((p) => vals[p] !== '')) {
          const match = state.rows.find((r) => schema.pk.every((p) => String(r[p]) === vals[p]));
          if (match) {
            setFormValues(match);
          }
        }
      }
    }
  }

  function updateNavHighlight() {
    document.querySelectorAll('.dept-nav-btn').forEach((btn) => {
      const isAct = btn.dataset.deptNav === state.currentDept;
      btn.className = `dept-nav-btn shrink-0 px-3 py-1.5 rounded-lg text-xs font-medium transition ${
        isAct ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
      }`;
    });
  }

  function renderDepartmentContext() {
    const dept = state.departments[state.currentDept];
    if (!dept) return;
    el.deptBadge.textContent = dept.name.slice(0, 3).toUpperCase();
    el.deptFullName.textContent = dept.full_name;
    el.deptRole.textContent = dept.role;

    el.urList.innerHTML = dept.urs.map((u) => `
      <div class="flex items-start gap-2.5">
        <span class="shrink-0 mt-0.5 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80">${escHtml(u.code)}</span>
        <div class="text-xs sm:text-[13px] leading-relaxed text-slate-700">
          <span class="font-semibold text-slate-900">${escHtml(u.type)}:</span> ${escHtml(u.text)}
        </div>
      </div>
    `).join('');

    renderTableTabs();
  }

  function renderTableTabs() {
    const dept = state.departments[state.currentDept];
    if (!dept) return;
    const quickAccess = dept.quick_access || [];

    el.tableTabs.innerHTML = dept.tables.map((tbl) => {
      const isActive = tbl === state.currentTable;
      const cnt = state.counts[tbl] ?? 0;
      const isQuick = quickAccess.includes(tbl);
      return `
        <button type="button" data-table-tab="${escHtml(tbl)}"
          class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-medium border transition ${
            isActive
              ? 'bg-blue-600 text-white border-blue-600 shadow-sm'
              : 'bg-white text-slate-700 border-slate-200 hover:border-blue-300 hover:text-blue-700'
          }">
          <span class="font-mono">${escHtml(tbl)}</span>
          ${isQuick ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-semibold ${isActive ? 'bg-blue-500 text-white' : 'bg-amber-50 text-amber-700 border border-amber-200'}">Quick View</span>` : ''}
          <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold ${isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'}">${cnt}</span>
        </button>
      `;
    }).join('');

    el.tableTabs.querySelectorAll('[data-table-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        selectTable(btn.dataset.tableTab);
      });
    });
  }

  function renderActiveBanner() {
    const schema = state.tables[state.currentTable];
    if (!schema) return;
    el.activeTableName.textContent = state.currentTable;
    el.activeTableLabel.textContent = schema.label;
    el.activeTableBR.textContent = schema.br || '';
    el.gridTableName.textContent = state.currentTable;
  }

  function renderForm() {
    const schema = state.tables[state.currentTable];
    if (!schema) return;
    const prevVals = getFormValues();

    el.crudForm.innerHTML = Object.entries(schema.columns).map(([colName, def]) => {
      const badges = [];
      if (def.pk) badges.push('<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-700">PK</span>');
      if (def.fk) badges.push(`<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-700" title="References ${escHtml(def.fk.table)}.${escHtml(def.fk.column)}">FK</span>`);
      if (def.uk) badges.push('<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-violet-100 text-violet-700">UK</span>');
      if (def.uk_group) badges.push(`<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-violet-100 text-violet-700">${escHtml(def.uk_group)}</span>`);

      // Auto-calc indicator badges
      const isAutoCalc =
        (state.currentTable === 'SALES_ORDER_LINE' && colName === 'subtotal') ||
        (state.currentTable === 'PURCHASE_ORDER_LINE' && colName === 'line_total');
      if (isAutoCalc) {
        badges.push('<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700">AUTO</span>');
      }

      const nullBadge = def.nullable
        ? '<span class="text-[10px] font-medium text-slate-400">Optional (NULL)</span>'
        : '<span class="text-[10px] font-semibold text-rose-600">* NOT NULL</span>';

      const baseInputCls = `w-full px-3 py-2 rounded-xl border ${isAutoCalc ? 'border-emerald-200 bg-emerald-50/40 font-semibold text-emerald-900' : 'border-slate-200 bg-white text-slate-900'} text-xs font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/25 focus:border-blue-500 transition`;
      let controlHtml = '';

      if (!state.testInvalid && def.type === 'enum' && Array.isArray(def.values)) {
        const opts = [
          `<option value="">— ${def.nullable ? 'NULL / None' : 'Select value'} —</option>`,
          ...def.values.map((v) => `<option value="${escHtml(v)}">${escHtml(v)}</option>`),
        ].join('');
        controlHtml = `<select data-col="${escHtml(colName)}" class="${baseInputCls}">${opts}</select>`;
      } else if (!state.testInvalid && def.fk && Array.isArray(state.fkOptions[colName])) {
        const fkList = state.fkOptions[colName];
        const opts = [
          `<option value="">— ${def.nullable ? 'NULL (Optional)' : `Select ${def.fk.table}`} —</option>`,
          ...fkList.map((o) => `<option value="${escHtml(o.value)}">${escHtml(o.label)}</option>`),
        ].join('');
        controlHtml = `<select data-col="${escHtml(colName)}" class="${baseInputCls} font-sans">${opts}</select>`;
      } else if (def.type === 'date' && !state.testInvalid) {
        controlHtml = `<input type="date" data-col="${escHtml(colName)}" class="${baseInputCls}" />`;
      } else if (def.type === 'datetime' && !state.testInvalid) {
        controlHtml = `<input type="datetime-local" data-col="${escHtml(colName)}" class="${baseInputCls}" />`;
      } else if ((def.type === 'int' || def.type === 'decimal') && !state.testInvalid) {
        const step = def.step || (def.type === 'decimal' ? '0.01' : '1');
        controlHtml = `<input type="number" step="${step}" data-col="${escHtml(colName)}" placeholder="${escHtml(def.placeholder || '')}" class="${baseInputCls}" />`;
      } else {
        const ph = state.testInvalid
          ? `Free text (Test invalid ${def.type}${def.values ? ': ' + def.values.join('/') : ''})`
          : (def.placeholder || '');
        controlHtml = `<input type="text" data-col="${escHtml(colName)}" placeholder="${escHtml(ph)}" class="${baseInputCls}" />`;
      }

      // Auto-sum helper button on SALES_ORDER.total_amount and PURCHASE_ORDER.total_cost
      let extraBtn = '';
      if (state.currentTable === 'SALES_ORDER' && colName === 'total_amount') {
        extraBtn = `<button type="button" id="btnAutoSumSo" class="mt-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-900">↻ Auto-sum from SALES_ORDER_LINE</button>`;
      } else if (state.currentTable === 'PURCHASE_ORDER' && colName === 'total_cost') {
        extraBtn = `<button type="button" id="btnAutoSumPo" class="mt-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-900">↻ Auto-sum from PURCHASE_ORDER_LINE</button>`;
      }

      const hint = def.hint
        ? `<p class="text-[11px] text-slate-400 mt-1">${escHtml(def.hint)}</p>`
        : (def.fk ? `<p class="text-[11px] text-slate-400 mt-1">→ <span class="font-mono">${escHtml(def.fk.table)}.${escHtml(def.fk.column)}</span></p>` : '');

      return `
        <div class="space-y-1">
          <div class="flex items-center justify-between gap-1.5">
            <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-800 font-mono">
              <span>${escHtml(colName)}</span>
              ${badges.join('')}
            </label>
            ${nullBadge}
          </div>
          ${controlHtml}
          ${extraBtn}
          ${hint}
        </div>
      `;
    }).join('');

    Object.entries(schema.columns).forEach(([col, def]) => {
      const input = el.crudForm.querySelector(`[data-col="${col}"]`);
      if (!input) return;
      if (prevVals[col] !== undefined && prevVals[col] !== '') {
        input.value = prevVals[col];
      } else if (state.mode === 'insert' && def.default !== undefined && !state.testInvalid) {
        input.value = def.default;
      }
      input.addEventListener('input', () => onFormChanged(col));
      input.addEventListener('change', () => onFormChanged(col));
    });

    document.getElementById('btnAutoSumSo')?.addEventListener('click', () => {
      const soId = el.crudForm.querySelector('[data-col="so_id"]')?.value.trim();
      const sum = state.lookups.so_line_sums?.[soId] ?? 0;
      const inp = el.crudForm.querySelector('[data-col="total_amount"]');
      if (inp) { inp.value = Number(sum).toFixed(2); onFormChanged('total_amount'); }
    });

    document.getElementById('btnAutoSumPo')?.addEventListener('click', () => {
      const poId = el.crudForm.querySelector('[data-col="po_id"]')?.value.trim();
      const sum = state.lookups.po_line_sums?.[poId] ?? 0;
      const inp = el.crudForm.querySelector('[data-col="total_cost"]');
      if (inp) { inp.value = Number(sum).toFixed(2); onFormChanged('total_cost'); }
    });

    renderPkPicker();
    renderBatchAssistantVisibility();
    runPreValidation();
    updateSqlPreview();
  }

  function onFormChanged(changedCol) {
    applyAutoCalculations(changedCol);
    runPreValidation();
    updateSqlPreview();
  }

  function runPreValidation() {
    const schema = state.tables[state.currentTable];
    if (!schema) return;
    const vals = getFormValues();
    const warnings = [];

    if (state.mode === 'search') {
      renderWarnings([]);
      return;
    }

    if (state.mode === 'delete') {
      schema.pk.forEach((pk) => {
        if (!vals[pk]) warnings.push(`Select an existing record above (or enter Primary Key \`${pk}\`) to DELETE.`);
      });
      renderWarnings(warnings);
      return;
    }

    if (state.mode === 'update' && !state.hasLoadedRecordForUpdate && schema.pk.some((pk) => !vals[pk])) {
      warnings.push('Select an existing record from the Primary Key dropdown above to load its current values before updating.');
      renderWarnings(warnings);
      return;
    }

    Object.entries(schema.columns).forEach(([col, def]) => {
      const v = vals[col];
      if (!def.nullable && v === '') {
        warnings.push(`\`${col}\` is NOT NULL and currently empty.`);
        return;
      }
      if (v === '') return;

      if (def.type === 'int') {
        if (!/^-?\d+$/.test(v)) {
          warnings.push(`\`${col}\` expects an integer value.`);
        } else {
          const n = parseInt(v, 10);
          if (def.gt !== undefined && !(n > def.gt)) warnings.push(`\`${col}\` must be > ${def.gt}.`);
          if (def.min !== undefined && n < def.min) warnings.push(`\`${col}\` must be >= ${def.min}.`);
        }
      }
      if (def.type === 'decimal') {
        if (!/^-?\d+(\.\d+)?$/.test(v)) {
          warnings.push(`\`${col}\` expects a numeric value.`);
        } else {
          const n = parseFloat(v);
          if (def.gt !== undefined && !(n > def.gt)) warnings.push(`\`${col}\` must be > ${def.gt}.`);
          if (def.min !== undefined && n < def.min) warnings.push(`\`${col}\` must be >= ${def.min}.`);
        }
      }
      if (def.type === 'enum' && Array.isArray(def.values) && !def.values.includes(v)) {
        warnings.push(`\`${col}\` value '${v}' is not in allowed CHECK domain (${def.values.join(', ')}).`);
      }
      if (def.max && v.length > def.max) {
        warnings.push(`\`${col}\` exceeds maximum length of ${def.max} characters.`);
      }
    });

    (schema.rules || []).forEach((rule) => {
      if (rule.type === 'date_gte') {
        const a = vals[rule.field];
        const b = vals[rule.other];
        if (a && b && a < b) warnings.push(rule.msg);
      } else if (rule.type === 'lte_field') {
        const a = parseFloat(vals[rule.field]);
        const b = parseFloat(vals[rule.other]);
        if (!Number.isNaN(a) && !Number.isNaN(b) && a > b) warnings.push(rule.msg);
      } else if (rule.type === 'inventory_subtype') {
        const t = vals.item_type;
        if (t === 'RAW_MATERIAL' && (!vals.material_id || !vals.rm_in_id || vals.product_id || vals.fg_in_id)) {
          warnings.push(rule.msg);
        } else if (t === 'FINISHED_GOODS' && (!vals.product_id || !vals.fg_in_id || vals.material_id || vals.rm_in_id)) {
          warnings.push(rule.msg);
        }
      } else if (rule.type === 'rmout_exclusive_arc') {
        const st = vals.source_type;
        const hasM = Boolean(vals.mrf_id), hasA = Boolean(vals.amr_id), hasE = Boolean(vals.emr_id);
        const ok = (st === 'MRF' && hasM && !hasA && !hasE) || (st === 'AMR' && !hasM && hasA && !hasE) || (st === 'EMR' && !hasM && !hasA && hasE);
        if (!ok) warnings.push(rule.msg);
      } else if (rule.type === 'amr_approval') {
        if (vals.amr_status === 'ISSUED' && !vals.approved_by) warnings.push(rule.msg);
      }
    });

    renderWarnings(warnings);
  }

  function renderWarnings(warnings) {
    if (!warnings.length) {
      el.preValidationBox.classList.add('hidden');
      el.preValidationList.innerHTML = '';
      return;
    }
    el.preValidationList.innerHTML = warnings.map((w) => `<li>${escHtml(w)}</li>`).join('');
    el.preValidationBox.classList.remove('hidden');
  }

  function updateModeTabs() {
    document.querySelectorAll('.mode-tab').forEach((btn) => {
      const m = btn.dataset.mode;
      const active = m === state.mode;
      let cls = 'text-slate-600 hover:bg-white/80';
      if (active) {
        if (m === 'insert') cls = 'bg-blue-600 text-white shadow-xs';
        else if (m === 'update') cls = 'bg-indigo-600 text-white shadow-xs';
        else if (m === 'delete') cls = 'bg-rose-600 text-white shadow-xs';
        else cls = 'bg-emerald-600 text-white shadow-xs';
      }
      btn.className = `mode-tab px-2.5 py-2 rounded-xl text-xs font-semibold transition ${cls}`;
    });

    const labelMap = {
      insert: 'Execute INSERT Query',
      update: 'Execute UPDATE Query',
      delete: 'Execute DELETE Query',
      search: 'Execute SEARCH (SELECT)',
    };
    const colorMap = {
      insert: 'bg-blue-600 hover:bg-blue-700',
      update: 'bg-indigo-600 hover:bg-indigo-700',
      delete: 'bg-rose-600 hover:bg-rose-700',
      search: 'bg-emerald-600 hover:bg-emerald-700',
    };
    el.executeBtnText.textContent = labelMap[state.mode];
    el.btnExecute.className = `flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white active:scale-[0.99] shadow-sm transition ${colorMap[state.mode]}`;

    renderPkPicker();
    renderBatchAssistantVisibility();
    runPreValidation();
    updateSqlPreview();
  }

  function buildPreviewSql() {
    const schema = state.tables[state.currentTable];
    if (!schema) return '';
    const tblIdent = quoteIdent(state.currentTable);

    // If Batch Auto-Fill has selected rows in INSERT mode, show the live Batch SQL!
    if (state.mode === 'insert' && state.batchType && state.batchRows.some((r) => r.checked)) {
      const cfg = BATCH_CONFIGS[state.currentTable];
      const cols = Object.keys(schema.columns);
      const colList = cols.map((c) => quoteIdent(c)).join(', ');
      const stmts = [];
      state.batchRows
        .filter((r) => r.checked)
        .forEach((r) => {
          const valList = cols.map((c) => formatSqlLiteral(r[c], schema.columns[c].type)).join(', ');
          stmts.push(`INSERT INTO ${tblIdent} (${colList}) VALUES (${valList});`);
          if (cfg?.syncOption?.kind === 'deduct_inv' && el.batchSyncTotalChk.checked && r.inventory_id && r.quantity_issued) {
            stmts.push(`UPDATE ${quoteIdent('INVENTORY')} SET ${quoteIdent('remaining_quantity')} = ${quoteIdent('remaining_quantity')} - ${r.quantity_issued} WHERE ${quoteIdent('inventory_id')} = '${r.inventory_id}';`);
          }
        });
      if (cfg?.syncOption?.kind === 'po_total' && el.batchSyncTotalChk.checked && state.batchParentId) {
        stmts.push(`UPDATE ${quoteIdent('PURCHASE_ORDER')} SET ${quoteIdent('total_cost')} = (SELECT COALESCE(SUM(${quoteIdent('line_total')}), 0) FROM ${quoteIdent('PURCHASE_ORDER_LINE')} WHERE ${quoteIdent('po_id')} = '${state.batchParentId}') WHERE ${quoteIdent('po_id')} = '${state.batchParentId}';`);
      }
      if (state.sqlDialect === 'oracle') stmts.push('COMMIT;');
      return stmts.join('\n');
    }

    const vals = getFormValues();
    const cols = Object.keys(schema.columns);

    if (state.mode === 'insert') {
      const colList = cols.map((c) => quoteIdent(c)).join(', ');
      const valList = cols.map((c) => formatSqlLiteral(vals[c], schema.columns[c].type)).join(', ');
      return `INSERT INTO ${tblIdent} (${colList})\nVALUES (${valList});`;
    }

    if (state.mode === 'update') {
      const hasPk = schema.pk.every((pk) => (vals[pk] || state.selectedPk[pk] || '') !== '');
      if (!hasPk) {
        return `-- Select an existing record from the Primary Key dropdown above\n-- (or click any row in the table below) to load its values for UPDATE.`;
      }
      const setLines = cols
        .filter((c) => !schema.pk.includes(c))
        .map((c) => `  ${quoteIdent(c)} = ${formatSqlLiteral(vals[c], schema.columns[c].type)}`);
      const whereLines = schema.pk.map(
        (pk) => `${quoteIdent(pk)} = ${formatSqlLiteral(vals[pk] || state.selectedPk[pk], schema.columns[pk].type)}`
      );
      return `UPDATE ${tblIdent}\nSET\n${setLines.join(',\n')}\nWHERE ${whereLines.join(' AND ')};`;
    }

    if (state.mode === 'delete') {
      const hasPk = schema.pk.every((pk) => (vals[pk] || state.selectedPk[pk] || '') !== '');
      if (!hasPk) {
        return `-- Select an existing record from the Primary Key dropdown above\n-- (or click any row in the table below) to target a DELETE.`;
      }
      const whereLines = schema.pk.map(
        (pk) => `${quoteIdent(pk)} = ${formatSqlLiteral(vals[pk] || state.selectedPk[pk], schema.columns[pk].type)}`
      );
      return `DELETE FROM ${tblIdent}\nWHERE ${whereLines.join(' AND ')};`;
    }

    // search
    const whereLines = [];
    cols.forEach((c) => {
      if (vals[c] !== '') {
        if (schema.columns[c].type === 'string') {
          whereLines.push(`${quoteIdent(c)} LIKE ${formatSqlLiteral('%' + vals[c] + '%', 'string')}`);
        } else {
          whereLines.push(`${quoteIdent(c)} = ${formatSqlLiteral(vals[c], schema.columns[c].type)}`);
        }
      }
    });
    const orderBy = schema.order_by
      ? (state.sqlDialect === 'oracle' ? schema.order_by.replace(/`/g, '') : schema.order_by)
      : schema.pk.map((p) => `${quoteIdent(p)} ASC`).join(', ');
    if (!whereLines.length) {
      return `SELECT *\nFROM ${tblIdent}\nORDER BY ${orderBy};`;
    }
    return `SELECT *\nFROM ${tblIdent}\nWHERE ${whereLines.join('\n  AND ')}\nORDER BY ${orderBy};`;
  }

  function updateSqlPreview() {
    el.sqlPreview.textContent = buildPreviewSql();
  }

  function renderStatusBadge(val) {
    const s = String(val ?? '');
    const green = ['ACTIVE', 'COMPLETED', 'CLOSED', 'PASS', 'PASSED', 'DELIVERED', 'PAID', 'SETTLED', 'APPROVED', 'Y'];
    const blue = ['IN_PLANNING', 'IN_PROGRESS', 'IN_INSPECTION', 'IN_TRANSIT', 'ISSUED', 'RELEASED', 'CONFIRMED'];
    const amber = ['PROBATION', 'PENDING', 'PARTIAL', 'PARTIALLY_RECEIVED', 'CONDITIONAL_PASS', 'STAGED', 'REQUESTED', 'HOLD', 'REWORK_REQUIRED', 'PROTOTYPE', 'UNPAID'];
    const red = ['RESIGNED', 'CANCELLED', 'REJECTED', 'REJECT', 'SCRAPPED', 'FAILED', 'DISCONTINUED', 'N'];

    if (green.includes(s)) return `<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">${escHtml(s)}</span>`;
    if (blue.includes(s)) return `<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">${escHtml(s)}</span>`;
    if (amber.includes(s)) return `<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">${escHtml(s)}</span>`;
    if (red.includes(s)) return `<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">${escHtml(s)}</span>`;
    return escHtml(s);
  }

  function renderDataGrid() {
    const schema = state.tables[state.currentTable];
    if (!schema) return;
    const cols = Object.keys(schema.columns);
    const filterTerm = (el.quickFilterInput.value || '').trim().toLowerCase();

    const visibleRows = filterTerm
      ? state.rows.filter((r) => cols.some((c) => String(r[c] ?? '').toLowerCase().includes(filterTerm)))
      : state.rows;

    el.gridRowCount.textContent = `${visibleRows.length} row${visibleRows.length === 1 ? '' : 's'}`;
    el.searchFilterBadge.classList.toggle('hidden', !state.isFilteredSearch);

    el.dataTableHead.innerHTML = `
      <tr>
        ${cols.map((c) => `<th class="px-3.5 py-2.5 text-left font-mono text-[11px] uppercase tracking-wider text-slate-500 whitespace-nowrap">${escHtml(c)}</th>`).join('')}
      </tr>
    `;

    if (!visibleRows.length) {
      el.dataTableBody.innerHTML = `
        <tr>
          <td colspan="${cols.length}" class="px-5 py-10 text-center text-slate-400 text-xs">
            No records in <span class="font-mono font-semibold text-slate-600">${escHtml(state.currentTable)}</span> yet. Use the INSERT form above to add a record!
          </td>
        </tr>
      `;
      return;
    }

    el.dataTableBody.innerHTML = visibleRows.map((row, idx) => {
      const pkKey = getRowPkKey(row);
      const hl = pkKey === state.lastAffectedPkKey ? 'row-highlight' : '';
      return `
        <tr data-row-idx="${idx}" class="hover:bg-blue-50/50 cursor-pointer transition ${hl}">
          ${cols.map((c) => {
            const val = row[c];
            if (val === null || val === undefined || val === '') {
              return `<td class="px-3.5 py-2.5 text-slate-300 italic font-mono whitespace-nowrap">NULL</td>`;
            }
            if (state.clickableIds[c]) {
              return `
                <td class="px-3.5 py-2.5 whitespace-nowrap">
                  <button type="button" data-doc-col="${escHtml(c)}" data-doc-val="${escHtml(val)}"
                    class="doc-id-chip font-mono text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200/80 px-2 py-0.5 rounded-md transition">
                    ${escHtml(val)}
                  </button>
                </td>
              `;
            }
            if (schema.columns[c].type === 'enum') {
              return `<td class="px-3.5 py-2.5 whitespace-nowrap">${renderStatusBadge(val)}</td>`;
            }
            return `<td class="px-3.5 py-2.5 text-slate-700 whitespace-nowrap max-w-xs truncate" title="${escHtml(val)}">${escHtml(val)}</td>`;
          }).join('')}
        </tr>
      `;
    }).join('');

    el.dataTableBody.querySelectorAll('tr[data-row-idx]').forEach((tr) => {
      tr.addEventListener('click', (e) => {
        if (e.target.closest('.doc-id-chip')) return;
        const row = visibleRows[Number(tr.dataset.rowIdx)];
        if (row) {
          if (state.mode === 'insert') {
            state.mode = 'update';
            updateModeTabs();
          }
          setFormValues(row);
          window.scrollTo({ top: 140, behavior: 'smooth' });
        }
      });
    });

    el.dataTableBody.querySelectorAll('.doc-id-chip').forEach((chip) => {
      chip.addEventListener('click', (e) => {
        e.stopPropagation();
        openDocPopover(chip, chip.dataset.docCol, chip.dataset.docVal);
      });
    });
  }

  function openDocPopover(anchorEl, colName, docVal) {
    const map = state.clickableIds[colName];
    if (!map) return;

    el.popColLabel.textContent = `${colName} (${map.table})`;
    el.popDocId.textContent = docVal;
    el.popJumpDeptBtn.href = `index.php?dept=${encodeURIComponent(map.dept)}&table=${encodeURIComponent(map.table)}&pk=${encodeURIComponent(docVal)}`;

    if (colName === 'lot_number' || colName === 'inventory_id') {
      el.popTrackBtn.href = `tracker.php?tab=lot&lot=${encodeURIComponent(docVal)}`;
      el.popTrackBtn.textContent = 'Trace Lot (Upstream & Downstream)';
    } else {
      el.popTrackBtn.href = `tracker.php?type=${encodeURIComponent(map.table)}&id=${encodeURIComponent(docVal)}`;
      el.popTrackBtn.textContent = 'Track Full Workflow';
    }

    const rect = anchorEl.getBoundingClientRect();
    el.docIdPopover.classList.remove('hidden');
    const left = Math.min(window.innerWidth - 270, Math.max(12, rect.left));
    const top = Math.min(window.innerHeight - 150, rect.bottom + 6);
    el.docIdPopover.style.left = `${left}px`;
    el.docIdPopover.style.top = `${top}px`;
  }

  function closeDocPopover() {
    el.docIdPopover.classList.add('hidden');
  }

  async function loadTableData(tableName) {
    state.isFilteredSearch = false;
    const res = await fetch(`api.php?action=list&table=${encodeURIComponent(tableName)}`);
    const json = await res.json();
    if (!json.ok) {
      showError(json.raw_error, json.explanation);
      return;
    }
    state.rows = json.rows || [];
    state.fkOptions = json.fk_options || {};
    state.lookups = json.lookups || {};
    state.counts[tableName] = state.rows.length;
    renderTableTabs();
    renderForm();
    renderDataGrid();

    if (state.initialPk) {
      const schema = state.tables[tableName];
      const match = state.rows.find((r) => String(r[schema.pk[0]] ?? '') === state.initialPk || String(r.lot_number ?? '') === state.initialPk);
      if (match) {
        state.mode = 'update';
        updateModeTabs();
        setFormValues(match);
        state.lastAffectedPkKey = getRowPkKey(match);
        renderDataGrid();
      }
      state.initialPk = '';
    }
  }

  async function selectTable(tableName) {
    state.currentTable = tableName;
    state.selectedPk = {};
    state.hasLoadedRecordForUpdate = false;
    state.userTouchedRemainingQty = false;
    state.lastAffectedPkKey = null;
    state.batchRows = [];
    hideStatusPanels();
    renderTableTabs();
    renderActiveBanner();
    updateModeTabs();
    await loadTableData(tableName);

    const url = new URL(window.location.href);
    url.searchParams.set('dept', state.currentDept);
    url.searchParams.set('table', state.currentTable);
    url.searchParams.delete('pk');
    window.history.replaceState({}, '', url.toString());
  }

  async function selectDepartment(deptKey) {
    if (!state.departments[deptKey]) return;
    state.currentDept = deptKey;
    updateNavHighlight();
    renderDepartmentContext();
    await selectTable(state.departments[deptKey].tables[0]);
  }

  async function executeQuery() {
    // If user is in INSERT mode with active batch rows, run batch insert!
    if (state.mode === 'insert' && state.batchType && state.batchRows.some((r) => r.checked)) {
      await executeBatchInsert();
      return;
    }

    hideStatusPanels();
    const data = getFormValues();
    const schema = state.tables[state.currentTable];

    const pkPayload = {};
    schema.pk.forEach((pkCol) => {
      pkPayload[pkCol] = data[pkCol] !== '' ? data[pkCol] : (state.selectedPk[pkCol] ?? '');
    });

    el.btnExecute.disabled = true;
    el.btnExecute.classList.add('opacity-70');

    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: state.mode,
          table: state.currentTable,
          data,
          pk: pkPayload,
        }),
      });
      const json = await res.json();

      if (!json.ok) {
        showError(json.raw_error, json.explanation);
        return;
      }

      if (json.executed_sql && state.sqlDialect === 'mysql') el.sqlPreview.textContent = json.executed_sql;
      else updateSqlPreview();
      if (json.counts) state.counts = json.counts;
      if (json.fk_options) state.fkOptions = json.fk_options;

      state.rows = json.rows || [];
      state.isFilteredSearch = state.mode === 'search';

      if (state.mode === 'insert' || state.mode === 'update') {
        state.lastAffectedPkKey = schema.pk.map((p) => String(data[p] ?? '')).join('||');
      } else {
        state.lastAffectedPkKey = null;
      }

      renderTableTabs();
      renderPkPicker();
      renderDataGrid();

      if (state.mode === 'search') {
        showSuccess('SEARCH Executed', `Found ${json.affected_rows} matching row(s) in ${state.currentTable}.`);
      } else {
        showSuccess(
          `${state.mode.toUpperCase()} Succeeded`,
          `${json.affected_rows} row(s) affected in ${state.currentTable}. Live table refreshed below.`
        );
      }
    } catch (err) {
      showError(String(err), 'Network or JSON error communicating with api.php.');
    } finally {
      el.btnExecute.disabled = false;
      el.btnExecute.classList.remove('opacity-70');
    }
  }

  async function init() {
    const res = await fetch('api.php?action=schema');
    const json = await res.json();
    if (!json.ok) {
      showError(json.raw_error, 'Failed to load schema metadata.');
      return;
    }

    state.departments = json.departments;
    state.tables = json.tables;
    state.clickableIds = json.clickable_ids;
    state.counts = json.counts || {};

    document.querySelectorAll('.dept-nav-btn').forEach((link) => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        selectDepartment(link.dataset.deptNav);
      });
    });

    document.querySelectorAll('.mode-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextMode = btn.dataset.mode;
        state.mode = nextMode;
        hideStatusPanels();
        if (nextMode === 'insert' || nextMode === 'search') {
          state.hasLoadedRecordForUpdate = false;
        }
        updateModeTabs();
      });
    });

    // PK Picker selection -> auto-load all existing field values
    el.pkPickerSelect.addEventListener('change', () => {
      const key = el.pkPickerSelect.value;
      if (!key) {
        clearForm();
        return;
      }
      const match = state.rows.find((r) => getRowPkKey(r) === key);
      if (match) {
        setFormValues(match);
      }
    });

    // Batch Assistant events
    el.batchParentSelect.addEventListener('change', () => {
      if (el.batchParentSelect.value) fetchBatchLines();
    });
    el.btnBatchFetch.addEventListener('click', fetchBatchLines);
    el.btnBatchAddRow.addEventListener('click', addCustomBatchRow);
    el.btnBatchExecute.addEventListener('click', executeBatchInsert);
    el.batchSyncTotalChk.addEventListener('change', updateSqlPreview);

    el.testInvalidToggle.addEventListener('change', () => {
      state.testInvalid = el.testInvalidToggle.checked;
      renderForm();
    });

    el.btnClearForm.addEventListener('click', clearForm);
    el.btnExecute.addEventListener('click', executeQuery);
    el.btnRefreshTable.addEventListener('click', () => loadTableData(state.currentTable));
    el.quickFilterInput.addEventListener('input', renderDataGrid);

    el.btnCopySql.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(el.sqlPreview.textContent);
        el.copySqlLabel.textContent = 'Copied!';
        setTimeout(() => (el.copySqlLabel.textContent = 'Copy SQL'), 1400);
      } catch {
        el.copySqlLabel.textContent = 'Copy Failed';
      }
    });

    el.popCloseBtn.addEventListener('click', closeDocPopover);
    document.addEventListener('click', (e) => {
      if (!e.target.closest('#docIdPopover') && !e.target.closest('.doc-id-chip')) {
        closeDocPopover();
      }
    });

    // SQL Dialect toggle (MySQL / Oracle XE 21c)
    document.querySelectorAll('.dialect-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.sqlDialect = btn.dataset.dialect;
        localStorage.setItem('ms_erp_sql_dialect', state.sqlDialect);
        updateDialectButtons();
        updateSqlPreview();
      });
    });
    updateDialectButtons();

    updateNavHighlight();
    renderDepartmentContext();
    renderActiveBanner();
    updateModeTabs();
    await loadTableData(state.currentTable);
  }

  init();
})();
