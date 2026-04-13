<?php 
// 1. Include database connection and header
include('config/db.php'); 

/**
 * Note: includes/header.php already includes includes/auth_check.php.
 * Since auth_check.php handles the redirect to /auth/login.php,
 * we don't need to manually check the session here.
 */
include('includes/header.php'); 

// 2. Fetch Summary Statistics
$totalTools  = $conn->query("SELECT COUNT(*) as total FROM tools")->fetch_assoc()['total'];
$available   = $conn->query("SELECT COUNT(*) as total FROM tools WHERE status='available'")->fetch_assoc()['total'];
$borrowed    = $conn->query("SELECT COUNT(*) as total FROM tools WHERE status='borrowed'")->fetch_assoc()['total'];
$maintenance = $conn->query("SELECT COUNT(*) as total FROM tools WHERE status='maintenance'")->fetch_assoc()['total'];

// 3. Fetch ONLY the 10 most recent transactions (No pagination needed for Dashboard)
$recent_logs = $conn->query("
    SELECT l.*, t.tool_name, t.serial_number 
    FROM tool_logs l
    JOIN tools t ON l.tool_id = t.id
    ORDER BY l.id DESC 
    LIMIT 10
");
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h3">Inventory Overview</h2>
        <span class="badge bg-dark p-2"><?= date('F d, Y') ?></span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small opacity-75">Total Inventory</h6>
                    <h2 class="fw-bold mb-0"><?= $totalTools ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small opacity-75">Available Now</h6>
                    <h2 class="fw-bold mb-0"><?= $available ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small opacity-75">Currently Borrowed</h6>
                    <h2 class="fw-bold mb-0"><?= $borrowed ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-uppercase small opacity-75">In Maintenance</h6>
                    <h2 class="fw-bold mb-0"><?= $maintenance ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-9">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Recent Activity (Last 10)</h5>
                    <a href="reports/index.php" class="btn btn-sm btn-outline-primary">View All Logs</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tool</th>
                                    <th>Personnel/Detail</th>
                                    <th>Action</th>
                                    <th>Timestamp</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($recent_logs->num_rows > 0): ?>
                                    <?php while($log = $recent_logs->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($log['tool_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($log['serial_number']) ?></small>
                                            </td>
                                            <td>
                                                <?php 
                                                    if (!empty($log['borrower_name'])) {
                                                        echo htmlspecialchars($log['borrower_name']); 
                                                    } 
                                                    elseif (!empty($log['remarks'])) {
                                                        echo "<i class='text-muted'>Reason: " . htmlspecialchars($log['remarks']) . "</i>";
                                                    } 
                                                    else {
                                                        echo "System/Admin";
                                                    }
                                                ?>
                                            </td>
                                            <td class="text-capitalize"><?= $log['action'] ?></td>
                                            <td><?= date('M d, g:i A', strtotime($log['date_borrowed'] ?? $log['date_returned'] ?? $log['maintenance_date'])) ?></td>
                                            <td>
                                                <?php if($log['action'] == 'borrowed'): ?>
                                                    <span class="badge bg-warning text-dark">Borrowed</span>
                                                <?php elseif($log['action'] == 'maintenance'): ?>
                                                    <span class="badge bg-info">Repairing</span>
                                                <?php elseif($log['action'] == 'returned'): ?>
                                                    <span class="badge bg-success">Available</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary"><?= $log['action'] ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center py-4">No recent activity.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white text-center border-0 py-3">
                    <a href="reports/index.php" class="text-decoration-none small fw-bold">GO TO FULL REPORTS &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-bold">Inventory Control</div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="tools/borrow.php" class="btn btn-warning text-dark fw-bold">Borrow Tool</a>
                        <a href="tools/return.php" class="btn btn-success fw-bold text-white">Return Tool</a>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-bold">Maintenance</div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="tools/maintenance.php" class="btn btn-outline-danger">Start Repair</a>
                        <a href="tools/complete_maintenance.php" class="btn btn-outline-success">Finish Repair</a>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold">System Management</div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="reports/index.php" class="btn btn-primary w-100">Generate Audit</a>
                        
                        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <hr class="my-2">
                            <a href="admin/export_db.php" class="btn btn-outline-dark fw-bold">
                                💾 Export Database SQL
                            </a>
                            <div class="form-text small text-center text-muted">Backup & Optimize Database</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>