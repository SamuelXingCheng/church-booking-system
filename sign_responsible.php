<?php
// sign_responsible.php
require_once 'includes/db.php';

$token = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_STRING);

if (!$token) {
    die("系統錯誤：無效的簽核連結。");
}

try {
    // 透過 Token 尋找狀態為 'awaiting_signature' 的申請單
    $sql = "SELECT b.*, r.name AS resource_name, r.type AS resource_type 
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            WHERE b.approval_token = :token AND b.status = 'awaiting_signature'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':token' => $token]);
    $booking = $stmt->fetch();

    if (!$booking) {
        die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
                <h2 style='color:#dc3545;'>無效的連結或已完成簽核</h2>
                <p>此申請單不存在，或者負責人已經完成簽核程序。</p>
             </div>");
    }
} catch (PDOException $e) {
    die("系統錯誤：無法讀取資料庫。");
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>負責人簽核作業 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <style>
        body { background-color: #f4f6f9; color: #333333; font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-card { background: #ffffff; padding: 40px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: 1px solid #e0e0e0; max-width: 800px; margin: 0 auto; }
        .sys-header { border-bottom: 2px solid #0056b3; padding-bottom: 15px; margin-bottom: 30px; }
        .sys-title { color: #0056b3; font-weight: bold; margin: 0; font-size: 1.5rem; }
        .info-table th { background-color: #f8f9fa; width: 25%; color: #495057; }
        
        /* 新增：相機區塊樣式 */
        .camera-container { background: #e9ecef; border: 1px solid #ced4da; border-radius: 4px; padding: 15px; text-align: center; }
        #camera-stream, #photo-preview { width: 100%; max-width: 400px; height: auto; border: 1px solid #adb5bd; background-color: #000; }
        #photo-preview { display: none; }
        
        .signature-container { border: 1px solid #ced4da; border-radius: 4px; background-color: #ffffff; }
        canvas#signature-pad { width: 100%; height: 250px; cursor: crosshair; }
    </style>
</head>
<body>

<div class="container">
    <div class="sys-card">
        <div class="sys-header">
            <h2 class="sys-title">大區負責 / 專項聯絡人 簽核作業</h2>
            <p class="text-muted mt-2 mb-0">請核對以下借用資訊，並完成身份核實與電子簽核。</p>
        </div>

        <table class="table table-bordered info-table mb-4">
            <tbody>
                <tr>
                    <th>申請人</th>
                    <td><?= htmlspecialchars($booking['applicant_name']) ?> (<?= htmlspecialchars($booking['phone']) ?>)</td>
                </tr>
                <tr>
                    <th>所屬大區/小區</th>
                    <td><?= htmlspecialchars($booking['district']) ?></td>
                </tr>
                <tr>
                    <th>借用項目</th>
                    <td>
                        <strong class="text-primary"><?= htmlspecialchars($booking['resource_name']) ?></strong>
                        <span class="badge bg-secondary ms-2"><?= $booking['usage_type'] == 'personal' ? '個人借用' : '教會公務' ?></span>
                    </td>
                </tr>
                <tr>
                    <th>借用時間</th>
                    <td>
                        起：<?= $booking['start_time'] ?><br>
                        迄：<?= $booking['end_time'] ?>
                    </td>
                </tr>
                <tr>
                    <th>使用事由</th>
                    <td><?= nl2br(htmlspecialchars($booking['purpose'])) ?></td>
                </tr>
                
                <?php if ($booking['resource_type'] == 'vehicle'): ?>
                <tr>
                    <th>駕駛人資訊</th>
                    <td>
                        姓名：<?= htmlspecialchars($booking['driver_name']) ?><br>
                        電話：<?= htmlspecialchars($booking['driver_phone']) ?><br>
                        目的地：<?= htmlspecialchars($booking['destination']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                
                <?php if ($booking['resource_type'] == 'venue' && !empty($booking['equipment_reqs'])): ?>
                <tr>
                    <th>設備需求</th>
                    <td><?= htmlspecialchars($booking['equipment_reqs']) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <form id="signForm" action="process_sign_responsible.php" method="POST">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            
            <div class="mb-4">
                <label class="form-label fw-bold">負責人姓名 <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="responsible_name" required placeholder="請輸入您的全名">
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">負責人身份核實 (影像擷取) <span class="text-danger">*</span></label>
                <div class="camera-container">
                    <div class="mb-3">
                        <video id="camera-stream" autoplay playsinline></video>
                        <img id="photo-preview" src="" alt="影像預覽">
                    </div>
                    <div>
                        <button type="button" id="snap-btn" class="btn btn-primary btn-sm">擷取影像</button>
                        <button type="button" id="retake-btn" class="btn btn-warning btn-sm" style="display:none;">重新擷取</button>
                    </div>
                    <div class="mt-2 text-muted" style="font-size: 0.85rem;">
                        系統提示：請授權瀏覽器存取相機設備，並進行臉部影像擷取以完成身份核實程序。
                    </div>
                    <input type="hidden" id="responsible_selfie_data" name="responsible_selfie_data" required>
                </div>
            </div>

            <div class="mb-2">
                <label class="form-label fw-bold">負責人電子簽名 <span class="text-danger">*</span></label>
                <div class="signature-container">
                    <canvas id="signature-pad"></canvas>
                </div>
            </div>
            
            <div class="text-end mb-4">
                <button type="button" id="clear-signature" class="btn btn-outline-danger btn-sm">清除重簽</button>
            </div>
            
            <input type="hidden" id="responsible_signature_data" name="responsible_signature_data" required>

            <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-success btn-lg">確認無誤，核准並送出</button>
            </div>
        </form>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // ==========================================
    // 1. 影像擷取邏輯 (WebRTC)
    // ==========================================
    const video = document.getElementById('camera-stream');
    const photoPreview = document.getElementById('photo-preview');
    const snapBtn = document.getElementById('snap-btn');
    const retakeBtn = document.getElementById('retake-btn');
    const selfieDataInput = document.getElementById('responsible_selfie_data');
    
    const captureCanvas = document.createElement('canvas');
    const ctxCapture = captureCanvas.getContext('2d');

    async function startCamera() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
            video.srcObject = stream;
        } catch (err) {
            console.error("相機存取遭拒: ", err);
            alert("系統警告：無法存取相機設備。請確認已授予權限，且處於 HTTPS 安全連線環境中。");
        }
    }
    
    startCamera();

    snapBtn.addEventListener('click', function() {
        captureCanvas.width = video.videoWidth;
        captureCanvas.height = video.videoHeight;
        ctxCapture.drawImage(video, 0, 0, captureCanvas.width, captureCanvas.height);
        
        const dataURL = captureCanvas.toDataURL('image/jpeg', 0.8);
        
        photoPreview.src = dataURL;
        photoPreview.style.display = 'inline-block';
        video.style.display = 'none';
        
        snapBtn.style.display = 'none';
        retakeBtn.style.display = 'inline-block';
        
        selfieDataInput.value = dataURL;
    });

    retakeBtn.addEventListener('click', function() {
        photoPreview.style.display = 'none';
        video.style.display = 'inline-block';
        snapBtn.style.display = 'inline-block';
        retakeBtn.style.display = 'none';
        selfieDataInput.value = ''; 
    });


    // ==========================================
    // 2. 電子簽核邏輯 (Signature Pad)
    // ==========================================
    const canvas = document.getElementById('signature-pad');
    const signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgba(255, 255, 255, 0)', penColor: '#000000' });

    function resizeCanvas() {
        const ratio =  Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
        signaturePad.clear(); 
    }
    window.addEventListener("resize", resizeCanvas);
    resizeCanvas(); 

    document.getElementById('clear-signature').addEventListener('click', function () {
        signaturePad.clear();
    });


    // ==========================================
    // 3. 表單送出前驗證
    // ==========================================
    document.getElementById('signForm').addEventListener('submit', function(e) {
        if (!selfieDataInput.value) {
            e.preventDefault();
            alert('操作未完成：請先執行【擷取影像】以完成身份核實程序。');
            return;
        }
        
        if (signaturePad.isEmpty()) {
            e.preventDefault();
            alert('操作未完成：請於簽核區塊完成簽名程序。');
            return;
        }
        document.getElementById('responsible_signature_data').value = signaturePad.toDataURL('image/png');
    });
});
</script>
</body>
</html>