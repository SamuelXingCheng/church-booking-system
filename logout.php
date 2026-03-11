<?php
// logout.php
session_start();
session_unset();
session_destroy();

// 登出後導向登入頁面
header('Location: login.php');
exit;
?>