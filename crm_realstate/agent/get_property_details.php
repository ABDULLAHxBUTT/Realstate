<?php
require_once '../config.php';

if (isset($_GET['id'])) {
    $property_id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
        $stmt->execute([$property_id]);
        $property = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($property) {
            ?>
            <div class="modal-header text-white" style="background-color: #7E061B;">
                <h5 class="modal-title"><?php echo htmlspecialchars($property['title']); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <?php if (!empty($property['image_url']) && file_exists('../' . str_replace('../', '', $property['image_url']))): ?>
                            <img src="<?php echo '../' . str_replace('../', '', $property['image_url']); ?>" class="img-fluid rounded shadow-sm" alt="Property">
                        <?php else: ?>
                            <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 200px;">
                                <i class="fas fa-image fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-7">
                        <h6 class="text-primary fw-bold mb-1">Project:</h6>
                        <p><?php echo htmlspecialchars($property['project_name'] ?: 'N/A'); ?></p>
                        
                        <h6 class="text-primary fw-bold mb-1">Developer:</h6>
                        <p><?php echo htmlspecialchars($property['developer'] ?: 'N/A'); ?></p>
                        
                        <div class="row">
                            <div class="col-6">
                                <h6 class="text-primary fw-bold mb-1">Type:</h6>
                                <p><?php echo $property['type']; ?></p>
                            </div>
                            <div class="col-6">
                                <h6 class="text-primary fw-bold mb-1">Status:</h6>
                                <span class="badge <?php echo ($property['status'] == 'Available') ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $property['status']; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="row text-center mb-3">
                    <div class="col-4 border-end">
                        <i class="fas fa-bed text-muted mb-1"></i><br>
                        <small class="fw-bold"><?php echo $property['bedrooms']; ?> Beds</small>
                    </div>
                    <div class="col-4 border-end">
                        <i class="fas fa-bath text-muted mb-1"></i><br>
                        <small class="fw-bold"><?php echo $property['bathrooms']; ?> Baths</small>
                    </div>
                    <div class="col-4">
                        <i class="fas fa-vector-square text-muted mb-1"></i><br>
                        <small class="fw-bold"><?php echo number_format($property['area_sqft']); ?> Sqft</small>
                    </div>
                </div>

                <h6 class="text-primary fw-bold mb-1">Price Range:</h6>
                <p class="h5 text-success fw-bold">$<?php echo number_format($property['price_min']); ?> - $<?php echo number_format($property['price_max']); ?></p>

                <h6 class="text-primary fw-bold mb-1">Location:</h6>
                <p><i class="fas fa-map-marker-alt text-danger me-2"></i><?php echo htmlspecialchars($property['location'] ?: 'N/A'); ?></p>

                <h6 class="text-primary fw-bold mb-1">Description:</h6>
                <p class="small text-muted"><?php echo nl2br(htmlspecialchars($property['description'])); ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
            <?php
        } else {
            echo "<div class='p-4 text-center'>Property details not found.</div>";
        }
    } catch (PDOException $e) {
        echo "<div class='p-4 text-center'>Error: " . $e->getMessage() . "</div>";
    }
}
?>