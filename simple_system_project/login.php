<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/security.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$old_email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // // التحقق من CSRF token
    // if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    //     $error = "رمز الحماية منتهي الصلاحية. يرجى تحديث الصفحة والمحاولة مرة أخرى.";
    // } 
    // else {
        $email = cleanInput(trim($_POST['email']));
        $password = $_POST['password'];
        $old_email = $email;

        
        if (empty($email) || empty($password)) {
            $error = "جميع الحقول مطلوبة.";
        } 
        
        elseif (!validateEmail($email)) {
            $error = "صيغة البريد الإلكتروني غير صحيحة أو تحتوي على رموز غير مسموح بها.";
        }
        
        elseif (strlen($password) < 6) {
            $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
        }
        else {
            try {
                
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    
                    if (password_verify($password, $user['password'])) {
                        if ($user['status'] == 'active') {
                           
                            session_regenerate_id(true);
                            
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_email'] = $user['email'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['login_time'] = time();
                            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
                            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                            
                            
                            generateCSRFToken();
                            
                            header("Location: index.php");
                            exit();
                        } else {
                            $error = "هذا الحساب غير نشط.";
                        }
                    } else {
                        $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
                       
                        sleep(1);
                    }
                } else {
                    $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
                   
                    sleep(1);
                }
            } catch (PDOException $e) {
                $error = "حدث خطأ في النظام. يرجى المحاولة مرة أخرى.";
                
                error_log("Login error: " . $e->getMessage());
            }
        }
    }


$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <!-- رابط أيقونات Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <h1 class="page-title">تسجيل الدخول</h1>
        
        <?php if ($error): ?>
            <div class="general-error">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="loginForm" novalidate>
           
            <div class="form-group">
                <label class="form-label">البريد الإلكتروني</label>
                <div class="position-relative">
                    <input type="email" 
                           name="email" 
                           class="form-control with-icon <?php echo $error && !empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL) ? 'is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($old_email); ?>"
                           
                           autocomplete="off"
                           autofocus
                            placeholder="البريد الإلكتروني"
                            title="يرجى إدخال بريد إلكتروني صالح">
                    <span class="email-icon">
                        <i class="fas fa-envelope"></i>
                    </span>
                </div>
                <?php if ($error && !empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)): ?>
                    <span class="error-message">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        صيغة البريد الإلكتروني غير صحيحة
                    </span>
                <?php endif; ?>
                <span class="hint-text"></span>
            </div>
            
           
            <div class="form-group">
                <label class="form-label">كلمة المرور</label>
                <div class="password-wrapper">
                    <input type="password" 
                           name="password" 
                           id="password"
                           class="form-control <?php echo $error && strpos($error, 'كلمة المرور') !== false ? 'is-invalid' : ''; ?>"
                           
                           autocomplete="current-password"
                           placeholder="كلمة المرور"
                           title="كلمة المرور يجب أن تكون 6 أحرف على الأقل"
                           >
                    <button type="button" 
                            class="password-toggle" 
                            id="togglePassword"
                            aria-label="إظهار/إخفاء كلمة المرور">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php if ($error && strpos($error, 'كلمة المرور') !== false): ?>
                    <span class="error-message">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        كلمة المرور غير صحيحة
                    </span>
                <?php endif; ?>
                <span class="hint-text"></span>
            </div>
            
            
            <div class="form-options">
                <div class="remember-me">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">تذكرني</label>
                </div>
                <a href="#" class="forgot-password">
                    <i class="fas fa-key me-1"></i>
                    نسيت كلمة المرور؟
                </a>
            </div>
            
            <button type="submit" class="submit-btn" id="loginButton">
                <i class="fas fa-sign-in-alt"></i>
                تسجيل الدخول
            </button>
            
            <div class="register-link">
                ليس لديك حساب؟ <a href="register.php">سجل الآن</a>
            </div>
            
           
        </form>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // وظيفة إظهار/إخفاء كلمة المرور
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = togglePassword.querySelector('i');
        
        togglePassword.addEventListener('click', function() {
            // تغيير نوع الحقل
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // تغيير الأيقونة
            if (type === 'text') {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
                togglePassword.setAttribute('aria-label', 'إخفاء كلمة المرور');
            } else {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
                togglePassword.setAttribute('aria-label', 'إظهار كلمة المرور');
            }
            
            // تأثير عند النقر
            this.classList.add('eye-clicked');
            setTimeout(() => {
                this.classList.remove('eye-clicked');
            }, 300);
        });
        
        // إزالة حالة الخطأ عند الكتابة
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                const errorSpan = this.parentNode.nextElementSibling;
                if (errorSpan && errorSpan.classList.contains('error-message')) {
                    errorSpan.remove();
                }
            });
        });
        
        // تأثير عند النقر على زر تسجيل الدخول
        document.getElementById('loginButton').addEventListener('click', function() {
            this.classList.add('btn-clicked');
            setTimeout(() => {
                this.classList.remove('btn-clicked');
            }, 200);
        });
        
        // تذكر المستخدم إذا اختار "تذكرني"
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const rememberMe = document.getElementById('remember').checked;
            if (rememberMe) {
                const email = this.querySelector('input[name="email"]').value;
                localStorage.setItem('remembered_email', email);
            } else {
                localStorage.removeItem('remembered_email');
            }
        });
        
        // تحميل البريد المحفوظ عند تحميل الصفحة
        window.addEventListener('load', function() {
            const rememberedEmail = localStorage.getItem('remembered_email');
            if (rememberedEmail) {
                document.querySelector('input[name="email"]').value = rememberedEmail;
                document.getElementById('remember').checked = true;
            }
            
            // تركيز على حقل كلمة المرور إذا كان البريد محفوظاً
            if (rememberedEmail) {
                passwordInput.focus();
            }
        });
        
        // ميزة إضافية: تفعيل زر الدخول باستخدام Enter
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.target.matches('button, a, input[type="checkbox"]')) {
                e.preventDefault();
                document.getElementById('loginButton').click();
            }
        });
        
        // تأثير عند تركيز على حقل كلمة المرور
        passwordInput.addEventListener('focus', function() {
            this.parentNode.style.transform = 'scale(1.01)';
        });
        
        passwordInput.addEventListener('blur', function() {
            this.parentNode.style.transform = 'scale(1)';
        });
    </script>
</body>
</html>