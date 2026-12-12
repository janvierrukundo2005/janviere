<?php
include 'db.php';
include 'functions.php';
requireLogin();
if ($_SESSION['role'] == 'family') {
    die("Access denied.");
}

$message = "";
if (isset($_POST['save'])) {
    $code = trim($_POST['family_code']);
    $village_id = intval($_POST['village_id']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $gender = $_POST['gender'];
    $dob = $_POST['date_of_birth'];
    $source = $_SESSION['role'];
    $created_by = $_SESSION['user_id'];

    $vcheck = mysqli_prepare($conn, "SELECT s.sector_id FROM villages v JOIN cells c ON v.cell_id=c.cell_id JOIN sectors s ON c.sector_id=s.sector_id WHERE v.village_id=?");
    mysqli_stmt_bind_param($vcheck, "i", $village_id);
    mysqli_stmt_execute($vcheck);
    $vrow = mysqli_fetch_assoc(mysqli_stmt_get_result($vcheck));

    if (!$vrow || ($_SESSION['role'] == 'intore' && $vrow['sector_id'] != $_SESSION['sector_id'])) {
        $message = "You can only register a family in your assigned sector.";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $family_stmt = mysqli_prepare($conn, "INSERT INTO families (family_code, village_id, address, phone, registration_source, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($family_stmt, "sisssi", $code, $village_id, $address, $phone, $source, $created_by);
            if (!mysqli_stmt_execute($family_stmt)) {
                throw new Exception("Family could not be saved. Family code may already exist.");
            }
            $family_id = mysqli_insert_id($conn);

            $relation = "Head";
            $is_head = 1;
            $member_stmt = mysqli_prepare($conn, "INSERT INTO family_members (family_id, first_name, last_name, gender, date_of_birth, relationship_to_head, phone, is_head) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($member_stmt, "issssssi", $family_id, $first, $last, $gender, $dob, $relation, $phone, $is_head);
            if (!mysqli_stmt_execute($member_stmt)) {
                throw new Exception("Family head details could not be saved.");
            }
            $head_id = mysqli_insert_id($conn);

            $update_family_stmt = mysqli_prepare($conn, "UPDATE families SET head_member_id=? WHERE family_id=?");
            mysqli_stmt_bind_param($update_family_stmt, "ii", $head_id, $family_id);
            mysqli_stmt_execute($update_family_stmt);
            mysqli_commit($conn);
            $message = "Family registered successfully. Add a login account from Manage Users if the family needs one.";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $message = $e->getMessage();
        }
    }
}
include 'header.php';
?>
<div class="box">
<h2>Register Family (Assisted Registration)</h2>
<?php if ($message) echo "<p class='message'>".clean($message)."</p>"; ?>
<form method="POST">
Family Code <input name="family_code" required>
Village
<select name="village_id" required>
<option value="">Select village</option>
<?php
$sql = "SELECT v.village_id, v.village_name, c.cell_name, s.sector_name
        FROM villages v
        JOIN cells c ON v.cell_id = c.cell_id
        JOIN sectors s ON c.sector_id = s.sector_id";
if ($_SESSION['role'] == 'intore') {
    $sql .= " WHERE s.sector_id = " . intval($_SESSION['sector_id']);
}
$sql .= " ORDER BY s.sector_name, c.cell_name, v.village_name";
$res = mysqli_query($conn, $sql);
while ($v = mysqli_fetch_assoc($res)) {
    echo "<option value='" . $v['village_id'] . "'>" .
        clean($v['sector_name'] . " / " . $v['cell_name'] . " / " . $v['village_name']) .
        "</option>";
}
?>
</select>
Address <input name="address">
Family Phone <input name="phone">
<h3>Family Head</h3>
First Name <input name="first_name" required>
Last Name <input name="last_name" required>
Gender <select name="gender"><option>Male</option><option>Female</option></select>
Date of Birth <input type="date" name="date_of_birth" required>
<button name="save">Save Family</button>
</form>
</div>
<?php include 'footer.php'; ?>
