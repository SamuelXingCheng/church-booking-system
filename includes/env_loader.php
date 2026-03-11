<?php
// includes/env_loader.php

function loadEnv($path) {
    if (!file_exists($path)) {
        die("缺少 .env 檔案，請聯絡管理員。");
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // 忽略註解行
        if (strpos(trim($line), '#') === 0) continue; 
        
        // 解析鍵值對
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        // 存入 PHP 的環境變數陣列中
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// 執行函式，載入上一層（根目錄）的 .env 檔案
loadEnv(__DIR__ . '/../.env');
?>