<?php
require_once '../includes/auth_check.php';
checkAuth();
require_once '../includes/db.php';


function sanitizeForDatabase($data) {
    if (empty($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    
    $patterns = ['/<script/i', '/javascript:/i', '/on\w+=/i', '/<iframe/i', '/<object/i', '/<embed/i'];
    foreach ($patterns as $pattern) {
        $data = preg_replace($pattern, '', $data);
    }
    
    return $data;
}

function hasDangerousCode($text) {
    return preg_match('/(<script|javascript:|on\w+=|<iframe|<object|<embed)/i', $text);
}

function validateProductName($name) {
    if (empty($name)) return false;
    if (strlen($name) < 2 || strlen($name) > 255) return false;
    if (preg_match('/[<>"\'`]/', $name)) return false;
    return true;
}

function validatePrice($price) {
    if (empty($price)) return false;
    if (!is_numeric($price)) return false;
    $price = (float)$price;
    if ($price <= 0 || $price > 1000000) return false;
    return true;
}

function validateDescription($description) {
    if (empty(trim($description))) return true;
    if (strlen($description) > 1000) return false;
    
    $patterns = ['/<script/i', '/javascript:/i', '/onload=/i', '/onerror=/i', '/onclick=/i', '/<?php/i', '/alert\(/i'];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $description)) return false;
    }
    
    return true;
}


