<?php
// admin_action.php
session_start();

// 系統登入驗證鎖
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("系統錯誤：未經授權的存取。");
}

require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: admin.php");
    exit;
}

$action = $_POST['action'] ?? '';
$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

try {
    // ==========================================
    // 1. 狀態審核 (核准 / 退回)
    // ==========================================
    if ($action === 'approve' || $action === 'reject') {
        if (!$booking_id) die("無效的指令。");
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';
        $stmt = $pdo->prepare("UPDATE bookings SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $new_status, ':id' => $booking_id]);
        $_SESSION['message'] = ($action === 'approve') ? "申請單 #{$booking_id} 已核准。" : "申請單 #{$booking_id} 已退回。";
        
    // ==========================================
    // 2. 刪除紀錄
    // ==========================================
    } elseif ($action === 'delete') {
        if (!$booking_id) die("無效的指令。");
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
        $stmt->execute([':id' => $booking_id]);
        $_SESSION['message'] = "申請單 #{$booking_id} 已從系統中刪除。";
        
    // ==========================================
    // 3. 手動建單 (Add) 或 編輯修改 (Edit)
    // ==========================================
    } elseif ($action === 'add' || $action === 'edit') {
        // 接收共用欄位
        $resource_id = $_POST['resource_id'] ?? null;
        $applicant_name = trim($_POST['applicant_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? '';
        $purpose = trim($_POST['purpose'] ?? '');
        $usage_type = $_POST['usage_type'] ?? 'official';
        $status = $_POST['status'] ?? 'approved'; 
        
        // 接收專屬欄位 (若沒填則為空)
        $destination = trim($_POST['destination'] ?? '');
        $driver_name = trim($_POST['driver_name'] ?? '');
        $driver_phone = trim($_POST['driver_phone'] ?? '');
        $driver_id_number = trim($_POST['driver_id_number'] ?? '');
        $equipment_reqs = trim($_POST['equipment_reqs'] ?? '');
        $attendee_count = trim($_POST['attendee_count'] ?? '');

        if ($action === 'add') {
            // 手動建單
            $token = bin2hex(random_bytes(16));
            $sql = "INSERT INTO bookings (
                        resource_id, applicant_name, phone, district, usage_type, 
                        start_time, end_time, purpose, destination, driver_name, driver_phone, driver_id_number,
                        equipment_reqs, attendee_count, status, approval_token, 
                        applicant_signature_path, responsible_signature_path, applicant_selfie_path, responsible_selfie_path
                    ) VALUES (
                        :resource_id, :applicant_name, :phone, :district, :usage_type,
                        :start_time, :end_time, :purpose, :destination, :driver_name, :driver_phone, :driver_id_number,
                        :equipment_reqs, :attendee_count, :status, :token, 
                        '', '', '', ''
                    )";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':resource_id' => $resource_id, ':applicant_name' => $applicant_name, ':phone' => $phone,
                ':district' => $district, ':usage_type' => $usage_type, ':start_time' => $start_time,
                ':end_time' => $end_time, ':purpose' => $purpose, ':destination' => $destination,
                ':driver_name' => $driver_name, ':driver_phone' => $driver_phone, ':driver_id_number' => $driver_id_number,
                ':equipment_reqs' => $equipment_reqs, ':attendee_count' => $attendee_count,
                ':status' => $status, ':token' => $token
            ]);
            $_SESSION['message'] = "手動新增預約單成功。";

        } else {
            // 編輯修改
            $sql = "UPDATE bookings SET 
                        resource_id=:resource_id, applicant_name=:applicant_name, phone=:phone, district=:district,
                        usage_type=:usage_type, start_time=:start_time, end_time=:end_time, purpose=:purpose,
                        destination=:destination, driver_name=:driver_name, driver_phone=:driver_phone, driver_id_number=:driver_id_number,
                        equipment_reqs=:equipment_reqs, attendee_count=:attendee_count, status=:status
                    WHERE id=:id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':resource_id' => $resource_id, ':applicant_name' => $applicant_name, ':phone' => $phone,
                ':district' => $district, ':usage_type' => $usage_type, ':start_time' => $start_time,
                ':end_time' => $end_time, ':purpose' => $purpose, ':destination' => $destination,
                ':driver_name' => $driver_name, ':driver_phone' => $driver_phone, ':driver_id_number' => $driver_id_number,
                ':equipment_reqs' => $equipment_reqs, ':attendee_count' => $attendee_count,
                ':status' => $status, ':id' => $booking_id
            ]);
            $_SESSION['message'] = "申請單 #{$booking_id} 資料更新成功。";
        }
    }
} catch (PDOException $e) {
    $_SESSION['message'] = "資料庫操作失敗：系統暫時無法處理您的請求。";
}

header("Location: admin.php");
exit;
?>