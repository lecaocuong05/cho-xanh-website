<?php
require_once __DIR__ . '/../core/Model.php';

class NewsModel extends Model{
    protected $table = 'news';
    public function getAll(){
        $sql = "SELECT n.*, u.username as author_name 
            FROM news n 
            JOIN users u ON n.author_id = u.id 
            ORDER BY n.created_at DESC";
        return $this->conn->query($sql)->fetch_all(MYSQLI_ASSOC); 

    }

    public function addNews($title,$content,$image, $author_id){
        $sql="INSERT INTO news (title , content , image , author_id) VALUES (?, ? ,? ,?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssi",$title,$content,$image,$author_id);
        return $stmt->execute();
    }
}
?>
