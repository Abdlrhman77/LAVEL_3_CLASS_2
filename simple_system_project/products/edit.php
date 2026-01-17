<?php
require_once '../includes/auth_check.php';
checkAuth();


require_once '../includes/db.php';


$id = $_GET['id'] ?? null;

if (!$id || !is_numeric($id) || $id <= 0) {
    header("Location: ../index.php");
    exit();
}


try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header("Location: ../index.php");
        exit();
    }
} catch (PDOException $e) {
    header("Location: ../index.php");
    exit();
}


function cleanInputSimple($data) {
    if (empty($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}


function sanitizeForDatabase($data) {
    if (empty($data)) return '';
    
   
    $data = trim($data);
    $data = stripslashes($data);
    
    
    $dangerous_patterns = [
        '/<script\b[^>]*>(.*?)<\/script>/is',
        '/javascript:/i',
        '/onload=/i',
        '/onerror=/i',
        '/onclick=/i',
        '/<iframe/i',
        '/<\/iframe>/i',
        '/<object/i',
        '/<\/object>/i',
        '/<embed/i',
        '/<\/embed>/i'
    ];
    
    foreach ($dangerous_patterns as $pattern) {
        $data = preg_replace($pattern, '', $data);
    }
    
    
    $data = preg_replace('/\s+on\w+\s*=\s*["\'][^"\']*["\']/i', '', $data);
    
    
    $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    return $data;
}

function validateProductName($name) {
    if (empty($name)) return false;
    
    if (strlen($name) < 2 || strlen($name) > 255) {
        return false;
    }
    
    if (preg_match('/[<>"\'`]/', $name)) {
        return false;
    }
    
    return true;
}

function validatePrice($price) {
    if (empty($price)) return false;
    
    if (!is_numeric($price)) {
        return false;
    }
    
    $price = (float)$price;
    
    if ($price <= 0 || $price > 1000000) {
        return false;
    }
    
    return true;
}

function validateDescription($description) {
    if (empty(trim($description))) {
        return true;
    }
    
    if (strlen($description) > 1000) {
        return false;
    }
    
    return true;
}


function containsScript($text) {
    $patterns = [
        '/<script/i',
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/<iframe/i',
        '/<object/i',
        '/<embed/i',
        '/eval\(/i',
        '/document\./i',
        '/window\./i',
        '/alert\(/i',
        '/confirm\(/i',
        '/prompt\(/i'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text)) {
            return true;
        }
    }
    
    return false;
}

$error = '';
$success = '';
$old_values = [
    'name' => $product['name'],
    'price' => $product['price'],
    'description' => $product['description'] ?? ''
];


if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


