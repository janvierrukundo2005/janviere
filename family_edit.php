<?php
include 'db.php';
include 'functions.php';
requireAdmin();

$family_id = intval($_GET['family_id'] ?? $_POST['family_id'] ?? 0);
$message = "";

if (isset($_POST['update_family'])) {
    $code = trim($_POST['family_code']);
    $village_id = intval($_POST['village_id']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE families
        SET family_code = ?, village_id = ?, address = ?, phone = ?
        WHERE family_id = ?"
    );
    mysqli_stmt_bind_param($stmt, "sissi", $code, $village_id, $address, $phone, $family_id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Family information updated.";
    } else {
        $message = "Could not update family. Check that the family code is unique.";
    }
}

$stmt = mysqli_prepare($conn, "SELECT * FROM families WHERE family_id = ?");
mysqli_stmt_bind_param($stmt, "i", $family_id);
mysqli_stmt_execute($stmt);
$family = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$family) die("Family not found.");

include 'header.php';
?>
<div class="box">
    <h2>Edit Family Information</h2>
    <?php if ($message) { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <form method="POST">
        <input type="hidden" name="family_id" value="<?php echo $family_id; ?>">
        Family Code <input name="family_code" value="<?php echo clean($family['family_code']); ?>" required>
        Village
        <select name="village_id" required>
<?php
$res = mysqli_query(
    $conn,
    "SELECT v.village_id, v.village_name, c.cell_name, s.sector_name
    FROM villages v
    JOIN cells c ON v.cell_id = c.cell_id
    JOIN sectors s ON c.sector_id = s.sector_id
    ORDER BY s.sector_name, c.cell_name, v.village_name"
);
while ($v = mysqli_fetch_assoc($res)) {
    $selected = ($v['village_id'] == $family['village_id']) ? 'selected' : '';
    echo "<option value='" . $v['village_id'] . "' " . $selected . ">" .
        clean($v['sector_name'] . " / " . $v['cell_name'] . " / " . $v['village_name']) .
        "</option>";
}
?>
        </select>
        Address <input name="address" value="<?php echo clean($family['address']); ?>">
        Phone <input name="phone" value="<?php echo clean($family['phone']); ?>">
        <button name="update_family">Save Changes</button>
    </form>
</div>
<?php include 'footer.php'; ?>
