<?php
// my_bookings.php
session_start();
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: user_login.php");
    exit;
}

require_once 'includes/db.php';

// 【新增】每次進入頁面都即時向資料庫同步最新的權限狀態，避免暫存不同步
$check_trust_stmt = $pdo->prepare("SELECT is_trusted FROM members WHERE phone = ?");
$check_trust_stmt->execute([$_SESSION['user_phone']]);
$current_user = $check_trust_stmt->fetch();
if ($current_user) {
    $_SESSION['is_trusted'] = (bool)$current_user['is_trusted'];
}

// ==========================================
// 處理「內部人員開通碼」邏輯
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activation_code'])) {
    $code = trim($_POST['activation_code']);
    // 您可以在此設定專屬的開通密碼，例如 TC8888
    if ($code === 'TC8888') {
        $update = $pdo->prepare("UPDATE members SET is_trusted = 1 WHERE phone = ?");
        $update->execute([$_SESSION['user_phone']]);
        $_SESSION['is_trusted'] = true; // 更新 Session
        $_SESSION['message'] = "開通成功！您現在已具備「內部核可人員」資格，未來借用可享免拍照、免簽名快速通關。";
    } else {
        $_SESSION['message'] = "開通失敗：開通碼錯誤。";
    }
    header("Location: my_bookings.php");
    exit;
}

// ==========================================
// 1. 接收與處理篩選條件 (GET 參數)
// ==========================================
$filter_start_date = $_GET['start_date'] ?? '';
$filter_end_date   = $_GET['end_date'] ?? '';
$filter_type       = $_GET['resource_type'] ?? '';
$hide_cancelled    = isset($_GET['hide_cancelled']) ? 1 : 0;

try {
    // 建立基礎 SQL 語法
    $sql = "SELECT b.*, r.name as resource_name, r.type as resource_type 
            FROM bookings b 
            JOIN resources r ON b.resource_id = r.id 
            WHERE b.phone = :phone";
    
    // 存放綁定的參數
    $params = [':phone' => $_SESSION['user_phone']];

    // 動態疊加篩選條件
    if (!empty($filter_start_date)) {
        $sql .= " AND b.start_time >= :start_date";
        $params[':start_date'] = $filter_start_date . ' 00:00:00';
    }
    
    if (!empty($filter_end_date)) {
        $sql .= " AND b.start_time <= :end_date";
        $params[':end_date'] = $filter_end_date . ' 23:59:59';
    }
    
    if ($filter_type === 'venue' || $filter_type === 'vehicle') {
        $sql .= " AND r.type = :res_type";
        $params[':res_type'] = $filter_type;
    }
    
    if ($hide_cancelled) {
        // 隱藏已取消的單子
        $sql .= " AND b.status != 'cancelled'";
    }

    // 加入排序 (最新的在最上面)
    $sql .= " ORDER BY b.start_time DESC, b.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

} catch (PDOException $e) {
    die("系統錯誤：無法讀取歷史紀錄。" . $e->getMessage());
}

