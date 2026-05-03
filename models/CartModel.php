<?php
require_once __DIR__.'/../core/Model.php';

class CartModel extends Model {
    protected $table = 'cart_items';

    public function getOrCreateCart($user_id) {
        $user_id = intval($user_id);
        $sql = "SELECT id FROM carts WHERE user_id = $user_id LIMIT 1";
        $result = $this->conn->query($sql);

        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc()['id'];
        }

        $this->conn->query("INSERT INTO carts (user_id) VALUES ($user_id)");
        return $this->conn->insert_id;
    }

    public function addItem($cart_id, $product_id, $quantity) {
        $cart_id = intval($cart_id);
        $product_id = intval($product_id);
        $quantity = intval($quantity);

        $sql = "SELECT id, quantity FROM cart_items WHERE cart_id = $cart_id AND product_id = $product_id";
        $result = $this->conn->query($sql);

        if ($result && $result->num_rows > 0) {
            $item = $result->fetch_assoc();
            $new_quantity = $item['quantity'] + $quantity;
            return $this->conn->query("UPDATE cart_items SET quantity = $new_quantity WHERE id = " . $item['id']);
        }

        
        $sql_insert = "INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ($cart_id, $product_id, $quantity)";
        return $this->conn->query($sql_insert);
    }

    public function updateQuantity($cart_item_id, $quantity) {
        $id = intval($cart_item_id);
        $qty = intval($quantity);
       
        $sql = "UPDATE cart_items SET quantity = $qty WHERE id = $id";
        return $this->conn->query($sql);
    }

    public function removeItem($id) {
        $id = intval($id);
        $sql = "DELETE FROM cart_items WHERE id = $id";
        return $this->conn->query($sql);
    }

    public function getItems($cart_id) {
        $cart_id = intval($cart_id);
        $sql = "SELECT ci.id AS cart_item_id, ci.product_id, ci.quantity, p.name, p.price, p.image 
                FROM cart_items ci 
                JOIN products p ON ci.product_id = p.id 
                WHERE ci.cart_id = $cart_id";
        
        $result = $this->conn->query($sql);
        $data = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        return $data;
    }
  public function getCartItems($cart_id) {
    // 1. Ép kiểu $cart_id về số nguyên (chống hack SQL Injection tuyệt đối)
    $safe_cart_id = intval($cart_id);
    
    // 2. Viết câu SQL nối chuỗi trực tiếp
    $sql = "SELECT ci.id, ci.product_id, ci.quantity, p.name, p.price
            FROM cart_items ci 
            JOIN products p ON ci.product_id = p.id 
            WHERE ci.cart_id = $safe_cart_id";
    
    // 3. Chạy trực tiếp bằng hàm query (bỏ qua prepare)
    $result = $this->db->query($sql);
    
    // 4. Kiểm tra và trả về
    if ($result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    } else {
        // Nếu vẫn lỗi, nó sẽ in thẳng ra màn hình
        die("Lỗi truy vấn: " . $this->db->error);
        return [];
    }
}
public function getCartTotal($cart_id) {
    // Ép kiểu an toàn giống hàm trước
    $safe_cart_id = intval($cart_id);
    
    // Câu lệnh SQL: Nối bảng cart_items với bảng products để nhân (số lượng * giá tiền)
    // LƯU Ý: Đảm bảo bảng sản phẩm của bạn tên là 'products' và cột giá là 'price'
    $sql = "SELECT SUM(ci.quantity * p.price) as total_price 
            FROM cart_items ci 
            JOIN products p ON ci.product_id = p.id 
            WHERE ci.cart_id = $safe_cart_id";
            
    $result = $this->db->query($sql);
    
    if ($result) {
        $row = $result->fetch_assoc();
        // Trả về tổng tiền, nếu null (giỏ hàng trống) thì trả về 0
        return $row['total_price'] ? $row['total_price'] : 0;
    } else {
        // Báo lỗi nếu câu SQL sai
        die("Lỗi tính tổng tiền: " . $this->db->error);
    }
}
public function clearCart($cart_id) {
    $safe_cart_id = intval($cart_id);
    $sql = "DELETE FROM cart_items WHERE cart_id = $safe_cart_id";
    return $this->db->query($sql);
}

public function removeByProduct($cart_id, $product_id) {
    $cart_id = intval($cart_id);
    $product_id = intval($product_id);

    $sql = "DELETE FROM cart_items 
            WHERE cart_id = $cart_id AND product_id = $product_id";

    return $this->conn->query($sql);
}
}