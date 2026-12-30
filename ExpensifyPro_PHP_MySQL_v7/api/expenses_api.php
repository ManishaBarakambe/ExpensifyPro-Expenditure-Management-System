<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
        $payment_mode = $_POST['payment_mode'] ?? 'UPI';
        $notes = trim($_POST['notes'] ?? '');

        if ($title === '' || $amount <= 0 || $category_id <= 0) {
            throw new Exception("Please enter a valid title, amount, and category.");
        }

        $stmt = $pdo->prepare("INSERT INTO expenses (user_id, category_id, title, amount, expense_date, payment_mode, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $category_id, $title, $amount, $expense_date, $payment_mode, $notes]);
        echo json_encode(['status' => 'success', 'expense_id' => $pdo->lastInsertId()]);

    } elseif ($action === 'update') {
        $expense_id = intval($_POST['expense_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
        $payment_mode = $_POST['payment_mode'] ?? 'UPI';
        $notes = trim($_POST['notes'] ?? '');

        $stmt = $pdo->prepare("UPDATE expenses SET title = ?, amount = ?, category_id = ?, expense_date = ?, payment_mode = ?, notes = ? WHERE expense_id = ? AND user_id = ?");
        $stmt->execute([$title, $amount, $category_id, $expense_date, $payment_mode, $notes, $expense_id, $user_id]);
        echo json_encode(['status' => 'success']);

    } elseif ($action === 'delete') {
        $expense_id = intval($_POST['expense_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM expenses WHERE expense_id = ? AND user_id = ?");
        $stmt->execute([$expense_id, $user_id]);
        echo json_encode(['status' => 'success']);

    } elseif ($action === 'add_recurring') {
        $title = trim($_POST['title'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $billing_cycle = $_POST['billing_cycle'] ?? 'Monthly';
        $next_due_date = $_POST['next_due_date'] ?? date('Y-m-d', strtotime('+1 month'));
        $payment_mode = $_POST['payment_mode'] ?? 'UPI';

        if ($title === '' || $amount <= 0 || $category_id <= 0) {
            throw new Exception("Please enter a valid recurring bill title, amount, and category.");
        }

        $stmt = $pdo->prepare("INSERT INTO recurring_bills (user_id, category_id, title, amount, billing_cycle, next_due_date, payment_mode, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$user_id, $category_id, $title, $amount, $billing_cycle, $next_due_date, $payment_mode]);
        echo json_encode(['status' => 'success', 'recurring_id' => $pdo->lastInsertId()]);

    } elseif ($action === 'delete_recurring') {
        $recurring_id = intval($_POST['recurring_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM recurring_bills WHERE recurring_id = ? AND user_id = ?");
        $stmt->execute([$recurring_id, $user_id]);
        echo json_encode(['status' => 'success']);

    } elseif ($action === 'log_recurring') {
        $recurring_id = intval($_POST['recurring_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM recurring_bills WHERE recurring_id = ? AND user_id = ?");
        $stmt->execute([$recurring_id, $user_id]);
        $bill = $stmt->fetch();
        if (!$bill) throw new Exception("Recurring bill not found.");

        $pdo->beginTransaction();
        $ins = $pdo->prepare("INSERT INTO expenses (user_id, category_id, title, amount, expense_date, payment_mode, notes) VALUES (?, ?, ?, ?, CURDATE(), ?, ?)");
        $ins->execute([$user_id, $bill['category_id'], $bill['title'], $bill['amount'], $bill['payment_mode'], 'Logged from Recurring Bills']);

        $intervalMap = [
            'Weekly' => '+7 days',
            'Monthly' => '+1 month',
            'Quarterly' => '+3 months',
            'Yearly' => '+1 year'
        ];
        $shift = $intervalMap[$bill['billing_cycle']] ?? '+1 month';
        $nextDate = date('Y-m-d', strtotime($bill['next_due_date'] . ' ' . $shift));
        $upd = $pdo->prepare("UPDATE recurring_bills SET next_due_date = ? WHERE recurring_id = ? AND user_id = ?");
        $upd->execute([$nextDate, $recurring_id, $user_id]);
        $pdo->commit();

        echo json_encode(['status' => 'success']);

    } elseif ($action === 'update_budget') {
        $budget = floatval($_POST['monthly_budget'] ?? 0);
        if ($budget <= 0) throw new Exception("Budget must be greater than zero.");
        $stmt = $pdo->prepare("UPDATE users SET monthly_budget = ? WHERE user_id = ?");
        $stmt->execute([$budget, $user_id]);
        echo json_encode(['status' => 'success']);

    } elseif ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $monthly_budget = floatval($_POST['monthly_budget'] ?? 0);

        if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $monthly_budget <= 0) {
            throw new Exception("Please provide a valid name, email address, and monthly budget.");
        }

        $chk = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $chk->execute([$email, $user_id]);
        if ($chk->fetch()) {
            throw new Exception("This email address is already used by another account.");
        }

        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, monthly_budget = ? WHERE user_id = ?");
        $stmt->execute([$full_name, $email, $monthly_budget, $user_id]);
        $_SESSION['user_name'] = $full_name;
        echo json_encode(['status' => 'success', 'message' => 'Profile details updated successfully!']);

    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (strlen($new_password) < 6) {
            throw new Exception("New password must be at least 6 characters long.");
        }
        if ($new_password !== $confirm_password) {
            throw new Exception("New password and confirmation do not match.");
        }

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($current_password, $row['password_hash'])) {
            throw new Exception("Current password is incorrect.");
        }

        $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $upd->execute([$new_hash, $user_id]);
        echo json_encode(['status' => 'success', 'message' => 'Password changed successfully!']);

    } else {
        throw new Exception("Unsupported action.");
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
