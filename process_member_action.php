<?php
// process_member_action.php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_logged_in']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("系統錯誤：未授權的操作。");
}

$action = $_POST['action'] ?? '';
$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$phone = $_SESSION['user_phone'];

if (!$booking_id) {
    $_SESSION['message'] = "系統錯誤：無效的訂單編號。";
    header("Location: my_bookings.php");
    exit;
}

try {
    // 確認該訂單確實屬於當前登入者
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND phone = ?");
    $stmt->execute([$booking_id, $phone]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $_SESSION['message'] = "系統錯誤：找不到該筆紀錄或無權限修改。";
        header("Location: my_bookings.php");
        exit;
    }

    // ==========================================
    // 動作 1：取消預約
    // ==========================================
    if ($action === 'cancel') {
        if ($booking['status'] === 'cancelled' || $booking['status'] === 'rejected') {
            $_SESSION['message'] = "系統提示：此單據已處於失效狀態，無法再次取消。";
        } else {
            $update = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            $update->execute([$booking_id]);
            $_SESSION['message'] = "申請單 #{$booking_id} 已成功取消，該時段已重新釋放。";
        }
    }
    
    // ==========================================
    // 動作 2：修改時間
    // ==========================================
    elseif ($action === 'modify_time') {
        $new_start = str_replace('T', ' ', $_POST['new_start_time']) . ':00';
        $new_end = str_replace('T', ' ', $_POST['new_end_time']) . ':00';
        
        $new_start_ts = strtotime($new_start);
        $new_end_ts = strtotime($new_end);
        $old_start_ts = strtotime($booking['start_time']);
        $old_end_ts = strtotime($booking['end_time']);

        if ($new_end_ts <= $new_start_ts) {
            $_SESSION['message'] = "修改失敗：結束時間必須晚於開始時間。";
            header("Location: my_bookings.php");
            exit;
        }

        // 判斷是「縮減時間」還是「延長時間」
        $is_reduction = ($new_start_ts >= $old_start_ts) && ($new_end_ts <= $old_end_ts);
        
        if ($is_reduction) {
            // 縮減時間：直接更新，無須檢查衝突與狀態
            $update = $pdo->prepare("UPDATE bookings SET start_time = ?, end_time = ? WHERE id = ?");
            $update->execute([$new_start, $new_end, $booking_id]);
            $_SESSION['message'] = "時間修改成功：已為您縮減借用時數。";
        } else {
            // 延長時間：必須在核准前，且需檢查衝突
            if ($booking['status'] === 'approved') {
                $_SESSION['message'] = "修改失敗：此單據已由總執事室核准。若需延長時間，請取消此單並重新預約，或由管理員於後台手動修改。";
                header("Location: my_bookings.php");
                exit;
            }

            // 檢查新時段是否與「其他有效訂單」衝突
            $check_sql = "SELECT COUNT(*) FROM bookings 
                          WHERE resource_id = ? 
                          AND id != ? 
                          AND status NOT IN ('rejected', 'cancelled')
                          AND start_time < ? 
                          AND end_time > ?";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$booking['resource_id'], $booking_id, $new_end, $new_start]);
            
            if ($check_stmt->fetchColumn() > 0) {
                $_SESSION['message'] = "修改失敗：您欲延長的時段已被其他人員預約，請選擇其他時間。";
            } else {
                $update = $pdo->prepare("UPDATE bookings SET start_time = ?, end_time = ? WHERE id = ?");
                $update->execute([$new_start, $new_end, $booking_id]);
                $_SESSION['message'] = "時間修改成功：已為您展延借用時數。";
            }
        }
    }

} catch (PDOException $e) {
    $_SESSION['message'] = "系統錯誤：資料庫操作失敗。";
}

header("Location: my_bookings.php");
exit;
?>