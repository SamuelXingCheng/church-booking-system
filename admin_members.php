<?php
// admin_members.php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }

// 處理開通或取消權限的動作
if (isset($_GET['action']) && isset($_GET['id'])) {
    $new_status = ($_GET['action'] === 'trust') ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE members SET is_trusted = ? WHERE id = ?");
    $stmt->execute([$new_status, $_GET['id']]);
    $_SESSION['message'] = "會員權限已更新。";
    header("Location: admin_members.php");
    exit;
}

$members = $pdo->query("SELECT * FROM members ORDER BY is_trusted DESC, id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>內部人員管理 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; padding: 40px 20px; }
        .sys-container { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto; }
    </style>
</head>
<body>
<div class="sys-container">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h2 class="fw-bold text-primary">內部人員權限管理</h2>
        <a href="admin.php" class="btn btn-outline-secondary fw-bold">返回訂單管理</a>
    </div>

    <?php if(isset($_SESSION['message'])): ?>
        <div class="alert alert-success py-2"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <table class="table table-hover align-middle border">
        <thead class="table-light">
            <tr>
                <th>姓名</th>
                <th>電話 (帳號)</th>
                <th>所屬大區</th>
                <th>快速借用權限</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($members as $m): ?>
            <tr>
                <td><strong><?= htmlspecialchars($m['name']) ?></strong></td>
                <td><?= htmlspecialchars($m['phone']) ?></td>
                <td><?= htmlspecialchars($m['district']) ?></td>
                <td>
                    <?php if($m['is_trusted']): ?>
                        <span class="badge bg-warning text-dark">內部核可人員</span>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border">一般會員</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($m['is_trusted']): ?>
                        <a href="admin_members.php?action=untrust&id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('確定要取消此人的快速通關權限嗎？')">取消開通</a>
                    <?php else: ?>
                        <a href="admin_members.php?action=trust&id=<?= $m['id'] ?>" class="btn btn-sm btn-success fw-bold">開通權限</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>