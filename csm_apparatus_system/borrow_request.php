<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo "<p class='text-center mt-5'>Access denied.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$msg = '';
$msgClass = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request'])) {
    $student_id = $_SESSION['user_id'];
    $apparatus_id = intval($_POST['apparatus_id']);
    $quantity = intval($_POST['quantity']);
    $concentration = trim($_POST['concentration']);
    $date_requested = $_POST['date_requested'];
    $date_needed = $_POST['date_needed'];
    $time_from = $_POST['time_from'];
    $time_to = $_POST['time_to'];
    $subject = trim($_POST['subject']);
    $schedule = trim($_POST['schedule']);
    $room = trim($_POST['room']);
    $purpose = trim($_POST['purpose']);
    $faculty_id = intval($_POST['faculty_id']);

    $check = mysqli_query($conn, "SELECT quantity, name FROM apparatus WHERE apparatus_id = $apparatus_id");
    $row = mysqli_fetch_assoc($check);

    if (!$row) {
        $msg = "Selected reagent/apparatus not found.";
        $msgClass = "error";
    } elseif ($quantity > $row['quantity']) {
        $msg = "Requested quantity exceeds available stock ({$row['quantity']}).";
        $msgClass = "error";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO borrow_requests 
            (student_id, faculty_id, apparatus_id, quantity, concentration, date_requested, date_needed, time_from, time_to, subject, schedule, room, purpose) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iiissssssssss', $student_id, $faculty_id, $apparatus_id, $quantity, $concentration, $date_requested, $date_needed, $time_from, $time_to, $subject, $schedule, $room, $purpose);

        if (mysqli_stmt_execute($stmt)) {
            $msg = "Request submitted successfully! Please wait for instructor approval.";
            $msgClass = "success";
            add_log($conn, $student_id, "Borrow Request", "Requested {$row['name']} (Qty: $quantity)");
        } else {
            $msg = "Error sending request. Please try again.";
            $msgClass = "error";
        }
    }
}

$apparatus = mysqli_query($conn, "SELECT apparatus_id, name, quantity, category FROM apparatus WHERE quantity > 0 ORDER BY name");
$faculties = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE role = 'faculty' ORDER BY full_name");
?>

<style>
/* ===== FORM CONTAINER ===== */
.container-form {
    background: #F5F5F5;
    max-width: 900px;
    margin: 40px auto;
    padding: 35px 40px;
    border-radius: 16px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.08);
}

.container-form h2 {
    text-align: center;
    color: #FF6B00;
    margin-bottom: 10px;
    font-size: 28px;
    font-weight: bold;
}

.container-form .subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 35px;
    font-size: 15px;
}

.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 28px;
    font-size: 15px;
    font-weight: 500;
}

.alert.success {
    background: #16A34A;
    color: white;
    border-left: 4px solid #FF6B00;
}

.alert.error {
    background: #E11D48;
    color: white;
    border-left: 4px solid #FF6B00;
}

form label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #111827;
    font-size: 14px;
}

form select,
form input[type="text"],
form input[type="number"],
form input[type="date"],
form input[type="time"],
form textarea {
    width: 100%;
    padding: 13px 16px;
    margin-bottom: 22px;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    font-size: 14px;
    background-color: #fff;
    transition: all 0.3s;
}

form select:focus,
form input:focus,
form textarea:focus {
    outline: none;
    border-color: #FF6B00;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(255,111,0,0.1);
}

form textarea {
    min-height: 100px;
    resize: vertical;
}

form button {
    display: block;
    width: 100%;
    background: linear-gradient(135deg, #FF6B00 0%, #FF3D00 100%);
    color: white;
    border: none;
    padding: 15px;
    font-size: 17px;
    font-weight: 600;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.3s;
}

form button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255,111,0,0.4);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-group {
    margin-bottom: 0;
}

.apparatus-info {
    font-size: 12px;
    color: #666;
    margin-top: -18px;
    margin-bottom: 18px;
}
</style>

