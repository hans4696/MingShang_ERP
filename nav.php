<?php
declare(strict_types=1);

/**
 * Shared Top Navigation Bar & Head Assets
 * Expected variables before including:
 *   $pageTitle (string)
 *   $activePage ('erp' | 'tracker' | 'reports')
 *   $activeDept (string, optional, e.g. 'hr')
 */
require_once __DIR__ . '/schema_config.php';

$pageTitle  = $pageTitle ?? 'Ming Shang ERP — 35-Table Interactive Database System';
$activePage = $activePage ?? 'erp';
$activeDept = $activeDept ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" type="image/png" href="assets/logo.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,opsz,wght@0,17..18,400..700;1,17..18,400..700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Google Sans"', '"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
          },
          colors: {
            brand: {
              50: '#eff6ff',
              100: '#dbeafe',
              500: '#3b82f6',
              600: '#2563eb',
              700: '#1d4ed8',
            }
          }
        }
      }
    };
  </script>
  <style>
    body {
      font-family: 'Google Sans', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      background-color: #f8fafc;
      color: #0f172a;
    }
    .font-mono, code, pre {
      font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
    }
    /* Subtle custom scrollbars */
    ::-webkit-scrollbar { width: 7px; height: 7px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    @keyframes flashHighlight {
      0% { background-color: #dbeafe; }
      100% { background-color: transparent; }
    }
    .row-highlight {
      animation: flashHighlight 2.2s ease-out;
    }
  </style>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">

<!-- Top Header & Navigation -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200 shadow-xs">
  <div class="max-w-[1600px] mx-auto px-4 sm:px-6">
    <!-- Top Brand Row -->
    <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-b border-slate-100">
      <a href="index.php" class="flex items-center gap-3 group">
        <img src="assets/logo.png" alt="Ming Shang Technology Logo" class="w-10 h-10 rounded-xl object-contain shadow-sm group-hover:shadow transition" />
        <div>
          <div class="flex items-center gap-2">
            <span class="font-semibold text-slate-900 text-[15px] tracking-tight">Ming Shang Technology (Malaysia) Sdn. Bhd.</span>
            <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-200/80">35-Table 3NF ERP</span>
          </div>
          <p class="text-xs text-slate-500">Interactive Operational Database Workbench · <span class="font-mono text-slate-600">ming_shang_erp</span></p>
        </div>
      </a>

      <!-- Global Views -->
      <div class="flex items-center gap-2">
        <a href="tracker.php"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition <?= $activePage === 'tracker' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200' ?>">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
          Workflow &amp; Traceability
        </a>
        <a href="reports.php"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition <?= $activePage === 'reports' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200' ?>">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
          Reports / Complex Queries
        </a>
      </div>
    </div>

    <!-- 10 Departments Navigation Row -->
    <nav class="flex items-center gap-1 py-2 overflow-x-auto" aria-label="Departments">
      <?php foreach (DEPARTMENTS as $deptKey => $deptInfo):
        $isActive = ($activePage === 'erp' && $activeDept === $deptKey);
      ?>
        <a href="index.php?dept=<?= urlencode($deptKey) ?>"
           data-dept-nav="<?= htmlspecialchars($deptKey, ENT_QUOTES, 'UTF-8') ?>"
           class="dept-nav-btn shrink-0 px-3 py-1.5 rounded-lg text-xs font-medium transition <?= $isActive ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
          <?= htmlspecialchars($deptInfo['name'], ENT_QUOTES, 'UTF-8') ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
