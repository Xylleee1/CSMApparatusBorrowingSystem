<?php
// includes/header.php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>CSM Borrowing System</title>
<meta name="viewport" content="width=device-width, initial-scale=1">


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100;300;400;500;600&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>

body {
    font-family: 'Inter', sans-serif;
    font-weight: 300;
    color: #111827;
    margin: 0;
    padding: 0;
    background: #ffffff;
}

/* ===== NAVBAR ===== */
.navbar {
    position: fixed;
    top: 0;
    width: 100%;
    z-index: 1030;
    background: linear-gradient(90deg, #FF6F00, #FFA040);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    padding: 0.6rem 1.5rem;
    transition: background 0.3s, box-shadow 0.3s;
}

.navbar:hover {
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
}

.navbar-brand {
    display: flex;
    align-items: center;
    font-weight: 500;
    font-size: 1.35rem;
    color: #fff;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
}
.navbar-brand img {
    height: 40px;
    width: auto;
    margin-right: 10px;
    border-radius: 6px;
}

.navbar .nav-link {
    font-weight: 400;
    color: #fff !important;
    font-size: 0.95rem;
    transition: color 0.3s, transform 0.2s;
}
.navbar .nav-link:hover {
    color: #FFD180 !important;
    transform: scale(1.05);
}

.navbar-nav .dropdown-menu {
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.15);
    padding: 0.5rem 0;
    min-width: 200px;
}

.navbar-nav .dropdown-item {
    font-weight: 400;
    color: #333;
    transition: background 0.3s, color 0.3s;
    border-radius: 8px;
    margin: 0 8px;
}

.navbar-nav .dropdown-item:hover {
    background: linear-gradient(80deg, #FF6F00, #FFA040);
    color: #fff;
    width: 90%;  /* make hover span full dropdown width */
}

/* ===== MAIN CONTENT ===== */
main.main-content {
    padding: 120px 25px 40px;
    min-height: 100vh;
    background: #f9fafb;
}

/* ===== FOOTER ===== */
.footer {
    width: 100%;
    background: linear-gradient(90deg, #FF6F00, #FFA040);
    color: #fff;
    text-align: center;
    padding: 14px 0;
    font-weight: 300;
}

/* ===== SCROLLBAR ===== */
main.main-content::-webkit-scrollbar {
    width: 10px;
}
main.main-content::-webkit-scrollbar-thumb {
    background-color: rgba(0, 0, 0, 0.2);
    border-radius: 8px;
}
main.main-content::-webkit-scrollbar-thumb:hover {
    background-color: rgba(0, 0, 0, 0.35);
}
</style>
</head>

<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">
      <img src="assets/image.png" alt="Logo">
      <span>CSM Apparatus Borrowing</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
<?php if (isset($_SESSION['user_id'])): ?>

    <!-- ===== Role-specific nav items ===== -->
    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'assistant'): ?>
        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-house-fill"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
        <li class="nav-item"><a class="nav-link" href="transactions.php"><i class="bi bi-journal-text"></i> Transactions</a></li>
        <li class="nav-item"><a class="nav-link" href="penalties.php"><i class="bi bi-exclamation-circle"></i> Penalties</a></li>
        <li class="nav-item"><a class="nav-link" href="view_requests.php"><i class="bi bi-list-check"></i> Requests</a></li>
        <li class="nav-item"><a class="nav-link" href="calendar.php"><i class="bi bi-calendar3"></i> Calendar</a></li>
    <?php endif; ?>

    <?php if ($_SESSION['role'] === 'student'): ?>
        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-house-fill"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="borrow_request.php"><i class="bi bi-pencil-square"></i> Borrow</a></li>
        <li class="nav-item"><a class="nav-link" href="request_tracker.php"><i class="bi bi-list-task"></i> Track</a></li>
        <li class="nav-item"><a class="nav-link" href="student_penalties.php"><i class="bi bi-exclamation-circle"></i> Penalties</a></li>
        <li class="nav-item"><a class="nav-link" href="calendar.php"><i class="bi bi-calendar3"></i> Calendar</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
    <?php endif; ?>

    <?php if ($_SESSION['role'] === 'faculty'): ?>
        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-house-fill"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="view_requests.php"><i class="bi bi-check-circle"></i> Approvals</a></li>
        <li class="nav-item"><a class="nav-link" href="calendar.php"><i class="bi bi-calendar3"></i> Calendar</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_inventory.php"><i class="bi bi-box-seam"></i> Inventory</a></li>
    <?php endif; ?>

    <!-- ===== User dropdown ===== -->
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle d-flex align-items-center gap-1" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle"></i>
            <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User'); ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a class="dropdown-item" href="manage_users.php"><i class="bi bi-people"></i> Manage Users</a></li>
                <li><a class="dropdown-item" href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                <li><a class="dropdown-item" href="notifications.php"><i class="bi bi-bell"></i> Notifications</a></li>
                <li><a class="dropdown-item" href="bulk_operations.php"><i class="bi bi-layers"></i> Bulk Operations</a></li>
                <li><a class="dropdown-item" href="activity_logs.php"><i class="bi bi-activity"></i> Activity Logs</a></li>
                <li><hr class="dropdown-divider"></li>
            <?php endif; ?>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </li>

<?php else: ?>
    <li class="nav-item">
        <a class="nav-link text-white" href="index.php"><i class="bi bi-box-arrow-in-right"></i> Login</a>
    </li>
<?php endif; ?>

      </ul>
    </div>
  </div>
</nav>

<!-- ===== MAIN CONTENT START ===== -->
<main class="main-content">
