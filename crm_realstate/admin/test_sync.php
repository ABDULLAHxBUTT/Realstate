<?php
require_once dirname(__DIR__) . '/config.php';

echo "<h1>DEBUG: Check Accounts Sync</h1>";

// Step 1: Check accounts_acc
echo "<h2>Step 1: accounts_acc table</h2>";
try {
    $stmt1 = $pdo->query("SELECT * FROM accounts_acc ORDER BY id");
    $accs1 = $stmt1->fetchAll();
    echo "<pre>";
    print_r($accs1);
    echo "</pre>";
} catch (Exception $e) {
    echo "<p style='color:red'>ERROR: " . $e->getMessage() . "</p>";
}

// Step 2: Check kv_store
echo "<h2>Step 2: kv_store (key='accounts')</h2>";
try {
    $stmt2 = $pdo->prepare("SELECT * FROM kv_store WHERE k = 'accounts'");
    $stmt2->execute();
    $kv = $stmt2->fetch();
    if ($kv) {
        echo "<pre>";
        print_r(json_decode($kv['v'], true));
        echo "</pre>";
    } else {
        echo "<p>No kv_store entry for 'accounts'!</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>ERROR: " . $e->getMessage() . "</p>";
}

// Step 3: Test sync
echo "<h2>Step 3: Testing sync_accounts_to_kv()</h2>";
function sync_accounts_to_kv_test($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, name, code, type, displaySubcategory, balance FROM accounts_acc ORDER BY code");
        $rows = $stmt->fetchAll();
        
        $accounts = [];
        foreach ($rows as $row) {
            $accounts[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'code' => $row['code'],
                'type' => $row['type'],
                'displaySubcategory' => $row['displaySubcategory'],
                'balance' => (float)$row['balance']
            ];
        }
        
        $stmt_kv = $pdo->prepare("INSERT INTO kv_store (k, v) VALUES ('accounts', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
        $stmt_kv->execute([json_encode($accounts)]);
        echo "<p style='color:green'>✓ Sync SUCCESS!</p>";
        echo "<pre>";
        print_r($accounts);
        echo "</pre>";
        return true;
    } catch (Exception $e) {
        echo "<p style='color:red'>✗ Sync FAILED: " . $e->getMessage() . "</p>";
        return false;
    }
}
sync_accounts_to_kv_test($pdo);
?>