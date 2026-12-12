<?php
include 'db.php';
include 'functions.php';
requireLogin();
include 'header.php';

if ($_SESSION['role'] == 'admin') {
    $families = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM families"))['total'];
    $members = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM family_members"))['total'];
    $contracts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM performance_contracts"))['total'];
} elseif ($_SESSION['role'] == 'family') {
    $fid = intval($_SESSION['family_id']);
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM family_members WHERE family_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $fid);
    mysqli_stmt_execute($stmt);
    $members = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM performance_contracts WHERE family_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $fid);
    mysqli_stmt_execute($stmt);
    $contracts = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    $families = 1;
} else {
    $sector = intval($_SESSION['sector_id']);
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
        FROM families f
        JOIN villages v ON f.village_id = v.village_id
        JOIN cells c ON v.cell_id = c.cell_id
        WHERE c.sector_id = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $sector);
    mysqli_stmt_execute($stmt);
    $families = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
    $members = 0;
    $contracts = 0;
}
?>
<div class="box">
    <h2>Dashboard</h2>
    <p>Welcome, <?php echo clean($_SESSION['full_name']); ?>.</p>
    <p>Your role: <?php echo clean($_SESSION['role']); ?></p>
</div>
<div class="cards">
    <div class="card">
        <h3>Families</h3>
        <p><?php echo $families; ?></p>
    </div>
    <div class="card">
        <h3>Family Members</h3>
        <p><?php echo $members; ?></p>
    </div>
    <div class="card">
        <h3>Performance Contracts</h3>
        <p><?php echo $contracts; ?></p>
    </div>
</div>
<div class="box">
    <h3>System Pages</h3>
    <ul>
        <li><a href="members.php">Family Members</a></li>
        <li><a href="contracts.php">Performance Contracts</a></li>
        <li><a href="duties.php">Individual and Shared Duties</a></li>
        <li><a href="family_list.php">View Family List</a></li>
        <?php if ($_SESSION['role'] == 'admin') { ?>
            <li><a href="users.php">Manage Users</a></li>
            <li><a href="locations.php">Manage Locations</a></li>
            <li><a href="reports.php">Reports</a></li>
        <?php } ?>
    </ul>
</div>
<?php include 'footer.php'; ?>
