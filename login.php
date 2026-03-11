<?php
// login.php
session_start();

// 如果已經登入，直接跳轉至後台
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin.php');
    exit;
}

// 設定管理員密碼 (預設為 admin123，請務必自行修改)
$admin_password = 'admin123';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_password = $_POST['password'] ?? '';
    
    if ($input_password === $admin_password) {
        // 密碼正確，設定 Session 並跳轉
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error_message = '密碼驗證失敗，請確認後再試。';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系統登入 - 台中市召會資源預約系統</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f4f6f9; 
            color: #333333; 
            font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; 
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .login-card { 
            background: #ffffff; 
            padding: 40px; 
            border-radius: 6px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
            border: 1px solid #e0e0e0; 
            width: 100%;
            max-width: 400px; 
        }
        .login-title { 
            color: #0056b3; 
            font-weight: bold; 
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>

<div class="login-card">
    <h2 class="login-title">總執事室系統登入</h2>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger py-2 text-center" role="alert">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="mb-4">
            <label for="password" class="form-label fw-bold">管理員密碼</label>
            <input type="password" class="form-control" id="password" name="password" required autofocus placeholder="請輸入系統密碼">
        </div>
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">登入系統</button>
        </div>
    </form>
    
    <div class="text-center mt-4">
        <a href="index.php" class="text-muted text-decoration-none" style="font-size: 0.9rem;">返回前台首頁</a>
    </div>
</div>

</body>
</html>