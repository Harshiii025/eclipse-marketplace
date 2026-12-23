<?php
require_once __DIR__ . '/../../config/database.php';

class Seller
{
    private PDO $db;
    public function __construct(){ $this->db=(new Database())->connect(); }

    public function findByUserId(int $userId): ?array
    {
        $stmt=$this->db->prepare("SELECT * FROM seller_profiles WHERE user_id=:user_id LIMIT 1");
        $stmt->execute(['user_id'=>$userId]);
        return $stmt->fetch() ?: null;
    }

    public function apply(int $userId,array $data): int
    {
        $name=trim((string)($data['store_name'] ?? ''));
        $slug=strtolower(trim((string)($data['slug'] ?? '')));
        $slug=preg_replace('/[^a-z0-9]+/','-',$slug);
        $slug=trim($slug,'-');
        if($name==='' || $slug==='') throw new InvalidArgumentException('Store name and store URL are required.');
        $stmt=$this->db->prepare("INSERT INTO seller_profiles
            (user_id,store_name,slug,description,phone,address,city,state,status)
            VALUES (:user_id,:store_name,:slug,:description,:phone,:address,:city,:state,'pending')");
        $stmt->execute([
            'user_id'=>$userId,'store_name'=>$name,'slug'=>$slug,
            'description'=>trim((string)($data['description'] ?? '')) ?: null,
            'phone'=>trim((string)($data['phone'] ?? '')) ?: null,
            'address'=>trim((string)($data['address'] ?? '')) ?: null,
            'city'=>trim((string)($data['city'] ?? '')) ?: null,
            'state'=>trim((string)($data['state'] ?? '')) ?: null
        ]);
        $sellerId=(int)$this->db->lastInsertId();
        $update=$this->db->prepare("UPDATE users SET role='seller' WHERE id=:id");
        $update->execute(['id'=>$userId]);
        return $sellerId;
    }


    public function updateProfile(int $sellerId,int $userId,array $data): bool
    {
        $name=trim((string)($data['store_name'] ?? ''));
        $slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower((string)($data['slug'] ?? ''))),'-');
        if($name===''||$slug==='') throw new InvalidArgumentException('Store name and URL are required.');
        $stmt=$this->db->prepare("UPDATE seller_profiles SET store_name=:name,slug=:slug,description=:description,
            phone=:phone,address=:address,city=:city,state=:state WHERE id=:id AND user_id=:user_id");
        return $stmt->execute([
            'name'=>$name,'slug'=>$slug,'description'=>trim((string)($data['description'] ?? '')) ?: null,
            'phone'=>trim((string)($data['phone'] ?? '')) ?: null,'address'=>trim((string)($data['address'] ?? '')) ?: null,
            'city'=>trim((string)($data['city'] ?? '')) ?: null,'state'=>trim((string)($data['state'] ?? '')) ?: null,
            'id'=>$sellerId,'user_id'=>$userId
        ]);
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt=$this->db->prepare("SELECT * FROM seller_profiles WHERE slug=:slug AND status='approved' LIMIT 1");
        $stmt->execute(['slug'=>$slug]);
        return $stmt->fetch() ?: null;
    }

    public function orders(int $sellerId): array
    {
        $stmt=$this->db->prepare("SELECT o.id,o.order_number,o.status,o.payment_status,o.created_at,
            u.name AS customer_name,COUNT(oi.id) AS item_count,SUM(oi.subtotal) AS seller_total,
            GROUP_CONCAT(oi.product_name SEPARATOR ', ') AS products
            FROM order_items oi JOIN orders o ON o.id=oi.order_id
            JOIN products p ON p.id=oi.product_id LEFT JOIN users u ON u.id=o.user_id
            WHERE p.seller_id=:seller_id GROUP BY o.id ORDER BY o.created_at DESC");
        $stmt->execute(['seller_id'=>$sellerId]);
        return $stmt->fetchAll();
    }

    public function all(): array
    {
        return $this->db->query("SELECT s.*,u.name AS owner_name,u.email AS owner_email
            FROM seller_profiles s JOIN users u ON u.id=s.user_id ORDER BY s.created_at DESC")->fetchAll();
    }

    public function updateStatus(int $id,string $status): bool
    {
        if(!in_array($status,['pending','approved','rejected','suspended'],true)) return false;
        $stmt=$this->db->prepare("UPDATE seller_profiles SET status=:status WHERE id=:id");
        return $stmt->execute(['status'=>$status,'id'=>$id]);
    }
}
