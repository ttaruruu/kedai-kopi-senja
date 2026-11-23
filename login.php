<?php
session_start();
include 'config/database.php';

// Kalau sudah login, langsung arahkan sesuai peran
if (isset($_SESSION['id'])) {
    if ($_SESSION['role'] == 'Manajer') {
        header("Location: manager/index.php");
    } else {
        header("Location: kasir/index.php");
    }
    exit;
}

$error = "";

// Proses login
if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $query = mysqli_prepare(
        $conn,
        "SELECT * FROM users WHERE username = ? AND role = ?"
    );

    if ($query) {
        mysqli_stmt_bind_param($query, "ss", $username, $role);
        mysqli_stmt_execute($query);

        $result = mysqli_stmt_get_result($query);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {

            // Perbarui ID session setelah login berhasil
            session_regenerate_id(true);

            $_SESSION['id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            // Arahkan ke halaman sesuai peran
            if ($user['role'] == 'Manajer') {
                header("Location: manager/index.php");
            } else {
                header("Location: kasir/index.php");
            }
            exit;

        } else {
            $error = "Username, password, atau peran salah.";
        }

        mysqli_stmt_close($query);

    } else {
        $error = "Terjadi kesalahan saat memproses login.";
    }
}

$page_title = "Login - Kedai Kopi Senja";
include 'includes/head.php';
?>

<div class="login-page">

    <!-- BAGIAN KIRI -->
    <div class="login-brand">
        <div class="brand-content">

            <div class="brand-logo"></div>

            <h1>KEDAI KOPI<br>SENJA</h1>

            <p>Ruang kerja untuk pelayanan yang hangat, cepat, dan rapi.</p>

        </div>
    </div>

    <!-- BAGIAN FORM LOGIN -->
    <div class="login-form-area">
        <div class="login-form">

            <h2>Login Staff</h2>

            <p class="form-description">
                Silakan masuk ke akun Anda.
            </p>

            <?php if ($error != ""): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="nama"
                    required
                >

                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >

                <label>Pilih peran</label>

                <div class="role-options">

                    <label class="role-option">
                        <input
                            type="radio"
                            name="role"
                            value="Kasir"
                            required
                        >
                        <span>Kasir</span>
                    </label>

                    <label class="role-option">
                        <input
                            type="radio"
                            name="role"
                            value="Manajer"
                            required
                        >
                        <span>Manajer</span>
                    </label>

                </div>

                <button type="submit" name="login">
                    Masuk
                </button>

            </form>

            <p class="login-footer">
                © 2024 Kedai Kopi Senja
            </p>

        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
