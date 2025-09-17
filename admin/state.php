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
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_state'])) {
        $state_name = trim($_POST['state_name']);
        $country_id = (int)$_POST['country_id'];

        if (empty($state_name) || empty($country_id)) {
            $error_message = "All fields are required.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id FROM states WHERE state_name = ? AND country_id = ?");
                $stmt->execute([$state_name, $country_id]);

                if ($stmt->fetch()) {
                    $error_message = "State already exists in this country.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO states (state_name, country_id, status, created_at) VALUES (?, ?, 'active', NOW())");
                    $stmt->execute([$state_name, $country_id]);
                    $success_message = "State added successfully.";
                }
            } catch (PDOException $e) {
                $error_message = "Error adding state: " . $e->getMessage();
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_state'])) {
        $id = (int)$_POST['id'];
        $state_name = trim($_POST['state_name']);
        $country_id = (int)$_POST['country_id'];
        $status = $_POST['status'];

        if (empty($state_name) || empty($country_id)) {
            $error_message = "All fields are required.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE states SET state_name = ?, country_id = ?, status = ? WHERE id = ?");
                $stmt->execute([$state_name, $country_id, $status, $id]);
                $success_message = "State updated successfully.";
            } catch (PDOException $e) {
                $error_message = "Error updating state: " . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        // Check if state is being used
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cities WHERE state_id = ?");
        $stmt->execute([$_GET['delete']]);
        $usage_count = $stmt->fetch()['count'];

        if ($usage_count > 0) {
            $error_message = "Cannot delete state. It has {$usage_count} cities.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM states WHERE id = ?");
            $stmt->execute([$_GET['delete']]);
            $success_message = "State deleted successfully.";
        }
    } catch (PDOException $e) {
        $error_message = "Error deleting state.";
    }
}

// Get state for editing
$edit_state = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM states WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_state = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = "State not found.";
    }
}

// Fetch all countries for dropdown
try {
    $stmt = $pdo->prepare("SELECT * FROM countries WHERE status = 'active' ORDER BY country_name");
    $stmt->execute();
    $countries = $stmt->fetchAll();
} catch (PDOException $e) {
    $countries = [];
}

// Fetch all states
try {
    $stmt = $pdo->prepare("SELECT s.*, c.country_name, COUNT(ci.id) as city_count 
                          FROM states s 
                          JOIN countries c ON s.country_id = c.id 
                          LEFT JOIN cities ci ON s.id = ci.state_id 
                          GROUP BY s.id 
                          ORDER BY c.country_name, s.state_name");
    $stmt->execute();
    $states = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_message = "Error fetching states.";
    $states = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>States - REMS Admin</title>
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e1e1e1;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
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

        <a href="property-type.php" class="menu-item">
            <i class="fas fa-building"></i> Property Type
        </a>

        <a href="country.php" class="menu-item">
            <i class="fas fa-globe"></i> Country
        </a>

        <a href="state.php" class="menu-item active">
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
            <a href="index.php">Dashboard</a> > State
        </div>

        <div class="page-header">
            <h1 class="page-title">State Management</h1>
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
            <h3><?php echo $edit_state ? 'Edit State' : 'Add New State'; ?></h3>
            <form method="POST">
                <?php if ($edit_state): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_state['id']; ?>">
                <?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="country_id">Country</label>
                        <select id="country_id" name="country_id" required>
                            <option value="">Select Country</option>
                            <?php foreach ($countries as $country): ?>
                                <option value="<?php echo $country['id']; ?>"
                                    <?php echo ($edit_state && $edit_state['country_id'] == $country['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($country['country_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="state_name">State Name</label>
                        <input type="text" id="state_name" name="state_name"
                            value="<?php echo $edit_state ? htmlspecialchars($edit_state['state_name']) : ''; ?>"
                            placeholder="e.g., Maharashtra, California" required>
                    </div>

                    <?php if ($edit_state): ?>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="active" <?php echo ($edit_state['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($edit_state['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <button type="submit" name="<?php echo $edit_state ? 'update_state' : 'add_state'; ?>" class="btn btn-primary">
                            <i class="fas fa-<?php echo $edit_state ? 'save' : 'plus'; ?>"></i>
                            <?php echo $edit_state ? 'Update' : 'Add'; ?> State
                        </button>
                        <?php if ($edit_state): ?>
                            <a href="state.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- States List -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">States</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>S.NO</th>
                        <th>State Name</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th>Cities Count</th>
                        <th>Created Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($states)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #6c757d;">
                                No states found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($states as $index => $state): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($state['state_name']); ?></td>
                                <td><?php echo htmlspecialchars($state['country_name']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $state['status']; ?>">
                                        <?php echo ucfirst($state['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $state['city_count']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($state['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $state['id']; ?>" class="btn btn-info btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if ($state['city_count'] == 0): ?>
                                        <a href="?delete=<?php echo $state['id']; ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this state?')">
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