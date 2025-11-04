<?php
require_once __DIR__ . '/includes/db.php';
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'assistant', 'faculty'])) {
    echo "<p>Access denied.</p>";
    exit();
}

// Handle approve/reject BEFORE any output
if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];

    if ($action === 'approve') {
        $stmt = mysqli_prepare($conn, "UPDATE borrow_requests SET status = 'approved' WHERE request_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        add_log($conn, $user_id, "Approve Request", "Approved request #$id");
    } elseif ($action === 'reject') {
        $stmt = mysqli_prepare($conn, "UPDATE borrow_requests SET status = 'rejected' WHERE request_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        add_log($conn, $user_id, "Reject Request", "Rejected request #$id");
    }

    header('Location: view_requests.php?success=1');
    exit();
}

require_once __DIR__ . '/includes/header.php';

// Fetch requests based on role
if ($_SESSION['role'] === 'faculty') {
    $fid = $_SESSION['user_id'];
    $res = mysqli_query($conn, "
        SELECT br.*, 
               s.full_name AS student_name,
               s.username AS student_username,
               s.email AS student_email,
               a.name AS apparatus_name,
               a.category AS apparatus_category
        FROM borrow_requests br
        LEFT JOIN users s ON br.student_id = s.user_id
        LEFT JOIN apparatus a ON br.apparatus_id = a.apparatus_id
        WHERE br.faculty_id = $fid
        ORDER BY 
            CASE br.status 
                WHEN 'pending' THEN 1 
                WHEN 'approved' THEN 2 
                ELSE 3 
            END,
            br.date_requested DESC
    ");
}else {
    $res = mysqli_query($conn, "
        SELECT br.*, 
               s.full_name AS student_name,
               s.username AS student_username,
               s.email AS student_email,
               a.name AS apparatus_name,
               a.category AS apparatus_category,
               f.full_name AS faculty_name,
               f.email AS faculty_email
        FROM borrow_requests br
        LEFT JOIN users s ON br.student_id = s.user_id   -- STUDENT
        LEFT JOIN apparatus a ON br.apparatus_id = a.apparatus_id
        LEFT JOIN users f ON br.faculty_id = f.user_id  -- FACULTY
        ORDER BY 
            CASE br.status 
                WHEN 'pending' THEN 1 
                WHEN 'approved' THEN 2 
                ELSE 3 
            END,
            br.date_requested DESC
    ");
}


// Calculate statistics
$total = mysqli_num_rows($res);
mysqli_data_seek($res, 0);
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;
$returned_count = 0;

$temp_res = mysqli_query($conn, $_SESSION['role'] === 'faculty'
    ? "SELECT status FROM borrow_requests WHERE faculty_id = {$_SESSION['user_id']}"
    : "SELECT status FROM borrow_requests");

while ($row = mysqli_fetch_assoc($temp_res)) {
    if ($row['status'] == 'pending') $pending_count++;
    elseif ($row['status'] == 'approved') $approved_count++;
    elseif ($row['status'] == 'rejected') $rejected_count++;
    elseif ($row['status'] == 'returned') $returned_count++;
}
?>

<style>
/* ---------- General Styling ---------- */
body {
    background: #fff;
    color: #000;
    font-family: Arial, sans-serif;
}
.page-header {
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 3px solid #FF6F00;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.page-header h2 {
    font-size: 26px;
    font-weight: 700;
    color: #FF6F00;
    margin: 0;
}

/* ---------- Stat Summary ---------- */
.stat-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.stat-box {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.stat-box h3 {
    font-size: 32px;
    margin: 0;
    color: #cc5500;
}
.stat-box p {
    margin: 8px 0 0 0;
    color: #000;
    font-size: 13px;
}

/* ---------- Filter Bar ---------- */
.filter-bar {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
}
.filter-bar input,
.filter-bar select {
    flex: 1;
    padding: 10px 14px;
    border: none;
    border-radius: 10px;
    background: #f0f0f0;
    font-size: 14px;
    outline: none;
}
.filter-bar input:focus,
.filter-bar select:focus {
    box-shadow: 0 0 0 2px rgba(255,111,0,0.3);
}


/* ---------- Table Styling ---------- */
.table-container {
    overflow-x: auto;
    border-radius: 12px;
}
.table {
    width: 100%;
    border-collapse: collapse;
    background: #f8f8f8;
}
.table thead {
    background: #e0e0e0;
    color: #333;
}
.table th, .table td {
    padding: 14px 16px;
    font-size: 14px;
    text-align: left;
    vertical-align: middle;
}
.table tbody tr {
    transition: background 0.2s;
}
.table tbody tr:hover {
    background: #f1f1f1;
}


/* ---------- Status Labels ---------- */
/* ---------- Page Header ---------- */
.page-header {
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 3px solid #FF6F00;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.page-header h2 {
    font-size: 26px;
    font-weight: 700;
    color: #FF6F00;
    margin: 0;
}

/* ---------- Filter Bar ---------- */
.filter-bar {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
}
.filter-bar input {
    flex: 2;
    padding: 14px 18px;
    border: none;
    border-radius: 10px;
    background: #f0f0f0;
    font-size: 16px;
    outline: none;
}
.filter-bar select {
    flex: 1;
    padding: 10px 12px;
    border: none;
    border-radius: 10px;
    background: #f0f0f0;
    font-size: 14px;
    outline: none;
}
.filter-bar input:focus,
.filter-bar select:focus {
    box-shadow: 0 0 0 2px rgba(255,111,0,0.3);
}

/* ---------- Table Container ---------- */
.table-container {
    overflow-x: auto;
    border-radius: 12px;
}
.table {
    width: 100%;
    border-collapse: collapse;
    background: #f8f8f8;
}
.table thead {
    background: #e0e0e0;
    color: #333;
}
.table th, .table td {
    padding: 14px 16px;
    font-size: 14px;
    text-align: left;
    vertical-align: middle;
}
.table tbody tr {
    transition: background 0.2s;
}
.table tbody tr:hover {
    background: #f1f1f1;
}

/* ---------- Status Badges ---------- */
.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 13px;
    text-transform: capitalize;
    display: inline-block;
}
.status.pending { 
    background: #FFC107;
    color: #111827;
}
.status.approved { 
    background: #16A34A;
    color: #fff;
}
.status.rejected { 
    background: #E11D48;
    color: #fff;
}
.status.released {
    background: #0EA5E9;
    color: #fff;
}
.status.returned {
    background: #7C3AED;
    color: #fff;
}


/* ---------- Action Buttons ---------- */
.action-btns a,
.action-btns button {
    padding: 8px 14px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    border: none;
    outline: none;
    cursor: pointer;
    transition: all 0.3s;
}
.btn-approve {
    background: linear-gradient(135deg, #FF6B00, #FF3D00);
    color: #fff;
}
.btn-approve:hover { box-shadow: 0 6px 20px rgba(255,111,0,0.35); transform: translateY(-2px); }
.btn-reject {
    background: #E11D48;
    color: #fff;
}
.btn-reject:hover { background: #C2184B; }

/* ---------- Empty State ---------- */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    font-style: italic;
    color: #666;
}

/* ---------- Modal Styling ---------- */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
}
.modal-content {
    background: #fff;
    margin: 5% auto;
    padding: 30px;
    border-radius: 12px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
}
.close {
    color: #000;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

/* ---------- Modal Grid ---------- */
.modal-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px 24px;
}
.modal-grid .detail-row {
    background: #f4f4f4;
    padding: 12px;
    border-radius: 8px;
}
.modal-grid .detail-row strong {
    display: block;
    font-weight: 600;
    color: #FF6F00;
    margin-bottom: 4px;
}
@media (max-width:600px){
    .modal-grid { grid-template-columns: 1fr; }
}

/* ---------- Action Buttons ---------- */
.action-links {
    /* lay buttons horizontally */
    gap: 8px;               /* space between buttons */
}

.action-links a,
.action-links button {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    border: none;
    outline: none;
    cursor: pointer;

}

.btn-approve {
    background: linear-gradient(135deg, #FF6B00, #FF3D00);
    color: #fff;
}

.btn-approve:hover { 
    box-shadow: 0 6px 20px rgba(255,111,0,0.35); 
    transform: translateY(-2px); 
}

.btn-reject {
    background: #E11D48;
    color: #fff;
}

.btn-reject:hover { 
    background: #C2184B; 
}
/* ---------- Empty State ---------- */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    font-style: italic;
    color: #666;
}

/* ---------- Modal Styling ---------- */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
}
.modal-content {
    background: #fff;
    margin: 5% auto;
    padding: 30px;
    border-radius: 12px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
}
.close {
    color: #000;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

/* ---------- Modal Grid ---------- */
.modal-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px 24px;
}
.modal-grid .detail-row {
    background: #f4f4f4;
    padding: 12px;
    border-radius: 8px;
}
.modal-grid .detail-row strong {
    display: block;
    font-weight: 600;
    color: #FF6F00;
    margin-bottom: 4px;
}
@media (max-width:600px){
    .modal-grid { grid-template-columns: 1fr; }
}

/* ---------- Success Message ---------- */
.success-message {
    background: #fff;
    color: #cc5500;
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    border-left: 4px solid #cc5500;
}
</style>

<?php if (isset($_GET['success'])): ?>
<div class="success-message">Action completed successfully!</div>
<?php endif; ?>

<div class="page-header">
    <h2><?= $_SESSION['role'] === 'faculty' ? 'Borrow Requests for Approval' : 'All Borrow Requests' ?></h2>
</div>

<div class="stat-summary">
    <div class="stat-box">
        <h3><?= $total ?></h3>
        <p>Total Requests</p>
    </div>
    <div class="stat-box">
        <h3><?= $pending_count ?></h3>
        <p>Pending</p>
    </div>
    <div class="stat-box">
        <h3><?= $approved_count ?></h3>
        <p>Approved</p>
    </div>
    <div class="stat-box">
        <h3><?= $rejected_count ?></h3>
        <p>Rejected</p>
    </div>
    <div class="stat-box">
        <h3><?= $returned_count ?></h3>
        <p>Returned</p>
    </div>
</div>


<div class="filter-bar">
    <input type="text" id="searchInput" placeholder="Search student name..." style="flex: 3;">
    <select id="statusFilter">
        <option value="">All Status</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="released">Released</option>
        <option value="returned">Returned</option>
    </select>
</div>

<div class="table-container">
    <table class="table" id="requestsTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Student</th>
                <th>Apparatus</th>
                <th>Qty</th>
                <?php if ($_SESSION['role'] !== 'faculty'): ?>
                <th>Faculty</th>
                <?php endif; ?>
                <th>Date Needed</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($res) > 0): ?>
                <?php while($r = mysqli_fetch_assoc($res)): ?>
                <tr data-status="<?= strtolower($r['status']); ?>">
    <td><?= $r['request_id']; ?></td>

    <!-- Student Column -->
    <td>
        <strong>
            <?= htmlspecialchars($r['student_name'] ?: $r['student_username'] ?: $r['student_email'] ?: ''); ?>
        </strong>
        <?php if (!empty($r['student_email'])): ?>
            <br><small style="color:#000;"><?= htmlspecialchars($r['student_email']); ?></small>
        <?php endif; ?>
    </td>

    <!-- Apparatus Column -->
    <td>
        <?= htmlspecialchars($r['apparatus_name'] ?? 'N/A'); ?>
        <br><small style="color:#000;"><?= htmlspecialchars($r['apparatus_category'] ?? ''); ?></small>
    </td>

    <!-- Quantity -->
    <td><?= $r['quantity']; ?></td>

    <!-- Faculty Column (only for admin/assistant) -->
    <?php if ($_SESSION['role'] !== 'faculty'): ?>
    <td><?= htmlspecialchars($r['faculty_name'] ?? ''); ?></td>
    <?php endif; ?>

    <!-- Date Needed -->
    <td>
        <?= date('M d, Y', strtotime($r['date_needed'])); ?>
        <br><small style="color:#000;"><?= htmlspecialchars($r['time_from'])." - ".htmlspecialchars($r['time_to']); ?></small>
    </td>

    <!-- Status -->
    <td><span class="status <?= strtolower($r['status']); ?>"><?= htmlspecialchars($r['status']); ?></span></td>

    <!-- Actions -->
    <td class="action-links">
        <?php if ($r['status'] === 'pending'): ?>
            <a href="view_requests.php?action=approve&id=<?= $r['request_id']; ?>" 
               class="btn-approve" 
               onclick="return confirm('Approve this request?');">Approve</a>
            <a href="view_requests.php?action=reject&id=<?= $r['request_id']; ?>" 
               class="btn-reject" 
               onclick="return confirm('Reject this request?');">Reject</a>
        <?php else: ?>
            <span style="color: #555; font-size: 13px;">No actions</span>
        <?php endif; ?>
    </td>
</tr>

                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="<?= $_SESSION['role'] === 'faculty' ? '7' : '8'; ?>" class="empty-state">No borrow requests found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal -->
<div id="detailsModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3 style="color: #cc5500; margin-bottom: 20px;">Request Details</h3>
        <div id="modalDetails" class="modal-grid"></div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('input', filterTable);
document.getElementById('statusFilter').addEventListener('change', filterTable);

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
    const rows = document.querySelectorAll('#requestsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const status = row.dataset.status;
        const matchesSearch = text.includes(searchTerm);
        const matchesStatus = !statusFilter || status === statusFilter;
        row.style.display = matchesSearch && matchesStatus ? '' : 'none';
    });
}

