<?php
include "config/db.php";
// ==================== FILTER REMINDERS BY DATE (AJAX) ====================
if (isset($_POST['filter_by_date'])) {

    $start = $_POST['start_date'];
    $end = $_POST['end_date'];

    // Optional: Save dates in renewal table
    mysqli_query($conn, "INSERT INTO renewal (start_date,end_date) VALUES ('$start','$end')");

    // Fetch reminders inside date range
    $result = mysqli_query($conn, "
        SELECT r.*, a.acc_title, p.prod_title
        FROM reminder r
        JOIN accounts a ON r.acc_id=a.acc_id
        JOIN products p ON r.prod_id=p.prod_id
        WHERE r.expiry_date BETWEEN '$start' AND '$end'
        ORDER BY r.rem_id ASC
    ");

    $output = "";

    while ($row = mysqli_fetch_assoc($result)) {
        $output .= "
        <tr>
            <td>{$row['rem_id']}</td>
            <td>{$row['acc_title']}</td>
            <td>{$row['prod_title']}</td>
            <td>{$row['expiry_date']}</td>
            <td>" .
            ($row['paid_status'] == 1
                ? '<i class="fa-solid fa-circle-check text-success fs-4"></i>'
                : '<i class="fa-solid fa-circle-xmark text-danger fs-4"></i>'
            )
            . "</td>
            <td>{$row['remarks']}</td>
            <td>
                <button class='btn btn-warning btn-sm editRenew' data-id='{$row['rem_id']}'>Edit</button>
            </td>
        </tr>";
    }

    echo $output;
    exit; // IMPORTANT: stop the rest of the page from loading
}
//session_start();

// MUST BE LOGGED IN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

// ==================== ADD REMINDER ====================
if (isset($_POST['add_reminder'])) {
    $acc_id = $_POST['acc_id'];
    $prod_id = $_POST['prod_id'];
    $expiry_date = $_POST['expiry_date'];
    $paid_status = $_POST['paid_status'];
    $remarks = $_POST['remarks'];

    $query = "INSERT INTO reminder (acc_id, prod_id, expiry_date, paid_status, remarks)
              VALUES ('$acc_id', '$prod_id', '$expiry_date', '$paid_status', '$remarks')";

    if (mysqli_query($conn, $query)) {
        $message = '<div class="alert alert-success">Reminder added successfully.</div>';
    } else {
        $message = '<div class="alert alert-danger">Failed to add reminder.</div>';
    }
    // header("location: reminder.php");
    // exit();
}

// ==================== FILTER REMINDERS BY DATE ====================
// ==================== UPDATE RENEWAL DATES (AJAX) ====================
if (isset($_POST['update_renewal'])) {
    $id = $_POST['rid'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];

    $update = mysqli_query($conn, "
       UPDATE renewal 
SET start_date='$start', end_date='$end' 
WHERE id='$id'

    ");

    echo $update ? "success" : "error";
    exit;
}

// ==================== UPDATE REMINDER (ADMIN ONLY) ====================
if (isset($_POST['update_reminder']) && $_SESSION['role'] == 'admin') {
    $rem_id = $_POST['rem_id'];
    $acc_id = $_POST['acc_id'];
    $prod_id = $_POST['prod_id'];
    $expiry_date = $_POST['expiry_date'];
    $paid_status = $_POST['paid_status'];
    $remarks = $_POST['remarks'];

    $query = "UPDATE reminder SET 
                acc_id='$acc_id',
                prod_id='$prod_id',
                expiry_date='$expiry_date',
                paid_status='$paid_status',
                remarks='$remarks'
              WHERE rem_id='$rem_id'";

    mysqli_query($conn, $query);
    header("Location: reminder.php");
    exit();
}
// ==================== DELETE REMINDER (ADMIN ONLY) ====================
if (isset($_GET['delete']) && $_SESSION['role'] == 'admin') {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM reminder WHERE rem_id='$id'");
    header("Location: reminder.php");
    exit();
}

// ==================== FETCH DATA ====================
$reminders = mysqli_query($conn, "
    SELECT r.*, a.acc_title, p.prod_title 
    FROM reminder r
    JOIN accounts a ON r.acc_id = a.acc_id
    JOIN products p ON r.prod_id = p.prod_id
    ORDER BY r.rem_id ASC
");

$accounts = mysqli_query($conn, "SELECT * FROM accounts");
$products = mysqli_query($conn, "SELECT * FROM products");

$accounts2 = mysqli_query($conn, "SELECT * FROM accounts");
$products2 = mysqli_query($conn, "SELECT * FROM products");
?>

<!DOCTYPE html>
<html>

<head>
    <title>Reminder Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>

<body class="bg-light">
    <div class="container-fluid px-4 mt-4">

        <h1 class="fw-bold text-primary">Reminder Dashboard</h1>
        <ol class="breadcrumb mb-4">
            <li class="breadcrumb-item active">Reminder Panel</li>
        </ol>

        <?= $message ?>
        <div class="card shadow mt-4">
            <div class="card-body">
                <form id="dateFilterForm">
                    <div class="row">
                        <div class="col-md-5">
                            <label>Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label>End Date</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" required>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-lg border-0 mt-3">
            <div class="card-header bg-primary text-white d-flex justify-content-between">
                <h4 class="mb-0 fw-bold">Reminders</h4>
                <button class="btn btn-light text-primary fw-bold" data-bs-toggle="modal" data-bs-target="#addReminderModal">
                    <i class="fa-solid fa-plus"></i> Add Reminder
                </button>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-center align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Account</th>
                                <th>Product</th>
                                <th>Expiry Date</th>
                                <th>Paid</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="reminderTableBody">
                            <?php while ($row = mysqli_fetch_assoc($reminders)): ?>
                                <tr>
                                    <td><?= $row['rem_id'] ?></td>
                                    <td><?= htmlspecialchars($row['acc_title']) ?></td>
                                    <td><?= htmlspecialchars($row['prod_title']) ?></td>
                                    <td><?= $row['expiry_date'] ?></td>
                                    <td>
                                        <?= $row['paid_status'] == 1
                                            ? '<i class="fa-solid fa-circle-check text-success fs-4"></i>'
                                            : '<i class="fa-solid fa-circle-xmark text-danger fs-4"></i>' ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['remarks']) ?></td>
                                    <td>
                                        <?php if ($_SESSION['role'] == 'admin'): ?>
                                            <button class="btn btn-warning btn-sm editBtn"
                                                data-id="<?= $row['rem_id'] ?>"
                                                data-acc="<?= $row['acc_id'] ?>"
                                                data-prod="<?= $row['prod_id'] ?>"
                                                data-expiry="<?= $row['expiry_date'] ?>"
                                                data-status="<?= $row['paid_status'] ?>"
                                                data-remarks="<?= $row['remarks'] ?>">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <a href="reminder.php?delete=<?= $row['rem_id'] ?>"
                                                onclick="return confirm('Are you sure?')"
                                                class="btn btn-danger btn-sm">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">No Access</span>
                                        <?php endif; ?>
                                    </td>
                                    <!-- <td>
                                        <button class="btn btn-warning btn-sm editBtn" data-id="<? //= $row['rem_id'] 
                                                                                                ?>">Edit</button>
                                        <button class="btn btn-danger btn-sm editBtn" data-id="<? //= $row['rem_id'] 
                                                                                                ?>">Delete</button>
                                    </td> -->
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== ADD REMINDER MODAL ==================== -->
    <div class="modal fade" id="addReminderModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Add Reminder</h5>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Account</label>
                            <select name="acc_id" class="form-select" required>
                                <option value="">Select</option>
                                <?php while ($acc = mysqli_fetch_assoc($accounts)): ?>
                                    <option value="<?= $acc['acc_id'] ?>"><?= $acc['acc_title'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Product</label>
                            <select name="prod_id" class="form-select" required>
                                <option value="">Select</option>
                                <?php
                                $products2 = mysqli_query($conn, "SELECT * FROM products");
                                while ($prod = mysqli_fetch_assoc($products2)): ?>
                                    <option value="<?= $prod['prod_id'] ?>"><?= $prod['prod_title'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Paid Status</label>
                            <select name="paid_status" class="form-select">
                                <option value="0">Unpaid</option>
                                <option value="1">Paid</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Remarks</label>
                            <input type="text" name="remarks" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="add_reminder" class="btn btn-success">Save</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ==================== EDIT REMINDER MODAL ==================== -->
    <div class="modal fade" id="editReminderModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">Edit Reminder</h5>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <input type="hidden" name="rem_id" id="edit_rem_id">
                        <div class="col-md-6">
                            <label class="form-label">Account</label>
                            <select name="acc_id" id="edit_acc_id" class="form-select">
                                <?php
                                $accounts2 = mysqli_query($conn, "SELECT * FROM accounts");
                                while ($acc = mysqli_fetch_assoc($accounts2)): ?>
                                    <option value="<?= $acc['acc_id'] ?>"><?= $acc['acc_title'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Product</label>
                            <select name="prod_id" id="edit_prod_id" class="form-select">
                                <?php
                                $products2 = mysqli_query($conn, "SELECT * FROM products");
                                while ($prod = mysqli_fetch_assoc($products2)): ?>
                                    <option value="<?= $prod['prod_id'] ?>"><?= $prod['prod_title'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" name="expiry_date" id="edit_expiry_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Paid Status</label>
                            <select name="paid_status" id="edit_paid_status" class="form-select">
                                <option value="0">Unpaid</option>
                                <option value="1">Paid</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Remarks</label>
                            <input type="text" name="remarks" id="edit_remarks" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="update_reminder" class="btn btn-success">Update</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- ==================== Edit Modal Start/End Date ==================== -->
    <div class="modal fade" id="editRenewalModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="renewUpdateForm">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">Update Start & End Date</h5>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="rid" id="renew_id">

                        <label>Start Date</label>
                        <input type="date" name="start_date" id="renew_start" class="form-control" required>

                        <label class="mt-2">End Date</label>
                        <input type="date" name="end_date" id="renew_end" class="form-control" required>

                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-success">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {

            // ================== FILTER REMINDERS ==================
            $("#dateFilterForm").submit(function(e) {
                e.preventDefault();
                loadReminders();
            });

            function loadReminders() {
                $.ajax({
                    url: "index.php?page=reminder", // post to same page
                    method: "POST",
                    data: {
                        filter_by_date: 1,
                        start_date: $("#start_date").val(),
                        end_date: $("#end_date").val()
                    },
                    success: function(data) {
                        // Wrap the returned rows into a complete table
                        var tableHtml = `
                <table class="table table-bordered mb-5" >
                    <thead class="table-dark ">
                        <tr>
                            <th>#</th>
                            <th>Account</th>
                            <th>Product</th>
                            <th>Expiry Date</th>
                            <th>Paid</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data}  <!-- insert all <tr> rows returned from PHP -->
                    </tbody>
                </table>
            `;
                        // Replace the old table inside the table container div
                        $(".table-responsive").html(tableHtml);
                    },
                    error: function(xhr, status, error) {
                        console.error("AJAX Error:", error);
                    }
                });
            }
            // ================== EDIT START/END DATE ==================
            $(document).on("click", ".editRenew", function() {
                var id = $(this).data("id");

                $.ajax({
                    //url: "index.php?page=reminder",
                    type: "POST",
                    data: {
                        rid: id
                    },
                    success: function(data) {
                        var obj = JSON.parse(data);
                        $("#renew_id").val(obj.id);
                        $("#renew_start").val(obj.start_date);
                        $("#renew_end").val(obj.end_date);
                        $("#editRenewalModal").modal("show");
                    }
                });
            });


            $("#renewUpdateForm").submit(function(e) {
                e.preventDefault();
                $.ajax({
                    //url: "index.php?page=reminder",
                    type: "POST",
                    data: $(this).serialize() + "&update_renewal=1",
                    success: function(response) {
                        if (response.trim() == "success") {
                            $("#editRenewalModal").modal("hide");
                            alert("Start & End Date updated successfully!");
                            loadReminders(); // auto-refresh table
                        } else {
                            alert("Failed to update dates!");
                        }
                    }
                });
            });

            // ================== EDIT REMINDER MODAL ==================
            const modal = new bootstrap.Modal(document.getElementById("editReminderModal"));
            $(".editBtn").click(function() {
                document.getElementById("edit_rem_id").value = $(this).data("id");
                document.getElementById("edit_acc_id").value = $(this).data("acc");
                document.getElementById("edit_prod_id").value = $(this).data("prod");
                document.getElementById("edit_expiry_date").value = $(this).data("expiry");
                document.getElementById("edit_paid_status").value = $(this).data("status");
                document.getElementById("edit_remarks").value = $(this).data("remarks");
                modal.show();
            });

        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>