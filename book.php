<?php
// book.php
session_start();
require_once 'includes/db.php';

// 【新增】即時向資料庫同步最新的權限狀態
if (isset($_SESSION['user_phone'])) {
    $check_trust_stmt = $pdo->prepare("SELECT is_trusted FROM members WHERE phone = ?");
    $check_trust_stmt->execute([$_SESSION['user_phone']]);
    $current_user = $check_trust_stmt->fetch();
    if ($current_user) {
        $_SESSION['is_trusted'] = (bool)$current_user['is_trusted'];
    }
}

try {
    $stmt = $pdo->query("SELECT id, name, type, capacity FROM resources WHERE is_active = 1 ORDER BY type DESC, name ASC");
    $resources = $stmt->fetchAll();
} catch (PDOException $e) {
    die("系統錯誤：無法取得資源列表，請聯絡管理員。");
}

// 判斷是否為已開通權限的內部人員
$is_trusted = $_SESSION['is_trusted'] ?? false;

// ==========================================
// 處理驗證失敗退回的資料 或 一鍵帶入 (Clone) 的資料
// ==========================================
$form_data = $_SESSION['form_data'] ?? [];
$error_msg = $_SESSION['booking_error'] ?? '';
// 讀取完畢後立刻清除，避免下次進來還殘留
unset($_SESSION['form_data'], $_SESSION['booking_error']);

