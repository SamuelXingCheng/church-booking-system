<?php
// book.php
require_once 'includes/db.php';

try {
    $stmt = $pdo->query("SELECT id, name, type, capacity FROM resources WHERE is_active = 1 ORDER BY type DESC, name ASC");
    $resources = $stmt->fetchAll();
} catch (PDOException $e) {
    die("系統錯誤：無法取得資源列表，請聯絡管理員。");
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>新增預約申請 - 台中市召會</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <style>
        body { background-color: #f4f6f9; color: #333333; font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; padding-top: 40px; padding-bottom: 60px; }
        .sys-card { background: #ffffff; padding: 40px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: 1px solid #e0e0e0; max-width: 850px; margin: 0 auto; }
        .sys-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #dee2e6; padding-bottom: 15px; margin-bottom: 30px; }
        .sys-title { color: #2c3e50; font-weight: bold; margin: 0; font-size: 1.5rem; }
        .section-title { color: #0056b3; font-weight: bold; font-size: 1.1rem; margin-top: 35px; margin-bottom: 20px; border-left: 4px solid #0056b3; padding-left: 12px; background-color: #f8f9fa; padding-top: 8px; padding-bottom: 8px; }
        .form-label { font-weight: 600; color: #495057; }
        .btn-primary { background-color: #0056b3; border-color: #004a99; }
        .btn-primary:hover { background-color: #004a99; border-color: #003d82; }
        .camera-container { background: #e9ecef; border: 1px solid #ced4da; border-radius: 4px; padding: 15px; text-align: center; }
        #camera-stream, #photo-preview { width: 100%; max-width: 400px; height: auto; border: 1px solid #adb5bd; background-color: #000; }
        #photo-preview { display: none; }
        
        /* 動態欄位隱藏樣式 */
        .dynamic-section { display: none; padding: 15px; background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 5px; margin-top: 15px; }
    </style>
</head>
<body>

<div class="container">
    <div class="sys-card">
        <div class="sys-header">
            <h2 class="sys-title">新增資源預約申請</h2>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">返回排程檢視</a>
        </div>

        <form id="bookingForm" action="process_book.php" method="POST">
            
            <div class="section-title">01. 基本借用資訊</div>
            <div class="row g-4">
                <div class="col-md-12">
                    <label class="form-label">借用項目 <span class="text-danger">*</span></label>
                    <select class="form-select" name="resource_id" id="resource_id" required>
                        <option value="" data-type="">請選擇借用項目...</option>
                        <?php foreach ($resources as $res): ?>
                            <option value="<?= $res['id'] ?>" data-type="<?= $res['type'] ?>">
                                <?= $res['type'] == 'venue' ? '【場地】' : '【車輛】' ?> 
                                <?= htmlspecialchars($res['name']) ?> 
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">申請人姓名 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="applicant_name" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">聯絡電話 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="phone" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">所屬大區/小區 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="district" required placeholder="例如：一大區 復興小區">
                </div>

                <div class="col-md-6">
                    <label class="form-label">開始時間 <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control" name="start_time" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">結束時間 <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control" name="end_time" required>
                </div>
                <div class="col-12">
                    <label class="form-label">使用事由 / 活動名稱 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="purpose" required>
                </div>
                <div class="col-md-12 mt-3">
                    <label class="form-label">借用性質 <span class="text-danger">*</span></label>
                    <select class="form-select" name="usage_type" id="usage_type" required>
                        <option value="official">教會公務借用 (免收費)</option>
                        <option value="personal">個人借用 (依各資源規定收費)</option>
                    </select>
                </div>
            </div>

            <div id="vehicle-section" class="dynamic-section">
                <h5 class="mb-3" style="color: #2c3e50; font-weight: bold;">車輛借用明細</h5>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">目的地 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="destination" placeholder="例如：相調中心">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">駕駛人姓名 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="driver_name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">駕駛人身份證字號 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="driver_id_number">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">駕駛人聯絡電話 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="driver_phone">
                    </div>
                    <div id="truck-fee-notice" class="mt-3" style="display: none; background-color: #fff3cd; border: 1px solid #ffe69c; color: #856404; padding: 12px; border-radius: 4px; font-weight: bold;">
                        【費用提示】貨車個人借用需收取費用：50公里內基本費 500 元；超過 50 公里部分，每公里加收 10 元。
                        <br><span style="font-weight: normal; font-size: 0.9em;">(實際費用將於歸還車輛時，由警衛室依里程表計算並填寫繳費單)</span>
                    </div>
                </div>
            </div>

            <div id="venue-section" class="dynamic-section">
                <h5 class="mb-3" style="color: #2c3e50; font-weight: bold;">場地借用明細</h5>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">預計人數</label>
                        <input type="text" class="form-control" name="attendee_count" placeholder="例如：弟兄20人、姊妹30人">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">使用設備需求 (可複選)</label>
                        <div class="d-flex flex-wrap gap-3 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="麥克風" id="eq1">
                                <label class="form-check-label" for="eq1">麥克風 (有線/無線)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="投影設備" id="eq2">
                                <label class="form-check-label" for="eq2">投影設備及銀幕</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="錄音/錄影" id="eq3">
                                <label class="form-check-label" for="eq3">錄音 / 錄影</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-12 mt-3">
                        <label class="form-label">專項人員聯絡資訊 (若需操作電器或機械停車位)</label>
                        <input type="text" class="form-control" name="equipment_personnel" placeholder="姓名與電話">
                    </div>
                </div>
            </div>

            <div class="section-title">02. 身份核實 (影像擷取) <span class="text-danger">*</span></div>
            <div class="camera-container">
                <div class="mb-3">
                    <video id="camera-stream" autoplay playsinline></video>
                    <img id="photo-preview" src="" alt="影像預覽">
                </div>
                <div>
                    <button type="button" id="snap-btn" class="btn btn-primary btn-sm">擷取影像</button>
                    <button type="button" id="retake-btn" class="btn btn-warning btn-sm" style="display:none;">重新擷取</button>
                </div>
                <input type="hidden" id="selfie_data" name="selfie_data" required>
            </div>

            <div class="section-title">03. 申請人電子簽核 <span class="text-danger">*</span></div>
            
            <div class="mb-4">
                <div id="signature-trigger-area" class="border p-4 text-center rounded bg-light" style="cursor: pointer; border-style: dashed !important; border-width: 2px !important;" data-bs-toggle="modal" data-bs-target="#signatureModal">
                    <span id="signature-placeholder" class="text-muted fw-bold" style="font-size: 1.1rem;">請點擊此處開啟簽名板</span>
                    <img id="signature-preview" src="" alt="簽名預覽" style="display: none; max-height: 120px; margin: 0 auto; mix-blend-mode: multiply;">
                </div>
                <input type="hidden" id="signature_data" name="signature_data" required>
            </div>

            <div class="modal fade" id="signatureModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title fw-bold text-primary">電子簽名作業</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body bg-light p-3">
                            <p class="text-muted small mb-2 text-center">請於下方白色區域內簽名</p>
                            <canvas id="signature-pad" style="width: 100%; height: 300px; background-color: #ffffff; border: 1px solid #ced4da; border-radius: 4px; touch-action: none; cursor: crosshair;"></canvas>
                        </div>
                        <div class="modal-footer justify-content-between bg-light">
                            <button type="button" id="clear-signature" class="btn btn-outline-danger px-4">清除重簽</button>
                            <button type="button" id="save-signature" class="btn btn-primary px-4">確認簽名</button>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg" style="font-weight: bold; letter-spacing: 1px;">建立申請單並獲取負責人簽核連結</button>
            </div>

        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // 0. 動態表單顯示邏輯
    const resourceSelect = document.getElementById('resource_id');
    const usageTypeSelect = document.getElementById('usage_type');
    const vehicleSection = document.getElementById('vehicle-section');
    const venueSection = document.getElementById('venue-section');
    const vehicleInputs = document.querySelectorAll('.dynamic-input-vehicle');
    const truckFeeNotice = document.getElementById('truck-fee-notice');

    function updateFormDisplay() {
        const selectedOption = resourceSelect.options[resourceSelect.selectedIndex];
        const resourceType = selectedOption.getAttribute('data-type');
        const resourceName = selectedOption.text;
        
        const usageType = usageTypeSelect ? usageTypeSelect.value : 'official';

        // 1. 處理車輛與場地專用區塊的切換
        vehicleSection.style.display = 'none';
        venueSection.style.display = 'none';
        vehicleInputs.forEach(input => input.removeAttribute('required'));

        if (resourceType === 'vehicle') {
            vehicleSection.style.display = 'block';
            vehicleInputs.forEach(input => input.setAttribute('required', 'required'));
        } else if (resourceType === 'venue') {
            venueSection.style.display = 'block';
        }

        // 2. 處理貨車收費提示 (必須是貨車 + 個人借用)
        if (truckFeeNotice) {
            if (resourceName.includes('貨車') && usageType === 'personal') {
                truckFeeNotice.style.display = 'block';
            } else {
                truckFeeNotice.style.display = 'none';
            }
        }
    }

    resourceSelect.addEventListener('change', updateFormDisplay);
    if (usageTypeSelect) {
        usageTypeSelect.addEventListener('change', updateFormDisplay);
    }

    // 1. 影像擷取邏輯 (WebRTC)
    const video = document.getElementById('camera-stream');
    const photoPreview = document.getElementById('photo-preview');
    const snapBtn = document.getElementById('snap-btn');
    const retakeBtn = document.getElementById('retake-btn');
    const selfieDataInput = document.getElementById('selfie_data');
    const captureCanvas = document.createElement('canvas');
    const ctxCapture = captureCanvas.getContext('2d');

    async function startCamera() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
            video.srcObject = stream;
        } catch (err) {
            console.error("相機存取遭拒: ", err);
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

    // 2. 電子簽核邏輯 (彈出視窗改良版)
    const canvas = document.getElementById('signature-pad');
    const signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgba(255, 255, 255, 0)', penColor: '#000000' });
    const signatureModalEl = document.getElementById('signatureModal');
    const signatureModal = new bootstrap.Modal(signatureModalEl);

    // 關鍵修正：必須等 Modal 完全顯示後，才計算畫布大小，避免破圖或游標偏移
    signatureModalEl.addEventListener('shown.bs.modal', function () {
        resizeCanvas();
    });

    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
        signaturePad.clear(); // 調整大小後必須清空畫布
    }

    document.getElementById('clear-signature').addEventListener('click', function () {
        signaturePad.clear();
    });

    // 按下確認簽名後的處理動作
    document.getElementById('save-signature').addEventListener('click', function () {
        if (signaturePad.isEmpty()) {
            alert('系統提示：請於空白處完成簽名。');
            return;
        }
        // 擷取圖片並填入隱藏欄位
        const dataURL = signaturePad.toDataURL('image/png');
        document.getElementById('signature_data').value = dataURL;
        
        // 顯示預覽圖、隱藏提示文字
        document.getElementById('signature-preview').src = dataURL;
        document.getElementById('signature-preview').style.display = 'block';
        document.getElementById('signature-placeholder').style.display = 'none';
        
        // 關閉視窗
        signatureModal.hide();
    });

    // 3. 提交前驗證
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        if (!selfieDataInput.value) { e.preventDefault(); alert('操作未完成：請先執行【擷取影像】以完成身份核實程序。'); return; }
        
        // 修改驗證：確認隱藏欄位是否有資料
        if (!document.getElementById('signature_data').value) { 
            e.preventDefault(); 
            alert('操作未完成：請點擊簽名區塊並完成電子簽名程序。'); 
            return; 
        }
    });

});
</script>
</body>
</html>