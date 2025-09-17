<?php
require_once 'config/database.php';
$pdo = getConnection();

// Get filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$city_filter = isset($_GET['city']) ? (int)$_GET['city'] : '';
$type_filter = isset($_GET['type']) ? (int)$_GET['type'] : '';
$listing_type = isset($_GET['listing_type']) ? $_GET['listing_type'] : '';
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : '';
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : '';

// Pagination
$limit = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where_conditions = ["p.status = 'available'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.title LIKE ? OR p.description LIKE ? OR c.city_name LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($city_filter)) {
    $where_conditions[] = "p.city_id = ?";
    $params[] = $city_filter;
}

if (!empty($type_filter)) {
    $where_conditions[] = "p.property_type_id = ?";
    $params[] = $type_filter;
}

if (!empty($listing_type)) {
    $where_conditions[] = "p.listing_type = ?";
    $params[] = $listing_type;
}

if (!empty($min_price)) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $min_price;
}

if (!empty($max_price)) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $max_price;
}

$where_clause = implode(' AND ', $where_conditions);

try {
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total 
                   FROM properties p 
                   JOIN property_types pt ON p.property_type_id = pt.id
                   JOIN cities c ON p.city_id = c.id
                   JOIN states s ON p.state_id = s.id
                   WHERE {$where_clause}";
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_properties = $stmt->fetch()['total'];
    $total_pages = ceil($total_properties / $limit);

    // Get properties
    $query = "SELECT p.*, pt.type_name, c.city_name, s.state_name, u.full_name as owner_name, u.phone as owner_phone
              FROM properties p 
              JOIN property_types pt ON p.property_type_id = pt.id
              JOIN cities c ON p.city_id = c.id
              JOIN states s ON p.state_id = s.id
              JOIN users u ON p.owner_id = u.id
              WHERE {$where_clause}
              ORDER BY p.created_at DESC 
              LIMIT {$limit} OFFSET {$offset}";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $properties = $stmt->fetchAll();

    // Get filter options
    $stmt = $pdo->prepare("SELECT * FROM cities WHERE status = 'active' ORDER BY city_name");
    $stmt->execute();
    $cities = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM property_types WHERE status = 'active' ORDER BY type_name");
    $stmt->execute();
    $property_types = $stmt->fetchAll();

} catch(PDOException $e) {
    $properties = [];
    $cities = [];
    $property_types = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - REMS</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .properties-header {
            background: linear-gradient(135deg, #4a90e2, #357abd);
            color: white;
            padding: 100px 0 50px;
            text-align: center;
        }
        .properties-title {
            font-size: 3rem;
            font-weight: 300;
            margin-bottom: 1rem;
        }
        .filters-section {
            background: white;
            padding: 30px 0;
            border-bottom: 1px solid #eee;
        }
        .filters-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-weight: 500;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        .filter-group input,
        .filter-group select {
            padding: 10px 12px;
            border: 2px solid #e1e1e1;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #4a90e2;
        }
        .filter-btn {
            padding: 10px 20px;
            background: #4a90e2;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        .filter-btn:hover {
            background: #357abd;
        }
        .results-section {
            padding: 50px 0;
            background: #f8f9fa;
        }
        .results-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
        }
        .results-count {
            font-size: 18px;
            color: #666;
        }
        .sort-options {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .no-results i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 40px;
        }
        .pagination a,
        .pagination span {
            padding: 10px 15px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            text-decoration: none;
            color: #6c757d;
            transition: all 0.3s ease;
        }
        .pagination a:hover {
            background: #4a90e2;
            color: white;
            border-color: #4a90e2;
        }
        .pagination .current {
            background: #4a90e2;
            color: white;
            border-color: #4a90e2;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-brand">
                <a href="index.php" class="logo">REMS</a>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="properties.php" class="nav-link active">Properties</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <div class="nav-auth">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="user/dashboard.php" class="nav-link">Dashboard</a>
                        <a href="user/logout.php" class="btn btn-secondary">Logout</a>
                    <?php else: ?>
                        <a href="user/login.php" class="nav-link">Login</a>
                        <a href="user/register.php" class="btn btn-primary">Register</a>
                    <?php endif; ?>
                    <a href="admin/login.php" class="btn btn-secondary">Admin</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Properties Header -->
    <section class="properties-header">
        <div class="container">
            <h1 class="properties-title">Find Your Perfect Property</h1>
            <p>Discover amazing properties for sale and rent</p>
        </div>
    </section>

    <!-- Filters Section -->
    <section class="filters-section">
        <div class="filters-container">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" placeholder="Search properties..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="filter-group">
                    <label for="city">City</label>
                    <select id="city" name="city">
                        <option value="">All Cities</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?php echo $city['id']; ?>" 
                                    <?php echo ($city_filter == $city['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($city['city_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="type">Property Type</label>
                    <select id="type" name="type">
                        <option value="">All Types</option>
                        <?php foreach ($property_types as $type): ?>
                            <option value="<?php echo $type['id']; ?>" 
                                    <?php echo ($type_filter == $type['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="listing_type">For</label>
                    <select id="listing_type" name="listing_type">
                        <option value="">Sale & Rent</option>
                        <option value="sale" <?php echo ($listing_type == 'sale') ? 'selected' : ''; ?>>Sale</option>
                        <option value="rent" <?php echo ($listing_type == 'rent') ? 'selected' : ''; ?>>Rent</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="min_price">Min Price</label>
                    <input type="number" id="min_price" name="min_price" placeholder="Min Price" 
                           value="<?php echo $min_price; ?>">
                </div>
                
                <div class="filter-group">
                    <label for="max_price">Max Price</label>
                    <input type="number" id="max_price" name="max_price" placeholder="Max Price" 
                           value="<?php echo $max_price; ?>">
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Results Section -->
    <section class="results-section">
        <div class="container">
            <div class="results-header">
                <div class="results-count">
                    Showing <?php echo count($properties); ?> of <?php echo $total_properties; ?> properties
                </div>
            </div>

            <?php if (empty($properties)): ?>
                <div class="no-results">
                    <i class="fas fa-home"></i>
                    <h3>No Properties Found</h3>
                    <p>Try adjusting your search filters to find more properties.</p>
                </div>
            <?php else: ?>
                <div class="properties-grid">
                    <?php foreach ($properties as $property): ?>
                        <div class="property-card">
                            <div class="property-image">
                                <?php if ($property['featured_image']): ?>
                                    <img src="<?php echo PROPERTY_IMAGE_PATH . $property['featured_image']; ?>" 
                                         alt="<?php echo htmlspecialchars($property['title']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                        <span>No Image</span>
                                    </div>
                                <?php endif; ?>
                                <div class="property-badge">
                                    <?php echo ucfirst($property['listing_type']); ?>
                                </div>
                            </div>
                            <div class="property-info">
                                <h3 class="property-title"><?php echo htmlspecialchars($property['title']); ?></h3>
                                <p class="property-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($property['city_name'] . ', ' . $property['state_name']); ?>
                                </p>
                                <div class="property-details">
                                    <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> Beds</span>
                                    <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> Baths</span>
                                    <span><i class="fas fa-ruler-combined"></i> <?php echo number_format($property['area_sqft']); ?> sqft</span>
                                </div>
                                <div class="property-price">
                                    ₹<?php echo number_format($property['price']); ?>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <a href="property-details.php?id=<?php echo $property['id']; ?>" class="btn btn-primary btn-sm">
                                        View Details
                                    </a>
                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'buyer'): ?>
                                        <a href="enquiry.php?property=<?php echo $property['id']; ?>" class="btn btn-outline btn-sm">
                                            Enquire Now
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3 class="footer-title">REMS</h3>
                    <p class="footer-description">Your trusted partner in real estate. We make buying, selling, and renting properties simple and secure.</p>
                </div>
                
                <div class="footer-section">
                    <h4 class="footer-heading">Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="properties.php">Properties</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4 class="footer-heading">Account</h4>
                    <ul class="footer-links">
                        <li><a href="user/login.php">Login</a></li>
                        <li><a href="user/register.php">Register</a></li>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="user/dashboard.php">Dashboard</a></li>
                        <?php endif; ?>
                        <li><a href="admin/login.php">Admin Panel</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4 class="footer-heading">Contact Info</h4>
                    <div class="contact-info">
                        <p><i class="fas fa-envelope"></i> info@rems.com</p>
                        <p><i class="fas fa-phone"></i> +91 1234567890</p>
                        <p><i class="fas fa-map-marker-alt"></i> Mumbai, India</p>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 REMS - Real Estate Management System. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>