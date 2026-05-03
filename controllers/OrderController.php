<?php
require_once __DIR__ . '/../core/Controller.php';

/**
 * Order Controller
 */
class OrderController extends Controller {
    private $orderModel;
    private $cartModel;
    
    public function __construct() {
        parent::__construct();
        $this->orderModel = $this->model('OrderModel');
        $this->cartModel = $this->model('CartModel');
    }
    
    /**
     * Payment page
     */
  public function payment() {
    $this->requireLogin();
    
    $user_id = $this->getUserId();
    $cart_id = $this->cartModel->getOrCreateCart($user_id);

    // lấy ids từ URL
    $ids = $_GET['ids'] ?? '';

    $idsArray = array_filter(explode(',', $ids), function($id) {
        return is_numeric($id);
    });

    $idsArray = array_map('intval', $idsArray);

    // lấy toàn bộ cart
    $items = $this->cartModel->getCartItems($cart_id);

    // 🔥 LỌC ITEM
    if (!empty($idsArray)) {
        $filtered = [];

        foreach ($items as $item) {
            if (in_array((int)$item['product_id'], $idsArray)) {
                $filtered[] = $item;
            }
        }

        $items = $filtered;
    }

    // 🔥 TÍNH TOTAL (đặt ngoài if)
    $total = 0;
    foreach ($items as $it) {
        $total += $it['price'] * $it['quantity'];
    }

    $error = '';
    $success = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($items)) {
            $error = 'Giỏ hàng trống';
        } else {
            $orderId = $this->orderModel->createFromCart($user_id, $items, $total);
            
            if ($orderId) {
                // chỉ xóa sản phẩm đã chọn
                foreach ($idsArray as $product_id) {
                    $this->cartModel->removeByProduct($cart_id, $product_id);
                }

                $success = 'Đặt hàng thành công! Mã đơn hàng: #' . $orderId;
                $items = [];
                $total = 0;
            } else {
                $error = 'Đặt hàng thất bại';
            }
        }
    }
    
    $this->view('order/payment', [
        'items' => $items,
        'total' => $total,
        'error' => $error,
        'success' => $success
    ]);
}
    
    /**
     * Admin orders list
     */
    public function admin() {
        $this->requireAdmin();
        
        $orders = $this->orderModel->getAllOrders();
        
        $this->view('order/admin', [
            'orders' => $orders
        ]);
    }
    
    /**
     * View order detail (for admin with status update)
     */
    public function detail() {
        $this->requireAdmin();
        
        $id = $this->get('id', 0);
        if ($id <= 0) {
            $this->redirect('index.php?page=admin_orders');
        }
        
        // Handle status update
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
            $status = $this->post('status');
            $this->orderModel->updateStatus($id, $status);
        }
        
        $order = $this->orderModel->getOrderDetailWithUser($id);
        
        if (!$order) {
            $this->redirect('index.php?page=admin_orders');
        }
        
        $this->view('order/detail', [
            'order' => $order
        ]);
    }
    
    /**
     * Order history
     */
    public function history() {
        $this->requireLogin();
        
        $user_id = $this->getUserId();
        $orders = $this->orderModel->getOrdersByUser($user_id);
        
        $this->view('order/history', [
            'orders' => $orders
        ]);
    }
}
?>