$status_map = [
    'awaiting_signature' => ['text' => '待負責人簽名', 'class' => 'bg-secondary'],
    'pending' => ['text' => '待審核', 'class' => 'bg-warning text-dark'],
    'approved' => ['text' => '已核准', 'class' => 'bg-success'],
    'rejected' => ['text' => '已退回', 'class' => 'bg-danger'],
    'cancelled' => ['text' => '已取消', 'class' => 'bg-dark']
];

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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-card { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); max-width: 1200px; margin: 0 auto; border: 1px solid #e0e0e0; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .filter-section { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 15px 20px; margin-bottom: 25px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="sys-card">
        <div class="sys-header">
            <div class="d-flex align-items-center gap-2">
                <h3 class="text-primary fw-bold mb-0">您好，<?= htmlspecialchars($_SESSION['user_name']) ?></h3>
                
                <?php if(isset($_SESSION['is_trusted']) && $_SESSION['is_trusted']): ?>
                    <span class="badge bg-warning text-dark border border-warning shadow-sm" style="font-size:0.9rem;">內部核可人員</span>
                <?php else: ?>
                    <form action="my_bookings.php" method="POST" class="d-flex m-0">
                        <input type="text" name="activation_code" class="form-control form-control-sm me-1" placeholder="輸入內部開通碼" style="width: 130px;" required>
                        <button type="submit" class="btn btn-outline-warning btn-sm text-dark fw-bold">開通快速借用</button>
                    </form>
                <?php endif; ?>
            </div>
            <div>
                <a href="book.php" class="btn btn-success btn-sm me-2 fw-bold">＋ 新增預約</a>
                <a href="index.php" class="btn btn-outline-secondary btn-sm me-2">返回排程檢視</a>
                <a href="user_login.php?action=logout" class="btn btn-danger btn-sm">安全登出</a>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-info py-2 fw-bold mb-4 border-info">
                <?= htmlspecialchars($_SESSION['message']) ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <div class="filter-section">
            <form method="GET" action="my_bookings.php" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-muted small mb-1" style="letter-spacing: 1px;">開始日期</label>
                    <input type="date" class="form-control" name="start_date" value="<?= htmlspecialchars($filter_start_date) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold text-muted small mb-1" style="letter-spacing: 1px;">結束日期</label>
                    <input type="date" class="form-control" name="end_date" value="<?= htmlspecialchars($filter_end_date) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small mb-1" style="letter-spacing: 1px;">借用類型</label>
                    <select class="form-select" name="resource_type">
                        <option value="">全部顯示</option>
                        <option value="venue" <?= $filter_type === 'venue' ? 'selected' : '' ?>>僅看場地</option>
                        <option value="vehicle" <?= $filter_type === 'vehicle' ? 'selected' : '' ?>>僅看車輛</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <div class="form-check d-flex align-items-center me-2 mt-2">
                        <input class="form-check-input me-2" type="checkbox" name="hide_cancelled" id="hide_cancelled" value="1" <?= $hide_cancelled ? 'checked' : '' ?> style="transform: scale(1.2);">
                        <label class="form-check-label fw-bold text-secondary" for="hide_cancelled" style="cursor: pointer;">隱藏已取消</label>
                    </div>
                    <button type="submit" class="btn btn-primary fw-bold flex-grow-1">套用篩選</button>
                    <a href="my_bookings.php" class="btn btn-outline-secondary fw-bold">清除</a>
                </div>
            </form>
        </div>

        <h5 class="fw-bold mb-3">歷史申請紀錄 <span class="badge bg-secondary ms-2"><?= count($bookings) ?> 筆</span></h5>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle border" style="min-width: 900px;">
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
                        <tr><td colspan="6" class="text-center py-5 text-muted">查無符合條件的申請紀錄。</td></tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr class="<?= $b['status'] == 'cancelled' ? 'opacity-50' : '' ?>">
                                <td><span class="badge <?= $status_map[$b['status']]['class'] ?>"><?= $status_map[$b['status']]['text'] ?></span></td>
                                <td class="fw-bold text-primary">
                                    <?= htmlspecialchars($b['resource_name']) ?>
                                    <div class="small text-muted fw-normal mt-1"><?= $b['resource_type'] == 'venue' ? '場地' : '車輛' ?></div>
                                </td>
                                <td><?= date('Y-m-d H:i', strtotime($b['start_time'])) ?></td>
                                <td><?= date('Y-m-d H:i', strtotime($b['end_time'])) ?></td>
                                <td><?= htmlspecialchars($b['purpose']) ?></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a href="book.php?clone_id=<?= $b['id'] ?>" class="btn btn-outline-primary btn-sm fw-bold">再次借用</a>
                                        
                                        <?php if ($b['status'] == 'awaiting_signature'): ?>
                                            <button type="button" class="btn btn-warning btn-sm fw-bold text-dark" onclick="copyLink('<?= $base_url ?>/sign_responsible.php?token=<?= $b['approval_token'] ?>', this)">複製簽核連結</button>
                                        <?php endif; ?>

                                        <?php if ($b['status'] !== 'cancelled' && $b['status'] !== 'rejected'): ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#editTimeModal<?= $b['id'] ?>">修改時間</button>
                                            
                                            <form action="process_member_action.php" method="POST" class="m-0 d-inline">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm fw-bold" onclick="return confirm('確定要取消此筆預約嗎？\n此操作無法復原，該時段將重新釋放給其他人員借用。');">取消</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <?php if ($b['status'] !== 'cancelled' && $b['status'] !== 'rejected'): ?>
                            <div class="modal fade" id="editTimeModal<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="process_member_action.php" method="POST">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fw-bold text-primary">修改借用時間</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body bg-white">
                                                <input type="hidden" name="action" value="modify_time">
                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                
                                                <div class="alert alert-secondary py-2" style="font-size: 0.85rem;">
                                                    <strong>規定提示：</strong><br>
                                                    1. 若為「縮減時數」，可隨時修改免審核。<br>
                                                    2. 若需「延長時數」，僅限於系統核准前進行，且新時段不得與他人衝突。
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">新的開始時間</label>
                                                    <input type="datetime-local" class="form-control" name="new_start_time" value="<?= str_replace(' ', 'T', $b['start_time']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">新的結束時間</label>
                                                    <input type="datetime-local" class="form-control" name="new_end_time" value="<?= str_replace(' ', 'T', $b['end_time']) ?>" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                                                <button type="submit" class="btn btn-primary">確認修改</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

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