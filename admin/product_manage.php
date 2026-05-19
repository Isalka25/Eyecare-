<?php
session_start();
include '../backend/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION["user_id"]) || $_SESSION["user_type"] !== "admin") {
    header("Location: ../loginpage.php");
    exit();
}

$success_message = "";
$error_message = "";

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Add/Edit Product
    if (isset($_POST['save_product'])) {
        try {
            $product_name = trim($_POST['product_name']);
            $category_id = $_POST['category_id'] ?: null;
            $description = trim($_POST['description']);
            $price = $_POST['price'];
            $stock_quantity = $_POST['stock_quantity'];
            $brand = trim($_POST['brand']);
            $is_active = isset($_POST['is_active']) ? true : false;
            $product_id = $_POST['product_id'] ?? null;
            
            // Handle image upload
            $image_path = $_POST['existing_image'] ?? '';
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
                $upload_dir = '../Assets/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
                $new_filename = 'product_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                    $image_path = 'Assets/products/' . $new_filename;
                    
                    // Delete old image if editing
                    if ($product_id && $_POST['existing_image'] && file_exists('../' . $_POST['existing_image'])) {
                        unlink('../' . $_POST['existing_image']);
                    }
                }
            }
            
            if ($product_id) {
                // Update existing product
                $stmt = $conn->prepare("
                    UPDATE products 
                    SET product_name = :name, category_id = :category_id, description = :description, 
                        price = :price, stock_quantity = :stock, brand = :brand, 
                        image_path = :image_path, is_active = :is_active, updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id
                ");
                $params = [
                    ':name' => $product_name,
                    ':category_id' => $category_id,
                    ':description' => $description,
                    ':price' => $price,
                    ':stock' => $stock_quantity,
                    ':brand' => $brand,
                    ':image_path' => $image_path,
                    ':is_active' => $is_active,
                    ':id' => $product_id
                ];
                $success_message = "Product updated successfully!";
            } else {
                // Add new product
                $stmt = $conn->prepare("
                    INSERT INTO products (product_name, category_id, description, price, stock_quantity, 
                                        brand, image_path, is_active)
                    VALUES (:name, :category_id, :description, :price, :stock, :brand, :image_path, :is_active)
                ");
                $params = [
                    ':name' => $product_name,
                    ':category_id' => $category_id,
                    ':description' => $description,
                    ':price' => $price,
                    ':stock' => $stock_quantity,
                    ':brand' => $brand,
                    ':image_path' => $image_path,
                    ':is_active' => $is_active
                ];
                $success_message = "Product added successfully!";
            }
            
            $stmt->execute($params);
            
        } catch (Exception $e) {
            $error_message = "Error saving product: " . $e->getMessage();
        }
    }
    
    // Delete Product
    if (isset($_POST['delete_product'])) {
        $product_id = $_POST['product_id'];
        
        try {
            // Get image path before deleting
            $img_stmt = $conn->prepare("SELECT image_path FROM products WHERE id = :id");
            $img_stmt->execute([':id' => $product_id]);
            $image_path = $img_stmt->fetchColumn();
            
            // Delete product
            $delete_stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
            $delete_stmt->execute([':id' => $product_id]);
            
            // Delete image file
            if ($image_path && file_exists('../' . $image_path)) {
                unlink('../' . $image_path);
            }
            
            $success_message = "Product deleted successfully!";
            
        } catch (Exception $e) {
            $error_message = "Error deleting product: " . $e->getMessage();
        }
    }
    
    // Add Category
    if (isset($_POST['add_category'])) {
        try {
            $category_name = trim($_POST['category_name']);
            $category_description = trim($_POST['category_description']);
            
            $stmt = $conn->prepare("
                INSERT INTO product_categories (category_name, description)
                VALUES (:name, :description)
            ");
            $stmt->execute([
                ':name' => $category_name,
                ':description' => $category_description
            ]);
            
            $success_message = "Category added successfully!";
            
        } catch (Exception $e) {
            $error_message = "Error adding category: " . $e->getMessage();
        }
    }
    
    // Update Stock
    if (isset($_POST['update_stock'])) {
        try {
            $product_id = $_POST['product_id'];
            $new_stock = $_POST['new_stock'];
            $change_reason = trim($_POST['change_reason']);
            
            // Get current stock
            $current_stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = :id");
            $current_stmt->execute([':id' => $product_id]);
            $current_stock = $current_stmt->fetchColumn();
            
            // Update stock
            $update_stmt = $conn->prepare("UPDATE products SET stock_quantity = :stock WHERE id = :id");
            $update_stmt->execute([':stock' => $new_stock, ':id' => $product_id]);
            
            // Log inventory change
            $log_stmt = $conn->prepare("
                INSERT INTO inventory_logs (product_id, change_type, quantity_change, reason, admin_id)
                VALUES (:product_id, 'adjustment', :change, :reason, :admin_id)
            ");
            $log_stmt->execute([
                ':product_id' => $product_id,
                ':change' => $new_stock - $current_stock,
                ':reason' => $change_reason,
                ':admin_id' => $_SESSION['user_id']
            ]);
            
            $success_message = "Stock updated successfully!";
            
        } catch (Exception $e) {
            $error_message = "Error updating stock: " . $e->getMessage();
        }
    }
}

// Get filter parameters
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build WHERE clause for products
$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(p.product_name ILIKE :search OR p.brand ILIKE :search)";
    $params[':search'] = "%$search%";
}

