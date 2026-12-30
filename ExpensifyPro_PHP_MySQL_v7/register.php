<?php
require_once 'config/db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $budget    = floatval($_POST['monthly_budget'] ?? 50000);

    if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = "Please enter a valid name, email address, and a password of at least 6 characters.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "An account with this email already exists. Please log in.";
        } else {
            $pdo->beginTransaction();
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, monthly_budget) VALUES (?, ?, ?, ?)");
                $ins->execute([$full_name, $email, $hash, $budget]);
                $user_id = $pdo->lastInsertId();

                $defaults = [
                    ['Housing & Rent', round($budget * 0.35, 2), '#7c3aed'],
                    ['Food & Dining', round($budget * 0.15, 2), '#f59e0b'],
                    ['Transportation', round($budget * 0.10, 2), '#06b6d4'],
                    ['Utilities & Bills', round($budget * 0.12, 2), '#10b981'],
                    ['Shopping', round($budget * 0.12, 2), '#ec4899'],
                    ['Health & Fitness', round($budget * 0.08, 2), '#ef4444'],
                    ['Entertainment', round($budget * 0.08, 2), '#8b5cf6']
                ];
                $catStmt = $pdo->prepare("INSERT INTO categories (user_id, name, monthly_limit, color_hex) VALUES (?, ?, ?, ?)");
                foreach ($defaults as $c) {
                    $catStmt->execute([$user_id, $c[0], $c[1], $c[2]]);
                }

                $pdo->commit();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $full_name;
                header("Location: dashboard.php?welcome=1");
                exit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Account — ExpensifyPro</title>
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
        <h2 class="text-2xl font-extrabold mt-8 leading-snug">Start Managing Your Money Smarter.</h2>
        <p class="text-xs opacity-85 mt-3 leading-relaxed">Create your personal workspace in seconds. Default categories and budget limits are configured automatically.</p>
      </div>
      <div class="space-y-2.5 text-xs pt-8">
        <div class="flex items-center gap-2"><i class="fa-solid fa-circle-check"></i> Encrypted bcrypt passwords</div>
        <div class="flex items-center gap-2"><i class="fa-solid fa-circle-check"></i> 7 pre-configured expense categories</div>
        <div class="flex items-center gap-2"><i class="fa-solid fa-circle-check"></i> Instant CSV & visual analytics</div>
      </div>
    </div>

    <div class="md:col-span-7 p-8">
      <h1 class="text-2xl font-extrabold">Create Account</h1>
      <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-6">Fill in your details below to open your dashboard.</p>

      <?php if ($error): ?>
        <div class="mb-4 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-xs font-bold mb-1">Full Name</label>
          <input type="text" name="full_name" required placeholder="e.g., Manisha Barakambe" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Email Address</label>
          <input type="email" name="email" required placeholder="you@example.com" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Monthly Budget Target (₹)</label>
          <input type="number" name="monthly_budget" required min="1000" step="500" value="50000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Password (min 6 chars)</label>
          <input type="password" name="password" required minlength="6" placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </div>
        <button type="submit" class="w-full py-3 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-bold text-sm shadow-md shadow-violet-600/20 transition">
          Create Account & Enter Dashboard
        </button>
      </form>

      <p class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
        Already have an account? <a href="login.php" class="font-bold text-violet-600 dark:text-violet-400 hover:underline">Log in here</a>
      </p>
    </div>
  </div>
</body>
</html>
