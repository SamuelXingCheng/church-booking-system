<?php
// index.php
session_start();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>台中市召會 場地與車輛預約系統</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
    
    <style>
        /* 商務風格設定 */
        body { 
            padding: 30px 15px; 
            font-family: "Helvetica Neue", Helvetica, Arial, "微軟正黑體", sans-serif; 
            background-color: #f4f6f9; 
            color: #333333;
        }
        
        .sys-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .sys-title { 
            color: #2c3e50; 
            font-weight: bold; 
            margin: 0;
            letter-spacing: 1px;
            line-height: 1.4;
        }
        
        /* 電腦版預設不顯示標題的斷行 */
        .mobile-break { display: none; }
        .system-name { white-space: nowrap; }

        #calendar-container { 
            background: #ffffff; 
            padding: 25px; 
            border-radius: 6px; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
            border: 1px solid #e0e0e0; 
        }
        
        /* 調整 FullCalendar 內部樣式以符合商務感 */
        .fc-toolbar-title { 
            font-size: 1.4em !important; 
            color: #2c3e50; 
            font-weight: bold;
        }
        
        .btn-primary { 
            background-color: #0056b3; 
            border-color: #004a99; 
            padding: 8px 20px;
        }
        
        .btn-primary:hover { 
            background-color: #004a99; 
            border-color: #003d82; 
        }
        
        .fc-event { 
            cursor: pointer; 
            border: none;
            border-radius: 3px;
            padding: 2px 4px;
        }

        .fc-event-title {
            font-size: 0.85rem;
            font-weight: 500;
            padding: 2px 4px;
            white-space: nowrap !important; 
            overflow: hidden !important;
            text-overflow: ellipsis !important; 
        }
        
        .fc-event-time {
            display: none !important;
        }

        /* 電腦版按鈕區塊的預設排列 */
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        
        /* ========================================== */
        /* 手機版 (寬度 < 768px) 專屬樣式覆寫 */
        /* ========================================== */
        @media (max-width: 768px) {
            /* 標題強制換行處理 */
            .sys-title { font-size: 1.35rem; }
            .mobile-break { display: block; }
            
            /* 按鈕區塊垂直排列與順序調換 */
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
                width: 100%;
                margin-top: 15px;
                gap: 10px;
            }

            .action-buttons > .btn {
                width: 100%;
                text-align: center;
                padding: 10px;
            }

            /* 利用 Flex order 調整按鈕上下順序 */
            .btn-book { order: 1; }
            .btn-user { order: 2; }
            .btn-admin { order: 3; }

            /* 行事曆工具列優化 */
            .fc-header-toolbar {
                flex-direction: column !important;
                gap: 15px; 
                margin-bottom: 1.5em !important;
            }
            
            .fc-toolbar-chunk {
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
                width: 100%;
                gap: 5px;
            }

            .fc-header-toolbar .fc-toolbar-chunk:nth-child(1) { order: 2; } 
            .fc-header-toolbar .fc-toolbar-chunk:nth-child(2) { order: 1; margin-bottom: 5px; } 
            .fc-header-toolbar .fc-toolbar-chunk:nth-child(3) { order: 3; } 

            .fc-toolbar-title {
                font-size: 1.3rem !important;
                text-align: center;
                font-weight: bold;
            }

            .fc-button {
                white-space: nowrap !important;
                font-size: 0.9rem !important;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid" style="max-width: 1200px;">
    
    <div class="sys-header d-flex justify-content-between align-items-end flex-wrap gap-3">
        <div>
            <h2 class="sys-title">台中市召會<br class="mobile-break"><span class="system-name">場地與車輛預約系統</span></h2>
            <small class="text-muted mt-2 d-block">預約排程檢視</small>
        </div>
        
        <div class="action-buttons">
            
            <a href="admin.php" class="btn btn-outline-danger fw-bold px-3 btn-admin">
                後台管理
            </a>

            <?php if(isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true): ?>
                <a href="my_bookings.php" class="btn btn-outline-primary fw-bold px-3 btn-user" style="border-width: 2px;">
                    會員中心 (<?= htmlspecialchars($_SESSION['user_name']) ?>)
                </a>
            <?php else: ?>
                <a href="user_login.php" class="btn btn-outline-secondary fw-bold px-3 btn-user">
                    常客登入 / 註冊 / 免註冊查詢
                </a>
            <?php endif; ?>

            <a href="book.php" class="btn btn-primary fw-bold px-3 shadow-sm btn-book">
                ＋ 新增預約申請
            </a>
            
        </div>
    </div>
    
    <div id="calendar-container">
        <div id='calendar'></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');

        var isMobile = window.innerWidth < 768;
        var defaultView = isMobile ? 'listMonth' : 'dayGridMonth';

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: defaultView,
            locale: 'zh-tw',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
            },
            buttonText: {
                today: '返回今日',
                month: '月檢視',
                week: '週檢視',
                day: '日檢視',
                listMonth: '清單'
            },
            height: 'auto',
            events: 'api/get_events.php',
            eventDisplay: 'block', 
            displayEventTime: false, 

            eventDidMount: function(info) {
                if (info.event.extendedProps.description) {
                    info.el.setAttribute('title', info.event.extendedProps.description);
                }
                info.el.style.cursor = 'pointer';
            },
            
            eventClick: function(info) {
                alert(
                    '【預約詳細資訊】\n\n' +
                    '借用項目：' + info.event.title + '\n' +
                    '開始時間：' + info.event.start.toLocaleString() + '\n' +
                    '結束時間：' + (info.event.end ? info.event.end.toLocaleString() : '未設定') + '\n' +
                    '申請事由：' + (info.event.extendedProps.purpose || '無') + '\n' +
                    '當前狀態：' + (info.event.extendedProps.status === 'approved' ? '已核准' : '待審核')
                );
            }
        });

        calendar.render();
    });
</script>

</body>
</html>