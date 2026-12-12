<?php
include 'db.php';
include 'functions.php';
requireLogin();
$message = "";

if (isset($_POST['add_individual'])) {
    $contract_id = intval($_POST['contract_id']);
    $member_id = intval($_POST['member_id']);
    $title = trim($_POST['duty_title']);
    $description = trim($_POST['description']);
    $target = trim($_POST['target']);
    $due_date = $_POST['due_date'] ?: null;

    $check = mysqli_prepare(
        $conn,
        "SELECT c.family_id
        FROM performance_contracts c
        JOIN family_members m ON m.family_id = c.family_id
        WHERE c.contract_id = ? AND m.member_id = ?"
    );
    mysqli_stmt_bind_param($check, "ii", $contract_id, $member_id);
    mysqli_stmt_execute($check);
    $family = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

    if (!$family || !canUseFamily($conn, $family['family_id'])) {
        $message = "The selected member and contract do not belong to the same family.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO individual_duties
            (contract_id, member_id, duty_title, description, target, due_date)
            VALUES (?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "iissss", $contract_id, $member_id, $title, $description, $target, $due_date);
        $message = mysqli_stmt_execute($stmt)
            ? "Individual duty added."
            : "Could not add individual duty.";
    }
}
if (isset($_POST['add_shared'])) {
    $contract_id = intval($_POST['contract_id']);
    $title = trim($_POST['shared_title']);
    $description = trim($_POST['shared_description']);
    $target = trim($_POST['shared_target']);
    $due_date = $_POST['shared_due'] ?: null;

    $check = mysqli_prepare($conn, "SELECT family_id FROM performance_contracts WHERE contract_id = ?");
    mysqli_stmt_bind_param($check, "i", $contract_id);
    mysqli_stmt_execute($check);
    $family = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

    if (!$family || !canUseFamily($conn, $family['family_id'])) {
        $message = "Access denied for this contract.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO shared_duties
            (contract_id, duty_title, description, target, due_date)
            VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "issss", $contract_id, $title, $description, $target, $due_date);

        if (mysqli_stmt_execute($stmt)) {
            $shared_id = mysqli_insert_id($conn);
            $members = mysqli_query(
                $conn,
                "SELECT member_id FROM family_members WHERE family_id = " . intval($family['family_id'])
            );
            while ($member = mysqli_fetch_assoc($members)) {
                $link = mysqli_prepare(
                    $conn,
                    "INSERT IGNORE INTO shared_duty_members (shared_duty_id, member_id) VALUES (?, ?)"
                );
                mysqli_stmt_bind_param($link, "ii", $shared_id, $member['member_id']);
                mysqli_stmt_execute($link);
            }
            $message = "Shared duty added and linked to all current family members.";
        } else {
            $message = "Could not add shared duty.";
        }
    }
}
if (isset($_POST['update_individual'])) {
    $id = intval($_POST['duty_id']);
    $status = $_POST['status'];
    $progress = max(0, min(100, intval($_POST['progress'])));
    $check = mysqli_prepare(
        $conn,
        "SELECT c.family_id
        FROM individual_duties d
        JOIN performance_contracts c ON d.contract_id = c.contract_id
        WHERE d.duty_id = ?"
    );
    mysqli_stmt_bind_param($check, "i", $id);
    mysqli_stmt_execute($check);
    $duty = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
    if (!$duty || !canUseFamily($conn, $duty['family_id'])) {
        die("Access denied.");
    }

    $stmt = mysqli_prepare($conn, "UPDATE individual_duties SET status = ?, progress_percentage = ? WHERE duty_id = ?");
    mysqli_stmt_bind_param($stmt, "sii", $status, $progress, $id);
    mysqli_stmt_execute($stmt);
    $message = "Individual duty updated.";
}
if (isset($_POST['update_shared'])) {
    $id = intval($_POST['shared_duty_id']);
    $status = $_POST['shared_status'];
    $progress = max(0, min(100, intval($_POST['shared_progress'])));
    $check = mysqli_prepare(
        $conn,
        "SELECT c.family_id
        FROM shared_duties d
        JOIN performance_contracts c ON d.contract_id = c.contract_id
        WHERE d.shared_duty_id = ?"
    );
    mysqli_stmt_bind_param($check, "i", $id);
    mysqli_stmt_execute($check);
    $duty = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
    if (!$duty || !canUseFamily($conn, $duty['family_id'])) {
        die("Access denied.");
    }

    $stmt = mysqli_prepare($conn, "UPDATE shared_duties SET status = ?, progress_percentage = ? WHERE shared_duty_id = ?");
    mysqli_stmt_bind_param($stmt, "sii", $status, $progress, $id);
    mysqli_stmt_execute($stmt);
    $message = "Shared duty updated.";
}
if (isset($_POST['delete_individual'])) {
    $id = intval($_POST['duty_id']);
    $check = mysqli_prepare(
        $conn,
        "SELECT c.family_id
        FROM individual_duties d
        JOIN performance_contracts c ON d.contract_id = c.contract_id
        WHERE d.duty_id = ?"
    );
    mysqli_stmt_bind_param($check, "i", $id);
    mysqli_stmt_execute($check);
    $duty = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
    if (!$duty || !canUseFamily($conn, $duty['family_id'])) {
        die("Access denied.");
    }

    $delete = mysqli_prepare($conn, "DELETE FROM individual_duties WHERE duty_id = ?");
    mysqli_stmt_bind_param($delete, "i", $id);
    mysqli_stmt_execute($delete);
    $message = "Individual duty deleted.";
}
if (isset($_POST['delete_shared'])) {
    $id = intval($_POST['shared_duty_id']);
    $check = mysqli_prepare(
        $conn,
        "SELECT c.family_id
        FROM shared_duties d
        JOIN performance_contracts c ON d.contract_id = c.contract_id
        WHERE d.shared_duty_id = ?"
    );
    mysqli_stmt_bind_param($check, "i", $id);
    mysqli_stmt_execute($check);
    $duty = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
    if (!$duty || !canUseFamily($conn, $duty['family_id'])) {
        die("Access denied.");
    }

    $delete = mysqli_prepare($conn, "DELETE FROM shared_duties WHERE shared_duty_id = ?");
    mysqli_stmt_bind_param($delete, "i", $id);
    mysqli_stmt_execute($delete);
    $message = "Shared duty deleted.";
}
include 'header.php';
?>
<div class="box">
    <h2>Performance Duties</h2>
    <?php if ($message) { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <p class="small">Choose a contract and a member from the same family. Shared duties are linked to all family members when created.</p>
    <h3>Add Individual Duty</h3>
    <form method="POST">
        Contract
        <select name="contract_id" required>
            <option value="">Select contract</option>
<?php
$sql = "SELECT c.contract_id, c.contract_title, c.contract_year, f.family_code
        FROM performance_contracts c
        JOIN families f ON c.family_id = f.family_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE c.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " JOIN villages v ON f.village_id = v.village_id
              JOIN cells ce ON v.cell_id = ce.cell_id
              WHERE ce.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($c = mysqli_fetch_assoc($res)) {
    echo "<option value='" . $c['contract_id'] . "'>" .
        clean($c['family_code'] . " - " . $c['contract_title'] . " (" . $c['contract_year'] . ")") .
        "</option>";
}
?>
        </select>
        Member
        <select name="member_id" required>
            <option value="">Select member</option>
<?php
$sql = "SELECT m.member_id, m.first_name, m.last_name, f.family_code
        FROM family_members m
        JOIN families f ON m.family_id = f.family_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE f.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " JOIN villages v ON f.village_id = v.village_id
              JOIN cells ce ON v.cell_id = ce.cell_id
              WHERE ce.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($m = mysqli_fetch_assoc($res)) {
    echo "<option value='" . $m['member_id'] . "'>" .
        clean($m['family_code'] . " - " . $m['first_name'] . " " . $m['last_name']) .
        "</option>";
}
?>
        </select>
        Duty Title <input name="duty_title" required>
        Description <textarea name="description"></textarea>
        Target <input name="target">
        Due Date <input type="date" name="due_date">
        <button name="add_individual">Add Individual Duty</button>
    </form>

    <hr>
    <h3>Add Shared Family Duty</h3>
    <form method="POST">
        Contract
        <select name="contract_id" required>
            <option value="">Select contract</option>
<?php
$sql = "SELECT c.contract_id, c.contract_title, c.contract_year, f.family_code
        FROM performance_contracts c
        JOIN families f ON c.family_id = f.family_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE c.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " JOIN villages v ON f.village_id = v.village_id
              JOIN cells ce ON v.cell_id = ce.cell_id
              WHERE ce.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($c = mysqli_fetch_assoc($res)) {
    echo "<option value='" . $c['contract_id'] . "'>" .
        clean($c['family_code'] . " - " . $c['contract_title'] . " (" . $c['contract_year'] . ")") .
        "</option>";
}
?>
        </select>
        Duty Title <input name="shared_title" required>
        Description <textarea name="shared_description"></textarea>
        Target <input name="shared_target">
        Due Date <input type="date" name="shared_due">
        <button name="add_shared">Add Shared Duty</button>
    </form>
</div>
<div class="box">
    <h3>Individual Duties</h3>
    <table>
        <tr>
            <th>Family</th>
            <th>Member</th>
            <th>Duty</th>
            <th>Progress</th>
            <th>Update</th>
            <th>Delete</th>
        </tr>
<?php
$sql = "SELECT d.*, m.first_name, m.last_name, f.family_code
        FROM individual_duties d
        JOIN family_members m ON d.member_id = m.member_id
        JOIN performance_contracts c ON d.contract_id = c.contract_id
        JOIN families f ON c.family_id = f.family_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE f.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " JOIN villages v ON f.village_id = v.village_id
              JOIN cells ce ON v.cell_id = ce.cell_id
              WHERE ce.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($d = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo clean($d['family_code']); ?></td>
            <td><?php echo clean($d['first_name'] . " " . $d['last_name']); ?></td>
            <td><?php echo clean($d['duty_title']); ?></td>
            <td><?php echo clean($d['status']) . " - " . $d['progress_percentage']; ?>%</td>
            <td>
                <form method="POST">
                    <input type="hidden" name="duty_id" value="<?php echo $d['duty_id']; ?>">
                    <select name="status">
                        <?php foreach (['Pending', 'In Progress', 'Completed'] as $status) { ?>
                            <option <?php if ($d['status'] == $status) echo 'selected'; ?>>
                                <?php echo $status; ?>
                            </option>
                        <?php } ?>
                    </select>
                    <input type="number" name="progress" min="0" max="100" value="<?php echo $d['progress_percentage']; ?>">
                    <button name="update_individual">Update</button>
                </form>
            </td>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this duty?');">
                    <input type="hidden" name="duty_id" value="<?php echo $d['duty_id']; ?>">
                    <button name="delete_individual">Delete</button>
                </form>
            </td>
        </tr>
<?php } ?>
    </table>
</div>
<div class="box">
    <h3>Shared Family Duties</h3>
    <table>
        <tr>
            <th>Family</th>
            <th>Duty</th>
            <th>Progress</th>
            <th>Update</th>
            <th>Delete</th>
        </tr>
<?php
$sql = "SELECT d.*, f.family_code
        FROM shared_duties d
        JOIN performance_contracts c ON d.contract_id = c.contract_id
        JOIN families f ON c.family_id = f.family_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE f.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " JOIN villages v ON f.village_id = v.village_id
              JOIN cells ce ON v.cell_id = ce.cell_id
              WHERE ce.sector_id = " . intval($_SESSION['sector_id']);
}
$res = mysqli_query($conn, $sql);
while ($d = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo clean($d['family_code']); ?></td>
            <td><?php echo clean($d['duty_title']); ?></td>
            <td><?php echo clean($d['status']) . " - " . $d['progress_percentage']; ?>%</td>
            <td>
                <form method="POST">
                    <input type="hidden" name="shared_duty_id" value="<?php echo $d['shared_duty_id']; ?>">
                    <select name="shared_status">
                        <?php foreach (['Pending', 'In Progress', 'Completed'] as $status) { ?>
                            <option <?php if ($d['status'] == $status) echo 'selected'; ?>>
                                <?php echo $status; ?>
                            </option>
                        <?php } ?>
                    </select>
                    <input type="number" name="shared_progress" min="0" max="100" value="<?php echo $d['progress_percentage']; ?>">
                    <button name="update_shared">Update</button>
                </form>
            </td>
            <td>
                <form method="POST" onsubmit="return confirm('Delete this shared duty?');">
                    <input type="hidden" name="shared_duty_id" value="<?php echo $d['shared_duty_id']; ?>">
                    <button name="delete_shared">Delete</button>
                </form>
            </td>
        </tr>
<?php } ?>
    </table>
</div>
<?php include 'footer.php'; ?>
