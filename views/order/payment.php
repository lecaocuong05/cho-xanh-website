<?php 
// Lấy ID đơn hàng và phương thức thanh toán từ session (nếu có)
// Cần thêm đoạn này vào OrderController.php để truyền biến sang view
$new_order_id = isset($_SESSION['new_order_id']) ? $_SESSION['new_order_id'] : null;
$selected_method = isset($_SESSION['selected_method']) ? $_SESSION['selected_method'] : null;

// Xóa session sau khi lấy
if(isset($_SESSION['new_order_id'])) unset($_SESSION['new_order_id']);
if(isset($_SESSION['selected_method'])) unset($_SESSION['selected_method']);

if ($success && $selected_method !== 'VNpay'): ?>
    <div class="container mt-4">
        <div class="alert alert-success"><?php echo $success; ?></div>
        <a href="index.php?page=lichsu" class="btn btn-primary">Xem lịch sử đơn hàng</a>
    </div>
<?php else: ?>

<div class="container mt-4">
    <h3>Thanh toán</h3>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (empty($items) && !$success): ?>
        <div class="alert alert-warning">Giỏ hàng trống.</div>
        <a href="index.php?page=home" class="btn btn-primary">Tiếp tục mua sắm</a>
    <?php elseif (!$success): ?>
        <table class="table">
            <thead>
                <tr><th>Sản phẩm</th><th>Giá</th><th>Số lượng</th><th>Thành tiền</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= htmlspecialchars($it['name']) ?></td>
                        <td><?= number_format($it['price'],0) ?>đ</td>
                        <td><?= $it['quantity'] ?></td>
                        <td><?= number_format($it['price']*$it['quantity'],0) ?>đ</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><strong>Tổng: <?= number_format($total,0) ?>đ</strong></p>

        <form method="post" id="checkout-form" class="mt-3">
            <div class="mb-3">
                <label class="form-label">Phương thức thanh toán</label>

                <div class="row">
                    <div class="col-md-6">
                        <label class="card p-3 mb-3 d-flex align-items-center" style="cursor: pointer;">
                            <input type="radio" name="phuongthuc" value="cod" required class="me-2" checked>
                            <img src="images/cod.png" alt="COD" class="me-2" style="width:60px;height:40px;object-fit:contain;">
                            <span class="fw-bold">COD</span>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="card p-3 mb-3 d-flex align-items-center" style="cursor: pointer;">
                            <input type="radio" name="phuongthuc" value="Banking" required class="me-2">
                            <img src="images/bank.png" alt="Banking" class="me-2" style="width:60px;height:40px;object-fit:contain;">
                            <span class="fw-bold">Chuyển khoản</span>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="card p-3 mb-3 d-flex align-items-center" style="cursor: pointer;">
                            <input type="radio" name="phuongthuc" value="MoMo" required class="me-2">
                            <img src="images/momo-logo.png" alt="MoMo" class="me-2" style="width:60px;height:40px;object-fit:contain;">
                            <span class="fw-bold">MoMo</span>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="card p-3 mb-3 d-flex align-items-center" style="cursor: pointer;">
                            <input type="radio" name="phuongthuc" value="VNpay" required class="me-2">
                            <img src="images/vnpay-logo.png" alt="VNPay" class="me-2" style="width:60px;height:40px;object-fit:contain;">
                            <span class="fw-bold">VNPay</span>
                        </label>
                    </div>
                </div>
            </div>
            <button type="submit" id="btn-submit" class="btn btn-primary btn-lg">Xác nhận đặt hàng</button>
        </form>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php if ($success && $selected_method === 'VNpay' && $new_order_id): ?>
<div class="container mt-4 text-center" id="vnpay-loading">
    <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
    </div>
    <h4 class="mt-3">Đang chuyển hướng đến VNPay...</h4>
    <p>Vui lòng không đóng trình duyệt.</p>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const orderId = <?php echo $new_order_id; ?>;
    
    // Gọi API lấy link VNPay
    fetch('index.php?page=payment_api_vnpay_url', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            // Cần truyền PHPSESSID nếu API yêu cầu đăng nhập
            'Cookie': document.cookie 
        },
        body: JSON.stringify({ order_id: orderId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Chuyển hướng sang trang VNPay
            window.location.href = data.payment_url;
        } else {
            document.getElementById('vnpay-loading').innerHTML = `
                <div class="alert alert-danger">Lỗi tạo link thanh toán: ${data.message}</div>
                <a href="index.php?page=lichsu" class="btn btn-primary">Xem đơn hàng</a>
            `;
        }
    })
    .catch(error => {
        console.error('Lỗi mạng:', error);
        document.getElementById('vnpay-loading').innerHTML = `
            <div class="alert alert-danger">Lỗi mạng khi kết nối VNPay. Vui lòng thử lại sau.</div>
            <a href="index.php?page=lichsu" class="btn btn-primary">Xem đơn hàng</a>
        `;
    });
});
</script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function() {
            const btn = document.getElementById('btn-submit');
            btn.disabled = true;
            btn.innerHTML = 'Đang xử lý <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        });
    }
});
</script>