<div class="container mt-4">
    <h2>Giỏ hàng của bạn</h2>

    <?php if (empty($items)): ?>
        <div class="alert alert-info">Giỏ hàng đang trống.</div>
        <a href="index.php?page=home" class="btn btn-primary">Mua sắm ngay</a>
    <?php else: ?>
        <table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th>
                        <input type="checkbox" id="selectAll" checked>
                    </th>
                    <th>Sản phẩm</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <!-- CHECKBOX -->
                        <td>
                            <input type="checkbox" 
                                   class="cart-checkbox"
                                   value="<?php echo $it['product_id'] ?? 0; ?>"
                                   data-price="<?php echo $it['price']; ?>"
                                   data-quantity="<?php echo $it['quantity']; ?>"
                                   checked>
                        </td>

                        <td>
                            <img src="images/<?php echo htmlspecialchars($it['image'] ?? 'default.jpg'); ?>" 
                                 style="width:60px; height:60px; object-fit:cover; margin-right:10px;">
                            <?php echo htmlspecialchars($it['name'] ?? ''); ?>
                        </td>

                        <td><?php echo number_format($it['price'] ?? 0); ?>đ</td>

                        <td>
                            <form method="POST" action="index.php?page=cart_update" style="display:flex; gap:5px;">
                                <input type="hidden" name="cart_item_id" value="<?php echo $it['cart_item_id']; ?>">
                                <input type="number" name="quantity" value="<?php echo $it['quantity']; ?>" min="1"
                                       style="width:70px" class="form-control quantity-input">
                                <button type="submit" class="btn btn-primary">Lưu</button>
                            </form>
                        </td>

                        <td class="font-weight-bold text-primary item-total">
                            <?php echo number_format(($it['price'] ?? 0) * ($it['quantity'] ?? 0)); ?>đ
                        </td>

                        <td>
                            <form method="POST" action="index.php?page=cart_remove">
                                <input type="hidden" name="cart_item_id" value="<?php echo $it['cart_item_id']; ?>">
                                <button type="submit" class="btn btn-danger">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row mt-4 align-items-center">
            <div class="col-md-6">
                <a href="index.php?page=home" class="btn btn-outline-primary">
                    <i class="fa fa-arrow-left"></i> Tiếp tục mua hàng
                </a>
            </div>

            <div class="col-md-6 text-right">
                <h4 class="mb-3">
                    Tổng cộng: 
                    <span class="text-danger" id="totalPrice">0đ</span>
                </h4>

                <button onclick="goCheckout()" class="btn btn-success btn-lg px-5">
                    Thanh toán
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateTotal() {
    let total = 0;

    document.querySelectorAll('.cart-checkbox:checked').forEach(item => {
        let price = parseFloat(item.dataset.price);
        let row = item.closest('tr');
        let quantity = parseInt(row.querySelector('.quantity-input').value);

        total += price * quantity;
    });

    document.getElementById('totalPrice').innerText = total.toLocaleString() + 'đ';
}

// chọn tất cả
document.getElementById('selectAll').addEventListener('change', function () {
    document.querySelectorAll('.cart-checkbox').forEach(cb => {
        cb.checked = this.checked;
    });
    updateTotal();
});

// tick từng cái
document.querySelectorAll('.cart-checkbox').forEach(cb => {
    cb.addEventListener('change', updateTotal);
});

// đổi số lượng realtime
document.querySelectorAll('.quantity-input').forEach(input => {
    input.addEventListener('input', updateTotal);
});

// chạy lần đầu
updateTotal();


// 🔥 checkout
function goCheckout() {
    let selected = [];

    document.querySelectorAll('.cart-checkbox:checked').forEach(item => {
        selected.push(item.value);
    });

    if (selected.length === 0) {
        alert("Vui lòng chọn sản phẩm");
        return;
    }

    window.location.href = "index.php?page=payment&ids=" + selected.join(',');
}
</script>