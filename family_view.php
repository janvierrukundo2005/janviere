<?php
include 'db.php';
include 'functions.php';
requireLogin();
$family_id = intval($_GET['family_id'] ?? $_SESSION['family_id'] ?? 0);
if (!$family_id || !canUseFamily($conn, $family_id)) die("You cannot view this family.");
include 'header.php';

$stmt = mysqli_prepare($conn, "SELECT f.*, v.village_name, c.cell_name, s.sector_name, d.district_name,
m.first_name, m.last_name
FROM families f JOIN villages v ON f.village_id=v.village_id
JOIN cells c ON v.cell_id=c.cell_id JOIN sectors s ON c.sector_id=s.sector_id
JOIN districts d ON s.district_id=d.district_id
LEFT JOIN family_members m ON f.head_member_id=m.member_id
WHERE f.family_id=?");
mysqli_stmt_bind_param($stmt, "i", $family_id);
mysqli_stmt_execute($stmt);
$family = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$family) die("Family not found.");
?>
<div class="box">
    <h2>Family Performance Contract Report</h2>
    <p><b>Family Code:</b> <?php echo clean($family['family_code']); ?></p>
    <p><b>Head of Family:</b> <?php echo clean($family['first_name'] . " " . $family['last_name']); ?></p>
    <p><b>Location:</b> <?php echo clean($family['district_name'] . " / " . $family['sector_name'] . " / " . $family['cell_name'] . " / " . $family['village_name']); ?></p>
    <p><b>Address:</b> <?php echo clean($family['address']); ?></p>
    <p><b>Phone:</b> <?php echo clean($family['phone']); ?></p>
    <button onclick="window.print()">Print This Report</button>
</div>
<div class="box">
    <h3>Family Members</h3>
    <table>
        <tr>
            <th>Name</th>
            <th>Gender</th>
            <th>Date of Birth</th>
            <th>Relationship</th>
        </tr>
<?php
$stmt = mysqli_prepare($conn, "SELECT * FROM family_members WHERE family_id = ? ORDER BY is_head DESC, first_name");
mysqli_stmt_bind_param($stmt, "i", $family_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($m = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo clean($m['first_name'] . " " . $m['last_name']); ?></td>
            <td><?php echo clean($m['gender']); ?></td>
            <td><?php echo clean($m['date_of_birth']); ?></td>
            <td><?php echo clean($m['relationship_to_head']); ?></td>
        </tr>
<?php
}
?>
    </table>
</div>
<div class="box">
    <h3>Performance Contracts</h3>
<?php
$stmt = mysqli_prepare($conn, "SELECT * FROM performance_contracts WHERE family_id = ? ORDER BY contract_year DESC");
mysqli_stmt_bind_param($stmt, "i", $family_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($c = mysqli_fetch_assoc($res)) {
?>
    <h4><?php echo clean($c['contract_title']); ?> (<?php echo clean($c['contract_year']); ?>)</h4>
    <p><b>Objectives:</b> <?php echo nl2br(clean($c['objectives'])); ?></p>
    <p><b>Period:</b> <?php echo clean($c['start_date']); ?> to <?php echo clean($c['end_date']); ?> | <b>Status:</b> <?php echo clean($c['status']); ?></p>
    <h4>Individual Duties</h4>
    <table>
        <tr>
            <th>Member</th>
            <th>Duty</th>
            <th>Target</th>
            <th>Due Date</th>
            <th>Status</th>
            <th>Progress</th>
        </tr>
<?php
$individual_duties = mysqli_prepare(
    $conn,
    "SELECT d.*, m.first_name, m.last_name
    FROM individual_duties d
    JOIN family_members m ON d.member_id = m.member_id
    WHERE d.contract_id = ?"
);
mysqli_stmt_bind_param($individual_duties, "i", $c['contract_id']);
mysqli_stmt_execute($individual_duties);
$individual_results = mysqli_stmt_get_result($individual_duties);
while ($d = mysqli_fetch_assoc($individual_results)) { ?>
        <tr>
            <td><?php echo clean($d['first_name'] . " " . $d['last_name']); ?></td>
            <td><?php echo clean($d['duty_title']); ?></td>
            <td><?php echo clean($d['target']); ?></td>
            <td><?php echo clean($d['due_date']); ?></td>
            <td><?php echo clean($d['status']); ?></td>
            <td><?php echo $d['progress_percentage']; ?>%</td>
        </tr>
<?php } ?>
    </table>
    <h4>Shared Family Duties</h4>
    <table>
        <tr>
            <th>Duty</th>
            <th>Target</th>
            <th>Due Date</th>
            <th>Status</th>
            <th>Progress</th>
        </tr>
<?php
$shared_duties = mysqli_prepare($conn, "SELECT * FROM shared_duties WHERE contract_id = ?");
mysqli_stmt_bind_param($shared_duties, "i", $c['contract_id']);
mysqli_stmt_execute($shared_duties);
$shared_results = mysqli_stmt_get_result($shared_duties);
while ($d = mysqli_fetch_assoc($shared_results)) { ?>
        <tr>
            <td><?php echo clean($d['duty_title']); ?></td>
            <td><?php echo clean($d['target']); ?></td>
            <td><?php echo clean($d['due_date']); ?></td>
            <td><?php echo clean($d['status']); ?></td>
            <td><?php echo $d['progress_percentage']; ?>%</td>
        </tr>
<?php } ?>
    </table>
<?php } ?>
</div>
<?php include 'footer.php'; ?>
