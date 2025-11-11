<?php
require_once 'config/config.php';

// Pagination settings
$products_per_page = 12;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $products_per_page;

// Build filters
$where_conditions = ["p.status = 'active'"];
$params = [];

// Category filter
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $where_conditions[] = "p.category_id = :category_id";
    $params[':category_id'] = $_GET['category'];
}

// Price range filter
if (isset($_GET['min_price']) && !empty($_GET['min_price'])) {
    $where_conditions[] = "COALESCE(p.discount_price, p.price) >= :min_price";
    $params[':min_price'] = $_GET['min_price'];
}

if (isset($_GET['max_price']) && !empty($_GET['max_price'])) {
    $where_conditions[] = "COALESCE(p.discount_price, p.price) <= :max_price";
    $params[':max_price'] = $_GET['max_price'];
}

// Size filter
if (isset($_GET['size']) && !empty($_GET['size'])) {
    $where_conditions[] = "JSON_CONTAINS(p.sizes, :size)";
    $params[':size'] = '"' . $_GET['size'] . '"';
}

// Color filter
if (isset($_GET['color']) && !empty($_GET['color'])) {
    $where_conditions[] = "JSON_CONTAINS(p.colors, :color)";
    $params[':color'] = '"' . $_GET['color'] . '"';
}

// Search filter
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where_conditions[] = "(p.name LIKE :search OR p.description LIKE :search)";
    $params[':search'] = '%' . $_GET['search'] . '%';
}

// Sort options
$sort_options = [
    'newest' => 'p.created_at DESC',
    'price_low' => 'COALESCE(p.discount_price, p.price) ASC',
    'price_high' => 'COALESCE(p.discount_price, p.price) DESC',
    'name' => 'p.name ASC'
];

$sort_by = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_options) 
    ? $sort_options[$_GET['sort']] 
    : $sort_options['newest'];

// Build WHERE clause
$where_clause = implode(' AND ', $where_conditions);

