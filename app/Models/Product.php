<?php

require_once __DIR__ . '/../../config/database.php';

class Product
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    /*
    |--------------------------------------------------------------------------
    | Customer / Public Queries
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT
                p.*,
                c.name AS category_name,
                s.store_name AS store_name,
                s.slug AS store_slug
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN seller_profiles s ON p.seller_id = s.id
             WHERE p.status = 'active'
               AND (p.seller_id IS NULL OR EXISTS (SELECT 1 FROM seller_profiles s WHERE s.id=p.seller_id AND s.status='approved'))
             ORDER BY p.created_at DESC"
        );

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                p.*,
                c.name AS category_name,
                s.store_name AS store_name,
                s.slug AS store_slug
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN seller_profiles s ON p.seller_id = s.id
             WHERE p.id = :id
             AND p.status = 'active'
               AND (p.seller_id IS NULL OR EXISTS (SELECT 1 FROM seller_profiles s WHERE s.id=p.seller_id AND s.status='approved'))
             LIMIT 1"
        );

        $stmt->execute([
            'id' => $id
        ]);

        $product = $stmt->fetch();

        return $product ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                p.*,
                c.name AS category_name,
                s.store_name AS store_name,
                s.slug AS store_slug
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN seller_profiles s ON p.seller_id = s.id
             WHERE p.slug = :slug
             AND p.status = 'active'
               AND (p.seller_id IS NULL OR EXISTS (SELECT 1 FROM seller_profiles sp WHERE sp.id=p.seller_id AND sp.status='approved'))
             LIMIT 1"
        );

        $stmt->execute([
            'slug' => $slug
        ]);

        $product = $stmt->fetch();

        return $product ?: null;
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Queries
    |--------------------------------------------------------------------------
    */

    public function getAllForAdmin(): array
    {
        $stmt = $this->db->query(
            "SELECT
                p.*,
                c.name AS category_name
             FROM products p
             LEFT JOIN categories c
                ON p.category_id = c.id
             ORDER BY p.created_at DESC"
        );

        return $stmt->fetchAll();
    }

    public function findByIdForAdmin(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                p.*,
                c.name AS category_name
             FROM products p
             LEFT JOIN categories c
                ON p.category_id = c.id
             WHERE p.id = :id
             LIMIT 1"
        );

        $stmt->execute([
            'id' => $id
        ]);

        $product = $stmt->fetch();

        return $product ?: null;
    }

    public function create(
        string $name,
        string $slug,
        ?string $description,
        float $price,
        ?float $comparePrice,
        ?string $image,
        int $categoryId,
        int $stock,
        string $status = 'active'
    ): int {
        $stmt = $this->db->prepare(
            "INSERT INTO products (
                name,
                slug,
                description,
                price,
                compare_price,
                image,
                category_id,
                stock,
                status
            )
            VALUES (
                :name,
                :slug,
                :description,
                :price,
                :compare_price,
                :image,
                :category_id,
                :stock,
                :status
            )"
        );

        $stmt->execute([
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'price' => $price,
            'compare_price' => $comparePrice,
            'image' => $image,
            'category_id' => $categoryId,
            'stock' => $stock,
            'status' => $status
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $name,
        string $slug,
        ?string $description,
        float $price,
        ?float $comparePrice,
        ?string $image,
        int $categoryId,
        int $stock,
        string $status
    ): bool {
        $stmt = $this->db->prepare(
            "UPDATE products
             SET
                name = :name,
                slug = :slug,
                description = :description,
                price = :price,
                compare_price = :compare_price,
                image = :image,
                category_id = :category_id,
                stock = :stock,
                status = :status
             WHERE id = :id"
        );

        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'price' => $price,
            'compare_price' => $comparePrice,
            'image' => $image,
            'category_id' => $categoryId,
            'stock' => $stock,
            'status' => $status
        ]);
    }

    public function updateStock(int $id, int $stock): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE products
             SET stock = :stock
             WHERE id = :id"
        );

        return $stmt->execute([
            'id' => $id,
            'stock' => $stock
        ]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE products
             SET status = :status
             WHERE id = :id"
        );

        return $stmt->execute([
            'id' => $id,
            'status' => $status
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM products
             WHERE id = :id"
        );

        return $stmt->execute([
            'id' => $id
        ]);
    }

    public function getAllForSeller(int $sellerId): array
    {
        $stmt=$this->db->prepare("SELECT p.*,c.name AS category_name FROM products p
            LEFT JOIN categories c ON c.id=p.category_id WHERE p.seller_id=:seller_id ORDER BY p.created_at DESC");
        $stmt->execute(['seller_id'=>$sellerId]);
        return $stmt->fetchAll();
    }

    public function createForSeller(int $sellerId,array $data): int
    {
        $stmt=$this->db->prepare("INSERT INTO products
            (seller_id,name,slug,description,price,compare_price,image,category_id,stock,status)
            VALUES (:seller_id,:name,:slug,:description,:price,:compare_price,:image,:category_id,:stock,'inactive')");
        $stmt->execute([
            'seller_id'=>$sellerId,
            'name'=>trim($data['name']),
            'slug'=>trim($data['slug']),
            'description'=>trim($data['description'] ?? '') ?: null,
            'price'=>(float)$data['price'],
            'compare_price'=>($data['compare_price'] ?? '') !== '' ? (float)$data['compare_price'] : null,
            'image'=>$data['image'] ?? null,
            'category_id'=>(int)$data['category_id'],
            'stock'=>(int)$data['stock']
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateForSeller(int $sellerId,int $productId,array $data): bool
    {
        $stmt=$this->db->prepare("UPDATE products SET name=:name,slug=:slug,description=:description,
            price=:price,compare_price=:compare_price,image=:image,category_id=:category_id,stock=:stock
            WHERE id=:id AND seller_id=:seller_id");
        return $stmt->execute([
            'id'=>$productId,'seller_id'=>$sellerId,'name'=>trim($data['name']),
            'slug'=>trim($data['slug']),'description'=>trim($data['description'] ?? '') ?: null,
            'price'=>(float)$data['price'],'compare_price'=>($data['compare_price'] ?? '') !== '' ? (float)$data['compare_price'] : null,
            'image'=>$data['image'] ?? null,'category_id'=>(int)$data['category_id'],'stock'=>(int)$data['stock']
        ]);
    }

    public function deleteForSeller(int $sellerId,int $productId): bool
    {
        // Preserve historical order-item links; removing a listing is a soft delete.
        $stmt=$this->db->prepare("UPDATE products SET status='inactive' WHERE id=:id AND seller_id=:seller_id");
        return $stmt->execute(['id'=>$productId,'seller_id'=>$sellerId]);
    }


    public function getBySellerId(int $sellerId): array
    {
        $stmt=$this->db->prepare("SELECT p.*,c.name AS category_name FROM products p
            LEFT JOIN categories c ON c.id=p.category_id
            WHERE p.seller_id=:seller_id AND p.status='active'
            ORDER BY p.created_at DESC");
        $stmt->execute(['seller_id'=>$sellerId]);
        return $stmt->fetchAll();
    }

}
