<?php
session_start();
include 'backend/db.php';

// Initialize shopping cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    $cart_message = "Product added to cart successfully!";
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$brand_filter = $_GET['brand'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'name_asc';

// Build WHERE clause
$where_conditions = ['p.is_active = true'];
$params = [];

if ($search) {
    $where_conditions[] = "(p.product_name ILIKE :search OR p.description ILIKE :search OR p.brand ILIKE :search)";
    $params[':search'] = "%$search%";
}

if ($category_filter) {
    $where_conditions[] = "p.category_id = :category";
    $params[':category'] = $category_filter;
}

if ($brand_filter) {
    $where_conditions[] = "p.brand ILIKE :brand";
    $params[':brand'] = "%$brand_filter%";
}

if ($min_price) {
    $where_conditions[] = "p.price >= :min_price";
    $params[':min_price'] = $min_price;
}

if ($max_price) {
    $where_conditions[] = "p.price <= :max_price";
    $params[':max_price'] = $max_price;
}

// Build ORDER BY clause
$order_clause = match($sort) {
    'name_asc' => 'p.product_name ASC',
    'name_desc' => 'p.product_name DESC',
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'newest' => 'p.created_at DESC',
    default => 'p.product_name ASC'
};

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get products
$products_query = "
    SELECT p.*, pc.category_name 
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    $where_clause
    ORDER BY $order_clause
";

$products_stmt = $conn->prepare($products_query);
$products_stmt->execute($params);
$products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$categories_stmt = $conn->query("SELECT * FROM product_categories ORDER BY category_name");
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get brands for filter
$brands_stmt = $conn->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND is_active = true ORDER BY brand");
$brands = $brands_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get cart count
$cart_count = array_sum($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eyewear Products - VisionPlus</title>
    <link href="dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#64748b',
                        accent: '#0ea5e9'
                    }
                }
            }
        }
    </script>
    <style>
        .product-card {
            transition: all 0.3s ease;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50">

<?php include 'include/navbar.php'; ?>

<!-- Cart Success Message -->
<?php if (isset($cart_message)): ?>
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mx-4 my-4" role="alert">
    <div class="flex">
        <div class="py-1"><i class="fas fa-shopping-cart mr-2"></i></div>
        <div><?= htmlspecialchars($cart_message) ?></div>
    </div>
</div>
<?php endif; ?>

<div class="container mx-auto px-4 py-8">
    
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Eyewear Collection</h1>
            <p class="text-gray-600 mt-2">Discover premium eyewear for every style and need</p>
        </div>
        <div class="flex items-center space-x-4">
            <button onclick="toggleFilters()" class="lg:hidden bg-primary text-white px-4 py-2 rounded-lg">
                <i class="fas fa-filter mr-2"></i>Filters
            </button>
            <a href="cart.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition relative">
                <i class="fas fa-shopping-cart mr-2"></i>Cart
                <?php if ($cart_count > 0): ?>
                <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-6 w-6 flex items-center justify-center">
                    <?= $cart_count ?>
                </span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        
        <!-- Filters Sidebar -->
        <div id="filters" class="lg:w-1/4 space-y-6 lg:block hidden">
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <h3 class="text-lg font-semibold mb-4">Filters</h3>
                
                <form method="GET" class="space-y-4">
                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Search products..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>

                    <!-- Category Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" <?= $category_filter == $category['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Brand Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Brand</label>
                        <select name="brand" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="">All Brands</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= htmlspecialchars($brand) ?>" <?= $brand_filter == $brand ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($brand) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Price Range -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price Range</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" value="<?= htmlspecialchars($min_price) ?>" 
                                   placeholder="Min" min="0"
                                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                            <input type="number" name="max_price" value="<?= htmlspecialchars($max_price) ?>" 
                                   placeholder="Max" min="0"
                                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                    </div>

                    <!-- Sort -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Sort By</label>
                        <select name="sort" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                            <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
                            <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Price Low to High</option>
                            <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Price High to Low</option>
                            <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-primary text-white py-2 rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i>Apply Filters
                    </button>
                    
                    <a href="products.php" class="block w-full text-center bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400 transition">
                        Clear All
                    </a>
                </form>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="lg:w-3/4">
            <div class="flex justify-between items-center mb-6">
                <p class="text-gray-600"><?= count($products) ?> products found</p>
                <div class="flex items-center space-x-2">
                    <span class="text-sm text-gray-600">View:</span>
                    <button onclick="setGridView(3)" id="grid3" class="p-2 border rounded hover:bg-gray-50">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button onclick="setGridView(4)" id="grid4" class="p-2 border rounded hover:bg-gray-50 bg-primary text-white">
                        <i class="fas fa-th"></i>
                    </button>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No products found</h3>
                    <p class="text-gray-500 mb-4">Try adjusting your search or filter criteria</p>
                    <a href="products.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                        View All Products
                    </a>
                </div>
            <?php else: ?>
                <div id="productsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card bg-white rounded-xl shadow-lg overflow-hidden">
                            <div class="aspect-square overflow-hidden bg-gray-100 relative group">
                                <?php if ($product['image_path'] && file_exists($product['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($product['image_path']) ?>" 
                                         alt="<?= htmlspecialchars($product['product_name']) ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center bg-gray-200">
                                        <i class="fas fa-glasses text-4xl text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Quick View Button -->
                                <div class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                                    <button onclick="quickView(<?= $product['id'] ?>)" 
                                            class="bg-white text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-100 transition">
                                        <i class="fas fa-eye mr-2"></i>Quick View
                                    </button>
                                </div>
                                
                                <?php if ($product['stock_quantity'] <= 0): ?>
                                    <div class="absolute top-2 right-2 bg-red-500 text-white px-2 py-1 rounded text-xs">
                                        Out of Stock
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-4">
                                <div class="mb-2">
                                    <span class="text-xs text-gray-500 uppercase tracking-wide">
                                        <?= htmlspecialchars($product['category_name']) ?>
                                    </span>
                                </div>
                                <h3 class="font-semibold text-gray-800 mb-2 line-clamp-2">
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </h3>
                                <p class="text-sm text-gray-600 mb-2">
                                    <?= htmlspecialchars($product['brand']) ?>
                                </p>
                                <p class="text-sm text-gray-600 mb-4 line-clamp-2">
                                    <?= htmlspecialchars(substr($product['description'] ?? '', 0, 80)) ?>...
                                </p>
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-xl font-bold text-primary">
                                        Rs. <?= number_format($product['price'], 2) ?>
                                    </span>
                                    <div class="flex items-center space-x-1">
                                        <?php if ($product['stock_quantity'] > 0): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" name="add_to_cart" 
                                                        class="bg-primary text-white p-2 rounded-lg hover:bg-blue-700 transition">
                                                    <i class="fas fa-shopping-cart"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button disabled class="bg-gray-300 text-gray-500 p-2 rounded-lg cursor-not-allowed">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button onclick="toggleWishlist(<?= $product['id'] ?>)" 
                                                class="border border-gray-300 text-gray-600 p-2 rounded-lg hover:bg-gray-50 transition">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Product Quick View Modal -->
<div id="quickViewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl max-w-4xl w-full max-h-screen overflow-y-auto">
            <div id="quickViewContent">
                <!-- Content will be loaded via JavaScript -->
            </div>
        </div>
    </div>
</div>
<?php include 'include/footer.php'; ?>

<script>
    function toggleFilters() {
        const filters = document.getElementById('filters');
        filters.classList.toggle('hidden');
        filters.classList.toggle('block');
    }

    function setGridView(cols) {
        const grid = document.getElementById('productsGrid');
        const buttons = document.querySelectorAll('#grid3, #grid4');
        
        // Reset button styles
        buttons.forEach(btn => {
            btn.classList.remove('bg-primary', 'text-white');
            btn.classList.add('hover:bg-gray-50');
        });
        
        // Set active button
        document.getElementById(`grid${cols}`).classList.add('bg-primary', 'text-white');
        
        // Update grid classes
        grid.className = `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-${cols} gap-6`;
    }

    function quickView(productId) {
        // This would typically fetch product details via AJAX
        // For now, we'll show a simple modal
        const modal = document.getElementById('quickViewModal');
        const content = document.getElementById('quickViewContent');
        
        content.innerHTML = `
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-2xl font-bold">Product Details</h3>
                    <button onclick="closeQuickView()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-4xl text-primary mb-4"></i>
                    <p>Loading product details...</p>
                </div>
            </div>
        `;
        
        modal.classList.remove('hidden');
        
        // In a real application, you would fetch product details here
        setTimeout(() => {
            content.innerHTML = `
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-2xl font-bold">Product Details</h3>
                        <button onclick="closeQuickView()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-2xl"></i>
                        </button>
                    </div>
                    <p class="text-gray-600">Product ID: ${productId}</p>
                    <p class="text-sm text-gray-500 mt-4">Full product details would be loaded here via AJAX in a complete implementation.</p>
                </div>
            `;
        }, 1000);
    }

    function closeQuickView() {
        document.getElementById('quickViewModal').classList.add('hidden');
    }

    function toggleWishlist(productId) {
        // This would typically save to database/session
        alert(`Product ${productId} added to wishlist!`);
    }

    // Close modal when clicking outside
    document.getElementById('quickViewModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeQuickView();
        }
    });
</script>

</body>
</html>