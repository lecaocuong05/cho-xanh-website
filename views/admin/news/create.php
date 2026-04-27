<div class="container mt-4">
    <h2>Thêm Tin Tức Mới</h2>
    
   <form method="POST" action="index.php?page=news_add" enctype="multipart/form-data">
        
        <div class="form-group mb-3">
            <label class="font-weight-bold">Tiêu đề tin tức</label>
            <input type="text" name="title" class="form-control" required placeholder="Nhập tiêu đề...">
        </div>

        <div class="form-group mb-3">
            <label class="font-weight-bold">Ảnh đại diện</label>
            <input type="file" name="image" class="form-control-file" accept="image/*">
        </div>

        <div class="form-group mb-3">
            <label class="font-weight-bold">Nội dung</label>
            <textarea name="content" class="form-control" rows="8" required placeholder="Viết nội dung bài viết vào đây..."></textarea>
        </div>

        <button type="submit" class="btn btn-success">Đăng tin</button>
        <a href="index.php?page=admin_news" class="btn btn-secondary">Hủy</a>
        
    </form>
</div>
