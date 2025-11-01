<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("config.php");

if (isset($_POST['submit'])) {    
    $search = $_POST['search'];

    $stmt = $conn->prepare("SELECT * FROM signup WHERE name LIKE ?");
    $searchParam = "%$search%";
    $stmt->bind_param("s", $searchParam);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">';
        echo '<div class="container mt-5">';
        echo '<h2 class="text-center mb-4">Search Results</h2>';
        echo '<table class="table table-bordered table-striped table-hover">';
        echo '<thead class="table-dark">
                <tr>
                    <th>Id</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Password</th>
                    <th>Gender</th>
                </tr>
              </thead><tbody>';
        
        while($stu = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$stu['id']}</td>
                    <td>{$stu['name']}</td>
                    <td>{$stu['email']}</td>
                    <td>{$stu['password']}</td>
                    <td>{$stu['gender']}</td>
                  </tr>";
        }
        
        echo '</tbody></table>';
        echo '<a href="user-form.php" class="btn btn-primary">Back</a>';
        echo '</div>';
    } else {
        echo "<p class='text-danger text-center mt-5'>No records found for: <strong>" . htmlspecialchars($search) . "</strong></p>";
        echo '<div class="text-center"><a href="user-form.php" class="btn btn-primary">Back</a></div>';
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo "Form NOT submitted. POST data:<br>";
}
?>