<?php
// print_form.php
session_start();

// 系統登入驗證鎖
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("系統錯誤：未經授權的存取。");
}

require_once 'includes/db.php';

$booking_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    die("系統錯誤：缺少申請單編號。");
}

try {
    $sql = "SELECT b.*, r.name AS resource_name, r.type AS resource_type 
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            WHERE b.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $booking_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        die("系統錯誤：找不到此申請單。");
    }
} catch (PDOException $e) {
    die("系統錯誤：資料庫讀取失敗。");
}

// 格式化時間，方便填入表格
$start_time = strtotime($booking['start_time']);
$end_time = strtotime($booking['end_time']);
$date_start = date('Y 年 m 月 d 日 H 時 i 分', $start_time);
$date_end = date('Y 年 m 月 d 日 H 時 i 分', $end_time);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>列印申請單 #<?= $booking['id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* 螢幕顯示時的背景與頁面陰影 */
        body { background-color: #525659; font-family: "標楷體", "DFKai-sb", "微軟正黑體", serif; color: #000; }
        .page-container { 
            background: #fff; 
            width: 210mm; 
            min-height: 297mm; 
            margin: 20px auto; 
            padding: 15mm 20mm; 
            box-shadow: 0 0 10px rgba(0,0,0,0.5); 
        }
        
        /* 頂部排版 (保證標題絕對置中，且能容納兩張照片) */
        .header-row { display: flex; align-items: flex-start; margin-bottom: 25px; }
        .header-spacer { width: 220px; } /* 左側隱藏佔位符，平衡右側照片寬度 */
        .form-title-wrapper { flex-grow: 1; text-align: center; }
        .form-title { font-size: 24px; font-weight: bold; letter-spacing: 2px; margin: 0; padding-top: 25px; }
        
        .selfies-wrapper { width: 220px; display: flex; justify-content: flex-end; gap: 10px; }
        .selfie-box { width: 100px; text-align: center; border: 1px solid #999; padding: 5px; background: #fff; }
        .selfie-img { max-width: 100%; height: 75px; object-fit: cover; display: block; margin: 0 auto; }
        .selfie-label { font-size: 11px; margin-top: 4px; color: #555; letter-spacing: 1px; }
        
        /* 表格樣式 */
        table.form-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 15px; }
        table.form-table th, table.form-table td { border: 1px solid #000; padding: 10px; vertical-align: middle; }
        table.form-table th { text-align: center; background-color: #f9f9f9; width: 18%; }
        
        /* 簽名與填寫欄位排版 */
        .signature-row { display: flex; justify-content: space-between; margin-top: 30px; padding: 0 10px; font-size: 16px; }
        .signature-block { display: flex; align-items: flex-end; border-bottom: 1px solid #000; padding-bottom: 5px; min-height: 45px; }
        .signature-label { white-space: nowrap; margin-right: 10px; line-height: 1.4; }
        .signature-value { flex-grow: 1; display: flex; justify-content: center; align-items: flex-end; }
        .sig-img { max-height: 45px; mix-blend-mode: multiply; object-fit: contain; }

        /* 列印模式下的專屬設定 */
        @media print {
            body { background: none; margin: 0; }
            .page-container { margin: 0; padding: 10mm; box-shadow: none; width: 100%; min-height: auto; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="text-center py-3 bg-dark no-print sticky-top">
        <button onclick="window.print()" class="btn btn-light btn-lg fw-bold px-5">列印實體申請單</button>
        <button onclick="window.close()" class="btn btn-outline-light ms-3">關閉視窗</button>
    </div>

    <div class="page-container">
        
        <div class="header-row">
            <div class="header-spacer"></div>
            <div class="form-title-wrapper">
                <div class="form-title">
                    <?php if ($booking['resource_type'] == 'vehicle'): ?>
                        台中市召會公務車使用申請表
                    <?php else: ?>
                        台中市召會復興大樓各樓層場地使用登記表
                    <?php endif; ?>
                </div>
            </div>
            <div class="selfies-wrapper">
                <div class="selfie-box">
                    <img src="<?= htmlspecialchars($booking['applicant_selfie_path']) ?>" class="selfie-img">
                    <div class="selfie-label">申請人影像</div>
                </div>
                <?php if (!empty($booking['responsible_selfie_path'])): ?>
                <div class="selfie-box">
                    <img src="<?= htmlspecialchars($booking['responsible_selfie_path']) ?>" class="selfie-img">
                    <div class="selfie-label">主管影像</div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($booking['resource_type'] == 'vehicle'): ?>
            <table class="form-table">
                <tr>
                    <th>申請人</th>
                    <td colspan="2"><?= htmlspecialchars($booking['applicant_name']) ?> (<?= htmlspecialchars($booking['district']) ?>)</td>
                    <th>電話</th>
                    <td><?= htmlspecialchars($booking['phone']) ?></td>
                </tr>
                <tr>
                    <th>申請車輛</th>
                    <td colspan="2">
                        <?= htmlspecialchars($booking['resource_name']) ?> 
                        <?= $booking['usage_type'] == 'personal' ? '(個人)' : '(公務)' ?>
                    </td>
                    <th>使用時間</th>
                    <td><?= $date_start ?> 起至<br><?= $date_end ?> 止</td>
                </tr>
                <tr>
                    <th>使用事由</th>
                    <td colspan="2"><?= htmlspecialchars($booking['purpose']) ?></td>
                    <th>目的地</th>
                    <td><?= htmlspecialchars($booking['destination']) ?></td>
                </tr>
                <tr>
                    <th>駕駛人</th>
                    <td colspan="2"><?= htmlspecialchars($booking['driver_name']) ?></td>
                    <th>身份證字號</th>
                    <td><?= htmlspecialchars($booking['driver_id_number']) ?></td>
                </tr>
                <tr>
                    <th>駕駛電話</th>
                    <td colspan="4"><?= htmlspecialchars($booking['driver_phone']) ?></td>
                </tr>
            </table>

            <div class="signature-row mb-5">
                <div class="signature-block" style="width: 32%;">
                    <div class="signature-label">申請人<br>(<?= htmlspecialchars($booking['applicant_name']) ?>)：</div>
                    <div class="signature-value">
                        <img src="<?= htmlspecialchars($booking['applicant_signature_path']) ?>" class="sig-img">
                    </div>
                </div>
                <div class="signature-block" style="width: 38%;">
                    <div class="signature-label">大區負責弟兄/專項聯絡人<br>(<?= htmlspecialchars($booking['responsible_name'] ?: '未填') ?>)：</div>
                    <div class="signature-value">
                        <?php if ($booking['responsible_signature_path']): ?>
                            <img src="<?= htmlspecialchars($booking['responsible_signature_path']) ?>" class="sig-img">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="signature-block" style="width: 25%;">
                    <div class="signature-label">總執事室經辦：</div>
                    <div class="signature-value"></div>
                </div>
            </div>

            <div class="form-title mt-5 pt-4" style="border-top: 1px dashed #000; font-size: 20px;">台中市召會公務車使用繳費及檢查表</div>
            <table class="form-table">
                <tr>
                    <th>實際使用時間</th>
                    <td colspan="4">　　月　　日　　時 起至 　　月　　日　　時 止</td>
                </tr>
                <tr>
                    <th>起程公里數</th>
                    <td></td>
                    <th>終點公里數</th>
                    <td colspan="2"></td>
                </tr>
                <tr>
                    <th>使用公里總數</th>
                    <td></td>
                    <th>合計應繳費用</th>
                    <td colspan="2">$</td>
                </tr>
            </table>
            <div style="margin-top: 10px; font-size: 14px;">
                點交人員：____________________　　　駕駛：____________________　　　交車時間：　　月　　日　　時
            </div>

        <?php else: ?>
            <table class="form-table">
                <tr>
                    <th>使用日期</th>
                    <td colspan="3"><?= $date_start ?> 到<br><?= $date_end ?> 結束</td>
                </tr>
                <tr>
                    <th>活動名稱</th>
                    <td colspan="3"><?= htmlspecialchars($booking['purpose']) ?></td>
                </tr>
                <tr>
                    <th>申請人</th>
                    <td><?= htmlspecialchars($booking['applicant_name']) ?></td>
                    <th>聯絡電話</th>
                    <td><?= htmlspecialchars($booking['phone']) ?></td>
                </tr>
                <tr>
                    <th>主辦召會(大區)</th>
                    <td><?= htmlspecialchars($booking['district']) ?></td>
                    <th>登記日期</th>
                    <td><?= date('Y 年 m 月 d 日', strtotime($booking['created_at'] ?? 'now')) ?></td>
                </tr>
                <tr>
                    <th>預訂使用場地</th>
                    <td colspan="3">☑ <?= htmlspecialchars($booking['resource_name']) ?></td>
                </tr>
                <tr>
                    <th>使用設備需求</th>
                    <td colspan="3"><?= htmlspecialchars($booking['equipment_reqs']) ?: '無特殊設備需求' ?></td>
                </tr>
                <tr>
                    <th>預計人數</th>
                    <td><?= htmlspecialchars($booking['attendee_count']) ?: '未填寫' ?></td>
                    <th>核計費用</th>
                    <td></td>
                </tr>
            </table>

            <div class="signature-row mt-4">
                <div class="signature-block" style="width: 45%;">
                    <div class="signature-label">登記人 (<?= htmlspecialchars($booking['applicant_name']) ?>) 簽名：</div>
                    <div class="signature-value">
                        <img src="<?= htmlspecialchars($booking['applicant_signature_path']) ?>" class="sig-img">
                    </div>
                </div>
                <div class="signature-block" style="width: 45%;">
                    <div class="signature-label">聯絡電話：</div>
                    <div class="signature-value" style="font-size: 18px; letter-spacing: 1px; padding-bottom: 2px;">
                        <?= htmlspecialchars($booking['phone']) ?>
                    </div>
                </div>
            </div>
            
            <div class="signature-row mt-4">
                <div class="signature-block" style="width: 50%;">
                    <div class="signature-label">大區負責弟兄/專項聯絡人<br>(<?= htmlspecialchars($booking['responsible_name'] ?: '未填') ?>) 簽名：</div>
                    <div class="signature-value">
                        <?php if ($booking['responsible_signature_path']): ?>
                            <img src="<?= htmlspecialchars($booking['responsible_signature_path']) ?>" class="sig-img">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="signature-block" style="width: 40%;">
                    <div class="signature-label">會計出納：</div>
                    <div class="signature-value"></div>
                </div>
            </div>
            
            <div style="margin-top: 80px; border-top: 2px solid #000; padding-top: 15px; font-size: 15px; display: flex; justify-content: space-between;">
                <span>總務組經辦簽名：________________________</span>
                <span>(第一聯 警衛室存留)</span>
            </div>

        <?php endif; ?>

    </div>

</body>
</html>