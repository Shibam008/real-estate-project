<?php
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getConnection();

// Handle property deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $success_message = "Property deleted successfully.";
    } catch(PDOException $e) {
        $error_message = "Error deleting property: " . $e->getMessage();
    }
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where_clause = '';
$params = [];

if (!empty($search)) {
    $where_clause = "WHERE p.property_id LIKE ? OR p.title LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?";
    $search_param = "%{$search}%";
    $params = [$search_param, $search_param, $search_param, $search_param];
}

try {
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM properties p 
                   JOIN users u ON p.owner_id = u.id " . $where_clause;
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_records = $stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);

    // Get properties with owner details
    $query = "SELECT p.*, u.full_name, u.phone 
              FROM properties p 
              JOIN users u ON p.owner_id = u.id 
              {$where_clause}
              ORDER BY p.created_at DESC 
              LIMIT {$limit} OFFSET {$offset}";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $properties = $stmt->fetchAll();

} catch(PDOException $e) {
    $error_message = "Error fetching properties: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listed Properties - REMS Admin</title>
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
        
        <a href="index.php" class="menu-item">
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
        
        <a href="properties.php" class="menu-item active">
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
            <a href="index.php">Dashboard</a> > Listed Properties
        </div>

        <div class="page-header">
            <h1 class="page-title">Listed Properties</h1>
        </div>

        <?php if (isset($success_message)): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <div class="table-header">
                <div class="table-title">Listed Properties</div>
                <div class="table-controls">
                    <label>Show 
                        <select class="entries-select" onchange="changeLimit(this.value)">
                            <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                        </select>
                        entries
                    </label>
                    
                    <input type="text" class="search-input" placeholder="Search..." 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           onkeyup="searchProperties(this.value)">
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>S.NO</th>
                        <th>Property ID</th>
                        <th>Property Title</th>
                        <th>Full Name</th>
                        <th>Mobile Number</th>
                        <th>Listing Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($properties)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px; color: #6c757d;">
                                No properties found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($properties as $index => $property): ?>
                            <tr>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($property['property_id']); ?></td>
                                <td><?php echo htmlspecialchars($property['title']); ?></td>
                                <td><?php echo htmlspecialchars($property['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($property['phone']); ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($property['created_at'])); ?></td>
                                <td>
                                    <a href="view-property.php?id=<?php echo $property['id']; ?>" 
                                       class="btn btn-info btn-sm">View</a>
                                    <a href="?delete=<?php echo $property['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Are you sure you want to delete this property?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <span>Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_records); ?> of <?php echo $total_records; ?> entries</span>
                    
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&limit=<?php echo $limit; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&limit=<?php echo $limit; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&limit=<?php echo $limit; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function changeLimit(limit) {
            const currentUrl = new URL(window.location);
            currentUrl.searchParams.set('limit', limit);
            currentUrl.searchParams.set('page', '1'); // Reset to first page
            window.location = currentUrl.toString();
        }

        function searchProperties(search) {
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(() => {
                const currentUrl = new URL(window.location);
                if (search.trim() === '') {
                    currentUrl.searchParams.delete('search');
                } else {
                    currentUrl.searchParams.set('search', search);
                }
                currentUrl.searchParams.set('page', '1'); // Reset to first page
                window.location = currentUrl.toString();
            }, 500);
        }
    </script>
</body>
</html>