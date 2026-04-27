<?php
require_once __DIR__ . '/../core/Api.php';
require_once __DIR__ . '/../models/NewsModel.php';

class NewsApi extends Api{
    private $newsModel;

    public function __construct()
    {
        parent::__construct();
        $this->newsModel = new NewsModel();

    }
    public function handleRequest(){
        $action = $this->getParam('action');

        switch($action){
            case 'list':
                $this->response(true,$this->newsModel->getAll());
                break;

            case 'add':
                $title = $this->input['title']??'';
                $content = $this->input['content']??'';
                $image = $this->input['image']??null;
                $author_id = $this->input['author_id']??0;

                if(!empty($title)&& !empty($content) && $author_id > 0){
                    $success = $this->newsModel->addNews($title,$content,$image,$author_id);
                    $this->response($success,[],$success ? "thêm tin tức thành công" : "lỗi thêm tin tức");

                }else{
                    $this->response(false,[],"vui lòng nhập đầy đủ thông tin");
                }
                break;

                case 'delete':
                    $id = $this->getParam('id');
                    if($id){
                        $success = $this->newsModel->delete($id);
                        $this->response($success,[],$success ? "xóa tin tức thành công" : "lỗi xóa tin tức");
                    }else{
                        $this->response(false,[],"không tìm thấy id tin tức");
                    }
                    break;

                default:
                    $this->response(false,[],"hành động không hợp lệ");
                    break;
        }
    }
}
$api = new NewsApi();
$api->handleRequest();
?>