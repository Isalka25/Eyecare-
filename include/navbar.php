<!-- Navbar -->
<nav class="bg-white/95 backdrop-blur-sm shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <h1 class="text-2xl font-bold text-primary">VisionPlus</h1>
                </div>
            </div>
            
            <div class="hidden md:block">
                <div class="ml-10 flex items-baseline space-x-8">
                    <a href="index.php" class="text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Home</a>
                    <a href="services.php" class="text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Services</a>
                    <a href="Appointments.php" class="text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Appointments</a>
                    <a href="eyewear.php" class="text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Eyewear</a>
                    <a href="Doctors.php" class="text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Doctors</a>
                    <a href="contact.php" class="text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Contact Us</a>
                </div>
            </div>

            <!-- Right: Profile + Auth -->
             <div class="flex items-center space-x-4">
            <!-- Profile Logo -->
             <a href="user_dashboard.php" class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-blue-700 font-bold shadow-md">
             <?php echo isset($_SESSION['user']) ? strtoupper(substr($_SESSION['user'], 0, 1)) : 'U'; ?>
             </a>

           <!-- Login / Logout -->
            <?php if(isset($_SESSION['user'])): ?>
            <a href="/EYEware/backend/logout.php" class="hover:text-gray-200 transition-colors font-medium">Logout</a>
            <?php else: ?>
            <a href="loginpage.php" class="hover:text-gray-200 transition-colors font-medium">Login</a>
            <a href="signuppage.php" class="hover:text-gray-200 transition-colors font-medium">Sign Up</a>
           <?php endif; ?>
           </div>
            
            
        </div>
    </div>
</nav>

