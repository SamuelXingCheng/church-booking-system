<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("系統錯誤：未經授權的存取。");
}
// admin_action.php
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("不允許的請求方式。");
}

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$booking_id || !in_array($action, ['approve', 'reject'])) {
    die("無效的操作指令。");
}

try {
    // 根據管理員點擊的按鈕，設定新的狀態
    $new_status = ($action === 'approve') ? 'approved' : 'rejected';

    $sql = "UPDATE bookings SET status = :status WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':status' => $new_status,
        ':id' => $booking_id
    ]);

    // 操作完成後，自動跳轉回後台清單頁面
    header("Location: admin.php");
    exit;

} catch (PDOException $e) {
    die("資料庫更新失敗：" . $e->getMessage());
}
?>