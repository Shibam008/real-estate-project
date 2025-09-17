<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();
$error_message = '';
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_type'])) {
        // Add new property type
        $type_name = trim($_POST['type_name']);
        
        if (empty($type_name)) {
            $error_message = "Property type name is required.";
        } else {
            try {
                // Check if type already exists
                $stmt = $pdo->prepare("SELECT id FROM property_types WHERE type_name = ?");
                $stmt->execute([$type_name]);
                if ($stmt->fetch()) {
                    $error_message = "Property type already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO property_types (type_name, status) VALUES (?, 'active')");
                    $stmt->execute([$type_name]);
                    $success_message = "Property type added successfully.";
                }
            } catch(PDOException $e) {
                $error_message = "Error adding property type.";
            }
        }
    }
    
    if (isset($_POST['update_type'])) {
        // Update property type
        $id = (int)$_POST['id'];
        $type_name = trim($_POST['type_name']);
        $status = $_POST['status'];
        
        if (empty($type_name)) {
            $error_message = "Property type name is required.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE property_types SET type_name = ?, status = ? WHERE id = ?");
                $stmt->execute([$type_name, $status, $id]);
                $success_message = "Property type updated successfully.";
            } catch(PDOException $e) {
                $error_message = "Error updating property type.";
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        // Check if property type is being used
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM properties WHERE property_type_id = ?");
        $stmt->execute([$_GET['delete']]);
        $usage_count = $stmt->fetch()['count'];
        
        if ($usage_count > 0) {
            $error_message = "Cannot delete property type. It is being used by {$usage_count} properties.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM property_types WHERE id = ?");
            $stmt->execute([$_GET['delete']]);
            $success_message = "Property type deleted successfully.";
        }
    } catch(PDOException $e) {
        $error_message = "Error deleting property type.";
    }
}

// Get property types for editing
$edit_type = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM property_types WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_type = $stmt->fetch();
    } catch(PDOException $e) {
        $error_message = "Property type not found.";
    }
}

// Fetch all property types
try {
    $stmt = $pdo->prepare("SELECT pt.*, COUNT(p.id) as property_count 
                          FROM property_types pt 
                          LEFT JOIN properties p ON pt.id = p.property_type_id 
                          GROUP BY pt.id 
                          ORDER BY pt.type_name");
    $stmt->execute();
    $property_types = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Error fetching property types.";
    $property_types = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Types - REMS Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .form-row {
            display: flex;
            gap: 15px;
            align-items: end;
            margin-bottom: 15px;
        }
        .form-group {
            flex: 1;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e1e1e1;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #4a90e2;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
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
            <span>Admin</span>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">MENU</div>
        
        <a href="index.php" class="menu-item">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        
        <a href="property-type.php" class="menu-item active">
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
            <a href="index.php">Dashboard</a> > Property Type
        </div>

        <div class="page-header">
            <h1 class="page-title">Property Type Management</h1>
        </div>

        <?php if (!empty($success_message)): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- Add/Edit Form -->
        <div class="form-container">
            <h3><?php echo $edit_type ? 'Edit Property Type' : 'Add New Property Type'; ?></h3>
            <form method="POST">
                <?php if ($edit_type): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_type['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="type_name">Property Type Name</label>
                        <input type="text" id="type_name" name="type_name" 
                               value="<?php echo $edit_type ? htmlspecialchars($edit_type['type_name']) : ''; ?>" 
                               placeholder="e.g., Apartment, House, Villa" required>
                    </div>
                    
                    <?php if ($edit_type): ?>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="active" <?php echo ($edit_type['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($edit_type['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <button type="submit" name="<?php echo $edit_type ? 'update_type' : 'add_type'; ?>" class="btn btn-primary">
                            <i class="fas fa-<?php echo $edit_type ? 'save' : 'plus'; ?>"></i>
                            <?php echo $edit_type ? 'Update' : 'Add'; ?> Property Type
                        </button>
                        <?php if ($edit_type): ?>
                            <a href="property-type.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Property Types List -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">Property Types</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>S.NO</th>
                        <th>Property Type</th>
                        <th>Status</th>
                        <th>Properties Count</th>
                        <th>Created Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($property_types)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 30px; color: #6c757d;">
                                No property types found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($property_types as $index => $type): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($type['type_name']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $type['status']; ?>">
                                        <?php echo ucfirst($type['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $type['property_count']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($type['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $type['id']; ?>" class="btn btn-info btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if ($type['property_count'] == 0): ?>
                                        <a href="?delete=<?php echo $type['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to delete this property type?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>