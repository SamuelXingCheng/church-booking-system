<?php
// process_book.php
session_start();
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("系統錯誤：不允許的請求方式。");
}

function returnWithError($message) {
    $_SESSION['booking_error'] = $message;
    $_SESSION['form_data'] = $_POST; 
    header("Location: book.php");
    exit;
}

// 1. 接收資料
$resource_id = filter_input(INPUT_POST, 'resource_id', FILTER_VALIDATE_INT);
$applicant_name = trim($_POST['applicant_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$district = trim($_POST['district'] ?? '');
$start_time_raw = $_POST['start_time'] ?? '';
$end_time_raw = $_POST['end_time'] ?? '';
$purpose = trim($_POST['purpose'] ?? '');
$usage_type = trim($_POST['usage_type'] ?? 'official');

// 車輛與場地資料
$destination = trim($_POST['destination'] ?? '');
$driver_name = trim($_POST['driver_name'] ?? '');
$driver_id_number = trim($_POST['driver_id_number'] ?? '');
$driver_phone = trim($_POST['driver_phone'] ?? '');
$attendee_count = trim($_POST['attendee_count'] ?? '');
$equipment_array = $_POST['equipment'] ?? [];
$equipment_personnel = trim($_POST['equipment_personnel'] ?? '');
$equipment_reqs = implode('、', $equipment_array);
if (!empty($equipment_personnel)) { 
    $equipment_reqs .= " (專項人員: {$equipment_personnel})"; 
}

$selfie_data = $_POST['selfie_data'] ?? '';
$signature_data = $_POST['signature_data'] ?? '';

// 【核心修正】直接從後端 Session 判斷是否為信任人員，最安全且不會被快取干擾！
$is_trusted = $_SESSION['is_trusted'] ?? false;

// 時間轉換
$start_time = str_replace('T', ' ', $start_time_raw) . ':00';
$end_time = str_replace('T', ' ', $end_time_raw) . ':00';

// 基本驗證
if (!$resource_id || !$start_time || !$end_time) {
    returnWithError("資料不完整，請確認所有必填欄位。");
}

// 只有非信任人員才需要強制檢查照片與簽名
if (!$is_trusted && (empty($selfie_data) || empty($signature_data))) {
    returnWithError("資料不完整：一般申請需完成影像擷取與電子簽名。");
}

if (strtotime($end_time) <= strtotime($start_time)) {
    returnWithError("結束時間必須晚於開始時間，請重新選擇。");
}

try {
    // 2. 防衝突機制
    $check_sql = "SELECT COUNT(*) FROM bookings 
                  WHERE resource_id = :resource_id 
                  AND status NOT IN ('rejected', 'cancelled')
                  AND start_time < :end_time 
                  AND end_time > :start_time";
                  
    $stmt = $pdo->prepare($check_sql);
    $stmt->execute([
        ':resource_id' => $resource_id,
        ':end_time' => $end_time,
        ':start_time' => $start_time
    ]);
    
    if ($stmt->fetchColumn() > 0) {
        returnWithError("時段衝突：您選擇的時段已被預約或正在審核中，請選擇其他空檔。");
    }

    // 3. 影像存檔與狀態設定
    $applicant_selfie_path = '';
    $applicant_signature_path = '';
    $booking_status = 'awaiting_signature'; // 一般人員預設狀態：待負責人簽核

    if ($is_trusted) {
        // 【核心修正】內部人員：免存檔，並且「直接核准」！
        $applicant_selfie_path = 'TRUSTED_INTERNAL_USER';
        $applicant_signature_path = 'TRUSTED_INTERNAL_USER';
        $booking_status = 'approved'; 
    } else {
        // 一般使用者：執行正常 base64 解碼與存檔
        $selfie_dir = __DIR__ . '/uploads/selfies/';
        $signature_dir = __DIR__ . '/uploads/signatures/';
        if (!is_dir($selfie_dir)) mkdir($selfie_dir, 0777, true);
        if (!is_dir($signature_dir)) mkdir($signature_dir, 0777, true);

        if (strpos($selfie_data, ';base64,') !== false) {
            list($type, $selfie_data) = explode(';', $selfie_data);
            list(, $selfie_data)      = explode(',', $selfie_data);
            $selfie_filename = 'selfie_' . time() . '_' . uniqid() . '.jpg';
            file_put_contents($selfie_dir . $selfie_filename, base64_decode($selfie_data));
            $applicant_selfie_path = 'uploads/selfies/' . $selfie_filename;
        }

        if (strpos($signature_data, ';base64,') !== false) {
            list($type, $signature_data) = explode(';', $signature_data);
            list(, $signature_data)      = explode(',', $signature_data);
            $signature_filename = 'sig_' . time() . '_' . uniqid() . '.png';
            file_put_contents($signature_dir . $signature_filename, base64_decode($signature_data));
            $applicant_signature_path = 'uploads/signatures/' . $signature_filename;
        }
    }

    // 4. 寫入資料庫
    $approval_token = bin2hex(random_bytes(16)); 

    $insert_sql = "INSERT INTO bookings (
                       resource_id, applicant_name, start_time, end_time, purpose, usage_type, status, approval_token, 
                       applicant_signature_path, applicant_selfie_path,
                       phone, district, destination, driver_name, driver_id_number, driver_phone,
                       attendee_count, equipment_reqs
                   ) VALUES (
                       :resource_id, :applicant_name, :start_time, :end_time, :purpose, :usage_type, :status, :approval_token, 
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
        ':status' => $booking_status, // 動態寫入狀態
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

    // 5. 組合前端簽核網址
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
    <title>申請完成 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .success-card { background: #ffffff; padding: 40px 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border: 1px solid #e0e0e0; width: 100%; max-width: 500px; text-align: center; }
        .success-title { color: #198754; font-weight: bold; font-size: 1.5rem; margin-bottom: 20px; }
        .instruction-text { color: #555555; font-size: 0.95rem; margin-bottom: 30px; line-height: 1.6; text-align: left; }
        .link-input-group { margin-bottom: 30px; }
    </style>
</head>
<body>

    <div class="success-card">
        <?php if ($is_trusted): ?>
            <h2 class="success-title">快速借用成功！</h2>
            <div class="instruction-text text-center">
                系統已確認您的內部權限，此筆預約 <strong>已自動核准</strong>，並同步顯示於首頁行事曆。<br><br>
                <span class="text-muted">無需負責人與總執事室審核，您可以隨時至會員中心查看。</span>
            </div>
            <div class="d-grid mt-4">
                <a href="my_bookings.php" class="btn btn-primary fw-bold mb-2">前往會員中心</a>
                <a href="index.php" class="btn btn-outline-secondary fw-bold">返回排程檢視</a>
            </div>
        <?php else: ?>
            <h2 class="success-title">第一階段申請已完成</h2>
            <div class="instruction-text mb-3">
                預約資料已寫入系統。請務必複製下方「專屬簽核連結」，傳送給您的 <strong>大區負責弟兄 / 專項聯絡人</strong>。<br>
                <span class="text-danger fw-bold small">注意：負責人完成電子簽章前，此申請將不會進入總執事室審核。</span>
            </div>

            <div class="input-group mb-4">
                <input type="text" id="approvalLink" class="form-control" value="<?= htmlspecialchars($sign_link) ?>" readonly>
                <button class="btn btn-primary fw-bold" type="button" onclick="copyLink()">複製連結</button>
            </div>

            <div class="p-3 bg-light border rounded mb-4 text-start">
                <label class="fw-bold text-dark mb-2" style="font-size: 1.05rem;">申請人即為負責人 (本人送件)</label>
                <div class="text-muted small mb-3">若您本身具備大區負責或專項聯絡人身分，可略過轉傳簽核步驟，直接將表單送交總執事室審核。</div>
                <form action="self_approve.php" method="POST" class="m-0">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($approval_token) ?>">
                    <button type="submit" class="btn btn-outline-success fw-bold w-100" onclick="return confirm('確認您具備負責人身分，並直接將此單送交審核？');">確認身分並送出審核</button>
                </form>
            </div>

            <div class="d-grid">
                <a href="index.php" class="btn btn-outline-secondary fw-bold">返回排程檢視</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$is_trusted): ?>
    <script>
        function copyLink() {
            var copyText = document.getElementById("approvalLink");
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(copyText.value).then(successFeedback);
            } else {
                try { document.execCommand('copy'); successFeedback(); } 
                catch (err) { alert("複製失敗，請手動選取文字進行複製。"); }
            }
            function successFeedback() {
                var btn = document.querySelector('.btn-primary');
                btn.innerText = '已複製';
                btn.classList.replace('btn-primary', 'btn-success');
                setTimeout(() => { btn.innerText = '複製連結'; btn.classList.replace('btn-success', 'btn-primary'); }, 2000);
            }
        }
    </script>
    <?php endif; ?>
</body>
</html>
<?php
} catch (PDOException $e) {
    returnWithError("資料庫寫入失敗：" . $e->getMessage());
}
?>