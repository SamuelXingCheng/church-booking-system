<?php
// process_sign_responsible.php
require_once 'includes/db.php';

// 確認是否有收到 POST 請求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("系統錯誤：不允許的請求方式。");
}

// 1. 接收表單傳來的資料 (包含新增的自拍照資料)
$token = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_STRING);
$responsible_name = trim($_POST['responsible_name'] ?? '');
$signature_data = $_POST['responsible_signature_data'] ?? '';
$selfie_data = $_POST['responsible_selfie_data'] ?? '';

// 檢查資料是否完整 (加入了 selfie_data 的檢查)
if (!$token || !$responsible_name || empty($signature_data) || empty($selfie_data)) {
    die("系統錯誤：資料不完整，請回上一頁重新確認影像與簽章是否已完成。");
}

try {
    // 2. 再次確認該訂單存在且狀態正確
    $check_sql = "SELECT id FROM bookings WHERE approval_token = :token AND status = 'awaiting_signature'";
    $stmt = $pdo->prepare($check_sql);
    $stmt->execute([':token' => $token]);
    $booking_id = $stmt->fetchColumn();

    if (!$booking_id) {
        die("系統錯誤：無效的連結或已完成簽核。");
    }

    // ==========================================
    // 3. 影像解碼與存檔 (自拍照與簽名)
    // ==========================================
    $signature_dir = __DIR__ . '/uploads/signatures/';
    $selfie_dir = __DIR__ . '/uploads/selfies/';
    
    if (!is_dir($signature_dir)) mkdir($signature_dir, 0777, true);
    if (!is_dir($selfie_dir)) mkdir($selfie_dir, 0777, true);

    // 解析負責人簽名 Base64 (PNG)
    list($type, $signature_data) = explode(';', $signature_data);
    list(, $signature_data)      = explode(',', $signature_data);
    $signature_filename = 'resp_sig_' . time() . '_' . uniqid() . '.png';
    file_put_contents($signature_dir . $signature_filename, base64_decode($signature_data));
    $responsible_signature_path = 'uploads/signatures/' . $signature_filename;

    // 解析負責人自拍照 Base64 (JPEG)
    list($type, $selfie_data) = explode(';', $selfie_data);
    list(, $selfie_data)      = explode(',', $selfie_data);
    $selfie_filename = 'resp_selfie_' . time() . '_' . uniqid() . '.jpg';
    file_put_contents($selfie_dir . $selfie_filename, base64_decode($selfie_data));
    $responsible_selfie_path = 'uploads/selfies/' . $selfie_filename;

    // ==========================================
    // 4. 更新資料庫
    // ==========================================
    // 寫入負責人姓名、簽名路徑、照片路徑，並將狀態改為 'pending' (待管理員審核)
    // 為了安全，我們同時將 approval_token 清空，防止連結被重複使用
    $update_sql = "UPDATE bookings 
                   SET responsible_name = :responsible_name, 
                       responsible_signature_path = :responsible_signature_path,
                       responsible_selfie_path = :responsible_selfie_path,
                       status = 'pending',
                       approval_token = NULL
                   WHERE id = :id";
                   
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->execute([
        ':responsible_name' => $responsible_name,
        ':responsible_signature_path' => $responsible_signature_path,
        ':responsible_selfie_path' => $responsible_selfie_path,
        ':id' => $booking_id
    ]);

    // 5. 顯示成功畫面 (維持商務版風格)
    echo "<div style='max-width: 600px; margin: 50px auto; font-family: \"Helvetica Neue\", Helvetica, Arial, sans-serif; padding: 30px; border: 1px solid #e0e0e0; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); background: #fff; text-align: center;'>
            <h2 style='color: #28a745; margin-bottom: 20px;'>簽核完成</h2>
            <p style='color: #333; font-size: 1.1rem;'>您已成功完成此申請單的負責人電子簽核作業與身份核實。</p>
            <p style='color: #6c757d; font-size: 0.9rem;'>系統已將此單提交至總執事室/管理員進行最終審核。</p>
            <div style='margin-top: 30px;'>
                <a href='index.php' style='padding: 10px 20px; background: #0056b3; color: #fff; text-decoration: none; border-radius: 4px;'>返回首頁</a>
            </div>
         </div>";

} catch (PDOException $e) {
    // 顯示詳細錯誤，方便除錯
    die("<div style='color:red; padding: 20px;'><h3>資料庫寫入失敗：</h3><p>" . $e->getMessage() . "</p></div>");
}
?>