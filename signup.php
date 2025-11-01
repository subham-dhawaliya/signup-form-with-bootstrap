<?php

include("config.php");

if(isset($_POST['submit'])){
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $gender = $_POST['gender'];

    if(!empty($password)){
        $hashed_password = password_hash($password,PASSWORD_DEFAULT);
        
        //insert query
        $sql = "INSERT INTO signup (name,email,password,gender) VALUES ('$name','$email','$hashed_password','$gender')";
        $result = mysqli_query($conn,$sql);
        if($result){
             header('Location:user-form.php');
             exit;
           
        }else{
            echo "Error". mysqli_error($conn);
        }
    }else{
        echo "Please fill the password";
    }
}
?>