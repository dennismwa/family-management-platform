<?php
// Get current page for active navigation
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$unreadNotifications = fetchOne("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0", [$user['id']])['count'];
?>

<nav class="bg-white dark:bg-gray-800 shadow-lg fixed w-full z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo and Family Name -->
            <div class="flex items-center">
                <div class="flex-shrink-0 flex items-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3" style="background-color: var(--primary-color);">
                        <i class="fas fa-users text-white text-sm"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-gray-800 dark:text-white"><?php echo htmlspecialchars($family['family_name']); ?></h1>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Family Code: <?php echo $family['family_code']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex items-center space-x-6">
                <a href="/dashboard" class="flex items-center px-3 py-2 text-sm font-medium <?php echo $currentPage === 'dashboard' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-600 dark:text-gray-300 hover:text-blue-600'; ?> transition duration-200">
                    <i class="fas fa-home mr-2"></i>Dashboard
                </a>
                <a href="/contributions" class="flex items-center px-3 py-2 text-sm font-medium <?php echo $currentPage === 'contributions' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-600 dark:text-gray-300 hover:text-blue-600'; ?> transition duration-200">
                    <i class="fas fa-hand-holding-usd mr-2"></i>Contributions
                </a>
                <a href="/events" class="flex items-center px-3 py-2 text-sm font-medium <?php echo $currentPage === 'events' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-600 dark:text-gray-300 hover:text-blue-600'; ?> transition duration-200">
                    <i class="fas fa-calendar mr-2"></i>Events
                </a>
                <a href="/media" class="flex items-center px-3 py-2 text-sm font-medium <?php echo $currentPage === 'media' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-600 dark:text-gray-300 hover:text-blue-600'; ?> transition duration-200">
                    <i class="fas fa-images mr-2"></i>Media
                </a>
                <a href="/members" class="flex items-center px-3 py-2 text-sm font-medium <?php echo $currentPage === 'members' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-600 dark:text-gray-300 hover:text-blue-600'; ?> transition duration-200">
                    <i class="fas fa-users mr-2"></i>Members
                </a>
            </div>

            <!-- User Menu -->
            <div class="flex items-center space-x-4">
                <!-- Notifications -->
                <div class="relative">
                    <button onclick="toggleNotifications()" class="p-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 transition duration-200">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($unreadNotifications > 0): ?>
                        <span class="notification-badge absolute -top-1 -right-1 w-5 h-5 text-xs text-white rounded-full flex items-center justify-center">
                            <?php echo $unreadNotifications > 9 ? '9+' : $unreadNotifications; ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Notifications Dropdown -->
                    <div id="notificationsDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Notifications</h3>
                        </div>
                        <div id="notificationsList" class="max-h-96 overflow-y-auto">
                            <!-- Notifications will be loaded here -->
                        </div>
                        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                            <a href="/notifications" class="text-blue-600 hover:text-blue-500 text-sm">View All Notifications</a>
                        </div>
                    </div>
                </div>

                <!-- Dark Mode Toggle -->
                <button onclick="toggleDarkMode()" class="p-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 transition duration-200">
                    <i class="fas fa-moon dark:hidden"></i>
                    <i class="fas fa-sun hidden dark:block"></i>
                </button>

                <!-- User Dropdown -->
                <div class="relative">
                    <button onclick="toggleUserMenu()" class="flex items-center space-x-2 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition duration-200">
                        <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                            <?php if ($user['profile_image']): ?>
                            <img src="/uploads/profiles/<?php echo $user['profile_image']; ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover">
                            <?php else: ?>
                            <span class="text-white font-semibold text-sm"><?php echo strtoupper(substr($user['first_name'], 0, 1)); ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="hidden md:block text-sm font-medium text-gray-700 dark:text-gray-300">
                            <?php echo htmlspecialchars($user['first_name']); ?>
                        </span>
                        <i class="fas fa-chevron-down text-xs text-gray-500"></i>
                    </button>
                    
                    <!-- User Dropdown Menu -->
                    <div id="userDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <p class="text-sm font-medium text-gray-800 dark:text-white"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        <div class="py-1">
                            <a href="/profile" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <i class="fas fa-user mr-3"></i>Profile
                            </a>
                            <a href="/settings" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <i class="fas fa-cog mr-3"></i>Settings
                            </a>
                            <?php if ($user['role'] === 'admin'): ?>
                            <a href="/admin" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <i class="fas fa-shield-alt mr-3"></i>Admin Panel
                            </a>
                            <?php endif; ?>
                            <div class="border-t border-gray-200 dark:border-gray-700"></div>
                            <a href="/logout" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900">
                                <i class="fas fa-sign-out-alt mr-3"></i>Logout
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Mobile Menu Button -->
                <button onclick="toggleMobileMenu()" class="md:hidden p-2 text-gray-600 dark:text-gray-300">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation -->
    <div id="mobileMenu" class="hidden md:hidden bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
        <div class="px-4 py-2 space-y-1">
            <a href="/dashboard" class="block px-3 py-2 <?php echo $currentPage === 'dashboard' ? 'text-blue-600 font-medium' : 'text-gray-600 dark:text-gray-300'; ?>">
                <i class="fas fa-home mr-3"></i>Dashboard
            </a>
            <a href="/contributions" class="block px-3 py-2 <?php echo $currentPage === 'contributions' ? 'text-blue-600 font-medium' : 'text-gray-600 dark:text-gray-300'; ?>">
                <i class="fas fa-hand-holding-usd mr-3"></i>Contributions
            </a>
            <a href="/events" class="block px-3 py-2 <?php echo $currentPage === 'events' ? 'text-blue-600 font-medium' : 'text-gray-600 dark:text-gray-300'; ?>">
                <i class="fas fa-calendar mr-3"></i>Events
            </a>
            <a href="/media" class="block px-3 py-2 <?php echo $currentPage === 'media' ? 'text-blue-600 font-medium' : 'text-gray-600 dark:text-gray-300'; ?>">
                <i class="fas fa-images mr-3"></i>Media
            </a>
            <a href="/members" class="block px-3 py-2 <?php echo $currentPage === 'members' ? 'text-blue-600 font-medium' : 'text-gray-600 dark:text-gray-300'; ?>">
                <i class="fas fa-users mr-3"></i>Members
            </a>
        </div>
    </div>
