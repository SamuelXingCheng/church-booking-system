<?php
// api/get_events.php

// 載入資料庫連線 (因為檔案在 api 資料夾內，所以要回退一層)
require_once '../includes/db.php';

header('Content-Type: application/json');

// 取得 FullCalendar 傳來的開始與結束時間
$start = isset($_GET['start']) ? $_GET['start'] : '';
$end = isset($_GET['end']) ? $_GET['end'] : '';

try {
    // 撰寫 SQL：將 bookings 與 resources 表格 JOIN 起來
    // 只抓取狀態為 'approved' (已核准) 的資料，或者你也可以把 'pending' (待審核) 抓出來用不同顏色顯示
    $sql = "SELECT b.id, b.start_time, b.end_time, b.purpose, b.status, r.name AS resource_name, r.type AS resource_type
            FROM bookings b
            JOIN resources r ON b.resource_id = r.id
            WHERE b.start_time >= :start AND b.end_time <= :end";
            
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':start', $start);
    $stmt->bindParam(':end', $end);
    $stmt->execute();
    
    $events = [];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // 根據資源類型或狀態決定顯示顏色
        $color = '#378006'; // 預設綠色 (例如車輛)
        if ($row['resource_type'] == 'venue') {
            $color = '#0056b3'; // 場地顯示藍色
        }
        if ($row['status'] == 'pending') {
            $color = '#6c757d'; // 待審核顯示灰色
        }

        // 整理成 FullCalendar 規定的 JSON 格式
        $events[] = [
            'id' => $row['id'],
            'title' => $row['resource_name'] . ' - ' . $row['purpose'],
            'start' => $row['start_time'],
            'end' => $row['end_time'],
            'color' => $color,
            'extendedProps' => [
                'purpose' => $row['purpose'],
                'status' => $row['status']
            ]
        ];
    }
    
    // 輸出 JSON 給前端
    echo json_encode($events);

} catch (PDOException $e) {
    // 若發生錯誤，回傳空的 JSON 陣列避免前端當機，並可將錯誤寫入 log
    echo json_encode([]);
}
?>