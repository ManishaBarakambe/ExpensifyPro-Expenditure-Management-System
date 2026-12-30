<?php
require_once 'config/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$selected_month = $_GET['month'] ?? date('Y-m');

$userStmt = $pdo->prepare("SELECT full_name, email, monthly_budget, created_at FROM users WHERE user_id = ?");
$userStmt->execute([$user_id]);
$user = $userStmt->fetch();
$monthly_budget = (float)$user['monthly_budget'];

$catSql = "SELECT c.category_id, c.name, c.monthly_limit, c.color_hex,
                  COALESCE(SUM(e.amount), 0) AS total_spent
           FROM categories c
           LEFT JOIN expenses e ON c.category_id = e.category_id
                AND e.user_id = ? AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?
           WHERE c.user_id = ?
           GROUP BY c.category_id
           ORDER BY c.category_id ASC";
$catStmt = $pdo->prepare($catSql);
$catStmt->execute([$user_id, $selected_month, $user_id]);
$categories = $catStmt->fetchAll();

$expSql = "SELECT e.*, c.name AS category_name, c.color_hex
           FROM expenses e
           JOIN categories c ON e.category_id = c.category_id
           WHERE e.user_id = ? AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?
           ORDER BY e.expense_date DESC, e.expense_id DESC";
$expStmt = $pdo->prepare($expSql);
$expStmt->execute([$user_id, $selected_month]);
$expenses = $expStmt->fetchAll();

// Recurring bills query (gracefully handles if table hasn't been created yet)
$recurringBills = [];
try {
    $recSql = "SELECT r.*, c.name AS category_name
               FROM recurring_bills r
               JOIN categories c ON r.category_id = c.category_id
               WHERE r.user_id = ?
               ORDER BY r.next_due_date ASC, r.recurring_id DESC";
    $recStmt = $pdo->prepare($recSql);
    $recStmt->execute([$user_id]);
    $recurringBills = $recStmt->fetchAll();
} catch (Exception $e) {
    $recurringBills = [];
}

// Payment mode aggregation for Polar chart
$modeTotals = ['UPI' => 0, 'Credit Card' => 0, 'Debit Card' => 0, 'Cash' => 0, 'Net Banking' => 0];
foreach ($expenses as $e) {
    $m = $e['payment_mode'];
    $modeTotals[$m] = ($modeTotals[$m] ?? 0) + (float)$e['amount'];
}

