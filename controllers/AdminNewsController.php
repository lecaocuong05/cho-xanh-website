<?php
require_once __DIR__ . '/../core/AdminController.php';
require_once __DIR__ . '/../core/Database.php';

class AdminNewsController extends AdminController{
    private function uploadImage($file){
        if(isset($file) && $file['error'] === 0){
            $name = time() . '_' . basename($file['name']);
            $targetDir = 'public/images/news/';

            if(!is_dir($targetDir)){
                mkdir($targetDir, 0777 , true);
            }

            $targetPath = $targetDir . $name;

            if(move_uploaded_file($file['tmp_name'],$targetPath)){
                return $name;
            }
        }
        return "default.jpg";
    }
    public function index(){
        $response=$this->callAPI("GET", "http://localhost/NHOM8-WEB/ChoXanh-main/api/News_api.php?action=list");
        
        $news= $response['data'] ?? [];
        $this->view('admin/news/index', ['news'=>$news]);

    }
    
    public function create(){
        $method=$_SERVER['REQUEST_METHOD']??'GET';
        
        if($method ==='POST'){
           echo"vào được controller";
            $title=$this->post('title');
            $content=$this->post('content');
            $author_id=$_SESSION['user']['id']?? 1;
            $imageName=$this->uploadImage($_FILES['image']);
           

           $this->callAPI("POST", "http://localhost/NHOM8-WEB/ChoXanh-main/api/News_api.php?action=add", [
                'title'=>$title,
                'content'=>$content,
                'image'=>$imageName,
                'author_id'=>$author_id 

            ]);
           
            $this->redirect('index.php?page=admin_news');

        }
        $this->view('admin/news/create');
    }
    public function delete(){
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $delete_id = $this->post('delete_id');

            if($delete_id){
               $url = "http://localhost/NHOM8-WEB/ChoXanh-main/api/News_api.php?action=delete&id=" . $delete_id;
                $this->callAPI("POST", $url);
            }
        }
        $this->redirect('index.php?page=admin_news');
    }
}
?>