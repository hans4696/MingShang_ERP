<?php
declare(strict_types=1);

require_once __DIR__ . '/schema_config.php';

$initialDept  = strtolower((string) ($_GET['dept'] ?? 'hr'));
if (!isset(DEPARTMENTS[$initialDept])) {
    $initialDept = 'hr';
}
$initialTable = strtoupper((string) ($_GET['table'] ?? ''));
if ($initialTable === '' || !isset(TABLES_SCHEMA[$initialTable])) {
    $initialTable = DEPARTMENTS[$initialDept]['tables'][0];
}
$initialPk = (string) ($_GET['pk'] ?? '');

$pageTitle  = 'Ming Shang ERP — ' . DEPARTMENTS[$initialDept]['full_name'];
$activePage = 'erp';
$activeDept = $initialDept;

require __DIR__ . '/nav.php';
?>

<main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

  <!-- Department Context & User Requirements Box -->
  <section id="urContextBox" class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 bg-gradient-to-r from-blue-50/80 via-indigo-50/50 to-white border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-blue-600 text-white text-xs font-semibold" id="deptBadge">HR</span>
        <div>
          <h1 class="text-base font-semibold text-slate-900" id="deptFullName">Human Resources</h1>
          <p class="text-xs text-slate-500">Department User Requirements · <span id="deptRole">HR Officers</span></p>
        </div>
      </div>
      <div class="text-xs text-slate-500 flex items-center gap-2">
        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-600">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
          MySQLi Live Connection
        </span>
      </div>
    </div>
    <div id="urList" class="px-5 py-3.5 space-y-2 text-sm text-slate-700"></div>
  </section>

  <!-- Table Pill Tabs -->
  <section class="flex flex-wrap items-center justify-between gap-3">
    <div id="tableTabs" class="flex flex-wrap items-center gap-2"></div>
  </section>

  <!-- Prominent Active Table Banner -->
  <section class="bg-slate-900 text-white rounded-2xl px-5 py-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
      <span class="text-xs uppercase tracking-wider font-semibold text-blue-300">Currently Manipulating</span>
      <span id="activeTableName" class="font-mono text-base sm:text-lg font-semibold px-3 py-1 rounded-lg bg-blue-600/30 border border-blue-400/40 text-white">DEPARTMENT</span>
      <span id="activeTableLabel" class="text-sm text-slate-300"></span>
    </div>
    <div id="activeTableBR" class="text-xs text-slate-300 max-w-2xl leading-relaxed"></div>
  </section>

  <!-- Main Two-Column Workspace: Left Form | Right SQL Preview & Execution -->
  <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

    <!-- LEFT PANEL: Interactive Field-by-Field Form -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-5 py-3.5 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
        <div>
          <h2 class="text-sm font-semibold text-slate-900">Record Attributes &amp; Constraints</h2>
          <p class="text-xs text-slate-500">Click any row in the table below to populate fields for UPDATE or DELETE.</p>
        </div>

        <div class="flex items-center gap-2.5">
          <!-- Test Invalid Value Toggle -->
          <label class="inline-flex items-center gap-2 cursor-pointer select-none px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50/80 text-xs font-medium text-amber-800" title="Converts FK and CHECK dropdowns to free text so you can intentionally test database rejections">
            <input type="checkbox" id="testInvalidToggle" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500" />
            <span>Test Invalid Value</span>
          </label>
          <button type="button" id="btnClearForm" class="px-2.5 py-1 rounded-lg text-xs font-medium border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 transition">
            Reset Form
          </button>
        </div>
      </div>

      <!-- UPDATE / DELETE Existing Record Primary Key Selector -->
      <div id="pkPickerBar" class="hidden mx-5 mt-4 p-3.5 rounded-xl bg-indigo-50/80 border border-indigo-200 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <label for="pkPickerSelect" class="text-xs font-semibold text-indigo-900 flex items-center gap-1.5">
            <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white font-mono text-[10px]">PK</span>
            <span id="pkPickerTitle">Select Existing Record to Update (Auto-loads current values)</span>
          </label>
          <span class="text-[11px] text-indigo-600" id="pkPickerHint">No fields will be overwritten with NULL unless you clear them</span>
        </div>
        <select id="pkPickerSelect" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500"></select>
      </div>

      <!-- Smart Batch Auto-Fill Assistant (MRF Lines from Active BOM / PO Lines from PR) -->
      <div id="batchAssistantPanel" class="hidden mx-5 mt-4 p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span class="px-2 py-0.5 rounded-md bg-blue-600 text-white text-[10px] font-bold uppercase tracking-wider" id="batchBadge">AUTO-FILL ASSISTANT</span>
            <h3 class="text-xs font-semibold text-slate-900 mt-1" id="batchTitle">Auto-Fetch Lines</h3>
            <p class="text-[11px] text-slate-600" id="batchSubtitle"></p>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" id="btnBatchAddRow" class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-white border border-blue-200 text-blue-700 hover:bg-blue-100 transition">
              + Add New Item
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <select id="batchParentSelect" class="flex-1 min-w-[240px] px-3 py-2 rounded-xl border border-blue-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/30"></select>
          <button type="button" id="btnBatchFetch" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 transition">
            Fetch Lines
          </button>
        </div>

        <div id="batchMetaBanner" class="hidden rounded-lg bg-white border border-blue-100 px-3 py-2 text-[11px] text-slate-700"></div>

        <div id="batchTableWrap" class="hidden overflow-x-auto rounded-xl border border-blue-200 bg-white">
          <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead id="batchTableHead" class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500 font-mono"></thead>
            <tbody id="batchTableBody" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>

        <div id="batchFooterBar" class="hidden flex flex-wrap items-center justify-between gap-3 pt-1">
          <div class="flex items-center gap-3 text-xs">
            <span id="batchGrandTotal" class="font-semibold text-slate-800"></span>
            <label id="batchSyncTotalWrap" class="hidden inline-flex items-center gap-1.5 text-[11px] text-slate-600 cursor-pointer">
              <input type="checkbox" id="batchSyncTotalChk" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
              <span id="batchSyncLabel">Auto-update <span class="font-mono">PURCHASE_ORDER.total_cost</span></span>
            </label>
          </div>
          <button type="button" id="btnBatchExecute" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition">
            Insert All Selected Lines
          </button>
        </div>
      </div>

      <!-- Real-Time Client-Side Pre-Validation Notices -->
      <div id="preValidationBox" class="hidden mx-5 mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <span class="font-semibold text-amber-900 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            Pre-Validation Notice (You can still click Execute to see the live MySQLi error)
          </span>
        </div>
        <ul id="preValidationList" class="list-disc pl-5 space-y-1 text-amber-800"></ul>
      </div>

      <!-- Dynamic Form Fields Container -->
      <form id="crudForm" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4" onsubmit="return false;"></form>
    </div>

    <!-- RIGHT PANEL: Live SQL Preview, CRUD Mode Tabs, Execution & DB Error Panel -->
    <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-28">
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        <!-- CRUD Mode Tabs -->
        <div class="p-2 bg-slate-100/80 border-b border-slate-200 grid grid-cols-4 gap-1.5" role="tablist">
          <button type="button" data-mode="insert" class="mode-tab px-2.5 py-2 rounded-xl text-xs font-semibold transition">INSERT</button>
          <button type="button" data-mode="update" class="mode-tab px-2.5 py-2 rounded-xl text-xs font-semibold transition">UPDATE</button>
          <button type="button" data-mode="delete" class="mode-tab px-2.5 py-2 rounded-xl text-xs font-semibold transition">DELETE</button>
          <button type="button" data-mode="search" class="mode-tab px-2.5 py-2 rounded-xl text-xs font-semibold transition">SEARCH</button>
        </div>

        <div class="p-4 space-y-3.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Live Generated SQL</span>
              <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200" role="group" aria-label="SQL Dialect">
                <button type="button" data-dialect="mysql" class="dialect-btn px-2 py-0.5 rounded-md text-[11px] font-semibold transition">MySQL</button>
                <button type="button" data-dialect="oracle" class="dialect-btn px-2 py-0.5 rounded-md text-[11px] font-semibold transition">Oracle XE 21c</button>
              </div>
            </div>
            <button type="button" id="btnCopySql" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
              <span id="copySqlLabel">Copy SQL</span>
            </button>
          </div>

          <!-- Dark SQL Preview Box -->
          <div class="rounded-xl bg-slate-900 border border-slate-800 p-4 overflow-x-auto">
            <pre id="sqlPreview" class="text-xs leading-relaxed text-sky-300 font-mono whitespace-pre-wrap break-all"></pre>
          </div>

          <!-- Execute Button -->
          <div class="flex items-center gap-2">
            <button type="button" id="btnExecute" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 active:scale-[0.99] shadow-sm transition">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <span id="executeBtnText">Execute INSERT Query</span>
            </button>
            <button type="button" id="btnRefreshTable" class="px-3 py-2.5 rounded-xl text-xs font-medium border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition" title="Reload table rows">
              Refresh
            </button>
          </div>
        </div>
      </div>

      <!-- Dedicated Success Banner -->
      <div id="dbSuccessPanel" class="hidden rounded-2xl bg-emerald-50 border border-emerald-200 p-4 space-y-1.5">
        <div class="flex items-center gap-2 text-emerald-800 font-semibold text-sm">
          <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          <span id="dbSuccessTitle">Query Executed Successfully</span>
        </div>
        <p id="dbSuccessDetail" class="text-xs text-emerald-700"></p>
      </div>

      <!-- Dedicated Database Error Panel -->
      <div id="dbErrorPanel" class="hidden rounded-2xl bg-rose-50 border border-rose-200 p-4 space-y-2.5">
        <div class="flex items-center gap-2 text-rose-800 font-semibold text-sm">
          <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <span>Database Error Panel (Live MySQLi Rejection)</span>
        </div>
        <div class="rounded-lg bg-rose-950 text-rose-200 p-3 font-mono text-xs break-words" id="dbRawError"></div>
        <div class="rounded-lg bg-white border border-rose-200 p-3 text-xs text-slate-700">
          <span class="font-semibold text-rose-700 block mb-0.5">Business Rule / Constraint Explanation:</span>
          <span id="dbErrorExplanation"></span>
        </div>
      </div>
    </div>
  </section>

  <!-- BOTTOM: Affected Tables View -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
      <div class="flex items-center gap-2.5">
        <h2 class="text-sm font-semibold text-slate-900">Live Table Data: <span id="gridTableName" class="font-mono text-blue-700">DEPARTMENT</span></h2>
        <span id="gridRowCount" class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-200/80 text-slate-700">0 rows</span>
        <span id="searchFilterBadge" class="hidden px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700">Filtered by SEARCH</span>
      </div>
      <div class="flex items-center gap-2">
        <input type="text" id="quickFilterInput" placeholder="Quick filter visible rows..." class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 w-52" />
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 text-xs">
        <thead id="dataTableHead" class="bg-slate-50 text-slate-600 font-semibold"></thead>
        <tbody id="dataTableBody" class="divide-y divide-slate-100 bg-white"></tbody>
      </table>
    </div>
  </section>
</main>

<!-- Clickable Document ID Quick Popover -->
<div id="docIdPopover" class="hidden fixed z-50 w-64 bg-white rounded-xl shadow-lg border border-slate-200 p-3 space-y-2.5">
  <div class="flex items-center justify-between border-b border-slate-100 pb-2">
    <div>
      <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400" id="popColLabel">Document ID</div>
      <div class="font-mono text-xs font-semibold text-slate-900" id="popDocId">SO-2026-001</div>
    </div>
    <button type="button" id="popCloseBtn" class="text-slate-400 hover:text-slate-600 p-1">✕</button>
  </div>
  <div class="flex flex-col gap-1.5">
    <a id="popJumpDeptBtn" href="#" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
      View / Edit in Dept
    </a>
    <a id="popTrackBtn" href="#" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-indigo-600 text-white hover:bg-indigo-700 transition">
      Track Entire Workflow
    </a>
  </div>
</div>

<script>
  window.ERP_INIT = {
    dept: <?= json_encode($initialDept) ?>,
    table: <?= json_encode($initialTable) ?>,
    pk: <?= json_encode($initialPk) ?>
  };
</script>
<script src="app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>"></script>
</body>
</html>
