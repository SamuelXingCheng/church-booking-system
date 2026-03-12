<?php
// api/get_events.php

// 載入資料庫連線
require_once '../includes/db.php';

header('Content-Type: application/json');

// 取得 FullCalendar 傳來的開始與結束時間
$start = isset($_GET['start']) ? $_GET['start'] : '';
$end = isset($_GET['end']) ? $_GET['end'] : '';

try {
    // 撰寫 SQL：多撈取 applicant_name 與 district 以供畫面顯示
    // 【修改重點】加入 AND b.status NOT IN ('rejected', 'cancelled') 排除無效訂單
    $sql = "SELECT b.id, b.start_time, b.end_time, b.purpose, b.status, b.applicant_name, b.district, 
                   r.name AS resource_name, r.type AS resource_type
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            WHERE b.start_time >= :start 
              AND b.end_time <= :end
              AND b.status NOT IN ('rejected', 'cancelled')";
            
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':start', $start);
    $stmt->bindParam(':end', $end);
    $stmt->execute();
    
    $events = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // 1. 決定顏色
        $color = '#198754'; // 預設綠色 (車輛)
        if ($row['resource_type'] == 'venue') {
            $color = '#0056b3'; // 場地顯示藍色
        }
        if ($row['status'] == 'pending' || $row['status'] == 'awaiting_signature') {
            $color = '#6c757d'; // 待審核或待簽名顯示灰色
        }

        // 2. 智能縮寫：移除冗長的「復興大樓 」，節省畫面空間
        $short_name = str_replace('復興大樓 ', '', $row['resource_name']);
        
        // 3. 組合顯示標題 (例如： "5樓 (黃煜勛)")
        // 若是在 pending 狀態，可以在前面加個標記
        $status_mark = ($row['status'] != 'approved') ? '[待審] ' : '';
        $title = $status_mark . $short_name . ' (' . $row['applicant_name'] . ')';

        // 4. 準備懸停提示 (Tooltip) 的詳細文字
        $tooltip_text = "【" . $row['resource_name'] . "】\n";
        $tooltip_text .= "借用人：" . $row['applicant_name'] . "\n";
        if (!empty($row['district'])) {
            $tooltip_text .= "區別：" . $row['district'] . "\n";
        }
        $tooltip_text .= "事由：" . $row['purpose'];

        // 整理成 FullCalendar 規定的 JSON 格式
        $events[] = [
            'id' => $row['id'],
            'title' => $title,
            'start' => $row['start_time'],
            'end' => $row['end_time'],
            'color' => $color,
            'extendedProps' => [
                'description' => $tooltip_text, // 塞入詳細文字供前端讀取
                'purpose' => $row['purpose'],
                'status' => $row['status']
            ]
        ];
    }
    
    echo json_encode($events);

} catch (PDOException $e) {
    echo json_encode([]);
}
?>