<?php
require_once __DIR__ . '/../core/Controller.php';

/**
 * API Đơn hàng
 */
class OrderApi extends Controller {
    private $orderModel;

    public function __construct() {
        parent::__construct();
        $this->orderModel = $this->model('OrderModel');
    }

    private function ensureAdmin() {
        if (!$this->isLoggedIn() || !$this->isAdmin()) {
            $this->jsonResponse(['success' => false, 'message' => 'Không có quyền truy cập'], 403);
        }
    }

    public function apiView() {
        $this->ensureAdmin();

        $id = intval($this->requestData('id', $this->get('id', 0)));
        if ($id <= 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'ID đơn hàng không hợp lệ'], 400);
        }

        $order = $this->orderModel->getOrderDetailWithUser($id);
        if (!$order) {
            return $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy đơn hàng'], 404);
        }

        return $this->jsonResponse(['success' => true, 'order' => $order]);
    }

    public function apiList() {
        $this->ensureAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            return $this->jsonResponse(['success' => false, 'message' => 'Phải gửi phương thức GET'], 405);
        }

        $orders = $this->orderModel->getAllOrders();
        return $this->jsonResponse(['success' => true, 'orders' => $orders]);
    }

    public function apiUpdate() {
        $this->ensureAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
            return $this->jsonResponse(['success' => false, 'message' => 'Phải gửi phương thức POST hoặc PUT'], 405);
        }

        $id = intval($this->requestData('id', 0));
        $status = trim($this->requestData('status', ''));

        if ($id <= 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'ID đơn hàng không hợp lệ'], 400);
        }

        if ($status === '') {
            return $this->jsonResponse(['success' => false, 'message' => 'Trạng thái là bắt buộc'], 400);
        }

        $order = $this->orderModel->findById($id);
        if (!$order) {
            return $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy đơn hàng'], 404);
        }

        $allowedStatuses = ['pending', 'paid', 'shipping', 'completed', 'cancelled'];
        if (!in_array($status, $allowedStatuses, true)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Trạng thái không hợp lệ'], 400);
        }

        $result = $this->orderModel->updateStatus($id, $status);
        if ($result) {
            return $this->jsonResponse(['success' => true, 'message' => 'Cập nhật trạng thái thành công']);
        }

        return $this->jsonResponse(['success' => false, 'message' => 'Cập nhật thất bại: ' . $this->orderModel->getError()], 500);
    }

    public function apiDelete() {
        $this->ensureAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            return $this->jsonResponse(['success' => false, 'message' => 'Phải gửi phương thức POST hoặc DELETE'], 405);
        }

        $id = intval($this->requestData('id', 0));
        if ($id <= 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'ID đơn hàng không hợp lệ'], 400);
        }

        $order = $this->orderModel->findById($id);
        if (!$order) {
            return $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy đơn hàng'], 404);
        }

        $result = $this->orderModel->deleteOrder($id);
        if ($result) {
            return $this->jsonResponse(['success' => true, 'message' => 'Xóa đơn hàng thành công']);
        }

        return $this->jsonResponse(['success' => false, 'message' => 'Xóa thất bại: ' . $this->orderModel->getError()], 500);
    }
}
