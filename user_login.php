<?php
// user_login.php
session_start();
require_once 'includes/db.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['user_logged_in'], $_SESSION['user_phone'], $_SESSION['user_name'], $_SESSION['user_district']);
    header("Location: index.php");
    exit;
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS sys_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(20) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(50) NOT NULL,
        district VARCHAR(50) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $district = trim($_POST['district'] ?? '');
        
        if ($phone && $password && $name && $district) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO members (phone, password, name, district) VALUES (?, ?, ?, ?)");
                $stmt->execute([$phone, $hash, $name, $district]);
                $success = "註冊成功！請直接切換至「會員登入」進行登入。";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000 || $e->getCode() == 1062) {
                    $error = "此電話號碼已註冊過，請直接登入。";
                } else {
                    $error = "系統寫入失敗，請聯絡管理員。";
                }
            }
        } else {
            $error = "請填寫完整註冊資訊。";
        }
    } elseif ($action === 'login') {
        if ($phone && $password) {
            $stmt = $pdo->prepare("SELECT * FROM members WHERE phone = ?");
            $stmt->execute([$phone]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_district'] = $user['district'];
                // 【新增】將使用者的信任狀態存入 Session
                $_SESSION['is_trusted'] = (bool)$user['is_trusted']; 
                header("Location: my_bookings.php");
                exit;
            } else {
                $error = "電話或密碼錯誤，請重新輸入。";
            }
        } else {
            $error = "請輸入電話與密碼。";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登入與查詢 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px;}
        .auth-card { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 500px; border: 1px solid #e0e0e0; }
        .nav-pills .nav-link.active { background-color: #0056b3; }
        .nav-link { color: #495057; font-weight: bold; padding: 8px 10px; font-size: 0.95rem; }
    </style>
</head>
<body>
<div class="container d-flex justify-content-center">
    <div class="auth-card">
        <h4 class="text-center text-primary fw-bold mb-4">場地車輛預約系統</h4>
        
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success py-2"><?= $success ?></div><?php endif; ?>

        <ul class="nav nav-pills nav-justified mb-4" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pills-login-tab" data-bs-toggle="pill" data-bs-target="#pills-login" type="button" role="tab">會員登入</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-register-tab" data-bs-toggle="pill" data-bs-target="#pills-register" type="button" role="tab">註冊常客</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-guest-tab" data-bs-toggle="pill" data-bs-target="#pills-guest" type="button" role="tab">免註冊查詢</button>
            </li>
        </ul>

        <div class="tab-content" id="pills-tabContent">
            <div class="tab-pane fade show active" id="pills-login" role="tabpanel">
                <form action="user_login.php" method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="mb-3">
                        <label class="form-label fw-bold">手機號碼 (登入帳號)</label>
                        <input type="tel" class="form-control" name="phone" required placeholder="例如：0912345678">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">密碼</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">登入系統</button>
                </form>
            </div>

            <div class="tab-pane fade" id="pills-register" role="tabpanel">
                <form action="user_login.php" method="POST">
                    <input type="hidden" name="action" value="register">
                    <div class="alert alert-info py-2" style="font-size: 0.85rem;">
                        強烈建議使用您<strong>過去申請時填寫的電話號碼</strong>註冊，系統將會自動找回您的歷史借用紀錄。
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">手機號碼 <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">設定密碼 <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">真實姓名 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">所屬大區/小區 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="district" required placeholder="例如：一大區 復興小區">
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-bold">確認註冊</button>
                </form>
            </div>

            <div class="tab-pane fade" id="pills-guest" role="tabpanel">
                <form action="guest_bookings.php" method="POST">
                    <div class="alert alert-secondary py-2" style="font-size: 0.85rem;">
                        未註冊的訪客，請輸入您<strong>申請時填寫的手機號碼</strong>。系統將為您尋回近期的申請紀錄，並可重新獲取簽核連結。
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">手機號碼 <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" name="phone" required placeholder="例如：0912345678">
                    </div>
                    <button type="submit" class="btn btn-info text-white w-100 fw-bold">查詢申請紀錄</button>
                </form>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="index.php" class="text-muted text-decoration-none">返回行事曆首頁</a>
        </div>
    </div>
</div>
</body>
</html>