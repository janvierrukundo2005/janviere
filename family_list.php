<?php
include 'db.php';
include 'functions.php';
requireLogin();
include 'header.php';

if (isset($_POST['delete_family']) && $_SESSION['role'] == 'admin') {
    $delete_id = intval($_POST['family_id']);
    $del = mysqli_prepare($conn, "DELETE FROM families WHERE family_id = ?");
    mysqli_stmt_bind_param($del, "i", $delete_id);
    mysqli_stmt_execute($del);
    echo "<p class='message'>Family deleted. Related members and contracts are also deleted according to the database relationships.</p>";
}

$sql = "SELECT f.family_id, f.family_code, f.phone, v.village_name,
               s.sector_name, m.first_name, m.last_name
        FROM families f
        JOIN villages v ON f.village_id = v.village_id
        JOIN cells c ON v.cell_id = c.cell_id
        JOIN sectors s ON c.sector_id = s.sector_id
        LEFT JOIN family_members m ON f.head_member_id = m.member_id";
if ($_SESSION['role'] == 'family') {
    $sql .= " WHERE f.family_id = " . intval($_SESSION['family_id']);
} elseif ($_SESSION['role'] == 'intore') {
    $sql .= " WHERE s.sector_id = " . intval($_SESSION['sector_id']);
}
$sql .= " ORDER BY f.family_id DESC";
$result = mysqli_query($conn, $sql);
?>
<div class="box">
    <h2>Families</h2>
    <table>
        <tr>
            <th>Family Code</th>
            <th>Head of Family</th>
            <th>Sector</th>
            <th>Village</th>
            <th>Phone</th>
            <th>Details</th>
            <th>Admin Actions</th>
        </tr>
        <?php while ($f = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?php echo clean($f['family_code']); ?></td>
                <td><?php echo clean(trim($f['first_name'] . " " . $f['last_name'])); ?></td>
                <td><?php echo clean($f['sector_name']); ?></td>
                <td><?php echo clean($f['village_name']); ?></td>
                <td><?php echo clean($f['phone']); ?></td>
                <td><a href="family_view.php?family_id=<?php echo $f['family_id']; ?>">View Contract</a></td>
                <td>
                    <?php if ($_SESSION['role'] == 'admin') { ?>
                        <a href="family_edit.php?family_id=<?php echo $f['family_id']; ?>">Edit</a>
                        <form method="POST" onsubmit="return confirm('Delete this family and its related records?');">
                            <input type="hidden" name="family_id" value="<?php echo $f['family_id']; ?>">
                            <button name="delete_family">Delete</button>
                        </form>
                    <?php } else { ?>
                        —
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
    <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'intore') { ?>
        <p><a class="button" href="family_form.php">Register a Family</a></p>
    <?php } ?>
</div>
<?php include 'footer.php'; ?>
