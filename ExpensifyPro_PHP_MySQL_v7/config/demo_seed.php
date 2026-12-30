<?php
function ensureDemoAccount(PDO $pdo): array {
    $email = 'demo@expensifypro.in';
    $stmt = $pdo->prepare("SELECT user_id, full_name, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $freshHash = password_hash('password123', PASSWORD_BCRYPT);

    if (!$user) {
        $pdo->prepare("INSERT INTO users (full_name, email, password_hash, monthly_budget) VALUES ('Manisha Barakambe', ?, ?, 60000.00)")
            ->execute([$email, $freshHash]);
        $uid = (int)$pdo->lastInsertId();
    } else {
        $uid = (int)$user['user_id'];
        if (!password_verify('password123', $user['password_hash'])) {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?")->execute([$freshHash, $uid]);
        }
    }

    $catCheck = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE user_id = ?");
    $catCheck->execute([$uid]);
    if ((int)$catCheck->fetchColumn() === 0) {
        $defaults = [
            ['Housing & Rent', 20000.00, '#7c3aed'],
            ['Food & Dining', 9000.00, '#f59e0b'],
            ['Transportation', 6000.00, '#06b6d4'],
            ['Utilities & Bills', 6500.00, '#10b981'],
            ['Shopping', 7500.00, '#ec4899'],
            ['Health & Fitness', 4500.00, '#ef4444'],
            ['Entertainment', 4000.00, '#8b5cf6']
        ];
        $insCat = $pdo->prepare("INSERT INTO categories (user_id, name, monthly_limit, color_hex) VALUES (?, ?, ?, ?)");
        foreach ($defaults as $c) {
            $insCat->execute([$uid, $c[0], $c[1], $c[2]]);
        }
    }

    $cats = $pdo->prepare("SELECT category_id, name FROM categories WHERE user_id = ? ORDER BY category_id ASC");
    $cats->execute([$uid]);
    $catRows = $cats->fetchAll();

    $expCheck = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE user_id = ?");
    $expCheck->execute([$uid]);
    if ((int)$expCheck->fetchColumn() === 0 && count($catRows) >= 7) {
        $ym = date('Y-m');
        $samples = [
            [$catRows[0]['category_id'], 'Monthly Apartment Rent', 16500.00, "$ym-02", 'Net Banking', 'Monthly house rent'],
            [$catRows[3]['category_id'], 'Electricity & Broadband Bill', 2450.00, "$ym-05", 'UPI', 'MSEDCL + Fiber internet'],
            [$catRows[1]['category_id'], 'Weekly Organic Groceries', 2890.00, "$ym-07", 'UPI', 'Fresh vegetables and staples'],
            [$catRows[2]['category_id'], 'EV Charging & Metro Pass', 1420.00, "$ym-09", 'UPI', 'Commute pass'],
            [$catRows[4]['category_id'], 'Technical Books & Desk Lamp', 3250.00, "$ym-11", 'Credit Card', 'Study setup'],
            [$catRows[5]['category_id'], 'Gym Membership Renewal', 1800.00, "$ym-12", 'Debit Card', 'Monthly fitness'],
            [$catRows[1]['category_id'], 'Team Dinner & Coffee', 1640.00, "$ym-14", 'UPI', 'Group project celebration'],
            [$catRows[6]['category_id'], 'Cloud Storage & OTT Bundle', 899.00, "$ym-15", 'Credit Card', 'Monthly subscriptions']
        ];
        $insExp = $pdo->prepare("INSERT INTO expenses (user_id, category_id, title, amount, expense_date, payment_mode, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($samples as $s) {
            $insExp->execute([$uid, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5]]);
        }
    }

    // Ensure recurring_bills table exists & seed sample bills if empty
    $pdo->exec("CREATE TABLE IF NOT EXISTS `recurring_bills` (
        `recurring_id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `category_id` INT NOT NULL,
        `title` VARCHAR(150) NOT NULL,
        `amount` DECIMAL(12,2) NOT NULL,
        `billing_cycle` ENUM('Monthly','Weekly','Quarterly','Yearly') DEFAULT 'Monthly',
        `next_due_date` DATE NOT NULL,
        `payment_mode` ENUM('UPI','Credit Card','Debit Card','Cash','Net Banking') DEFAULT 'UPI',
        `is_active` TINYINT(1) DEFAULT 1,
        CONSTRAINT `fk_recurring_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
        CONSTRAINT `fk_recurring_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`category_id`) ON DELETE RESTRICT
    ) ENGINE=InnoDB");

    $recCheck = $pdo->prepare("SELECT COUNT(*) FROM recurring_bills WHERE user_id = ?");
    $recCheck->execute([$uid]);
    if ((int)$recCheck->fetchColumn() === 0 && count($catRows) >= 7) {
        $nextYm = date('Y-m', strtotime('+1 month'));
        $recSamples = [
            [$catRows[0]['category_id'], 'Apartment Rent Auto-Pay', 16500.00, 'Monthly', "$nextYm-02", 'Net Banking'],
            [$catRows[3]['category_id'], 'Fiber Broadband & Electricity', 2450.00, 'Monthly', "$nextYm-05", 'UPI'],
            [$catRows[5]['category_id'], 'Gym Membership Plan', 1800.00, 'Monthly', "$nextYm-12", 'Debit Card'],
            [$catRows[6]['category_id'], 'Cloud & Streaming Bundle', 899.00, 'Monthly', "$nextYm-15", 'Credit Card']
        ];
        $insRec = $pdo->prepare("INSERT INTO recurring_bills (user_id, category_id, title, amount, billing_cycle, next_due_date, payment_mode, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        foreach ($recSamples as $r) {
            $insRec->execute([$uid, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5]]);
        }
    }

    $nameStmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
    $nameStmt->execute([$uid]);
    $currentName = $nameStmt->fetchColumn() ?: 'Manisha Barakambe';

    return ['user_id' => $uid, 'full_name' => $currentName];
}
?>
