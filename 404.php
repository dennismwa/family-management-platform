<?php
require_once 'config/config.php';

http_response_code(404);

$user = Auth::getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - <?php echo APP_NAME; ?></title>
    
    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#3B82F6">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .floating { animation: float 6s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-20px); } }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md text-center">
        <!-- 404 Animation -->
        <div class="floating mb-8">
            <div class="text-8xl font-bold text-blue-600 mb-4">404</div>
            <i class="fas fa-search text-4xl text-gray-300"></i>
        </div>
        
        <!-- Title -->
        <h1 class="text-2xl font-bold text-gray-800 mb-4">Page Not Found</h1>
        
        <!-- Description -->
        <p class="text-gray-600 mb-8">
            Sorry, we couldn't find the page you're looking for. It might have been moved, deleted, or you entered the wrong URL.
        </p>
        
        <!-- Actions -->
        <div class="space-y-3">
            <?php if ($user): ?>
            <a href="/dashboard" class="block w-full bg-blue-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-blue-700 transition duration-200">
                <i class="fas fa-home mr-2"></i>Go to Dashboard
            </a>
            <?php else: ?>
            <a href="/" class="block w-full bg-blue-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-blue-700 transition duration-200">
                <i class="fas fa-home mr-2"></i>Go to Home
            </a>
            <?php endif; ?>
            
            <button onclick="window.history.back()" class="w-full border border-gray-300 text-gray-700 py-3 px-4 rounded-lg font-medium hover:bg-gray-50 transition duration-200">
                <i class="fas fa-arrow-left mr-2"></i>Go Back
            </button>
        </div>
        
        <!-- Help Links -->
        <div class="mt-8 pt-6 border-t border-gray-200">
            <h3 class="font-semibold text-gray-800 mb-3">Need Help?</h3>
            <div class="flex justify-center space-x-4 text-sm">
                <a href="mailto:support@yourfamily.com" class="text-blue-600 hover:text-blue-500">
                    <i class="fas fa-envelope mr-1"></i>Support
                </a>
                <a href="/" class="text-blue-600 hover:text-blue-500">
                    <i class="fas fa-question-circle mr-1"></i>Help
                </a>
            </div>
        </div>
        
        <!-- App Info -->
        <div class="mt-6">
            <div class="flex items-center justify-center space-x-2 text-gray-500">
                <i class="fas fa-users"></i>
                <span class="text-sm font-medium"><?php echo APP_NAME; ?></span>
            </div>
        </div>
    </div>

    <script>
        // Add some interaction
        document.addEventListener('DOMContentLoaded', function() {
            // Add click effect to 404 number
            document.querySelector('.floating').addEventListener('click', function() {
                this.style.animation = 'none';
                this.offsetHeight; // Trigger reflow
                this.style.animation = 'float 2s ease-in-out';
            });
            
            // Automatically suggest going back if user came from same site
            if (document.referrer && document.referrer.includes(window.location.hostname)) {
                console.log('User came from same site, showing back button prominently');
            }
        });
    </script>
</body>
</html>