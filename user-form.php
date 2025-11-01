<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('config.php');

// Pagination settings
$records_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Handle AJAX email validation request
if(isset($_POST['check_email'])) {
    $email = $_POST['check_email'];
    $edit_id = isset($_POST['edit_id']) ? $_POST['edit_id'] : '';
    
    if (!empty($email)) {
        if (!empty($edit_id)) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM signup WHERE email = ? AND id != ?");
            mysqli_stmt_bind_param($stmt, "si", $email, $edit_id);
        } else {
            $stmt = mysqli_prepare($conn, "SELECT id FROM signup WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "s", $email);
        }
        
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            echo "<span class='text-danger'><strong>✗ This email is already registered!</strong></span>";
        } else {
            echo "<span class='text-success'><strong>✓ Email is available</strong></span>";
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);
    exit();
}

// Handle AJAX search request with pagination
if (isset($_POST['search']) || isset($_POST['ajax_page'])) {
    $search = isset($_POST['search']) ? $_POST['search'] : '';
    $ajax_page = isset($_POST['ajax_page']) ? (int)$_POST['ajax_page'] : 1;
    $ajax_offset = ($ajax_page - 1) * $records_per_page;
    
    if (!empty($search)) {
        // Count total records for pagination
        $count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM signup WHERE name LIKE ? OR email LIKE ?");
        $searchParam = "%$search%";
        mysqli_stmt_bind_param($count_stmt, "ss", $searchParam, $searchParam);
        mysqli_stmt_execute($count_stmt);
        $count_result = mysqli_stmt_get_result($count_stmt);
        $total_records = mysqli_fetch_assoc($count_result)['total'];
        mysqli_stmt_close($count_stmt);
        
        // Fetch paginated records
        $stmt = mysqli_prepare($conn, "SELECT * FROM signup WHERE name LIKE ? OR email LIKE ? LIMIT ? OFFSET ?");
        mysqli_stmt_bind_param($stmt, "ssii", $searchParam, $searchParam, $records_per_page, $ajax_offset);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $i = $ajax_offset + 1;
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>
                    <td>{$i}</td>
                    <td>{$row['name']}</td>
                    <td>{$row['email']}</td>
                    <td>{$row['gender']}</td>
                    <td>
                        <a class='btn btn-primary btn-sm mt-1 my-1' href='user-form.php?edit_id={$row['id']}'>Edit</a>
                        <a class='btn btn-danger btn-sm mt-1 my-1' href='user-form.php?delete_id={$row['id']}' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                    </td>
                </tr>";
                $i++;
            }
        } else {
            echo "<tr><td colspan='5' class='text-center text-danger'>No records found</td></tr>";
        }
        mysqli_stmt_close($stmt);
    } else {
        // Count total records
        $count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM signup");
        $total_records = mysqli_fetch_assoc($count_result)['total'];
        
        // Show all records with pagination
        $sql = "SELECT * FROM signup LIMIT $records_per_page OFFSET $ajax_offset";
        $result = mysqli_query($conn, $sql);
        
        if (mysqli_num_rows($result) > 0) {
            $i = $ajax_offset + 1;
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>
                    <td>{$i}</td>
                    <td>{$row['name']}</td>
                    <td>{$row['email']}</td>
                    <td>{$row['gender']}</td>
                    <td>
                        <a class='btn btn-primary btn-sm mt-1 my-1' href='user-form.php?edit_id={$row['id']}'>Edit</a>
                        <a class='btn btn-danger btn-sm mt-1 my-1' href='user-form.php?delete_id={$row['id']}' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                    </td>
                </tr>";
                $i++;
            }
        }
    }
    
    // Return pagination info
    $total_pages = ceil($total_records / $records_per_page);
    echo "<tr style='display:none;' data-total-pages='$total_pages' data-current-page='$ajax_page' id='pagination-data'></tr>";
    
    mysqli_close($conn);
    exit();
}

// DELETE operation 
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM signup WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if (mysqli_stmt_execute($stmt)) {
        echo "<script>window.location.href = 'user-form.php';</script>";
    }
    mysqli_stmt_close($stmt);
    exit();
}

