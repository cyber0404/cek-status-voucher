<?php
require_once 'config.php';
require_once 'routeros_api.class.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (password_verify($_POST['password'], $config['admin_pass'])) {
        $_SESSION['is_admin'] = true;
    } else {
        $msg = '<div class="alert alert-danger">Password salah!</div>';
    }
}

if (!empty($_SESSION['is_admin']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $config['host'] = trim($_POST['host']);
    $config['port'] = (int)$_POST['port'];
    $config['user'] = trim($_POST['user']);
    if ($_POST['pass'] !== '') {
        $config['pass'] = $_POST['pass'];
    }
    if (!empty($_POST['new_admin_pass'])) {
        $config['admin_pass'] = password_hash($_POST['new_admin_pass'], PASSWORD_DEFAULT);
    }
    saveConfig($config);

    $API = new RouterosAPI();
    $API->port = $config['port'];
    $API->timeout = 3;
    if ($API->connect($config['host'], $config['user'], $config['pass'])) {
        $API->disconnect();
        $msg = '<div class="alert alert-success">Pengaturan disimpan & Koneksi ke MikroTik BERHASIL!</div>';
    } else {
        $msg = '<div class="alert alert-warning">Pengaturan disimpan, tetapi GAGAL konek ke MikroTik. Cek IP/Port/Firewall/API Service.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Setting MikroTik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a href="index.php" class="navbar-brand">← Kembali ke Cek Voucher</a>
        <?php if (!empty($_SESSION['is_admin'])): ?>
            <a href="?logout=1" class="btn btn-danger btn-sm">Logout</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container py-5" style="max-width: 500px;">
    <?= $msg ?>
    <?php if (empty($_SESSION['is_admin'])): ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="mb-3">Login Admin</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Password Admin</label>
                        <input type="password" name="password" class="form-control" placeholder="Password admin" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary w-100">Masuk</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="mb-3">Pengaturan API MikroTik</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">IP Address / Domain MikroTik</label>
                        <input type="text" name="host" class="form-control" value="<?= htmlspecialchars($config['host']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Port API MikroTik</label>
                        <input type="number" name="port" class="form-control" value="<?= htmlspecialchars($config['port']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username API MikroTik</label>
                        <input type="text" name="user" class="form-control" value="<?= htmlspecialchars($config['user']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password API MikroTik</label>
                        <input type="password" name="pass" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label">Ganti Password Login Admin Web</label>
                        <input type="password" name="new_admin_pass" class="form-control" placeholder="Kosongkan jika tetap">
                    </div>
                    <button type="submit" name="save" class="btn btn-success w-100">Simpan & Tes Koneksi</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
