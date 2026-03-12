<?php
// login.php (總執事室後台登入)
session_start();
require_once 'includes/db.php';

// 如果已經是登入狀態，直接跳轉後台
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin.php");
    exit;
}

// 防呆機制：確保 users 資料表存在，且若為空則建立預設管理員
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(20) DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ($stmt->fetchColumn() == 0) {
        // 建立預設帳號 admin / 密碼 admin123
        $default_user = 'admin';
        $default_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, password, role) VALUES ('$default_user', '$default_pass', 'admin')");
    }
} catch (PDOException $e) {
    die("資料庫連線錯誤：" . $e->getMessage());
}

$error = '';

// 處理登入請求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            // 登入成功，發放通行證
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $admin['username'];
            header("Location: admin.php");
            exit;
        } else {
            $error = "管理員帳號或密碼錯誤。";
        }
    } else {
        $error = "請輸入帳號與密碼。";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>總執事室後台登入 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #2c3e50; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .login-card { background: #ffffff; padding: 40px; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); width: 100%; max-width: 400px; }
        .sys-title { color: #dc3545; font-weight: bold; font-size: 1.4rem; text-align: center; margin-bottom: 5px; }
        .sys-subtitle { color: #6c757d; font-size: 0.9rem; text-align: center; margin-bottom: 30px; }
        .form-label { font-weight: bold; color: #495057; }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="login-card">
        <h2 class="sys-title">總執事室 管理後台</h2>
        <p class="sys-subtitle">請輸入管理員專屬帳號密碼</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-3">
                <label class="form-label">管理員帳號</label>
                <input type="text" class="form-control" name="username" required autofocus placeholder="請輸入帳號">
            </div>
            <div class="mb-4">
                <label class="form-label">管理員密碼</label>
                <input type="password" class="form-control" name="password" required placeholder="請輸入密碼">
            </div>
            <button type="submit" class="btn btn-danger w-100 fw-bold mb-3">安全登入</button>
        </form>
        
        <div class="text-center mt-2">
            <a href="index.php" class="text-muted text-decoration-none" style="font-size: 0.9rem;">返回前台行事曆</a>
        </div>
    </div>
</div>

</body>
</html>