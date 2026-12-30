<?php
require_once 'config/db_connect.php';
require_once 'config/demo_seed.php';

if (isset($_GET['instant_demo'])) {
    $demoUser = ensureDemoAccount($pdo);
    $_SESSION['user_id'] = $demoUser['user_id'];
    $_SESSION['user_name'] = $demoUser['full_name'];
    header("Location: dashboard.php");
    exit();
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ExpensifyPro — Smart Expenditure Management System</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { darkMode: 'class' };</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/style.css?v=3" />
  <script>
    if (localStorage.getItem('expensify_theme') === 'dark') document.documentElement.classList.add('dark');
  </script>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen flex flex-col">
  <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
    <div class="absolute -top-40 -right-40 w-96 h-96 rounded-full bg-violet-500/15 blur-3xl"></div>
    <div class="absolute top-1/3 -left-40 w-96 h-96 rounded-full bg-emerald-500/15 blur-3xl"></div>
  </div>

  <header class="sticky top-0 z-30 bg-white/85 dark:bg-slate-900/85 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
      <a href="index.php" class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-violet-600 via-purple-600 to-emerald-500 flex items-center justify-center text-white shadow-md shadow-violet-600/25">
          <i class="fa-solid fa-wallet"></i>
        </div>
        <div>
          <span class="font-extrabold text-lg tracking-tight">Expensify<span class="text-violet-600 dark:text-violet-400">Pro</span></span>
          <span class="hidden sm:inline-block ml-2 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-violet-50 dark:bg-violet-950 text-violet-600 dark:text-violet-300">v7.0</span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600 dark:text-slate-300">
        <a href="#features" class="hover:text-violet-600 dark:hover:text-violet-400 transition">Features</a>
        <a href="#how-it-works" class="hover:text-violet-600 dark:hover:text-violet-400 transition">How It Works</a>
        <a href="#stack" class="hover:text-violet-600 dark:hover:text-violet-400 transition">PHP &amp; MySQL Stack</a>
      </nav>

      <div class="flex items-center gap-3">
        <button onclick="toggleTheme()" class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-amber-400 flex items-center justify-center hover:scale-105 transition" title="Toggle Theme">
          <i class="fa-solid fa-moon dark:hidden"></i>
          <i class="fa-solid fa-sun hidden dark:inline"></i>
        </button>
        <a href="login.php" class="px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:text-violet-600 transition">Log In</a>
        <a href="register.php" class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold shadow-md shadow-violet-600/25 transition">Create Account</a>
      </div>
    </div>
  </header>

  <main class="flex-1">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-12 pb-20 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
      <div class="lg:col-span-6 space-y-6">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-violet-50 dark:bg-violet-950/70 border border-violet-200/80 dark:border-violet-800 text-violet-700 dark:text-violet-300 text-xs font-bold">
          <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
          Full-Stack PHP 8 + MySQL (phpMyAdmin) Financial Suite
        </div>
        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.12]">
          Track Every Rupee. <br/>
          <span class="bg-gradient-to-r from-violet-600 via-fuchsia-500 to-emerald-400 bg-clip-text text-transparent">Master Your Budget.</span>
        </h1>
        <p class="text-base text-slate-600 dark:text-slate-400 max-w-xl leading-relaxed">
          An interactive Expenditure Management System engineered with real-time Chart.js analytics, daily burn-rate forecasting, searchable expense ledgers, account security controls, and one-click CSV exports.
        </p>
        <div class="flex flex-wrap gap-3.5 pt-2">
          <a href="register.php" class="px-6 py-3.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-bold text-sm shadow-lg shadow-violet-600/30 flex items-center gap-2.5 transition">
            Get Started Free <i class="fa-solid fa-arrow-right"></i>
          </a>
          <a href="index.php?instant_demo=1" class="px-6 py-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-emerald-400 font-bold text-sm shadow-sm flex items-center gap-2.5 transition">
            <i class="fa-solid fa-bolt text-amber-500"></i> Launch Demo Dashboard
          </a>
        </div>
        <div class="flex items-center gap-6 pt-2 text-xs text-slate-500 dark:text-slate-400">
          <span class="flex items-center gap-1.5"><i class="fa-solid fa-shield-check text-emerald-500"></i> Bcrypt Secured</span>
          <span class="flex items-center gap-1.5"><i class="fa-solid fa-database text-violet-500"></i> Normalized MySQL Tables</span>
          <span class="flex items-center gap-1.5"><i class="fa-solid fa-file-csv text-amber-500"></i> Instant CSV Reports</span>
        </div>
      </div>

      <div class="lg:col-span-6">
        <div class="fintech-card p-3 sm:p-4 relative">
          <img src="assets/img/hero-analytics.svg" alt="ExpensifyPro Dashboard Analytics Preview" class="w-full h-auto rounded-2xl shadow-lg" />
          <div class="mt-4 grid grid-cols-3 gap-3 text-center">
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/80">
              <p class="text-[11px] text-slate-400 font-semibold">Monthly Pool</p>
              <p class="text-sm font-extrabold text-violet-600 dark:text-violet-400 mt-0.5">₹60,000</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/80">
              <p class="text-[11px] text-slate-400 font-semibold">Active Categories</p>
              <p class="text-sm font-extrabold mt-0.5">7 Buckets</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/80">
              <p class="text-[11px] text-slate-400 font-semibold">Safe Cushion</p>
              <p class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 mt-0.5">48.6% Left</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="features" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 border-t border-slate-200/80 dark:border-slate-800">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">Core Capabilities</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold mt-1">Built for Real Financial Clarity</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">Everything you need to record, analyze, secure, and export personal expenditures.</p>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="fintech-card p-6">
          <div class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-950 text-violet-600 dark:text-violet-400 flex items-center justify-center text-xl mb-4"><i class="fa-solid fa-chart-pie"></i></div>
          <h3 class="font-bold text-base mb-1.5">Interactive Visual Charts</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Compare Budget vs. Actual variance, category distribution, and payment mode splits powered by Chart.js.</p>
        </div>
        <div class="fintech-card p-6">
          <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xl mb-4"><i class="fa-solid fa-shield-halved"></i></div>
          <h3 class="font-bold text-base mb-1.5">Account &amp; Password Security</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Update your profile details, monthly budget target, and bcrypt-encrypted password anytime from the Security tab.</p>
        </div>
        <div class="fintech-card p-6">
          <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xl mb-4"><i class="fa-solid fa-fire-flame-curved"></i></div>
          <h3 class="font-bold text-base mb-1.5">Daily Burn-Rate Forecast</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Automatically calculates your average daily spend and projects 30-day month-end totals before you overspend.</p>
        </div>
      </div>
    </section>

    <section id="how-it-works" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 border-t border-slate-200/80 dark:border-slate-800">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">End-to-End User Journey</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold mt-1">How ExpensifyPro Works</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">From account setup to real-time MySQL budget analytics in four simple steps.</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="fintech-card p-6 relative">
          <span class="w-8 h-8 rounded-full bg-violet-600 text-white font-extrabold text-xs flex items-center justify-center mb-4">01</span>
          <h3 class="font-bold text-sm mb-2">Register &amp; Set Budget</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Create your account with a monthly budget target. PHP automatically seeds 7 balanced spending categories in MySQL.</p>
        </div>

        <div class="fintech-card p-6 relative">
          <span class="w-8 h-8 rounded-full bg-purple-600 text-white font-extrabold text-xs flex items-center justify-center mb-4">02</span>
          <h3 class="font-bold text-sm mb-2">Log Daily Transactions</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Record expenses with category tags and payment modes (UPI, Card, Cash, Net Banking) via AJAX modals without page lag.</p>
        </div>

        <div class="fintech-card p-6 relative">
          <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-extrabold text-xs flex items-center justify-center mb-4">03</span>
          <h3 class="font-bold text-sm mb-2">Monitor Burn &amp; Alerts</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Progress bars shift from green to amber and red as category spend approaches 75%–90% of your allocated limit.</p>
        </div>

        <div class="fintech-card p-6 relative">
          <span class="w-8 h-8 rounded-full bg-amber-500 text-white font-extrabold text-xs flex items-center justify-center mb-4">04</span>
          <h3 class="font-bold text-sm mb-2">Security &amp; CSV Reports</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Manage your account password and profile details in Security, or export formatted CSV ledgers directly from MySQL.</p>
        </div>
      </div>
    </section>

    <section id="stack" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 border-t border-slate-200/80 dark:border-slate-800">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-5 space-y-4">
          <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">System Architecture</span>
          <h2 class="text-2xl sm:text-3xl font-extrabold">PHP 8 + MySQL (phpMyAdmin) Stack</h2>
          <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            Built using a clean 3-tier web architecture: responsive Tailwind + Chart.js frontend, secure PHP PDO REST endpoints, and a normalized InnoDB relational database.
          </p>

          <div class="space-y-2.5 pt-2">
            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
              <div class="w-9 h-9 rounded-lg bg-violet-50 dark:bg-violet-950 text-violet-600 flex items-center justify-center"><i class="fa-brands fa-php text-lg"></i></div>
              <div>
                <p class="text-xs font-bold">PDO Prepared Statements &amp; Sessions</p>
                <p class="text-[11px] text-slate-400">Prevents SQL injection and isolates user data by <code>user_id</code>.</p>
              </div>
            </div>
            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
              <div class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-database"></i></div>
              <div>
                <p class="text-xs font-bold">3 Relational Tables in phpMyAdmin</p>
                <p class="text-[11px] text-slate-400"><code>users</code>, <code>categories</code>, and <code>expenses</code> with foreign keys.</p>
              </div>
            </div>
            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
              <div class="w-9 h-9 rounded-lg bg-amber-50 dark:bg-amber-950 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-lock"></i></div>
              <div>
                <p class="text-xs font-bold">Bcrypt Password &amp; Profile Management</p>
                <p class="text-[11px] text-slate-400">Verified password updates and live profile editing.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="lg:col-span-7">
          <div class="fintech-card p-4">
            <img src="assets/img/architecture-diagram.svg" alt="PHP and MySQL 3-Tier System Architecture Diagram" class="w-full h-auto rounded-xl" />
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="border-t border-slate-200 dark:border-slate-800 py-8 px-4 text-center text-xs text-slate-400">
    ExpensifyPro Expenditure Management System • PHP 8, MySQL (phpMyAdmin), Tailwind CSS &amp; Chart.js
  </footer>

  <script>
    function toggleTheme() {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('expensify_theme', isDark ? 'dark' : 'light');
    }
  </script>
</body>
</html>
