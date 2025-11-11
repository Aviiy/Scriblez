<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $status = $_POST['status'] ?? 'active';
        
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Category name is required';
        }
        
        // Check if category name already exists
        $db = new Database();
        $db->query('SELECT id FROM categories WHERE name = :name');
        $db->bind(':name', $name);
        if ($db->single()) {
            $errors[] = 'Category name already exists';
        }
        
        if (empty($errors)) {
            $db->query('INSERT INTO categories (name, description, status) VALUES (:name, :description, :status)');
            $db->bind(':name', $name);
            $db->bind(':description', $description);
            $db->bind(':status', $status);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Category added successfully');
            } else {
                setFlashMessage('error', 'Failed to add category');
            }
        } else {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
    
    elseif ($action == 'edit') {
        $category_id = (int)$_POST['category_id'];
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $status = $_POST['status'] ?? 'active';
        
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Category name is required';
        }
        
        // Check if category name already exists (excluding current category)
        $db = new Database();
        $db->query('SELECT id FROM categories WHERE name = :name AND id != :id');
        $db->bind(':name', $name);
        $db->bind(':id', $category_id);
        if ($db->single()) {
            $errors[] = 'Category name already exists';
        }
        
        if (empty($errors)) {
            $db->query('UPDATE categories SET name = :name, description = :description, status = :status WHERE id = :id');
            $db->bind(':name', $name);
            $db->bind(':description', $description);
            $db->bind(':status', $status);
            $db->bind(':id', $category_id);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Category updated successfully');
            } else {
                setFlashMessage('error', 'Failed to update category');
            }
        } else {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
    
    elseif ($action == 'delete') {
        $category_id = (int)$_POST['category_id'];
        
        $db = new Database();
        
        // Check if category has products
        $db->query('SELECT COUNT(*) as count FROM products WHERE category_id = :id AND status = "active"');
        $db->bind(':id', $category_id);
        $product_count = $db->single()->count;
        
        if ($product_count > 0) {
            setFlashMessage('error', 'Cannot delete category. It has ' . $product_count . ' active products.');
        } else {
            $db->query('UPDATE categories SET status = "inactive" WHERE id = :id');
            $db->bind(':id', $category_id);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Category deleted successfully');
            } else {
                setFlashMessage('error', 'Failed to delete category');
            }
        }
    }
    
    redirect('admin/categories.php');
}

// Get categories
$db = new Database();
$db->query('SELECT c.*, 
           (SELECT COUNT(*) FROM products WHERE category_id = c.id AND status = "active") as product_count
           FROM categories c 
           WHERE c.status != "deleted"
           ORDER BY c.name ASC');
$categories = $db->resultset();

$pageTitle = 'Categories - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Categories</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="fas fa-plus"></i> Add Category
        </button>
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

    <!-- Categories Table -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                    <h5>No categories found</h5>
                    <p class="text-muted">Add your first category to organize products</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        Add Category
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?php echo $category->id; ?></td>
                                <td><strong><?php echo $category->name; ?></strong></td>
                                <td><?php echo $category->description ?: '<em class="text-muted">No description</em>'; ?></td>
                                <td>
                                    <span class="badge badge-info"><?php echo $category->product_count; ?> products</span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $category->status == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($category->status); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($category->created_at)); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <?php if ($category->product_count == 0): ?>
                                        <form method="POST" class="d-inline" 
                                              onsubmit="return confirmDelete('Are you sure you want to delete this category?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?php echo $category->id; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <button class="btn btn-sm btn-outline-danger" disabled 
                                                title="Cannot delete category with products">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" 
                                  placeholder="Brief description of this category"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="category_id" id="edit_category_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" 
                                  id="edit_description" placeholder="Brief description of this category"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="edit_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategory(category) {
    document.getElementById('edit_category_id').value = category.id;
    document.getElementById('edit_name').value = category.name;
    document.getElementById('edit_description').value = category.description || '';
    document.getElementById('edit_status').value = category.status;
    
    var editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    editModal.show();
}
</script>

<?php include 'includes/admin_footer.php'; ?>