$csrf_token = $_SESSION['csrf_token'];


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    
    if (empty($_POST['csrf_token'])) {
        $error = "رمز الحماية مفقود.";
    } elseif ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "رمز الحماية غير صالح. يرجى تحديث الصفحة والمحاولة مرة أخرى.";
    } else {
        // تنظيف المدخلات
        $name = cleanInputSimple($_POST['name'] ?? '');
        $price = cleanInputSimple($_POST['price'] ?? '');
        
        
        $description = $_POST['description'] ?? '';
        $description = sanitizeForDatabase($description);
        
        $old_values = [
            'name' => $name,
            'price' => $price,
            'description' => $description
        ];
        
        $has_errors = false;

        
        if (empty($name)) {
            $error = "اسم المنتج مطلوب.";
            $has_errors = true;
        } elseif (!validateProductName($name)) {
            $error = "اسم المنتج يجب أن يكون بين 2 و 255 حرفاً ولا يحتوي على رموز خطيرة.";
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
            $error = "وصف المنتج أطول من 1000 حرف.";
            $has_errors = true;
        }
        
        
        $raw_description = $_POST['description'] ?? '';
        if (containsScript($raw_description)) {
            $error = "الوصف يحتوي على كود خطير غير مسموح به!";
            $has_errors = true;
        }

        
        if (!$has_errors) {
            try {
                
                $checkStmt = $pdo->prepare("SELECT id FROM products WHERE name = ? AND id != ?");
                $checkStmt->execute([$name, $id]);
                
                if ($checkStmt->fetch()) {
                    $error = "اسم المنتج هذا مستخدم بالفعل. يرجى اختيار اسم آخر.";
                } else {
                    
                    $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, description = ?, updated_at = NOW() WHERE id = ?");
                    
                    if ($stmt->execute([$name, $price, $description, $id])) {
                        $success = "تم تحديث المنتج بنجاح!";
                        
                        
                        $product['name'] = $name;
                        $product['price'] = $price;
                        $product['description'] = $description;
                        
                        
                        header("refresh:2;url=../index.php");
                    } else {
                        $error = "حدث خطأ أثناء تحديث المنتج.";
                    }
                }
            } catch (PDOException $e) {
                $error = "حدث خطأ في النظام. يرجى المحاولة مرة أخرى.";
                error_log("Edit Product Error (ID: $id): " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المنتج - <?php echo htmlspecialchars($product['name']); ?></title>
    
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    

    <link rel="stylesheet" href="../css/edit.css">
    
    
    <style>
        
        .spinner {
            display: inline-block;
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }
        
        .last-updated {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-edit"></i> تعديل المنتج</h1>
        
        
        <div class="product-info">
            <h3><i class="fas fa-info-circle"></i> معلومات المنتج الحالية</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span>رقم المنتج</span>
                    <strong>#<?php echo htmlspecialchars($product['id']); ?></strong>
                </div>
                <div class="info-item">
                    <span>تاريخ الإضافة</span>
                    <strong><?php echo date('Y-m-d', strtotime($product['created_at'])); ?></strong>
                </div>
                <?php if (!empty($product['updated_at']) && $product['updated_at'] != '0000-00-00 00:00:00'): ?>
                <div class="info-item">
                    <span>آخر تحديث</span>
                    <strong><?php echo date('Y-m-d H:i', strtotime($product['updated_at'])); ?></strong>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
                <?php if ($success): ?>
                    <div class="last-updated">
                        <i class="fas fa-redo fa-spin"></i> يتم توجيهك إلى الصفحة الرئيسية...
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        
        <form method="POST" id="editProductForm" novalidate>
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            
            <div class="form-group">
                <label class="form-label required">
                    <i class="fas fa-cube"></i>
                    اسم المنتج
                </label>
                <input type="text" 
                       name="name" 
                       class="form-control"
                       value="<?php echo htmlspecialchars($old_values['name']); ?>"
                       maxlength="255"
                       required
                       autocomplete="off"
                       autofocus
                       placeholder="أدخل اسم المنتج">
                <div class="hint">يجب أن يكون بين 2 و 255 حرفاً</div>
            </div>
            
            <div class="form-group">
                <label class="form-label required">
                    <i class="fas fa-money-bill-wave"></i>
                    السعر (ريال)
                </label>
                <input type="number" 
                       name="price" 
                       class="form-control"
                       value="<?php echo htmlspecialchars($old_values['price']); ?>"
                       step="0.01"
                       min="0.01"
                       max="1000000"
                       required
                       placeholder="0.00">
                <div class="hint">أدخل السعر بالريال (0.01 - 1,000,000)</div>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-align-left"></i>
                    وصف المنتج
                </label>
                <textarea name="description" 
                          class="form-control"
                          rows="4"
                          maxlength="1000"
                          placeholder="أدخل وصفاً تفصيلياً للمنتج..."><?php echo htmlspecialchars($old_values['description']); ?></textarea>
                <div class="hint">الحد الأقصى 1000 حرف (اختياري)</div>
            </div>
            
            <div class="buttons">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> حفظ التعديلات
                </button>
                <a href="../index.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> إلغاء
                </a>
            </div>
        </form>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // التحقق من النموذج قبل الإرسال
        document.getElementById('editProductForm').addEventListener('submit', function(e) {
            const nameInput = this.querySelector('input[name="name"]');
            const priceInput = this.querySelector('input[name="price"]');
            const descInput = this.querySelector('textarea[name="description"]');
            const submitBtn = document.getElementById('submitBtn');
            
            let isValid = true;
            
            // التحقق من الاسم
            const name = nameInput.value.trim();
            if (name.length === 0) {
                showError(nameInput, 'يرجى إدخال اسم المنتج');
                isValid = false;
            } else if (name.length < 2) {
                showError(nameInput, 'اسم المنتج يجب أن يكون على الأقل حرفين');
                isValid = false;
            } else if (name.length > 255) {
                showError(nameInput, 'اسم المنتج يجب ألا يتجاوز 255 حرفاً');
                isValid = false;
            } else if (/[<>"'`]/.test(name)) {
                showError(nameInput, 'لا يسمح بالرموز: < > " \' `');
                isValid = false;
            } else {
                removeError(nameInput);
            }
            
            // التحقق من السعر
            const price = parseFloat(priceInput.value);
            if (isNaN(price)) {
                showError(priceInput, 'يرجى إدخال سعر صحيح');
                isValid = false;
            } else if (price <= 0) {
                showError(priceInput, 'السعر يجب أن يكون رقماً موجباً');
                isValid = false;
            } else if (price > 1000000) {
                showError(priceInput, 'السعر يجب ألا يتجاوز 1,000,000 ريال');
                isValid = false;
            } else {
                removeError(priceInput);
            }
            
            // التحقق من الوصف
            const desc = descInput.value.trim();
            if (desc.length > 1000) {
                showError(descInput, 'الوصف يجب ألا يتجاوز 1000 حرف');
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
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التحديث...';
            submitBtn.disabled = true;
            
            // إضافة تأخير بسيط لرؤية الرسالة
            setTimeout(() => {
                this.submit();
            }, 500);
            
            return true;
        });
        
        function showError(input, message) {
            input.classList.add('is-invalid');
            
            let errorDiv = input.nextElementSibling;
            while (errorDiv && errorDiv.classList.contains('hint')) {
                errorDiv = errorDiv.nextElementSibling;
            }
            
            if (!errorDiv || !errorDiv.classList.contains('error-message')) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                input.parentNode.appendChild(errorDiv);
            }
            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + message;
        }
        
        function removeError(input) {
            input.classList.remove('is-invalid');
            
            let errorDiv = input.nextElementSibling;
            while (errorDiv && errorDiv.classList.contains('hint')) {
                errorDiv = errorDiv.nextElementSibling;
            }
            
            if (errorDiv && errorDiv.classList.contains('error-message')) {
                errorDiv.remove();
            }
        }
        
        // إزالة الأخطاء عند الكتابة
        document.querySelectorAll('input, textarea').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
                removeError(this);
            });
        });
        
        // عدّاد الأحرف للوصف
        const descInput = document.querySelector('textarea[name="description"]');
        if (descInput) {
            const charCounter = document.createElement('div');
            charCounter.className = 'hint';
            charCounter.style.marginTop = '5px';
            charCounter.innerHTML = '<span id="charCount">' + descInput.value.length + '</span> / 1000 حرف';
            
            descInput.parentNode.appendChild(charCounter);
            
            descInput.addEventListener('input', function() {
                const charCount = this.value.length;
                document.getElementById('charCount').textContent = charCount;
                
                if (charCount > 950) {
                    charCounter.style.color = '#e74c3c';
                } else if (charCount > 900) {
                    charCounter.style.color = '#f39c12';
                } else {
                    charCounter.style.color = '#777';
                }
            });
        }
        
        // تركيز على حقل الاسم تلقائياً
        window.onload = function() {
            const nameInput = document.querySelector('input[name="name"]');
            if (nameInput) {
                nameInput.focus();
                nameInput.select();
            }
            
            // تأثير ظهور الصفحة
            document.querySelector('.container').style.animation = 'fadeInUp 0.8s ease';
        };
    </script>
</body>
</html>