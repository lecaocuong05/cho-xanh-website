<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTION');
header('Access-Control-Allow-Headers: Content-Type');

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS'){
    exit(0);
}

require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../models/PartnerModel.php';

$controller = new ApiPartnerController();
$method = $_SERVER['REQUEST_METHOD'];

// lấy data JSON 
$data = json_decode(file_get_contents("php://input"), true);

class ApiPartnerController {
    private $partnerModel;
    public function __construct(){
        $this ->partnerModel = new PartnerModel();
    }

    //Lấy tất cả đối tác
    public function getList(){
        $data = $this->partnerModel->getAllPartners();
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    }

    // Lấy 1 đối tác
    public function getOne($id){
           $data = $this->partnerModel->getPartner($id);

        if($data){
            echo json_encode([
                'success' => true,
                'data' => $data
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => "Không tìm thấy đối tác"
            ]);
        }
    }

    //Thêm đối tác
    public function add($data){
        if(empty($data['name'])){
            echo json_encode([
                'success' =>false,
                'message' => "Tên không được để trống"
            ]);
            return;
        }

        $return = $this ->partnerModel->addPartner( 
            $data['name'],
            $data['description'] ?? ''
        );

        echo json_encode([
            'success' => $return ? true : false
        ]);
    }

    // Sửa đối tác
    public function update($data){
        if(empty($data['id']) || empty($data['name'])){
            echo json_encode([
                'success' => false,
                'message' => 'Thiếu id hoặc tên đối tác'
            ]);
            return;
        }

        $result = $this ->partnerModel->updatePartner(
            $data['id'],
            $data['name'],
            $data['description'] ?? ''
        );

        echo json_encode([
            'success' => $result ? true : false
        ]);
    }

    // DELETE đối tác
    public function delete($data){
        if(empty($data['id'])){
            echo json_encode([
                'success' => false,
                'message' => 'Vui lòng nhập id cần xóa'
            ]);
            return;
        }

        $return = $this ->partnerModel->deletePartner(
            $data['id']
        );

        echo json_encode([
            'success' => $return ? true : false
        ]);
    }
}
    
switch ($method) {

  case 'GET':
    if (isset($_GET['id'])) {
        $controller->getOne($_GET['id']);
    } else {
        $controller->getList();
    }
    break;

case 'POST':
    $controller->add($data);
    break;

    case 'PUT':
        $controller->update($data);
        break;

    case 'DELETE':
        $controller->delete($data);
        break;

    default:
        echo json_encode([
            'success' => false,
            'message' => 'Method không hợp lệ'
        ]);
        break;
}
?>
