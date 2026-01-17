<?php
require_once '../includes/auth_check.php';
checkAuth();
require_once '../includes/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: ../index.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عرض المنتج - <?php echo htmlspecialchars($product['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/show.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="../index.php" class="back-btn">
                <i class="fas fa-arrow-right"></i>
                العودة للرئيسية
            </a>
            <h1 class="page-title">
                <i class="fas fa-eye"></i>
                عرض تفاصيل المنتج
            </h1>
        </div>
        
        <div class="product-card">
            <div class="product-header">
                <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                <div class="price">
                    <i class="fas fa-money-bill-wave"></i>
                    <?php echo number_format($product['price'], 2); ?> ريال
                </div>
            </div>
            
            <div class="product-body">
                <div class="info-grid">
                    <div class="info-item">
                        <h3><i class="fas fa-hashtag"></i> رقم المنتج</h3>
                        <p>#<?php echo $product['id']; ?></p>
                    </div>
                    
                    <div class="info-item">
                        <h3><i class="fas fa-cube"></i> اسم المنتج</h3>
                        <p><?php echo htmlspecialchars($product['name']); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <h3><i class="fas fa-money-bill"></i> السعر</h3>
                        <p><?php echo number_format($product['price'], 2); ?> ريال سعودي</p>
                    </div>
                    
                    <div class="info-item">
                        <h3><i class="fas fa-calendar-plus"></i> تاريخ الإضافة</h3>
                        <p><?php echo date('Y-m-d H:i', strtotime($product['created_at'])); ?></p>
                    </div>
                </div>
                
                <?php if (!empty($product['description'])): ?>
                <div class="description-box">
                    <h3><i class="fas fa-align-right"></i> وصف المنتج</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>
                <?php endif; ?>
                
                <div class="actions">
                    <a href="edit.php?id=<?php echo $product['id']; ?>" class="action-btn edit-btn">
                        <i class="fas fa-edit"></i>
                        تعديل المنتج
                    </a>
                    <a href="delete.php?id=<?php echo $product['id']; ?>" 
                       class="action-btn delete-btn"
                       onclick="return confirm('هل أنت متأكد من حذف المنتج \'<?php echo addslashes($product['name']); ?>\'؟')">
                        <i class="fas fa-trash"></i>
                        حذف المنتج
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.product-card');
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.8s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>