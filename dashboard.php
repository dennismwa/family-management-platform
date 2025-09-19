<?php
require_once 'config/config.php';

Auth::requireFamilyAccess();

$user = Auth::getCurrentUser();
$familyId = $_SESSION['family_id'];

// Get family information
$family = fetchOne("SELECT * FROM families WHERE id = ?", [$familyId]);

// Get family statistics
$stats = [
    'total_members' => fetchOne("SELECT COUNT(*) as count FROM family_members WHERE family_id = ? AND is_active = 1", [$familyId])['count'],
    'active_contributions' => fetchOne("SELECT COUNT(*) as count FROM contributions WHERE family_id = ? AND status = 'active'", [$familyId])['count'],
    'upcoming_events' => fetchOne("SELECT COUNT(*) as count FROM family_events WHERE family_id = ? AND event_date > NOW() AND status != 'cancelled'", [$familyId])['count'],
    'total_raised' => fetchOne("SELECT COALESCE(SUM(cr.amount), 0) as total FROM contribution_records cr JOIN contributions c ON cr.contribution_id = c.id WHERE c.family_id = ? AND cr.payment_status = 'completed'", [$familyId])['total']
];

// Get recent activities
$activities = fetchAll("
    SELECT al.*, u.first_name, u.last_name, u.profile_image 
    FROM activity_logs al 
    JOIN users u ON al.user_id = u.id 
    WHERE al.family_id = ? 
    ORDER BY al.created_at DESC 
    LIMIT 10
", [$familyId]);

// Get active contributions
$contributions = fetchAll("
    SELECT c.*, 
           COALESCE(SUM(cr.amount), 0) as raised_amount,
           COUNT(DISTINCT cr.user_id) as contributors_count
    FROM contributions c
    LEFT JOIN contribution_records cr ON c.id = cr.contribution_id AND cr.payment_status = 'completed'
    WHERE c.family_id = ? AND c.status = 'active'
    GROUP BY c.id
    ORDER BY c.created_at DESC
    LIMIT 5
", [$familyId]);

// Get upcoming events
$events = fetchAll("
    SELECT e.*, u.first_name, u.last_name,
           COUNT(ea.id) as attendees_count
    FROM family_events e
    JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_attendees ea ON e.id = ea.event_id AND ea.rsvp_status = 'attending'
    WHERE e.family_id = ? AND e.event_date > NOW() AND e.status != 'cancelled'
    GROUP BY e.id
    ORDER BY e.event_date ASC
    LIMIT 5
", [$familyId]);

// Get recent announcements
$announcements = fetchAll("
    SELECT a.*, u.first_name, u.last_name
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    WHERE a.family_id = ? AND a.is_active = 1 
    AND (a.expires_at IS NULL OR a.expires_at > NOW())
    ORDER BY a.priority DESC, a.created_at DESC
    LIMIT 3
", [$familyId]);

// Get unread notifications count
$unreadNotifications = fetchOne("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0", [$user['id']])['count'];

$theme = getFamilyTheme($familyId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($family['family_name']); ?></title>
    
    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="<?php echo $theme['primary_color']; ?>">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        <?php echo generateThemeCSS($theme); ?>
        .dark-mode { --tw-bg-opacity: 1; background-color: rgb(17 24 39 / var(--tw-bg-opacity)); }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .gradient-card { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); }
        .notification-badge { background: linear-gradient(45deg, #ff6b6b, #ee5a24); }
        .stat-card { background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.1), rgba(var(--secondary-rgb), 0.1)); }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 transition-colors duration-200">
    <!-- Navigation -->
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
                    <a href="/dashboard" class="flex items-center px-3 py-2 text-sm font-medium text-blue-600 border-b-2 border-blue-600">
                        <i class="fas fa-home mr-2"></i>Dashboard
                    </a>
                    <a href="/contributions" class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 transition duration-200">
                        <i class="fas fa-hand-holding-usd mr-2"></i>Contributions
                    </a>
                    <a href="/events" class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 transition duration-200">
                        <i class="fas fa-calendar mr-2"></i>Events
                    </a>
                    <a href="/media" class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 transition duration-200">
                        <i class="fas fa-images mr-2"></i>Media
                    </a>
                    <a href="/members" class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 transition duration-200">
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
                <a href="/dashboard" class="block px-3 py-2 text-blue-600 font-medium">
                    <i class="fas fa-home mr-3"></i>Dashboard
                </a>
                <a href="/contributions" class="block px-3 py-2 text-gray-600 dark:text-gray-300">
                    <i class="fas fa-hand-holding-usd mr-3"></i>Contributions
                </a>
                <a href="/events" class="block px-3 py-2 text-gray-600 dark:text-gray-300">
                    <i class="fas fa-calendar mr-3"></i>Events
                </a>
                <a href="/media" class="block px-3 py-2 text-gray-600 dark:text-gray-300">
                    <i class="fas fa-images mr-3"></i>Media
                </a>
                <a href="/members" class="block px-3 py-2 text-gray-600 dark:text-gray-300">
                    <i class="fas fa-users mr-3"></i>Members
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Welcome Section -->
            <div class="mb-8">
                <div class="gradient-card rounded-xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-2xl md:text-3xl font-bold mb-2">
                                Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋
                            </h1>
                            <p class="text-blue-100 text-lg">
                                Here's what's happening in your family today
                            </p>
                        </div>
                        <div class="hidden md:block">
                            <div class="text-right">
                                <p class="text-blue-100 text-sm">Today</p>
                                <p class="text-xl font-semibold"><?php echo date('M d, Y'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Members -->
                <div class="stat-card card-hover bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center mr-4" style="background-color: rgba(var(--primary-rgb), 0.1);">
                            <i class="fas fa-users text-xl" style="color: var(--primary-color);"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Family Members</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $stats['total_members']; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Active Contributions -->
                <div class="stat-card card-hover bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center mr-4" style="background-color: rgba(var(--secondary-rgb), 0.1);">
                            <i class="fas fa-hand-holding-usd text-xl" style="color: var(--secondary-color);"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Active Contributions</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $stats['active_contributions']; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <div class="stat-card card-hover bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center mr-4" style="background-color: rgba(var(--accent-rgb), 0.1);">
                            <i class="fas fa-calendar-alt text-xl" style="color: var(--accent-color);"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Upcoming Events</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo $stats['upcoming_events']; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Total Raised -->
                <div class="stat-card card-hover bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-chart-line text-xl text-green-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Raised</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white"><?php echo formatCurrency($stats['total_raised']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mb-8">
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-bolt mr-2 text-yellow-500"></i>Quick Actions
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <button onclick="showModal('contributionModal')" class="flex flex-col items-center p-4 bg-blue-50 dark:bg-blue-900 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-800 transition duration-200">
                            <i class="fas fa-plus-circle text-2xl text-blue-600 mb-2"></i>
                            <span class="text-sm font-medium text-blue-600">New Contribution</span>
                        </button>
                        
                        <button onclick="showModal('eventModal')" class="flex flex-col items-center p-4 bg-green-50 dark:bg-green-900 rounded-lg hover:bg-green-100 dark:hover:bg-green-800 transition duration-200">
                            <i class="fas fa-calendar-plus text-2xl text-green-600 mb-2"></i>
                            <span class="text-sm font-medium text-green-600">Plan Event</span>
                        </button>
                        
                        <button onclick="showModal('announcementModal')" class="flex flex-col items-center p-4 bg-purple-50 dark:bg-purple-900 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-800 transition duration-200">
                            <i class="fas fa-bullhorn text-2xl text-purple-600 mb-2"></i>
                            <span class="text-sm font-medium text-purple-600">Announcement</span>
                        </button>
                        
                        <button onclick="showModal('inviteModal')" class="flex flex-col items-center p-4 bg-orange-50 dark:bg-orange-900 rounded-lg hover:bg-orange-100 dark:hover:bg-orange-800 transition duration-200">
                            <i class="fas fa-user-plus text-2xl text-orange-600 mb-2"></i>
                            <span class="text-sm font-medium text-orange-600">Invite Member</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Main Dashboard Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-8">
                    <!-- Active Contributions -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                                <i class="fas fa-hand-holding-usd mr-2 text-blue-600"></i>Active Contributions
                            </h2>
                            <a href="/contributions" class="text-blue-600 hover:text-blue-500 text-sm font-medium">View All</a>
                        </div>
                        
                        <?php if (empty($contributions)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-hand-holding-usd text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500 dark:text-gray-400">No active contributions yet</p>
                            <button onclick="showModal('contributionModal')" class="mt-2 text-blue-600 hover:text-blue-500 font-medium">
                                Create your first contribution
                            </button>
                        </div>
                        <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($contributions as $contribution): ?>
                            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                                <div class="flex items-center justify-between mb-3">
                                    <h3 class="font-semibold text-gray-800 dark:text-white"><?php echo htmlspecialchars($contribution['title']); ?></h3>
                                    <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900 text-blue-600 text-xs rounded-full">
                                        <?php echo ucfirst($contribution['contribution_type']); ?>
                                    </span>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400 mb-1">
                                        <span><?php echo formatCurrency($contribution['raised_amount']); ?> raised</span>
                                        <span><?php echo formatCurrency($contribution['target_amount']); ?> goal</span>
                                    </div>
                                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <?php $progress = $contribution['target_amount'] > 0 ? ($contribution['raised_amount'] / $contribution['target_amount']) * 100 : 0; ?>
                                        <div class="h-2 rounded-full transition-all duration-500" style="width: <?php echo min($progress, 100); ?>%; background-color: var(--primary-color);"></div>
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center text-sm text-gray-600 dark:text-gray-400">
                                        <i class="fas fa-users mr-1"></i>
                                        <span><?php echo $contribution['contributors_count']; ?> contributors</span>
                                    </div>
                                    <div class="flex space-x-2">
                                        <button onclick="contributeToFund(<?php echo $contribution['id']; ?>)" class="px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700 transition duration-200">
                                            Contribute
                                        </button>
                                        <a href="/contributions/<?php echo $contribution['id']; ?>" class="px-3 py-1 border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 text-xs rounded hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Upcoming Events -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                                <i class="fas fa-calendar-alt mr-2 text-green-600"></i>Upcoming Events
                            </h2>
                            <a href="/events" class="text-blue-600 hover:text-blue-500 text-sm font-medium">View All</a>
                        </div>
                        
                        <?php if (empty($events)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-calendar-plus text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500 dark:text-gray-400">No upcoming events</p>
                            <button onclick="showModal('eventModal')" class="mt-2 text-blue-600 hover:text-blue-500 font-medium">
                                Plan your first event
                            </button>
                        </div>
                        <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($events as $event): ?>
                            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-800 dark:text-white mb-2"><?php echo htmlspecialchars($event['event_name']); ?></h3>
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400 mb-2">
                                            <i class="fas fa-calendar mr-2"></i>
                                            <span><?php echo date('M d, Y • g:i A', strtotime($event['event_date'])); ?></span>
                                        </div>
                                        <?php if ($event['location']): ?>
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400 mb-2">
                                            <i class="fas fa-map-marker-alt mr-2"></i>
                                            <span><?php echo htmlspecialchars($event['location']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400">
                                            <i class="fas fa-user mr-2"></i>
                                            <span>Organized by <?php echo htmlspecialchars($event['first_name'] . ' ' . $event['last_name']); ?></span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400 mb-2">
                                            <i class="fas fa-users mr-1"></i>
                                            <span><?php echo $event['attendees_count']; ?> attending</span>
                                        </div>
                                        <div class="flex space-x-2">
                                            <button onclick="rsvpEvent(<?php echo $event['id']; ?>, 'attending')" class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700 transition duration-200">
                                                RSVP
                                            </button>
                                            <a href="/events/<?php echo $event['id']; ?>" class="px-3 py-1 border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 text-xs rounded hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                                                Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-8">
                    <!-- Announcements -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                                <i class="fas fa-bullhorn mr-2 text-purple-600"></i>Announcements
                            </h2>
                            <button onclick="showModal('announcementModal')" class="text-blue-600 hover:text-blue-500 text-sm font-medium">
                                <i class="fas fa-plus mr-1"></i>New
                            </button>
                        </div>
                        
                        <?php if (empty($announcements)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-bullhorn text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500 dark:text-gray-400 text-sm">No announcements yet</p>
                        </div>
                        <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($announcements as $announcement): ?>
                            <div class="border-l-4 border-<?php echo $announcement['priority'] === 'high' ? 'red' : ($announcement['priority'] === 'medium' ? 'yellow' : 'blue'); ?>-500 bg-<?php echo $announcement['priority'] === 'high' ? 'red' : ($announcement['priority'] === 'medium' ? 'yellow' : 'blue'); ?>-50 dark:bg-gray-700 p-4 rounded-r-lg">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-800 dark:text-white text-sm mb-1">
                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                        </h3>
                                        <p class="text-gray-600 dark:text-gray-400 text-xs mb-2">
                                            <?php echo htmlspecialchars(substr($announcement['content'], 0, 100)) . (strlen($announcement['content']) > 100 ? '...' : ''); ?>
                                        </p>
                                        <div class="flex items-center text-xs text-gray-500 dark:text-gray-400">
                                            <span><?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?></span>
                                            <span class="mx-2">•</span>
                                            <span><?php echo timeAgo($announcement['created_at']); ?></span>
                                        </div>
                                    </div>
                                    <div class="ml-2">
                                        <span class="px-2 py-1 bg-<?php echo $announcement['priority'] === 'high' ? 'red' : ($announcement['priority'] === 'medium' ? 'yellow' : 'blue'); ?>-100 text-<?php echo $announcement['priority'] === 'high' ? 'red' : ($announcement['priority'] === 'medium' ? 'yellow' : 'blue'); ?>-600 text-xs rounded-full">
                                            <?php echo ucfirst($announcement['priority']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Recent Activity -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-6">
                            <i class="fas fa-clock mr-2 text-indigo-600"></i>Recent Activity
                        </h2>
                        
                        <?php if (empty($activities)): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-clock text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500 dark:text-gray-400 text-sm">No recent activity</p>
                        </div>
                        <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach (array_slice($activities, 0, 5) as $activity): ?>
                            <div class="flex items-start space-x-3">
                                <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center flex-shrink-0">
                                    <?php if ($activity['profile_image']): ?>
                                    <img src="/uploads/profiles/<?php echo $activity['profile_image']; ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover">
                                    <?php else: ?>
                                    <span class="text-blue-600 font-semibold text-xs"><?php echo strtoupper(substr($activity['first_name'], 0, 1)); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-800 dark:text-white">
                                        <span class="font-medium"><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></span>
                                        <?php echo htmlspecialchars($activity['description']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo timeAgo($activity['created_at']); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                            <a href="/activity" class="text-blue-600 hover:text-blue-500 text-sm font-medium">
                                View All Activity <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Family Stats Chart -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-6">
                            <i class="fas fa-chart-pie mr-2 text-green-600"></i>Family Overview
                        </h2>
                        <div class="h-64">
                            <canvas id="familyStatsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modals -->
    <!-- Contribution Modal -->
    <div id="contributionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Create New Contribution</h3>
                <button onclick="hideModal('contributionModal')" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="contributionForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Title</label>
                    <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Target Amount</label>
                    <input type="number" name="target_amount" required min="1" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Type</label>
                    <select name="contribution_type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                        <option value="general">General</option>
                        <option value="gathering">Family Gathering</option>
                        <option value="emergency">Emergency</option>
                        <option value="project">Project</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"></textarea>
                </div>
                <div class="flex space-x-3 pt-4">
                    <button type="button" onclick="hideModal('contributionModal')" class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">Cancel</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Theme management
        function toggleDarkMode() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('darkMode', document.documentElement.classList.contains('dark'));
        }

        // Initialize dark mode
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        }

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

        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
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
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer" onclick="markAsRead(${notification.id})">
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

        // Chart initialization
        const ctx = document.getElementById('familyStatsChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Active Members', 'Contributions', 'Events', 'Media'],
                datasets: [{
                    data: [<?php echo $stats['total_members']; ?>, <?php echo $stats['active_contributions']; ?>, <?php echo $stats['upcoming_events']; ?>, 10],
                    backgroundColor: [
                        'rgb(var(--primary-rgb))',
                        'rgb(var(--secondary-rgb))',
                        'rgb(var(--accent-rgb))',
                        '#6B7280'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });

        // Form submissions
        document.getElementById('contributionForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('/api/contributions', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    hideModal('contributionModal');
                    location.reload();
                } else {
                    alert(result.message || 'Error creating contribution');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            }
        });

        // Quick actions
        async function contributeToFund(contributionId) {
            // Redirect to contribution page
            window.location.href = `/contributions/${contributionId}`;
        }

        async function rsvpEvent(eventId, status) {
            try {
                const response = await fetch(`/api/events/${eventId}/rsvp`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ status })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    location.reload();
                } else {
                    alert(result.message || 'Error updating RSVP');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            }
        }

        async function markAsRead(notificationId) {
            try {
                await fetch(`/api/notifications/${notificationId}/read`, {
                    method: 'POST'
                });
                loadNotifications();
            } catch (error) {
                console.error('Error marking notification as read:', error);
            }
        }

        // Refresh data every 30 seconds
        setInterval(() => {
            loadNotifications();
        }, 30000);
    </script>
</body>
</html>