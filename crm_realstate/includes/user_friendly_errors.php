<?php

/**
 * Turn database errors into messages clients can understand (Roman Urdu + simple English).
 */
function friendlyDeleteError(Throwable $e, string $entityKey = 'record') {
    return friendlyDbError($e, 'delete', $entityKey);
}

function friendlyDbError(Throwable $e, string $action = 'save', string $entityKey = 'record') {
    if (!($e instanceof PDOException)) {
        return 'Kuch masla ho gaya. Dobara try karein.';
    }

    $msg = $e->getMessage();
    $code = (string)$e->getCode();

    if ($code === '23000' || stripos($msg, 'foreign key constraint') !== false || stripos($msg, '1451') !== false) {
        if ($action === 'delete') {
            $blocking = parseFkBlockingTable($msg);
            return buildFkDeleteMessage($entityKey, $blocking);
        }
        return 'Related record missing ya linked data ki wajah se save nahi ho sakta. Pehle linked entries check karein.';
    }

    if (stripos($msg, '1452') !== false) {
        return 'Linked record missing hai. Pehle related data add ya select karein.';
    }

    if (stripos($msg, '1062') !== false || stripos($msg, 'Duplicate entry') !== false) {
        return 'Yeh record pehle se maujood hai (duplicate).';
    }

    if ($action === 'delete') {
        return entityDeleteIntro($entityKey) . ' Dobara try karein ya admin se rabta karein.';
    }

    return 'Kuch masla ho gaya. Dobara try karein.';
}

function parseFkBlockingTable(string $message) {
    if (preg_match('/`[^`]+`\.`([^`]+)`,\s*CONSTRAINT/i', $message, $m)) {
        return strtolower($m[1]);
    }
    if (preg_match('/CONSTRAINT `[^`]+` FOREIGN KEY.*REFERENCES `([^`]+)`/i', $message, $m)) {
        return strtolower($m[1]);
    }
    return null;
}

function entityDeleteIntro(string $entityKey) {
    $map = [
        'property' => 'Yeh property delete nahi ho sakti.',
        'customer' => 'Yeh customer delete nahi ho sakta.',
        'vendor' => 'Yeh vendor delete nahi ho sakta.',
        'investor' => 'Yeh investor delete nahi ho sakta.',
        'flat' => 'Yeh flat/unit delete nahi ho sakta.',
        'expense' => 'Yeh expense delete nahi ho sakti.',
        'category' => 'Yeh category delete nahi ho sakti.',
        'lead' => 'Yeh lead delete nahi ho sakti.',
        'user' => 'Yeh user delete nahi ho sakta.',
        'booking' => 'Yeh booking delete nahi ho sakti.',
        'installment' => 'Yeh installment delete nahi ho sakti.',
        'payment' => 'Yeh payment record delete nahi ho sakti.',
        'deal' => 'Yeh deal delete nahi ho sakti.',
    ];
    return $map[$entityKey] ?? 'Yeh record delete nahi ho sakta.';
}

function fkTableReason(string $table) {
    $map = [
        'bookings' => 'Bookings / allotments abhi linked hain — pehle Bookings page se delete ya cancel karein.',
        'booking_installments' => 'Installment payments record hain — pehle Receive Installment se related entries delete karein.',
        'property_units' => 'Is property ke flats/units maujood hain — pehle All Flats se delete karein.',
        'expenses' => 'Expenses is se linked hain — pehle Expenses page se delete karein.',
        'property_investors' => 'Investors is property se linked hain — pehle Investor Portal Setup se property hata dein.',
        'property_leads' => 'Leads is property se linked hain — pehle Leads check karein.',
        'customers' => 'Customer records linked hain.',
        'vendors' => 'Vendor records linked hain.',
        'investors' => 'Investor records linked hain.',
        'leads' => 'Leads abhi linked hain.',
        'lead_history' => 'Lead history maujood hai.',
        'users' => 'System users is se linked hain.',
        'attendance' => 'Attendance record maujood hai.',
        'attendance_logs' => 'Attendance logs maujood hain.',
        'salary_payments' => 'Salary payments record hain.',
    ];
    return $map[$table] ?? ('Linked data table "' . $table . '" ki wajah se delete block hai — pehle related records hata dein.');
}

function buildFkDeleteMessage(string $entityKey, ?string $blockingTable) {
    $intro = entityDeleteIntro($entityKey);
    if ($blockingTable) {
        return $intro . ' ' . fkTableReason($blockingTable);
    }
    return $intro . ' Is se pehle bookings, expenses, flats ya linked records delete karein.';
}

/** @return string[] Human-readable blockers before attempting DELETE */
function propertyDeleteBlockers(PDO $pdo, int $propertyId) {
    $id = (int)$propertyId;
    if ($id <= 0) {
        return [];
    }
    $blockers = [];
    $checks = [
        ['SELECT COUNT(*) FROM bookings WHERE property_id = ?', 'Bookings maujood hain — pehle Bookings se delete/cancel karein.'],
        ['SELECT COUNT(*) FROM property_units WHERE property_id = ?', 'Flats/units maujood hain — pehle All Flats se delete karein.'],
        ['SELECT COUNT(*) FROM expenses WHERE property_id = ?', 'Expenses maujood hain — pehle Expenses se delete karein.'],
    ];
    foreach ($checks as [$sql, $text]) {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $blockers[] = $text;
            }
        } catch (Exception $e) {
        }
    }
    return $blockers;
}

function customerDeleteBlockers(PDO $pdo, int $customerId) {
    $id = (int)$customerId;
    if ($id <= 0) {
        return [];
    }
    $blockers = [];
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE customer_id = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $blockers[] = 'Customer ki bookings maujood hain — pehle Bookings se delete/cancel karein.';
        }
    } catch (Exception $e) {
    }
    return $blockers;
}

function vendorDeleteBlockers(PDO $pdo, int $vendorId) {
    $id = (int)$vendorId;
    if ($id <= 0) {
        return [];
    }
    $blockers = [];
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM expenses WHERE vendor_id = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $blockers[] = 'Vendor ki expenses maujood hain — pehle Expenses se delete karein.';
        }
    } catch (Exception $e) {
    }
    return $blockers;
}

function investorDeleteBlockers(PDO $pdo, int $investorId) {
    $id = (int)$investorId;
    if ($id <= 0) {
        return [];
    }
    $blockers = [];
    $checks = [
        ['SELECT COUNT(*) FROM expenses WHERE investor_id = ?', 'Investor expenses maujood hain — pehle Expenses se delete karein.'],
        ['SELECT COUNT(*) FROM property_investors WHERE investor_id = ?', 'Property assignments maujood hain — pehle Investor Portal Setup se hata dein.'],
    ];
    foreach ($checks as [$sql, $text]) {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $blockers[] = $text;
            }
        } catch (Exception $e) {
        }
    }
    return $blockers;
}

function flatDeleteBlockers(PDO $pdo, int $flatId) {
    $id = (int)$flatId;
    if ($id <= 0) {
        return [];
    }
    $blockers = [];
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE flat_id = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $blockers[] = 'Is flat par booking maujood hai — pehle Bookings se delete/cancel karein.';
        }
    } catch (Exception $e) {
    }
    return $blockers;
}

function formatDeleteBlockers(array $blockers, string $entityKey = 'record') {
    if (empty($blockers)) {
        return '';
    }
    return entityDeleteIntro($entityKey) . ' ' . implode(' ', $blockers);
}
