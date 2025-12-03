<?php
    
  session_start();
// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
  
    header("Location: login.php");
    exit();
}

$page = isset($_GET['page']) ? $_GET['page'] : 'accounts';
?>

<?php include "inc/header.php"; ?>
<?php include "inc/navbar.php"; ?>

<?php include "inc/nav.php"; ?>
<!-- Sidebar -->

<div id="layoutSidenav_content">
    <main class="p-4">
        <?php 
            switch ($page) {
                case 'logout':
                        include "pages/logout.php";
                        break;
                case 'accounts':
                    include "pages/accounts.php";
                    break;
                case 'products':
                    include "pages/products.php";
                    break;
                case 'reminder':
                    include "pages/reminder.php";
                    break;
                default:
                    echo "<h3>Page not found!</h3>";
                    break;
            }
            ?>
    </main>
    <?php include "inc/footer.php"; ?>
</div>