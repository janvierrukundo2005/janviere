<?php
include 'db.php';
include 'functions.php';
requireAdmin();
include 'header.php';
?>
<div class="box">
    <h2>Family Performance Reports</h2>
    <p>List of family heads and their performance contracts.</p>
    <button onclick="window.print()">Print Report</button>
    <table>
        <tr>
            <th>Family Code</th>
            <th>Head of Family</th>
            <th>Sector</th>
            <th>Cell</th>
            <th>Village</th>
            <th>Contract Year</th>
            <th>Contract Status</th>
            <th>View</th>
        </tr>
<?php
$sql = "SELECT f.family_id, f.family_code, m.first_name, m.last_name,
               s.sector_name, c.cell_name, v.village_name,
               pc.contract_year, pc.status
        FROM families f
        LEFT JOIN family_members m ON f.head_member_id = m.member_id
        LEFT JOIN villages v ON f.village_id = v.village_id
        LEFT JOIN cells c ON v.cell_id = c.cell_id
        LEFT JOIN sectors s ON c.sector_id = s.sector_id
        LEFT JOIN performance_contracts pc ON f.family_id = pc.family_id
        ORDER BY f.family_id DESC";
$res = mysqli_query($conn, $sql);
while ($r = mysqli_fetch_assoc($res)) { ?>
        <tr>
            <td><?php echo clean($r['family_code']); ?></td>
            <td><?php echo clean($r['first_name'] . " " . $r['last_name']); ?></td>
            <td><?php echo clean($r['sector_name']); ?></td>
            <td><?php echo clean($r['cell_name']); ?></td>
            <td><?php echo clean($r['village_name']); ?></td>
            <td><?php echo clean($r['contract_year']); ?></td>
            <td><?php echo clean($r['status']); ?></td>
            <td><a href="family_view.php?family_id=<?php echo $r['family_id']; ?>">Open Report</a></td>
        </tr>
<?php } ?>
    </table>
</div>
<?php include 'footer.php'; ?>
