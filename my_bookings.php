<?php
// my_bookings.php
session_start();
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: user_login.php");
    exit;
}

require_once 'includes/db.php';

try {
    $stmt = $pdo->prepare("SELECT b.*, r.name as resource_name, r.type as resource_type 
                           FROM bookings b 
                           JOIN resources r ON b.resource_id = r.id 
                           WHERE b.phone = ? 
                           ORDER BY b.id DESC");
    $stmt->execute([$_SESSION['user_phone']]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    die("系統錯誤：無法讀取歷史紀錄。");
}

$status_map = [
    'awaiting_signature' => ['text' => '待負責人簽名', 'class' => 'bg-secondary'],
    'pending' => ['text' => '待審核', 'class' => 'bg-warning text-dark'],
    'approved' => ['text' => '已核准', 'class' => 'bg-success'],
    'rejected' => ['text' => '已退回', 'class' => 'bg-danger']
];

// 動態取得當前網站的網址根目錄，用來組合簽核連結
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$uri = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
$base_url = "{$protocol}://{$host}{$uri}";
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的申請紀錄 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-card { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); max-width: 1200px; margin: 0 auto; border: 1px solid #e0e0e0; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="sys-card">
        <div class="sys-header">
            <h3 class="text-primary fw-bold mb-0">您好，<?= htmlspecialchars($_SESSION['user_name']) ?></h3>
            <div>
                <a href="book.php" class="btn btn-success btn-sm me-2 fw-bold">＋ 新增預約</a>
                <a href="index.php" class="btn btn-outline-secondary btn-sm me-2">返回行事曆</a>
                <a href="user_login.php?action=logout" class="btn btn-danger btn-sm">登出</a>
            </div>
        </div>

        <h5 class="fw-bold mb-3">歷史申請紀錄</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle border" style="min-width: 800px;">
                <thead class="table-light text-nowrap">
                    <tr>
                        <th>狀態</th>
                        <th>借用項目</th>
                        <th>開始時間</th>
                        <th>結束時間</th>
                        <th>使用事由</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">目前尚無您的申請紀錄。</td></tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><span class="badge <?= $status_map[$b['status']]['class'] ?>"><?= $status_map[$b['status']]['text'] ?></span></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($b['resource_name']) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($b['start_time'])) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($b['end_time'])) ?></td>
                                <td><?= htmlspecialchars($b['purpose']) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a href="book.php?clone_id=<?= $b['id'] ?>" class="btn btn-outline-primary btn-sm fw-bold">再次借用</a>
                                        
                                        <?php if ($b['status'] == 'awaiting_signature'): ?>
                                            <button type="button" class="btn btn-warning btn-sm fw-bold text-dark" onclick="copyLink('<?= $base_url ?>/sign_responsible.php?token=<?= $b['approval_token'] ?>', this)">複製簽核連結</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// 【新增】支援各種手機瀏覽器的萬用複製腳本
function copyLink(url, btn) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(showSuccess);
    } else {
        // Fallback for older mobile browsers
        let textArea = document.createElement("textarea");
        textArea.value = url;
        textArea.style.position = "fixed";
        textArea.style.left = "-999999px";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            showSuccess();
        } catch (err) {
            alert('複製失敗，請手動選取複製此連結：\n' + url);
        }
        textArea.remove();
    }

    function showSuccess() {
        var originalText = btn.innerText;
        btn.innerText = '已複製！';
        btn.classList.replace('btn-warning', 'btn-success');
        btn.classList.replace('text-dark', 'text-white');
        setTimeout(function() {
            btn.innerText = originalText;
            btn.classList.replace('btn-success', 'btn-warning');
            btn.classList.replace('text-white', 'text-dark');
        }, 2000);
    }
}
</script>
</body>
</html>