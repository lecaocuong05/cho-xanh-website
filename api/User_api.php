<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Preflight
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

// Lấy dữ liệu theo method
switch ($method) {
    case 'GET':
        $input = $_GET;
        break;

    case 'POST':
    case 'PUT':
    case 'DELETE':
        $input = json_decode(file_get_contents('php://input'), true);
        break;

    default:
        http_response_code(405);
        echo json_encode([
            'success' => false, 
            'message' => 'Method không hợp lệ']);
        exit;
}

    // LOAD MVC 
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/UserModel.php';

    // TẠO API USER
class ApiUserController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = $this->createUserModel();
    }
    
    private function createUserModel() {
        require_once __DIR__ . '/../models/UserModel.php';
        return new UserModel(); 
    }
    
    // API Register
    public function apiRegister($data) {
        $username = $data['username'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        $confirm_password = $data['confirm_password'] ?? '';
        
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return [
                'success' => false, 
                'message' => 'Không dùng ký tự đặc biệt trong tên.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false, 
                'message' => 'Email không hợp lệ.'];
        }
        if (strlen($password) < 8) {
            return [
                'success' => false, 
                'message' => 'Mật khẩu phải có ít nhất 8 ký tự.'];
        }
        if ($password !== $confirm_password) {
            return [
                'success' => false, 
                'message' => 'Mật khẩu xác nhận không khớp.'];
        }
        
        // GỌI UserModel->register()
        if ($this->userModel->exists($username, $email)) {
            return [
                'success' => false,
                 'message' => 'Tên đăng nhập hoặc email đã tồn tại.'];
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $result = $this->userModel->register($username, $email, $hashedPassword);
        
        if ($result) {
            return [
                'success' => true, 
                'message' => 'Đăng ký thành công!'];
        } else {
            return [
                'success' => false, 
                'message' => 'Đăng ký thất bại: ' . $this->userModel->getError()];
        }
    }

    // API login
    public function apiLogin($data){
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if($username === '' || $password === ''){
            return [
                 'success' => false,
                  'message' => 'Vui lòng điền đầy đủ thông tin.'];
        }
        
        $user = $this->userModel->verifyLogin($username, $password);

        if($user){
            return [
                'success' => true,
                'message' => 'Đăng nhập thành công',
                'data' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role']
                ]
            ];
        } else {
            return[
                'success' => false,
                'message' => 'Sai tên đăng nhập hoặc mật khẩu'
            ];
        }
    }

    // API Xem Profile
    public function apiGetProfile($data){
        $user_id = $data['user_id'] ?? 0;

    if(!$user_id){
        return [
            'success' => false,
            'message' => "Vui lòng nhập id"
        ];
    }

    $user = $this ->userModel->findById($user_id);

    if($user){
        return [
            'success' =>true,
            'data' => $user
        ];
        }else {
            return[
            'success' => false,
            'message' => 'Không tìm thấy user'
        ];
       }
    }

    //API Sửa Profile
    public function apiEditProfile($data){
        $user_id = $data['user_id'] ?? 0;
        $email = $data['email'] ?? '';
        $phone = $data['phone'] ?? '';

        if(!$user_id){
            return [
                'success' => false,
                'message' => "Vui lòng nhập id "
            ];
        }

        $result = $this->userModel->updateProfile($user_id, [
            'email' => $email,
            'phone' => $phone
        ]);

        if($result){
            $user = $this->userModel->findById($user_id);
            return[
                'success' => true,
                'message' => 'Cập nhật thành công',
                'data' => $user
            ];
        } else {
            return[
                'success' => false,
                'message' => 'Cập nhật thất bại'
            ];
        }
    }

    // ĐỔi mật khẩu
   public function apiChangePassword($data){
        $user_id = $data['user_id'] ?? 0 ;
        $current_password = $data['current_password'] ?? '';
        $new_password = $data['new_password'] ?? '';

        if(!$user_id){
            return [
                'success' => false,
                'message' => 'Vui lòng nhập id'
            ];
        }

       $user = $this->userModel->findById($user_id);

if (!$user) {
    return [
        'success' => false,
        'message' => 'Không tìm thấy user'
    ];
}

if (!password_verify($current_password, $user['password'])) {
    return [
        'success' => false,
        'message' => 'Mật khẩu hiện tại không đúng'
    ];
}
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);

        $result = $this ->userModel->updateProfile($user_id, [
            'password' => $hashed
        ]);

        if($result){
            return [
                'success' => true,
                'message' => 'Đổi mật khẩu thành công'
            ] ;
        } else {
            return [
                'success' => false,
                'message' => 'Đổi mật khẩu thất bại'
            ];
        }
   }

}

// CHẠY API 
$apiController = new ApiUserController();
$action = $_GET['action'] ?? '';

$result = [
    'success' => false,
    'message' => 'Action không hợp lệ'
];

switch ($action) {
    case 'register':
        $result = $apiController->apiRegister($input);
        break;
        
    case 'login':
        $result = $apiController->apiLogin($input);
        break;
    
    case 'profile':
        $result = $apiController->apiGetProfile($input);
        break;

    case 'edit_profile':
        $result = $apiController->apiEditProfile($input);
        break;

    case 'change_password':
        $result = $apiController->apiChangePassword($input);
        break;
}
    echo json_encode($result);