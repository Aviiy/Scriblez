<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'delete' && isset($_POST['product_id'])) {
        $product_id = (int)$_POST['product_id'];
        
        $db = new Database();
        $db->query('UPDATE products SET status = "inactive" WHERE id = :id');
        $db->bind(':id', $product_id);
        
        if ($db->execute()) {
            setFlashMessage('success', 'Product deleted successfully');
        } else {
            setFlashMessage('error', 'Failed to delete product');
        }
    }
}

// Get products with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$where_conditions = ["p.status != 'deleted'"];
$params = [];

if ($search) {
    $where_conditions[] = "(p.name LIKE :search OR p.description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if ($category_filter) {
    $where_conditions[] = "p.category_id = :category_id";
    $params[':category_id'] = $category_filter;
}

$where_clause = implode(' AND ', $where_conditions);

$db = new Database();

// Get total count
$count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_clause";
$db->query($count_query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$total_products = $db->single()->total;
$total_pages = ceil($total_products / $per_page);

// Get products
$products_query = "SELECT p.*, c.name as category_name, 
                   (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image_url
                   FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.id
                   WHERE $where_clause 
                   ORDER BY p.created_at DESC 
                   LIMIT :limit OFFSET :offset";

$db->query($products_query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$db->bind(':limit', $per_page);
$db->bind(':offset', $offset);
$products = $db->resultset();

// Get categories for filter
$db->query('SELECT * FROM categories WHERE status = "active" ORDER BY name');
$categories = $db->resultset();

$pageTitle = 'Products - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Products</h1>
        <a href="product_add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Product
        </a>
    </div>

    <?php 
    $flash = getFlashMessage();
    if ($flash): 
    ?>
        <div class="alert alert-<?php echo $flash['type'] == 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show">
            <?php echo $flash['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" 
                           placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category->id; ?>" 
                                <?php echo $category_filter == $category->id ? 'selected' : ''; ?>>
                            <?php echo $category->name; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
                <div class="col-md-3 text-end">
                    <span class="text-muted">Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products</span>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <?php if (empty($products)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-box fa-3x text-muted mb-3"></i>
                    <h5>No products found</h5>
                    <p class="text-muted">Add your first product to get started</p>
                    <a href="product_add.php" class="btn btn-primary">Add Product</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo $product->image_url ?: '../assets/images/placeholder.jpg'; ?>" 
                                         class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;" 
                                         alt="<?php echo $product->name; ?>">
                                </td>
                                <td>
                                    <strong><?php echo $product->name; ?></strong>
                                    <?php if ($product->featured): ?>
                                        <span class="badge badge-warning ms-1">Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $product->category_name ?: 'No Category'; ?></td>
                                <td>
                                    <?php if ($product->discount_price): ?>
                                        <span class="text-success fw-bold"><?php echo formatPrice($product->discount_price); ?></span>
                                        <br><small class="text-muted text-decoration-line-through"><?php echo formatPrice($product->price); ?></small>
                                    <?php else: ?>
                                        <?php echo formatPrice($product->price); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $product->stock_quantity <= 5 ? 'danger' : 'success'; ?>">
                                        <?php echo $product->stock_quantity; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $product->status == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($product->status); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="product_edit.php?id=<?php echo $product->id; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../product.php?id=<?php echo $product->id; ?>" 
                                           class="btn btn-sm btn-outline-info" target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirmDelete('Are you sure you want to delete this product?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?php echo $product->id; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Products pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    Next
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>
