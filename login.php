<?php
include('config.php');

if (isset($_POST['submit'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // fetch data to database
    $sql = "SELECT * FROM signup WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        //  verify password
        if (password_verify($password, $row['password'])) {
            header('Location:portfolio.html');
        } else {
            echo " Wrong password!";
        }
    } else {
        echo " Email not found!";
    }
}
?>
