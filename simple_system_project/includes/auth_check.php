<?php



if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 0, // تنتهي عند إغلاق المتصفح
        'cookie_secure' => isset($_SERVER['HTTPS']), // آمن مع HTTPS فقط
        'cookie_httponly' => true, // لا يصلح الوصول لها من JavaScript
        'cookie_samesite' => 'Strict' // حماية من CSRF
    ]);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && 
           isset($_SESSION['user_email']) && 
           isset($_SESSION['login_time']);
}

function checkAuth() {
    if (!isLoggedIn()) {
        
        $_SESSION = array();
        
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // تدمير الجلسة
        session_destroy();
        
        // التوجيه إلى صفحة تسجيل الدخول
        header("Location: login.php");
        exit();
    }
    
    // التحقق من انتهاء الجلسة (30 دقيقة)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 1800)) {
        logoutUser();
    }
}

function logoutUser() {
    // تنظيف جميع بيانات الجلسة
    $_SESSION = array();
    
    // حذف كعكة الجلسة
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // تدمير الجلسة
    session_destroy();
    
    // التوجيه إلى تسجيل الدخول
    header("Location: login.php");
    exit();
}


function validateSession() {
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        logoutUser();
    }
    
    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
        logoutUser();
    }
}
?>