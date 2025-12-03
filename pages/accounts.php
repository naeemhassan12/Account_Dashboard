<?php
include "config/db.php";

// Initialize message
$message = "";


if(isset($_POST['add_account'])){
    $title = trim($_POST['acc_title']);
    $owner = trim($_POST['acc_owner']);
    $contact = trim($_POST['acc_contact']);

    if($title && $owner && $contact){
        $stmt = $conn->prepare("INSERT INTO accounts (acc_title, acc_owner, acc_contact) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $owner, $contact);

        if($stmt->execute()){
            $message = '<div class="alert alert-success">Account added successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding account: '.$stmt->error.'</div>';
        }
        $stmt->close();
    } else {
        $message = '<div class="alert alert-warning">Please fill in all fields.</div>';
    }
}

// --- UPDATE: Edit account ---
if(isset($_POST['edit_account'])){
    $id = $_POST['acc_id'];
    $title = trim($_POST['acc_title']);
    $owner = trim($_POST['acc_owner']);
    $contact = trim($_POST['acc_contact']);

    $stmt = $conn->prepare("UPDATE accounts SET acc_title=?, acc_owner=?, acc_contact=? WHERE acc_id=?");
    $stmt->bind_param("sssi", $title, $owner, $contact, $id);

    if($stmt->execute()){
        $message = '<div class="alert alert-success">Account updated successfully.</div>';
    } else {
        $message = '<div class="alert alert-danger">Error updating account: '.$stmt->error.'</div>';
    }
    $stmt->close();
    header("location: index.php?page=accounts");
}

// --- DELETE: Delete account ---
if(isset($_GET['delete'])){
    $id = $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM accounts WHERE acc_id=?");
    $stmt->bind_param("i", $id);

    if($stmt->execute()){
        $message = '<div class="alert alert-success">Account deleted successfully.</div>';
    } else {
        $message = '<div class="alert alert-danger">Error deleting account: '.$stmt->error.'</div>';
    }
    $stmt->close();
    $conn->query("ALTER TABLE products AUTO_INCREMENT = 1");
    header("location: index.php?page=accounts");
}

// --- FETCH: Get all accounts ---
// $accounts = $conn->query("SELECT * FROM accounts ORDER BY acc_id DESC");
$accounts = $conn->query("SELECT * FROM accounts ORDER BY acc_id ASC");
?>

<!-- ======== FRONTEND START ======== -->
<div class="container-fluid px-4">
    <h1 class="mt-4 fw-bold text-primary">Accounts Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Manage Accounts</li>
    </ol>

    <!-- Messages -->
    <?= $message; ?>

    <!-- Add Account Button -->
    <div class="mb-3">
        <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addAccountModal">
            <i class="fa-solid fa-plus"></i> Add Account
        </button>
    </div>

    <!-- Accounts Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Owner</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($accounts->num_rows > 0): ?>
                        <?php while($row = $accounts->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['acc_id'] ?></td>
                            <td><?= htmlspecialchars($row['acc_title']) ?></td>
                            <td><?= htmlspecialchars($row['acc_owner']) ?></td>
                            <td><?= htmlspecialchars($row['acc_contact']) ?></td>
                            <td>
                                <!-- EDIT ICON -->
                                <a href="javascript:void(0);" class="text-warning fs-6 me-1" data-bs-toggle="modal"
                                    data-bs-target="#editModal<?= $row['acc_id'] ?>">
                                    <button class="btn btn-warning btn-sm editBtn">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                </a>

                                <!-- DELETE ICON -->
                                <a href="?delete=<?= $row['acc_id'] ?>" class="text-danger fs-5"
                                    onclick="return confirm('Are you sure to delete this account?');">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Account Modal -->
                        <div class="modal fade" id="editModal<?= $row['acc_id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title">Edit Account</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="acc_id" value="<?= $row['acc_id'] ?>">
                                            <label class="fw-bold">Account Title</label>
                                            <input type="text" name="acc_title" class="form-control mb-3"
                                                value="<?= htmlspecialchars($row['acc_title']) ?>" required>
                                            <label class="fw-bold">Owner Name</label>
                                            <input type="text" name="acc_owner" class="form-control mb-3"
                                                value="<?= htmlspecialchars($row['acc_owner']) ?>" required>
                                            <label class="fw-bold">Contact</label>
                                            <input type="text" name="acc_contact" class="form-control"
                                                value="<?= htmlspecialchars($row['acc_contact']) ?>" required>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" name="edit_account"
                                                class="btn btn-warning">Update</button>
                                            <button type="button" class="btn btn-secondary"
                                                data-bs-dismiss="modal">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No accounts found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Account Modal -->
<div class="modal fade" id="addAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="fw-bold">Account Title</label>
                    <input type="text" name="acc_title" class="form-control mb-3" placeholder="Enter account title"
                        required>

                    <label class="fw-bold">Owner Name</label>
                    <input type="text" name="acc_owner" class="form-control mb-3" placeholder="Enter owner name"
                        required>

                    <label class="fw-bold">Contact</label>
                    <input type="text" name="acc_contact" class="form-control" placeholder="Enter contact" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_account" class="btn btn-success">Save</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>