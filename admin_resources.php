<?php
// admin_resources.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once 'includes/db.php';

try {
    // 取得所有資源列表
    $sql = "SELECT * FROM resources ORDER BY type DESC, id ASC";
    $stmt = $pdo->query($sql);
    $resources = $stmt->fetchAll();
} catch (PDOException $e) {
    die("系統錯誤：無法讀取資源列表。");
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>資源管理 - 總執事室後台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body { background-color: #f4f6f9; color: #333333; font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-container { background: #ffffff; padding: 30px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border: 1px solid #e0e0e0; max-width: 1000px; margin: 0 auto; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 25px; }
        .sys-title { color: #0056b3; font-weight: bold; margin: 0; font-size: 1.5rem; }
        .table th { background-color: #f8f9fa; color: #495057; font-weight: 600; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="sys-container">
        <div class="sys-header">
            <h2 class="sys-title">系統資源管理 (場地與車輛)</h2>
            <div>
                <button class="btn btn-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#addModal">＋ 新增資源</button>
                <a href="admin.php" class="btn btn-outline-secondary btn-sm me-2">返回審核清單</a>
                <a href="logout.php" class="btn btn-danger btn-sm">登出</a>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-info py-2"><?= htmlspecialchars($_SESSION['message']) ?></div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <table class="table table-hover table-bordered align-middle">
            <thead>
                <tr>
                    <th style="width: 10%;">ID</th>
                    <th style="width: 15%;">類型</th>
                    <th style="width: 55%;">資源名稱</th>
                    <th style="width: 20%;">操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resources as $res): ?>
                    <tr>
                        <td><?= $res['id'] ?></td>
                        <td>
                            <?php if ($res['type'] == 'venue'): ?>
                                <span class="badge bg-primary">場地</span>
                            <?php else: ?>
                                <span class="badge bg-success">車輛</span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-bold"><?= htmlspecialchars($res['name']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $res['id'] ?>">編輯</button>
                            <form action="admin_resource_action.php" method="POST" class="d-inline">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $res['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('確定要刪除此資源嗎？\n注意：若該資源已有歷史預約紀錄，系統將會拒絕刪除。');">刪除</button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editModal<?= $res['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="admin_resource_action.php" method="POST">
                                    <div class="modal-header bg-light">
                                        <h5 class="modal-title fw-bold">編輯資源 #<?= $res['id'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body bg-white">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= $res['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">資源類型</label>
                                            <select class="form-select" name="type" required>
                                                <option value="venue" <?= $res['type'] == 'venue' ? 'selected' : '' ?>>場地 (Venue)</option>
                                                <option value="vehicle" <?= $res['type'] == 'vehicle' ? 'selected' : '' ?>>車輛 (Vehicle)</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">資源名稱</label>
                                            <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($res['name']) ?>" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                                        <button type="submit" class="btn btn-primary">儲存變更</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="admin_resource_action.php" method="POST">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">新增系統資源</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-white">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label fw-bold">資源類型</label>
                        <select class="form-select" name="type" required>
                            <option value="venue">場地 (Venue)</option>
                            <option value="vehicle">車輛 (Vehicle)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">資源名稱</label>
                        <input type="text" class="form-control" name="name" placeholder="例如：復興大樓9樓 或 新購九人座福音車" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-success">確認新增</button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>