$total_spent = array_sum(array_column($expenses, 'amount'));
$remaining = $monthly_budget - $total_spent;
$used_pct = $monthly_budget > 0 ? min(100, round(($total_spent / $monthly_budget) * 100, 1)) : 0;
$days_elapsed = ($selected_month === date('Y-m')) ? max(1, (int)date('j')) : 30;
$daily_burn = $total_spent / $days_elapsed;
$projected_spend = $daily_burn * 30;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard — ExpensifyPro</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { darkMode: 'class' };</script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/style.css?v=3" />
  <script>
    if (localStorage.getItem('expensify_theme') === 'dark') document.documentElement.classList.add('dark');
  </script>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen flex">

  <!-- Fixed Left Fintech Sidebar -->
  <aside class="hidden lg:flex w-64 flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 p-5 justify-between sticky top-0 h-screen">
    <div>
      <div class="flex items-center gap-3 px-2 mb-8">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-violet-600 to-emerald-500 flex items-center justify-center text-white shadow-md shadow-violet-600/25">
          <i class="fa-solid fa-wallet"></i>
        </div>
        <div>
          <span class="font-extrabold text-lg tracking-tight">Expensify<span class="text-violet-600 dark:text-violet-400">Pro</span></span>
          <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">Finance Workspace</p>
        </div>
      </div>

      <nav class="space-y-1.5">
        <div onclick="switchTab('overview', this)" class="sidebar-link active">
          <i class="fa-solid fa-grid-2 w-4 text-center"></i> Dashboard Overview
        </div>
        <div onclick="switchTab('transactions', this)" class="sidebar-link">
          <i class="fa-solid fa-receipt w-4 text-center"></i> Expense Ledger
        </div>
        <div onclick="switchTab('analytics', this)" class="sidebar-link">
          <i class="fa-solid fa-chart-line w-4 text-center"></i> Analytics &amp; Burn Rate
        </div>
        <div onclick="switchTab('security', this)" class="sidebar-link">
          <i class="fa-solid fa-shield-halved w-4 text-center"></i> Security &amp; Profile
        </div>
      </nav>
    </div>

    <div class="space-y-3 pt-4 border-t border-slate-200 dark:border-slate-800">
      <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-full bg-violet-600 text-white font-bold text-xs flex items-center justify-center">
            <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
          </div>
          <div class="overflow-hidden">
            <p class="text-xs font-bold truncate"><?= htmlspecialchars($user['full_name']) ?></p>
            <p class="text-[11px] text-slate-400 truncate"><?= htmlspecialchars($user['email']) ?></p>
          </div>
        </div>
      </div>
      <a href="logout.php" class="w-full py-2.5 px-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 text-xs font-bold flex items-center justify-center gap-2 hover:bg-rose-100 transition">
        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
      </a>
    </div>
  </aside>

  <!-- Main Content Area -->
  <div class="flex-1 flex flex-col min-w-0">
    <!-- Top Header Bar -->
    <header class="sticky top-0 z-20 bg-white/85 dark:bg-slate-900/85 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
      <div>
        <h1 class="font-extrabold text-base sm:text-lg" id="pageHeading">Dashboard Overview</h1>
        <p class="text-[11px] text-slate-400 hidden sm:block">Real-time MySQL ledger for <?= htmlspecialchars($selected_month) ?></p>
      </div>

      <div class="flex items-center gap-2.5 flex-wrap">
        <form method="GET" class="flex items-center">
          <input type="month" name="month" value="<?= htmlspecialchars($selected_month) ?>" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold" />
        </form>
        <a href="export_csv.php?month=<?= urlencode($selected_month) ?>" class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-emerald-500 text-xs font-bold flex items-center gap-1.5 transition">
          <i class="fa-solid fa-file-csv text-emerald-500"></i> <span class="hidden sm:inline">Export CSV</span>
        </a>
        <button onclick="openAddModal()" class="px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold flex items-center gap-1.5 shadow-md shadow-violet-600/25 transition">
          <i class="fa-solid fa-plus"></i> Add Expense
        </button>
        <button onclick="toggleTheme()" class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-amber-400 flex items-center justify-center">
          <i class="fa-solid fa-moon dark:hidden"></i>
          <i class="fa-solid fa-sun hidden dark:inline"></i>
        </button>
      </div>
    </header>

    <!-- Mobile Tab Bar -->
    <div class="flex lg:hidden overflow-x-auto gap-2 px-4 py-2.5 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs font-bold">
      <button onclick="switchTab('overview')" class="px-3 py-1.5 rounded-lg bg-violet-50 dark:bg-violet-950 text-violet-600">Overview</button>
      <button onclick="switchTab('transactions')" class="px-3 py-1.5 rounded-lg text-slate-500">Ledger</button>
      <button onclick="switchTab('analytics')" class="px-3 py-1.5 rounded-lg text-slate-500">Analytics</button>
      <button onclick="switchTab('security')" class="px-3 py-1.5 rounded-lg text-slate-500">Security</button>
      <a href="logout.php" class="px-3 py-1.5 rounded-lg text-rose-600 ml-auto">Logout</a>
    </div>

    <main class="p-4 sm:p-8 max-w-7xl w-full mx-auto space-y-6">
      <?php if (isset($_GET['welcome'])): ?>
        <div class="p-4 rounded-2xl bg-violet-50 dark:bg-violet-950/60 border border-violet-200 dark:border-violet-800 flex items-center justify-between gap-4">
          <div>
            <h2 class="font-bold text-sm text-violet-900 dark:text-violet-200">Welcome to ExpensifyPro!</h2>
            <p class="text-xs text-violet-700 dark:text-violet-300 mt-0.5">Your budget categories are set up. Click <strong>+ Add Expense</strong> to log your first transaction.</p>
          </div>
          <button onclick="openAddModal()" class="px-4 py-2 rounded-xl bg-violet-600 text-white text-xs font-bold shrink-0">Log First Expense</button>
        </div>
      <?php endif; ?>

      <!-- KPI Cards Row -->
      <div id="section-kpis" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="gradient-hero-card p-5 rounded-2xl relative overflow-hidden">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider opacity-85">Monthly Budget</span>
            <button onclick="editBudget()" class="text-xs bg-white/20 hover:bg-white/30 px-2.5 py-1 rounded-lg font-semibold transition">Edit</button>
          </div>
          <p class="text-2xl sm:text-3xl font-extrabold mt-2">₹<?= number_format($monthly_budget, 2) ?></p>
          <div class="mt-3">
            <div class="flex justify-between text-[11px] opacity-90 mb-1">
              <span>Utilization</span>
              <span><?= $used_pct ?>%</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-white/25 overflow-hidden">
              <div class="h-full bg-white rounded-full" style="width: <?= $used_pct ?>%"></div>
            </div>
          </div>
        </div>

        <div class="fintech-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Expenditure</span>
            <div class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950 text-rose-600 flex items-center justify-center text-xs"><i class="fa-solid fa-arrow-trend-up"></i></div>
          </div>
          <p class="text-2xl font-extrabold mt-2 text-rose-600 dark:text-rose-400">₹<?= number_format($total_spent, 2) ?></p>
          <p class="text-xs text-slate-400 mt-1.5"><?= count($expenses) ?> transactions in <?= htmlspecialchars($selected_month) ?></p>
        </div>

        <div class="fintech-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Remaining Balance</span>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-shield-halved"></i></div>
          </div>
          <p class="text-2xl font-extrabold mt-2 <?= $remaining >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600' ?>">
            ₹<?= number_format($remaining, 2) ?>
          </p>
          <p class="text-xs text-slate-400 mt-1.5"><?= max(0, round(100 - $used_pct, 1)) ?>% safe cushion left</p>
        </div>

        <div class="fintech-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Daily Burn Rate</span>
            <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-fire"></i></div>
          </div>
          <p class="text-2xl font-extrabold mt-2 text-amber-600 dark:text-amber-400">₹<?= number_format($daily_burn, 0) ?><span class="text-xs font-semibold text-slate-400">/day</span></p>
          <p class="text-xs text-slate-400 mt-1.5">30-day projection: ₹<?= number_format($projected_spend, 0) ?></p>
        </div>
      </div>

      <!-- CHARTS SECTION (Overview & Analytics) -->
      <div id="section-charts" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 fintech-card p-6">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="font-bold text-sm">Budget vs. Actual Variance</h3>
              <p class="text-[11px] text-slate-400">Planned category cap vs. actual expenditure</p>
            </div>
          </div>
          <div class="h-64">
            <canvas id="varianceChart"></canvas>
          </div>
        </div>

        <div class="lg:col-span-5 fintech-card p-6">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="font-bold text-sm">Category Distribution</h3>
              <p class="text-[11px] text-slate-400">Share of total monthly spend</p>
            </div>
          </div>
          <div class="h-64">
            <canvas id="categoryChart"></canvas>
          </div>
        </div>
      </div>

      <!-- ANALYTICS TAB EXTRA SECTION -->
      <div id="section-payment-analytics" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 fintech-card p-6">
          <h3 class="font-bold text-sm mb-1">Payment Mode Distribution</h3>
          <p class="text-[11px] text-slate-400 mb-4">UPI vs. Cards vs. Cash &amp; Net Banking</p>
          <div class="h-64">
            <canvas id="paymentChart"></canvas>
          </div>
        </div>
        <div class="lg:col-span-6 fintech-card p-6 flex flex-col justify-between">
          <div>
            <h3 class="font-bold text-sm mb-1">Burn-Rate &amp; Savings Health</h3>
            <p class="text-[11px] text-slate-400 mb-4">Automated projection based on <?= $days_elapsed ?> elapsed days</p>
            <div class="space-y-4 mt-4">
              <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 flex justify-between items-center">
                <span class="text-xs font-semibold">Projected Month-End Spend</span>
                <span class="text-sm font-extrabold <?= $projected_spend > $monthly_budget ? 'text-rose-500' : 'text-emerald-500' ?>">₹<?= number_format($projected_spend, 2) ?></span>
              </div>
              <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 flex justify-between items-center">
                <span class="text-xs font-semibold">Projected Net Savings</span>
                <span class="text-sm font-extrabold">₹<?= number_format(max(0, $monthly_budget - $projected_spend), 2) ?></span>
              </div>
              <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/70 flex justify-between items-center">
                <span class="text-xs font-semibold">Recommended Safe Daily Spend</span>
                <span class="text-sm font-extrabold text-violet-600 dark:text-violet-400">₹<?= number_format(max(0, $remaining / max(1, 30 - $days_elapsed)), 0) ?>/day</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- EXPENSE LEDGER & CATEGORY BUDGET LIMITS (Overview & Expense Ledger) -->
      <div id="section-ledger" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div id="ledger-table-card" class="lg:col-span-8 fintech-card overflow-hidden">
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="font-bold text-sm">Expense Ledger</h3>
                <p class="text-[11px] text-slate-400">Filter, edit, or delete database transactions</p>
              </div>
              <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search title, category, mode..." class="pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs w-56 focus:outline-none focus:ring-2 focus:ring-violet-500" />
              </div>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse" id="expenseTable">
                <thead>
                  <tr class="bg-slate-50 dark:bg-slate-800/60 text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                    <th class="py-3.5 px-4">Date</th>
                    <th class="py-3.5 px-4">Title</th>
                    <th class="py-3.5 px-4">Category</th>
                    <th class="py-3.5 px-4">Payment</th>
                    <th class="py-3.5 px-4 text-right">Amount</th>
                    <th class="py-3.5 px-4 text-center">Actions</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                  <?php if (empty($expenses)): ?>
                    <tr><td colspan="6" class="py-10 text-center text-slate-400">No expenses recorded for <?= htmlspecialchars($selected_month) ?>. Click <strong>+ Add Expense</strong> above.</td></tr>
                  <?php else: ?>
                    <?php foreach ($expenses as $exp): ?>
                      <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                        <td class="py-3.5 px-4 whitespace-nowrap text-slate-500 dark:text-slate-400"><?= htmlspecialchars($exp['expense_date']) ?></td>
                        <td class="py-3.5 px-4 font-bold"><?= htmlspecialchars($exp['title']) ?></td>
                        <td class="py-3.5 px-4">
                          <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-violet-50 dark:bg-violet-950/70 text-violet-700 dark:text-violet-300">
                            <?= htmlspecialchars($exp['category_name']) ?>
                          </span>
                        </td>
                        <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400"><?= htmlspecialchars($exp['payment_mode']) ?></td>
                        <td class="py-3.5 px-4 text-right font-extrabold">₹<?= number_format((float)$exp['amount'], 2) ?></td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                          <button onclick='openEditModal(<?= json_encode($exp) ?>)' class="px-2 py-1 rounded-lg text-violet-600 dark:text-violet-400 hover:bg-violet-50 dark:hover:bg-violet-950 font-semibold mr-1">Edit</button>
                          <button onclick="deleteExpense(<?= (int)$exp['expense_id'] ?>)" class="px-2 py-1 rounded-lg text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950 font-semibold">Delete</button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Right Column: Category Budget Limits -->
          <div id="category-limits-card" class="lg:col-span-4 fintech-card p-5 h-fit">
            <h3 class="font-bold text-sm mb-3">Category Budget Limits</h3>
            <div class="space-y-3.5">
              <?php foreach ($categories as $cat): ?>
                <?php
                  $limit = max(1, (float)$cat['monthly_limit']);
                  $spent = (float)$cat['total_spent'];
                  $pct = min(100, round(($spent / $limit) * 100));
                  $barColor = $pct >= 90 ? 'bg-rose-500' : ($pct >= 75 ? 'bg-amber-500' : 'bg-emerald-500');
                ?>
                <div>
                  <div class="flex justify-between text-xs mb-1">
                    <span class="font-semibold"><?= htmlspecialchars($cat['name']) ?></span>
                    <span class="text-slate-400 font-medium">₹<?= number_format($spent, 0) ?> / ₹<?= number_format($limit, 0) ?></span>
                  </div>
                  <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="h-full <?= $barColor ?> rounded-full transition-all duration-300" style="width: <?= $pct ?>%"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- RECURRING BILLS SUB-SECTION (Shown inside Expense Ledger tab) -->
        <div id="ledger-recurring-card" class="hidden fintech-card overflow-hidden">
          <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="font-bold text-sm flex items-center gap-2">
                <i class="fa-solid fa-rotate text-violet-600 dark:text-violet-400"></i> Recurring Bills &amp; Subscriptions
              </h3>
              <p class="text-[11px] text-slate-400">Scheduled repeat payments — log a bill directly into your expense ledger with one click</p>
            </div>
            <button onclick="openRecurringModal()" class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
              <i class="fa-solid fa-plus"></i> Add Recurring Bill
            </button>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="recurringTable">
              <thead>
                <tr class="bg-slate-50 dark:bg-slate-800/60 text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                  <th class="py-3.5 px-4">Next Due</th>
                  <th class="py-3.5 px-4">Bill Title</th>
                  <th class="py-3.5 px-4">Category</th>
                  <th class="py-3.5 px-4">Cycle</th>
                  <th class="py-3.5 px-4">Payment</th>
                  <th class="py-3.5 px-4 text-right">Amount</th>
                  <th class="py-3.5 px-4 text-center">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <?php if (empty($recurringBills)): ?>
                  <tr><td colspan="7" class="py-8 text-center text-slate-400">No recurring bills configured yet. Click <strong>+ Add Recurring Bill</strong> above.</td></tr>
                <?php else: ?>
                  <?php foreach ($recurringBills as $rb): ?>
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                      <td class="py-3.5 px-4 whitespace-nowrap font-semibold text-amber-600 dark:text-amber-400"><?= htmlspecialchars($rb['next_due_date']) ?></td>
                      <td class="py-3.5 px-4 font-bold"><?= htmlspecialchars($rb['title']) ?></td>
                      <td class="py-3.5 px-4">
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300">
                          <?= htmlspecialchars($rb['category_name']) ?>
                        </span>
                      </td>
                      <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400"><?= htmlspecialchars($rb['billing_cycle']) ?></td>
                      <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400"><?= htmlspecialchars($rb['payment_mode']) ?></td>
                      <td class="py-3.5 px-4 text-right font-extrabold">₹<?= number_format((float)$rb['amount'], 2) ?></td>
                      <td class="py-3.5 px-4 text-center whitespace-nowrap">
                        <button onclick="logRecurringNow(<?= (int)$rb['recurring_id'] ?>)" class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 font-semibold mr-1">Pay / Log</button>
                        <button onclick="deleteRecurring(<?= (int)$rb['recurring_id'] ?>)" class="px-2 py-1 rounded-lg text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950 font-semibold">Delete</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- 4TH SECTION: SECURITY & PROFILE SETTINGS -->
      <div id="section-security" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 fintech-card p-6">
          <div class="flex items-center gap-3 mb-5">
            <div class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-950 text-violet-600 dark:text-violet-400 flex items-center justify-center text-base">
              <i class="fa-solid fa-user-pen"></i>
            </div>
            <div>
              <h3 class="font-extrabold text-base">Update Profile Details</h3>
              <p class="text-xs text-slate-400">Modify your account name, email address, and monthly budget</p>
            </div>
          </div>

          <div id="profileAlert" class="hidden mb-4 p-3 rounded-xl text-xs font-semibold"></div>

          <form onsubmit="updateProfile(event)" class="space-y-4">
            <input type="hidden" name="action" value="update_profile" />
            <div>
              <label class="block text-xs font-bold mb-1">Full Name</label>
              <input type="text" name="full_name" required value="<?= htmlspecialchars($user['full_name']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-violet-500" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Email Address</label>
              <input type="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-violet-500" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Monthly Budget Target (₹)</label>
              <input type="number" name="monthly_budget" required min="100" step="100" value="<?= htmlspecialchars($monthly_budget) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-violet-500" />
            </div>
            <div class="pt-1 flex items-center justify-between">
              <span class="text-[11px] text-slate-400">Member since <?= date('M d, Y', strtotime($user['created_at'])) ?></span>
              <button type="submit" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold shadow-md shadow-violet-600/25 transition">
                Save Profile Changes
              </button>
            </div>
          </form>
        </div>

        <div class="lg:col-span-6 fintech-card p-6">
          <div class="flex items-center gap-3 mb-5">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base">
              <i class="fa-solid fa-key"></i>
            </div>
            <div>
              <h3 class="font-extrabold text-base">Change Account Password</h3>
              <p class="text-xs text-slate-400">Verify your current password to set a new bcrypt-hashed password</p>
            </div>
          </div>

          <div id="passwordAlert" class="hidden mb-4 p-3 rounded-xl text-xs font-semibold"></div>

          <form id="passwordForm" onsubmit="changePassword(event)" class="space-y-4">
            <input type="hidden" name="action" value="change_password" />
            <div>
              <label class="block text-xs font-bold mb-1">Current Password</label>
              <input type="password" name="current_password" required placeholder="Enter current password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">New Password (min 6 characters)</label>
              <input type="password" name="new_password" required minlength="6" placeholder="Enter new password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500" />
            </div>
            <div>
              <label class="block text-xs font-bold mb-1">Confirm New Password</label>
              <input type="password" name="confirm_password" required minlength="6" placeholder="Re-enter new password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500" />
            </div>
            <div class="pt-1 flex justify-end">
              <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/25 transition">
                Update Password
              </button>
            </div>
          </form>
        </div>
      </div>

    </main>
  </div>

  <!-- Add/Edit Expense Modal -->
  <div id="expenseModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="fintech-card w-full max-w-md p-6 shadow-2xl">
      <div class="flex items-center justify-between mb-4">
        <h3 id="modalTitle" class="font-extrabold text-base">Add New Expense</h3>
        <button onclick="closeModal('expenseModal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form id="expenseForm" onsubmit="saveExpense(event)" class="space-y-3.5">
        <input type="hidden" name="action" id="formAction" value="add" />
        <input type="hidden" name="expense_id" id="expenseId" value="" />
        <div>
          <label class="block text-xs font-bold mb-1">Expense Title</label>
          <input type="text" name="title" id="expTitle" required placeholder="e.g., Organic Groceries" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold mb-1">Amount (₹)</label>
            <input type="number" name="amount" id="expAmount" required min="1" step="0.01" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Date</label>
            <input type="date" name="expense_date" id="expDate" required value="<?= date('Y-m-d') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold mb-1">Category</label>
            <select name="category_id" id="expCategory" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Payment Mode</label>
            <select name="payment_mode" id="expMode" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
              <option value="UPI">UPI</option>
              <option value="Credit Card">Credit Card</option>
              <option value="Debit Card">Debit Card</option>
              <option value="Cash">Cash</option>
              <option value="Net Banking">Net Banking</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Notes (Optional)</label>
          <input type="text" name="notes" id="expNotes" placeholder="Short note" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('expenseModal')" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-violet-600 text-white text-xs font-bold hover:bg-violet-700">Save Transaction</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Add Recurring Bill Modal -->
  <div id="recurringModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="fintech-card w-full max-w-md p-6 shadow-2xl">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-extrabold text-base">Add Recurring Bill</h3>
        <button onclick="closeModal('recurringModal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form id="recurringForm" onsubmit="saveRecurring(event)" class="space-y-3.5">
        <input type="hidden" name="action" value="add_recurring" />
        <div>
          <label class="block text-xs font-bold mb-1">Bill Title</label>
          <input type="text" name="title" required placeholder="e.g., Monthly Fiber Internet" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold mb-1">Amount (₹)</label>
            <input type="number" name="amount" required min="1" step="0.01" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Next Due Date</label>
            <input type="date" name="next_due_date" required value="<?= date('Y-m-d', strtotime('+1 month')) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs" />
          </div>
        </div>
        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-bold mb-1">Category</label>
            <select name="category_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Cycle</label>
            <select name="billing_cycle" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
              <option value="Monthly">Monthly</option>
              <option value="Weekly">Weekly</option>
              <option value="Quarterly">Quarterly</option>
              <option value="Yearly">Yearly</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold mb-1">Payment</label>
            <select name="payment_mode" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
              <option value="UPI">UPI</option>
              <option value="Credit Card">Credit Card</option>
              <option value="Debit Card">Debit Card</option>
              <option value="Cash">Cash</option>
              <option value="Net Banking">Net Banking</option>
            </select>
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('recurringModal')" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-violet-600 text-white text-xs font-bold hover:bg-violet-700">Save Recurring Bill</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const categoryData = <?= json_encode($categories) ?>;
    const modeData = <?= json_encode($modeTotals) ?>;
    let varianceChart, categoryChart, paymentChart;

    function toggleTheme() {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('expensify_theme', isDark ? 'dark' : 'light');
      renderCharts();
    }

    function switchTab(tab, el) {
      if (el) {
        document.querySelectorAll('.sidebar-link').forEach(item => item.classList.remove('active'));
        el.classList.add('active');
      }
      const kpis = document.getElementById('section-kpis');
      const charts = document.getElementById('section-charts');
      const paymentAnalytics = document.getElementById('section-payment-analytics');
      const ledgerSection = document.getElementById('section-ledger');
      const ledgerCard = document.getElementById('ledger-table-card');
      const categoryCard = document.getElementById('category-limits-card');
      const recurringCard = document.getElementById('ledger-recurring-card');
      const securitySection = document.getElementById('section-security');
      const heading = document.getElementById('pageHeading');

      kpis.classList.remove('hidden');
      charts.classList.add('hidden');
      paymentAnalytics.classList.add('hidden');
      ledgerSection.classList.add('hidden');
      securitySection.classList.add('hidden');
      recurringCard.classList.add('hidden');
      ledgerCard.classList.remove('lg:col-span-12');
      ledgerCard.classList.add('lg:col-span-8');
      categoryCard.classList.remove('hidden');

      if (tab === 'overview') {
        heading.innerText = 'Dashboard Overview';
        charts.classList.remove('hidden');
        ledgerSection.classList.remove('hidden');
      } else if (tab === 'transactions') {
        heading.innerText = 'Expense Ledger';
        ledgerSection.classList.remove('hidden');
        recurringCard.classList.remove('hidden');
        ledgerCard.classList.remove('lg:col-span-8');
        ledgerCard.classList.add('lg:col-span-12');
        categoryCard.classList.add('hidden');
      } else if (tab === 'analytics') {
        heading.innerText = 'Analytics & Burn-Rate Forecast';
        charts.classList.remove('hidden');
        paymentAnalytics.classList.remove('hidden');
      } else if (tab === 'security') {
        heading.innerText = 'Security & Profile Settings';
        kpis.classList.add('hidden');
        securitySection.classList.remove('hidden');
      }
    }

    function renderCharts() {
      const isDark = document.documentElement.classList.contains('dark');
      const textColor = isDark ? '#94a3b8' : '#475569';
      const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.06)';

      const labels = categoryData.map(c => c.name);
      const limits = categoryData.map(c => parseFloat(c.monthly_limit));
      const spent  = categoryData.map(c => parseFloat(c.total_spent));
      const colors = categoryData.map((c, index) => c.color_hex || ['#0f766e', '#14b8a6', '#f59e0b', '#38bdf8', '#fb7185', '#84cc16', '#a78bfa'][index % 7]);

      if (varianceChart) varianceChart.destroy();
      varianceChart = new Chart(document.getElementById('varianceChart'), {
        type: 'bar',
        data: {
          labels,
          datasets: [
            { label: 'Budget Limit (₹)', data: limits, backgroundColor: isDark ? 'rgba(20,184,166,0.32)' : 'rgba(20,184,166,0.20)', borderColor: '#14b8a6', borderWidth: 1.5, borderRadius: 6 },
            { label: 'Actual Spent (₹)', data: spent, backgroundColor: '#f59e0b', borderRadius: 6 }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { labels: { color: textColor } } },
          scales: {
            x: { ticks: { color: textColor }, grid: { display: false } },
            y: { ticks: { color: textColor }, grid: { color: gridColor } }
          }
        }
      });

      if (categoryChart) categoryChart.destroy();
      categoryChart = new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
          labels,
          datasets: [{ data: spent, backgroundColor: colors, borderWidth: 2, borderColor: isDark ? '#0f172a' : '#ffffff' }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '66%',
          plugins: { legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12 } } }
        }
      });

      if (paymentChart) paymentChart.destroy();
      paymentChart = new Chart(document.getElementById('paymentChart'), {
        type: 'polarArea',
        data: {
          labels: Object.keys(modeData),
          datasets: [{
            data: Object.values(modeData),
            backgroundColor: ['#0f766e', '#f59e0b', '#38bdf8', '#14b8a6', '#fb7185'],
            borderWidth: 1,
            borderColor: isDark ? '#0f172a' : '#ffffff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: 'right', labels: { color: textColor } } },
          scales: { r: { ticks: { display: false }, grid: { color: gridColor } } }
        }
      });
    }

    function openAddModal() {
      document.getElementById('modalTitle').innerText = 'Add New Expense';
      document.getElementById('formAction').value = 'add';
      document.getElementById('expenseId').value = '';
      document.getElementById('expenseForm').reset();
      document.getElementById('expenseModal').classList.remove('hidden');
    }

    function openEditModal(exp) {
      document.getElementById('modalTitle').innerText = 'Edit Expense';
      document.getElementById('formAction').value = 'update';
      document.getElementById('expenseId').value = exp.expense_id;
      document.getElementById('expTitle').value = exp.title;
      document.getElementById('expAmount').value = exp.amount;
      document.getElementById('expDate').value = exp.expense_date;
      document.getElementById('expCategory').value = exp.category_id;
      document.getElementById('expMode').value = exp.payment_mode;
      document.getElementById('expNotes').value = exp.notes || '';
      document.getElementById('expenseModal').classList.remove('hidden');
    }

    function openRecurringModal() {
      document.getElementById('recurringForm').reset();
      document.getElementById('recurringModal').classList.remove('hidden');
    }

    function closeModal(id) {
      document.getElementById(id).classList.add('hidden');
    }

    async function saveExpense(e) {
      e.preventDefault();
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: new FormData(e.target) });
      const data = await res.json();
      if (data.status === 'success') location.reload();
      else alert(data.message || 'Error saving expense');
    }

    async function deleteExpense(id) {
      if (!confirm('Delete this expense record?')) return;
      const fd = new FormData();
      fd.append('action', 'delete');
      fd.append('expense_id', id);
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.status === 'success') location.reload();
    }

    async function saveRecurring(e) {
      e.preventDefault();
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: new FormData(e.target) });
      const data = await res.json();
      if (data.status === 'success') location.reload();
      else alert(data.message || 'Error saving recurring bill');
    }

    async function logRecurringNow(id) {
      const fd = new FormData();
      fd.append('action', 'log_recurring');
      fd.append('recurring_id', id);
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.status === 'success') location.reload();
      else alert(data.message || 'Could not log recurring bill');
    }

    async function deleteRecurring(id) {
      if (!confirm('Delete this recurring bill?')) return;
      const fd = new FormData();
      fd.append('action', 'delete_recurring');
      fd.append('recurring_id', id);
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.status === 'success') location.reload();
    }

    async function editBudget() {
      const val = prompt('Enter new monthly budget (₹):', '<?= $monthly_budget ?>');
      if (!val || isNaN(val)) return;
      const fd = new FormData();
      fd.append('action', 'update_budget');
      fd.append('monthly_budget', val);
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.status === 'success') location.reload();
    }

    async function updateProfile(e) {
      e.preventDefault();
      const alertBox = document.getElementById('profileAlert');
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: new FormData(e.target) });
      const data = await res.json();
      alertBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'bg-rose-50', 'text-rose-700');
      if (data.status === 'success') {
        alertBox.classList.add('bg-emerald-50', 'text-emerald-700');
        alertBox.innerText = data.message;
        setTimeout(() => location.reload(), 900);
      } else {
        alertBox.classList.add('bg-rose-50', 'text-rose-700');
        alertBox.innerText = data.message || 'Could not update profile.';
      }
    }

    async function changePassword(e) {
      e.preventDefault();
      const alertBox = document.getElementById('passwordAlert');
      const res = await fetch('api/expenses_api.php', { method: 'POST', body: new FormData(e.target) });
      const data = await res.json();
      alertBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-700', 'bg-rose-50', 'text-rose-700');
      if (data.status === 'success') {
        alertBox.classList.add('bg-emerald-50', 'text-emerald-700');
        alertBox.innerText = data.message;
        document.getElementById('passwordForm').reset();
      } else {
        alertBox.classList.add('bg-rose-50', 'text-rose-700');
        alertBox.innerText = data.message || 'Could not update password.';
      }
    }

    function filterTable() {
      const q = document.getElementById('searchInput').value.toLowerCase();
      document.querySelectorAll('#expenseTable tbody tr').forEach(tr => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
      });
    }

    renderCharts();
  </script>
</body>
</html>
