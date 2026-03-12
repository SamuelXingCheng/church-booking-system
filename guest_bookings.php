<?php
// guest_bookings.php
session_start();
require_once 'includes/db.php';

// 只有透過 POST 傳遞電話號碼才能查詢
$phone = trim($_POST['phone'] ?? '');

if (empty($phone)) {
    header("Location: user_login.php");
    exit;
}

try {
    // 基於隱私保護，訪客查詢最多只顯示最近 10 筆紀錄
    $stmt = $pdo->prepare("SELECT b.*, r.name as resource_name, r.type as resource_type 
                           FROM bookings b 
                           JOIN resources r ON b.resource_id = r.id 
                           WHERE b.phone = ? 
                           ORDER BY b.id DESC LIMIT 10");
    $stmt->execute([$phone]);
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

// 動態組合網址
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
    <title>訪客查詢結果 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-card { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto; border: 1px solid #e0e0e0; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="sys-card">
        
        <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">系統提示：若您需經常辦理借用手續，建議註冊為常客會員，以節省重複填寫資料之時間。</span>
            <a href="user_login.php" class="btn btn-sm btn-primary fw-bold px-3">前往註冊會員</a>
        </div>

        <div class="sys-header mt-4">
            <h4 class="text-primary fw-bold mb-0">訪客申請紀錄查詢 (號碼：<?= htmlspecialchars($phone) ?>)</h4>
            <div>
                <a href="index.php" class="btn btn-outline-secondary btn-sm">返回排程檢視</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle border" style="min-width: 700px;">
                <thead class="table-light text-nowrap">
                    <tr>
                        <th>狀態</th>
                        <th>借用項目</th>
                        <th>開始時間</th>
                        <th>結束時間</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">查無此號碼的近期申請紀錄。</td></tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td><span class="badge <?= $status_map[$b['status']]['class'] ?>"><?= $status_map[$b['status']]['text'] ?></span></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($b['resource_name']) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($b['start_time'])) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($b['end_time'])) ?></td>
                                <td>
                                    <?php if ($b['status'] == 'awaiting_signature'): ?>
                                        <button type="button" class="btn btn-warning btn-sm fw-bold text-dark px-3" onclick="copyLink('<?= $base_url ?>/sign_responsible.php?token=<?= $b['approval_token'] ?>', this)">重新複製簽核連結</button>
                                    <?php else: ?>
                                        <span class="text-muted small">無需簽核</span>
                                    <?php endif; ?>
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
function copyLink(url, btn) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(showSuccess);
    } else {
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
        btn.innerText = '已複製';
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