</nav>

<script>
// Navigation functions
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('hidden');
}

function toggleNotifications() {
    const dropdown = document.getElementById('notificationsDropdown');
    dropdown.classList.toggle('hidden');
    if (!dropdown.classList.contains('hidden')) {
        loadNotifications();
    }
}

function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    menu.classList.toggle('hidden');
}

function toggleDarkMode() {
    document.documentElement.classList.toggle('dark');
    localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
}

// Initialize dark mode
if (localStorage.getItem('darkMode') === 'true') {
    document.documentElement.classList.add('dark');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    const userDropdown = document.getElementById('userDropdown');
    const notificationsDropdown = document.getElementById('notificationsDropdown');
    
    if (!event.target.closest('.relative')) {
        userDropdown.classList.add('hidden');
        notificationsDropdown.classList.add('hidden');
    }
});

// Load notifications
async function loadNotifications() {
    try {
        const response = await fetch('/api/notifications');
        const data = await response.json();
        
        const list = document.getElementById('notificationsList');
        if (data.success && data.notifications.length > 0) {
            list.innerHTML = data.notifications.map(notification => `
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer ${!notification.is_read ? 'bg-blue-50 dark:bg-blue-900' : ''}" onclick="markAsRead(${notification.id})">
                    <h4 class="font-medium text-gray-800 dark:text-white text-sm">${notification.title}</h4>
                    <p class="text-gray-600 dark:text-gray-400 text-xs mt-1">${notification.message}</p>
                    <p class="text-gray-500 dark:text-gray-400 text-xs mt-2">${notification.time_ago}</p>
                </div>
            `).join('');
        } else {
            list.innerHTML = '<div class="p-4 text-center text-gray-500 dark:text-gray-400 text-sm">No new notifications</div>';
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
    }
}

async function markAsRead(notificationId) {
    try {
        await fetch(`/api/notifications/${notificationId}/read`, {
            method: 'POST'
        });
        loadNotifications();
        // Update notification badge
        location.reload();
    } catch (error) {
        console.error('Error marking notification as read:', error);
    }
}
</script>