$clone = [];
if (empty($form_data) && isset($_GET['clone_id']) && isset($_SESSION['user_phone'])) {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND phone = ?");
    $stmt->execute([$_GET['clone_id'], $_SESSION['user_phone']]);
    $clone = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

// 優先級：驗證失敗退回的資料 > Clone 舊單 > Session 會員資料 > 空值
$def_name     = $form_data['applicant_name'] ?? $clone['applicant_name'] ?? $_SESSION['user_name'] ?? '';
$def_phone    = $form_data['phone'] ?? $clone['phone'] ?? $_SESSION['user_phone'] ?? '';
$def_district = $form_data['district'] ?? $clone['district'] ?? $_SESSION['user_district'] ?? '';
$def_purpose  = $form_data['purpose'] ?? $clone['purpose'] ?? '';
$def_dest     = $form_data['destination'] ?? $clone['destination'] ?? '';
$def_driver   = $form_data['driver_name'] ?? $clone['driver_name'] ?? '';
$def_driver_id = $form_data['driver_id_number'] ?? $clone['driver_id_number'] ?? '';
$def_driver_phone = $form_data['driver_phone'] ?? $clone['driver_phone'] ?? '';
$def_attendee = $form_data['attendee_count'] ?? $clone['attendee_count'] ?? '';
$def_res_id   = $form_data['resource_id'] ?? $clone['resource_id'] ?? '';
$def_usage    = $form_data['usage_type'] ?? $clone['usage_type'] ?? 'official';
$def_equipment_personnel = $form_data['equipment_personnel'] ?? ''; 
$def_start_time = $form_data['start_time'] ?? '';
$def_end_time   = $form_data['end_time'] ?? '';

// 處理設備複選框
$def_equipment = $form_data['equipment'] ?? [];
if (empty($def_equipment) && !empty($clone['equipment_reqs'])) {
    if (strpos($clone['equipment_reqs'], '麥克風') !== false) $def_equipment[] = '麥克風';
    if (strpos($clone['equipment_reqs'], '投影設備') !== false) $def_equipment[] = '投影設備';
    if (strpos($clone['equipment_reqs'], '錄音/錄影') !== false) $def_equipment[] = '錄音/錄影';
    if (strpos($clone['equipment_reqs'], '福音背心') !== false) $def_equipment[] = '福音背心';
    if (strpos($clone['equipment_reqs'], '餅杯用具') !== false) $def_equipment[] = '餅杯用具';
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
        .action-btns { display: flex; gap: 8px; }

        .section-title { color: #0056b3; font-weight: bold; font-size: 1.1rem; margin-top: 35px; margin-bottom: 20px; border-left: 4px solid #0056b3; padding-left: 12px; background-color: #f8f9fa; padding-top: 8px; padding-bottom: 8px; }
        .form-label { font-weight: 600; color: #495057; }
        .btn-primary { background-color: #0056b3; border-color: #004a99; }
        .btn-primary:hover { background-color: #004a99; border-color: #003d82; }
        .camera-container { background: #e9ecef; border: 1px solid #ced4da; border-radius: 4px; padding: 15px; text-align: center; }
        #camera-stream, #photo-preview { width: 100%; max-width: 400px; height: auto; border: 1px solid #adb5bd; background-color: #000; }
        #photo-preview { display: none; }
        
        .dynamic-section { display: none; padding: 15px; background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 5px; margin-top: 15px; }

        /* ========================================== */
        /* 手機版專屬排版 (寬度小於 768px 生效) */
        /* ========================================== */
        @media (max-width: 768px) {
            .sys-card { padding: 20px; }
            
            /* 強制讓標題與按鈕區塊垂直排列 */
            .sys-header {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .sys-title {
                text-align: left;
                font-size: 1.6rem;
            }

            /* 強制按鈕疊成一直行，並設定全寬 */
            .action-btns {
                flex-direction: column;
                width: 100%;
            }
            
            .action-btns > a {
                width: 100%;
                text-align: center;
                padding: 10px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="sys-card">
        <div class="sys-header">
            <h2 class="sys-title">新增預約申請</h2>
            <div class="action-btns">
                <?php if(isset($_SESSION['user_logged_in'])): ?>
                    <a href="my_bookings.php" class="btn btn-outline-primary fw-bold">會員中心</a>
                <?php else: ?>
                    <a href="user_login.php" class="btn btn-outline-primary fw-bold">常客登入</a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-outline-secondary fw-bold">返回排程檢視</a>
            </div>
        </div>

        <?php if($error_msg): ?>
            <div class="alert alert-danger py-3 mb-4 text-center border-danger">
                <h5 class="fw-bold mb-2">預約失敗：<?= htmlspecialchars($error_msg) ?></h5>
                <small class="text-dark">系統已保留您填寫的文字資料。請修改錯誤欄位後，<?php echo $is_trusted ? '再次送出申請' : '<strong>重新進行影像擷取與電子簽名</strong>'; ?>即可。</small>
            </div>
        <?php elseif(!empty($clone)): ?>
            <div class="alert alert-success py-2 fw-bold mb-4">系統已自動帶入歷史借用資料，請重新設定時間並提交。</div>
        <?php endif; ?>

        <form id="bookingForm" action="process_book.php" method="POST">
            
            <div class="section-title">01. 基本借用資訊</div>
            <div class="row g-4">
                <div class="col-md-12">
                    <label class="form-label">借用項目 <span class="text-danger">*</span></label>
                    <select class="form-select" name="resource_id" id="resource_id" required>
                        <option value="" data-type="">請選擇借用項目...</option>
                        <?php foreach ($resources as $res): ?>
                            <option value="<?= $res['id'] ?>" data-type="<?= $res['type'] ?>" <?= ($res['id'] == $def_res_id) ? 'selected' : '' ?>>
                                <?= $res['type'] == 'venue' ? '【場地】' : '【車輛】' ?> 
                                <?= htmlspecialchars($res['name']) ?> 
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label">申請人姓名 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="applicant_name" value="<?= htmlspecialchars($def_name) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">聯絡電話 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($def_phone) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">所屬大區/小區 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="district" value="<?= htmlspecialchars($def_district) ?>" required placeholder="例如：一大區 復興小區">
                </div>

                <div class="col-md-6">
                    <label class="form-label">開始時間 <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control" name="start_time" value="<?= htmlspecialchars($def_start_time) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">結束時間 <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control" name="end_time" value="<?= htmlspecialchars($def_end_time) ?>" required>
                </div>

                <div class="col-12 mt-3 mb-2">
                    <div class="form-check form-switch p-3 bg-light border rounded">
                        <input class="form-check-input ms-1" type="checkbox" id="is_recurring" name="is_recurring" value="1" style="transform: scale(1.3);">
                        <label class="form-check-label fw-bold text-primary ms-3" for="is_recurring">啟用循環預約 (固定時段)</label>
                        
                        <div id="recurrence-section" class="mt-3" style="display: none;">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark mb-1">循環頻率 <span class="text-danger">*</span></label>
                                    <select class="form-select" name="recurrence_type" id="recurrence_type">
                                        <option value="weekly">每週循環 (與首日同星期)</option>
                                        <option value="monthly_1st">每月第一週 (與首日同星期)</option>
                                        <option value="monthly_2nd">每月第二週 (與首日同星期)</option>
                                        <option value="monthly_3rd">每月第三週 (與首日同星期)</option>
                                        <option value="monthly_4th">每月第四週 (與首日同星期)</option>
                                        <option value="monthly_last">每月最後一週 (與首日同星期)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark mb-1">循環結束日期 <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="recurrence_end_date" id="recurrence_end_date">
                                </div>
                            </div>
                            <div class="form-text mt-2 text-muted">
                                系統將以您的「首筆開始時間」為基準，自動推算未來的預約，直到結束日期為止。<br>
                                (為保障資源公平性，每週循環至多推算 26 次，每月循環至多推算 12 次)
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">使用事由 / 活動名稱 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="purpose" value="<?= htmlspecialchars($def_purpose) ?>" required>
                </div>
                <div class="col-md-12 mt-3">
                    <label class="form-label">借用性質 <span class="text-danger">*</span></label>
                    <select class="form-select" name="usage_type" id="usage_type" required>
                        <option value="official" <?= ($def_usage == 'official') ? 'selected' : '' ?>>教會公務借用 (免奉獻款)</option>
                        <option value="personal" <?= ($def_usage == 'personal') ? 'selected' : '' ?>>個人借用 (依規定收取奉獻款)</option>
                    </select>
                </div>
            </div>

            <div id="vehicle-section" class="dynamic-section">
                <h5 class="mb-3" style="color: #2c3e50; font-weight: bold;">車輛借用明細</h5>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">目的地 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="destination" value="<?= htmlspecialchars($def_dest) ?>" placeholder="例如：相調中心">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">駕駛人姓名 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="driver_name" value="<?= htmlspecialchars($def_driver) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">駕駛人身份證字號 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="driver_id_number" value="<?= htmlspecialchars($def_driver_id) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">駕駛人聯絡電話 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dynamic-input-vehicle" name="driver_phone" value="<?= htmlspecialchars($def_driver_phone) ?>">
                    </div>
                </div>
            </div>

            <div id="venue-section" class="dynamic-section">
                <h5 class="mb-3" style="color: #2c3e50; font-weight: bold;">場地借用明細</h5>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">預計人數</label>
                        <input type="text" class="form-control" name="attendee_count" value="<?= htmlspecialchars($def_attendee) ?>" placeholder="例如：弟兄20人、姊妹30人">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">使用設備需求 (可複選)</label>
                        <div class="d-flex flex-wrap gap-3 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="麥克風" id="eq1" <?= in_array('麥克風', $def_equipment) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="eq1">麥克風 (有線/無線)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="投影設備" id="eq2" <?= in_array('投影設備', $def_equipment) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="eq2">投影設備及銀幕</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="錄音/錄影" id="eq3" <?= in_array('錄音/錄影', $def_equipment) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="eq3">錄音 / 錄影</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="福音背心" id="eq4" <?= in_array('福音背心', $def_equipment) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="eq4">福音背心</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="equipment[]" value="餅杯用具" id="eq5" <?= in_array('餅杯用具', $def_equipment) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="eq5">餅杯用具</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-12 mt-3">
                        <label class="form-label">專項人員聯絡資訊 (若需操作電器或機械停車位)</label>
                        <input type="text" class="form-control" name="equipment_personnel" value="<?= htmlspecialchars($def_equipment_personnel) ?>" placeholder="姓名與電話">
                    </div>
                </div>
            </div>

            <?php if (!$is_trusted): ?>
            <div class="section-title">02. 身份核實 (影像擷取) <span class="text-danger">*</span></div>
            <div class="camera-container">
                <div class="mb-3">
                    <video id="camera-stream" autoplay playsinline></video>
                    <img id="photo-preview" src="" alt="影像預覽">
                </div>
                <div>
                    <button type="button" id="snap-btn" class="btn btn-primary btn-sm fw-bold">擷取影像</button>
                    <button type="button" id="retake-btn" class="btn btn-warning btn-sm fw-bold" style="display:none;">重新擷取</button>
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
                            <button type="button" id="clear-signature" class="btn btn-outline-danger px-4 fw-bold">清除重簽</button>
                            <button type="button" id="save-signature" class="btn btn-primary px-4 fw-bold">確認簽名</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <input type="hidden" id="selfie_data" name="selfie_data" value="TRUSTED">
            <input type="hidden" id="signature_data" name="signature_data" value="TRUSTED">
            
            <div class="alert alert-secondary py-3 mt-4 fw-bold text-center border shadow-sm">
                系統提示：您具備內部核可人員權限，已為您自動省略身份核實與簽名流程。
            </div>
            <?php endif; ?>

            <hr class="my-4">

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg" style="font-weight: bold; letter-spacing: 1px;">建立申請單並獲取負責人簽核連結</button>
            </div>

        </form>
    </div>
</div>

<div class="modal fade" id="rulesModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-primary" id="rulesModalTitle">系統提示：借用規範</h5>
            </div>
            <div class="modal-body bg-white">
                <div id="rulesModalContent" style="white-space: pre-wrap; font-size: 0.95rem; line-height: 1.6; color: #333333;"></div>
            </div>
            <div class="modal-footer bg-light justify-content-between">
                <button type="button" class="btn btn-outline-secondary fw-bold" id="downloadRulesBtn">下載規範留存</button>
                <button type="button" class="btn btn-primary px-4 fw-bold" data-bs-dismiss="modal">我已詳細閱讀並同意遵守</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    const isRecurringCheckbox = document.getElementById('is_recurring');
    const recurrenceSection = document.getElementById('recurrence-section');
    const recurrenceEndDateInput = document.getElementById('recurrence_end_date');

    if (isRecurringCheckbox) {
        isRecurringCheckbox.addEventListener('change', function() {
            if (this.checked) {
                recurrenceSection.style.display = 'block';
                recurrenceEndDateInput.setAttribute('required', 'required');
            } else {
                recurrenceSection.style.display = 'none';
                recurrenceEndDateInput.removeAttribute('required');
            }
        });
    }

    const resourceSelect = document.getElementById('resource_id');
    const usageTypeSelect = document.getElementById('usage_type');
    const vehicleSection = document.getElementById('vehicle-section');
    const venueSection = document.getElementById('venue-section');
    const vehicleInputs = document.querySelectorAll('.dynamic-input-vehicle');

    const rulesModalEl = document.getElementById('rulesModal');
    const rulesModal = new bootstrap.Modal(rulesModalEl);
    const rulesModalTitle = document.getElementById('rulesModalTitle');
    const rulesModalContent = document.getElementById('rulesModalContent');
    const downloadRulesBtn = document.getElementById('downloadRulesBtn');
    
    let currentRuleText = '';
    let currentRuleTitle = '';
    let hasAgreedVehicle = false;
    let hasAgreedVenue = false;

    const vehicleRules = `<strong>【台中市召會 公務車使用規範】</strong>

<strong>一、 申請規定與駕駛資格</strong>
1. 申請時程：請於用車日 <strong>3 天前</strong>（不含休假日）提出申請，並載明申請人、駕駛者、用途及目的地等資料。申請單需有區負責或專項負責弟兄簽名具保。
2. 駕駛限制：為顧及行車及行人安全，<strong>絕對禁止學生駕駛汽車</strong>，請服事者務必配合。
3. 駕駛資格：駕駛人須有合格駕照，新手駕駛需有老練弟兄陪同。
4. 安全規範：為維護行車安全，請繫安全帶，嚴禁超載。<strong>嚴禁酒駕</strong>（違者永久禁止駕駛福音車）。

<strong>二、 車輛點交與歸還</strong>
1. 行前檢查：使用車輛前請先檢查有無異樣，不要勉強使用。發現有異常者請速向總執事室回報處理；使用中有任何異常狀況亦同。
2. 歸還標準：車輛交回前<strong>需加滿油</strong>，車輛內、外部要整理乾淨，經總執事室總務確認再交車。

<strong>三、 事故處理與費用責任</strong>
1. 費用結算：車輛行駛高速公路 ETC 費用，按實際繳費。因召會聚會接送服事、接待來訪聖徒需用，或因公務派車，經總執事室認定得免計費。
2. 事故與違規責任：請依規定駕駛，若有車損、違規或超速罰款及一切災損，由<strong>申請人及駕駛人擔負全部責任</strong>。
3. 交通事故通報順序：(1)報警處理 (2)通報總執事室總務 (3)勿私下和解。`;

    const venueRules = `<strong>【台中市召會 場地借用規範】</strong>

<strong>一、 借用資格與申請時程</strong>
1. 用途限制：會場使用僅限於聖徒聚會，包含特會、訓練、相調及結婚聚會等相關事宜。
2. 申請期限：所有場地借用必須提前提出登記。本地召會須於 <strong>2 週前</strong>提出；外地召會須於 <strong>1 個月前</strong>提出。

<strong>二、 現場服事與設施管理</strong>
1. 人員安排：借用單位須自行安排相關服事人員，包含：電器音響、空調、交通管制、機械車位操作及招待人員。
2. 設備復原：會後必須確實巡視，並確認照明、空調、水電等所有設施皆已關閉。
3. 場地陳設：會場內之桌椅等傢俱陳設，若需移動，必須先徵得「總執事室」同意；且務必於聚會結束前將場地<strong>恢復原狀</strong>。

<strong>三、 會場水電奉獻款計算標準</strong> 
(每單位時段：上午08:30-12:30 / 下午12:30-17:30 / 晚上18:00-21:30)

1. 復興大樓：
   - 2樓 (15,000元)：包括電梯、停車場、空調、燈光、音響
   - 5樓 (7,000元)：包括電梯、停車場、空調、燈光、音響
   - 6樓 (2,000元)：廚房、餐廳、燈光、空調、瓦斯
   - 5+6樓 (8,000元)：電梯、停車場、空調、燈光、音響、廚房、餐廳
   - 5樓 120~200人 (20元/人)：專項及半時間訓練追求使用

* 專案折扣：作為召會訓練或特會只收75%、現職/離退全時間服事者結婚聚會只酌收50%。`;

    function updateFormDisplay() {
        if (!resourceSelect.value) return; 
        
        const selectedOption = resourceSelect.options[resourceSelect.selectedIndex];
        const resourceType = selectedOption.getAttribute('data-type');
        
        if (resourceType === 'vehicle' && !hasAgreedVehicle) {
            currentRuleTitle = '公務車使用規範';
            currentRuleText = vehicleRules;
            rulesModalTitle.innerText = '系統提示：' + currentRuleTitle;
            rulesModalContent.innerHTML = currentRuleText;
            rulesModal.show();
            hasAgreedVehicle = true; 
        } else if (resourceType === 'venue' && !hasAgreedVenue) {
            currentRuleTitle = '場地借用規範';
            currentRuleText = venueRules;
            rulesModalTitle.innerText = '系統提示：' + currentRuleTitle;
            rulesModalContent.innerHTML = currentRuleText;
            rulesModal.show();
            hasAgreedVenue = true; 
        }

        vehicleSection.style.display = 'none';
        venueSection.style.display = 'none';
        vehicleInputs.forEach(input => input.removeAttribute('required'));

        if (resourceType === 'vehicle') {
            vehicleSection.style.display = 'block';
            vehicleInputs.forEach(input => input.setAttribute('required', 'required'));
        } else if (resourceType === 'venue') {
            venueSection.style.display = 'block';
        }
    }

    resourceSelect.addEventListener('change', updateFormDisplay);
    if (usageTypeSelect) {
        usageTypeSelect.addEventListener('change', updateFormDisplay);
    }

    if (resourceSelect.value) {
        hasAgreedVehicle = true;
        hasAgreedVenue = true;
        updateFormDisplay();
    }

    downloadRulesBtn.addEventListener('click', function() {
        const plainText = currentRuleText.replace(/<[^>]*>?/gm, '');
        const blob = new Blob([plainText], { type: 'text/plain;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = currentRuleTitle + '.txt';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(link.href);
    });

    <?php if (!$is_trusted): ?>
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

    const canvas = document.getElementById('signature-pad');
    const signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgba(255, 255, 255, 0)', penColor: '#000000' });
    const signatureModalEl = document.getElementById('signatureModal');
    const signatureModal = new bootstrap.Modal(signatureModalEl);

    signatureModalEl.addEventListener('shown.bs.modal', function () {
        resizeCanvas();
    });

    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
        signaturePad.clear(); 
    }

    document.getElementById('clear-signature').addEventListener('click', function () {
        signaturePad.clear();
    });

    document.getElementById('save-signature').addEventListener('click', function () {
        if (signaturePad.isEmpty()) {
            alert('系統提示：請於空白處完成簽名。');
            return;
        }
        const dataURL = signaturePad.toDataURL('image/png');
        document.getElementById('signature_data').value = dataURL;
        
        document.getElementById('signature-preview').src = dataURL;
        document.getElementById('signature-preview').style.display = 'block';
        document.getElementById('signature-placeholder').style.display = 'none';
        
        signatureModal.hide();
    });
    <?php endif; ?>

    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        const selfieValue = document.getElementById('selfie_data').value;
        const signatureValue = document.getElementById('signature_data').value;
        
        if (selfieValue !== 'TRUSTED' && !selfieValue) { 
            e.preventDefault(); 
            alert('操作未完成：請先執行【擷取影像】以完成身份核實程序。'); 
            return; 
        }
        
        if (signatureValue !== 'TRUSTED' && !signatureValue) { 
            e.preventDefault(); 
            alert('操作未完成：請點擊簽名區塊並完成電子簽名程序。'); 
            return; 
        }
    });

});
</script>
</body>
</html>