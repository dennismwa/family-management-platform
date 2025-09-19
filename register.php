<?php
require_once 'config/config.php';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    header('Location: /dashboard');
    exit();
}

$error = '';
$success = '';
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'username' => sanitize($_POST['username'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'first_name' => sanitize($_POST['first_name'] ?? ''),
        'last_name' => sanitize($_POST['last_name'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? ''
    ];
    
    // Validation
    if (empty($formData['username']) || empty($formData['email']) || empty($formData['first_name']) || 
        empty($formData['last_name']) || empty($formData['password'])) {
        $error = 'Please fill in all required fields';
    } elseif (!validateEmail($formData['email'])) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($formData['password']) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif ($formData['password'] !== $formData['confirm_password']) {
        $error = 'Passwords do not match';
    } elseif (!empty($formData['phone']) && !validatePhone($formData['phone'])) {
        $error = 'Please enter a valid phone number';
    } else {
        $result = Auth::register($formData);
        
        if ($result['success']) {
            $success = $result['message'];
            $formData = []; // Clear form on success
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - <?php echo APP_NAME; ?></title>
    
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
        .step { transition: all 0.3s ease; }
        .step.active { transform: scale(1.05); }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <div class="glass-effect rounded-2xl shadow-2xl w-full max-w-2xl p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-600 rounded-full mb-4">
                <i class="fas fa-user-plus text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Join Your Family</h1>
            <p class="text-gray-600">Create your account to start connecting with family</p>
        </div>

        <!-- Progress Steps -->
        <div class="flex items-center justify-center mb-8">
            <div class="flex items-center">
                <div class="step active flex items-center justify-center w-10 h-10 bg-blue-600 rounded-full text-white font-bold">
                    1
                </div>
                <div class="w-16 h-1 bg-blue-200 mx-2"></div>
                <div class="step flex items-center justify-center w-10 h-10 bg-gray-300 rounded-full text-gray-600 font-bold">
                    2
                </div>
                <div class="w-16 h-1 bg-gray-200 mx-2"></div>
                <div class="step flex items-center justify-center w-10 h-10 bg-gray-300 rounded-full text-gray-600 font-bold">
                    3
                </div>
            </div>
        </div>

        <!-- Error/Success Messages -->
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
                <a href="/login" class="text-green-600 hover:text-green-500 font-medium">
                    <i class="fas fa-arrow-right mr-1"></i>Continue to Login
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form method="POST" class="space-y-6" id="registrationForm">
            <!-- Step 1: Basic Information -->
            <div class="step-content" id="step1">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-user mr-2 text-blue-600"></i>Basic Information
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                            First Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="first_name" name="first_name" required
                               value="<?php echo htmlspecialchars($formData['first_name'] ?? ''); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                               placeholder="Enter your first name">
                    </div>

                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                            Last Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="last_name" name="last_name" required
                               value="<?php echo htmlspecialchars($formData['last_name'] ?? ''); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                               placeholder="Enter your last name">
                    </div>
                </div>

                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                        Username <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="username" name="username" required
                           value="<?php echo htmlspecialchars($formData['username'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                           placeholder="Choose a unique username">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        Email Address <span class="text-red-500">*</span>
                    </label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                           placeholder="Enter your email address">
                </div>
            </div>

            <!-- Step 2: Personal Details -->
            <div class="step-content hidden" id="step2">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i>Personal Details
                </h3>

                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                        Phone Number
                    </label>
                    <input type="tel" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                           placeholder="e.g., +254712345678">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="date_of_birth" class="block text-sm font-medium text-gray-700 mb-2">
                            Date of Birth
                        </label>
                        <input type="date" id="date_of_birth" name="date_of_birth"
                               value="<?php echo htmlspecialchars($formData['date_of_birth'] ?? ''); ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200">
                    </div>

                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">
                            Gender
                        </label>
                        <select id="gender" name="gender"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo ($formData['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($formData['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo ($formData['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 3: Security -->
            <div class="step-content hidden" id="step3">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-shield-alt mr-2 text-blue-600"></i>Account Security
                </h3>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200 pr-12"
                               placeholder="Create a strong password">
                        <button type="button" onclick="togglePassword('password')"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700">
                            <i class="fas fa-eye" id="password-toggle"></i>
                        </button>
                    </div>
                    <div class="mt-2">
                        <div class="text-xs text-gray-500">Password strength:</div>
                        <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                            <div id="password-strength" class="bg-red-500 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                        Confirm Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="confirm_password" name="confirm_password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200 pr-12"
                               placeholder="Confirm your password">
                        <button type="button" onclick="togglePassword('confirm_password')"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700">
                            <i class="fas fa-eye" id="confirm_password-toggle"></i>
                        </button>
                    </div>
                    <div id="password-match" class="mt-2 text-xs"></div>
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex items-start">
                        <input type="checkbox" id="terms" name="terms" required
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded mt-1">
                        <label for="terms" class="ml-3 text-sm text-gray-700">
                            I agree to the <a href="/terms" class="text-blue-600 hover:text-blue-500 underline">Terms of Service</a> 
                            and <a href="/privacy" class="text-blue-600 hover:text-blue-500 underline">Privacy Policy</a>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Navigation Buttons -->
            <div class="flex justify-between pt-6">
                <button type="button" id="prevBtn" onclick="changeStep(-1)" 
                        class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-200 hidden">
                    <i class="fas fa-arrow-left mr-2"></i>Previous
                </button>
                
                <div class="flex space-x-4 ml-auto">
                    <button type="button" id="nextBtn" onclick="changeStep(1)"
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                    
                    <button type="submit" id="submitBtn"
                            class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200 transform hover:scale-105 hidden">
                        <i class="fas fa-user-plus mr-2"></i>Create Account
                    </button>
                </div>
            </div>
        </form>

        <!-- Login Link -->
        <div class="mt-8 text-center">
            <p class="text-sm text-gray-600">
                Already have an account?
                <a href="/login" class="text-blue-600 hover:text-blue-500 font-medium">
                    Sign in here
                </a>
            </p>
        </div>

        <!-- Back to Home -->
        <div class="mt-4 text-center">
            <a href="/" class="text-sm text-gray-500 hover:text-gray-700">
                <i class="fas fa-arrow-left mr-1"></i>Back to Home
            </a>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loading" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg p-6 flex items-center">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mr-3"></div>
            <span class="text-gray-700">Creating your account...</span>
        </div>
    </div>

    <script>
        let currentStep = 1;
        const totalSteps = 3;

        // Step navigation
        function changeStep(direction) {
            const newStep = currentStep + direction;
            
            if (newStep < 1 || newStep > totalSteps) return;
            
            // Validate current step before proceeding
            if (direction > 0 && !validateStep(currentStep)) {
                return;
            }
            
            // Hide current step
            document.getElementById(`step${currentStep}`).classList.add('hidden');
            document.querySelector(`.step:nth-child(${currentStep * 2 - 1})`).classList.remove('active');
            document.querySelector(`.step:nth-child(${currentStep * 2 - 1})`).classList.add('bg-gray-300', 'text-gray-600');
            document.querySelector(`.step:nth-child(${currentStep * 2 - 1})`).classList.remove('bg-blue-600', 'text-white');
            
            // Show new step
            currentStep = newStep;
            document.getElementById(`step${currentStep}`).classList.remove('hidden');
            document.querySelector(`.step:nth-child(${currentStep * 2 - 1})`).classList.add('active', 'bg-blue-600', 'text-white');
            document.querySelector(`.step:nth-child(${currentStep * 2 - 1})`).classList.remove('bg-gray-300', 'text-gray-600');
            
            // Update navigation buttons
            updateNavigation();
        }

        function updateNavigation() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');
            
            // Previous button
            if (currentStep === 1) {
                prevBtn.classList.add('hidden');
            } else {
                prevBtn.classList.remove('hidden');
            }
            
            // Next/Submit button
            if (currentStep === totalSteps) {
                nextBtn.classList.add('hidden');
                submitBtn.classList.remove('hidden');
            } else {
                nextBtn.classList.remove('hidden');
                submitBtn.classList.add('hidden');
            }
        }

        function validateStep(step) {
            let isValid = true;
            const inputs = document.querySelectorAll(`#step${step} input[required], #step${step} select[required]`);
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('border-red-500');
                    isValid = false;
                } else {
                    input.classList.remove('border-red-500');
                }
            });
            
            if (step === 1) {
                const email = document.getElementById('email').value;
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    document.getElementById('email').classList.add('border-red-500');
                    isValid = false;
                }
            }
            
            if (step === 3) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                const terms = document.getElementById('terms').checked;
                
                if (password.length < 8) {
                    document.getElementById('password').classList.add('border-red-500');
                    isValid = false;
                }
                
                if (password !== confirmPassword) {
                    document.getElementById('confirm_password').classList.add('border-red-500');
                    isValid = false;
                }
                
                if (!terms) {
                    document.getElementById('terms').classList.add('border-red-500');
                    isValid = false;
                }
            }
            
            return isValid;
        }

        // Password toggle
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggle = document.getElementById(fieldId + '-toggle');
            
            if (field.type === 'password') {
                field.type = 'text';
                toggle.classList.remove('fa-eye');
                toggle.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                toggle.classList.remove('fa-eye-slash');
                toggle.classList.add('fa-eye');
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            let feedback = [];
            
            if (password.length >= 8) strength += 25;
            else feedback.push('At least 8 characters');
            
            if (/[a-z]/.test(password)) strength += 25;
            else feedback.push('Lowercase letter');
            
            if (/[A-Z]/.test(password)) strength += 25;
            else feedback.push('Uppercase letter');
            
            if (/[0-9]/.test(password)) strength += 25;
            else feedback.push('Number');
            
            if (/[^A-Za-z0-9]/.test(password)) strength += 10;
            
            const strengthBar = document.getElementById('password-strength');
            strengthBar.style.width = strength + '%';
            
            if (strength < 25) {
                strengthBar.className = 'bg-red-500 h-2 rounded-full transition-all duration-300';
            } else if (strength < 50) {
                strengthBar.className = 'bg-yellow-500 h-2 rounded-full transition-all duration-300';
            } else if (strength < 75) {
                strengthBar.className = 'bg-blue-500 h-2 rounded-full transition-all duration-300';
            } else {
                strengthBar.className = 'bg-green-500 h-2 rounded-full transition-all duration-300';
            }
            
            return { strength, feedback };
        }

        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('password-match');
            
            if (confirmPassword === '') {
                matchDiv.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<i class="fas fa-check text-green-500"></i> <span class="text-green-500">Passwords match</span>';
                document.getElementById('confirm_password').classList.remove('border-red-500');
            } else {
                matchDiv.innerHTML = '<i class="fas fa-times text-red-500"></i> <span class="text-red-500">Passwords do not match</span>';
                document.getElementById('confirm_password').classList.add('border-red-500');
            }
        }

        // Event listeners
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
        });

        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

        // Form submission
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            if (!validateStep(3)) {
                e.preventDefault();
                return;
            }
            
            document.getElementById('loading').classList.remove('hidden');
        });

        // Auto-hide messages
        setTimeout(() => {
            const alerts = document.querySelectorAll('.bg-red-50, .bg-green-50');
            alerts.forEach(alert => {
                if (!alert.querySelector('a')) { // Don't hide success message with link
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }
            });
        }, 5000);

        // Focus first input
        document.getElementById('first_name').focus();

        // Real-time validation
        document.querySelectorAll('input[required]').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value.trim()) {
                    this.classList.remove('border-red-500');
                    this.classList.add('border-green-500');
                }
            });
        });

        // Initialize navigation
        updateNavigation();
    </script>
</body>
</html>