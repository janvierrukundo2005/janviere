<?php
include 'db.php';
include 'functions.php';
requireLogin();
$message = "";
$family_id = getFamilyIdForPage($conn);

if (isset($_POST['add_member'])) {
    $family_id = intval($_POST['family_id']);
    if (!canUseFamily($conn, $family_id)) die("Access denied.");
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $national = trim($_POST['national_id']);
    $gender = $_POST['gender'];
    $dob = $_POST['date_of_birth'];
    $relation = trim($_POST['relationship_to_head']);
    $martial = trim($_POST['martial_status'] ?? '');
    $education = trim($_POST['education_level']);
    $occupation = trim($_POST['occupation']);
    $phone = trim($_POST['phone']);
    $stmt = mysqli_prepare($conn, "INSERT INTO family_members (family_id, national_id, first_name, last_name, gender, date_of_birth, relationship_to_head, martial_status, education_level, occupation, phone) VALUES (?, NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "issssssssss", $family_id, $national, $first, $last, $gender, $dob, $relation, $martial, $education, $occupation, $phone);
    try {
        if (mysqli_stmt_execute($stmt)) {
            $message = "Family member added.";
            logAction($conn, "Add member", "Added a family member.");
        } else {
            $message = "Could not add member.";
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1062) throw $e;
        $message = "That National ID is already registered. Enter a different ID or leave it blank.";
    }
}
if (isset($_POST['delete_member'])) {
    $id = intval($_POST['member_id']);
    $family_id = intval($_POST['family_id']);
    if (!canUseFamily($conn, $family_id)) {
        die("Access denied.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM family_members WHERE member_id = ? AND family_id = ? AND is_head = 0"
    );
    mysqli_stmt_bind_param($stmt, "ii", $id, $family_id);
    mysqli_stmt_execute($stmt);
    $message = "Member removed if the member was not the family head.";
}
if (isset($_POST['set_head'])) {
    $id = intval($_POST['member_id']);
    $family_id = intval($_POST['family_id']);
    if (!canUseFamily($conn, $family_id)) {
        die("Access denied.");
    }

    mysqli_begin_transaction($conn);
    $reset_heads = mysqli_prepare(
        $conn,
        "UPDATE family_members SET is_head = 0 WHERE family_id = ?"
    );
    mysqli_stmt_bind_param($reset_heads, "i", $family_id);
    mysqli_stmt_execute($reset_heads);

    $set_head = mysqli_prepare(
        $conn,
        "UPDATE family_members
        SET is_head = 1, relationship_to_head = 'Head'
        WHERE member_id = ? AND family_id = ?"
    );
    mysqli_stmt_bind_param($set_head, "ii", $id, $family_id);
    mysqli_stmt_execute($set_head);

    $update_family = mysqli_prepare(
        $conn,
        "UPDATE families SET head_member_id = ? WHERE family_id = ?"
    );
    mysqli_stmt_bind_param($update_family, "ii", $id, $family_id);
    mysqli_stmt_execute($update_family);
    mysqli_commit($conn);
    $message = "Family head updated.";
}
include 'header.php';
?>
<div class="box">
    <h2>Family Members</h2>
    <?php if ($message) { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <?php if ($_SESSION['role'] != 'family') { ?>
        <form method="GET">
            <label for="family_id">Select Family</label>
            <select name="family_id" id="family_id" required>
                <option value="">Choose family</option>
<?php
$sql = "SELECT f.family_id, f.family_code, s.sector_name
        FROM families f
        JOIN villages v ON f.village_id = v.village_id
        JOIN cells c ON v.cell_id = c.cell_id
        JOIN sectors s ON c.sector_id = s.sector_id";
if ($_SESSION['role'] == 'intore') {
    $sql .= " WHERE s.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($f = mysqli_fetch_assoc($res)) {
    $selected = ($family_id == $f['family_id']) ? 'selected' : '';
    echo "<option value='" . $f['family_id'] . "' $selected>" .
        clean($f['family_code'] . " - " . $f['sector_name']) .
        "</option>";
}
?>
            </select>
            <button>Open Family</button>
        </form>
    <?php } ?>
    <?php if ($family_id && canUseFamily($conn, $family_id)) { ?>
        <form method="POST">
            <input type="hidden" name="family_id" value="<?php echo $family_id; ?>">
            <label for="first_name">First Name</label>
            <input id="first_name" name="first_name" required>
            <label for="last_name">Last Name</label>
            <input id="last_name" name="last_name" required>
            <label for="national_id">National ID</label>
            <input id="national_id" name="national_id">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option>Male</option>
                <option>Female</option>
            </select>
            <label for="date_of_birth">Date of Birth</label>
            <input id="date_of_birth" type="date" name="date_of_birth" required>
            <label for="relationship_to_head">Relationship to Head</label>
            <input id="relationship_to_head" name="relationship_to_head" required>
            <label for="martial_status">Martial Status</label>
            <input id="martial_status" type="text" name="martial_status">
            <label for="education_level">Education Level</label>
            <input id="education_level" name="education_level">
            <label for="occupation">Occupation</label>
            <input id="occupation" name="occupation">
            <label for="phone">Phone</label>
            <input id="phone" name="phone">
            <button name="add_member">Add Member</button>
        </form>
        <table>
            <tr>
                <th>Name</th>
                <th>Gender</th>
                <th>Relationship</th>
                <th>Head</th>
                <th>Actions</th>
            </tr>
<?php
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM family_members WHERE family_id = ? ORDER BY is_head DESC, member_id"
        );
        mysqli_stmt_bind_param($stmt, "i", $family_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($m = mysqli_fetch_assoc($res)) { ?>
            <tr>
                <td><?php echo clean($m['first_name'] . " " . $m['last_name']); ?></td>
                <td><?php echo clean($m['gender']); ?></td>
                <td><?php echo clean($m['relationship_to_head']); ?></td>
                <td><?php echo $m['is_head'] ? 'Yes' : 'No'; ?></td>
                <td class="actions">
                    <?php if (!$m['is_head']) { ?>
                        <form method="POST">
                            <input type="hidden" name="family_id" value="<?php echo $family_id; ?>">
                            <input type="hidden" name="member_id" value="<?php echo $m['member_id']; ?>">
                            <button name="set_head">Make Head</button>
                        </form>
                        <form method="POST" onsubmit="return confirm('Remove this member?');">
                            <input type="hidden" name="family_id" value="<?php echo $family_id; ?>">
                            <input type="hidden" name="member_id" value="<?php echo $m['member_id']; ?>">
                            <button name="delete_member">Delete</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </table>
    <?php } else { ?>
        <p>Select a family to manage its members.</p>
    <?php } ?>
</div>
<?php include 'footer.php'; ?>
