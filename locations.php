<?php
include 'db.php';
include 'functions.php';
requireAdmin();
$message = "";

if (isset($_POST['add_location'])) {
    $type = $_POST['type'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $parent = intval($_POST['parent_id'] ?? 0);

    if ($name === '') {
        $message = "Enter a location name.";
    } elseif ($type === 'district') {
        $stmt = mysqli_prepare($conn, "INSERT INTO districts (district_name) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $name);
    } elseif ($type === 'cell') {
        if ($parent < 1) {
            $message = "Select the sector for this cell.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO cells (sector_id, cell_name) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "is", $parent, $name);
        }
    } elseif ($type === 'village') {
        if ($parent < 1) {
            $message = "Select the cell for this village.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO villages (cell_id, village_name) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "is", $parent, $name);
        }
    } elseif ($type === 'sector') {
        if ($parent < 1) {
            $message = "Select the district for this sector.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO sectors (district_id, sector_name) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "is", $parent, $name);
        }
    } else {
        $message = "Select a valid location type.";
    }

    if (isset($stmt)) {
        $message = mysqli_stmt_execute($stmt)
            ? "Location added."
            : "Could not add location. Check that the name is not already used under the same parent.";
        unset($stmt);
    }
}

if (isset($_POST['seed_villages'])) {
    $villages = [
        'Karama' => 'Kabeza',
        'Karangazi' => 'Bugarama',
        'Katabagemu' => 'Urumuri',
        'Kiyombe' => 'Gahama',
        'Matimba' => 'Rugaga',
        'Mimuli' => 'Nyagahita',
        'Mukama' => 'Kireranyana',
        'Musheli' => 'Kijojo',
        'Nyagatare' => 'Cyabaga',
        'Rukomo' => 'Nyamirambo',
        'Rwempasha' => 'Uwinkiko',
        'Rwimiyaga' => 'Rukundo',
        'Tabagwe' => 'Gakamba',
    ];

    mysqli_begin_transaction($conn);
    try {
        foreach ($villages as $sector_name => $village_name) {
            $sector_stmt = mysqli_prepare(
                $conn,
                "SELECT sector_id FROM sectors WHERE sector_name = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($sector_stmt, "s", $sector_name);
            mysqli_stmt_execute($sector_stmt);
            $sector_row = mysqli_fetch_assoc(mysqli_stmt_get_result($sector_stmt));

            if (!$sector_row) {
                continue;
            }

            $sector_id = intval($sector_row['sector_id']);
            $cell_stmt = mysqli_prepare(
                $conn,
                "SELECT cell_id FROM cells WHERE sector_id = ? AND cell_name = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($cell_stmt, "is", $sector_id, $sector_name);
            mysqli_stmt_execute($cell_stmt);
            $cell_row = mysqli_fetch_assoc(mysqli_stmt_get_result($cell_stmt));

            if ($cell_row) {
                $cell_id = intval($cell_row['cell_id']);
            } else {
                $insert_cell = mysqli_prepare(
                    $conn,
                    "INSERT INTO cells (sector_id, cell_name) VALUES (?, ?)"
                );
                mysqli_stmt_bind_param($insert_cell, "is", $sector_id, $sector_name);
                if (!mysqli_stmt_execute($insert_cell)) {
                    throw new Exception("Could not add cell for " . $sector_name . ".");
                }
                $cell_id = mysqli_insert_id($conn);
            }

            $village_stmt = mysqli_prepare(
                $conn,
                "SELECT village_id FROM villages WHERE cell_id = ? AND village_name = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($village_stmt, "is", $cell_id, $village_name);
            mysqli_stmt_execute($village_stmt);
            $village_row = mysqli_fetch_assoc(mysqli_stmt_get_result($village_stmt));

            if (!$village_row) {
                $insert_village = mysqli_prepare(
                    $conn,
                    "INSERT INTO villages (cell_id, village_name) VALUES (?, ?)"
                );
                mysqli_stmt_bind_param($insert_village, "is", $cell_id, $village_name);
                if (!mysqli_stmt_execute($insert_village)) {
                    throw new Exception("Could not add village " . $village_name . ".");
                }
            }
        }
        mysqli_commit($conn);
        $message = "The requested sector villages were added.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete_gatunda_duplicates'])) {
    mysqli_begin_transaction($conn);
    try {
        $sector_stmt = mysqli_prepare(
            $conn,
            "SELECT s.sector_id
             FROM sectors s
             JOIN districts d ON s.district_id = d.district_id
             WHERE LOWER(s.sector_name) = 'gatunda'
               AND LOWER(d.district_name) = 'nyagatare'"
        );
        mysqli_stmt_execute($sector_stmt);
        $sector_result = mysqli_stmt_get_result($sector_stmt);
        $sector_row = mysqli_fetch_assoc($sector_result);
        if (!$sector_row) {
            throw new Exception("Gatunda sector was not found in Nyagatare.");
        }
        $sector_id = intval($sector_row['sector_id']);
        if (mysqli_fetch_assoc($sector_result)) {
            throw new Exception("More than one Gatunda sector was found. Nothing was deleted.");
        }

        $keep_stmt = mysqli_prepare(
            $conn,
            "SELECT
                 SUM(LOWER(c.cell_name) = 'nyangara' AND LOWER(v.village_name) = 'nyarurema') AS first_keep,
                 SUM(LOWER(c.cell_name) = 'nyarurema' AND LOWER(v.village_name) = 'mugomero') AS second_keep
             FROM cells c
             JOIN villages v ON c.cell_id = v.cell_id
             WHERE c.sector_id = ?"
        );
        mysqli_stmt_bind_param($keep_stmt, "i", $sector_id);
        mysqli_stmt_execute($keep_stmt);
        $keep_row = mysqli_fetch_assoc(mysqli_stmt_get_result($keep_stmt));
        if (intval($keep_row['first_keep']) < 1 || intval($keep_row['second_keep']) < 1) {
            throw new Exception("Both locations to keep must exist before deleting other entries.");
        }

        $family_stmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(DISTINCT f.family_id) AS family_count
             FROM families f
             JOIN villages v ON f.village_id = v.village_id
             JOIN cells c ON v.cell_id = c.cell_id
             WHERE c.sector_id = ?
               AND NOT (
                   (LOWER(c.cell_name) = 'nyangara' AND LOWER(v.village_name) = 'nyarurema')
                   OR (LOWER(c.cell_name) = 'nyarurema' AND LOWER(v.village_name) = 'mugomero')
               )"
        );
        mysqli_stmt_bind_param($family_stmt, "i", $sector_id);
        mysqli_stmt_execute($family_stmt);
        $family_row = mysqli_fetch_assoc(mysqli_stmt_get_result($family_stmt));
        if (intval($family_row['family_count']) > 0) {
            throw new Exception("Other Gatunda locations contain registered families. Nothing was deleted.");
        }

        $delete_villages = mysqli_prepare(
            $conn,
            "DELETE v FROM villages v
             JOIN cells c ON v.cell_id = c.cell_id
             WHERE c.sector_id = ?
               AND NOT (
                   (LOWER(c.cell_name) = 'nyangara' AND LOWER(v.village_name) = 'nyarurema')
                   OR (LOWER(c.cell_name) = 'nyarurema' AND LOWER(v.village_name) = 'mugomero')
               )"
        );
        mysqli_stmt_bind_param($delete_villages, "i", $sector_id);
        if (!mysqli_stmt_execute($delete_villages)) {
            throw new Exception("Could not delete the other unused Gatunda villages.");
        }

        $delete_cells = mysqli_prepare(
            $conn,
            "DELETE FROM cells
             WHERE sector_id = ?
               AND LOWER(cell_name) NOT IN ('nyangara', 'nyarurema')"
        );
        mysqli_stmt_bind_param($delete_cells, "i", $sector_id);
        if (!mysqli_stmt_execute($delete_cells)) {
            throw new Exception("Could not delete the other unused Gatunda cells.");
        }

        mysqli_commit($conn);
        $message = "Other unused Gatunda locations were deleted. The two specified locations and sector were kept.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = $e->getMessage();
    }
}
include 'header.php';
?>
<div class="box">
    <h2>Manage Locations</h2>
    <?php if ($message) { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <h3>Add District</h3>
    <form method="POST">
        <input type="hidden" name="type" value="district">
        <label for="district_name">District Name</label>
        <input name="name" id="district_name" required>
        <button name="add_location">Add District</button>
    </form>

    <h3>Add Sector</h3>
    <form method="POST">
        <input type="hidden" name="type" value="sector">
        <label for="sector_district_id">District</label>
        <select name="parent_id" id="sector_district_id" required>
            <option value="">Select district</option>
<?php
$res = mysqli_query($conn, "SELECT district_id, district_name FROM districts ORDER BY district_name");
while ($row = mysqli_fetch_assoc($res)) {
    echo "<option value='" . intval($row['district_id']) . "'>" .
        clean($row['district_name']) .
        "</option>";
}
?>
        </select>
        <label for="sector_name">Sector Name</label>
        <input name="name" id="sector_name" required>
        <button name="add_location">Add Sector</button>
    </form>

    <h3>Add Cell</h3>
    <form method="POST">
        <input type="hidden" name="type" value="cell">
        <label for="cell_sector_id">Sector</label>
        <select name="parent_id" id="cell_sector_id" required>
            <option value="">Select sector</option>
<?php
$res = mysqli_query(
    $conn,
    "SELECT s.sector_id, s.sector_name, d.district_name
     FROM sectors s
     JOIN districts d ON s.district_id = d.district_id
     ORDER BY d.district_name, s.sector_name"
);
while ($row = mysqli_fetch_assoc($res)) {
    echo "<option value='" . intval($row['sector_id']) . "'>" .
        clean($row['district_name'] . " / " . $row['sector_name']) .
        "</option>";
}
?>
        </select>
        <label for="cell_name">Cell Name</label>
        <input name="name" id="cell_name" required>
        <button name="add_location">Add Cell</button>
    </form>

    <h3>Add Village</h3>
    <form method="POST">
        <input type="hidden" name="type" value="village">
        <label for="village_cell_id">Cell</label>
        <select name="parent_id" id="village_cell_id" required>
            <option value="">Select cell</option>
<?php
$res = mysqli_query(
    $conn,
    "SELECT c.cell_id AS id,
            c.cell_name, s.sector_name, d.district_name
     FROM cells c
     JOIN sectors s ON c.sector_id = s.sector_id
     JOIN districts d ON s.district_id = d.district_id
     ORDER BY d.district_name, s.sector_name, c.cell_name"
);
while ($row = mysqli_fetch_assoc($res)) {
    echo "<option value='" . intval($row['id']) . "'>" .
        clean($row['district_name'] . " / " . $row['sector_name'] . " / " . $row['cell_name']) .
        "</option>";
}
?>
        </select>
        <label for="village_name">Village Name</label>
        <input name="name" id="village_name" required>
        <button name="add_location">Add Village</button>
    </form>
</div>

<div class="box">
    <h3>Remove Other Gatunda Locations</h3>
    <p>This keeps Gatunda / Nyangara / Nyarurema and Gatunda / Nyarurema / Mugomero. Other Gatunda cells and villages are deleted only if no registered families use them. The Gatunda sector remains.</p>
    <form method="POST" onsubmit="return confirm('Delete all other unused Gatunda cells and villages? The two specified locations will remain.');">
        <button name="delete_gatunda_duplicates">Delete Other Gatunda Locations</button>
    </form>
</div>

<div class="box">
    <h3>Current Location Structure</h3>
    <table>
        <tr>
            <th>District</th>
            <th>Sector</th>
            <th>Cell</th>
            <th>Village</th>
        </tr>
<?php
$sql = "SELECT d.district_name, s.sector_name, c.cell_name, v.village_name
        FROM districts d
        LEFT JOIN sectors s ON d.district_id = s.district_id
        LEFT JOIN cells c ON s.sector_id = c.sector_id
        LEFT JOIN villages v ON c.cell_id = v.cell_id
        ORDER BY d.district_name, s.sector_name, c.cell_name, v.village_name";
$res = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($res)) {
    echo "<tr>";
    echo "<td>" . clean($row['district_name']) . "</td>";
    echo "<td>" . clean($row['sector_name']) . "</td>";
    echo "<td>" . clean($row['cell_name']) . "</td>";
    echo "<td>" . clean($row['village_name']) . "</td>";
    echo "</tr>";
}
?>
    </table>
</div>
<?php include 'footer.php'; ?>
