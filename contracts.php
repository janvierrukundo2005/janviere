<?php
include 'db.php';
include 'functions.php';
requireLogin();
$message = "";
if (isset($_POST['add_contract'])) {
    $family_id = intval($_POST['family_id']);
    if (!canUseFamily($conn, $family_id)) die("Access denied.");
    $title = trim($_POST['contract_title']);
    $year = intval($_POST['contract_year']);
    $objectives = trim($_POST['objectives']);
    $start = $_POST['start_date'] ?: null;
    $end = $_POST['end_date'] ?: null;
    $created_by = $_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, "INSERT INTO performance_contracts (family_id, contract_title, contract_year, objectives, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isisssi", $family_id, $title, $year, $objectives, $start, $end, $created_by);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Contract created.";
        logAction($conn, "Create contract", "Created a performance contract.");
    } else {
        $message = "Could not create contract. Check the family and ensure it has no contract for that year.";
    }
}
if (isset($_POST['update_contract'])) {
    $id = intval($_POST['contract_id']);
    $status = $_POST['status'];
    $title = trim($_POST['contract_title']);

    $stmt = mysqli_prepare($conn, "SELECT family_id FROM performance_contracts WHERE contract_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$row || !canUseFamily($conn, $row['family_id'])) {
        die("Access denied.");
    }

    $update = mysqli_prepare($conn, "UPDATE performance_contracts SET contract_title = ?, status = ? WHERE contract_id = ?");
    mysqli_stmt_bind_param($update, "ssi", $title, $status, $id);
    mysqli_stmt_execute($update);
    $message = "Contract updated.";
}
if (isset($_POST['delete_contract'])) {
    $id = intval($_POST['contract_id']);
    $stmt = mysqli_prepare($conn, "SELECT family_id FROM performance_contracts WHERE contract_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$row || !canUseFamily($conn, $row['family_id'])) {
        die("Access denied.");
    }

    $delete = mysqli_prepare($conn, "DELETE FROM performance_contracts WHERE contract_id = ?");
    mysqli_stmt_bind_param($delete, "i", $id);
    mysqli_stmt_execute($delete);
    $message = "Contract deleted with its duties.";
}
include 'header.php';
?>
<div class="box">
    <h2>Performance Contracts</h2>
    <?php if ($message) { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <form method="POST">
        Family
        <select name="family_id" required>
            <option value="">Select family</option>
<?php
$sql = "SELECT f.family_id, f.family_code, s.sector_name
        FROM families f
        JOIN villages v ON f.village_id = v.village_id
        JOIN cells c ON v.cell_id = c.cell_id
        JOIN sectors s ON c.sector_id = s.sector_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE f.family_id = " . intval($_SESSION['family_id']);
}
if ($_SESSION['role'] == 'intore') {
    $sql .= " WHERE s.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($f = mysqli_fetch_assoc($res)) {
    echo "<option value='" . $f['family_id'] . "'>" .
        clean($f['family_code'] . " - " . $f['sector_name']) .
        "</option>";
}
?>
        </select>
        Contract Title <input name="contract_title" required>
        Contract Year <input type="number" name="contract_year" value="<?php echo date('Y'); ?>" required>
        Objectives <textarea name="objectives"></textarea>
        Start Date <input type="date" name="start_date">
        End Date <input type="date" name="end_date">
        <button name="add_contract">Create Contract</button>
    </form>
</div>
<div class="box">
    <h3>Existing Contracts</h3>
    <table>
        <tr>
            <th>Family</th>
            <th>Title</th>
            <th>Year</th>
            <th>Status</th>
            <th>Update</th>
            <th>Delete</th>
        </tr>
<?php
$sql = "SELECT c.*, f.family_code
        FROM performance_contracts c
        JOIN families f ON c.family_id = f.family_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE c.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " JOIN villages v ON f.village_id = v.village_id
              JOIN cells ce ON v.cell_id = ce.cell_id
              WHERE ce.sector_id = " . intval($_SESSION['sector_id']);
}
$sql .= " ORDER BY c.contract_year DESC";
$res = mysqli_query($conn, $sql);
while ($c = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo clean($c['family_code']); ?></td>
            <td><?php echo clean($c['contract_title']); ?></td>
            <td><?php echo clean($c['contract_year']); ?></td>
            <td><?php echo clean($c['status']); ?></td>
            <td>
                <form method="POST">
                    <input type="hidden" name="contract_id" value="<?php echo $c['contract_id']; ?>">
                    <input name="contract_title" value="<?php echo clean($c['contract_title']); ?>" required>
                    <select name="status">
                        <option <?php if ($c['status'] == 'Draft') echo 'selected'; ?>>Draft</option>
                        <option <?php if ($c['status'] == 'Active') echo 'selected'; ?>>Active</option>
                        <option <?php if ($c['status'] == 'Completed') echo 'selected'; ?>>Completed</option>
                    </select>
                    <button name="update_contract">Save</button>
                </form>
            </td>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this contract and its duties?');">
                    <input type="hidden" name="contract_id" value="<?php echo $c['contract_id']; ?>">
                    <button name="delete_contract">Delete</button>
                </form>
            </td>
        </tr>
<?php } ?>
    </table>
</div>
<?php include 'footer.php'; ?>
