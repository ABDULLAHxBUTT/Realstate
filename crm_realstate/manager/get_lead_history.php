<?php
require_once '../config.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized");
}

$lead_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$history = [];

if ($lead_id > 0 && $pdo !== null) {
    try {
        $stmt = $pdo->prepare("SELECT h.*, u.username FROM lead_history h LEFT JOIN users u ON h.user_id = u.id WHERE h.lead_id = ? ORDER BY h.created_at DESC");
        $stmt->execute([$lead_id]);
        $history = $stmt->fetchAll();
        
        $stmt = $pdo->prepare("SELECT name FROM leads WHERE id = ?");
        $stmt->execute([$lead_id]);
        $lead_name = $stmt->fetchColumn();
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
?>

<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header text-white" style="background-color: #7E061B;">
                <h5 class="modal-title"><i class="fas fa-history me-2"></i>Interaction History: <?php echo htmlspecialchars($lead_name); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (count($history) > 0): ?>
                    <div class="timeline">
                        <?php foreach ($history as $item): ?>
                            <div class="mb-4 pb-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item['action']); ?></span>
                                    <small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($item['created_at'])); ?></small>
                                </div>
                                <p class="mb-1"><?php echo nl2br(htmlspecialchars($item['notes'])); ?></p>
                                <small class="text-primary"><i class="fas fa-user me-1"></i>By: <?php echo htmlspecialchars($item['username']); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted py-4">No interactions logged yet for this lead.</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>