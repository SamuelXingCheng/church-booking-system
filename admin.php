<?php
// admin.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once 'includes/db.php';

// ==========================================
// 1. 接收與處理篩選與排序條件 (GET 參數)
// ==========================================
$filter_start_date = $_GET['start_date'] ?? '';
$filter_end_date   = $_GET['end_date'] ?? '';
$filter_type       = $_GET['resource_type'] ?? '';
$filter_status     = $_GET['status'] ?? '';
$filter_sort       = $_GET['sort_by'] ?? 'default'; // 新增排序參數

try {
    $sql = "SELECT b.*, r.name AS resource_name, r.type AS resource_type 
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            WHERE 1=1";
            
    $params = [];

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
    
    if (!empty($filter_status)) {
        $sql .= " AND b.status = :status";
        $params[':status'] = $filter_status;
    }

    // 動態決定排序方式
    if ($filter_sort === 'start_desc') {
        $sql .= " ORDER BY b.start_time DESC, b.id DESC";
    } elseif ($filter_sort === 'start_asc') {
        $sql .= " ORDER BY b.start_time ASC, b.id ASC";
    } elseif ($filter_sort === 'id_desc') {
        $sql .= " ORDER BY b.id DESC";
    } elseif ($filter_sort === 'id_asc') {
        $sql .= " ORDER BY b.id ASC";
    } else {
        // 預設排序：待處理的在最前面，再來是時間由近到遠，最後依編號
        $sql .= " ORDER BY 
                  CASE 
                    WHEN b.status = 'awaiting_signature' THEN 1
                    WHEN b.status = 'pending' THEN 2
                    ELSE 3 
                  END,
                  b.start_time DESC, b.id DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();

    $res_stmt = $pdo->query("SELECT * FROM resources ORDER BY type DESC, id ASC");
    $all_resources = $res_stmt->fetchAll();

} catch (PDOException $e) {
    die("系統錯誤：無法取得申請清單。");
}

$status_map = [
    'awaiting_signature' => ['text' => '待負責人簽名', 'class' => 'bg-secondary'],
    'pending'          => ['text' => '待審核', 'class' => 'bg-warning text-dark'],
    'approved'         => ['text' => '已核准', 'class' => 'bg-success'],
    'rejected'         => ['text' => '已退回', 'class' => 'bg-danger'],
    'cancelled'        => ['text' => '已取消', 'class' => 'bg-dark']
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
        body { background-color: #f4f6f9; color: #333333; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-container { background: #ffffff; padding: 30px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border: 1px solid #e0e0e0; max-width: 1400px; margin: 0 auto; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .sys-title { color: #0056b3; font-weight: bold; margin: 0; font-size: 1.5rem; }
        .table th { background-color: #f8f9fa; color: #495057; font-weight: 600; white-space: nowrap; }
        .img-preview { width: 100%; max-width: 200px; border: 1px solid #dee2e6; border-radius: 4px; margin-top: 5px; }
        .section-label { font-weight: bold; border-bottom: 1px solid #dee2e6; padding-bottom: 8px; margin-bottom: 12px; margin-top: 20px; color: #0056b3; }
        .action-btns { display: flex; gap: 5px; flex-wrap: wrap; }
        .filter-section { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 15px 20px; margin-bottom: 25px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="sys-container">
        
        <div class="sys-header">
            <h2 class="sys-title">總執事室訂單管理</h2>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addBookingModal">+ 手動建單</button>
                <a href="admin_members.php" class="btn btn-warning btn-sm fw-bold text-dark">內部人員管理</a>
                <a href="admin_resources.php" class="btn btn-info text-white btn-sm fw-bold">資源管理</a>
                <a href="excel_converter.php" class="btn btn-primary btn-sm fw-bold">Excel 轉換工具</a>
                <a href="import.php" class="btn btn-secondary btn-sm fw-bold text-white">歷史 CSV 匯入</a>
                
                <a href="index.php" class="btn btn-outline-secondary btn-sm fw-bold">返回排程檢視</a>
                <a href="logout.php" class="btn btn-danger btn-sm fw-bold">登出系統</a>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show fw-bold" role="alert">
                <?= htmlspecialchars($_SESSION['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <div class="filter-section">
            <form method="GET" action="admin.php" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small mb-1">開始日期</label>
                    <input type="date" class="form-control form-control-sm" name="start_date" value="<?= htmlspecialchars($filter_start_date) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small mb-1">結束日期</label>
                    <input type="date" class="form-control form-control-sm" name="end_date" value="<?= htmlspecialchars($filter_end_date) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small mb-1">借用項目</label>
                    <select class="form-select form-select-sm" name="resource_type">
                        <option value="">全部顯示</option>
                        <option value="venue" <?= $filter_type === 'venue' ? 'selected' : '' ?>>僅看場地</option>
                        <option value="vehicle" <?= $filter_type === 'vehicle' ? 'selected' : '' ?>>僅看車輛</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small mb-1">審核狀態</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">全部顯示</option>
                        <option value="awaiting_signature" <?= $filter_status === 'awaiting_signature' ? 'selected' : '' ?>>待負責人簽名</option>
                        <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>待審核</option>
                        <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>已核准</option>
                        <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>已退回</option>
                        <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>已取消</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label fw-bold text-muted small mb-1">排序方式</label>
                    <select class="form-select form-select-sm" name="sort_by">
                        <option value="default" <?= $filter_sort === 'default' ? 'selected' : '' ?>>預設 (待處理優先)</option>
                        <option value="id_desc" <?= $filter_sort === 'id_desc' ? 'selected' : '' ?>>申請順序 (最新到最舊)</option>
                        <option value="id_asc" <?= $filter_sort === 'id_asc' ? 'selected' : '' ?>>申請順序 (最舊到最新)</option>
                        <option value="start_desc" <?= $filter_sort === 'start_desc' ? 'selected' : '' ?>>使用時間 (由近到遠)</option>
                        <option value="start_asc" <?= $filter_sort === 'start_asc' ? 'selected' : '' ?>>使用時間 (由遠到近)</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold flex-grow-1">套用篩選</button>
                    <a href="admin.php" class="btn btn-outline-secondary btn-sm fw-bold">清除</a>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between align-items-end mb-3">
            <h5 class="fw-bold mb-0">訂單列表 <span class="badge bg-secondary ms-2"><?= count($bookings) ?> 筆</span></h5>
            
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="submitBatch('batch_approve')">批次核准</button>
                <button type="button" class="btn btn-outline-dark btn-sm fw-bold" onclick="batchPrint()">批次列印</button>
                <button type="button" class="btn btn-outline-danger btn-sm fw-bold" onclick="submitBatch('batch_delete')">批次刪除</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle" style="font-size: 0.95rem;">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 40px;">
                            <input type="checkbox" class="form-check-input" id="selectAll" style="transform: scale(1.2);">
                        </th>
                        <th>編號</th>
                        <th>狀態</th>
                        <th>借用項目</th>
                        <th>申請人</th>
                        <th>使用時間</th>
                        <th>使用事由</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">目前查無任何申請紀錄</td></tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr class="<?= $b['status'] == 'cancelled' ? 'opacity-50 bg-light' : '' ?>">
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input row-checkbox" value="<?= $b['id'] ?>" style="transform: scale(1.2);">
                                </td>
                                <td class="fw-bold text-muted">#<?= $b['id'] ?></td>
                                <td>
                                    <span class="badge <?= $status_map[$b['status']]['class'] ?>">
                                        <?= $status_map[$b['status']]['text'] ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-primary"><?= htmlspecialchars($b['resource_name']) ?></strong><br>
                                    <small class="text-muted"><?= $b['usage_type'] == 'personal' ? '個人借用' : '教會公務' ?></small>
                                </td>
                                <td><?= htmlspecialchars($b['applicant_name']) ?><br><small class="text-muted"><?= htmlspecialchars($b['district']) ?></small></td>
                                <td><small>起：<?= date('Y-m-d H:i', strtotime($b['start_time'])) ?><br>迄：<?= date('Y-m-d H:i', strtotime($b['end_time'])) ?></small></td>
                                <td style="max-width: 250px;">
                                    <div class="text-truncate" title="<?= htmlspecialchars($b['purpose']) ?>">
                                        <?= htmlspecialchars($b['purpose']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <button type="button" class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modal-<?= $b['id'] ?>">明細 / 審核</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" data-bs-toggle="modal" data-bs-target="#editModal-<?= $b['id'] ?>">編輯</button>
                                        <form action="admin_action.php" method="POST" class="m-0 d-inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('警告：確定要徹底刪除 #<?= $b['id'] ?> 嗎？此操作無法復原。');">刪除</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="modal-<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                    <div class="modal-content">
                                        <div class="modal-header bg-light">
                                            <h5 class="modal-title fw-bold text-primary">申請單明細 #<?= $b['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row mb-2"><div class="col-md-3 text-muted">使用事由</div><div class="col-md-9"><?= nl2br(htmlspecialchars($b['purpose'])) ?></div></div>
                                            <div class="row mb-2"><div class="col-md-3 text-muted">聯絡電話</div><div class="col-md-9"><?= htmlspecialchars($b['phone']) ?></div></div>
                                            
                                            <?php if ($b['resource_type'] == 'vehicle'): ?>
                                                <div class="section-label mt-4">車輛專用資訊</div>
                                                <div class="row mb-1"><div class="col-md-3 text-muted">目的地</div><div class="col-md-9"><?= htmlspecialchars($b['destination']) ?></div></div>
                                                <div class="row mb-1"><div class="col-md-3 text-muted">駕駛人</div><div class="col-md-9"><?= htmlspecialchars($b['driver_name']) ?> (<?= htmlspecialchars($b['driver_phone']) ?>)</div></div>
                                                <div class="row mb-1"><div class="col-md-3 text-muted">身分證字號</div><div class="col-md-9"><?= htmlspecialchars($b['driver_id_number']) ?></div></div>
                                            <?php endif; ?>

                                            <div class="row mt-4">
                                                <div class="col-md-6 border-end text-center">
                                                    <div class="section-label text-center mt-0">申請人存證</div>
                                                    <?php if($b['applicant_selfie_path'] === 'TRUSTED_INTERNAL_USER'): ?>
                                                        <div class="alert alert-warning py-2 small fw-bold">內部核可人員（免核實流程）</div>
                                                    <?php else: ?>
                                                        <?php if($b['applicant_selfie_path']): ?><img src="<?= $b['applicant_selfie_path'] ?>" class="img-preview mb-2"><?php endif; ?>
                                                        <?php if($b['applicant_signature_path']): ?><img src="<?= $b['applicant_signature_path'] ?>" class="img-preview bg-light"><?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6 text-center">
                                                    <div class="section-label text-center mt-0">負責人存證</div>
                                                    <?php if ($b['status'] == 'awaiting_signature'): ?>
                                                        <div class="text-muted mt-5">尚未完成簽核</div>
                                                    <?php elseif ($b['responsible_selfie_path'] === 'SELF_APPROVED'): ?>
                                                        <div class="alert alert-secondary py-2 small fw-bold mt-4 border">申請人即為負責人<br>(本人直接送交審核)</div>
                                                    <?php else: ?>
                                                        <?php if($b['responsible_selfie_path']): ?><img src="<?= $b['responsible_selfie_path'] ?>" class="img-preview mb-2"><?php endif; ?>
                                                        <?php if($b['responsible_signature_path']): ?><img src="<?= $b['responsible_signature_path'] ?>" class="img-preview bg-light"><?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <?php if ($b['status'] == 'pending'): ?>
                                                <form action="admin_action.php" method="POST" class="d-flex w-100 justify-content-between m-0">
                                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                    <button type="submit" name="action" value="reject" class="btn btn-outline-danger px-4 fw-bold" onclick="return confirm('確定退回？');">退回申請</button>
                                                    <button type="submit" name="action" value="approve" class="btn btn-success px-4 fw-bold" onclick="return confirm('確定核准？');">核准申請</button>
                                                </form>
                                            <?php else: ?>
                                                <div class="d-flex w-100 justify-content-between m-0">
                                                    <?php if ($b['status'] == 'approved'): ?>
                                                        <a href="print_form.php?id=<?= $b['id'] ?>" target="_blank" class="btn btn-primary px-4 fw-bold">列印實體申請單</a>
                                                    <?php else: ?><div></div><?php endif; ?>
                                                    <button type="button" class="btn btn-secondary px-4 fw-bold" data-bs-dismiss="modal">關閉</button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="modal fade" id="editModal-<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <form action="admin_action.php" method="POST">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                            <div class="modal-header bg-secondary text-white">
                                                <h5 class="modal-title fw-bold">編輯申請單 #<?= $b['id'] ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body bg-white">
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-bold">狀態</label>
                                                        <select class="form-select" name="status">
                                                            <option value="approved" <?= $b['status']=='approved'?'selected':'' ?>>已核准 (顯示於行事曆)</option>
                                                            <option value="pending" <?= $b['status']=='pending'?'selected':'' ?>>待審核</option>
                                                            <option value="awaiting_signature" <?= $b['status']=='awaiting_signature'?'selected':'' ?>>待負責人簽名</option>
                                                            <option value="rejected" <?= $b['status']=='rejected'?'selected':'' ?>>已退回</option>
                                                            <option value="cancelled" <?= $b['status']=='cancelled'?'selected':'' ?>>已取消</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-bold">借用項目</label>
                                                        <select class="form-select" name="resource_id" required>
                                                            <?php foreach($all_resources as $res): ?>
                                                                <option value="<?= $res['id'] ?>" <?= $res['id']==$b['resource_id']?'selected':'' ?>><?= htmlspecialchars($res['name']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-bold">申請人姓名</label>
                                                        <input type="text" class="form-control" name="applicant_name" value="<?= htmlspecialchars($b['applicant_name']) ?>" required>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-bold">聯絡電話</label>
                                                        <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($b['phone']) ?>">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-bold">大區/小區</label>
                                                        <input type="text" class="form-control" name="district" value="<?= htmlspecialchars($b['district']) ?>">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-bold">起：</label>
                                                        <input type="datetime-local" class="form-control" name="start_time" value="<?= str_replace(' ', 'T', $b['start_time']) ?>" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-bold">迄：</label>
                                                        <input type="datetime-local" class="form-control" name="end_time" value="<?= str_replace(' ', 'T', $b['end_time']) ?>" required>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label fw-bold">使用事由</label>
                                                        <input type="text" class="form-control" name="purpose" value="<?= htmlspecialchars($b['purpose']) ?>">
                                                    </div>
                                                    
                                                    <div class="col-12 mt-4"><div class="section-label mt-0">進階選填欄位</div></div>
                                                    <div class="col-md-6"><label class="form-label text-muted">目的地 (車輛)</label><input type="text" class="form-control" name="destination" value="<?= htmlspecialchars($b['destination']) ?>"></div>
                                                    <div class="col-md-6"><label class="form-label text-muted">駕駛人 (車輛)</label><input type="text" class="form-control" name="driver_name" value="<?= htmlspecialchars($b['driver_name']) ?>"></div>
                                                    <div class="col-md-6"><label class="form-label text-muted">設備需求 (場地)</label><input type="text" class="form-control" name="equipment_reqs" value="<?= htmlspecialchars($b['equipment_reqs']) ?>"></div>
                                                    <div class="col-md-6"><label class="form-label text-muted">人數 (場地)</label><input type="text" class="form-control" name="attendee_count" value="<?= htmlspecialchars($b['attendee_count']) ?>"></div>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light">
                                                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">取消</button>
                                                <button type="submit" class="btn btn-primary fw-bold">儲存變更</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form id="batchForm" action="admin_action.php" method="POST" style="display: none;">
    <input type="hidden" name="action" id="batchAction" value="">
    <input type="hidden" name="booking_ids_string" id="batchIds" value="">
</form>

<div class="modal fade" id="addBookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="admin_action.php" method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold">＋ 手動新增預約單</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-white">
                    <div class="alert alert-warning py-2 mb-4" style="font-size: 0.9rem;">
                        <strong>注意：</strong>管理員手動建單將略過「自拍與簽名」流程，且送出後狀態將直接設為「已核准」，立刻生效於前台行事曆。
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold">借用項目 <span class="text-danger">*</span></label>
                            <select class="form-select" name="resource_id" required>
                                <option value="" disabled selected>請選擇...</option>
                                <?php foreach($all_resources as $res): ?>
                                    <option value="<?= $res['id'] ?>"><?= htmlspecialchars($res['name']) ?> (<?= $res['type']=='venue'?'場地':'車輛' ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">借用性質</label>
                            <select class="form-select" name="usage_type">
                                <option value="official">教會公務</option>
                                <option value="personal">個人借用</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">申請人姓名 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="applicant_name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">聯絡電話</label>
                            <input type="text" class="form-control" name="phone">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">大區/小區</label>
                            <input type="text" class="form-control" name="district">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">開始時間 <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="start_time" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">結束時間 <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" name="end_time" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">使用事由</label>
                            <input type="text" class="form-control" name="purpose" placeholder="例如：大區集中主日">
                        </div>
                        
                        <div class="col-12 mt-4"><div class="section-label mt-0">進階選填欄位 (視需求填寫)</div></div>
                        <div class="col-md-6"><label class="form-label text-muted">目的地 (車輛專用)</label><input type="text" class="form-control" name="destination"></div>
                        <div class="col-md-6"><label class="form-label text-muted">駕駛人 (車輛專用)</label><input type="text" class="form-control" name="driver_name"></div>
                        <div class="col-md-6"><label class="form-label text-muted">設備需求 (場地專用)</label><input type="text" class="form-control" name="equipment_reqs"></div>
                        <div class="col-md-6"><label class="form-label text-muted">預計人數 (場地專用)</label><input type="number" class="form-control" name="attendee_count"></div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-success fw-bold">確認建單並核准</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 全選/取消全選邏輯
    const selectAllCb = document.getElementById('selectAll');
    const rowCbs = document.querySelectorAll('.row-checkbox');

    selectAllCb.addEventListener('change', function() {
        rowCbs.forEach(cb => {
            cb.checked = selectAllCb.checked;
        });
    });
});

// 處理批次核准/刪除
function submitBatch(actionType) {
    const selected = document.querySelectorAll('.row-checkbox:checked');
    if (selected.length === 0) {
        alert('系統提示：請至少勾選一筆訂單。');
        return;
    }

    const actionText = actionType === 'batch_approve' ? '核准' : '永久刪除';
    if (confirm(`確定要批次 ${actionText} 這 ${selected.length} 筆訂單嗎？\n(注意：刪除操作無法復原)`)) {
        const ids = Array.from(selected).map(cb => cb.value).join(',');
        document.getElementById('batchAction').value = actionType;
        document.getElementById('batchIds').value = ids;
        document.getElementById('batchForm').submit();
    }
}

// 處理批次列印
function batchPrint() {
    const selected = document.querySelectorAll('.row-checkbox:checked');
    if (selected.length === 0) {
        alert('系統提示：請至少勾選一筆訂單以進行列印。');
        return;
    }

    const ids = Array.from(selected).map(cb => cb.value).join(',');
    window.open(`print_batch.php?ids=${ids}`, '_blank');
}
</script>

</body>
</html>