<?php
include 'db.php';
include 'functions.php';
$message = "";
$selected_sector_id = intval($_POST['sector_id'] ?? 0);
$selected_village_id = intval($_POST['village_id'] ?? 0);

if (isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $family_code = trim($_POST['family_code']);
    $village_id = intval($_POST['village_id'] ?? 0);
    $address = trim($_POST['address']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $gender = $_POST['gender'];
    $dob = $_POST['date_of_birth'];

    $location_check = mysqli_prepare(
        $conn,
        "SELECT v.village_id
        FROM villages v
        JOIN cells c ON v.cell_id = c.cell_id
        WHERE v.village_id = ? AND c.sector_id = ?"
    );
    mysqli_stmt_bind_param($location_check, "ii", $village_id, $selected_sector_id);
    mysqli_stmt_execute($location_check);
    $valid_location = mysqli_stmt_get_result($location_check);

    if (mysqli_num_rows($valid_location) === 0) {
        $message = "Select a village in the selected sector.";
    } elseif (strlen($password) < 6) {
        $message = "Password must contain at least 6 characters.";
    } else {
        $check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($check, "ss", $username, $email);
        mysqli_stmt_execute($check);
        $check_result = mysqli_stmt_get_result($check);

        $check_family = mysqli_prepare($conn, "SELECT family_id FROM families WHERE family_code = ?");
        mysqli_stmt_bind_param($check_family, "s", $family_code);
        mysqli_stmt_execute($check_family);
        $family_result = mysqli_stmt_get_result($check_family);

        if (mysqli_num_rows($check_result) > 0) {
            $message = "That username or email is already registered.";
        } elseif (mysqli_num_rows($family_result) > 0) {
            $message = "That family code is already in use. Please choose another.";
        } else {
            mysqli_begin_transaction($conn);
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $role = 'family';
                $user_stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, username, email, password, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($user_stmt, "ssssss", $full_name, $username, $email, $hashed_password, $phone, $role);
                if (!mysqli_stmt_execute($user_stmt)) {
                    throw new Exception("Could not create user account.");
                }
                $user_id = mysqli_insert_id($conn);

                $source = 'family';
                $family_stmt = mysqli_prepare($conn, "INSERT INTO families (family_code, village_id, address, phone, registration_source, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($family_stmt, "sisssi", $family_code, $village_id, $address, $phone, $source, $user_id);
                if (!mysqli_stmt_execute($family_stmt)) {
                    throw new Exception("Could not create family record. Check the family code and village.");
                }
                $family_id = mysqli_insert_id($conn);

                $relationship = 'Head';
                $national_id = null;
                $is_head = 1;
                $member_stmt = mysqli_prepare($conn, "INSERT INTO family_members (family_id, first_name, last_name, gender, date_of_birth, relationship_to_head, phone, is_head) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($member_stmt, "issssssi", $family_id, $first_name, $last_name, $gender, $dob, $relationship, $phone, $is_head);
                if (!mysqli_stmt_execute($member_stmt)) {
                    throw new Exception("Could not save family head details.");
                }
                $head_id = mysqli_insert_id($conn);

                $update_family = mysqli_prepare($conn, "UPDATE families SET head_member_id = ? WHERE family_id = ?");
                mysqli_stmt_bind_param($update_family, "ii", $head_id, $family_id);
                mysqli_stmt_execute($update_family);

                $update_user = mysqli_prepare($conn, "UPDATE users SET family_id = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($update_user, "ii", $family_id, $user_id);
                mysqli_stmt_execute($update_user);

                mysqli_commit($conn);
                $message = "Family registered successfully. You can now login.";
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = $e->getMessage();
            }
        }
    }
}
include 'header.php';
?>
<div class="box">
    <h2>Register Your Family</h2>
    <p class="small">Create a login account and register the family head. Add other members after login.</p>
    <?php if ($message != "") { ?>
        <p class="message"><?php echo clean($message); ?></p>
    <?php } ?>
    <form method="POST">
        <h3>Account Details</h3>
        Full Name for Account <input name="full_name" required>
        Username <input name="username" required>
        Email <input type="email" name="email" required>
        Phone <input name="phone">
        Password (at least 6 characters) <input type="password" name="password" minlength="6" required>
        <h3>Family Details</h3>
        Family Code <input name="family_code" required>
        Sector
        <select name="sector_id" id="sector_id" required>
            <option value="">Select sector</option>
<?php
$sectors = mysqli_query($conn, "SELECT sector_id, sector_name FROM sectors ORDER BY sector_name");
while ($sector = mysqli_fetch_assoc($sectors)) {
    $selected = ($sector['sector_id'] == $selected_sector_id) ? 'selected' : '';
    echo "<option value='" . $sector['sector_id'] . "' " . $selected . ">" .
        clean($sector['sector_name']) .
        "</option>";
}
?>
        </select>
        Village
        <select name="village_id" id="village_id" required>
            <option value="">Select a sector first</option>
<?php
$sql = "SELECT v.village_id, v.village_name, c.cell_name, s.sector_id, s.sector_name
        FROM villages v
        JOIN cells c ON v.cell_id = c.cell_id
        JOIN sectors s ON c.sector_id = s.sector_id
        ORDER BY s.sector_name, c.cell_name, v.village_name";
$result = mysqli_query($conn, $sql);
while ($v = mysqli_fetch_assoc($result)) {
    $selected = ($v['village_id'] == $selected_village_id) ? 'selected' : '';
    echo "<option value='" . $v['village_id'] . "' data-sector-id='" . $v['sector_id'] . "' " . $selected . ">" .
        clean($v['sector_name'] . " / " . $v['cell_name'] . " / " . $v['village_name']) .
        "</option>";
}
?>
        </select>
        Address <input name="address">
        <h3>Family Head Details</h3>
        First Name <input name="first_name" required>
        Last Name <input name="last_name" required>
        Gender
        <select name="gender" required>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>
        Date of Birth <input type="date" name="date_of_birth" required>
        <button name="register">Register Family</button>
    </form>
</div>
<script>
const sectorSelect = document.getElementById('sector_id');
const villageSelect = document.getElementById('village_id');
const villageOptions = Array.from(villageSelect.options).slice(1);

function filterVillages() {
    const sectorId = sectorSelect.value;
    let hasVillages = false;

    villageOptions.forEach(function (option) {
        const matchesSector = option.dataset.sectorId === sectorId;
        option.hidden = !matchesSector;
        if (matchesSector) {
            hasVillages = true;
        }
    });

    villageSelect.options[0].textContent = !sectorId
        ? 'Select a sector first'
        : hasVillages
            ? 'Select village'
            : 'No villages available for this sector';
    villageSelect.disabled = !sectorId || !hasVillages;

    if (villageSelect.selectedOptions.length && villageSelect.selectedOptions[0].hidden) {
        villageSelect.value = '';
    }
}

sectorSelect.addEventListener('change', filterVillages);
filterVillages();
</script>
<?php include 'footer.php'; ?>
