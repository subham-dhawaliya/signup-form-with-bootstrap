<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('config.php');

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "DELETE FROM signup WHERE id = '$id'";
    $results = mysqli_query($conn, $sql);

    echo "<script>
        alert('Record deleted successfully!');
        window.location.href = 'user-form.php';
    </script>";
}
?>