<div class="container-form mb-5">
    <h2><i class="bi bi-beaker"></i> CHEMICAL REQUISITION FORM</h2>
    <p class="subtitle">College of Science and Mathematics</p>

    <?php if ($msg): ?>
        <div class="alert <?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label><i class="bi bi-calendar-check"></i> Date Requested</label>
                <input type="date" name="date_requested" value="<?= date('Y-m-d'); ?>" required>
            </div>

            <div class="form-group">
                <label><i class="bi bi-person-badge"></i> Instructor for Approval</label>
                <select name="faculty_id" required>
                    <option value="">-- Select Instructor --</option>
                    <?php 
                    mysqli_data_seek($faculties, 0);
                    while ($f = mysqli_fetch_assoc($faculties)): 
                    ?>
                        <option value="<?= $f['user_id'] ?>"><?= htmlspecialchars($f['full_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label><i class="bi bi-calendar-event"></i> Date Needed</label>
                <input type="date" name="date_needed" min="<?= date('Y-m-d'); ?>" required>
            </div>

            <div class="form-group">
                <label><i class="bi bi-clock"></i> Time From</label>
                <input type="time" name="time_from" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label><i class="bi bi-clock-history"></i> Time To</label>
                <input type="time" name="time_to" required>
            </div>

            <div class="form-group">
                <label><i class="bi bi-journal-text"></i> Subject</label>
                <input type="text" name="subject" placeholder="e.g., Chemistry 101" required>
            </div>
        </div>

        <label><i class="bi bi-calendar3"></i> Schedule (Auto-filled)</label>
        <input type="text" name="schedule" id="schedule" readonly required style="background-color:#f3f3f3;">

        <label><i class="bi bi-building"></i> Room / Laboratory</label>
        <select name="room" required>
            <option value="">-- Select Room --</option>
            <optgroup label="Lab Rooms">
                <option value="CSM 101">CSM 101</option>
                <option value="CSM 103">CSM 103</option>
                <option value="MS 301">MS 301</option>
                <option value="CSM 104">CSM 104</option>
                <option value="MS 101">MS 101</option>
            </optgroup>
            <optgroup label="Lecture Rooms">
                <option value="CSM 206">CSM 206</option>
                <option value="CSM 202">CSM 202</option>
                <option value="MS 302">MS 302</option>
                <option value="CSM 11">CSM 11</option>
            </optgroup>
        </select>

        <label><i class="bi bi-box-seam"></i> Name of Reagent / Apparatus</label>
        <select name="apparatus_id" id="apparatus_select" required>
            <option value="">-- Select Item --</option>
            <?php 
            mysqli_data_seek($apparatus, 0);
            while ($a = mysqli_fetch_assoc($apparatus)): 
            ?>
                <option value="<?= $a['apparatus_id'] ?>" 
                        data-quantity="<?= $a['quantity'] ?>"
                        data-category="<?= htmlspecialchars($a['category']) ?>">
                    <?= htmlspecialchars($a['name']) ?> - <?= htmlspecialchars($a['category']) ?> (Available: <?= $a['quantity'] ?>)
                </option>
            <?php endwhile; ?>
        </select>
        <div class="apparatus-info" id="apparatus-info"></div>

        <div class="form-row">
            <div class="form-group">
                <label><i class="bi bi-droplet-half"></i> Concentration/State</label>
                <input type="text" name="concentration" placeholder="e.g., 1M, solid, liquid" required>
            </div>

            <div class="form-group">
                <label><i class="bi bi-boxes"></i> Volume/Amount Needed</label>
                <input type="number" name="quantity" id="quantity_input" min="1" placeholder="Enter quantity" required>
            </div>
        </div>

        <label><i class="bi bi-pencil-square"></i> Purpose / Activity</label>
        <textarea name="purpose" required placeholder="Describe the purpose or activity for this request"></textarea>

        <button name="request" type="submit"><i class="bi bi-check-circle"></i> Submit Request</button>
    </form>
</div>

<script>
// Apparatus info display
document.getElementById('apparatus_select').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    const quantity = selected.dataset.quantity;
    const category = selected.dataset.category;
    const infoDiv = document.getElementById('apparatus-info');
    
    if (quantity) {
        infoDiv.innerHTML = `<strong>Category:</strong> ${category} | <strong>Available Stock:</strong> ${quantity} units`;
    } else {
        infoDiv.innerHTML = '';
    }
});

// Quantity validation
document.getElementById('quantity_input').addEventListener('input', function() {
    const selected = document.getElementById('apparatus_select');
    const maxQty = selected.options[selected.selectedIndex].dataset.quantity;
    
    if (maxQty && parseInt(this.value) > parseInt(maxQty)) {
        this.setCustomValidity(`Maximum available quantity is ${maxQty}`);
    } else {
        this.setCustomValidity('');
    }
});

// Auto-fill schedule based on date/time
function updateSchedule() {
    const dateNeeded = document.querySelector('input[name="date_needed"]').value;
    const timeFrom = document.querySelector('input[name="time_from"]').value;
    const timeTo = document.querySelector('input[name="time_to"]').value;
    const scheduleField = document.getElementById('schedule');

    if (dateNeeded && timeFrom && timeTo) {
        const dateObj = new Date(dateNeeded);
        const formattedDate = dateObj.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' });

        const formatTime = (t) => {
            let [h, m] = t.split(':');
            h = parseInt(h);
            const ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            return `${h}:${m} ${ampm}`;
        };

        const scheduleText = `${formattedDate} from ${formatTime(timeFrom)} to ${formatTime(timeTo)}`;
        scheduleField.value = scheduleText;
    } else {
        scheduleField.value = '';
    }
}

document.querySelector('input[name="date_needed"]').addEventListener('change', updateSchedule);
document.querySelector('input[name="time_from"]').addEventListener('input', updateSchedule);
document.querySelector('input[name="time_to"]').addEventListener('input', updateSchedule);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
