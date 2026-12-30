<?php
require_once 'config/db_connect.php';
require_once 'config/demo_seed.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$prefill_email = isset($_GET['demo']) ? 'demo@expensifypro.in' : '';
$prefill_pass  = isset($_GET['demo']) ? 'password123' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === 'demo@expensifypro.in' && $password === 'password123') {
        $demoUser = ensureDemoAccount($pdo);
        $_SESSION['user_id'] = $demoUser['user_id'];
        $_SESSION['user_name'] = $demoUser['full_name'];
        header("Location: dashboard.php");
        exit();
    }

    $stmt = $pdo->prepare("SELECT user_id, full_name, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['full_name'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password. Try demo@expensifypro.in / password123 or create a new account.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — ExpensifyPro</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { darkMode: 'class' };</script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/style.css?v=3" />
  <script>
    if (localStorage.getItem('expensify_theme') === 'dark') document.documentElement.classList.add('dark');
  </script>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-12 fintech-card overflow-hidden">
    <div class="md:col-span-5 gradient-hero-card p-8 flex flex-col justify-between">
      <div>
        <a href="index.php" class="inline-flex items-center gap-2 text-xs font-bold bg-white/15 px-3 py-1.5 rounded-lg hover:bg-white/25 transition">
          <i class="fa-solid fa-arrow-left"></i> Back to Home
        </a>
        <h2 class="text-2xl font-extrabold mt-8 leading-snug">Welcome Back to ExpensifyPro.</h2>
        <p class="text-xs opacity-85 mt-3 leading-relaxed">Sign in to inspect your monthly budget health, log transactions, and export reports.</p>
      </div>
      <div class="p-4 rounded-xl bg-white/15 text-xs space-y-2">
        <p class="font-bold uppercase tracking-wider text-[10px] opacity-80">Demo Account (Auto-Verified)</p>
        <p>Email: <strong>demo@expensifypro.in</strong></p>
        <p>Pass: <strong>password123</strong></p>
        <a href="index.php?instant_demo=1" class="mt-2 inline-block w-full text-center py-2 rounded-lg bg-white text-violet-700 font-bold text-xs hover:bg-slate-100 transition">
          Instant One-Click Demo Login →
        </a>
      </div>
    </div>

    <div class="md:col-span-7 p-8 flex flex-col justify-center">
      <h1 class="text-2xl font-extrabold">Sign In</h1>
      <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-6">Access your authenticated Expenditure Management dashboard.</p>

      <?php if ($error): ?>
        <div class="mb-4 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-xs font-bold mb-1">Email Address</label>
          <input type="email" name="email" required value="<?= htmlspecialchars($prefill_email) ?>" placeholder="demo@expensifypro.in" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Password</label>
          <input type="password" name="password" required value="<?= htmlspecialchars($prefill_pass) ?>" placeholder="password123" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </div>
        <button type="submit" class="w-full py-3 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-bold text-sm shadow-md shadow-violet-600/25 transition">
          Log In to Dashboard
        </button>
      </form>

      <p class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
        Don't have an account? <a href="register.php" class="font-bold text-violet-600 dark:text-violet-400 hover:underline">Create one free</a>
      </p>
    </div>
  </div>
</body>
</html>
