<?php
session_start();
require_once 'users.php';

if (!isset($_SESSION["user_id"])) {
    header("location: index.php");
    exit;
}

if ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2) {
    echo "You do not have permission to view this page.";
    exit;
}

$conn = connectDB();

// Fetch all POs along with their items in a single query
$sql = "
    SELECT 
        po.id AS po_id,
        po.po_no,
        po.status,
        po.total_amount,
        po.created_at AS po_created_at,
        s.name AS supplier_name,
        r.requisition_no,
        pi.id AS po_item_id,
        pi.item_description,
        pi.quantity,
        pi.unit_price
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.id
    JOIN requisitions r ON po.requisition_id = r.id
    LEFT JOIN po_items pi ON po.id = pi.purchase_order_id
    ORDER BY po.created_at DESC, pi.id ASC
";

$result = $conn->query($sql);
$purchase_orders = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $po_id = $row['po_id'];

        if (!isset($purchase_orders[$po_id])) {
            // Initialize the PO
            $purchase_orders[$po_id] = [
                'po_no' => $row['po_no'],
                'status' => $row['status'],
                'total_amount' => $row['total_amount'],
                'supplier_name' => $row['supplier_name'],
                'requisition_no' => $row['requisition_no'],
                'created_at' => $row['po_created_at'],
                'items' => []
            ];
        }

        // Add PO item if it exists
        if ($row['po_item_id']) {
            $purchase_orders[$po_id]['items'][] = [
                'item_description' => $row['item_description'],
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price']
            ];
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
    <title>View Purchase Orders | Procurement System</title>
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
        
        .po-card {
            border-left: 4px solid var(--secondary-color);
            transition: all 0.3s;
        }
        
        .po-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        
        .status-issued {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-partially_invoiced {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-fully_invoiced {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status-completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .items-list {
            max-height: 200px;
            overflow-y: auto;
        }
        
        .items-list li {
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .items-list li:last-child {
            border-bottom: none;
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
            <?php if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2 || $_SESSION['role_id'] == 3) { ?>
            <li class="nav-item">
                <a class="nav-link" href="approve_requisitions.php">
                    <i class="fas fa-check-circle"></i>
                    <span>Approve Requisitions</span>
                </a>
            </li>
            <?php } ?>
            <?php if ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2) { ?>
            <li class="nav-item">
                <a class="nav-link active" href="view_purchase_orders.php">
                    <i class="fas fa-file-invoice"></i>
                    <span>Purchase Orders</span>
                </a>
            </li>
            <?php } ?>
            <?php if ($_SESSION['role_id'] == 1) { ?>
            <li class="nav-item">
                <a class="nav-link" href="manage_users.php">
                    <i class="fas fa-users"></i>
                    <span>Manage Users</span>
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
                <h2 class="mb-0">Purchase Orders</h2>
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

        <!-- Dashboard Content -->
        <div class="container-fluid">
            <div class="dashboard-card">
                <div class="card-header">
                    <i class="fas fa-file-invoice me-2"></i>All Purchase Orders
                </div>
                <div class="card-body">
                    <?php if (!empty($purchase_orders)) { ?>
                        <div class="row">
                            <?php foreach ($purchase_orders as $po_id => $po) { 
                                // Determine status class
                                $statusClass = 'status-' . strtolower($po['status']);
                            ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="dashboard-card po-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <h5 class="card-title">PO #<?php echo htmlspecialchars($po['po_no']); ?></h5>
                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $po['status'])); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <p class="mb-1"><strong>Requisition:</strong> <?php echo htmlspecialchars($po['requisition_no']); ?></p>
                                            <p class="mb-1"><strong>Supplier:</strong> <?php echo htmlspecialchars($po['supplier_name']); ?></p>
                                            <p class="mb-1"><strong>Created:</strong> <?php echo date('M j, Y', strtotime($po['created_at'])); ?></p>
                                        </div>
                                        
                                        <h6 class="mb-2">Items:</h6>
                                        <ul class="items-list ps-3 mb-3">
                                            <?php if (!empty($po['items'])) { ?>
                                                <?php foreach ($po['items'] as $item) { ?>
                                                    <li>
                                                        <?php echo htmlspecialchars($item['item_description']); ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            Qty: <?php echo htmlspecialchars($item['quantity']); ?> 
                                                            • Unit Price: $<?php echo number_format($item['unit_price'], 2); ?>
                                                        </small>
                                                    </li>
                                                <?php } ?>
                                            <?php } else { ?>
                                                <li class="text-muted">No items found</li>
                                            <?php } ?>
                                        </ul>
                                        
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <span class="fw-bold">Total: $<?php echo number_format($po['total_amount'], 2); ?></span>
                                            
                                            <?php if ($po['status'] == 'issued' || $po['status'] == 'partially_invoiced') { ?>
                                                <a href="create_invoice.php?po_id=<?php echo urlencode($po_id); ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-file-invoice-dollar me-1"></i>Create Invoice
                                                </a>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <div class="text-center py-5">
                            <i class="fas fa-file-invoice fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No Purchase Orders Found</h4>
                            <p class="text-muted">No purchase orders have been created yet.</p>
                        </div>
                    <?php } ?>
                </div>
            </div>
            
            <div class="mt-3">
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Bootstrap & Popper.js -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
</body>
</html>