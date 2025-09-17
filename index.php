<?php
require_once 'config/database.php';
$pdo = getConnection();

// Get some featured properties
try {
    $stmt = $pdo->prepare("SELECT p.*, pt.type_name, c.city_name, s.state_name, co.country_name 
                          FROM properties p 
                          JOIN property_types pt ON p.property_type_id = pt.id
                          JOIN cities c ON p.city_id = c.id
                          JOIN states s ON p.state_id = s.id
                          JOIN countries co ON p.country_id = co.id
                          WHERE p.status = 'available'
                          ORDER BY p.created_at DESC 
                          LIMIT 6");
    $stmt->execute();
    $featured_properties = $stmt->fetchAll();
} catch(PDOException $e) {
    $featured_properties = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REMS - Real Estate Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-brand">
                <a href="index.php" class="logo">REMS</a>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link active">Home</a>
                <a href="about.php" class="nav-link">About</a>
                <a href="properties.php" class="nav-link">Properties</a>
                <a href="contact.php" class="nav-link">Contact</a>
                <div class="nav-auth">
                    <a href="user/login.php" class="nav-link">Login</a>
                    <a href="user/register.php" class="btn btn-primary">Register</a>
                    <a href="admin/login.php" class="btn btn-secondary">Admin</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1 class="hero-title">Find Your Dream Property</h1>
            <p class="hero-subtitle">Buy, Sell, or Rent properties with ease through our comprehensive real estate platform</p>
            
            <!-- Search Form -->
            <div class="search-form">
                <form action="properties.php" method="GET">
                    <div class="search-inputs">
                        <div class="search-field">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Search properties...">
                        </div>
                        <div class="search-field">
                            <i class="fas fa-map-marker-alt"></i>
                            <select name="city">
                                <option value="">Select City</option>
                                <?php
                                try {
                                    $stmt = $pdo->prepare("SELECT * FROM cities WHERE status = 'active' ORDER BY city_name");
                                    $stmt->execute();
                                    $cities = $stmt->fetchAll();
                                    foreach ($cities as $city) {
                                        echo "<option value='{$city['id']}'>{$city['city_name']}</option>";
                                    }
                                } catch(PDOException $e) {
                                    // Handle error silently
                                }
                                ?>
                            </select>
                        </div>
                        <div class="search-field">
                            <i class="fas fa-building"></i>
                            <select name="type">
                                <option value="">Property Type</option>
                                <?php
                                try {
                                    $stmt = $pdo->prepare("SELECT * FROM property_types WHERE status = 'active' ORDER BY type_name");
                                    $stmt->execute();
                                    $types = $stmt->fetchAll();
                                    foreach ($types as $type) {
                                        echo "<option value='{$type['id']}'>{$type['type_name']}</option>";
                                    }
                                } catch(PDOException $e) {
                                    // Handle error silently
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                            Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Featured Properties -->
    <section class="featured-properties">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Properties</h2>
                <p class="section-subtitle">Discover our handpicked selection of premium properties</p>
            </div>
            
            <div class="properties-grid">
                <?php if (empty($featured_properties)): ?>
                    <div class="no-properties">
                        <i class="fas fa-home"></i>
                        <p>No properties available at the moment.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($featured_properties as $property): ?>
                        <div class="property-card">
                            <div class="property-image">
                                <?php if ($property['featured_image']): ?>
                                    <img src="<?php echo PROPERTY_IMAGE_PATH . $property['featured_image']; ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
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
                                <a href="property-details.php?id=<?php echo $property['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="section-footer">
                <a href="properties.php" class="btn btn-outline">View All Properties</a>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Our Services</h2>
                <p class="section-subtitle">We provide comprehensive real estate services</p>
            </div>
            
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h3 class="service-title">Buy Property</h3>
                    <p class="service-description">Find your dream home from our extensive collection of verified properties.</p>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3 class="service-title">Sell Property</h3>
                    <p class="service-description">List your property and connect with genuine buyers quickly.</p>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-key"></i>
                    </div>
                    <h3 class="service-title">Rent Property</h3>
                    <p class="service-description">Rent out your property or find the perfect rental for you.</p>
                </div>
            </div>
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
                        <li><a href="user/dashboard.php">Dashboard</a></li>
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