if ($category_filter) {
    $where_conditions[] = "p.category_id = :category";
    $params[':category'] = $category_filter;
}

if ($status_filter !== '') {
    $where_conditions[] = "p.is_active = :status";
    $params[':status'] = $status_filter === '1';
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get products
$products_query = "
    SELECT p.*, pc.category_name 
    FROM products p
    LEFT JOIN product_categories pc ON p.category_id = pc.id
    $where_clause
    ORDER BY p.created_at DESC
";

$products_stmt = $conn->prepare($products_query);
$products_stmt->execute($params);
$products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$categories_stmt = $conn->query("SELECT * FROM product_categories ORDER BY category_name");
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get product being edited
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
    $edit_stmt->execute([':id' => $_GET['edit']]);
    $edit_product = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - VisionPlus Admin</title>
    <link href="../dist/output.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

    <!-- Admin Navbar -->
<?php include('../include/admin_navbar.php'); ?>

    <div class="container mx-auto mt-8 px-4">
        
        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($success_message) ?>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($error_message) ?>
        </div>
        <?php endif; ?>

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Product Management</h2>
            <div class="space-x-2">
                <button onclick="toggleProductForm()" class="bg-primary text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Add Product
                </button>
                <button onclick="toggleCategoryForm()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                    <i class="fas fa-plus mr-2"></i>Add Category
                </button>
            </div>
        </div>

        <!-- Add/Edit Product Form -->
        <div id="productForm" class="bg-white rounded-lg shadow p-6 mb-6 <?= $edit_product ? '' : 'hidden' ?>">
            <h3 class="text-lg font-semibold mb-4"><?= $edit_product ? 'Edit Product' : 'Add New Product' ?></h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <?php if ($edit_product): ?>
                    <input type="hidden" name="product_id" value="<?= $edit_product['id'] ?>">
                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($edit_product['image_path']) ?>">
                <?php endif; ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Product Name</label>
                        <input type="text" name="product_name" required
                               value="<?= $edit_product ? htmlspecialchars($edit_product['product_name']) : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" 
                                        <?= $edit_product && $edit_product['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"><?= $edit_product ? htmlspecialchars($edit_product['description']) : '' ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price (Rs.)</label>
                        <input type="number" step="0.01" name="price" required
                               value="<?= $edit_product ? $edit_product['price'] : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stock Quantity</label>
                        <input type="number" name="stock_quantity" required
                               value="<?= $edit_product ? $edit_product['stock_quantity'] : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Brand</label>
                        <input type="text" name="brand"
                               value="<?= $edit_product ? htmlspecialchars($edit_product['brand']) : '' ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Product Image</label>
                    <input type="file" name="product_image" accept="image/*"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    <?php if ($edit_product && $edit_product['image_path']): ?>
                        <p class="text-sm text-gray-500 mt-1">Current image: <?= htmlspecialchars($edit_product['image_path']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" 
                           <?= !$edit_product || $edit_product['is_active'] ? 'checked' : '' ?>
                           class="mr-2">
                    <label for="is_active" class="text-sm font-medium text-gray-700">Active</label>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="save_product" class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                        <?= $edit_product ? 'Update Product' : 'Add Product' ?>
                    </button>
                    <button type="button" onclick="hideProductForm()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Add Category Form -->
        <div id="categoryForm" class="bg-white rounded-lg shadow p-6 mb-6 hidden">
            <h3 class="text-lg font-semibold mb-4">Add New Category</h3>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category Name</label>
                    <input type="text" name="category_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="category_description" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none"></textarea>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" name="add_category" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700">
                        Add Category
                    </button>
                    <button type="button" onclick="toggleCategoryForm()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Filters -->
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h3 class="text-lg font-semibold mb-4">Filter Products</h3>
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="Search products..."
                       class="border rounded-lg px-3 py-2">
                
                <select name="category" class="border rounded-lg px-3 py-2">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" <?= $category_filter == $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="status" class="border rounded-lg px-3 py-2">
                    <option value="">All Status</option>
                    <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Products Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($products as $product): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-12 h-12 bg-gray-100 rounded-lg mr-4 flex items-center justify-center overflow-hidden">
                                        <?php if ($product['image_path'] && file_exists('../' . $product['image_path'])): ?>
                                            <img src="../<?= htmlspecialchars($product['image_path']) ?>" 
                                                 alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                 class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fas fa-image text-gray-400"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($product['product_name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($product['brand']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= htmlspecialchars($product['category_name'] ?: 'Uncategorized') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                Rs. <?= number_format($product['price'], 2) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <div class="flex items-center space-x-2">
                                    <span class="<?= $product['stock_quantity'] <= 5 ? 'text-red-600 font-semibold' : 'text-gray-900' ?>">
                                        <?= $product['stock_quantity'] ?>
                                    </span>
                                    <button onclick="showStockModal(<?= $product['id'] ?>, <?= $product['stock_quantity'] ?>, '<?= htmlspecialchars($product['product_name']) ?>')" 
                                            class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-edit text-xs"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= 
                                    $product['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= $product['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?= $product['id'] ?>" class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button onclick="viewProduct(<?= $product['id'] ?>)" class="text-green-600 hover:text-green-900">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this product?')">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" name="delete_product" class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                <i class="fas fa-box-open text-4xl mb-4 block"></i>
                                No products found.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Categories Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden mt-8">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold">Product Categories</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product Count</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($categories as $category): ?>
                        <?php
                        // Get product count for this category
                        $count_stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id AND is_active = true");
                        $count_stmt->execute([':id' => $category['id']]);
                        $product_count = $count_stmt->fetchColumn();
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                <?= htmlspecialchars($category['category_name']) ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?= htmlspecialchars($category['description'] ?: 'No description') ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= $product_count ?> products
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button class="text-blue-600 hover:text-blue-900 mr-3">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Stock Update Modal -->
    <div id="stockModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white p-6 rounded-lg shadow-xl max-w-md w-full">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold">Update Stock</h3>
                    <button onclick="closeStockModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form method="POST" id="stockForm">
                    <input type="hidden" name="product_id" id="stock_product_id">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Product</label>
                        <p id="stock_product_name" class="text-gray-900"></p>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Stock</label>
                        <p id="current_stock" class="text-gray-900"></p>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">New Stock Quantity</label>
                        <input type="number" name="new_stock" id="new_stock" required min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Change</label>
                        <input type="text" name="change_reason" required
                               placeholder="e.g., Received new shipment, Damaged items, etc."
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div class="flex space-x-3">
                        <button type="submit" name="update_stock" class="bg-primary text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            Update Stock
                        </button>
                        <button type="button" onclick="closeStockModal()" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleProductForm() {
            const form = document.getElementById('productForm');
            form.classList.toggle('hidden');
        }

        function hideProductForm() {
            document.getElementById('productForm').classList.add('hidden');
            // Clear the URL if editing
            if (window.location.search.includes('edit=')) {
                window.location.href = 'products.php';
            }
        }

        function toggleCategoryForm() {
            const form = document.getElementById('categoryForm');
            form.classList.toggle('hidden');
        }

        function showStockModal(productId, currentStock, productName) {
            document.getElementById('stock_product_id').value = productId;
            document.getElementById('stock_product_name').textContent = productName;
            document.getElementById('current_stock').textContent = currentStock;
            document.getElementById('new_stock').value = currentStock;
            document.getElementById('stockModal').classList.remove('hidden');
        }

        function closeStockModal() {
            document.getElementById('stockModal').classList.add('hidden');
        }

        function viewProduct(productId) {
            // This would typically open a detailed view modal
            alert(`View product details for ID: ${productId}`);
        }

        // Auto-show product form if editing
        <?php if ($edit_product): ?>
        document.getElementById('productForm').classList.remove('hidden');
        <?php endif; ?>
    </script>

</body>
</html>