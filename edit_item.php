<?php
session_start();
require_once 'users.php'; // Reuse the database connection

if (!isset($_SESSION["user_id"]) || !isset($_GET['id'])) {
    header("location: index.php");
    exit;
}

// Get user role name for display
$user_role_id = $_SESSION['role_id'];
$role_name = getUserRoleName($user_role_id);
$_SESSION['role_name'] = $role_name;

$message = '';
$item_id = $_GET['id'];
$item_to_edit = null;
$gl_accounts = [];
$spend_categories = [];

$conn = connectDB();

// Fetch GL accounts for the form dropdown
$sql_gl = "SELECT id, CONCAT(account_no, ' - ', account_name) AS display_name FROM gl_accounts ORDER BY account_no ASC";
$gl_result = $conn->query($sql_gl);
if ($gl_result) {
    while ($row = $gl_result->fetch_assoc()) {
        $gl_accounts[] = $row;
    }
}

// Fetch spend categories for the form dropdown
$sql_sc = "SELECT id, name FROM spend_categories ORDER BY name ASC";
$sc_result = $conn->query($sql_sc);
if ($sc_result) {
    while ($row = $sc_result->fetch_assoc()) {
        $spend_categories[] = $row;
    }
}

// Fetch the item to be edited
$sql_item = "SELECT * FROM items WHERE id = ?";
$stmt_item = $conn->prepare($sql_item);
if ($stmt_item === false) {
    die("Error preparing item query: " . $conn->error);
}
$stmt_item->bind_param("i", $item_id);
$stmt_item->execute();
$result_item = $stmt_item->get_result();
if ($result_item->num_rows > 0) {
    $item_to_edit = $result_item->fetch_assoc();
} else {
    $message = '<div class="alert alert-danger" role="alert">Item not found.</div>';
}
$stmt_item->close();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_item'])) {
    $item_description = $_POST['item_description'];
    $unit_of_measure = $_POST['unit_of_measure'];
    $gl_account_id = $_POST['gl_account_id'];
    $spend_category_id = $_POST['spend_category_id'];

    if (empty($item_description) || empty($unit_of_measure) || empty($gl_account_id) || empty($spend_category_id)) {
        $message = '<div class="alert alert-danger" role="alert">Please fill in all required fields.</div>';
    } else {
        $sql_update = "UPDATE items SET item_description = ?, unit_of_measure = ?, gl_account_id = ?, spend_category_id = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        
        if ($stmt_update === false) {
            $message = '<div class="alert alert-danger" role="alert">Error preparing update statement: ' . $conn->error . '</div>';
        } else {
            $stmt_update->bind_param("ssiii", $item_description, $unit_of_measure, $gl_account_id, $spend_category_id, $item_id);
            if ($stmt_update->execute()) {
                $message = '<div class="alert alert-success" role="alert">Item updated successfully!</div>';
                // Refresh the item data to show the new values
                $item_to_edit['item_description'] = $item_description;
                $item_to_edit['unit_of_measure'] = $unit_of_measure;
                $item_to_edit['gl_account_id'] = $gl_account_id;
                $item_to_edit['spend_category_id'] = $spend_category_id;
            } else {
                $message = '<div class="alert alert-danger" role="alert">Error updating item: ' . $stmt_update->error . '</div>';
            }
            $stmt_update->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Item | Procurement System</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
        }
        
        body {
            background-color: #f5f7f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: var(--primary-color);
            color: white;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            padding-top: 20px;
            transition: all 0.3s;
            z-index: 1000;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 20px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 20px;
            border: none;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }
        
        .required-field::after {
            content: "*";
            color: var(--accent-color);
            margin-left: 4px;
        }
        
        .breadcrumb {
            background-color: transparent;
            padding: 0;
            margin-bottom: 20px;
        }
        
        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
                text-align: center;
            }
            
            .sidebar .nav-link span {
                display: none;
            }
            
            .sidebar .nav-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h4>Procurement System</h4>
            <div class="text-muted small"><?php echo htmlspecialchars($_SESSION['role_name']); ?></div>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="create_requisition.php">
                    <i class="fas fa-file-alt"></i>
                    <span>Create Requisition</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="view_my_requisitions.php">
                    <i class="fas fa-list"></i>
                    <span>My Requisitions</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="inbox.php">
                    <i class="fas fa-inbox"></i>
                    <span>Inbox</span>
                </a>
            </li>
            <?php if ($user_role_id == 1 || $user_role_id == 2 || $user_role_id == 3) { ?>
            <li class="nav-item">
                <a class="nav-link" href="approve_requisitions.php">
                    <i class="fas fa-check-circle"></i>
                    <span>Approve Requisitions</span>
                </a>
            </li>
            <?php } ?>
            <?php if ($user_role_id == 1) { ?>
            <li class="nav-item">
                <a class="nav-link" href="manage_users.php">
                    <i class="fas fa-users"></i>
                    <span>Manage Users</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage_items.php">
                    <i class="fas fa-boxes"></i>
                    <span>Manage Items</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="create_item.php">
                    <i class="fas fa-cube"></i>
                    <span>Create Item</span>
                </a>
            </li>
            <?php } ?>
            <li class="nav-item">
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg mb-4">
            <div class="container-fluid">
                <h2 class="mb-0">Edit Item</h2>
                <div class="d-flex align-items-center">
                    <span class="me-3">Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
                    <div class="dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-home me-1"></i>Dashboard</a></li>
                <li class="breadcrumb-item"><a href="manage_items.php">Items</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Item</li>
            </ol>
        </nav>

        <!-- Content -->
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <div class="card-header py-3">
                            <h4 class="m-0"><i class="fas fa-edit me-2"></i>Edit Item</h4>
                        </div>
                        <div class="card-body">
                            <?php echo $message; ?>
                            
                            <?php if ($item_to_edit) { ?>
                            <div class="alert alert-info mb-4">
                                <h5 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Editing Item</h5>
                                <p class="mb-0">Update the item information below. All fields are required.</p>
                            </div>

                            <form method="post" action="edit_item.php?id=<?php echo htmlspecialchars($item_id); ?>" id="itemForm">
                                <div class="row mb-4">
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <label for="item_description" class="form-label required-field">Item Description</label>
                                            <input type="text" class="form-control" id="item_description" name="item_description" value="<?php echo htmlspecialchars($item_to_edit['item_description']); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="unit_of_measure" class="form-label required-field">Unit of Measure</label>
                                            <input type="text" class="form-control" id="unit_of_measure" name="unit_of_measure" value="<?php echo htmlspecialchars($item_to_edit['unit_of_measure']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="spend_category_id" class="form-label required-field">Spend Category</label>
                                            <select id="spend_category_id" name="spend_category_id" class="form-select" required>
                                                <option value="">Select Spend Category</option>
                                                <?php foreach ($spend_categories as $category) { ?>
                                                    <option value="<?php echo htmlspecialchars($category['id']); ?>" <?php if ($category['id'] == $item_to_edit['spend_category_id']) echo 'selected'; ?>>
                                                        <?php echo htmlspecialchars($category['name']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <label for="gl_account_id" class="form-label required-field">GL Account</label>
                                            <select id="gl_account_id" name="gl_account_id" class="form-select" required>
                                                <option value="">Select GL Account</option>
                                                <?php foreach ($gl_accounts as $account) { ?>
                                                    <option value="<?php echo htmlspecialchars($account['id']); ?>" <?php if ($account['id'] == $item_to_edit['gl_account_id']) echo 'selected'; ?>>
                                                        <?php echo htmlspecialchars($account['display_name']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-md-12 d-flex justify-content-end">
                                        <a href="manage_items.php" class="btn btn-secondary me-3">
                                            <i class="fas fa-arrow-left me-1"></i> Cancel
                                        </a>
                                        <button type="submit" name="update_item" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i> Update Item
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <?php } else { ?>
                                <div class="alert alert-warning">
                                    <h5 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Item Not Found</h5>
                                    <p class="mb-0">No item found to edit. Please select a valid item from the <a href="manage_items.php">items list</a>.</p>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('itemForm');
            
            if (form) {
                form.addEventListener('submit', function(e) {
                    let valid = true;
                    const requiredFields = form.querySelectorAll('[required]');
                    
                    requiredFields.forEach(field => {
                        if (!field.value) {
                            valid = false;
                            field.classList.add('is-invalid');
                        } else {
                            field.classList.remove('is-invalid');
                        }
                    });
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Please fill in all required fields.');
                    }
                });
            }
        });
    </script>
</body>
</html>