<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include("config.php");

$id = "";
$name = "";
$email = "";
$password = "";
$gender = "";

// Fetch data by ID
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM signup WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        $name = $row['name'];
        $email = $row['email'];
        $password = $row['password'];
        $gender = $row['gender'];
    }
    mysqli_stmt_close($stmt);
}

// Update data
if (isset($_POST['submit'])) {
    $id       = $_POST['id'];
    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $gender   = $_POST['gender'];

    $stmt = mysqli_prepare($conn, "UPDATE signup SET name=?, email=?, password=?, gender=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $password, $gender, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: user-form.php");
        exit();
    } else {
        echo "Update failed: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Update User Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

  <div class="container mt-5">
    <div class="col-md-6 mx-auto">
      <div class="card shadow-lg p-4 rounded-3">
        <h3 class="text-center mb-4">Update User Details</h3>

        <form method="POST" autocomplete="off">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" placeholder="Enter name"
                   value="<?php echo htmlspecialchars($name); ?>" required autocomplete="off">
          </div>

          <div class="mb-3">
            <label class="form-label">Email address</label>
            <input type="email" name="email" class="form-control" placeholder="Enter email"
                   value="<?php echo htmlspecialchars($email); ?>" required autocomplete="off">
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter password"
                   value="<?php echo htmlspecialchars($password); ?>" required autocomplete="new-password">
          </div>

          <div class="mb-3">
            <label class="form-label">Gender</label>
            <select class="form-select" name="gender" required>
              <option value="">Choose...</option>
              <option value="Male" <?php if ($gender == 'Male') echo 'selected'; ?>>Male</option>
              <option value="Female" <?php if ($gender == 'Female') echo 'selected'; ?>>Female</option>
              <option value="Other" <?php if ($gender == 'Other') echo 'selected'; ?>>Other</option>
            </select>
          </div>

          <div class="text-center">
            <button type="submit" name="submit" class="btn btn-primary w-100">Update</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
