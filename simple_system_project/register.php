<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit(); 
}
require_once 'includes/db.php';
require_once 'includes/security.php';

$errors = [
    'username' => '',
    'email' => '',
    'phone' => '',
    'age' => '',
    'password' => '',
    'confirm_password' => '',
    'general' => ''
];

$success = '';
$old_values = [
    'username' => '',
    'email' => '',
    'phone' => '',
    'age' => ''
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    //     $errors['general'] = "رمز الحماية منتهي الصلاحية. يرجى تحديث الصفحة والمحاولة مرة أخرى.";
    // } else {
        
        $old_values['username'] = cleanInput(trim($_POST['username'] ?? ''));
        $old_values['email'] = cleanInput(trim($_POST['email'] ?? ''));
        $old_values['phone'] = cleanInput(trim($_POST['phone'] ?? ''));
        $old_values['age'] = cleanInput(trim($_POST['age'] ?? ''));
        
        $username = $old_values['username'];
        $email = $old_values['email'];
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $phone = $old_values['phone'];
        $age = $old_values['age'];
        
        $has_errors = false;

        if (empty($username)) {
            $errors['username'] = "اسم المستخدم مطلوب";
            $has_errors = true;
        } elseif (strlen($username) < 3) {
            $errors['username'] = "اسم المستخدم يجب أن يكون 3 أحرف على الأقل";
            $has_errors = true;
        } elseif (strlen($username) > 50) {
            $errors['username'] = "اسم المستخدم يجب ألا يتجاوز 50 حرفاً";
            $has_errors = true;
        } elseif (!validateUsername($username)) {
            $errors['username'] = "يجب أن يحتوي على حروف عربية أو إنجليزية فقط (بدون أرقام أو رموز)";
            $has_errors = true;
        }

        
        if (empty($email)) {
            $errors['email'] = "البريد الإلكتروني مطلوب";
            $has_errors = true;
        } elseif (!validateEmail($email)) {
            $errors['email'] = "صيغة البريد الإلكتروني غير صحيحة";
            $has_errors = true;
        }

        
        if (empty($phone)) {
            $errors['phone'] = "رقم الهاتف مطلوب";
            $has_errors = true;
        } elseif (!validatePhone($phone)) {
            $errors['phone'] = "يجب أن يبدأ بـ 78, 77, 73, 71, 70 ويتكون من 9 أرقام";
            $has_errors = true;
        }

        
        if (empty($age)) {
            $errors['age'] = "العمر مطلوب";
            $has_errors = true;
        } elseif (!validateAge($age)) {
            $errors['age'] = "يجب أن يكون العمر بين 6 و 99 سنة";
            $has_errors = true;
        }

        
        if (empty($password)) {
            $errors['password'] = "كلمة المرور مطلوبة";
            $has_errors = true;
        } elseif (strlen($password) < 6) {
            $errors['password'] = "كلمة المرور يجب أن تكون 6 أحرف على الأقل";
            $has_errors = true;
        } elseif (strlen($password) > 100) {
            $errors['password'] = "كلمة المرور طويلة جداً";
            $has_errors = true;
        }

        
        if (empty($confirm_password)) {
            $errors['confirm_password'] = "تأكيد كلمة المرور مطلوب";
            $has_errors = true;
        } elseif ($password !== $confirm_password) {
            $errors['confirm_password'] = "كلمات المرور غير متطابقة";
            $has_errors = true;
        }

        if (!empty($password) && strlen($password) >= 6) {
            
            if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errors['password'] = "كلمة المرور يجب أن تحتوي على أحرف وأرقام";
                $has_errors = true;
            }
        

        
        if (!$has_errors) {
            try {
               
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors['email'] = "هذا البريد الإلكتروني مسجل مسبقاً";
                    $has_errors = true;
                }

                
                if (!$has_errors) {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    if ($stmt->fetch()) {
                        $errors['username'] = "اسم المستخدم هذا مستخدم مسبقاً";
                        $has_errors = true;
                    }
                }

                
                if (!$has_errors) {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
                    $stmt->execute([$phone]);
                    if ($stmt->fetch()) {
                        $errors['phone'] = "رقم الهاتف هذا مسجل مسبقاً";
                        $has_errors = true;
                    }
                }

                
                if (!$has_errors) {
                    
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, phone, age, status, created_at) VALUES (?, ?, ?, ?, ?, 'active', NOW())");
                    
                    if ($stmt->execute([$username, $email, $hashed_password, $phone, $age])) {
                        $success = "تم إنشاء الحساب بنجاح. يمكنك الآن تسجيل الدخول.";
                        
                        $old_values = [
                            'username' => '',
                            'email' => '',
                            'phone' => '',
                            'age' => ''
                        ];
                    } else {
                        $errors['general'] = "حدث خطأ أثناء إنشاء الحساب.";
                    }
                }
            } catch (PDOException $e) {
               
                $errors['general'] = "حدث خطأ في النظام. يرجى المحاولة مرة أخرى.";
                
                error_log("Registration error: " . $e->getMessage());
            }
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
    <title>إنشاء حساب جديد</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="register-container">
        <h1 class="page-title">إنشاء حساب جديد</h1>
        
        <?php if ($success): ?>
            <div class="success-message">
                <?php echo $success; ?>
                <div style="margin-top: 10px;">
                    <a href="login.php" style="color: #155724; font-weight: 600; text-decoration: none;">
                        ← تسجيل الدخول الآن
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($errors['general']): ?>
            <div class="general-error">
                <?php echo $errors['general']; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="registerForm" novalidate>
           
            <div class="form-group">
                <label class="form-label">اسم المستخدم</label>
                <input type="text" 
                       name="username" 
                       class="form-control <?php echo $errors['username'] ? 'is-invalid' : ''; ?>"
                       value="<?php echo htmlspecialchars($old_values['username']); ?>"
                          placeholder="الاسم"
                       autocomplete="off"
                       autofocus
                       
                       title="اسم المستخدم يجب ألا يحتوي على مسافات"
                       >
                <?php if ($errors['username']): ?>
                    <span class="error-message"><?php echo $errors['username']; ?></span>
                <?php endif; ?>
                <span class="hint-text"></span>
            </div>
            
            
            <div class="form-group">
                <label class="form-label">البريد الإلكتروني</label>
                <input type="email" 
                       name="email" 
                       class="form-control <?php echo $errors['email'] ? 'is-invalid' : ''; ?>"
                       value="<?php echo htmlspecialchars($old_values['email']); ?>"
                          placeholder=" البريد الاكتروني"
                       autocomplete="off"
                       title="يرجى إدخال بريد إلكتروني صالح">
                <?php if ($errors['email']): ?>
                    <span class="error-message"><?php echo $errors['email']; ?></span>
                <?php endif; ?>
                <span class="hint-text"></span>
            </div>
            
           
            <div class="form-group">
                <label class="form-label">رقم الهاتف</label>
                <input type="text" 
                       name="phone" 
                       class="form-control <?php echo $errors['phone'] ? 'is-invalid' : ''; ?>"
                       value="<?php echo htmlspecialchars($old_values['phone']); ?>"
                       placeholder="رقم الهاتف"
                       autocomplete="off"
                       pattern="(78|77|73|71|70)[0-9]{7}"
                        title="يجب أن يبدأ بـ 78, 77, 73, 71, 70 ويتكون من 9 أرقام">
                <?php if ($errors['phone']): ?>
                    <span class="error-message"><?php echo $errors['phone']; ?></span>
                <?php endif; ?>
                <span class="hint-text"></span>
            </div>
            
           
            <div class="form-group">
                <label class="form-label">العمر</label>
                <input type="number" 
                       name="age" 
                       class="form-control <?php echo $errors['age'] ? 'is-invalid' : ''; ?>"
                       value="<?php echo htmlspecialchars($old_values['age']); ?>"
                       min="6" 
                       max="99"
                          placeholder="العمر"
                       autocomplete="off"
                       title="يجب أن يكون العمر بين 6 و 99 سنة">
                <?php if ($errors['age']): ?>
                    <span class="error-message"><?php echo $errors['age']; ?></span>
                <?php endif; ?>
                <span class="hint-text">  </span>
            </div>
            
            
            <div class="form-group">
                <label class="form-label">كلمة المرور</label>
                <input type="password" 
                       name="password" 
                       class="form-control <?php echo $errors['password'] ? 'is-invalid' : ''; ?>"
                          placeholder="كلمة المرور"
                       autocomplete="new-password"
                       title="كلمة المرور يجب أن تكون 6 أحرف على الأقل">
                <?php if ($errors['password']): ?>
                    <span class="error-message"><?php echo $errors['password']; ?></span>
                <?php endif; ?>
                <span class="hint-text"></span>
            </div>
            
            
            <div class="form-group">
                <label class="form-label">تأكيد كلمة المرور</label>
                <input type="password" 
                       name="confirm_password" 
                       class="form-control <?php echo $errors['confirm_password'] ? 'is-invalid' : ''; ?>"
                          placeholder="تاكيد كلمة المرور"
                       autocomplete="new-password"
                       title="يجب أن تتطابق كلمة المرور مع التأكيد">
                <?php if ($errors['confirm_password']): ?>
                    <span class="error-message"><?php echo $errors['confirm_password']; ?></span>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="submit-btn">إنشاء الحساب</button>
            
            <div class="login-link">
                لديك حساب بالفعل؟ <a href="login.php">سجل دخولك</a>
            </div>
        </form>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                const errorSpan = this.nextElementSibling;
                if (errorSpan && errorSpan.classList.contains('error-message')) {
                    errorSpan.remove();
                }
            });
        });
    </script>
</body>
</html>