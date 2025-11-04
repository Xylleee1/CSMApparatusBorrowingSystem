<?php
require_once __DIR__ . '/includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$role = $_SESSION['role'] ?? 'guest';
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'User');
$user_id = $_SESSION['user_id'];

// Fetch statistics based on role
$stats = [];

if ($role === 'admin' || $role === 'assistant') {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM apparatus");
    $stats['total_apparatus'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM apparatus WHERE status='Available'");
    $stats['available_apparatus'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE status='pending'");
    $stats['pending_requests'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE status IN ('approved', 'released')");
    $stats['active_borrowings'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT SUM(amount) as total FROM penalties");
    $stats['total_penalties'] = mysqli_fetch_assoc($result)['total'] ?? 0;

    $recent_activities = mysqli_query($conn, "
        SELECT l.*, u.full_name 
        FROM activity_logs l
        LEFT JOIN users u ON l.user_id = u.user_id
        ORDER BY l.timestamp DESC LIMIT 5
    ");

} elseif ($role === 'faculty') {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE faculty_id=$user_id AND status='pending'");
    $stats['pending_approvals'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE faculty_id=$user_id AND status='approved'");
    $stats['approved_requests'] = mysqli_fetch_assoc($result)['total'];

} elseif ($role === 'student') {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE student_id=$user_id");
    $stats['my_requests'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE student_id=$user_id AND status='pending'");
    $stats['pending'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM borrow_requests WHERE student_id=$user_id AND status='approved'");
    $stats['approved'] = mysqli_fetch_assoc($result)['total'];

    $result = mysqli_query($conn, "
        SELECT SUM(amount) as total 
        FROM penalties p
        LEFT JOIN transactions t ON p.transaction_id = t.transaction_id
        LEFT JOIN borrow_requests br ON t.request_id = br.request_id
        WHERE br.student_id = $user_id
          AND p.status != 'paid'
    ");
    $stats['my_penalties'] = mysqli_fetch_assoc($result)['total'] ?? 0;
}

?>

<style>
    *{
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}
/* Page Header */
.page-header {
    margin-bottom: 32px;
    padding-bottom: 20px;
    border-bottom: 3px solid #FF6B00; /* CTA orange gradient accent */
}
.page-header h1 {
    color: #111827;
    font-size: 25px;
    margin: 0;
    font-weight: 700;
}
.page-header p {
    color: #555;
    font-size: 16px;
    margin-top: 8px;
}

/* Stat Cards */
.stat-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}
.stat-cards, p {
    color: black;
}
.stat-card {
    /* background: linear-gradient(135deg, #FF6B00, #b82c02ff); */
    border-radius: 16px;
    padding: 24px;
    color: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
}


.stat-card.yellow {
    /* background: linear-gradient(135deg, #faa215ff, #EAB308);  */
}
.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 20px rgba(255,111,0,0.25);
}
.stat-card.green {
     /* background: linear-gradient(135deg, #009b34ff, #0c6e05ff);  */
}
.stat-card.red {
    /* background: #E11D48;  */
}
.stat-card h3 {
    font-size: 35px;
    margin: 0 0 8px 0;
    color:black;
    font-weight: 700;
}
.stat-card p {
    font-size: 14px;
    margin: 0;
    opacity: 0.9;
}

/* Action Cards */
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    margin-top: 30px;
}
.card {
    background: #ffffffff;
    border-radius: 16px;
    padding: 28px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    text-align: center;
    border-top: 4px solid #FF6B00;
}
.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 20px rgba(255,111,0,0.12);
}
.card h3 {
    color: #111827;
    font-size: 17px;
    margin-bottom: 12px;
    font-weight: 600;
}
.card p {
    font-size: 15px;
    color: #555;
    line-height: 1.5;
}
.card a {
    display: inline-block;
    margin-top: 12px;
    padding: 11px 20px;
    border-radius: 12px;
    background: linear-gradient(135deg, #FF6B00, #FF3D00);
    color: #fff;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.3s;
}
.card a:hover {
    background: linear-gradient(135deg, #FF3D00, #FF6B00);
}

/* Activity Section */
.activity-section {
    background: #fff;
    border-radius: 16px;
    padding: 24px;
    margin-top: 32px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.activity-section h3 {
    color: #FF6B00;
    margin-bottom: 20px;
    font-size: 20px;
    font-weight: 600;
}
.activity-item {
    padding: 12px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.activity-item:last-child {
    border-bottom: none;
}
.activity-text {
    flex: 1;
}
.activity-time {
    color: #999;
    font-size: 12px;
}
</style>

<div class="page-header">
    <h1><span style="font-weight: 500;">Welcome, </span> <?= $full_name; ?></h1>
    <p>Role: <?= htmlspecialchars(ucfirst($role)); ?></p>
</div>

<!-- Statistics Dashboard -->
<?php if ($role === 'admin' || $role === 'assistant'): ?>
<div class="stat-cards">
    <div class="stat-card">
        <h3><?= $stats['total_apparatus']; ?></h3>
<p><span style="color: orange;">Total Apparatus</span></p>   
 </div>
    <div class="stat-card green">
        <h3><?= $stats['available_apparatus']; ?></h3>
        <p><span style="color: green;">Available Items</span></p>
    </div>
    <div class="stat-card yellow">
        <h3><?= $stats['pending_requests']; ?></h3>
        <span style="color: #cdb200ff;">Pending Requests</span>
    </div>
    <div class="stat-card green">
        <h3><?= $stats['active_borrowings']; ?></h3>
        <p><span style="color: blue;">Active Borrowings</span></p>
    </div>
    <div class="stat-card red">
        <h3>₱<?= number_format($stats['total_penalties'], 2); ?></h3>
        <p><span style="color: red;">Total Penalties</span></p>
    </div>
</div>
<?php elseif ($role === 'faculty'): ?>
<div class="stat-cards">
    <div class="stat-card">
        <h3><?= $stats['pending_approvals']; ?></h3>
        <p>Pending Approvals</p>
    </div>
    <div class="stat-card green">
        <h3><?= $stats['approved_requests']; ?></h3>
        <p>Approved Requests</p>
    </div>
</div>
<?php elseif ($role === 'student'): ?>
<div class="stat-cards">
    <div class="stat-card">
        <h3><?= $stats['my_requests']; ?></h3>
        <p>My Requests</p>
    </div>
    <div class="stat-card yellow">
        <h3><?= $stats['pending']; ?></h3>
        <p>Pending</p>
    </div>
    <div class="stat-card green">
        <h3><?= $stats['approved']; ?></h3>
        <p>Approved</p>
    </div>
    <?php if(!empty($stats['my_penalties']) && $stats['my_penalties'] > 0): ?>
    <div class="stat-card red">
        <h3>₱<?= number_format($stats['my_penalties'], 2); ?></h3>
        <p>My Penalties</p>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<section class="cards">
    <div class="card">
        <h3><i class="bi bi-box-seam"></i> Inventory</h3>
        <?php if ($role === 'student' || $role === 'faculty'): ?>
            <p>Browse and check available apparatus.</p>
            <a href="manage_inventory.php"><span style="font-weight: 500;">View Apparatus</span></a>
        <?php else: ?>
            <p>Manage and monitor all laboratory apparatus.</p>
            <a href="manage_inventory.php"><span style="font-weight: 500;">Manage Apparatus</span></a>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3><i class="bi bi-journal-check"></i> Requests</h3>
        <?php if ($role === 'student'): ?>
            <p>Submit a borrowing request for lab apparatus.</p>
            <a href="borrow_request.php"><span style="font-weight: 500;">Make Request</span></a>
        <?php elseif ($role === 'faculty'): ?>
            <p>Review and approve student borrowing requests.</p>
            <a href="view_requests.php"><span style="font-weight: 500;">Approve Requests</span></a>
        <?php else: ?>
            <p>View and manage all apparatus borrowing requests.</p>
            <a href="view_requests.php"><span style="font-weight: 500;">View all requests</span></a>
        <?php endif; ?>
    </div>

    <?php if ($role === 'admin' || $role === 'assistant'): ?>
    <div class="card">
        <h3><i class="bi bi-cash-stack"></i> Penalties</h3>
        <p>Manage penalties and fees. <br><br></p>
        <a href="penalties.php"><span style="font-weight: 500;">View Penalties</span></a>
    </div>
    
    <div class="card">
        <h3><i class="bi bi-file-earmark-text"></i> Reports</h3>
        <p>Generate and view system reports.<br><br></p>
        <a href="reports.php"><span style="font-weight: 500;">View Reports</span></a>
    </div>
    <?php endif; ?>

    <?php if ($role === 'student'): ?>
    <div class="card">
        <h3><i class="bi bi-truck"></i> Track Requests</h3>
        <p>Monitor your borrowing request status.</p>
        <a href="request_tracker.php"><span style="font-weight: 500;">Track Now</span></a>
    </div>
    <?php endif; ?>
</section>

<!-- Recent Activity (Admin/Assistant Only) -->
<?php if (($role === 'admin' || $role === 'assistant') && isset($recent_activities)): ?>
<div class="activity-section">
    <h3><i class="bi bi-clock-history"></i> Recent Activity</h3>
    <?php while ($activity = mysqli_fetch_assoc($recent_activities)): ?>
    <div class="activity-item">
        <div class="activity-text">
            <strong><?= htmlspecialchars($activity['full_name'] ?? 'Unknown'); ?></strong>
            - <?= htmlspecialchars($activity['action']); ?>
            <?php if ($activity['description']): ?>
                <small>(<?= htmlspecialchars($activity['description']); ?>)</small>
            <?php endif; ?>
        </div>
        <div class="activity-time">
            <?= date('M d, h:i A', strtotime($activity['timestamp'])); ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
