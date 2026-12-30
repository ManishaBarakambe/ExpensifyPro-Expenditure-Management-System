<?php
require_once 'config/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$month = $_GET['month'] ?? date('Y-m');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="ExpensifyPro_' . $month . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Expense ID', 'Date', 'Title', 'Category', 'Payment Mode', 'Amount (INR)', 'Notes']);

$sql = "SELECT e.expense_id, e.expense_date, e.title, c.name AS category_name, e.payment_mode, e.amount, e.notes
        FROM expenses e
        JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id = ? AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?
        ORDER BY e.expense_date DESC, e.expense_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id, $month]);

while ($row = $stmt->fetch()) {
    fputcsv($output, [
        $row['expense_id'],
        $row['expense_date'],
        $row['title'],
        $row['category_name'],
        $row['payment_mode'],
        number_format((float)$row['amount'], 2, '.', ''),
        $row['notes'] ?? ''
    ]);
}
fclose($output);
exit();
?>
