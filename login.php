<?php
include 'db.php';
include 'functions.php';
$error = "";
$username = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['family_id'] = $user['family_id'];
            $_SESSION['sector_id'] = $user['sector_id'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "Username not found or account is inactive.";
    }
}
include 'header.php';
?>
<section class="login-card" aria-labelledby="login-title">
    <h2 id="login-title">Sign in</h2>
    <p class="login-subtitle">DUHIGURE MU MIRYANGO</p>
    <?php if ($error != "") { ?>
        <p class="error login-error" role="alert"><?php echo clean($error); ?></p>
    <?php } ?>
    <form method="POST" class="login-form">
        <input type="hidden" name="login" value="1">
        <label for="username">Username</label>
        <input id="username" name="username" autocomplete="username" value="<?php echo clean($username); ?>" required autofocus>

        <label for="password">Password</label>
        <div class="login-password-row">
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" id="password-toggle" aria-label="Show password">Show</button>
        </div>

        <button class="login-submit" type="submit">Sign in</button>
    </form>
    <p class="login-register">New to the system? <a href="register.php">Register your family</a></p>
</section>
<script>
const passwordInput = document.getElementById("password");
const passwordToggle = document.getElementById("password-toggle");

passwordToggle.addEventListener("click", function () {
    const showPassword = passwordInput.type === "password";
    passwordInput.type = showPassword ? "text" : "password";
    passwordToggle.textContent = showPassword ? "Hide" : "Show";
    passwordToggle.setAttribute("aria-label", showPassword ? "Hide password" : "Show password");
    passwordInput.focus();
});
</script>
<?php include 'footer.php'; ?>