// Modal functions
function showDetails(id) {
    const modal = document.getElementById('detailsModal');
    const details = document.getElementById('modalDetails');

    fetch('get_request_details.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            details.innerHTML = `
                <div class="detail-row"><strong>Request ID:</strong> ${data.request_id}</div>
                <div class="detail-row"><strong>Student:</strong> ${data.student_name}</div>
                <div class="detail-row"><strong>Apparatus:</strong> ${data.apparatus_name}</div>
                <div class="detail-row"><strong>Quantity:</strong> ${data.quantity}</div>
                <div class="detail-row"><strong>Concentration:</strong> ${data.concentration || 'N/A'}</div>
                <div class="detail-row"><strong>Date Needed:</strong> ${data.date_needed}</div>
                <div class="detail-row"><strong>Time:</strong> ${data.time_from} - ${data.time_to}</div>
                <div class="detail-row"><strong>Subject:</strong> ${data.subject || 'N/A'}</div>
                <div class="detail-row"><strong>Schedule:</strong> ${data.schedule || 'N/A'}</div>
                <div class="detail-row"><strong>Room:</strong> ${data.room}</div>
                <div class="detail-row"><strong>Purpose:</strong> ${data.purpose}</div>
                <div class="detail-row"><strong>Status:</strong> <span class="status ${data.status.toLowerCase()}">${data.status}</span></div>
            `;
            modal.style.display = 'block';
        })
        .catch(error => {
            details.innerHTML = '<p style="color: red;">Error loading details</p>';
            modal.style.display = 'block';
        });
}

function closeModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('detailsModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
