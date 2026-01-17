<?php
require_once 'includes/auth_check.php';
checkAuth();
require_once 'includes/db.php';


$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 20");
$products = $stmt->fetchAll();


$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username, email, phone, age, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// حساب إحصائيات
$total_products = count($products);
$today = date('Y-m-d');
$todays_products = 0;
foreach ($products as $product) {
    if (date('Y-m-d', strtotime($product['created_at'])) == $today) {
        $todays_products++;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام الإدارة</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
   
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
   <link rel="stylesheet" href="css/index.css">
</head>
<body>
    
    <nav class="navbar">
        <div class="container" style="max-width: 1400px; margin: 0 auto; padding: 0 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                <a class="navbar-brand" href="index.php" style="display: flex; align-items: center; gap: 10px; color: white; font-size: 1.5rem; font-weight: 700;text-decoration: none;">
                    <i class="fas fa-cube"></i>
                    نظام الإدارة الذكي
                </a>
                
                <div class="user-profile" onclick="toggleUserMenu()">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                    <div class="user-info-small">
                        <div class="username"><?php echo htmlspecialchars($user['username']); ?></div>
                        <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    <i class="fas fa-chevron-down" style="color: white; font-size: 0.9rem;"></i>
                </div>
            </div>
        </div>
    </nav>

   
    <div id="userMenu" style="display: none; position: absolute; top: 70px; left: 2rem; background: white; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); z-index: 1000; width: 300px; overflow: hidden; animation: fadeInUp 0.3s ease;">
        <div style="padding: 1.5rem; border-bottom: 1px solid rgba(0,0,0,0.05);">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 1rem;">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div>
                    <div style="font-weight: 700; color: var(--dark-color);"><?php echo htmlspecialchars($user['username']); ?></div>
                    <div style="font-size: 0.85rem; color: var(--gray-color);"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div style="background: var(--light-color); padding: 0.8rem; border-radius: 8px;">
                    <div style="font-size: 0.8rem; color: var(--gray-color);">رقم الهاتف</div>
                    <div style="font-weight: 600; color: var(--dark-color);"><?php echo htmlspecialchars($user['phone']); ?></div>
                </div>
                <div style="background: var(--light-color); padding: 0.8rem; border-radius: 8px;">
                    <div style="font-size: 0.8rem; color: var(--gray-color);">العمر</div>
                    <div style="font-weight: 600; color: var(--dark-color);"><?php echo htmlspecialchars($user['age']); ?> سنة</div>
                </div>
            </div>
        </div>
        <div style="padding: 0.5rem;">
            <a href="logout.php" style="display: flex; align-items: center; gap: 10px; padding: 1rem; color: var(--danger-color); text-decoration: none; font-weight: 600; transition: all 0.3s; border-radius: 8px;">
                <i class="fas fa-sign-out-alt"></i>
                تسجيل الخروج
                <div style="margin-right: auto; width: 8px; height: 8px; background: var(--danger-color); border-radius: 50%; animation: pulse 1.5s infinite;"></div>
            </a>
        </div>
    </div>

    <div class="container" style="max-width: 1400px; margin: 0 auto; padding: 2rem;">
       
        <div class="welcome-card">
            <div class="welcome-content">
                <h2>مرحباً بعودتك، <?php echo htmlspecialchars($user['username']); ?>! </h2>
                <p>نظام إدارة المنتجات الخاص بك يعمل بكفاءة، استمتع بتجربة الإدارة السلسة</p>
                
                <div class="user-stats">
                    <div class="user-stat-item">
                        <i class="fas fa-calendar-check"></i>
                        <span>تاريخ اليوم: <?php echo date('Y-m-d'); ?></span>
                    </div>
                    
                    <div class="user-stat-item">
                        <i class="fas fa-clock"></i>
                        <span id="live-clock">الوقت الحالي: <?php echo date('H:i'); ?></span>
                    </div>
                    <div class="user-stat-item">
                        <i class="fas fa-user-clock"></i>
                        <span>مسجل منذ: <?php echo date('Y-m-d', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="stats-grid">
            <div class="stat-card" style="--i: 0.1">
                <div class="stat-icon products">
                    <i class="fas fa-boxes"></i>
                </div>
                <h3>إجمالي المنتجات</h3>
                <div class="stat-number"><?php echo $total_products; ?></div>
                <div class="stat-trend">
                    <i class="fas fa-chart-line"></i>
                    جميع المنتجات النشطة
                </div>
            </div>
            
            <div class="stat-card" style="--i: 0.2">
                <div class="stat-icon today">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <h3>المضاف اليوم</h3>
                <div class="stat-number"><?php echo $todays_products; ?></div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up"></i>
                    <?php echo $todays_products > 0 ? 'نشاط جيد اليوم!' : 'ابدأ بإضافة منتجات'; ?>
                </div>
            </div>
            
            <div class="stat-card" style="--i: 0.3">
                <div class="stat-icon update">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <h3>آخر تحديث</h3>
                <div class="stat-number">الآن</div>
                <div class="stat-trend">
                    <i class="fas fa-check-circle"></i>
                    النظام محدث تلقائياً
                </div>
            </div>
            
            <div class="stat-card" style="--i: 0.4">
                <div class="stat-icon status">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>حالة النظام</h3>
                <div class="stat-number" style="color: var(--success-color);">نشط</div>
                <div class="stat-trend">
                    <i class="fas fa-bolt"></i>
                    الأداء: ممتاز ✓
                </div>
            </div>
        </div>

        
        <div class="products-section">
            <div class="section-header">
                <h2>
                    <i class="fas fa-box-open"></i>
                    قائمة المنتجات
                </h2>
                <a href="products/create.php" class="add-btn">
                    <i class="fas fa-plus-circle"></i>
                    إضافة منتج جديد
                </a>
            </div>
            
            <div class="table-container">
                <?php if (!empty($products)): ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>رقم المنتج</th>
                                <th>اسم المنتج</th>
                                <th>السعر</th>
                                <th>الوصف</th>
                                <th>تاريخ الإضافة</th>
                                <th>العمليات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $index => $product): ?>
                            <tr class="animate__animated animate__fadeIn" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                                <td style="font-weight: 600; color: var(--gray-color);"><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="product-name">
                                        <i class="fas fa-cube"></i>
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="price-badge">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <?php echo number_format($product['price'], 2); ?> ريال
                                    </span>
                                </td>
                                <td>
                                    <div class="product-description">
                                        <?php 
                                        $description = htmlspecialchars($product['description']);
                                        echo strlen($description) > 50 ? substr($description, 0, 50) . '...' : $description;
                                        ?>
                                        <?php if (strlen($description) > 50): ?>
                                            <button onclick="showFullDescription(<?php echo $product['id']; ?>, '<?php echo addslashes($description); ?>')" 
                                                    style="background: none; border: none; color: var(--primary-color); cursor: pointer; font-size: 0.9rem;">
                                                المزيد
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="color: var(--gray-color);">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('Y-m-d', strtotime($product['created_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="products/show.php?id=<?php echo $product['id']; ?>" class="action-btn" 
                                        style="background: linear-gradient(135deg, #8b5cf6, #a78bfa); color: white;">
                                            <i class="fas fa-eye"></i>
                                            عرض
                                        </a>
                                        <a href="products/edit.php?id=<?php echo $product['id']; ?>" class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i>
                                            تعديل
                                        </a>
                                        <a href="products/delete.php?id=<?php echo $product['id']; ?>" 
                                           class="action-btn delete-btn"
                                           onclick="return confirmDelete('<?php echo addslashes($product['name']); ?>', <?php echo $product['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                            حذف
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>لا توجد منتجات حالياً</h3>
                        <p>ابدأ رحلتك مع نظام الإدارة بإضافة أول منتج لك</p>
                        <a href="products/create.php" class="add-btn" style="display: inline-flex;">
                            <i class="fas fa-plus-circle"></i>
                            إضافة أول منتج
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

       
        <div class="system-notes">
            <div class="notes-header">
                <i class="fas fa-lightbulb"></i>
                <h3>نصائح وإرشادات</h3>
            </div>
            <ul class="notes-list">
                <li>
                    <i class="fas fa-check-circle"></i>
                    يمكنك النقر على أيقونة المستخدم في الأعلى لعرض معلوماتك
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    استخدم زر "المزيد" لعرض الوصف الكامل للمنتج
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    جميع البيانات محمية ومشفرة باستخدام أحدث التقنيات
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    النظام يدعم اللغة العربية بالكامل مع تصميم عصري
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    يمكنك تصدير البيانات بسهولة عند الحاجة
                </li>
            </ul>
        </div>

        
        <div class="footer">
            <p>© <?php echo date('Y'); ?> نظام الإدارة الذكي - جميع الحقوق محفوظة</p>
            <p style="margin-top: 0.5rem; font-size: 0.85rem; color: #94a3b8;">
                <i class="fas fa-heart" style="color: #ef4444;"></i>
                تم التطوير بواسطة فريقنا المتميز
            </p>
        </div>
    </div>

   
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
            // تبديل قائمة المستخدم
            function toggleUserMenu() {
                const menu = document.getElementById('userMenu');
                if (menu.style.display === 'none' || menu.style.display === '') {
                    menu.style.display = 'block';
                    // إغلاق القائمة عند النقر خارجها
                    setTimeout(() => {
                        document.addEventListener('click', closeUserMenuOnClickOutside);
                    }, 10);
                } else {
                    menu.style.display = 'none';
                    document.removeEventListener('click', closeUserMenuOnClickOutside);
                }
            }
            
            function closeUserMenuOnClickOutside(event) {
                const menu = document.getElementById('userMenu');
                const userProfile = document.querySelector('.user-profile');
                
                if (!menu.contains(event.target) && !userProfile.contains(event.target)) {
                    menu.style.display = 'none';
                    document.removeEventListener('click', closeUserMenuOnClickOutside);
                }
            }
            
            // تأكيد الحذف مع تأثير
            function confirmDelete(productName, productId) {
                if (confirm(`هل أنت متأكد من حذف المنتج "${productName}"؟\n\n⚠️ هذه العملية لا يمكن التراجع عنها!`)) {
                    // إضافة تأثير قبل الحذف
                    const deleteBtn = event.target.closest('.delete-btn');
                    if (deleteBtn) {
                        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحذف...';
                        deleteBtn.style.opacity = '0.7';
                        deleteBtn.style.pointerEvents = 'none';
                    }
                    
                    // توجيه بعد ثانية للإضافة تأثير
                    setTimeout(() => {
                        window.location.href = `products/delete.php?id=${productId}`;
                    }, 1000);
                    
                    return true;
                }
                return false;
            }
            
            // عرض الوصف الكامل
            function showFullDescription(productId, description) {
                Swal.fire({
                    title: 'الوصف الكامل',
                    html: `<div style="text-align: right; line-height: 1.8; max-height: 400px; overflow-y: auto; padding: 10px;">${description}</div>`,
                    icon: 'info',
                    confirmButtonText: 'حسناً',
                    confirmButtonColor: '#667eea',
                    width: '600px',
                    customClass: {
                        popup: 'animate__animated animate__fadeIn'
                    }
                });
            }
            
            // تحميل SweetAlert2 إذا لم يكن محملاً
            if (typeof Swal === 'undefined') {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
                document.head.appendChild(script);
            }
            
            // تأثيرات عند تحميل الصفحة
            document.addEventListener('DOMContentLoaded', function() {
                // تأثيرات للبطاقات
                const cards = document.querySelectorAll('.stat-card, .products-section, .system-notes');
                cards.forEach((card, index) => {
                    card.style.animationDelay = `${index * 0.1}s`;
                });
                
                // تأثيرات للصفوف
                const rows = document.querySelectorAll('.products-table tbody tr');
                rows.forEach((row, index) => {
                    row.style.animationDelay = `${index * 0.05}s`;
                });
                
                // تحديث الوقت الحي
                function updateLiveTime() {
                    const now = new Date();
                    const timeString = now.toLocaleTimeString('ar-SA', { hour12: true });
                    const timeElement = document.querySelector('.user-stats .fa-clock').parentElement;
                    if (timeElement) {
                        timeElement.querySelector('span').textContent = `الوقت الحالي: ${timeString}`;
                    }
                }
                
                // تحديث الوقت كل دقيقة
                setInterval(updateLiveTime, 60000);
                updateLiveTime();
            });
            
            // تأثيرات عند التمرير
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const navbar = document.querySelector('.navbar');
                
                if (scrolled > 50) {
                    navbar.style.padding = '0.5rem 0';
                    navbar.style.boxShadow = '0 5px 20px rgba(0, 0, 0, 0.15)';
                } else {
                    navbar.style.padding = '0.8rem 0';
                    navbar.style.boxShadow = 'var(--shadow)';
                }
                // تحديث الوقت الحي كل ثانية
                function updateLiveClock() {
                    const now = new Date();
                    const hours = now.getHours().toString().padStart(2, '0');
                    const minutes = now.getMinutes().toString().padStart(2, '0');
                    const seconds = now.getSeconds().toString().padStart(2, '0');
                    
                    const timeString = `${hours}:${minutes}:${seconds}`;
                    const clockElement = document.getElementById('live-clock');
                    
                    if (clockElement) {
                        clockElement.innerHTML = `الوقت الحالي: <span style="font-weight: bold; color: #fff;">${timeString}</span>`;
                    }
                }

                // تحديث الساعة كل ثانية
                setInterval(updateLiveClock, 1000);
                updateLiveClock(); // تشغيلها فوراً
                        });
    </script>
</body>
</html>