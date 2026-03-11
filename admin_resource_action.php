<?php
// admin_resource_action.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("系統錯誤：未經授權的存取。");
}

require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_resources.php');
    exit;
}

$action = $_POST['action'] ?? '';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$type = $_POST['type'] ?? '';
$name = trim($_POST['name'] ?? '');

try {
    if ($action === 'add' && $type && $name) {
        $stmt = $pdo->prepare("INSERT INTO resources (name, type) VALUES (:name, :type)");
        $stmt->execute([':name' => $name, ':type' => $type]);
        $_SESSION['message'] = "新增成功：{$name}";

    } elseif ($action === 'edit' && $id && $type && $name) {
        $stmt = $pdo->prepare("UPDATE resources SET name = :name, type = :type WHERE id = :id");
        $stmt->execute([':name' => $name, ':type' => $type, ':id' => $id]);
        $_SESSION['message'] = "更新成功：{$name}";

    } elseif ($action === 'delete' && $id) {
        // 刪除前檢查是否有相依的預約紀錄，避免資料庫報錯
        $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE resource_id = :id");
        $check->execute([':id' => $id]);
        if ($check->fetchColumn() > 0) {
            $_SESSION['message'] = "刪除失敗：此資源已有歷史預約紀錄，為確保資料完整性，系統拒絕刪除。若需停用，建議將名稱更改為「(已停用) 資源名稱」。";
        } else {
            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['message'] = "資源已成功刪除。";
        }
    }
} catch (PDOException $e) {
    $_SESSION['message'] = "資料庫操作失敗，請聯絡系統管理員。";
}

header('Location: admin_resources.php');
exit;
?>