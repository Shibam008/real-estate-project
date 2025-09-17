<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();

// Get dashboard statistics
try {
    // Count property types
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM property_types WHERE status = 'active'");
    $stmt->execute();
    $total_property_types = $stmt->fetch()['count'];

    // Count countries
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM countries WHERE status = 'active'");
    $stmt->execute();
    $total_countries = $stmt->fetch()['count'];

    // Count states
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM states WHERE status = 'active'");
    $stmt->execute();
    $total_states = $stmt->fetch()['count'];

    // Count cities
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cities WHERE status = 'active'");
    $stmt->execute();
    $total_cities = $stmt->fetch()['count'];

    // Count agents
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE user_type = 'agent' AND status = 'active'");
    $stmt->execute();
    $total_agents = $stmt->fetch()['count'];

    // Count owners
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE user_type = 'owner' AND status = 'active'");
    $stmt->execute();
    $total_owners = $stmt->fetch()['count'];

    // Count users (buyers)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE user_type = 'buyer' AND status = 'active'");
    $stmt->execute();
    $total_users = $stmt->fetch()['count'];

    // Count properties
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM properties");
    $stmt->execute();
    $total_properties = $stmt->fetch()['count'];

} catch(PDOException $e) {
    $error_message = "Error fetching dashboard data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REMS - Admin Dashboard</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="logo">REMS</div>
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <span>Admin</span>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">MENU</div>
        
        <a href="index.php" class="menu-item active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <a href="property-type.php" class="menu-item">
            <i class="fas fa-building"></i> Property Type
        </a>
        
        <a href="country.php" class="menu-item">
            <i class="fas fa-globe"></i> Country
        </a>
        
        <a href="state.php" class="menu-item">
            <i class="fas fa-map"></i> State
        </a>
        
        <a href="city.php" class="menu-item">
            <i class="fas fa-city"></i> City
        </a>
        
        <a href="owners.php" class="menu-item">
            <i class="fas fa-users"></i> Owner
        </a>
        
        <a href="agents.php" class="menu-item">
            <i class="fas fa-user-tie"></i> Agents
        </a>
        
        <a href="users.php" class="menu-item">
            <i class="fas fa-user"></i> Users
        </a>
        
        <a href="properties.php" class="menu-item">
            <i class="fas fa-list"></i> List of Properties
        </a>
        
        <a href="reviews.php" class="menu-item">
            <i class="fas fa-star"></i> Reviews
        </a>
        
        <div class="menu-section">FEATURES</div>
        
        <a href="pages.php" class="menu-item">
            <i class="fas fa-file-alt"></i> Pages
        </a>
        
        <a href="search.php" class="menu-item">
            <i class="fas fa-search"></i> Search Property
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="breadcrumb">
            <a href="index.php">Dashboard</a> > Admin Dashboard
        </div>

        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
        </div>

        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-cards">
            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-building"></i>
                </div>
                <div class="card-header">Total Property Type</div>
                <div class="card-value"><?php echo $total_property_types; ?></div>
                <a href="property-type.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-globe"></i>
                </div>
                <div class="card-header">Total Country</div>
                <div class="card-value"><?php echo $total_countries; ?></div>
                <a href="country.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-map"></i>
                </div>
                <div class="card-header">Total State</div>
                <div class="card-value"><?php echo $total_states; ?></div>
                <a href="state.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-city"></i>
                </div>
                <div class="card-header">Total City</div>
                <div class="card-value"><?php echo $total_cities; ?></div>
                <a href="city.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="card-header">Total Agents Listed</div>
                <div class="card-value"><?php echo $total_agents; ?></div>
                <a href="agents.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-header">Total Owners Listed</div>
                <div class="card-value"><?php echo $total_owners; ?></div>
                <a href="owners.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="card-header">Total Users</div>
                <div class="card-value"><?php echo $total_users; ?></div>
                <a href="users.php" class="card-link">View Details</a>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">
                    <i class="fas fa-list"></i>
                </div>
                <div class="card-header">Total Property Listed</div>
                <div class="card-value"><?php echo $total_properties; ?></div>
                <a href="properties.php" class="card-link">View Details</a>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>