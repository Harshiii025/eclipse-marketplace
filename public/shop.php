<?php

session_start();
require_once __DIR__ . '/../app/Helpers/Csrf.php';

require_once __DIR__ . '/../app/Controllers/ProductController.php';

$controller = new ProductController();

$products = $controller->index();
$search = trim($_GET['q'] ?? '');
$categoryFilter = strtolower(trim($_GET['category'] ?? ''));
if ($search !== '') {
    $products = array_values(array_filter($products, static fn($p) => stripos($p['name'], $search) !== false || stripos($p['description'] ?? '', $search) !== false || stripos($p['category'] ?? '', $search) !== false));
}
if ($categoryFilter !== '') {
    $products = array_values(array_filter($products, static fn($p) => trim(preg_replace('/[^a-z0-9]+/','-', strtolower($p['category'] ?? '')), '-') === $categoryFilter));
}

$pageTitle = "Shop | Eclipse";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title><?= htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet" href="assets/css/variables.css">
    <link rel="stylesheet" href="assets/css/reset.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>


<?php include __DIR__ . '/partials/navbar.php'; ?>


<main class="shop-page">


    <!-- =========================================
         SHOP HERO
    ========================================== -->

    <section class="shop-hero">

        <div class="shop-hero-content">

            <p class="eyebrow">
                ECLIPSE COLLECTION
            </p>

            <h1>
                Find Your<br>
                Next Essential.
            </h1>

            <p>
                Explore carefully selected pieces designed
                for everyday confidence.
            </p>

        </div>

    </section>



    <!-- =========================================
         SHOP CONTENT
    ========================================== -->

    <section class="shop-content">


        <!-- =====================================
             SIDEBAR / FILTERS
        ====================================== -->

        <aside class="shop-sidebar">

            <div class="shop-filter">

                <h3>
                    Category
                </h3>

                <a href="shop.php" class="shop-category <?= $categoryFilter === '' ? 'active' : ''; ?>" data-category="all">All</a>
<?php require_once __DIR__ . '/../app/Models/Category.php'; foreach ((new Category())->getAll() as $category): ?>
<a href="shop.php?category=<?= urlencode($category['slug']); ?>" class="shop-category <?= $categoryFilter === $category['slug'] ? 'active' : ''; ?>" data-category="<?= htmlspecialchars($category['slug']); ?>"><?= htmlspecialchars($category['name']); ?></a>
<?php endforeach; ?>

            </div>

        </aside>



        <!-- =====================================
             PRODUCTS SECTION
        ====================================== -->

        <div class="shop-products">


            <!-- PRODUCTS HEADER -->

            <div class="shop-products-header">
                <form class="shop-search-form" method="GET" action="shop.php"><input type="search" name="q" value="<?= htmlspecialchars($search); ?>" placeholder="Search products..." aria-label="Search products"><button type="submit">Search</button></form>

                <p id="product-count">
                    <?= count($products); ?> Products
                </p>


                <select id="sort-products">

                    <option value="featured">
                        Featured
                    </option>

                    <option value="newest">
                        Newest
                    </option>

                    <option value="price-low">
                        Price: Low to High
                    </option>

                    <option value="price-high">
                        Price: High to Low
                    </option>

                </select>

            </div>



            <!-- =================================
                 PRODUCT GRID
            ================================== -->

            <div
                class="product-grid"
                id="product-grid"
            >


                <?php foreach ($products as $product): ?>


                    <article
                        class="product-card"
                        data-category="<?= htmlspecialchars(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($product['category'] ?? '')), '-')); ?>" data-created="<?= strtotime($product['created_at'] ?? 'now'); ?>"
                    >


                        <!-- PRODUCT IMAGE -->

                        <a
                            href="product.php?id=<?= (int) $product['id']; ?>"
                            class="product-image-link"
                        >

                            <div class="product-image">


                                <?php if (!empty($product['image'])): ?>

                                    <img
                                        src="<?= htmlspecialchars($product['image']); ?>"
                                        alt="<?= htmlspecialchars($product['name']); ?>"
                                    >

                                <?php else: ?>

                                    <div class="product-image-placeholder">
                                        IMAGE
                                    </div>

                                <?php endif; ?>


                            </div>

                        </a>



                        <!-- PRODUCT INFORMATION -->

                        <div class="product-info">


                            <h3>

                                <a
                                    href="product.php?id=<?= (int) $product['id']; ?>"
                                >
                                    <?= htmlspecialchars($product['name']); ?>
                                </a>

                            </h3>


                            <p>
                                <?= htmlspecialchars(
                                    $product['category'] ?? ''
                                ); ?>
                                <?php if (!empty($product['store_name'])): ?> · <a href="store.php?slug=<?= urlencode($product['store_slug']); ?>"><?= htmlspecialchars($product['store_name']); ?></a><?php endif; ?>
                            </p>


                            <span class="product-price">

                                ₹<?= number_format(
                                    (float) $product['price']
                                ); ?>

                            </span>



                            <!-- ADD TO CART -->

                            <form
                                action="add-to-cart.php"
                                method="POST"
                            >

                                <?= Csrf::field(); ?>
                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int) $product['id']; ?>"
                                >


                                <button
                                    type="submit"
                                    class="add-to-cart-btn"
                                    <?= (int)$product['stock'] < 1 ? 'disabled' : ''; ?>
                                >
                                    <?= (int)$product['stock'] > 0 ? 'Add to Cart' : 'Sold Out'; ?>
                                </button>

                            </form>


                        </div>


                    </article>


                <?php endforeach; ?>


            </div>

        </div>

    </section>

</main>



<?php include __DIR__ . '/partials/footer.php'; ?>


<script src="assets/js/shop.js"></script>

</body>

</html>