<?php
require_once 'includes/db.php';

$id = intval($_GET['id'] ?? 0);
$result = $conn->query("SELECT * FROM apparatus WHERE apparatus_id = $id");

if (!$result || $result->num_rows === 0) {
    echo "<div class='container mt-5 text-center text-danger'>
            <h4>⚠️ Apparatus not found.</h4>
          </div>";
    require_once 'includes/footer.php';
    exit;
}

$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $category = trim($_POST['category']);
    $quantity = intval($_POST['quantity']);
    $condition = $_POST['condition'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE apparatus 
                            SET name = ?, category = ?, quantity = ?, `condition` = ?, status = ? 
                            WHERE apparatus_id = ?");
    $stmt->bind_param("ssissi", $name, $category, $quantity, $condition, $status, $id);
    $stmt->execute();

    // Redirect before sending any HTML
    header("Location: manage_inventory.php");
    exit;
}
?>

<style>
.form-container {
    max-width: 750px;
    margin: 60px auto;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    padding: 40px 45px;
    border-top: 6px solid #FF6F00; /* bright orange accent */
}

.form-container h2 {
    text-align: center;
    background: linear-gradient(135deg, #FF6F00, #FFA040);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 700;
    margin-bottom: 30px;
}

label.form-label {
    font-weight: 600;
    color: #333;
}

.form-control, .form-select {
    padding: 12px;
    border-radius: 6px;
    border: 1px solid #ccc;
    transition: border-color 0.3s;
}

.form-control:focus, .form-select:focus {
    border-color: #FF6F00;
    box-shadow: none;
}

.btn {
    padding: 10px 20px;
    font-weight: 600;
    border-radius: 6px;
    transition: all 0.3s;
}

.btn-orange {
    background: linear-gradient(135deg, #FF6F00, #FFA040);
    border: none;
    color: #fff;
}

.btn-orange:hover {
    background: linear-gradient(135deg, #E65100, #FFB74D);
    transform: translateY(-2px);
}

.btn-outline-secondary {
    border: 1px solid #FF6F00;
    color: #FF6F00;
    transition: all 0.3s;
}

.btn-outline-secondary:hover {
    background: #FF6F00;
    color: #fff;
    transform: translateY(-2px);
}

.bi {
    margin-right: 6px;
}
</style>

<div class="form-container">
    <h2><i class="bi bi-pencil-square"></i> Edit Apparatus</h2>

    <form method="POST" class="row g-3">
        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-journal-text"></i> Name</label>
            <input type="text" name="name" class="form-control" 
                   value="<?= htmlspecialchars($row['name']); ?>" required>
        </div>

        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-tags"></i> Category</label>
            <input type="text" name="category" class="form-control" 
                   value="<?= htmlspecialchars($row['category']); ?>" required>
        </div>

        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-hash"></i> Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1"
                   value="<?= htmlspecialchars($row['quantity']); ?>" required>
        </div>

        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-tools"></i> Condition</label>
            <select name="condition" class="form-select" required>
                <option value="Good" <?= ($row['condition'] === 'Good') ? 'selected' : ''; ?>>Good</option>
                <option value="Damaged" <?= ($row['condition'] === 'Damaged') ? 'selected' : ''; ?>>Damaged</option>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label"><i class="bi bi-info-circle"></i> Status</label>
            <select name="status" class="form-select" required>
                <option value="Available" <?= ($row['status'] === 'Available') ? 'selected' : ''; ?>>Available</option>
                <option value="Borrowed" <?= ($row['status'] === 'Borrowed') ? 'selected' : ''; ?>>Borrowed</option>
            </select>
        </div>

        <div class="col-12 text-center mt-4">
            <button type="submit" class="btn btn-orange px-4 me-2">
                <i class="bi bi-save"></i> Save Changes
            </button>
            <a href="manage_inventory.php" class="btn btn-outline-secondary px-4">
                <i class="bi bi-x-circle"></i> Cancel
            </a>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
