<?php

require_once __DIR__ . '/../../config/database.php';

class Order
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function placeOrder(int $userId, array $cart, array $shipping): string
    {
        if ($userId <= 0 || empty($cart)) {
            throw new RuntimeException('Your cart is empty.');
        }

        $required = ['name','phone','address','city','state','pincode'];
        foreach ($required as $field) {
            if (trim((string)($shipping[$field] ?? '')) === '') {
                throw new InvalidArgumentException('Please complete all shipping details.');
            }
        }

        if (!preg_match('/^[0-9+\-\s]{8,16}$/', $shipping['phone'])) {
            throw new InvalidArgumentException('Please enter a valid phone number.');
        }
        if (!preg_match('/^[0-9]{6}$/', $shipping['pincode'])) {
            throw new InvalidArgumentException('Please enter a valid 6-digit pincode.');
        }

        $this->db->beginTransaction();
        try {
            $subtotal = 0.0;
            $items = [];
            $productQuery = $this->db->prepare(
                "SELECT p.id,p.name,p.price,p.image,p.stock,p.status,c.name AS category_name
                 FROM products p LEFT JOIN categories c ON c.id=p.category_id
                 WHERE p.id=:id FOR UPDATE"
            );

            foreach ($cart as $cartItem) {
                $productId = (int)($cartItem['id'] ?? 0);
                $quantity = (int)($cartItem['quantity'] ?? 1);
                $size = strtoupper(trim((string)($cartItem['size'] ?? 'M')));
                if ($productId <= 0 || $quantity < 1 || $quantity > 20) {
                    throw new RuntimeException('A cart item has invalid quantity. Please review your cart.');
                }

                $productQuery->execute(['id' => $productId]);
                $product = $productQuery->fetch();
                if (!$product || $product['status'] !== 'active') {
                    throw new RuntimeException('A product in your cart is no longer available.');
                }
                if ((int)$product['stock'] < $quantity) {
                    throw new RuntimeException($product['name'] . ' does not have enough stock.');
                }

                $lineTotal = (float)$product['price'] * $quantity;
                $subtotal += $lineTotal;
                $items[] = [
                    'id' => $productId,
                    'name' => $product['name'],
                    'price' => (float)$product['price'],
                    'image' => $product['image'],
                    'size' => $size,
                    'quantity' => $quantity,
                    'subtotal' => $lineTotal
                ];
            }

            $shippingFee = $subtotal >= 1999 ? 0.0 : 99.0;
            $total = $subtotal + $shippingFee;
            $orderNumber = 'ECL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $insertOrder = $this->db->prepare(
                "INSERT INTO orders
                 (user_id,order_number,subtotal,shipping_fee,discount,total,status,payment_method,payment_status,
                  shipping_name,shipping_phone,shipping_address,shipping_city,shipping_state,shipping_pincode,notes)
                 VALUES
                 (:user_id,:order_number,:subtotal,:shipping_fee,0,:total,'pending','cod','pending',
                  :shipping_name,:shipping_phone,:shipping_address,:shipping_city,:shipping_state,:shipping_pincode,:notes)"
            );
            $insertOrder->execute([
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'shipping_name' => trim($shipping['name']),
                'shipping_phone' => trim($shipping['phone']),
                'shipping_address' => trim($shipping['address']),
                'shipping_city' => trim($shipping['city']),
                'shipping_state' => trim($shipping['state']),
                'shipping_pincode' => trim($shipping['pincode']),
                'notes' => trim((string)($shipping['notes'] ?? '')) ?: null
            ]);
            $orderId = (int)$this->db->lastInsertId();

            $insertItem = $this->db->prepare(
                "INSERT INTO order_items (order_id,product_id,product_name,product_price,product_image,size,quantity,subtotal)
                 VALUES (:order_id,:product_id,:product_name,:product_price,:product_image,:size,:quantity,:subtotal)"
            );
            $decrementStock = $this->db->prepare(
                "UPDATE products SET stock=stock-:qty WHERE id=:id AND stock>=:available"
            );
            foreach ($items as $item) {
                $insertItem->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'product_price' => $item['price'],
                    'product_image' => $item['image'],
                    'size' => $item['size'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal']
                ]);
                $decrementStock->execute(['qty' => $item['quantity'], 'available' => $item['quantity'], 'id' => $item['id']]);
                if ($decrementStock->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed while placing the order. Please try again.');
                }
            }

            $this->db->commit();
            return $orderNumber;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function getAllForAdmin(): array
    {
        $stmt = $this->db->query("SELECT o.*,u.name AS customer_name,u.email AS customer_email
            FROM orders o LEFT JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC");
        return $stmt->fetchAll();
    }

    public function findByIdForAdmin(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT o.*,u.name AS customer_name,u.email AS customer_email
            FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=:id LIMIT 1");
        $stmt->execute(['id'=>$id]);
        return $stmt->fetch() ?: null;
    }

    public function getItems(int $orderId): array
    {
        $stmt = $this->db->prepare("SELECT oi.*,oi.product_image AS product_image
            FROM order_items oi WHERE oi.order_id=:order_id ORDER BY oi.id ASC");
        $stmt->execute(['order_id'=>$orderId]);
        return $stmt->fetchAll();
    }


    public function cancelByUser(int $orderId,int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt=$this->db->prepare("SELECT status,payment_status FROM orders WHERE id=:id AND user_id=:user_id FOR UPDATE");
            $stmt->execute(['id'=>$orderId,'user_id'=>$userId]);
            $orderState=$stmt->fetch();
            if (!$orderState || !in_array($orderState['status'],['pending','confirmed'],true) || $orderState['payment_status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }
            $items=$this->db->prepare("SELECT product_id,quantity FROM order_items WHERE order_id=:id AND product_id IS NOT NULL");
            $items->execute(['id'=>$orderId]);
            $restore=$this->db->prepare("UPDATE products SET stock=stock+:quantity WHERE id=:product_id");
            foreach($items->fetchAll() as $item) $restore->execute(['quantity'=>$item['quantity'],'product_id'=>$item['product_id']]);
            $update=$this->db->prepare("UPDATE orders SET status='cancelled' WHERE id=:id AND user_id=:user_id");
            $update->execute(['id'=>$orderId,'user_id'=>$userId]);
            $this->db->commit();
            return $update->rowCount()===1;
        } catch(Throwable $error) {
            if($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function updateStatus(int $id,string $status): bool
    {
        $allowed=['pending','confirmed','processing','shipped','delivered','cancelled'];
        if (!in_array($status,$allowed,true)) return false;
        $this->db->beginTransaction();
        try {
            $current=$this->db->prepare("SELECT status,payment_status FROM orders WHERE id=:id FOR UPDATE");
            $current->execute(['id'=>$id]);
            $currentOrder=$current->fetch();
            if (!$currentOrder) { $this->db->rollBack(); return false; }
            $oldStatus=$currentOrder['status'];
            if ($oldStatus === 'cancelled' && $status !== 'cancelled') { $this->db->rollBack(); return false; }
            if ($status === 'cancelled' && (in_array($oldStatus, ['shipped','delivered'], true) || $currentOrder['payment_status'] !== 'pending')) { $this->db->rollBack(); return false; }
            if ($status === 'cancelled' && $oldStatus !== 'cancelled') {
                $items=$this->db->prepare("SELECT product_id,quantity FROM order_items WHERE order_id=:id AND product_id IS NOT NULL");
                $items->execute(['id'=>$id]);
                $restore=$this->db->prepare("UPDATE products SET stock=stock+:quantity WHERE id=:product_id");
                foreach ($items->fetchAll() as $item) $restore->execute(['quantity'=>$item['quantity'],'product_id'=>$item['product_id']]);
            }
            $stmt=$this->db->prepare("UPDATE orders SET status=:status WHERE id=:id");
            $stmt->execute(['id'=>$id,'status'=>$status]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function updatePaymentStatus(int $id,string $paymentStatus): bool
    {
        $allowed=['pending','paid','failed','refunded'];
        if (!in_array($paymentStatus,$allowed,true)) return false;
        $stmt=$this->db->prepare("UPDATE orders SET payment_status=:payment_status WHERE id=:id");
        return $stmt->execute(['id'=>$id,'payment_status'=>$paymentStatus]);
    }

    public function getTotalOrders(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    }

    public function getTotalRevenue(): float
    {
        return (float)$this->db->query("SELECT COALESCE(SUM(total),0) FROM orders
            WHERE payment_status='paid' AND status!='cancelled'")->fetchColumn();
    }

    public function getPendingOrders(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM orders
            WHERE status IN ('pending','confirmed','processing')")->fetchColumn();
    }

    public function getDeliveredOrders(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn();
    }

    public function getRecentOrders(int $limit=5): array
    {
        $limit=max(1,min($limit,20));
        return $this->db->query("SELECT o.id,o.order_number,o.total,o.status,o.payment_status,o.created_at,
            u.name AS customer_name FROM orders o LEFT JOIN users u ON o.user_id=u.id
            ORDER BY o.created_at DESC LIMIT {$limit}")->fetchAll();
    }

    public function getByUserId(int $userId): array
    {
        $stmt=$this->db->prepare("SELECT * FROM orders WHERE user_id=:user_id ORDER BY created_at DESC");
        $stmt->execute(['user_id'=>$userId]);
        return $stmt->fetchAll();
    }

    public function findByUserId(int $orderId,int $userId): ?array
    {
        $stmt=$this->db->prepare("SELECT * FROM orders WHERE id=:id AND user_id=:user_id LIMIT 1");
        $stmt->execute(['id'=>$orderId,'user_id'=>$userId]);
        return $stmt->fetch() ?: null;
    }
}
