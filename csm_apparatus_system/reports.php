<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'assistant'])) {
    echo "<div class='alert alert-danger text-center mt-5'>Access denied.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

// Date filters
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Report Statistics
$total_requests = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM borrow_requests 
    WHERE date_requested BETWEEN '$date_from' AND '$date_to'
"))['count'];

$approved_requests = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM borrow_requests 
    WHERE status='approved' AND date_requested BETWEEN '$date_from' AND '$date_to'
"))['count'];

$rejected_requests = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM borrow_requests 
    WHERE status='rejected' AND date_requested BETWEEN '$date_from' AND '$date_to'
"))['count'];

$pending_requests = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM borrow_requests 
    WHERE status='pending' AND date_requested BETWEEN '$date_from' AND '$date_to'
"))['count'];

$total_penalties = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(amount) as total FROM penalties 
    WHERE date_imposed BETWEEN '$date_from' AND '$date_to'
"))['total'] ?? 0;

$unpaid_penalties = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(amount) as total FROM penalties 
    WHERE status != 'paid' AND date_imposed BETWEEN '$date_from' AND '$date_to'
"))['total'] ?? 0;

// Most borrowed apparatus
$most_borrowed = mysqli_query($conn, "
    SELECT a.name, a.category, COUNT(br.request_id) as borrow_count
    FROM borrow_requests br
    JOIN apparatus a ON br.apparatus_id = a.apparatus_id
    WHERE br.date_requested BETWEEN '$date_from' AND '$date_to'
    GROUP BY br.apparatus_id
    ORDER BY borrow_count DESC
    LIMIT 10
");

// Active students
$active_students = mysqli_query($conn, "
    SELECT u.full_name, u.email, COUNT(br.request_id) as request_count
    FROM borrow_requests br
    JOIN users u ON br.student_id = u.user_id
    WHERE br.date_requested BETWEEN '$date_from' AND '$date_to'
    GROUP BY br.student_id
    ORDER BY request_count DESC
    LIMIT 10
");

// Low stock items
$low_stock = mysqli_query($conn, "
    SELECT apparatus_id, name, category, quantity
    FROM apparatus
    WHERE quantity <= 5 AND quantity > 0
    ORDER BY quantity ASC
    LIMIT 10
");

// Recent transactions
$recent_transactions = mysqli_query($conn, "
    SELECT t.transaction_code, t.date_borrowed, t.date_returned,
           br.quantity, a.name as apparatus_name,
           u.full_name as student_name
    FROM transactions t
    JOIN borrow_requests br ON t.request_id = br.request_id
    JOIN apparatus a ON br.apparatus_id = a.apparatus_id
    JOIN users u ON br.student_id = u.user_id
    WHERE t.date_borrowed BETWEEN '$date_from' AND '$date_to'
    ORDER BY t.date_borrowed DESC
    LIMIT 15
");

// Overdue items
$overdue = mysqli_query($conn, "
    SELECT br.request_id, br.date_needed, 
           a.name as apparatus_name,
           u.full_name as student_name, u.email
    FROM borrow_requests br
    JOIN apparatus a ON br.apparatus_id = a.apparatus_id
    JOIN users u ON br.student_id = u.user_id
    WHERE br.status IN ('approved', 'released')
    AND br.date_needed < CURDATE()
    ORDER BY br.date_needed ASC
");

?>

<style>
.page-header {
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 3px solid #FF6F00;
}
.page-header h2 {
    background: linear-gradient(135deg, #FF6F00, #FFA040);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 26px;
    margin: 0;
    font-weight: 700;
}

.date-filter {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    display: flex;
    gap: 12px;
    align-items: end;
}
.date-filter label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: #333;
}
.date-filter input {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
}
.btn-filter {
    background: linear-gradient(135deg, #FF6B00, #FF3D00);
    color: white;
    padding: 10px 20px;
    border-radius: 12px;
    border: none;
    font-weight: 600;
    cursor: pointer;
}
.btn-export {
    background: #16A34A;
    color: white;
    padding: 10px 20px;
    border-radius: 12px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.stat-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}
.stat-card {
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    text-align: center;
}
.stat-card h3 {
    font-size: 36px;
    font-weight: 700;
    color: #cc5500;
    margin: 0 0 8px 0;
}
.stat-card p {
    font-size: 13px;
    color: #000;
    margin: 0;
}

.report-section {
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.report-section h3 {
    color: #FF6F00;
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.table {
    width: 100%;
    border-collapse: collapse;
}
.table thead {
    background: #f0f0f0;
    color: #333;
}
.table th, .table td {
    padding: 12px;
    text-align: left;
    font-size: 14px;
    border-bottom: 1px solid #f0f0f0;
}
.table tbody tr:hover {
    background: #fafafa;
}

.badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 12px;
}
.badge-danger { background: #E11D48; color: #fff; }
.badge-warning { background: #FFC107; color: #111827; }
.badge-success { background: #16A34A; color: #fff; }

.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 24px;
    margin-bottom: 24px;
}
</style>

<div class="page-header">
    <h2><i class="bi bi-bar-chart"></i> System Reports & Analytics</h2>
</div>

<!-- Date Filter -->
<form method="GET" class="date-filter">
    <div>
        <label>From Date</label>
        <input type="date" name="date_from" value="<?= $date_from ?>" required>
    </div>
    <div>
        <label>To Date</label>
        <input type="date" name="date_to" value="<?= $date_to ?>" required>
    </div>
    <button type="submit" class="btn-filter">
        <i class="bi bi-funnel"></i> Filter
    </button>
    <button type="button" class="btn-export" onclick="window.print()">
        <i class="bi bi-printer"></i> Print Report
    </button>
</form>

<!-- Statistics Cards -->
<div class="stat-cards">
    <div class="stat-card">
        <h3><?= $total_requests ?></h3>
        <p>Total Requests</p>
    </div>
    <div class="stat-card">
        <h3><?= $approved_requests ?></h3>
        <p>Approved</p>
    </div>
    <div class="stat-card">
        <h3><?= $rejected_requests ?></h3>
        <p>Rejected</p>
    </div>
    <div class="stat-card">
        <h3><?= $pending_requests ?></h3>
        <p>Pending</p>
    </div>
    <div class="stat-card">
        <h3>₱<?= number_format($total_penalties, 2) ?></h3>
        <p>Total Penalties</p>
    </div>
    <div class="stat-card">
        <h3>₱<?= number_format($unpaid_penalties, 2) ?></h3>
        <p>Unpaid Penalties</p>
    </div>
</div>

<!-- Most Borrowed Apparatus -->
<div class="report-section">
    <h3><i class="bi bi-trophy"></i> Top 10 Most Borrowed Items</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Apparatus Name</th>
                    <th>Category</th>
                    <th>Times Borrowed</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($most_borrowed) > 0): ?>
                    <?php $rank = 1; while ($row = mysqli_fetch_assoc($most_borrowed)): ?>
                    <tr>
                        <td><?= $rank++ ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['category']) ?></td>
                        <td><?= $row['borrow_count'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center">No data available</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Active Students -->
<div class="report-section">
    <h3><i class="bi bi-people"></i> Top 10 Most Active Students</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Student Name</th>
                    <th>Email</th>
                    <th>Total Requests</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($active_students) > 0): ?>
                    <?php $rank = 1; while ($row = mysqli_fetch_assoc($active_students)): ?>
                    <tr>
                        <td><?= $rank++ ?></td>
                        <td><?= htmlspecialchars($row['full_name'] ?: 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= $row['request_count'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center">No data available</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Low Stock Alert -->
<div class="report-section">
    <h3><i class="bi bi-exclamation-triangle"></i> Low Stock Alert</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Apparatus Name</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($low_stock) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($low_stock)): ?>
                    <tr>
                        <td><?= $row['apparatus_id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['category']) ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td>
                            <?php if ($row['quantity'] <= 2): ?>
                                <span class="badge badge-danger">Critical</span>
                            <?php elseif ($row['quantity'] <= 5): ?>
                                <span class="badge badge-warning">Low</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">All items have sufficient stock</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Transactions -->
<div class="report-section">
    <h3><i class="bi bi-clock-history"></i> Recent Transactions</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Transaction Code</th>
                    <th>Student</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Date Borrowed</th>
                    <th>Date Returned</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($recent_transactions) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($recent_transactions)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['transaction_code']) ?></td>
                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td><?= htmlspecialchars($row['apparatus_name']) ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td><?= date('M d, Y h:i A', strtotime($row['date_borrowed'])) ?></td>
                        <td><?= $row['date_returned'] ? date('M d, Y h:i A', strtotime($row['date_returned'])) : '-' ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center">No transactions found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Overdue Items -->
<?php if (mysqli_num_rows($overdue) > 0): ?>
<div class="report-section">
    <h3><i class="bi bi-alarm"></i> Overdue Items</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Apparatus</th>
                    <th>Due Date</th>
                    <th>Days Overdue</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($overdue)): ?>
                <?php 
                    $due = new DateTime($row['date_needed']);
                    $today = new DateTime();
                    $days_overdue = $today->diff($due)->days;
                ?>
                <tr>
                    <td>#<?= $row['request_id'] ?></td>
                    <td><?= htmlspecialchars($row['student_name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['apparatus_name']) ?></td>
                    <td><?= date('M d, Y', strtotime($row['date_needed'])) ?></td>
                    <td><span class="badge badge-danger"><?= $days_overdue ?> days</span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<style>
@media print {
    .navbar, .btn-filter, .btn-export, .date-filter { display: none !important; }
    body { background: #fff !important; }
    .report-section { page-break-inside: avoid; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>