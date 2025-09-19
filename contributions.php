<?php
require_once 'config/config.php';

Auth::requireFamilyAccess();

$user = Auth::getCurrentUser();
$familyId = $_SESSION['family_id'];
$family = fetchOne("SELECT * FROM families WHERE id = ?", [$familyId]);
$theme = getFamilyTheme($familyId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contributions - <?php echo htmlspecialchars($family['family_name']); ?></title>
    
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
        .contribution-card { transition: all 0.3s ease; }
        .contribution-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .progress-ring { transform: rotate(-90deg); }
        .progress-ring-circle { transition: stroke-dasharray 0.35s; }
        .filter-tab.active { background: var(--primary-color); color: white; }
        .payment-method { transition: all 0.2s ease; }
        .payment-method:hover { transform: scale(1.02); }
        .payment-method.selected { border-color: var(--primary-color); background: rgba(var(--primary-rgb), 0.1); }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900">
    <!-- Navigation -->
    <?php include 'includes/navigation.php'; ?>

    <!-- Main Content -->
    <main class="pt-16 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800 dark:text-white mb-2">
                        <i class="fas fa-hand-holding-usd mr-3 text-blue-600"></i>Family Contributions
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">Manage and track family financial goals together</p>
                </div>
                
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <button onclick="showModal('contributionModal')" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center">
                        <i class="fas fa-plus mr-2"></i>New Contribution
                    </button>
                    <button onclick="showModal('reportModal')" class="border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-6 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 flex items-center">
                        <i class="fas fa-chart-bar mr-2"></i>Reports
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-bullseye text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Active Goals</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="activeContributions">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-coins text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Raised</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalRaised">KSh 0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-users text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Contributors</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalContributors">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-trophy text-orange-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Completed</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="completedContributions">0</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 mb-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="flex flex-wrap gap-2">
                        <button class="filter-tab active px-4 py-2 rounded-lg text-sm font-medium transition duration-200" data-status="all">
                            All Contributions
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-status="active">
                            Active
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-status="completed">
                            Completed
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-status="paused">
                            Paused
                        </button>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <select id="typeFilter" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                            <option value="all">All Types</option>
                            <option value="general">General</option>
                            <option value="gathering">Family Gathering</option>
                            <option value="emergency">Emergency</option>
                            <option value="project">Project</option>
                        </select>
                        
                        <div class="flex items-center space-x-2">
                            <button onclick="toggleView('grid')" id="gridViewBtn" class="p-2 text-gray-600 dark:text-gray-400 hover:text-blue-600 transition duration-200">
                                <i class="fas fa-th"></i>
                            </button>
                            <button onclick="toggleView('list')" id="listViewBtn" class="p-2 text-blue-600">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contributions Grid/List -->
            <div id="contributionsContainer">
                <!-- Content will be loaded dynamically -->
            </div>

            <!-- Loading State -->
            <div id="loadingState" class="text-center py-12">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                <p class="text-gray-600 dark:text-gray-400">Loading contributions...</p>
            </div>

            <!-- Empty State -->
            <div id="emptyState" class="text-center py-12 hidden">
                <i class="fas fa-hand-holding-usd text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">No Contributions Yet</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6">Start your first family contribution goal to bring everyone together</p>
                <button onclick="showModal('contributionModal')" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-plus mr-2"></i>Create First Contribution
                </button>
            </div>
        </div>
    </main>

    <!-- Create Contribution Modal -->
    <div id="contributionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Create New Contribution</h3>
                <button onclick="hideModal('contributionModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="contributionForm" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Contribution Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" required maxlength="100"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Annual Family Reunion Fund">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Target Amount (KSh) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="target_amount" required min="1" step="0.01"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="50000">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Contribution Type
                        </label>
                        <select name="contribution_type" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                            <option value="general">General</option>
                            <option value="gathering">Family Gathering</option>
                            <option value="emergency">Emergency</option>
                            <option value="project">Project</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Deadline (Optional)
                        </label>
                        <input type="date" name="deadline"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Contribution Image
                        </label>
                        <input type="file" name="image" accept="image/*"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Description
                    </label>
                    <textarea name="description" rows="4" maxlength="500"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe the purpose and details of this contribution..."></textarea>
                </div>

                <div class="flex items-center space-x-2">
                    <input type="checkbox" id="isRecurring" name="is_recurring" class="w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="isRecurring" class="text-sm text-gray-700 dark:text-gray-300">
                        Make this a recurring contribution
                    </label>
                </div>

                <div id="recurringOptions" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Recurring Period
                    </label>
                    <select name="recurring_period" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>

                <div class="flex space-x-3 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="hideModal('contributionModal')" 
                            class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-plus mr-2"></i>Create Contribution
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Contribute Modal -->
    <div id="contributeModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Make Contribution</h3>
                <button onclick="hideModal('contributeModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div id="contributionDetails" class="mb-6">
                <!-- Contribution details will be loaded here -->
            </div>
            
            <form id="contributeForm" class="space-y-4">
                <input type="hidden" id="contributionId" name="contribution_id">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Amount (KSh) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="amount" required min="1" step="0.01"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                           placeholder="Enter amount">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Payment Method <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="payment-method border-2 border-gray-200 dark:border-gray-600 rounded-lg p-3 cursor-pointer text-center" onclick="selectPaymentMethod('mpesa')">
                            <i class="fas fa-mobile-alt text-green-600 text-2xl mb-2"></i>
                            <p class="text-sm font-medium">M-Pesa</p>
                        </div>
                        <div class="payment-method border-2 border-gray-200 dark:border-gray-600 rounded-lg p-3 cursor-pointer text-center" onclick="selectPaymentMethod('cash')">
                            <i class="fas fa-money-bill-wave text-blue-600 text-2xl mb-2"></i>
                            <p class="text-sm font-medium">Cash</p>
                        </div>
                        <div class="payment-method border-2 border-gray-200 dark:border-gray-600 rounded-lg p-3 cursor-pointer text-center" onclick="selectPaymentMethod('bank')">
                            <i class="fas fa-university text-purple-600 text-2xl mb-2"></i>
                            <p class="text-sm font-medium">Bank Transfer</p>
                        </div>
                        <div class="payment-method border-2 border-gray-200 dark:border-gray-600 rounded-lg p-3 cursor-pointer text-center" onclick="selectPaymentMethod('manual')">
                            <i class="fas fa-edit text-orange-600 text-2xl mb-2"></i>
                            <p class="text-sm font-medium">Manual</p>
                        </div>
                    </div>
                    <input type="hidden" name="payment_method" id="selectedPaymentMethod" required>
                </div>

                <div id="mpesaPhoneField" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        M-Pesa Phone Number <span class="text-red-500">*</span>
                    </label>
                    <input type="tel" name="phone" 
                           class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                           placeholder="254712345678">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Notes (Optional)
                    </label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Add any additional notes..."></textarea>
                </div>

                <div class="flex space-x-3 pt-4">
                    <button type="button" onclick="hideModal('contributeModal')" 
                            class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200">
                        <i class="fas fa-credit-card mr-2"></i>Contribute
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 flex items-center">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mr-3"></div>
            <span class="text-gray-700 dark:text-gray-300">Processing...</span>
        </div>
    </div>

    <script>
        // Global variables
        let currentView = 'list';
        let currentStatus = 'all';
        let currentType = 'all';
        let contributions = [];

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadContributions();
            initializeEventListeners();
        });

        function initializeEventListeners() {
            // Filter tabs
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    document.querySelectorAll('.filter-tab').forEach(t => {
                        t.classList.remove('active');
                        t.style.background = '';
                        t.style.color = '';
                        t.classList.add('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
                    });
                    
                    this.classList.add('active');
                    this.classList.remove('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
                    this.style.background = 'var(--primary-color)';
                    this.style.color = 'white';
                    
                    currentStatus = this.dataset.status;
                    loadContributions();
                });
            });

            // Type filter
            document.getElementById('typeFilter').addEventListener('change', function() {
                currentType = this.value;
                loadContributions();
            });

            // Recurring checkbox
            document.getElementById('isRecurring').addEventListener('change', function() {
                const recurringOptions = document.getElementById('recurringOptions');
                if (this.checked) {
                    recurringOptions.classList.remove('hidden');
                } else {
                    recurringOptions.classList.add('hidden');
                }
            });

            // Forms
            document.getElementById('contributionForm').addEventListener('submit', handleCreateContribution);
            document.getElementById('contributeForm').addEventListener('submit', handleMakeContribution);
        }

        async function loadContributions() {
            try {
                showLoading();
                
                const params = new URLSearchParams({
                    status: currentStatus,
                    type: currentType,
                    limit: 50
                });
                
                const response = await fetch(`/api/contributions?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    contributions = data.contributions;
                    updateStatistics();
                    renderContributions();
                } else {
                    throw new Error(data.message);
                }
                
            } catch (error) {
                console.error('Error loading contributions:', error);
                showError('Failed to load contributions');
            } finally {
                hideLoading();
            }
        }

        function updateStatistics() {
            const stats = {
                active: contributions.filter(c => c.status === 'active').length,
                completed: contributions.filter(c => c.status === 'completed').length,
                totalRaised: contributions.reduce((sum, c) => sum + parseFloat(c.raised_amount || 0), 0),
                totalContributors: new Set(contributions.flatMap(c => c.contributors_count || 0)).size
            };
            
            document.getElementById('activeContributions').textContent = stats.active;
            document.getElementById('completedContributions').textContent = stats.completed;
            document.getElementById('totalRaised').textContent = formatCurrency(stats.totalRaised);
            document.getElementById('totalContributors').textContent = contributions.reduce((sum, c) => sum + (c.contributors_count || 0), 0);
        }

        function renderContributions() {
            const container = document.getElementById('contributionsContainer');
            const emptyState = document.getElementById('emptyState');
            
            if (contributions.length === 0) {
                container.innerHTML = '';
                emptyState.classList.remove('hidden');
                return;
            }
            
            emptyState.classList.add('hidden');
            
            if (currentView === 'grid') {
                container.innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        ${contributions.map(contribution => renderContributionCard(contribution)).join('')}
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="space-y-4">
                        ${contributions.map(contribution => renderContributionListItem(contribution)).join('')}
                    </div>
                `;
            }
        }

        function renderContributionCard(contribution) {
            const progressPercent = Math.min(contribution.progress_percentage || 0, 100);
            const statusColor = getStatusColor(contribution.status);
            const typeIcon = getTypeIcon(contribution.contribution_type);
            
            return `
                <div class="contribution-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    ${contribution.image ? `
                        <div class="h-48 bg-gray-200 dark:bg-gray-700 rounded-lg mb-4 overflow-hidden">
                            <img src="/uploads/contributions/${contribution.image}" alt="${contribution.title}" class="w-full h-full object-cover">
                        </div>
                    ` : ''}
                    
                    <div class="flex items-start justify-between mb-3">
                        <h3 class="font-semibold text-gray-800 dark:text-white text-lg leading-tight">${contribution.title}</h3>
                        <span class="px-2 py-1 bg-${statusColor}-100 dark:bg-${statusColor}-900 text-${statusColor}-600 text-xs rounded-full ml-2 flex-shrink-0">
                            ${contribution.status}
                        </span>
                    </div>
                    
                    <div class="flex items-center mb-4">
                        <i class="${typeIcon} text-gray-400 mr-2"></i>
                        <span class="text-sm text-gray-600 dark:text-gray-400">${contribution.contribution_type}</span>
                        <span class="mx-2 text-gray-300">•</span>
                        <span class="text-sm text-gray-600 dark:text-gray-400">${contribution.contributors_count || 0} contributors</span>
                    </div>
                    
                    <div class="mb-4">
                        <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400 mb-2">
                            <span>KSh ${formatNumber(contribution.raised_amount || 0)} raised</span>
                            <span>KSh ${formatNumber(contribution.target_amount)} goal</span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                            <div class="h-3 rounded-full transition-all duration-500" style="width: ${progressPercent}%; background: var(--primary-color);"></div>
                        </div>
                        <div class="text-right text-sm text-gray-500 dark:text-gray-400 mt-1">${progressPercent.toFixed(1)}% complete</div>
                    </div>
                    
                    ${contribution.deadline ? `
                        <div class="flex items-center text-sm text-gray-600 dark:text-gray-400 mb-4">
                            <i class="fas fa-calendar mr-2"></i>
                            <span>Deadline: ${formatDate(contribution.deadline)}</span>
                        </div>
                    ` : ''}
                    
                    <div class="flex space-x-2">
                        <button onclick="contributeToContribution(${contribution.id})" 
                                class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-200 text-sm font-medium">
                            <i class="fas fa-plus mr-1"></i>Contribute
                        </button>
                        <button onclick="viewContribution(${contribution.id})" 
                                class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${canEditContribution(contribution) ? `
                            <button onclick="editContribution(${contribution.id})" 
                                    class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                                <i class="fas fa-edit"></i>
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        }

        function renderContributionListItem(contribution) {
            const progressPercent = Math.min(contribution.progress_percentage || 0, 100);
            const statusColor = getStatusColor(contribution.status);
            const typeIcon = getTypeIcon(contribution.contribution_type);
            
            return `
                <div class="contribution-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center mb-2">
                                <h3 class="font-semibold text-gray-800 dark:text-white text-lg mr-3">${contribution.title}</h3>
                                <span class="px-2 py-1 bg-${statusColor}-100 dark:bg-${statusColor}-900 text-${statusColor}-600 text-xs rounded-full">
                                    ${contribution.status}
                                </span>
                            </div>
                            
                            <div class="flex items-center text-sm text-gray-600 dark:text-gray-400 mb-3">
                                <i class="${typeIcon} mr-2"></i>
                                <span>${contribution.contribution_type}</span>
                                <span class="mx-2">•</span>
                                <span>${contribution.contributors_count || 0} contributors</span>
                                <span class="mx-2">•</span>
                                <span>Created by ${contribution.creator_first_name} ${contribution.creator_last_name}</span>
                                ${contribution.deadline ? `
                                    <span class="mx-2">•</span>
                                    <span>Due ${formatDate(contribution.deadline)}</span>
                                ` : ''}
                            </div>
                            
                            ${contribution.description ? `
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">${contribution.description.substring(0, 150)}${contribution.description.length > 150 ? '...' : ''}</p>
                            ` : ''}
                        </div>
                        
                        <div class="ml-6 text-right min-w-0 flex-shrink-0">
                            <div class="text-lg font-bold text-gray-800 dark:text-white">KSh ${formatNumber(contribution.raised_amount || 0)}</div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">of KSh ${formatNumber(contribution.target_amount)}</div>
                            <div class="text-sm font-medium text-blue-600">${progressPercent.toFixed(1)}% complete</div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mb-4">
                            <div class="h-2 rounded-full transition-all duration-500" style="width: ${progressPercent}%; background: var(--primary-color);"></div>
                        </div>
                        
                        <div class="flex space-x-3">
                            <button onclick="contributeToContribution(${contribution.id})" 
                                    class="bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-200 text-sm font-medium">
                                <i class="fas fa-plus mr-2"></i>Contribute
                            </button>
                            <button onclick="viewContribution(${contribution.id})" 
                                    class="border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 py-2 px-4 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 text-sm">
                                <i class="fas fa-eye mr-2"></i>View Details
                            </button>
                            ${canEditContribution(contribution) ? `
                                <button onclick="editContribution(${contribution.id})" 
                                        class="border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 py-2 px-4 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 text-sm">
                                    <i class="fas fa-edit mr-2"></i>Edit
                                </button>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
        }

        // Utility functions
        function getStatusColor(status) {
            const colors = {
                'active': 'blue',
                'completed': 'green',
                'paused': 'yellow',
                'cancelled': 'red'
            };
            return colors[status] || 'gray';
        }

        function getTypeIcon(type) {
            const icons = {
                'general': 'fas fa-coins',
                'gathering': 'fas fa-users',
                'emergency': 'fas fa-exclamation-triangle',
                'project': 'fas fa-tools'
            };
            return icons[type] || 'fas fa-coins';
        }

        function canEditContribution(contribution) {
            // Check if current user can edit (creator or admin/manager)
            return contribution.created_by == <?php echo $_SESSION['user_id']; ?> || 
                   ['admin', 'manager'].includes('<?php echo $_SESSION['user_role']; ?>');
        }

        function formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }

        function formatCurrency(amount) {
            return 'KSh ' + formatNumber(amount);
        }

        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        function showLoading() {
            document.getElementById('loadingState').classList.remove('hidden');
        }

        function hideLoading() {
            document.getElementById('loadingState').classList.add('hidden');
        }

        function showError(message) {
            // Show toast notification
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }

        function showSuccess(message) {
            // Show toast notification
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }

        // View toggle
        function toggleView(view) {
            currentView = view;
            
            document.getElementById('gridViewBtn').classList.toggle('text-blue-600', view === 'grid');
            document.getElementById('gridViewBtn').classList.toggle('text-gray-600', view !== 'grid');
            document.getElementById('listViewBtn').classList.toggle('text-blue-600', view === 'list');
            document.getElementById('listViewBtn').classList.toggle('text-gray-600', view !== 'list');
            
            renderContributions();
        }

        // Contribution actions
        async function contributeToContribution(contributionId) {
            try {
                const response = await fetch(`/api/contributions/${contributionId}`);
                const data = await response.json();
                
                if (data.success) {
                    const contribution = data.contribution;
                    
                    document.getElementById('contributionId').value = contributionId;
                    document.getElementById('contributionDetails').innerHTML = `
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 mb-4">
                            <h4 class="font-semibold text-gray-800 dark:text-white mb-2">${contribution.title}</h4>
                            <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                                Target: KSh ${formatNumber(contribution.target_amount)} • 
                                Raised: KSh ${formatNumber(contribution.raised_amount)} • 
                                ${contribution.progress_percentage.toFixed(1)}% complete
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div class="h-2 rounded-full" style="width: ${Math.min(contribution.progress_percentage, 100)}%; background: var(--primary-color);"></div>
                            </div>
                        </div>
                    `;
                    
                    showModal('contributeModal');
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error loading contribution:', error);
                showError('Failed to load contribution details');
            }
        }

        function selectPaymentMethod(method) {
            // Remove selection from all methods
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
                el.style.borderColor = '';
                el.style.background = '';
            });
            
            // Select the clicked method
            event.currentTarget.classList.add('selected');
            event.currentTarget.style.borderColor = 'var(--primary-color)';
            event.currentTarget.style.background = 'rgba(var(--primary-rgb), 0.1)';
            
            document.getElementById('selectedPaymentMethod').value = method;
            
            // Show/hide phone field for M-Pesa
            const phoneField = document.getElementById('mpesaPhoneField');
            if (method === 'mpesa') {
                phoneField.classList.remove('hidden');
                phoneField.querySelector('input').required = true;
            } else {
                phoneField.classList.add('hidden');
                phoneField.querySelector('input').required = false;
            }
        }

        function viewContribution(contributionId) {
            window.location.href = `/contributions/${contributionId}`;
        }

        function editContribution(contributionId) {
            window.location.href = `/contributions/${contributionId}/edit`;
        }

        // Form handlers
        async function handleCreateContribution(e) {
            e.preventDefault();
            
            try {
                document.getElementById('loadingOverlay').classList.remove('hidden');
                
                const formData = new FormData(e.target);
                
                const response = await fetch('/api/contributions', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('Contribution created successfully!');
                    hideModal('contributionModal');
                    e.target.reset();
                    loadContributions();
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error creating contribution:', error);
                showError('Failed to create contribution');
            } finally {
                document.getElementById('loadingOverlay').classList.add('hidden');
            }
        }

        async function handleMakeContribution(e) {
            e.preventDefault();
            
            try {
                document.getElementById('loadingOverlay').classList.remove('hidden');
                
                const formData = new FormData(e.target);
                const contributionId = formData.get('contribution_id');
                
                // Convert FormData to JSON for API
                const data = {};
                for (let [key, value] of formData.entries()) {
                    data[key] = value;
                }
                
                const response = await fetch(`/api/contributions/${contributionId}/contribute`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    if (data.payment_method === 'mpesa') {
                        showSuccess('M-Pesa payment initiated! Please check your phone and enter your PIN.');
                    } else {
                        showSuccess('Contribution submitted successfully!');
                    }
                    
                    hideModal('contributeModal');
                    e.target.reset();
                    loadContributions();
                } else {
                    showError(result.message);
                }
            } catch (error) {
                console.error('Error making contribution:', error);
                showError('Failed to process contribution');
            } finally {
                document.getElementById('loadingOverlay').classList.add('hidden');
            }
        }
    </script>
</body>
</html>

      