<?php
// logout.php - النسخة السريعة الفعالة

// 1. ابدأ الجلسة
session_start();

// 2. احفظ اسم الجلسة
$sessionName = session_name();

// 3. مسح بيانات الجلسة
$_SESSION = [];

// 4. إذا كان هناك كعكة جلسة، احذفها
if (isset($_COOKIE[$sessionName])) {
    // احذفها بكل الطرق
    setcookie($sessionName, '', time() - 3600, '/');
    setcookie($sessionName, '', time() - 3600, '', '', false, true);
    unset($_COOKIE[$sessionName]);
}

// 5. دمر الجلسة
session_destroy();

// 6. منع الكاش
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 7. توجيه مع JavaScript للتأكد
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>تسجيل الخروج</title>
    <script>
        // حذف الكعكة
        document.cookie = '<?php echo $sessionName; ?>=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
        
        // توجيه بعد نصف ثانية
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 500);
    </script>
</head>
<body style="margin:0;padding:0;">
    <!-- صفحة فارغة -->
</body>
</html>
<?php exit(); ?>