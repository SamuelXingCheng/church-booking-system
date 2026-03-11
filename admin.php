<?php
// admin.php
session_start();

// 系統登入驗證鎖：若未登入則強制導向 login.php
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once 'includes/db.php';

// 撈取所有預約紀錄 (依建立順序反向排列，最新的在最上面)
try {
    $sql = "SELECT b.*, r.name AS resource_name, r.type AS resource_type 
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            ORDER BY b.id DESC";
    $stmt = $pdo->query($sql);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    die("系統錯誤：無法取得申請清單。");
}

// 狀態對應的中文與標籤顏色
$status_map = [
    'awaiting_signature' => ['text' => '待負責人簽名', 'class' => 'bg-secondary'],
    'pending' => ['text' => '待管理員審核', 'class' => 'bg-warning text-dark'],
    'approved' => ['text' => '已核准', 'class' => 'bg-success'],
    'rejected' => ['text' => '已退回', 'class' => 'bg-danger']
];
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>總執事室審核後台 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body { background-color: #f4f6f9; color: #333333; font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-container { background: #ffffff; padding: 30px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border: 1px solid #e0e0e0; max-width: 1200px; margin: 0 auto; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 25px; }
        .sys-title { color: #0056b3; font-weight: bold; margin: 0; font-size: 1.5rem; }
        .table th { background-color: #f8f9fa; color: #495057; font-weight: 600; }
        .img-preview { width: 100%; max-width: 250px; border: 1px solid #dee2e6; border-radius: 4px; margin-top: 5px; }
        .modal-title { font-weight: bold; color: #0056b3; }
        .section-label { font-weight: bold; border-bottom: 1px solid #dee2e6; padding-bottom: 8px; margin-bottom: 12px; margin-top: 20px; color: #495057; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="sys-container">
        <div class="sys-header">
            <h2 class="sys-title">總執事室審核作業</h2>
            <div>
                <a href="index.php" class="btn btn-outline-secondary btn-sm me-2">返回排程檢視</a>
                <a href="logout.php" class="btn btn-danger btn-sm">登出系統</a>
            </div>
        </div>

        <table class="table table-hover table-bordered align-middle">
            <thead>
                <tr>
                    <th style="width: 8%;">編號</th>
                    <th style="width: 12%;">狀態</th>
                    <th style="width: 20%;">借用項目</th>
                    <th style="width: 15%;">申請人</th>
                    <th style="width: 15%;">大區/小區</th>
                    <th style="width: 20%;">借用時間</th>
                    <th style="width: 10%;">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">目前尚無任何申請紀錄</td></tr>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td>#<?= $b['id'] ?></td>
                            <td>
                                <span class="badge <?= $status_map[$b['status']]['class'] ?>">
                                    <?= $status_map[$b['status']]['text'] ?>
                                </span>
                            </td>
                            <td>
                                <?= htmlspecialchars($b['resource_name']) ?><br>
                                <small class="text-muted"><?= $b['usage_type'] == 'personal' ? '(個人借用)' : '(教會公務)' ?></small>
                            </td>
                            <td><?= htmlspecialchars($b['applicant_name']) ?></td>
                            <td><?= htmlspecialchars($b['district']) ?></td>
                            <td>
                                <small>
                                    起：<?= $b['start_time'] ?><br>
                                    迄：<?= $b['end_time'] ?>
                                </small>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-<?= $b['id'] ?>">
                                    查看明細
                                </button>
                            </td>
                        </tr>

                        <div class="modal fade" id="modal-<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header bg-light">
                                        <h5 class="modal-title">申請單明細 #<?= $b['id'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="section-label">基本資訊</div>
                                        <div class="row mb-2">
                                            <div class="col-md-3 text-muted">使用事由</div>
                                            <div class="col-md-9"><?= nl2br(htmlspecialchars($b['purpose'])) ?></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-md-3 text-muted">聯絡電話</div>
                                            <div class="col-md-9"><?= htmlspecialchars($b['phone']) ?></div>
                                        </div>
                                        
                                        <?php if ($b['resource_type'] == 'vehicle'): ?>
                                            <div class="section-label">車輛專用資訊</div>
                                            <div class="row mb-2">
                                                <div class="col-md-3 text-muted">目的地</div>
                                                <div class="col-md-9"><?= htmlspecialchars($b['destination']) ?></div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-3 text-muted">駕駛人</div>
                                                <div class="col-md-9"><?= htmlspecialchars($b['driver_name']) ?> (<?= htmlspecialchars($b['driver_phone']) ?>)</div>
                                            </div>
                                            <div class="row mb-2">
                                                <div class="col-md-3 text-muted">身分證字號</div>
                                                <div class="col-md-9"><?= htmlspecialchars($b['driver_id_number']) ?></div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($b['resource_type'] == 'venue' && !empty($b['equipment_reqs'])): ?>
                                            <div class="section-label">場地設備需求</div>
                                            <p><?= htmlspecialchars($b['equipment_reqs']) ?></p>
                                        <?php endif; ?>

                                        <div class="row mt-4">
                                            <div class="col-md-6 border-end">
                                                <div class="section-label text-center mt-0">第一階段：申請人存證</div>
                                                <div class="text-center mb-3">
                                                    <small class="text-muted d-block mb-1">影像核實</small>
                                                    <img src="<?= $b['applicant_selfie_path'] ?>" class="img-preview" alt="申請人影像">
                                                </div>
                                                <div class="text-center">
                                                    <small class="text-muted d-block mb-1">電子簽章</small>
                                                    <img src="<?= $b['applicant_signature_path'] ?>" class="img-preview bg-light" alt="申請人簽章">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="section-label text-center mt-0">第二階段：負責人存證</div>
                                                <?php if ($b['status'] == 'awaiting_signature'): ?>
                                                    <div class="text-center text-muted mt-5">尚未完成簽核程序</div>
                                                <?php else: ?>
                                                    <p class="text-center mb-2"><span class="text-muted">核准人：</span> <?= htmlspecialchars($b['responsible_name']) ?></p>
                                                    <div class="text-center mb-3">
                                                        <small class="text-muted d-block mb-1">影像核實</small>
                                                        <img src="<?= $b['responsible_selfie_path'] ?>" class="img-preview" alt="負責人影像">
                                                    </div>
                                                    <div class="text-center">
                                                        <small class="text-muted d-block mb-1">電子簽章</small>
                                                        <img src="<?= $b['responsible_signature_path'] ?>" class="img-preview bg-light" alt="負責人簽章">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light">
                                        <?php if ($b['status'] == 'pending'): ?>
                                            <form action="admin_action.php" method="POST" class="d-flex w-100 justify-content-between m-0">
                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                <button type="submit" name="action" value="reject" class="btn btn-outline-danger px-4" onclick="return confirm('確定要退回此申請單嗎？');">退回申請</button>
                                                <button type="submit" name="action" value="approve" class="btn btn-success px-4" onclick="return confirm('確定要核准此申請單嗎？核准後將正式生效。');">核准申請</button>
                                            </form>
                                        <?php else: ?>
                                            <div class="d-flex w-100 justify-content-between m-0">
                                                <?php if ($b['status'] == 'approved'): ?>
                                                    <a href="print_form.php?id=<?= $b['id'] ?>" target="_blank" class="btn btn-primary px-4">列印實體申請單</a>
                                                <?php else: ?>
                                                    <div></div> <?php endif; ?>
                                                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">關閉視窗</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>