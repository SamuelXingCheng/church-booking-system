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

        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth' // 加入清單檢視，方便商務查閱
            },
            locale: 'zh-tw',
            buttonText: {
                today: '返回今日',
                month: '月檢視',
                week: '週檢視',
                day: '日檢視',
                list: '清單'
            },
            height: 'auto', // 讓高度自動適應內容
            events: 'api/get_events.php',
            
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