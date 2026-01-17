<?php
// includes/security.php - إصدار مبسط

// تنظيف المدخلات
function cleanInput($data) {
    if (empty($data)) return $data;
    
    if (is_array($data)) {
        return array_map('cleanInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// التحقق من البريد الإلكتروني
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// التحقق من رقم الهاتف
function validatePhone($phone) {
    return preg_match('/^(78|77|73|71|70)[0-9]{7}$/', $phone);
}

// التحقق من العمر
function validateAge($age) {
    if (!is_numeric($age)) return false;
    $age = (int)$age;
    return ($age >= 6 && $age <= 99);
}

// التحقق من اسم المستخدم
function validateUsername($username) {
    // حروف عربية وإنجليزية فقط
    return preg_match('/^[\p{Arabic}a-zA-Z\s]{3,50}$/u', $username);
}

// CSRF Token - إصدار مبسط
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // توليد token بسيط
    $token = md5(uniqid(mt_rand(), true));
    $_SESSION['csrf_token'] = $token;
    $_SESSION['csrf_token_time'] = time();
    
    return $token;
}

// التحقق من CSRF Token
function verifyCSRFToken($token, $expiry = 3600) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    // التحقق من التوافق
    if ($_SESSION['csrf_token'] !== $token) {
        return false;
    }
    
    // التحقق من الوقت (اختياري - يمكن تعطيله)
    if (time() - $_SESSION['csrf_token_time'] > $expiry) {
        // يمكن تعليق هذا الجزء مؤقتاً
        // unset($_SESSION['csrf_token']);
        // unset($_SESSION['csrf_token_time']);
        // return false;
    }
    
    return true;
}
?>