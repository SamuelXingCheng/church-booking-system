<?php
// import.php
session_start();

// 系統登入驗證鎖 (確保只有管理員能執行匯入)
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("系統錯誤：未經授權的存取。");
}

require_once 'includes/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    
    if (is_uploaded_file($file)) {
        // 開啟 CSV 檔案
        $handle = fopen($file, "r");
        
        // 跳過第一列 (標題列)
        fgetcsv($handle);
        
        $success_count = 0;
        $error_count = 0;
        $failed_details = []; // 新增：用來記錄失敗的詳細資訊
        $row_num = 1; // 新增：記錄目前的行號 (標題列算第 1 行)

        // 準備 SQL 寫入語法
        $sql = "INSERT INTO bookings (
                    resource_id, applicant_name, start_time, end_time, purpose, usage_type, status, 
                    phone, district, approval_token
                ) VALUES (
                    :resource_id, :applicant_name, :start_time, :end_time, :purpose, :usage_type, :status,
                    '歷史匯入', '歷史匯入', NULL
                )";
        $stmt = $pdo->prepare($sql);

        // 逐行讀取 CSV
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row_num++; // 每讀一筆，行號加 1
            
            // 確保該行有足夠的欄位
            if (count($data) >= 7) {
                try {
                    $stmt->execute([
                        ':resource_id'   => trim($data[0]),
                        ':applicant_name'=> trim($data[1]),
                        ':start_time'    => trim($data[2]),
                        ':end_time'      => trim($data[3]),
                        ':purpose'       => trim($data[4]),
                        ':usage_type'    => trim($data[5]),
                        ':status'        => trim($data[6])
                    ]);
                    $success_count++;
                } catch (PDOException $e) {
                    $error_count++;
                    // 記錄失敗的行號、申請人與具體的資料庫錯誤訊息
                    $failed_details[] = "第 {$row_num} 行 (申請人：".htmlspecialchars($data[1]).") 寫入失敗 - 錯誤原因：" . $e->getMessage();
                }
            } else {
                $error_count++;
                $failed_details[] = "第 {$row_num} 行 格式錯誤 - 欄位數量不足。";
            }
        }
        fclose($handle);
        
        // 組合結果訊息
        $message = "<div class='alert alert-success'>匯入完成！成功匯入 {$success_count} 筆紀錄，失敗 {$error_count} 筆。</div>";
        
        // 若有失敗紀錄，將明細顯示在畫面上
        if (!empty($failed_details)) {
            $message .= "<div class='alert alert-danger fw-bold mb-2'>失敗明細列表：</div><ul class='text-danger small'>";
            foreach ($failed_details as $err) {
                $message .= "<li>{$err}</li>";
            }
            $message .= "</ul>";
        }
        
    } else {
        $message = "<div class='alert alert-danger'>檔案上傳失敗。</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>歷史資料匯入 - 總執事室</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width: 600px;">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="card-title text-primary fw-bold mb-4">匯入歷史預約紀錄 (CSV)</h3>
            <?= $message ?>
            <p class="text-muted">請上傳已整理成標準格式的 <code>.csv</code> 檔案。檔案必須包含 7 個欄位且順序正確。</p>
            
            <form action="import.php" method="POST" enctype="multipart/form-data">
                <div class="mb-4">
                    <input class="form-control" type="file" name="csv_file" accept=".csv" required>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="admin.php" class="btn btn-outline-secondary">返回後台</a>
                    <button type="submit" class="btn btn-primary">開始匯入資料</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>