$error = '';
$success = '';
$old_values = ['name' => '', 'price' => '', 'description' => ''];


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
   
    $name = sanitizeForDatabase($_POST['name'] ?? '');
    $price = sanitizeForDatabase($_POST['price'] ?? '');
    $description = sanitizeForDatabase($_POST['description'] ?? '');
    
    $old_values = ['name' => $name, 'price' => $price, 'description' => $description];
    $has_errors = false;

    
    if (empty($name)) {
        $error = "اسم المنتج مطلوب.";
        $has_errors = true;
    } elseif (!validateProductName($name)) {
        $error = "اسم المنتج يجب أن يكون بين 2 و 255 حرفاً ولا يحتوي على رموز خطيرة.";
        $has_errors = true;
    } elseif (hasDangerousCode($_POST['name'] ?? '')) {
        $error = "اسم المنتج يحتوي على كود خطير!";
        $has_errors = true;
    }
    
    
    if (empty($price)) {
        $error = "سعر المنتج مطلوب.";
        $has_errors = true;
    } elseif (!validatePrice($price)) {
        $error = "السعر يجب أن يكون رقماً موجباً بين 0.01 و 1,000,000 ريال.";
        $has_errors = true;
    }
    
    
    if (!empty($description) && !validateDescription($description)) {
        $error = "وصف المنتج يحتوي على محتوى غير مسموح.";
        $has_errors = true;
    }

    
    if (!$has_errors) {
        try {
            $stmt = $pdo->prepare("INSERT INTO products (name, price, description, created_at) VALUES (?, ?, ?, NOW())");
            
            if ($stmt->execute([$name, $price, $description])) {
                $success = "تم إضافة المنتج بنجاح!";
                $old_values = ['name' => '', 'price' => '', 'description' => ''];
                header("refresh:2;url=../index.php");
            } else {
                $error = "حدث خطأ أثناء إضافة المنتج.";
            }
        } catch (PDOException $e) {
            $error = "حدث خطأ في النظام. يرجى المحاولة مرة أخرى.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة منتج جديد</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --light-color: #f8fafc;
            --dark-color: #1e293b;
            --gray-color: #64748b;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            --radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: var(--dark-color);
            line-height: 1.6;
        }
        
        /* شريط التنقل */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            padding: 1rem 0;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .back-btn {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .page-title {
            color: white;
            font-weight: 700;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* الحاوية الرئيسية */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        /* بطاقة النموذج */
        .form-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 3rem;
            animation: fadeInUp 0.8s ease;
            position: relative;
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border-radius: 0 0 0 100px;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 2.5rem;
            position: relative;
        }
        
        .form-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        
        .form-header p {
            color: var(--gray-color);
            font-size: 1rem;
        }
        
        .form-header h1 i {
            color: var(--primary-color);
            font-size: 2.2rem;
        }
        
        /* رسائل التنبيه */
        .alert-message {
            padding: 1.2rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease;
            border: 1px solid transparent;
        }
        
        .alert-error {
            background: #fef2f2;
            color: var(--danger-color);
            border-color: #fecaca;
        }
        
        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
        }
        
        .alert-message i {
            font-size: 1.2rem;
        }
        
        /* حقول النموذج */
        .form-group {
            margin-bottom: 1.8rem;
            position: relative;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.8rem;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-label i {
            color: var(--primary-color);
            font-size: 1.1rem;
        }
        
        .required::after {
            content: " *";
            color: var(--danger-color);
        }
        
        .form-control {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: 'Cairo', sans-serif;
            transition: var(--transition);
            background: var(--light-color);
            color: var(--dark-color);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-control.is-invalid {
            border-color: var(--danger-color);
        }
        
        .form-control.is-invalid:focus {
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .hint-text {
            font-size: 0.85rem;
            color: var(--gray-color);
            margin-top: 0.5rem;
            display: block;
            padding-right: 5px;
        }
        
        /* أزرار النموذج */
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .btn {
            padding: 1rem 2.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            min-width: 180px;
            justify-content: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #64748b, #94a3b8);
            color: white;
        }
        
        .btn-secondary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(100, 116, 139, 0.3);
        }
        
        /* مؤشر الحقول المطلوبة */
        .required-fields-note {
            text-align: center;
            margin-top: 2rem;
            color: var(--gray-color);
            font-size: 0.9rem;
        }
        
        .required-fields-note span {
            color: var(--danger-color);
        }
        
        /* الأنيميشن */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        /* التجاوب */
        @media (max-width: 768px) {
            .main-container, .nav-container {
                padding: 0 1rem;
            }
            
            .form-card {
                padding: 2rem 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                min-width: auto;
            }
            
            .form-header h1 {
                font-size: 1.7rem;
                flex-direction: column;
                gap: 8px;
            }
        }
    </style>
</head>
<body>
   
    <nav class="navbar">
        <div class="nav-container">
            <a href="../index.php" class="back-btn">
                <i class="fas fa-arrow-right"></i>
                العودة للرئيسية
            </a>
            <div class="page-title">
                <i class="fas fa-cube"></i>
                نظام إدارة المنتجات
            </div>
        </div>
    </nav>

    <div class="main-container">
        <div class="form-card">
           
            <div class="form-header">
                <h1>
                    <i class="fas fa-plus-circle"></i>
                    إضافة منتج جديد
                </h1>
                <p>املأ النموذج أدناه لإضافة منتج جديد إلى النظام</p>
            </div>
            
            
            <?php if ($error): ?>
                <div class="alert-message alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert-message alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                    <div style="margin-top: 0.5rem; font-size: 0.9rem;">
                        يتم توجيهك إلى الصفحة الرئيسية...
                    </div>
                </div>
            <?php endif; ?>
            
           
            <form method="POST" id="productForm" novalidate>
               
                <div class="form-group">
                    <label class="form-label required">
                        <i class="fas fa-cube"></i>
                        اسم المنتج
                    </label>
                    <input type="text" 
                           name="name" 
                           class="form-control <?php echo $error && empty($old_values['name']) ? 'is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($old_values['name']); ?>"
                           maxlength="255"
                           required
                           autocomplete="off"
                           autofocus
                           placeholder="أدخل اسم المنتج">
                    <?php if ($error && empty($old_values['name'])): ?>
                        <span class="hint-text" style="color: var(--danger-color);">
                            <i class="fas fa-exclamation-circle"></i>
                            يرجى إدخال اسم المنتج
                        </span>
                    <?php else: ?>
                        <span class="hint-text">يجب أن يكون بين 2 و 255 حرفاً</span>
                    <?php endif; ?>
                </div>
                
              
                <div class="form-group">
                    <label class="form-label required">
                        <i class="fas fa-money-bill-wave"></i>
                        السعر (ريال)
                    </label>
                    <input type="number" 
                           name="price" 
                           class="form-control <?php echo $error && (empty($old_values['price']) || !is_numeric($old_values['price']) || $old_values['price'] <= 0) ? 'is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($old_values['price']); ?>"
                           step="0.01"
                           min="0.01"
                           required
                           autocomplete="off"
                           placeholder="0.00">
                    <?php if ($error && (empty($old_values['price']) || !is_numeric($old_values['price']) || $old_values['price'] <= 0)): ?>
                        <span class="hint-text" style="color: var(--danger-color);">
                            <i class="fas fa-exclamation-circle"></i>
                            السعر يجب أن يكون رقماً موجباً
                        </span>
                    <?php else: ?>
                        <span class="hint-text">أدخل السعر بالريال السعودي (0.01 - 1,000,000)</span>
                    <?php endif; ?>
                </div>
                
            
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-align-left"></i>
                        وصف المنتج
                    </label>
                    <textarea name="description" 
                              class="form-control"
                              rows="5"
                              maxlength="1000"
                              placeholder="أدخل وصفاً تفصيلياً للمنتج..."><?php echo htmlspecialchars($old_values['description']); ?></textarea>
                    <span class="hint-text">الحد الأقصى 1000 حرف (اختياري)</span>
                </div>
                
               
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i>
                        حفظ المنتج
                    </button>
                    <a href="../index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        إلغاء
                    </a>
                </div>
            </form>
            
           
            <div class="required-fields-note">
                الحقول التي تحمل علامة <span>*</span> إلزامية
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
   <script>
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const nameInput = this.querySelector('input[name="name"]');
            const priceInput = this.querySelector('input[name="price"]');
            const descInput = this.querySelector('textarea[name="description"]');
            const submitBtn = document.getElementById('submitBtn');
            
            let isValid = true;
            
            // تحقق من الاسم
            const name = nameInput.value.trim();
            if (name.length === 0) {
                showError(nameInput, 'يرجى إدخال اسم المنتج');
                isValid = false;
            } else if (name.length < 2) {
                showError(nameInput, 'اسم المنتج قصير جداً');
                isValid = false;
            } else if (name.length > 255) {
                showError(nameInput, 'اسم المنتج طويل جداً');
                isValid = false;
            } else if (/(<script|javascript:|on\w+=|<iframe|<object|<embed)/i.test(name)) {
                showError(nameInput, '⚠️ اسم المنتج يحتوي على كود خطير!');
                isValid = false;
            } else if (/[<>"\'`]/.test(name)) {
                showError(nameInput, 'لا يسمح بالرموز: < > " \' `');
                isValid = false;
            } else {
                removeError(nameInput);
            }
            
            // تحقق من السعر
            const price = parseFloat(priceInput.value);
            if (isNaN(price)) {
                showError(priceInput, 'يرجى إدخال سعر صحيح');
                isValid = false;
            } else if (price <= 0) {
                showError(priceInput, 'السعر يجب أن يكون موجباً');
                isValid = false;
            } else if (price > 1000000) {
                showError(priceInput, 'السعر كبير جداً');
                isValid = false;
            } else {
                removeError(priceInput);
            }
            
            // تحقق من الوصف
            const desc = descInput.value.trim();
            if (desc.length > 1000) {
                showError(descInput, 'الوصف طويل جداً');
                isValid = false;
            } else if (/(<script|javascript:|on\w+=|alert\(|confirm\(|prompt\()/i.test(desc)) {
                showError(descInput, '⚠️ الوصف يحتوي على كود خطير!');
                isValid = false;
            } else {
                removeError(descInput);
            }
            
            if (!isValid) {
                e.preventDefault();
                const firstError = this.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
                return false;
            }
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';
            submitBtn.disabled = true;
            
            setTimeout(() => {
                this.submit();
            }, 500);
            
            return true;
        });
        
        function showError(input, message) {
            input.classList.add('is-invalid');
            let errorSpan = input.parentNode.querySelector('.error-message');
            if (!errorSpan) {
                errorSpan = document.createElement('span');
                errorSpan.className = 'error-message';
                errorSpan.style.cssText = 'color: #ef4444; font-size: 14px; margin-top: 5px; display: block;';
                input.parentNode.appendChild(errorSpan);
            }
            errorSpan.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + message;
        }
        
        function removeError(input) {
            input.classList.remove('is-invalid');
            const errorSpan = input.parentNode.querySelector('.error-message');
            if (errorSpan) errorSpan.remove();
        }
        
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                removeError(this);
            });
        });
        
        // تحقق من الاسم أثناء الكتابة
        const nameInput = document.querySelector('input[name="name"]');
        if (nameInput) {
            nameInput.addEventListener('input', function() {
                const value = this.value;
                if (/(<script|javascript:|on\w+=)/i.test(value)) {
                    showError(this, '⚠️ كود خطير!');
                } else {
                    removeError(this);
                }
            });
        }
    </script>
</body>
</html>