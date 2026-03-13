<?php
// self_approve.php
session_start();
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("系統錯誤：不允許的請求方式。");
}

$token = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_STRING);

if (empty($token)) {
    die("系統錯誤：無效的授權碼。");
}

try {
    // 將狀態更新為待審核 (pending)，並將負責人簽名註記為「SELF_APPROVED」
    $sql = "UPDATE bookings 
            SET status = 'pending', 
                responsible_signature_path = 'SELF_APPROVED',
                responsible_selfie_path = 'SELF_APPROVED'
            WHERE approval_token = :token AND status = 'awaiting_signature'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':token' => $token]);

    $success = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    die("資料庫錯誤：" . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>送交審核成功 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .success-card { background: #ffffff; padding: 40px 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border: 1px solid #e0e0e0; width: 100%; max-width: 450px; text-align: center; }
    </style>
</head>
<body>
    <div class="success-card">
        <?php if ($success): ?>
            <h3 class="text-success fw-bold mb-3">已送交總執事室</h3>
            <p class="text-muted mb-4 text-start" style="line-height: 1.6;">系統已標記您的負責人身分。<br>此筆申請單已跳過二次簽核步驟，直接進入總執事室的審核排程中，請靜候核准。</p>
        <?php else: ?>
            <h3 class="text-danger fw-bold mb-3">操作無效</h3>
            <p class="text-muted mb-4">找不到該筆申請單，或該申請已進入審核階段。</p>
        <?php endif; ?>

        <div class="d-grid gap-2 mt-2">
            <?php if (isset($_SESSION['user_logged_in'])): ?>
                <a href="my_bookings.php" class="btn btn-primary fw-bold">前往會員中心</a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-outline-secondary fw-bold">返回行事曆首頁</a>
        </div>
    </div>
</body>
</html>