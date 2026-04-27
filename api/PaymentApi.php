<?php
require_once __DIR__ . '/../core/Controller.php';

/**
 * API Chuyên xử lý thanh toán (Độc lập)
 */
class PaymentApi extends Controller {
    private $orderModel;

    public function __construct() {
        parent::__construct();
        // Gọi OrderModel ra để dùng chung với hệ thống cũ
        $this->orderModel = $this->model('OrderModel'); 
    }

    /**
     * 1. API: Nhận ID Đơn hàng và trả về Link quét mã VNPay
     */
    public function createVnpayUrl() {
        if (!$this->isLoggedIn()) {
            return $this->jsonResponse(['success' => false, 'message' => 'Vui lòng đăng nhập'], 401);
        }

        // Lấy order_id do giao diện gửi lên
        $order_id = intval($this->requestData('order_id', 0));

        if ($order_id <= 0) {
            return $this->jsonResponse(['success' => false, 'message' => 'ID đơn hàng không hợp lệ'], 400);
        }

        $order = $this->orderModel->findById($order_id);
        if (!$order) {
            return $this->jsonResponse(['success' => false, 'message' => 'Không tìm thấy đơn hàng'], 404);
        }

        // --- CẤU HÌNH VNPAY (Thay bằng mã thực tế của bạn) ---
        $vnp_TmnCode = "YOUR_TMN_CODE"; 
        $vnp_HashSecret = "YOUR_HASH_SECRET"; 
        $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html"; 
        // Link khách quay lại sau khi thanh toán xong
        $vnp_Returnurl = "http://localhost/NHOM8-WEB/ChoXanh-main/api/index.php?page=lichsu";

        $vnp_TxnRef = $order_id . '_' . time(); 
        $vnp_Amount = $order['total_amount'] * 100; 
        
        $inputData = array(
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_Amount" => $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $_SERVER['REMOTE_ADDR'],
            "vnp_Locale" => "vn",
            "vnp_OrderInfo" => "Thanh toan don hang " . $order_id,
            "vnp_OrderType" => "billpayment",
            "vnp_ReturnUrl" => $vnp_Returnurl,
            "vnp_TxnRef" => $vnp_TxnRef
        );

        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }

        $vnp_Url = $vnp_Url . "?" . $query;
        if (isset($vnp_HashSecret)) {
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        }

        // Trả về JSON chứa link VNPay
        return $this->jsonResponse(['success' => true, 'payment_url' => $vnp_Url]);
    }

    /**
     * 2. API: Chờ VNPay gọi về để cập nhật trạng thái đã thanh toán
     */
    public function vnpayIpn() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            echo json_encode(['RspCode' => '99', 'Message' => 'Invalid HTTP Method']);
            return;
        }

        $inputData = array();
        foreach ($_GET as $key => $value) {
            if (substr($key, 0, 4) == "vnp_") {
                $inputData[$key] = $value;
            }
        }

        $vnp_SecureHash = $inputData['vnp_SecureHash'] ?? '';
        unset($inputData['vnp_SecureHash']);
        unset($inputData['vnp_SecureHashType']);
        ksort($inputData);
        
        $vnp_HashSecret = "YOUR_HASH_SECRET"; // Thay mã bí mật của bạn
        $hashData = "";
        foreach ($inputData as $key => $value) {
            $hashData .= urlencode($key) . "=" . urlencode($value) . '&';
        }
        $hashData = rtrim($hashData, '&');
        $secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

        $txnRef = $inputData['vnp_TxnRef'] ?? '';
        $orderId = intval(explode('_', $txnRef)[0]); 

        if ($secureHash == $vnp_SecureHash) {
            if ($inputData['vnp_ResponseCode'] == '00') {
                // Đã nhận được tiền -> Cập nhật trạng thái
                $this->orderModel->updateStatus($orderId, 'paid');
                echo json_encode(['RspCode' => '00', 'Message' => 'Confirm Success']);
            } else {
                echo json_encode(['RspCode' => '01', 'Message' => 'Order failed']);
            }
        } else {
            echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }
    }
}