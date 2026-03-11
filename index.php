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
            background-color: #f4f6f9; /* 柔和的淺灰背景 */
            color: #333333;
        }
        
        .sys-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .sys-title { 
            color: #2c3e50; /* 深灰藍色，顯得穩重 */
            font-weight: bold; 
            margin: 0;
            letter-spacing: 1px;
        }
        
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

        /* 優化行事曆事件的文字顯示 */
        .fc-event-title {
            font-size: 0.85rem;
            font-weight: 500;
            padding: 2px 4px;
            white-space: nowrap !important; /* 強制不換行 */
            overflow: hidden !important;
            text-overflow: ellipsis !important; /* 超出顯示... */
        }
        
        /* 隱藏預設的時間標籤，把空間還給文字 */
        .fc-event-time {
            display: none !important;
        }
        /* ==========================================
           手機版行事曆工具列優化 (響應式排版)
           ========================================== */
        @media (max-width: 768px) {
            .fc-header-toolbar {
                flex-direction: column !important;
                gap: 15px; /* 增加上下區塊的間距 */
                margin-bottom: 1.5em !important;
            }
            
            .fc-toolbar-chunk {
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
                width: 100%;
                gap: 5px;
            }

            /* 【關鍵修改】改變這三個區塊的顯示順序 */
            .fc-header-toolbar .fc-toolbar-chunk:nth-child(1) { order: 2; } /* 控制按鈕 (< > 返回) 放中間 */
            .fc-header-toolbar .fc-toolbar-chunk:nth-child(2) { order: 1; margin-bottom: 5px; } /* 標題 (年月) 放最上面 */
            .fc-header-toolbar .fc-toolbar-chunk:nth-child(3) { order: 3; } /* 視圖切換 (月/週/日/清單) 放最下面 */

            .fc-toolbar-title {
                font-size: 1.5rem !important;
                text-align: center;
                font-weight: bold;
            }

            .fc-button {
                white-space: nowrap !important;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid" style="max-width: 1200px;">
    <div class="sys-header d-flex justify-content-between align-items-end">
        <div>
            <h2 class="sys-title">台中市召會 場地與車輛預約系統</h2>
            <small class="text-muted mt-2 d-block">資源預約排程檢視</small>
        </div>
        <div>
            <a href="book.php" class="btn btn-primary">新增預約申請</a>
        </div>
    </div>
    
    <div id="calendar-container">
        <div id='calendar'></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');

        // 1. 【修改】手機版預設開啟「月清單 (listMonth)」模式
        var isMobile = window.innerWidth < 768;
        var defaultView = isMobile ? 'listMonth' : 'dayGridMonth';

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: defaultView,
            locale: 'zh-tw',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                // 2. 【修改】將最右邊的按鈕從 listWeek 改為 listMonth
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
            },
            buttonText: {
                today: '返回今日',
                month: '月檢視',
                week: '週檢視',
                day: '日檢視',
                // 3. 【修改】讓「月清單」按鈕顯示文字為「清單」
                listMonth: '清單'
            },
            height: 'auto',
            events: 'api/get_events.php',
            eventDisplay: 'block', 
            displayEventTime: false, 
            // ... (底下的 eventDidMount 等設定保持不變) ...

            // 啟用滑鼠懸停提示 (Tooltip) 功能
            eventDidMount: function(info) {
                if (info.event.extendedProps.description) {
                    // 將後端傳來的 description 設定為 HTML 原生的 title 屬性
                    info.el.setAttribute('title', info.event.extendedProps.description);
                }
                info.el.style.cursor = 'pointer';
            },
            
            eventClick: function(info) {
                // 將來這裡可以改成彈出一個漂亮的 Bootstrap Modal 顯示詳細資訊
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