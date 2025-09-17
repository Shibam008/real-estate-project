<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$user_name = $_SESSION['user_name'];

try {
    // Get user details
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    // Get user statistics based on user type
    if ($user_type == 'owner' || $user_type == 'agent') {
        // Get property statistics
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_properties FROM properties WHERE owner_id = ?");
        $stmt->execute([$user_id]);
        $total_properties = $stmt->fetch()['total_properties'];

        $stmt = $pdo->prepare("SELECT COUNT(*) as available_properties FROM properties WHERE owner_id = ? AND status = 'available'");
        $stmt->execute([$user_id]);
        $available_properties = $stmt->fetch()['available_properties'];

        $stmt = $pdo->prepare("SELECT COUNT(*) as sold_rented FROM properties WHERE owner_id = ? AND status IN ('sold', 'rented')");
        $stmt->execute([$user_id]);
        $sold_rented = $stmt->fetch()['sold_rented'];

        // Get enquiries received
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_enquiries 
                              FROM enquiries e 
                              JOIN properties p ON e.property_id = p.id 
                              WHERE p.owner_id = ?");
        $stmt->execute([$user_id]);
        $total_enquiries = $stmt->fetch()['total_enquiries'];

        // Get recent enquiries
        $stmt = $pdo->prepare("SELECT e.*, p.title as property_title, u.full_name as enquirer_name
                              FROM enquiries e 
                              JOIN properties p ON e.property_id = p.id 
                              JOIN users u ON e.user_id = u.id
                              WHERE p.owner_id = ? 
                              ORDER BY e.created_at DESC 
                              LIMIT 5");
        $stmt->execute([$user_id]);
        $recent_enquiries = $stmt->fetchAll();

        // Get recent properties
        $stmt = $pdo->prepare("SELECT p.*, pt.type_name, c.city_name 
                              FROM properties p 
                              JOIN property_types pt ON p.property_type_id = pt.id
                              JOIN cities c ON p.city_id = c.id
                              WHERE p.owner_id = ? 
                              ORDER BY p.created_at DESC 
                              LIMIT 5");
        $stmt->execute([$user_id]);
        $recent_properties = $stmt->fetchAll();
    } else {
        // Buyer statistics
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_enquiries FROM enquiries WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $total_enquiries = $stmt->fetch()['total_enquiries'];

        // Get recent enquiries made by buyer
        $stmt = $pdo->prepare("SELECT e.*, p.title as property_title, p.property_id, u.full_name as owner_name
                              FROM enquiries e 
                              JOIN properties p ON e.property_id = p.id 
                              JOIN users u ON p.owner_id = u.id
                              WHERE e.user_id = ? 
                              ORDER BY e.created_at DESC 
                              LIMIT 5");
        $stmt->execute([$user_id]);
        $recent_enquiries = $stmt->fetchAll();
    }

} catch(PDOException $e) {
    $error_message = "Error loading dashboard data.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - REMS</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .user-sidebar {
            background: #2c3e50;
        }
        .welcome-section {
            background: linear-gradient(135deg, #4a90e2, #357abd);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        .welcome-title {
            font-size: 28px;
            font-weight: 300;
            margin-bottom: 10px;
        }
        .user-type-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            text-transform: capitalize;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .quick-action {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
            text-decoration: none;
            color: #333;
            transition: transform 0.2s ease;
        }
        .quick-action:hover {
            transform: translateY(-2px);
            text-decoration: none;
            color: #333;
        }
        .quick-action i {
            font-size: 24px;
            color: #4a90e2;
            margin-bottom: 10px;
        }
        .recent-section {
            background: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #2c3e50;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        .enquiry-item, .property-item {
            padding: 15px;
            border-left: 4px solid #4a90e2;
            background: #f8f9fa;
            margin-bottom: 15px;
            border-radius: 0 8px 8px 0;
        }
        .enquiry-item:last-child, .property-item:last-child {
            margin-bottom: 0;
        }
        .item-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .item-meta {
            font-size: 14px;
            color: #6c757d;
        }
        .status-pending { color: #ffc107; }
        .status-answered { color: #28a745; }
        .status-closed { color: #6c757d; }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="logo">REMS</div>
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <span><?php echo htmlspecialchars($user_name); ?></span>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar user-sidebar">
        <div class="sidebar-header">MY ACCOUNT</div>
        
        <a href="dashboard.php" class="menu-item active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <a href="profile.php" class="menu-item">
            <i class="fas fa-user-edit"></i> Edit Profile
        </a>
        
        <?php if ($user_type == 'owner' || $user_type == 'agent'): ?>
            <a href="add-property.php" class="menu-item">
                <i class="fas fa-plus"></i> Add Property
            </a>
            
            <a href="my-properties.php" class="menu-item">
                <i class="fas fa-home"></i> My Properties
            </a>
            
            <a href="enquiries.php" class="menu-item">
                <i class="fas fa-envelope"></i> Received Enquiries
            </a>
        <?php endif; ?>
        
        <?php if ($user_type == 'buyer'): ?>
            <a href="my-enquiries.php" class="menu-item">
                <i class="fas fa-envelope"></i> My Enquiries
            </a>
        <?php endif; ?>
        
        <a href="../properties.php" class="menu-item">
            <i class="fas fa-search"></i> Browse Properties
        </a>
        
        <div class="menu-section">ACCOUNT</div>
        
        <a href="change-password.php" class="menu-item">
            <i class="fas fa-lock"></i> Change Password
        </a>
        
        <a href="logout.php" class="menu-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="welcome-section">
            <h1 class="welcome-title">Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
            <span class="user-type-badge"><?php echo ucfirst($user_type); ?> Account</span>
        </div>

        <!-- Statistics Cards -->
        <?php if ($user_type == 'owner' || $user_type == 'agent'): ?>
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="card-header">Total Properties</div>
                    <div class="card-value"><?php echo $total_properties ?? 0; ?></div>
                    <a href="my-properties.php" class="card-link">View Properties</a>
                </div>

                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-header">Available Properties</div>
                    <div class="card-value"><?php echo $available_properties ?? 0; ?></div>
                    <a href="my-properties.php" class="card-link">View Available</a>
                </div>

                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="card-header">Sold/Rented</div>
                    <div class="card-value"><?php echo $sold_rented ?? 0; ?></div>
                    <a href="my-properties.php" class="card-link">View Details</a>
                </div>

                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="card-header">Total Enquiries</div>
                    <div class="card-value"><?php echo $total_enquiries ?? 0; ?></div>
                    <a href="enquiries.php" class="card-link">View Enquiries</a>
                </div>
            </div>
        <?php else: ?>
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="card-header">My Enquiries</div>
                    <div class="card-value"><?php echo $total_enquiries ?? 0; ?></div>
                    <a href="my-enquiries.php" class="card-link">View Enquiries</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <?php if ($user_type == 'owner' || $user_type == 'agent'): ?>
                <a href="add-property.php" class="quick-action">
                    <i class="fas fa-plus"></i>
                    <div>Add New Property</div>
                </a>
                <a href="my-properties.php" class="quick-action">
                    <i class="fas fa-home"></i>
                    <div>Manage Properties</div>
                </a>
                <a href="enquiries.php" class="quick-action">
                    <i class="fas fa-envelope"></i>
                    <div>View Enquiries</div>
                </a>
            <?php endif; ?>
            <a href="../properties.php" class="quick-action">
                <i class="fas fa-search"></i>
                <div>Browse Properties</div>
            </a>
            <a href="profile.php" class="quick-action">
                <i class="fas fa-user-edit"></i>
                <div>Edit Profile</div>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <!-- Recent Enquiries -->
            <div class="recent-section">
                <h3 class="section-title">
                    <?php echo ($user_type == 'buyer') ? 'My Recent Enquiries' : 'Recent Enquiries Received'; ?>
                </h3>
                
                <?php if (!empty($recent_enquiries)): ?>
                    <?php foreach ($recent_enquiries as $enquiry): ?>
                        <div class="enquiry-item">
                            <div class="item-title"><?php echo htmlspecialchars($enquiry['property_title']); ?></div>
                            <div class="item-meta">
                                <?php if ($user_type == 'buyer'): ?>
                                    <strong>To:</strong> <?php echo htmlspecialchars($enquiry['owner_name']); ?><br>
                                <?php else: ?>
                                    <strong>From:</strong> <?php echo htmlspecialchars($enquiry['enquirer_name']); ?><br>
                                <?php endif; ?>
                                <strong>Status:</strong> <span class="status-<?php echo $enquiry['status']; ?>"><?php echo ucfirst($enquiry['status']); ?></span><br>
                                <strong>Date:</strong> <?php echo date('M d, Y', strtotime($enquiry['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #6c757d; text-align: center; padding: 20px;">No enquiries found.</p>
                <?php endif; ?>
            </div>

            <!-- Recent Properties (for owners/agents only) -->
            <?php if ($user_type == 'owner' || $user_type == 'agent'): ?>
                <div class="recent-section">
                    <h3 class="section-title">My Recent Properties</h3>
                    
                    <?php if (!empty($recent_properties)): ?>
                        <?php foreach ($recent_properties as $property): ?>
                            <div class="property-item">
                                <div class="item-title"><?php echo htmlspecialchars($property['title']); ?></div>
                                <div class="item-meta">
                                    <strong>Type:</strong> <?php echo htmlspecialchars($property['type_name']); ?><br>
                                    <strong>Location:</strong> <?php echo htmlspecialchars($property['city_name']); ?><br>
                                    <strong>Price:</strong> ₹<?php echo number_format($property['price']); ?><br>
                                    <strong>Status:</strong> <?php echo ucfirst($property['status']); ?><br>
                                    <strong>Listed:</strong> <?php echo date('M d, Y', strtotime($property['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #6c757d; text-align: center; padding: 20px;">No properties found.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>