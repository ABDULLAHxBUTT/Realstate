<?php

function getAccountingDB() {
    global $host, $db_name, $username, $password;
    try {
        return new PDO(
            "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    } catch (PDOException $e) {
        return null;
    }
}

function ensureAccountsAccTable($pdo_acc) {
    $pdo_acc->exec("CREATE TABLE IF NOT EXISTS accounts_acc (
        id BIGINT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        code VARCHAR(50) UNIQUE NOT NULL,
        type VARCHAR(50) NOT NULL,
        balance DECIMAL(15, 2) DEFAULT 0,
        displaySubcategory VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try {
        $pdo_acc->exec("ALTER TABLE accounts_acc ADD COLUMN displaySubcategory VARCHAR(255) AFTER type");
    } catch (Exception $e) {
    }
}

function findAccountId($pdo_acc, $name, $type, $subcategory = null) {
    if ($subcategory !== null) {
        $stmt = $pdo_acc->prepare("SELECT id FROM accounts_acc WHERE LOWER(name) = LOWER(?) AND LOWER(type) = LOWER(?) AND LOWER(COALESCE(displaySubcategory, '')) = LOWER(?) LIMIT 1");
        $stmt->execute([$name, $type, $subcategory]);
    } else {
        $stmt = $pdo_acc->prepare("SELECT id FROM accounts_acc WHERE LOWER(name) = LOWER(?) AND LOWER(type) = LOWER(?) LIMIT 1");
        $stmt->execute([$name, $type]);
    }
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : null;
}

function createAccount($pdo_acc, $name, $type, $subcategory) {
    ensureAccountsAccTable($pdo_acc);

    $stmt = $pdo_acc->query("SELECT id, code, type FROM accounts_acc ORDER BY id");
    $accounts = $stmt->fetchAll();

    $next_id = 1;
    $next_code = strtolower($type) === 'asset' ? 1001 : (strtolower($type) === 'capital' ? 3001 : 2001);
    if (!empty($accounts)) {
        $next_id = max(array_column($accounts, 'id')) + 1;
        $type_accounts = array_filter($accounts, function ($a) use ($type) {
            return strtolower($a['type'] ?? '') === strtolower($type);
        });
        if (!empty($type_accounts)) {
            $codes = array_map(function ($a) {
                return intval($a['code']);
            }, $type_accounts);
            $next_code = max($codes) + 1;
        }
    }

    $acc_stmt = $pdo_acc->prepare("INSERT INTO accounts_acc (id, name, code, type, displaySubcategory, balance) VALUES (?, ?, ?, ?, ?, 0.00)");
    $acc_stmt->execute([$next_id, $name, (string)$next_code, $type, $subcategory]);

    return $next_id;
}

function nextTransactionId($pdo_acc) {
    $stmt = $pdo_acc->query("SELECT MAX(id) as max_id FROM transactions_acc");
    $row = $stmt->fetch();
    return (int)($row['max_id'] ?? 0) + 1;
}

function insertAccountingTransaction($pdo_acc, $date, $description, $debitAccountId, $creditAccountId, $amount, $reference = null) {
    $next_id = nextTransactionId($pdo_acc);
    $stmt = $pdo_acc->prepare("INSERT INTO transactions_acc (id, date, description, debitAccountId, creditAccountId, amount, reference) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$next_id, $date, $description, $debitAccountId, $creditAccountId, $amount, $reference]);
    return $next_id;
}

function applyTransactionBalances($pdo_acc, $debitAccountId, $creditAccountId, $amount) {
    $amt = (float)$amount;
    if ($amt <= 0) {
        return;
    }
    $pdo_acc->prepare('UPDATE accounts_acc SET balance = balance + ? WHERE id = ?')->execute([$amt, (int)$debitAccountId]);
    $pdo_acc->prepare('UPDATE accounts_acc SET balance = balance - ? WHERE id = ?')->execute([$amt, (int)$creditAccountId]);
}

function findVendorAccountId($pdo_acc, $vendorName) {
    $id = findAccountId($pdo_acc, $vendorName, 'liability', 'Vendor');
    if (!$id) {
        $id = findAccountId($pdo_acc, $vendorName, 'liability');
    }
    return $id;
}

/** Amount still owed to vendor (expenses credited minus payments debited). */
function getVendorPayableBalance($pdo_acc, $vendorAccountId) {
    if ((int)$vendorAccountId <= 0) {
        return 0.0;
    }
    $stmt = $pdo_acc->prepare("SELECT
        COALESCE(SUM(CASE WHEN creditAccountId = ? THEN amount ELSE 0 END), 0) -
        COALESCE(SUM(CASE WHEN debitAccountId = ? THEN amount ELSE 0 END), 0) AS payable
        FROM transactions_acc
        WHERE debitAccountId = ? OR creditAccountId = ?");
    $vid = (int)$vendorAccountId;
    $stmt->execute([$vid, $vid, $vid, $vid]);
    return (float)$stmt->fetchColumn();
}

function syncVendorPayment($pdo_acc, $vendorName, $paymentDate, $amount, $paymentAccountId, $reference = null) {
    ensureAccountsAccTable($pdo_acc);
    $vendor_acc_id = findVendorAccountId($pdo_acc, $vendorName);
    if (!$vendor_acc_id) {
        throw new RuntimeException('Vendor ka accounting account nahi mila: ' . $vendorName);
    }
    if ((int)$paymentAccountId <= 0) {
        throw new RuntimeException('Payment account select karein.');
    }
    $pay_acc = $pdo_acc->prepare('SELECT id FROM accounts_acc WHERE id = ? AND LOWER(type) = \'asset\' LIMIT 1');
    $pay_acc->execute([(int)$paymentAccountId]);
    if (!$pay_acc->fetch()) {
        throw new RuntimeException('Invalid payment account.');
    }

    $desc = 'Vendor Payment - ' . $vendorName;
    $ref = $reference ? trim($reference) : ('VPAY-' . date('YmdHis'));
    $txId = insertAccountingTransaction(
        $pdo_acc,
        $paymentDate,
        $desc,
        $vendor_acc_id,
        (int)$paymentAccountId,
        (float)$amount,
        $ref
    );
    applyTransactionBalances($pdo_acc, $vendor_acc_id, (int)$paymentAccountId, (float)$amount);
    return $txId;
}

function findInvestorAccountId($pdo_acc, $investorName) {
    $id = findAccountId($pdo_acc, $investorName, 'liability', 'Investor');
    if (!$id) {
        $id = findAccountId($pdo_acc, $investorName, 'liability');
    }
    return $id;
}

function syncInvestorPayment($pdo_acc, $investorName, $paymentDate, $amount, $paymentAccountId, $reference = null) {
    ensureAccountsAccTable($pdo_acc);
    $investor_acc_id = findInvestorAccountId($pdo_acc, $investorName);
    if (!$investor_acc_id) {
        throw new RuntimeException('Investor ka accounting account nahi mila: ' . $investorName);
    }
    if ((int)$paymentAccountId <= 0) {
        throw new RuntimeException('Payment account select karein.');
    }
    $pay_acc = $pdo_acc->prepare('SELECT id FROM accounts_acc WHERE id = ? AND LOWER(type) = \'asset\' LIMIT 1');
    $pay_acc->execute([(int)$paymentAccountId]);
    if (!$pay_acc->fetch()) {
        throw new RuntimeException('Invalid payment account.');
    }

    $desc = 'Investor Payment - ' . $investorName;
    $ref = $reference ? trim($reference) : ('IPAY-' . date('YmdHis'));
    $txId = insertAccountingTransaction(
        $pdo_acc,
        $paymentDate,
        $desc,
        $investor_acc_id,
        (int)$paymentAccountId,
        (float)$amount,
        $ref
    );
    applyTransactionBalances($pdo_acc, $investor_acc_id, (int)$paymentAccountId, (float)$amount);
    return $txId;
}

function deleteAccountingTransaction($pdo_acc, $transaction_id) {
    if ($transaction_id <= 0) {
        return;
    }
    $stmt = $pdo_acc->prepare("DELETE FROM transactions_acc WHERE id = ? LIMIT 1");
    $stmt->execute([$transaction_id]);
}

function reverseAccountingTransaction($pdo_acc, $transaction_id) {
    if ($transaction_id <= 0) {
        return;
    }
    $stmt = $pdo_acc->prepare('SELECT debitAccountId, creditAccountId, amount FROM transactions_acc WHERE id = ? LIMIT 1');
    $stmt->execute([$transaction_id]);
    $tx = $stmt->fetch();
    if ($tx) {
        $amt = (float)$tx['amount'];
        $pdo_acc->prepare('UPDATE accounts_acc SET balance = balance - ? WHERE id = ?')->execute([$amt, (int)$tx['debitAccountId']]);
        $pdo_acc->prepare('UPDATE accounts_acc SET balance = balance + ? WHERE id = ?')->execute([$amt, (int)$tx['creditAccountId']]);
    }
    deleteAccountingTransaction($pdo_acc, $transaction_id);
}

function findBookingReceivableTransaction($pdo_acc, $customer_name, $flat_desc, $booking_date, $amount) {
    $customer_acc_id = findCustomerAccountId($pdo_acc, $customer_name);
    $sales_id = getOrCreateBookingSalesAccount($pdo_acc);
    if (!$customer_acc_id || !$sales_id || $amount <= 0) {
        return 0;
    }
    $desc_pattern = 'Booking Receivable%' . $flat_desc . '%';
    $stmt = $pdo_acc->prepare('SELECT id FROM transactions_acc WHERE description LIKE ? AND debitAccountId = ? AND creditAccountId = ? AND amount = ? AND date = ? LIMIT 1');
    $stmt->execute([$desc_pattern, $customer_acc_id, $sales_id, $amount, $booking_date]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : 0;
}

function findDownPaymentTransaction($pdo_acc, $customer_name, $flat_desc, $booking_date, $amount) {
    $customer_acc_id = findCustomerAccountId($pdo_acc, $customer_name);
    if (!$customer_acc_id || $amount <= 0) {
        return 0;
    }
    $desc_pattern = 'Down Payment%' . $flat_desc . '%';
    $stmt = $pdo_acc->prepare('SELECT id FROM transactions_acc WHERE description LIKE ? AND creditAccountId = ? AND amount = ? AND date = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$desc_pattern, $customer_acc_id, $amount, $booking_date]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : 0;
}

function buildBookingFlatDesc(array $booking) {
    return ($booking['property_name'] ?? 'Property') . ' - Flat ' . ($booking['unit_number'] ?? '');
}

function deleteBookingFully(PDO $pdo, PDO $pdo_acc, int $bookingId) {
    $stmt = $pdo->prepare("SELECT b.*, c.name AS customer_name, p.title AS property_name, pu.unit_number
        FROM bookings b
        LEFT JOIN customers c ON b.customer_id = c.id
        LEFT JOIN properties p ON b.property_id = p.id
        LEFT JOIN property_units pu ON b.flat_id = pu.id
        WHERE b.id = ? LIMIT 1");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    if (!$booking) {
        throw new RuntimeException('Booking not found.');
    }

    $flat_desc = buildBookingFlatDesc($booking);
    $customer_name = $booking['customer_name'] ?? '';

    $inst_stmt = $pdo->prepare('SELECT * FROM booking_installments WHERE booking_id = ? ORDER BY installment_number DESC, id DESC');
    $inst_stmt->execute([$bookingId]);
    $installments = $inst_stmt->fetchAll();

    foreach ($installments as $installment) {
        reverseInstallmentAccounting($pdo_acc, $installment, $customer_name, $flat_desc);
    }
    $pdo->prepare('DELETE FROM booking_installments WHERE booking_id = ?')->execute([$bookingId]);

    $down_amount = (float)($booking['down_payment_amount'] ?? 0);
    if ($down_amount > 0) {
        $down_tx = findDownPaymentTransaction($pdo_acc, $customer_name, $flat_desc, $booking['booking_date'], $down_amount);
        if ($down_tx > 0) {
            reverseAccountingTransaction($pdo_acc, $down_tx);
        }
    }

    $total_price = (float)($booking['total_selling_price'] ?? 0);
    $recv_tx = findBookingReceivableTransaction($pdo_acc, $customer_name, $flat_desc, $booking['booking_date'], $total_price);
    if ($recv_tx > 0) {
        reverseAccountingTransaction($pdo_acc, $recv_tx);
    }

    $pdo->prepare('DELETE FROM bookings WHERE id = ?')->execute([$bookingId]);

    if (!empty($booking['flat_id'])) {
        $pdo->prepare("UPDATE property_units SET status = 'Available' WHERE id = ?")->execute([(int)$booking['flat_id']]);
    }
}

function findInstallmentAccountingTransaction($pdo_acc, $customer_name, $flat_desc, $payment_date, $amount, $payment_account_id, $installment_label) {
    $customer_acc_id = findCustomerAccountId($pdo_acc, $customer_name);
    if (!$customer_acc_id) {
        return 0;
    }
    $desc = 'Installment (' . $installment_label . ') - ' . $flat_desc;
    $ref = 'INST-' . $installment_label;
    $stmt = $pdo_acc->prepare("SELECT id FROM transactions_acc WHERE description = ? AND reference = ? AND debitAccountId = ? AND creditAccountId = ? AND amount = ? AND date = ? LIMIT 1");
    $stmt->execute([$desc, $ref, (int)$payment_account_id, $customer_acc_id, $amount, $payment_date]);
    $row = $stmt->fetch();
    return $row ? (int)$row['id'] : 0;
}

function getOrCreateBookingSalesAccount($pdo_acc) {
    $existing = findAccountId($pdo_acc, 'Property Booking Sales', 'capital', 'Booking Sales');
    if ($existing) {
        return $existing;
    }
    return createAccount($pdo_acc, 'Property Booking Sales', 'capital', 'Booking Sales');
}

function ensureDefaultCashBankAccounts($pdo_acc) {
    ensureAccountsAccTable($pdo_acc);
    
    // Check and create Cash account
    $cash_id = findAccountId($pdo_acc, 'Cash', 'asset', 'Cash');
    if (!$cash_id) {
        $cash_id = createAccount($pdo_acc, 'Cash', 'asset', 'Cash');
    }
    
    // Check and create Bank account
    $bank_id = findAccountId($pdo_acc, 'Bank', 'asset', 'Bank');
    if (!$bank_id) {
        $bank_id = createAccount($pdo_acc, 'Bank', 'asset', 'Bank');
    }
    
    return [$cash_id, $bank_id];
}

function getCashBankAccounts($pdo_acc) {
    ensureAccountsAccTable($pdo_acc);
    ensureDefaultCashBankAccounts($pdo_acc); // Ensure Cash and Bank exist
    
    $stmt = $pdo_acc->query("SELECT id, name, code, type, displaySubcategory FROM accounts_acc WHERE LOWER(type) = 'asset' ORDER BY code ASC");
    $rows = $stmt->fetchAll();
    $accounts = [];
    foreach ($rows as $row) {
        $sub = strtolower(trim($row['displaySubcategory'] ?? ''));
        $name = strtolower(trim($row['name'] ?? ''));
        $isCashBank = in_array($sub, ['cash', 'bank', 'cash & bank', 'cash and bank'], true)
            || in_array($name, ['cash', 'bank'], true)
            || str_contains($sub, 'cash')
            || str_contains($sub, 'bank');
        if ($isCashBank) {
            $accounts[] = $row;
        }
    }
    return $accounts;
}

function ensureBookingInstallmentsTable($pdo) {
    if ($pdo === null) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS booking_installments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,
        installment_number INT NOT NULL,
        installment_month DATE NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        payment_date DATE NOT NULL,
        payment_account_id BIGINT NOT NULL,
        payment_account_name VARCHAR(255) DEFAULT NULL,
        accounting_tx_id BIGINT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (booking_id),
        INDEX (payment_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try {
        $pdo->exec("ALTER TABLE booking_installments ADD COLUMN accounting_tx_id BIGINT DEFAULT NULL AFTER payment_account_name");
    } catch (Exception $e) {
    }
}

function syncBookingAccounting($pdo_acc, $customer_name, $flat_desc, $booking_date, $total_price, $down_amount, $payment_account_name) {
    ensureAccountsAccTable($pdo_acc);

    $payment_acc_id = findAccountId($pdo_acc, $payment_account_name, 'asset');
    if (!$payment_acc_id) {
        $payment_acc_id = createAccount($pdo_acc, $payment_account_name, 'asset', 'Cash & Bank');
    }

    $customer_acc_id = findCustomerAccountId($pdo_acc, $customer_name);
    if (!$customer_acc_id) {
        $customer_acc_id = createAccount($pdo_acc, $customer_name, 'asset', 'Customer');
    }

    $booking_sales_acc_id = getOrCreateBookingSalesAccount($pdo_acc);

    if (!$customer_acc_id || !$booking_sales_acc_id || $total_price <= 0) {
        return;
    }

    insertAccountingTransaction(
        $pdo_acc,
        $booking_date,
        'Booking Receivable: ' . $customer_name . ' - ' . $flat_desc . ' - Total Price: Rs ' . number_format($total_price, 2),
        $customer_acc_id,
        $booking_sales_acc_id,
        $total_price
    );
    applyTransactionBalances($pdo_acc, $customer_acc_id, $booking_sales_acc_id, $total_price);

    if ($down_amount > 0 && $payment_acc_id) {
        insertAccountingTransaction(
            $pdo_acc,
            $booking_date,
            'Down Payment: ' . $customer_name . ' - ' . $flat_desc . ' - Amount: Rs ' . number_format($down_amount, 2) . ' (Paid via ' . $payment_account_name . ')',
            $payment_acc_id,
            $customer_acc_id,
            $down_amount
        );
        applyTransactionBalances($pdo_acc, $payment_acc_id, $customer_acc_id, $down_amount);
    }
}

function syncInstallmentAccounting($pdo_acc, $customer_name, $flat_desc, $payment_date, $amount, $payment_account_id, $installment_label) {
    $customer_acc_id = findCustomerAccountId($pdo_acc, $customer_name);
    if (!$customer_acc_id) {
        throw new RuntimeException('Customer accounting account not found for ' . $customer_name);
    }

    $txId = insertAccountingTransaction(
        $pdo_acc,
        $payment_date,
        'Installment (' . $installment_label . ') - ' . $flat_desc,
        (int)$payment_account_id,
        $customer_acc_id,
        $amount,
        'INST-' . $installment_label
    );
    applyTransactionBalances($pdo_acc, (int)$payment_account_id, $customer_acc_id, (float)$amount);
    return $txId;
}

function getCustomerAccountingAccount($pdo_acc, $customer_name) {
    ensureAccountsAccTable($pdo_acc);
    $id = findCustomerAccountId($pdo_acc, $customer_name);
    if (!$id) {
        return null;
    }
    $stmt = $pdo_acc->prepare("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function findCustomerAccountId($pdo_acc, $customerName) {
    $id = findAccountId($pdo_acc, $customerName, 'asset', 'Customer');
    if (!$id) {
        $id = findAccountId($pdo_acc, $customerName, 'asset');
    }
    return $id;
}

/** Amount customer still owes (bookings debited minus payments credited). */
function getCustomerReceivableBalance($pdo_acc, $customerAccountId) {
    if ((int)$customerAccountId <= 0) {
        return 0.0;
    }
    $stmt = $pdo_acc->prepare("SELECT
        COALESCE(SUM(CASE WHEN debitAccountId = ? THEN amount ELSE 0 END), 0) -
        COALESCE(SUM(CASE WHEN creditAccountId = ? THEN amount ELSE 0 END), 0) AS receivable
        FROM transactions_acc
        WHERE debitAccountId = ? OR creditAccountId = ?");
    $cid = (int)$customerAccountId;
    $stmt->execute([$cid, $cid, $cid, $cid]);
    return (float)$stmt->fetchColumn();
}

function computeNextInstallmentMonth($booking_date, $paid_count) {
    $base = new DateTime($booking_date);
    $base->modify('first day of this month');
    $base->modify('+' . ($paid_count + 1) . ' month');
    return $base->format('Y-m-01');
}

function formatInstallmentMonthLabel($month_date) {
    return date('F Y', strtotime($month_date));
}

function renumberBookingInstallments($pdo, $booking_id) {
    $stmt = $pdo->prepare("SELECT id FROM booking_installments WHERE booking_id = ? ORDER BY installment_number ASC, payment_date ASC, id ASC");
    $stmt->execute([$booking_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $num = 1;
    $upd = $pdo->prepare("UPDATE booking_installments SET installment_number = ? WHERE id = ? AND booking_id = ?");
    foreach ($rows as $id) {
        $upd->execute([$num++, $id, $booking_id]);
    }
}

function reverseInstallmentAccounting($pdo_acc, $installment, $customer_name, $flat_desc) {
    $tx_id = (int)($installment['accounting_tx_id'] ?? 0);
    if ($tx_id > 0) {
        reverseAccountingTransaction($pdo_acc, $tx_id);
        return;
    }
    $month_label = formatInstallmentMonthLabel($installment['installment_month']);
    $tx_id = findInstallmentAccountingTransaction(
        $pdo_acc,
        $customer_name,
        $flat_desc,
        $installment['payment_date'],
        (float)$installment['amount'],
        (int)$installment['payment_account_id'],
        $month_label
    );
    if ($tx_id > 0) {
        reverseAccountingTransaction($pdo_acc, $tx_id);
    }
}
