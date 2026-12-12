<?php
include 'db.php';
include 'functions.php';
requireAdmin();
$message = "";

if (isset($_POST['add_user'])) {
    $name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $sector_id = ($_POST['sector_id'] != '') ? intval($_POST['sector_id']) : null;
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO users (full_name, username, email, password, phone, role, sector_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "ssssssi", $name, $username, $email, $password, $phone, $role, $sector_id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "User account created.";
    } else {
        $message = "Could not create user. Username or email may already exist.";
    }
}
if (isset($_POST['change_status'])) {
    $id = intval($_POST['user_id']);
    $active = intval($_POST['active']);
    if ($id == $_SESSION['user_id'] && $active == 0) {
        $message = "You cannot deactivate your own account.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET is_active = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $active, $id);
        mysqli_stmt_execute($stmt);
        $message = "User status updated.";
    }
}
include 'header.php';
?>
<div class="box">
    <h2>Manage User Accounts</h2>
    <?php if ($message) { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <form method="POST">
        Full Name <input name="full_name" required>
        Username <input name="username" required>
        Email <input type="email" name="email" required>
        Phone <input name="phone">
        Role
        <select name="role">
            <option value="intore">Intore</option>
            <option value="admin">Administrator</option>
        </select>
        Assigned Sector (for Intore)
        <select name="sector_id">
            <option value="">Not assigned</option>
<?php
$sectors = mysqli_query($conn, "SELECT sector_id, sector_name FROM sectors ORDER BY sector_name");
while ($sector = mysqli_fetch_assoc($sectors)) { ?>
            <option value="<?php echo $sector['sector_id']; ?>">
                <?php echo clean($sector['sector_name']); ?>
            </option>
<?php } ?>
        </select>
        Password <input type="password" name="password" minlength="6" required>
        <button name="add_user">Create User</button>
    </form>
</div>
<div class="box">
    <h3>System Users</h3>
    <table>
        <tr>
            <th>Name</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Sector</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
<?php
$sql = "SELECT u.*, s.sector_name
        FROM users u
        LEFT JOIN sectors s ON u.sector_id = s.sector_id
        ORDER BY u.user_id DESC";
$res = mysqli_query($conn, $sql);
while ($u = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo clean($u['full_name']); ?></td>
            <td><?php echo clean($u['username']); ?></td>
            <td><?php echo clean($u['email']); ?></td>
            <td><?php echo clean($u['role']); ?></td>
            <td><?php echo clean($u['sector_name']); ?></td>
            <td><?php echo $u['is_active'] ? 'Active' : 'Inactive'; ?></td>
            <td>
                <?php if ($u['user_id'] != $_SESSION['user_id']) { ?>
                    <form method="POST">
                        <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                        <input type="hidden" name="active" value="<?php echo $u['is_active'] ? 0 : 1; ?>">
                        <button name="change_status">
                            <?php echo $u['is_active'] ? 'Deactivate' : 'Activate'; ?>
                        </button>
                    </form>
                <?php } ?>
            </td>
        </tr>
<?php } ?>
    </table>
</div>
<?php include 'footer.php'; ?>