// Get total products count
$db = new Database();
$count_query = "SELECT COUNT(*) as total FROM products p WHERE $where_clause";
$db->query($count_query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$total_products = $db->single()->total;
$total_pages = ceil($total_products / $products_per_page);

// Get products
$products_query = "SELECT p.*, pi.image_url, c.name as category_name 
                  FROM products p 
                  LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE $where_clause 
                  ORDER BY $sort_by 
                  LIMIT :limit OFFSET :offset";

$db->query($products_query);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$db->bind(':limit', $products_per_page);
$db->bind(':offset', $offset);
$products = $db->resultset();

// Get categories for filter
$db->query('SELECT * FROM categories WHERE status = "active" ORDER BY name');
$categories = $db->resultset();

// Get available sizes and colors
$db->query('SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(sizes, "$[*]")) as size FROM products WHERE status = "active"');
$sizes = ['S', 'M', 'L', 'XL', 'XXL']; // Hardcoded for simplicity

$db->query('SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(colors, "$[*]")) as color FROM products WHERE status = "active"');
$colors = ['Black', 'White', 'Grey', 'Navy', 'Red']; // Hardcoded for simplicity

$pageTitle = 'Shop - ' . SITE_NAME;
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="filters-section">
                <h5 class="filter-title">Filters</h5>
                
                <!-- Search -->
                <div class="filter-group">
                    <label class="filter-title">Search</label>
                    <input type="text" id="search-input" class="form-control filter-input" 
                           name="search" placeholder="Search products..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                </div>
                
                <!-- Categories -->
                <div class="filter-group">
                    <label class="filter-title">Category</label>
                    <div class="form-check">
                        <input class="form-check-input filter-input" type="radio" name="category" value="" id="cat_all"
                               <?php echo !isset($_GET['category']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="cat_all">All Categories</label>
                    </div>
                    <?php foreach ($categories as $category): ?>
                    <div class="form-check">
                        <input class="form-check-input filter-input" type="radio" name="category" 
                               value="<?php echo $category->id; ?>" id="cat_<?php echo $category->id; ?>"
                               <?php echo (isset($_GET['category']) && $_GET['category'] == $category->id) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="cat_<?php echo $category->id; ?>">
                            <?php echo $category->name; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Price Range -->
                <div class="filter-group">
                    <label class="filter-title">Price Range</label>
                    <div class="row">
                        <div class="col-6">
                            <input type="number" class="form-control form-control-sm filter-input" 
                                   name="min_price" placeholder="Min" 
                                   value="<?php echo isset($_GET['min_price']) ? $_GET['min_price'] : ''; ?>">
                        </div>
                        <div class="col-6">
                            <input type="number" class="form-control form-control-sm filter-input" 
                                   name="max_price" placeholder="Max" 
                                   value="<?php echo isset($_GET['max_price']) ? $_GET['max_price'] : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Sizes -->
                <div class="filter-group">
                    <label class="filter-title">Size</label>
                    <?php foreach ($sizes as $size): ?>
                    <div class="form-check">
                        <input class="form-check-input filter-input" type="checkbox" name="size[]" 
                               value="<?php echo $size; ?>" id="size_<?php echo $size; ?>"
                               <?php echo (isset($_GET['size']) && in_array($size, (array)$_GET['size'])) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="size_<?php echo $size; ?>">
                            <?php echo $size; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Colors -->
                <div class="filter-group">
                    <label class="filter-title">Color</label>
                    <?php foreach ($colors as $color): ?>
                    <div class="form-check">
                        <input class="form-check-input filter-input" type="checkbox" name="color[]" 
                               value="<?php echo $color; ?>" id="color_<?php echo $color; ?>"
                               <?php echo (isset($_GET['color']) && in_array($color, (array)$_GET['color'])) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="color_<?php echo $color; ?>">
                            <?php echo $color; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <button type="button" class="btn btn-outline-dark w-100 mt-3" onclick="clearFilters()">
                    Clear Filters
                </button>
            </div>
        </div>
        
        <!-- Products -->
        <div class="col-lg-9">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>Shop</h2>
                    <p class="text-muted mb-0">Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products</p>
                </div>
                
                <div class="d-flex align-items-center">
                    <label class="me-2">Sort by:</label>
                    <select class="form-select form-select-sm filter-input" name="sort" style="width: auto;">
                        <option value="newest" <?php echo (!isset($_GET['sort']) || $_GET['sort'] == 'newest') ? 'selected' : ''; ?>>
                            Newest First
                        </option>
                        <option value="price_low" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_low') ? 'selected' : ''; ?>>
                            Price: Low to High
                        </option>
                        <option value="price_high" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_high') ? 'selected' : ''; ?>>
                            Price: High to Low
                        </option>
                        <option value="name" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'name') ? 'selected' : ''; ?>>
                            Name A-Z
                        </option>
                    </select>
                </div>
            </div>
            
            <!-- Products Grid -->
            <div id="products-container">
                <div class="row">
                    <?php if (empty($products)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h4>No products found</h4>
                            <p class="text-muted">Try adjusting your filters or search terms</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="card product-card">
                                <img src="<?php echo $product->image_url ?: 'assets/images/placeholder.jpg'; ?>" 
                                     class="card-img-top" alt="<?php echo $product->name; ?>">
                                
                                <div class="product-overlay">
                                    <a href="product.php?id=<?php echo $product->id; ?>" class="btn btn-light btn-sm">View Details</a>
                                    <?php if (isLoggedIn()): ?>
                                    <button class="btn btn-outline-light btn-sm" onclick="addToWishlist(<?php echo $product->id; ?>)">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-body">
                                    <h5 class="product-title"><?php echo $product->name; ?></h5>
                                    <p class="text-muted mb-2"><?php echo $product->category_name; ?></p>
                                    <div class="price-section">
                                        <?php if ($product->discount_price): ?>
                                            <span class="product-price"><?php echo formatPrice($product->discount_price); ?></span>
                                            <span class="product-original-price ms-2"><?php echo formatPrice($product->price); ?></span>
                                        <?php else: ?>
                                            <span class="product-price"><?php echo formatPrice($product->price); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Products pagination">
                <ul class="pagination justify-content-center">
                    <?php if ($current_page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                        <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">
                                Next
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function clearFilters() {
    window.location.href = 'shop.php';
}
</script>

<?php include 'includes/footer.php'; ?>
