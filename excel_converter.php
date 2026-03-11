<?php
// excel_converter.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("系統錯誤：未經授權的存取。");
}

require_once 'includes/db.php';

// ==========================================
// 1. 場地與車輛的名稱對應 ID 字典 
// (請確認這些數字符合您 phpMyAdmin 裡 resources 表的 ID)
// ==========================================
$location_map = [
    '復興大樓一樓' => 1, '復興大樓1樓大廳' => 1,
    '復興大樓二樓' => 2, '復興大樓2樓錫安廳' => 2,
    '復興大樓三樓' => 5, 
    '復興大樓四樓' => 7, '復興大樓4樓' => 7,
    '復興大樓五樓' => 10, '復興大樓5樓' => 10,
    '復興大樓六樓' => 11, '復興大樓6樓' => 11,
    '復興大樓七樓' => 13, 
    '復興大樓八樓' => 14
];

$vehicle_map = [
    '日產' => 15, 'BKE8223' => 15,
    '貨車' => 16, 'BPX3091' => 16,
    '禮車' => 17, '福斯' => 17
];

$output_rows = [];
$error_logs = [];
$target_year = date('Y');
$data_type = $_POST['data_type'] ?? 'venue'; // 預設為場地

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['excel_data'])) {
    $raw_data = $_POST['excel_data'];
    $target_year = (int)$_POST['target_year'];
    
    $lines = explode("\n", str_replace(array("\r\n", "\r"), "\n", trim($raw_data)));
    
    foreach ($lines as $index => $line) {
        if (trim($line) === '') continue;
        $cols = explode("\t", $line);
        
        // ==========================================
        // 模式 A：場地預約解析邏輯
        // ==========================================
        if ($data_type === 'venue') {
            if (trim($cols[0]) === '月' || strpos($line, '項目') !== false) continue;
            
            $cols = array_pad($cols, 8, '');
            $month = trim($cols[0]);
            $day_raw = trim($cols[1]);
            $purpose = trim($cols[3]);
            $time_raw = trim($cols[5]);
            $location_raw = trim($cols[6]);
            $applicant = trim($cols[7]);

            if (!is_numeric($month)) continue;

            preg_match('/^(\d+)/', $day_raw, $day_matches);
            $day = $day_matches[1] ?? '01';
            $date_base = sprintf("%04d-%02d-%02d", $target_year, $month, $day);

            $start_time_str = "00:00:00";
            $end_time_str = "23:59:59";
            if (!empty($time_raw)) {
                preg_match_all('/(\d{2}):?(\d{2})/', $time_raw, $time_matches);
                if (count($time_matches[0]) >= 2) {
                    $start_time_str = $time_matches[1][0] . ":" . $time_matches[2][0] . ":00";
                    $end_time_str = $time_matches[1][1] . ":" . $time_matches[2][1] . ":00";
                }
            }
            $final_start = $date_base . ' ' . $start_time_str;
            $final_end = $date_base . ' ' . $end_time_str;

            $original_location_raw = $location_raw;
            $location_raw = preg_replace('/復興大樓([一二三四五六七八九十\d]+)、([一二三四五六七八九十\d]+)樓/u', '復興大樓$1樓,復興大樓$2樓', $location_raw);

            $matched_ids = [];
            foreach ($location_map as $key => $id) {
                if (strpos($location_raw, $key) !== false) {
                    $matched_ids[] = $id;
                    $location_raw = str_replace($key, '', $location_raw);
                }
            }
            $matched_ids = array_unique($matched_ids);

            if (empty($matched_ids)) {
                $error_logs[] = "第 " . ($index + 1) . " 行的場地無法辨識：「" . ($original_location_raw ?: '未填寫地點') . "」";
                continue;
            }

            if (empty($applicant)) $applicant = "總執事室匯入";

            foreach ($matched_ids as $res_id) {
                $output_rows[] = [$res_id, $applicant, $final_start, $final_end, $purpose, 'official', 'approved'];
            }
        } 
        // ==========================================
        // 模式 B：車輛預約解析邏輯 (派車單)
        // ==========================================
        else if ($data_type === 'vehicle') {
            // 自動跳過標題列
            if (trim($cols[0]) === '序號' || strpos($line, '申請車輛') !== false) continue;
            
            // 車輛表單有 10 個欄位
            $cols = array_pad($cols, 10, '');
            
            $date_raw = trim($cols[1]);       // e.g. "1/10-1/12" 或 "2025/12/31-2026/1/1"
            $applicant = trim($cols[2]);      // 申請者
            $vehicle_raw = trim($cols[3]);    // 申請車輛
            $driver = trim($cols[5]);         // 駕駛者
            $destination = trim($cols[8]);    // 目的地
            $purpose_raw = trim($cols[9]);    // 事由

            if (empty($date_raw)) continue;

            // 拆解日期 (處理跨日)
            $date_parts = preg_split('/[-~]/', $date_raw);
            $start_date_str = trim($date_parts[0]);
            $end_date_str = isset($date_parts[1]) ? trim($date_parts[1]) : $start_date_str;

            // 日期格式化函式 (處理 1/1 或是 2026/1/1)
            $format_date = function($d_str) use ($target_year) {
                $parts = explode('/', $d_str);
                if (count($parts) == 3) {
                    return sprintf("%04d-%02d-%02d", $parts[0], $parts[1], $parts[2]);
                } elseif (count($parts) == 2) {
                    return sprintf("%04d-%02d-%02d", $target_year, $parts[0], $parts[1]);
                }
                return false;
            };

            $start_date = $format_date($start_date_str);
            $end_date = $format_date($end_date_str);

            if (!$start_date || !$end_date) {
                $error_logs[] = "第 " . ($index + 1) . " 行的日期格式無法辨識：「{$date_raw}」";
                continue;
            }

            // 車輛預設一借就是整天
            $final_start = $start_date . ' 00:00:00';
            $final_end = $end_date . ' 23:59:59';

            // 辨識車輛 ID
            $resource_id = null;
            foreach ($vehicle_map as $key => $id) {
                if (strpos($vehicle_raw, $key) !== false) {
                    $resource_id = $id; break;
                }
            }

            if (!$resource_id) {
                $error_logs[] = "第 " . ($index + 1) . " 行的車輛無法辨識：「" . ($vehicle_raw ?: '未填寫車輛') . "」";
                continue;
            }

            if (empty($applicant)) $applicant = "總執事室匯入";

            // 整合詳細資訊到事由欄位
            $full_purpose = $purpose_raw;
            if ($destination) $full_purpose .= " [前往: {$destination}]";
            if ($driver) $full_purpose .= " [駕駛: {$driver}]";

            $output_rows[] = [$resource_id, $applicant, $final_start, $final_end, $full_purpose, 'official', 'approved'];
        }
    }

    // 匯出 CSV 邏輯
    if (isset($_POST['download_csv']) && empty($error_logs) && !empty($output_rows)) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=booking_import_' . date('Ymd') . '.csv');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($output, ['資源ID', '申請人', '開始時間', '結束時間', '事由', '借用性質', '狀態']);
        foreach ($output_rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>Excel 智能轉換工具 - 總執事室</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; padding-top: 30px; }
        .sys-container { background: #fff; padding: 30px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto; }
        textarea { font-family: monospace; font-size: 13px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="sys-container">
        <h3 class="text-primary fw-bold mb-3">半年行事曆 Excel 轉換工具</h3>
        <p class="text-muted border-bottom pb-3 mb-4">
            請選擇您要貼上的表格類型。系統將自動為您解析格式，並轉換為可匯入系統的標準 CSV 格式。
        </p>

        <?php if (!empty($error_logs)): ?>
            <div class="alert alert-danger">
                <strong>發現以下格式無法自動判讀，請手動修正 Excel 或直接在文字框內修改後再次預覽：</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($error_logs as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="excel_converter.php">
            <div class="row mb-4">
                <div class="col-md-4 border-end">
                    <label class="form-label fw-bold">1. 選擇資料類型</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="data_type" id="type_venue" value="venue" <?= $data_type === 'venue' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="type_venue">場地預約 (半年曆)</label>
                    </div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="radio" name="data_type" id="type_vehicle" value="vehicle" <?= $data_type === 'vehicle' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="type_vehicle">車輛預約 (派車單)</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">2. 設定預設年份</label>
                    <input type="number" class="form-control" name="target_year" value="<?= htmlspecialchars($target_year) ?>" required>
                    <small class="text-muted">若日期中未標示年份，將預設套用此年份。</small>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-bold">3. 貼上 Excel 資料 (包含標題列沒關係)</label>
                <textarea class="form-control" name="excel_data" rows="10" required placeholder="請從 Excel 複製表格內容並直接貼上於此..."><?= isset($_POST['excel_data']) ? htmlspecialchars($_POST['excel_data']) : '' ?></textarea>
            </div>

            <div class="d-flex justify-content-between">
                <a href="admin.php" class="btn btn-outline-secondary">返回後台</a>
                <div>
                    <button type="submit" name="preview" class="btn btn-info text-white me-2">預覽解析結果</button>
                    <?php if (!empty($output_rows) && empty($error_logs)): ?>
                        <button type="submit" name="download_csv" class="btn btn-success">✅ 產生並下載 CSV 檔</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if (!empty($output_rows) && empty($error_logs)): ?>
            <h5 class="fw-bold mt-5 mb-3">解析成功預覽 (前 5 筆)</h5>
            <table class="table table-bordered table-sm text-center">
                <thead class="table-light">
                    <tr><th>資源ID</th><th>申請人</th><th>開始時間</th><th>結束時間</th><th>事由</th></tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($output_rows, 0, 5) as $r): ?>
                        <tr>
                            <td><?= $r[0] ?></td><td><?= $r[1] ?></td><td><?= $r[2] ?></td><td><?= $r[3] ?></td><td class="text-start"><?= htmlspecialchars($r[4]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="text-muted small mt-2">請點擊上方綠色按鈕下載 CSV，並前往「歷史資料匯入 (import.php)」將資料寫入系統。</div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>