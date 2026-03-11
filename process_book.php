<?php
// process_book.php
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("系統錯誤：不允許的請求方式。");
}

// 1. 接收資料
$resource_id = filter_input(INPUT_POST, 'resource_id', FILTER_VALIDATE_INT);
$applicant_name = trim($_POST['applicant_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$district = trim($_POST['district'] ?? '');
$start_time_raw = $_POST['start_time'] ?? '';
$end_time_raw = $_POST['end_time'] ?? '';
$purpose = trim($_POST['purpose'] ?? '');
$usage_type = trim($_POST['usage_type'] ?? 'official'); // 接收借用性質

// 車輛資料
$destination = trim($_POST['destination'] ?? '');
$driver_name = trim($_POST['driver_name'] ?? '');
$driver_id_number = trim($_POST['driver_id_number'] ?? '');
$driver_phone = trim($_POST['driver_phone'] ?? '');

// 場地資料
$attendee_count = trim($_POST['attendee_count'] ?? '');
$equipment_array = $_POST['equipment'] ?? [];
$equipment_personnel = trim($_POST['equipment_personnel'] ?? '');
$equipment_reqs = implode('、', $equipment_array);
if (!empty($equipment_personnel)) {
    $equipment_reqs .= " (專項人員: {$equipment_personnel})";
}

$selfie_data = $_POST['selfie_data'] ?? '';
$signature_data = $_POST['signature_data'] ?? '';

// 時間轉換
$start_time = str_replace('T', ' ', $start_time_raw) . ':00';
$end_time = str_replace('T', ' ', $end_time_raw) . ':00';

if (!$resource_id || !$start_time || !$end_time || empty($selfie_data) || empty($signature_data)) {
    die("系統錯誤：資料不完整，請回上一頁重新填寫。");
}
if (strtotime($end_time) <= strtotime($start_time)) {
    die("系統錯誤：結束時間必須晚於開始時間，請回上一頁修改。");
}

try {
    // 2. 防衝突機制
    $check_sql = "SELECT COUNT(*) FROM bookings 
                  WHERE resource_id = :resource_id 
                  AND status != 'rejected'
                  AND start_time < :end_time 
                  AND end_time > :start_time";
                  
    $stmt = $pdo->prepare($check_sql);
    $stmt->execute([
        ':resource_id' => $resource_id,
        ':end_time' => $end_time,
        ':start_time' => $start_time
    ]);
    
    if ($stmt->fetchColumn() > 0) {
        die("<div style='text-align:center; margin-top:50px; font-family:\"Helvetica Neue\", Helvetica, Arial, sans-serif;'>
                <h2 style='color:#dc3545;'>預約失敗：時段衝突</h2>
                <p>您選擇的時段已被預約或正在簽核流程中，請選擇其他空檔。</p>
                <br>
                <a href='book.php' style='padding:10px 20px; background:#0056b3; color:#fff; text-decoration:none; border-radius:4px;'>重新預約</a>
             </div>");
    }

    // 3. 影像存檔
    $selfie_dir = __DIR__ . '/uploads/selfies/';
    $signature_dir = __DIR__ . '/uploads/signatures/';
    if (!is_dir($selfie_dir)) mkdir($selfie_dir, 0777, true);
    if (!is_dir($signature_dir)) mkdir($signature_dir, 0777, true);

    list($type, $selfie_data) = explode(';', $selfie_data);
    list(, $selfie_data)      = explode(',', $selfie_data);
    $selfie_filename = 'selfie_' . time() . '_' . uniqid() . '.jpg';
    file_put_contents($selfie_dir . $selfie_filename, base64_decode($selfie_data));
    $applicant_selfie_path = 'uploads/selfies/' . $selfie_filename;

    list($type, $signature_data) = explode(';', $signature_data);
    list(, $signature_data)      = explode(',', $signature_data);
    $signature_filename = 'sig_' . time() . '_' . uniqid() . '.png';
    file_put_contents($signature_dir . $signature_filename, base64_decode($signature_data));
    $applicant_signature_path = 'uploads/signatures/' . $signature_filename;

    // 4. 寫入資料庫
    $approval_token = bin2hex(random_bytes(16)); 

    $insert_sql = "INSERT INTO bookings (
                       resource_id, applicant_name, start_time, end_time, purpose, usage_type, status, approval_token, 
                       applicant_signature_path, applicant_selfie_path,
                       phone, district, destination, driver_name, driver_id_number, driver_phone,
                       attendee_count, equipment_reqs
                   ) VALUES (
                       :resource_id, :applicant_name, :start_time, :end_time, :purpose, :usage_type, 'awaiting_signature', :approval_token, 
                       :applicant_signature_path, :applicant_selfie_path,
                       :phone, :district, :destination, :driver_name, :driver_id_number, :driver_phone,
                       :attendee_count, :equipment_reqs
                   )";
                   
    $insert_stmt = $pdo->prepare($insert_sql);
    $insert_stmt->execute([
        ':resource_id' => $resource_id,
        ':applicant_name' => $applicant_name,
        ':start_time' => $start_time,
        ':end_time' => $end_time,
        ':purpose' => $purpose,
        ':usage_type' => $usage_type,
        ':approval_token' => $approval_token,
        ':applicant_signature_path' => $applicant_signature_path,
        ':applicant_selfie_path' => $applicant_selfie_path,
        ':phone' => $phone,
        ':district' => $district,
        ':destination' => $destination,
        ':driver_name' => $driver_name,
        ':driver_id_number' => $driver_id_number,
        ':driver_phone' => $driver_phone,
        ':attendee_count' => $attendee_count,
        ':equipment_reqs' => $equipment_reqs
    ]);

    // 5. 產生簽核連結
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $uri = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
    $sign_link = "{$protocol}://{$host}{$uri}/sign_responsible.php?token={$approval_token}";

?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>申請送出成功 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f4f6f9; 
            font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; 
            color: #333333;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .success-card { 
            background: #ffffff; 
            padding: 40px 30px; 
            border-radius: 8px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
            border: 1px solid #e0e0e0; 
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        .success-title { 
            color: #198754; 
            font-weight: bold; 
            font-size: 1.5rem;
            margin-bottom: 20px;
        }
        .instruction-text {
            color: #555555;
            font-size: 0.95rem;
            margin-bottom: 30px;
            line-height: 1.6;
            text-align: left;
        }
        .link-input-group {
            margin-bottom: 30px;
        }
        #approvalLink {
            background-color: #f8f9fa;
            color: #495057;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

    <div class="success-card">
        <h2 class="success-title">第一階段申請已完成</h2>
        
        <div class="instruction-text">
            您的預約資料已成功寫入系統。為確保行政流程完備，請務必點擊下方按鈕複製「專屬簽核連結」，並傳送給您的 <strong>大區負責弟兄 / 專項聯絡人</strong>。<br><br>
            <span class="text-danger">注意：負責人完成電子簽章前，此申請單將不會進入總執事室的審核排程。</span>
        </div>

        <div class="input-group link-input-group">
            <input type="text" id="approvalLink" class="form-control" value="<?= htmlspecialchars($sign_link) ?>" readonly>
            <button class="btn btn-primary" type="button" onclick="copyLink()">複製連結</button>
        </div>

        <div class="d-grid">
            <a href="index.php" class="btn btn-outline-secondary">返回行事曆首頁</a>
        </div>
    </div>

    <script>
        function copyLink() {
            var copyText = document.getElementById("approvalLink");
            
            // 選擇文字欄位
            copyText.select();
            copyText.setSelectionRange(0, 99999); /* 支援手機版的選取範圍 */

            // 執行複製動作 (使用較新的 Clipboard API)
            navigator.clipboard.writeText(copyText.value).then(function() {
                // 複製成功的視覺提示，將按鈕文字暫時改為「已複製」
                var btn = document.querySelector('.btn-primary');
                var originalText = btn.innerText;
                btn.innerText = '已複製';
                btn.classList.replace('btn-primary', 'btn-success');
                
                setTimeout(function() {
                    btn.innerText = originalText;
                    btn.classList.replace('btn-success', 'btn-primary');
                }, 2000);
            }).catch(function(err) {
                alert("複製失敗，請手動選取文字進行複製。");
            });
        }
    </script>
</body>
</html>
<?php

} catch (PDOException $e) {
    // 這裡會把資料庫拒絕的原因直接印在螢幕上，方便抓錯
    die("<div style='color:red; padding: 20px;'><h3>資料庫寫入失敗：</h3><p>" . $e->getMessage() . "</p></div>");
}
?>