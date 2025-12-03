<?php
include "config/db.php";


$message = "";

// --- CREATE: Add Product ---
if(isset($_POST['add_product'])){
    $title = trim($_POST['prod_title']);

    if($title){
        $stmt = $conn->prepare("INSERT INTO products (prod_title) VALUES (?)");
        $stmt->bind_param("s", $title);

        if($stmt->execute()){
            $message = '<div class="alert alert-success">Product added successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding product: '.$stmt->error.'</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-warning">Please enter a product title.</div>';
    }
}

// --- UPDATE: Edit Product ---
if(isset($_POST['edit_product'])){
    $id = $_POST['prod_id'];
    $title = trim($_POST['prod_title']);

    $stmt = $conn->prepare("UPDATE products SET prod_title=? WHERE prod_id=?");
    $stmt->bind_param("si", $title, $id);

    if($stmt->execute()){
        $message = '<div class="alert alert-success">Product updated successfully.</div>';
    } else {
        $message = '<div class="alert alert-danger">Error updating product: '.$stmt->error.'</div>';
    }
    $stmt->close();
    header("location: index.php?page=products");
}

// --- DELETE: Delete Product ---
if(isset($_GET['delete'])){
    $id = $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM products WHERE prod_id=?");
    $stmt->bind_param("i", $id);

    if($stmt->execute()){
        $message = '<div class="alert alert-success">Product deleted successfully</div>';
    } else {
        $message = '<div class="alert alert-danger">Error deleting product: '.$stmt->error.'</div>';
    }
    $stmt->close();
    // $conn->query("ALTER TABLE products AUTO_INCREMENT = 1");
    
}

// --- FETCH: Get all products ---
$products = $conn->query("SELECT * FROM products ORDER BY prod_id ASC");
?>

<!-- ======== FRONTEND START ======== -->
<div class="container-fluid px-4">
    <h1 class="mt-4 fw-bold text-primary">Products Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Manage Products</li>
    </ol>

    <!-- Messages -->
    <?= $message; ?>

    <!-- Add Product Button -->
    <div class="mb-3">
        <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="fa-solid fa-plus"></i> Add Product
        </button>
    </div>

    <!-- Products Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Product Title</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($products->num_rows > 0): ?>
                        <?php while($row = $products->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['prod_id'] ?></td>
                            <td><?= htmlspecialchars($row['prod_title']) ?></td>
                            <td>
                                <!-- EDIT ICON -->

                                <a href="javascript:void(0);" class="text-warning fs-5 me-0" data-bs-toggle="modal"
                                    data-bs-target="#editModal<?= $row['prod_id'] ?>">
                                    <button class="btn btn-warning btn-sm editBtn">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                </a>

                                <!-- DELETE ICON -->
                                <a href="index.php?page=products&delete=<?= $row['prod_id'] ?>" class="text-danger fs-5"
                                    onclick="return confirm('Are you sure to delete this product?');">
                                    <i class="fa-solid fa-trash"></i>

                                </a>
                            </td>
                        </tr>

                        <!-- Edit Product Modal -->
                        <div class="modal fade" id="editModal<?= $row['prod_id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title">Edit Product</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="prod_id" value="<?= $row['prod_id'] ?>">
                                            <label class="fw-bold">Product Title</label>
                                            <input type="text" name="prod_title" class="form-control"
                                                value="<?= htmlspecialchars($row['prod_title']) ?>" required>
                                        </div>
                                        <div class="modal-footer">
                                            <button class="btn btn-warning" name="edit_product">Update</button>
                                            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">No products found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="fw-bold">Product Title</label>
                    <input type="text" name="prod_title" class="form-control" placeholder="Enter product title"
                        required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_product" class="btn btn-success">Save</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>