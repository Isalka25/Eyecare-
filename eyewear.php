<?php
session_start();
include 'backend/db.php';

// Get categories with their IDs for linking
$categories_stmt = $conn->query("SELECT id, category_name FROM product_categories ORDER BY category_name");
$categories = $categories_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Create category mapping for the featured eyewear
$category_mapping = [
    'Prescription Glasses' => array_search('Prescription Glasses', $categories),
    'Sunglasses' => array_search('Sunglasses', $categories),  
    'Contact Lenses' => array_search('Contact Lenses', $categories),
    'Designer Frames' => array_search('Designer Frames', $categories)
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>VisionPlus - Eyewear</title>
    <link href="dist/output.css" rel="stylesheet">
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
  />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: "#1e40af",
            secondary: "#64748b",
            accent: "#0ea5e9",
          },
          fontFamily: {
            sans: ["Inter", "system-ui", "sans-serif"],
          },
        },
      },
    };
  </script>
  <style>
    .card-hover {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .card-hover:hover {
      transform: translateY(-8px);
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    .eyewear-image {
      transition: transform 0.3s ease;
    }
    .card-hover:hover .eyewear-image {
      transform: scale(1.05);
    }
    .clickable-category {
      cursor: pointer;
      position: relative;
    }
    .clickable-category::after {
      content: '';
      position: absolute;
      inset: 0;
      background: rgba(30, 64, 175, 0.1);
      opacity: 0;
      transition: opacity 0.3s ease;
      border-radius: 1rem;
    }
    .clickable-category:hover::after {
      opacity: 1;
    }
    .shop-overlay {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .clickable-category:hover .shop-overlay {
      opacity: 1;
    }
  </style>
</head>
<body class="font-sans bg-gray-50">

<?php include 'include/navbar.php'; ?>

<header class="relative bg-primary text-white py-20 overflow-hidden">
  <div class="absolute inset-0 bg-black/30"></div>
  <div class="absolute inset-0">
    <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" 
         alt="Eyewear collection display" 
         class="w-full h-full object-cover opacity-40">
  </div>
  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h1 class="text-5xl font-bold mb-4">Eyewear Collection</h1>
    <p class="text-xl max-w-2xl mx-auto">
      Discover premium eyewear brands, contact lenses, specs, and stylish frames tailored for you.
    </p>
  </div>
</header>

<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <div class="order-2 lg:order-1">
        <h2 class="text-4xl font-bold text-gray-900 mb-6">Expert Eyewear Consultation</h2>
        <p class="text-lg text-gray-600 mb-6">
          Our experienced optometrists work with you to find the perfect eyewear solution that matches your prescription, lifestyle, and personal style preferences.
        </p>
        <div class="space-y-4">
          <div class="flex items-center">
            <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mr-4">
              <i class="fas fa-user-md text-primary text-lg"></i>
            </div>
            <div>
              <h3 class="font-semibold text-gray-900">Professional Fitting</h3>
              <p class="text-gray-600">Precise measurements and adjustments</p>
            </div>
          </div>
          <div class="flex items-center">
            <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mr-4">
              <i class="fas fa-eye text-primary text-lg"></i>
            </div>
            <div>
              <h3 class="font-semibold text-gray-900">Vision Analysis</h3>
              <p class="text-gray-600">Comprehensive eye examination</p>
            </div>
          </div>
          <div class="flex items-center">
            <div class="w-12 h-12 bg-primary/10 rounded-full flex items-center justify-center mr-4">
              <i class="fas fa-palette text-primary text-lg"></i>
            </div>
            <div>
              <h3 class="font-semibold text-gray-900">Style Consultation</h3>
              <p class="text-gray-600">Find frames that complement your features</p>
            </div>
          </div>
        </div>
      </div>
      <div class="order-1 lg:order-2">
        <div class="relative rounded-2xl overflow-hidden shadow-xl">
          <img src="Assets/pictures/doctor4.jpeg" 
               alt="Optometrist consulting with patient about eyewear" 
               class="w-full h-96 object-cover">
          <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
          <div class="absolute bottom-6 left-6 text-white">
            <h3 class="text-2xl font-bold mb-2">Personal Care</h3>
            <p class="text-lg opacity-90">One-on-one consultation with our experts</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Enhanced Featured Eyewear Section with Clickable Categories -->
<section class="py-20 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-16">
      <h2 class="text-4xl font-bold text-gray-900 mb-4">Featured Eyewear</h2>
      <p class="text-xl text-gray-600 max-w-2xl mx-auto">
        Explore our curated selection of eyewear. Click on any category to browse products.
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8">
    
      <!-- Prescription Glasses -->
      <div class="card-hover clickable-category bg-white rounded-2xl overflow-hidden shadow-lg" 
           onclick="goToProducts('<?= $category_mapping['Prescription Glasses'] ?? '' ?>', 'Prescription Glasses')">
        <div class="h-48 overflow-hidden relative">
          <img src="Assets/pictures/prescription_glasses.avif" 
               alt="Prescription glasses on display" 
               class="eyewear-image w-full h-full object-cover">
          <div class="shop-overlay">
            <div class="bg-primary text-white px-4 py-2 rounded-lg shadow-lg">
              <i class="fas fa-shopping-bag mr-2"></i>Shop Now
            </div>
          </div>
        </div>
        <div class="p-6 text-center">
          <div class="w-16 h-16 bg-primary rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-glasses text-white text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold text-gray-900 mb-2">Prescription Glasses</h3>
          <p class="text-gray-600">Premium frames with accurate prescriptions</p>
        </div>
      </div>

      <!-- Sunglasses -->
      <div class="card-hover clickable-category bg-white rounded-2xl overflow-hidden shadow-lg" 
           onclick="goToProducts('<?= $category_mapping['Sunglasses'] ?? '' ?>', 'Sunglasses')">
        <div class="h-48 overflow-hidden relative">
          <img src="Assets/pictures/sunglasses.avif" 
               alt="Designer sunglasses collection" 
               class="eyewear-image w-full h-full object-cover">
          <div class="shop-overlay">
            <div class="bg-primary text-white px-4 py-2 rounded-lg shadow-lg">
              <i class="fas fa-shopping-bag mr-2"></i>Shop Now
            </div>
          </div>
        </div>
        <div class="p-6 text-center">
          <div class="w-16 h-16 bg-amber-500 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-sun text-white text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold text-gray-900 mb-2">Sunglasses</h3>
          <p class="text-gray-600">UV protection with designer styles</p>
        </div>
      </div>

      <!-- Contact Lenses -->
      <div class="card-hover clickable-category bg-white rounded-2xl overflow-hidden shadow-lg" 
           onclick="goToProducts('<?= $category_mapping['Contact Lenses'] ?? '' ?>', 'Contact Lenses')">
        <div class="h-48 overflow-hidden relative">
          <img src="Assets/pictures/contact lenses.pictures" 
               alt="Contact lens fitting consultation" 
               class="eyewear-image w-full h-full object-cover">
          <div class="shop-overlay">
            <div class="bg-primary text-white px-4 py-2 rounded-lg shadow-lg">
              <i class="fas fa-shopping-bag mr-2"></i>Shop Now
            </div>
          </div>
        </div>
        <div class="p-6 text-center">
          <div class="w-16 h-16 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-circle text-white text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold text-gray-900 mb-2">Contact Lenses</h3>
          <p class="text-gray-600">Comfortable daily and monthly options</p>
        </div>
      </div>

      <!-- Designer Frames -->
      <div class="card-hover clickable-category bg-white rounded-2xl overflow-hidden shadow-lg" 
           onclick="goToProducts('<?= $category_mapping['Designer Frames'] ?? '' ?>', 'Designer Frames')">
        <div class="h-48 overflow-hidden relative">
          <img src="Assets/pictures/dsigner.png" 
               alt="Designer frames selection" 
               class="eyewear-image w-full h-full object-cover">
          <div class="shop-overlay">
            <div class="bg-primary text-white px-4 py-2 rounded-lg shadow-lg">
              <i class="fas fa-shopping-bag mr-2"></i>Shop Now
            </div>
          </div>
        </div>
        <div class="p-6 text-center">
          <div class="w-16 h-16 bg-purple-500 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-square text-white text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold text-gray-900 mb-2">Designer Frames</h3>
          <p class="text-gray-600">Latest trends from top brands</p>
        </div>
      </div>
    </div>

    <!-- Browse All Products Button -->
    <div class="text-center mt-12">
      <a href="product.php" class="bg-primary text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-blue-700 transition-all transform hover:scale-105 shadow-lg inline-block">
        <i class="fas fa-eye mr-2"></i>Browse All Products
      </a>
    </div>
  </div>
</section>

<!-- Rest of the page content remains the same -->
<section class="py-20 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-16">
      <h2 class="text-4xl font-bold text-gray-900 mb-4">Eyewear Brands</h2>
      <p class="text-xl text-gray-600 max-w-3xl mx-auto">
        We carry top brands trusted worldwide for quality and style.
      </p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-8 items-center">
      <img
        src="Assets/pictures/rayban_logo.png"
        alt="Ray-Ban"
        class="mx-auto max-h-12 object-contain opacity-70 hover:opacity-100 transition-opacity"
      />
      <img
        src="Assets/pictures/prada_logo.png"
        alt="Prada"
        class="mx-auto max-h-12 object-contain opacity-70 hover:opacity-100 transition-opacity"
      />
      <img
        src="Assets/pictures/gucci_logo.png"
        alt="Gucci"
        class="mx-auto max-h-12 object-contain opacity-70 hover:opacity-100 transition-opacity"
      />
      <img
        src="Assets/pictures/armani_logo.png"
        alt="Armani"
        class="mx-auto max-h-12 object-contain opacity-70 hover:opacity-100 transition-opacity"
      />
      <img
        src="Assets/pictures/burberry_logo.png"
        alt="Burberry"
        class="mx-auto max-h-12 object-contain opacity-70 hover:opacity-100 transition-opacity"
      />
      <img
        src="Assets/pictures/dior_logo.png"
        alt="Dior"
        class="mx-auto max-h-12 object-contain opacity-70 hover:opacity-100 transition-opacity"
      />
    </div>
  </div>
</section>

<!-- Continue with all other sections as before... -->
<section class="py-16 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <h2 class="text-3xl font-bold text-gray-900 mb-4">Patient Experience</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto">See how we help our patients find their perfect eyewear</p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
      <div class="text-center">
        <div class="relative mx-auto w-48 h-48 mb-6 rounded-full overflow-hidden">
          <img src="Assets/pictures/examing.png" 
               alt="Eye examination process" 
               class="w-full h-full object-cover">
        </div>
        <h3 class="text-xl font-semibold mb-2">Comprehensive Examination</h3>
        <p class="text-gray-600">Thorough eye testing with state-of-the-art equipment</p>
      </div>
      
      <div class="text-center">
        <div class="relative mx-auto w-48 h-48 mb-6 rounded-full overflow-hidden">
          <img src="Assets/pictures/frames.pictures" 
               alt="Patient trying on glasses" 
               class="w-full h-full object-cover">
        </div>
        <h3 class="text-xl font-semibold mb-2">Frame Selection</h3>
        <p class="text-gray-600">Try on various styles to find your perfect match</p>
      </div>
      
      <div class="text-center">
        <div class="relative mx-auto w-48 h-48 mb-6 rounded-full overflow-hidden">
          <img src="Assets/pictures/perfect_fit.jpeg" 
               alt="Happy patient with new glasses" 
               class="w-full h-full object-cover">
        </div>
        <h3 class="text-xl font-semibold mb-2">Perfect Fit</h3>
        <p class="text-gray-600">Professional fitting and adjustment for optimal comfort</p>
      </div>
    </div>
  </div>
</section>


<?php include 'include/footer.php'; ?>


<script>
  function goToProducts(categoryId, categoryName) {
    if (categoryId) {
      // Redirect to products page with category filter
      window.location.href = `product.php?category=${categoryId}&category_name=${encodeURIComponent(categoryName)}`;
    } else {
      // If category ID not found, just go to products page
      window.location.href = 'product.php';
    }
  }

  // Add loading effect when clicking categories
  document.querySelectorAll('.clickable-category').forEach(category => {
    category.addEventListener('click', function() {
      // Add a brief loading state
      this.style.opacity = '0.7';
      this.style.transform = 'scale(0.98)';
    });
  });
</script>

</body>
</html>