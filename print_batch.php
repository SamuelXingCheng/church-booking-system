<?php
// print_batch.php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("存取遭拒");
}

require_once 'includes/db.php';

$ids_param = $_GET['ids'] ?? '';
if (empty($ids_param)) {
    die("未提供要列印的訂單編號。");
}

// 將字串轉為安全的整數陣列
$ids = array_filter(array_map('intval', explode(',', $ids_param)));

if (empty($ids)) {
    die("無效的訂單編號。");
}

try {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT b.*, r.name AS resource_name, r.type AS resource_type 
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            WHERE b.id IN ($placeholders)
            ORDER BY b.start_time ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    $bookings = $stmt->fetchAll();

} catch (PDOException $e) {
    die("讀取資料失敗。");
}

if (empty($bookings)) {
    die("找不到指定的訂單資料。");
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>批次列印預約單</title>
    <style>
        body { font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; color: #000; background: #fff; margin: 0; padding: 0; }
        
        /* 列印頁面主體設定 */
        .print-page { 
            width: 210mm; 
            padding: 20mm; 
            margin: 0 auto;
            box-sizing: border-box;
        }

        /* 強制分頁：每一張單據印完就換下一頁 */
        .page-break { 
            page-break-after: always; 
        }
        
        /* 避免最後一頁產生多餘的空白頁 */
        .print-page:last-child {
            page-break-after: auto;
        }

        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h2 { margin: 0; font-size: 24px; letter-spacing: 2px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px; }
        th, td { border: 1px solid #000; padding: 10px; vertical-align: middle; }
        th { background-color: #f2f2f2; text-align: left; width: 25%; font-weight: bold; }
        
        .flex-container { display: flex; justify-content: space-between; margin-top: 30px; }
        .sign-area { width: 45%; text-align: center; border-top: 1px solid #000; padding-top: 10px; margin-top: 60px; position: relative; }
        .sign-img { position: absolute; bottom: 35px; left: 50%; transform: translateX(-50%); max-height: 60px; mix-blend-mode: multiply; }

        @media print {
            body { background: transparent; }
            .print-page { width: 100%; padding: 0; margin: 0; }
        }
    </style>
</head>
<body onload="window.print()">

    <?php foreach ($bookings as $b): ?>
        <div class="print-page page-break">
            <div class="header">
                <h2>台中市召會 場地與車輛預約單</h2>
                <div style="margin-top: 5px; font-size: 14px;">單據編號：#<?= $b['id'] ?> | 列印日期：<?= date('Y-m-d') ?></div>
            </div>

            <table>
                <tr>
                    <th>借用項目</th>
                    <td><strong><?= htmlspecialchars($b['resource_name']) ?></strong> (<?= $b['resource_type'] == 'venue' ? '場地' : '車輛' ?>)</td>
                </tr>
                <tr>
                    <th>申請人</th>
                    <td><?= htmlspecialchars($b['applicant_name']) ?> (<?= htmlspecialchars($b['district']) ?>)</td>
                </tr>
                <tr>
                    <th>聯絡電話</th>
                    <td><?= htmlspecialchars($b['phone']) ?></td>
                </tr>
                <tr>
                    <th>借用期間</th>
                    <td>
                        起：<?= date('Y-m-d H:i', strtotime($b['start_time'])) ?><br>
                        迄：<?= date('Y-m-d H:i', strtotime($b['end_time'])) ?>
                    </td>
                </tr>
                <tr>
                    <th>使用事由</th>
                    <td><?= nl2br(htmlspecialchars($b['purpose'])) ?></td>
                </tr>
                <tr>
                    <th>借用性質</th>
                    <td><?= $b['usage_type'] == 'personal' ? '個人借用' : '教會公務' ?></td>
                </tr>

                <?php if ($b['resource_type'] == 'vehicle'): ?>
                    <tr>
                        <th>目的地</th>
                        <td><?= htmlspecialchars($b['destination']) ?></td>
                    </tr>
                    <tr>
                        <th>駕駛人資訊</th>
                        <td><?= htmlspecialchars($b['driver_name']) ?> (<?= htmlspecialchars($b['driver_phone']) ?>)</td>
                    </tr>
                <?php endif; ?>

                <?php if ($b['resource_type'] == 'venue' && !empty($b['equipment_reqs'])): ?>
                    <tr>
                        <th>設備需求</th>
                        <td><?= htmlspecialchars($b['equipment_reqs']) ?></td>
                    </tr>
                <?php endif; ?>
            </table>

            <div class="flex-container">
                <div class="sign-area">
                    <?php if ($b['applicant_signature_path'] === 'TRUSTED_INTERNAL_USER'): ?>
                        <div style="position: absolute; bottom: 35px; left: 50%; transform: translateX(-50%); font-weight:bold;">(內部人員免簽)</div>
                    <?php elseif (!empty($b['applicant_signature_path'])): ?>
                        <img src="<?= $b['applicant_signature_path'] ?>" class="sign-img">
                    <?php endif; ?>
                    申請人簽章
                </div>
                
                <div class="sign-area">
                    <?php if ($b['responsible_signature_path'] === 'SELF_APPROVED'): ?>
                        <div style="position: absolute; bottom: 35px; left: 50%; transform: translateX(-50%); font-weight:bold;">(申請人即為負責人)</div>
                    <?php elseif (!empty($b['responsible_signature_path'])): ?>
                        <img src="<?= $b['responsible_signature_path'] ?>" class="sign-img">
                    <?php endif; ?>
                    大區負責 / 專項聯絡人簽章
                </div>
            </div>
            
            <div style="text-align: right; margin-top: 50px; font-weight: bold;">
                總執事室審核：_____________________
            </div>
        </div>
    <?php endforeach; ?>

</body>
</html>