$id = "";
$name = "";
$email = "";
$password = "";
$gender = "";
$isUpdate = false;

// EDIT operation 
if (isset($_GET['edit_id'])) {
    $id = $_GET['edit_id'];
    $isUpdate = true;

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

// Handle form submission (Insert or Update)
if (isset($_POST['submit']) && !isset($_POST['search'])) {
    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $gender   = $_POST['gender'];

    if (!empty($_POST['id'])) {
        $id = $_POST['id'];
        $stmt = mysqli_prepare($conn, "UPDATE signup SET name=?, email=?, password=?, gender=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $password, $gender, $id);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            echo "<script>window.location.href = 'user-form.php';</script>";
            exit();
        } else {
            echo "Update failed: " . mysqli_error($conn);
        }
    } else {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO signup (name, email, password, gender) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashed_password, $gender);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                echo "<script>window.location.href = 'user-form.php';</script>";
                exit();
            } else {
                echo "Insert failed: " . mysqli_error($conn);
            }
        } else {
            echo "Please fill the password.";
        }
    }
}

// Get total records for initial page load
$count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM signup");
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <title>User-Form Using Bootstrap</title>
    <style>
        body {
            overflow-x: hidden;
        }

        .form-table-wrapper {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            max-height: calc(100vh - 120px);
        }

        .form-section {
            flex: 0 0 450px;
            min-width: 400px;
            max-height: calc(100vh - 120px);
            overflow-y: auto;
        }

        .table-section {
            flex: 1;
            max-height: calc(100vh - 120px);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .table-section .card {
            display: flex;
            flex-direction: column;
            height: 100%;
            overflow: hidden;
        }

        .table-responsive {
            flex: 1;
            overflow-y: auto;
            overflow-x: auto;
            max-height: calc(100vh - 280px);
        }

        .table-section table {
            table-layout: fixed;
            width: 100%;
        }

        .table-section th:nth-child(1),
        .table-section td:nth-child(1) {
            width: 5%;
        }

        .table-section th:nth-child(2),
        .table-section td:nth-child(2) {
            width: 20%;
        }

        .table-section th:nth-child(3),
        .table-section td:nth-child(3) {
            width: 25%;
        }

        .table-section th:nth-child(4),
        .table-section td:nth-child(4) {
            width: 15%;
        }

        .table-section th:nth-child(5),
        .table-section td:nth-child(5) {
            width: 35%;
        }

        .table-section thead th {
            position: sticky;
            top: 0;
            background-color: #212529;
            z-index: 10;
        }

        .table-section td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding: 8px !important;
            font-size: 14px;
        }

        .table-section th {
            padding: 8px !important;
            font-size: 14px;
        }

        .table-section .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }

        .table-responsive::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        .edit-mode {
            border: 2px solid #0d6efd;
            box-shadow: 0 0 15px rgba(13, 110, 253, 0.3);
        }

        #email-status {
            font-size: 13px;
            margin-top: 5px;
        }

        /* Pagination Styles */
        .pagination-wrapper {
            padding: 10px;
            border-top: 1px solid #dee2e6;
            background-color: #f8f9fa;
        }

        .pagination {
            margin: 0;
        }

        .pagination .page-link {
            padding: 5px 10px;
            font-size: 14px;
        }

        @media (max-width: 991px) {
            .form-table-wrapper {
                flex-direction: column;
                max-height: none;
            }

            .form-section {
                flex: 1;
                min-width: 100%;
                max-height: none;
            }

            .table-section {
                max-height: 500px;
            }

            .table-responsive {
                max-height: 350px;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand text-white" href="#">Navbar</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active text-white" aria-current="page" href="#">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white" href="#">Link</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white" href="#" id="navbarDropdown" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            Dropdown
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="#">Action</a></li>
                            <li><a class="dropdown-item" href="#">Another action</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="#">Something else here</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4 px-4">
        <div class="form-table-wrapper">

            <!-- Left Side: User Form -->
            <div class="form-section">
                <div class="card shadow p-4 <?php echo $isUpdate ? 'edit-mode' : ''; ?>">
                    <h3 class="text-center mb-4">
                        <?php echo $isUpdate ? 'Update User Details' : 'User Registration Form'; ?>
                    </h3>

                    <form class="needs-validation" novalidate autocomplete="off" action="" method="post">
                        <?php if ($isUpdate): ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                        <?php endif; ?>

                        <!-- Name + Email  -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" id="name" class="form-control" placeholder="Enter your name"
                                    autocomplete="off" name="name" value="<?php echo htmlspecialchars($name); ?>"
                                    required>
                                <div class="valid-feedback">Valid</div>
                                <div class="invalid-feedback">Please Fill The Input</div>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" id="email" class="form-control" autocomplete="off" name="email"
                                    placeholder="Enter your email" value="<?php echo htmlspecialchars($email); ?>"
                                    required>
                                <div id="email-status"></div>
                                <div class="valid-feedback">Valid</div>
                                <div class="invalid-feedback">Please Fill The Input</div>
                            </div>
                        </div>

                        <!-- Password + Gender  -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" id="password" class="form-control" placeholder="Enter password"
                                    name="password" autocomplete="new-password"
                                    value="<?php echo htmlspecialchars($password); ?>" required>
                                <div class="valid-feedback">Valid</div>
                                <div class="invalid-feedback">Please Fill The Input</div>
                            </div>

                            <div class="col-md-6">
                                <label for="gender" class="form-label">Gender</label>
                                <select id="gender" class="form-select" name="gender" required>
                                    <option value="">Choose...</option>
                                    <option value="male" <?php echo ($gender=='male' ) ? 'selected' : '' ; ?>>Male
                                    </option>
                                    <option value="female" <?php echo ($gender=='female' ) ? 'selected' : '' ; ?>>Female
                                    </option>
                                </select>
                                <div class="valid-feedback">Valid</div>
                                <div class="invalid-feedback">Please select your gender.</div>
                            </div>
                        </div>

                        <?php if (!$isUpdate): ?>
                        <div class="mb-3 form-check text-center">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">I agree to the terms & conditions</label>
                            <div class="valid-feedback">Looks good!</div>
                            <div class="invalid-feedback">You must agree before submitting.</div>
                        </div>
                        <?php endif; ?>

                        <!-- Submit Button Centered -->
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary px-5" name="submit" id="submitBtn">
                                <?php echo $isUpdate ? 'Update' : 'Submit'; ?>
                            </button>
                        </div>

                        <?php if ($isUpdate): ?>
                        <div class="text-center mt-3">
                            <a href="user-form.php" class="btn btn-secondary px-5">Cancel / Add New User</a>
                        </div>
                        <?php else: ?>
                        <div class="text-center mt-3">
                            <span class="text-dark">Already User Account? </span>
                            <a href="login.html" class="btn btn-sm btn-outline-primary">Login</a>
                        </div>
                        <?php endif; ?>
                    </form>

                </div>
            </div>

            <!-- Right Side: User Data Table -->
            <div class="table-section">
                <div class="card shadow p-3">                   
                    <div class="mb-2">
                        <input class="form-control" type="text" id="search" placeholder="Search by name or email..."
                            aria-label="Search">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover mb-1">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Gender</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="table-data">
                                <?php
                                $sql = "SELECT * FROM signup LIMIT $records_per_page OFFSET $offset";
                                $result = mysqli_query($conn, $sql);

                                if (mysqli_num_rows($result) > 0) {
                                    $i = $offset + 1;
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $isCurrentEdit = ($isUpdate && $row['id'] == $id);
                                        echo "<tr" . ($isCurrentEdit ? " class='table-primary'" : "") . ">
                                                <td>{$i}</td>
                                                <td>{$row['name']}</td>
                                                <td>{$row['email']}</td>
                                                <td>{$row['gender']}</td>
                                                <td>
                                                    <a class='btn btn-primary btn-sm mt-1 my-1' href='user-form.php?edit_id={$row['id']}'>Edit</a>
                                                    <a class='btn btn-danger btn-sm mt-1 my-1' href='user-form.php?delete_id={$row['id']}' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                                                </td>
                                              </tr>";
                                        $i++;
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center text-danger'>No records found</td></tr>";
                                }

                                mysqli_close($conn);
                                ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination Controls -->
                    <div class="pagination-wrapper">
                        <nav>
                            <ul class="pagination pagination-sm justify-content-center" id="pagination">
                                <!-- Pagination will be generated here -->
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js"></script>
    <script>
        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        form.classList.add('was-validated')
                    }, false)
                })
        })()

        // jQuery AJAX functionality
        $(document).ready(function () {
            let currentPage = <?php echo $page; ?>;
            let totalPages = <?php echo $total_pages; ?>;
            let isSearching = false;

            // Function to generate pagination
            function generatePagination(current, total) {
                let paginationHtml = '';
                
                // Previous button
                paginationHtml += `<li class="page-item ${current === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${current - 1}">Previous</a>
                </li>`;
                
                // Page numbers
                let startPage = Math.max(1, current - 2);
                let endPage = Math.min(total, current + 2);
                
                if (startPage > 1) {
                    paginationHtml += `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`;
                    if (startPage > 2) {
                        paginationHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                }
                
                for (let i = startPage; i <= endPage; i++) {
                    paginationHtml += `<li class="page-item ${i === current ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${i}">${i}</a>
                    </li>`;
                }
                
                if (endPage < total) {
                    if (endPage < total - 1) {
                        paginationHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                    paginationHtml += `<li class="page-item"><a class="page-link" href="#" data-page="${total}">${total}</a></li>`;
                }
                
                // Next button
                paginationHtml += `<li class="page-item ${current === total ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${current + 1}">Next</a>
                </li>`;
                
                $('#pagination').html(paginationHtml);
            }

            // Initialize pagination
            generatePagination(currentPage, totalPages);

            // Handle pagination clicks
            $(document).on('click', '#pagination a', function(e) {
                e.preventDefault();
                let page = $(this).data('page');
                
                if (page && page > 0 && page <= totalPages) {
                    loadPage(page);
                }
            });

            // Function to load page data
            function loadPage(page) {
                let searchText = $('#search').val();
                
                $.ajax({
                    url: 'user-form.php',
                    type: 'POST',
                    data: { 
                        search: searchText,
                        ajax_page: page 
                    },
                    success: function (data) {
                        // Extract pagination data
                        let $temp = $('<div>').html(data);
                        let paginationData = $temp.find('#pagination-data');
                        
                        if (paginationData.length) {
                            totalPages = parseInt(paginationData.data('total-pages'));
                            currentPage = parseInt(paginationData.data('current-page'));
                            paginationData.remove();
                        }
                        
                        $('#table-data').html($temp.html());
                        generatePagination(currentPage, totalPages);
                    },
                    error: function (xhr, status, error) {
                        console.error('Pagination error:', error);
                    }
                });
            }

            // AJAX Search functionality with pagination
            $('#search').on('keyup', function () {
                let searchText = $(this).val();
                isSearching = searchText.length > 0;
                
                loadPage(1); // Reset to page 1 when searching
            });

            // Real-time Email Validation
            $('#email').on('keyup change', function () {
                var email = $(this).val();
                var editId = $('input[name="id"]').val() || '';

                if (email !== '' && email.includes('@')) {
                    $.ajax({
                        url: 'user-form.php',
                        method: 'POST',
                        data: { 
                            check_email: email,
                            edit_id: editId 
                        },
                        success: function (data) {
                            $('#email-status').html(data);
                            
                            if (data.includes('already')) {
                                $('#submitBtn').prop('disabled', true);
                            } else {
                                $('#submitBtn').prop('disabled', false);
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error('Email validation error:', error);
                        }
                    });
                } else {
                    $('#email-status').html('');
                    $('#submitBtn').prop('disabled', false);
                }
            });
        });
    </script>

</body>

</html>