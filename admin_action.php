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
    // 1. 狀態審核 (單筆核准 / 退回)
    // ==========================================
    if ($action === 'approve' || $action === 'reject') {
        if (!$booking_id) die("無效的指令。");
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';
        $stmt = $pdo->prepare("UPDATE bookings SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $new_status, ':id' => $booking_id]);
        $_SESSION['message'] = ($action === 'approve') ? "申請單 #{$booking_id} 已核准。" : "申請單 #{$booking_id} 已退回。";
        
    // ==========================================
    // 2. 刪除紀錄 (單筆)
    // ==========================================
    } elseif ($action === 'delete') {
        if (!$booking_id) die("無效的指令。");
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
        $stmt->execute([':id' => $booking_id]);
        $_SESSION['message'] = "申請單 #{$booking_id} 已從系統中永久刪除。";
        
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
            // 手動建單：寫入資料庫並直接核准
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
            $_SESSION['message'] = "手動新增預約單成功，已同步顯示於行事曆。";

        } else {
            // 編輯修改現有單據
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

    // ==========================================
    // 4. 批次核准 (Batch Approve)
    // ==========================================
    } elseif ($action === 'batch_approve') {
        $ids_string = $_POST['booking_ids_string'] ?? '';
        $ids = array_filter(array_map('intval', explode(',', $ids_string)));
        
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "UPDATE bookings SET status = 'approved' WHERE id IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ids);
            $_SESSION['message'] = "系統提示：已成功批次核准 " . count($ids) . " 筆申請單。";
        } else {
            $_SESSION['message'] = "系統提示：未接收到任何有效的訂單編號。";
        }

    // ==========================================
    // 5. 批次刪除 (Batch Delete)
    // ==========================================
    } elseif ($action === 'batch_delete') {
        $ids_string = $_POST['booking_ids_string'] ?? '';
        $ids = array_filter(array_map('intval', explode(',', $ids_string)));
        
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "DELETE FROM bookings WHERE id IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ids);
            $_SESSION['message'] = "系統提示：已成功永久刪除 " . count($ids) . " 筆申請單。";
        } else {
            $_SESSION['message'] = "系統提示：未接收到任何有效的訂單編號。";
        }
    }

} catch (PDOException $e) {
    $_SESSION['message'] = "資料庫操作失敗：系統暫時無法處理您的請求。請稍後再試或聯絡管理員。";
}

// 執行完畢後統一導回後台首頁
header("Location: admin.php");
exit;
?>