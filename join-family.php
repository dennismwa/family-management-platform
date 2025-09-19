<?php
require_once 'config/config.php';

Auth::requireAuth();

$user = Auth::getCurrentUser();

// If user already has a family, redirect to dashboard
if ($user['family_id']) {
    header('Location: /dashboard');
    exit();
}

$error = '';
$success = '';

// Handle invitation token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Verify invitation token
    $invitation = fetchOne("
        SELECT fi.*, f.family_name, f.family_code,
               u.first_name as inviter_first_name, u.last_name as inviter_last_name
        FROM family_invitations fi
        JOIN families f ON fi.family_id = f.id
        JOIN users u ON fi.inviter_id = u.id
        WHERE fi.invitation_token = ? AND fi.expires_at > NOW() AND fi.used_at IS NULL
    ", [$token]);
    
    if ($invitation) {
        // Auto-join the family
        $result = Auth::joinFamily($user['id'], $invitation['family_code']);
        
        if ($result['success']) {
            // Mark invitation as used
            executeQuery("UPDATE family_invitations SET used_at = NOW(), used_by = ? WHERE id = ?", 
                        [$user['id'], $invitation['id']]);
            
            $success = "Welcome to {$invitation['family_name']}! You have successfully joined the family.";
            
            // Redirect to dashboard after 3 seconds
            header("refresh:3;url=/dashboard");
        } else {
            $error = $result['message'];
        }
    } else {
        $error = 'Invalid or expired invitation link.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'join') {
            $familyCode = sanitize($_POST['family_code'] ?? '');
            
            if (empty($familyCode)) {
                $error = 'Please enter a family code';
            } else {
                $result = Auth::joinFamily($user['id'], $familyCode);
                
                if ($result['success']) {
                    header('Location: /dashboard');
                    exit();
                } else {
                    $error = $result['message'];
                }
            }
        } elseif ($_POST['action'] === 'create') {
            $familyData = [
                'family_name' => sanitize($_POST['family_name'] ?? ''),
                'description' => sanitize($_POST['description'] ?? ''),
                'primary_color' => $_POST['primary_color'] ?? '#3B82F6',
                'secondary_color' => $_POST['secondary_color'] ?? '#10B981',
                'accent_color' => $_POST['accent_color'] ?? '#F59E0B'
            ];
            
            if (empty($familyData['family_name'])) {
                $error = 'Please enter a family name';
            } else {
                $result = Auth::createFamily($user['id'], $familyData);
                
                if ($result['success']) {
                    header('Location: /dashboard');
                    exit();
                } else {
                    $error = $result['message'];
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join or Create Family - <?php echo APP_NAME; ?></title>
    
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
        .glass-effect { backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.95); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .tab-button.active { background: #3B82F6; color: white; }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <div class="glass-effect rounded-2xl shadow-2xl w-full max-w-2xl p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-full mb-4">
                <i class="fas fa-users text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
            <p class="text-gray-600">Let's get you connected with your family</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
            <div class="mt-3">
                <div class="flex items-center">
                    <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-green-600 mr-2"></div>
                    <span class="text-sm">Redirecting to dashboard...</span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab Navigation -->
        <div class="flex bg-gray-100 rounded-lg p-1 mb-8">
            <button type="button" onclick="switchTab('join')" id="joinTab" class="tab-button flex-1 py-3 px-4 rounded-md text-sm font-medium transition duration-200 active">
                <i class="fas fa-sign-in-alt mr-2"></i>Join Family
            </button>
            <button type="button" onclick="switchTab('create')" id="createTab" class="tab-button flex-1 py-3 px-4 rounded-md text-sm font-medium text-gray-600 hover:text-gray-800 transition duration-200">
                <i class="fas fa-plus-circle mr-2"></i>Create Family
            </button>
        </div>

        <!-- Join Family Tab -->
        <div id="joinContent" class="tab-content active">
            <div class="text-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-2">Join an Existing Family</h2>
                <p class="text-gray-600">Enter the family code shared by a family member</p>
            </div>

            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="join">
                
                <div>
                    <label for="family_code" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-key mr-1"></i>Family Code
                    </label>
                    <input type="text" id="family_code" name="family_code" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200 text-center text-lg font-mono uppercase"
                           placeholder="Enter 8-character code"
                           maxlength="8"
                           style="letter-spacing: 0.2em;">
                </div>

                <button type="submit" class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition duration-200">
                    <i class="fas fa-sign-in-alt mr-2"></i>Join Family
                </button>
            </form>

            <div class="mt-8 p-4 bg-blue-50 rounded-lg">
                <h3 class="font-medium text-blue-800 mb-2">Don't have a family code?</h3>
                <p class="text-sm text-blue-600 mb-3">Ask a family member to share their family code with you, or switch to creating a new family if you're the first member.</p>
                <button type="button" onclick="switchTab('create')" class="text-blue-600 hover:text-blue-500 font-medium text-sm">
                    Create New Family Instead <i class="fas fa-arrow-right ml-1"></i>
                </button>
            </div>
        </div>

        <!-- Create Family Tab -->
        <div id="createContent" class="tab-content">
            <div class="text-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-2">Create Your Family</h2>
                <p class="text-gray-600">Start your family's digital journey</p>
            </div>

            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="create">
                
                <div>
                    <label for="family_name" class="block text-sm font-medium text-gray-700 mb-2">
                        Family Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="family_name" name="family_name" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                           placeholder="e.g., The Johnson Family">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                        Family Description (Optional)
                    </label>
                    <textarea id="description" name="description" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                              placeholder="Describe your family, traditions, or what brings you together..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Family Theme Colors</label>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label for="primary_color" class="block text-xs text-gray-600 mb-1">Primary</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" id="primary_color" name="primary_color" value="#3B82F6"
                                       class="w-12 h-10 border border-gray-300 rounded cursor-pointer">
                                <span class="text-sm text-gray-600">Main color</span>
                            </div>
                        </div>
                        <div>
                            <label for="secondary_color" class="block text-xs text-gray-600 mb-1">Secondary</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" id="secondary_color" name="secondary_color" value="#10B981"
                                       class="w-12 h-10 border border-gray-300 rounded cursor-pointer">
                                <span class="text-sm text-gray-600">Success color</span>
                            </div>
                        </div>
                        <div>
                            <label for="accent_color" class="block text-xs text-gray-600 mb-1">Accent</label>
                            <div class="flex items-center space-x-2">
                                <input type="color" id="accent_color" name="accent_color" value="#F59E0B"
                                       class="w-12 h-10 border border-gray-300 rounded cursor-pointer">
                                <span class="text-sm text-gray-600">Highlight color</span>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-green-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition duration-200">
                    <i class="fas fa-plus-circle mr-2"></i>Create Family
                </button>
            </form>

            <div class="mt-8 p-4 bg-green-50 rounded-lg">
                <h3 class="font-medium text-green-800 mb-2">What happens next?</h3>
                <ul class="text-sm text-green-600 space-y-1">
                    <li><i class="fas fa-check mr-2"></i>You'll become the family admin</li>
                    <li><i class="fas fa-check mr-2"></i>Get a unique family code to share</li>
                    <li><i class="fas fa-check mr-2"></i>Invite family members to join</li>
                    <li><i class="fas fa-check mr-2"></i>Start organizing family activities</li>
                </ul>
            </div>
        </div>

        <!-- Back to Login -->
        <div class="mt-8 text-center">
            <a href="/logout" class="text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-1"></i>Sign out and use different account
            </a>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
                button.classList.add('text-gray-600', 'hover:text-gray-800');
            });
            
            // Show selected tab content
            document.getElementById(tabName + 'Content').classList.add('active');
            
            // Activate selected tab button
            const activeButton = document.getElementById(tabName + 'Tab');
            activeButton.classList.add('active');
            activeButton.classList.remove('text-gray-600', 'hover:text-gray-800');
        }

        // Format family code input
        document.getElementById('family_code').addEventListener('input', function() {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });

        // Auto-focus family code input
        document.getElementById('family_code').focus();

        // Color picker preview
        const colorInputs = ['primary_color', 'secondary_color', 'accent_color'];
        colorInputs.forEach(colorId => {
            const input = document.getElementById(colorId);
            input.addEventListener('change', function() {
                // You could add a live preview of the theme here
                console.log(`${colorId} changed to: ${this.value}`);
            });
        });

        // Auto-hide success message redirect timer
        <?php if ($success): ?>
        let countdown = 3;
        const countdownInterval = setInterval(() => {
            countdown--;
            if (countdown <= 0) {
                clearInterval(countdownInterval);
                window.location.href = '/dashboard';
            }
        }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>