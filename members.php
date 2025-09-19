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
    <title>Family Members - <?php echo htmlspecialchars($family['family_name']); ?></title>
    
    <!-- PWA -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="<?php echo $theme['primary_color']; ?>">
    
    <!-- Styles -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        <?php echo generateThemeCSS($theme); ?>
        .member-card { transition: all 0.3s ease; }
        .member-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .role-badge { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); }
        .family-tree { position: relative; }
        .tree-line { position: absolute; background: #e5e7eb; }
        .filter-tab.active { background: var(--primary-color); color: white; }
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
                        <i class="fas fa-users mr-3 text-blue-600"></i>Family Members
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">Connect with your family and manage member profiles</p>
                </div>
                
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <?php if (in_array($user['role'], ['admin', 'manager'])): ?>
                    <button onclick="showModal('inviteModal')" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center">
                        <i class="fas fa-user-plus mr-2"></i>Invite Member
                    </button>
                    <?php endif; ?>
                    <button onclick="showModal('directoryModal')" class="border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-6 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 flex items-center">
                        <i class="fas fa-address-book mr-2"></i>Directory
                    </button>
                </div>
            </div>

            <!-- Family Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-users text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Members</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalMembers">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-user-check text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Active Members</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="activeMembers">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-layer-group text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Family Groups</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalGroups">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-birthday-cake text-orange-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Birthdays This Month</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="birthdaysThisMonth">0</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- View Toggle and Filters -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 mb-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <!-- View Tabs -->
                    <div class="flex flex-wrap gap-2">
                        <button class="filter-tab active px-4 py-2 rounded-lg text-sm font-medium transition duration-200" data-view="grid">
                            <i class="fas fa-th mr-2"></i>Grid View
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-view="list">
                            <i class="fas fa-list mr-2"></i>List View
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-view="tree">
                            <i class="fas fa-sitemap mr-2"></i>Family Tree
                        </button>
                    </div>
                    
                    <!-- Filters -->
                    <div class="flex items-center gap-3">
                        <select id="roleFilter" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                            <option value="all">All Roles</option>
                            <option value="admin">Admins</option>
                            <option value="manager">Managers</option>
                            <option value="member">Members</option>
                            <option value="viewer">Viewers</option>
                        </select>
                        
                        <select id="groupFilter" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                            <option value="all">All Groups</option>
                            <!-- Groups will be loaded dynamically -->
                        </select>
                        
                        <div class="relative">
                            <input type="text" id="searchMembers" placeholder="Search members..." 
                                   class="px-4 py-2 pl-10 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-blue-500">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Members Container -->
            <div id="membersContainer">
                <!-- Grid View -->
                <div id="gridView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <!-- Member cards will be loaded here -->
                </div>

                <!-- List View -->
                <div id="listView" class="hidden space-y-4">
                    <!-- Member list items will be loaded here -->
                </div>

                <!-- Family Tree View -->
                <div id="treeView" class="hidden">
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-8 border border-gray-200 dark:border-gray-700">
                        <div class="family-tree">
                            <!-- Family tree will be rendered here -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loading State -->
            <div id="loadingState" class="text-center py-12">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                <p class="text-gray-600 dark:text-gray-400">Loading members...</p>
            </div>

            <!-- Empty State -->
            <div id="emptyState" class="text-center py-12 hidden">
                <i class="fas fa-users text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">No Members Found</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6">Invite family members to start building your family network</p>
                <?php if (in_array($user['role'], ['admin', 'manager'])): ?>
                <button onclick="showModal('inviteModal')" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-user-plus mr-2"></i>Invite First Member
                </button>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Invite Member Modal -->
    <div id="inviteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Invite Family Member</h3>
                <button onclick="hideModal('inviteModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="mb-6">
                <div class="bg-blue-50 dark:bg-blue-900 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                    <h4 class="font-semibold text-blue-800 dark:text-blue-200 mb-2">Family Code</h4>
                    <div class="flex items-center space-x-2">
                        <code id="familyCode" class="bg-white dark:bg-gray-700 px-3 py-2 rounded border text-lg font-mono"><?php echo $family['family_code']; ?></code>
                        <button onclick="copyFamilyCode()" class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <p class="text-sm text-blue-600 dark:text-blue-300 mt-2">Share this code with family members to let them join</p>
                </div>
            </div>
            
            <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Or Send Email Invitation</h4>
                
                <form id="inviteForm" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Email Address <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="member@example.com">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Relationship (Optional)
                        </label>
                        <select name="relationship" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                            <option value="">Select Relationship</option>
                            <option value="parent">Parent</option>
                            <option value="child">Child</option>
                            <option value="sibling">Sibling</option>
                            <option value="spouse">Spouse</option>
                            <option value="grandparent">Grandparent</option>
                            <option value="grandchild">Grandchild</option>
                            <option value="aunt_uncle">Aunt/Uncle</option>
                            <option value="cousin">Cousin</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Personal Message (Optional)
                        </label>
                        <textarea name="message" rows="3"
                                  class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                                  placeholder="Add a personal message to your invitation..."></textarea>
                    </div>

                    <div class="flex space-x-3 pt-4">
                        <button type="button" onclick="hideModal('inviteModal')" 
                                class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                            <i class="fas fa-paper-plane mr-2"></i>Send Invitation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Member Profile Modal -->
    <div id="memberModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Member Profile</h3>
                <button onclick="hideModal('memberModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div id="memberProfileContent">
                <!-- Member profile content will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Directory Modal -->
    <div id="directoryModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Family Directory</h3>
                <button onclick="hideModal('directoryModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div id="directoryContent" class="space-y-4">
                <!-- Directory content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let currentView = 'grid';
        let members = [];
        let groups = [];
        let filteredMembers = [];

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadMembers();
            loadGroups();
            initializeEventListeners();
        });

        function initializeEventListeners() {
            // View tabs
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    setActiveView(this.dataset.view);
                });
            });

            // Filters
            document.getElementById('roleFilter').addEventListener('change', filterMembers);
            document.getElementById('groupFilter').addEventListener('change', filterMembers);
            document.getElementById('searchMembers').addEventListener('input', filterMembers);

            // Forms
            document.getElementById('inviteForm').addEventListener('submit', handleInviteMember);
        }

        async function loadMembers() {
            try {
                showLoading();
                
                const response = await fetch('/api/members');
                const data = await response.json();
                
                if (data.success) {
                    members = data.members;
                    updateStatistics();
                    filterMembers();
                } else {
                    throw new Error(data.message);
                }
                
            } catch (error) {
                console.error('Error loading members:', error);
                showError('Failed to load members');
            } finally {
                hideLoading();
            }
        }

        async function loadGroups() {
            try {
                const response = await fetch('/api/groups');
                const data = await response.json();
                
                if (data.success) {
                    groups = data.groups;
                    updateGroupFilter();
                }
                
            } catch (error) {
                console.error('Error loading groups:', error);
            }
        }

        function updateStatistics() {
            const activeMembers = members.filter(m => m.is_active).length;
            const currentMonth = new Date().getMonth();
            const birthdaysThisMonth = members.filter(m => {
                if (!m.date_of_birth) return false;
                return new Date(m.date_of_birth).getMonth() === currentMonth;
            }).length;
            
            document.getElementById('totalMembers').textContent = members.length;
            document.getElementById('activeMembers').textContent = activeMembers;
            document.getElementById('totalGroups').textContent = groups.length;
            document.getElementById('birthdaysThisMonth').textContent = birthdaysThisMonth;
        }

        function updateGroupFilter() {
            const selector = document.getElementById('groupFilter');
            
            // Clear existing options (except the first one)
            while (selector.children.length > 1) {
                selector.removeChild(selector.lastChild);
            }
            
            groups.forEach(group => {
                const option = document.createElement('option');
                option.value = group.id;
                option.textContent = group.group_name;
                selector.appendChild(option);
            });
        }

        function setActiveView(view) {
            currentView = view;
            
            // Update tab styles
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.classList.remove('active');
                tab.style.background = '';
                tab.style.color = '';
                tab.classList.add('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
            });
            
            const activeTab = document.querySelector(`[data-view="${view}"]`);
            activeTab.classList.add('active');
            activeTab.classList.remove('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
            activeTab.style.background = 'var(--primary-color)';
            activeTab.style.color = 'white';
            
            renderCurrentView();
        }

        function filterMembers() {
            const roleFilter = document.getElementById('roleFilter').value;
            const groupFilter = document.getElementById('groupFilter').value;
            const searchTerm = document.getElementById('searchMembers').value.toLowerCase();
            
            filteredMembers = members.filter(member => {
                const matchesRole = roleFilter === 'all' || member.role === roleFilter;
                const matchesGroup = groupFilter === 'all' || member.groups?.includes(parseInt(groupFilter));
                const matchesSearch = searchTerm === '' || 
                    member.first_name.toLowerCase().includes(searchTerm) ||
                    member.last_name.toLowerCase().includes(searchTerm) ||
                    member.email.toLowerCase().includes(searchTerm);
                
                return matchesRole && matchesGroup && matchesSearch;
            });
            
            renderCurrentView();
        }

        function renderCurrentView() {
            hideAllViews();
            
            if (filteredMembers.length === 0) {
                document.getElementById('emptyState').classList.remove('hidden');
                return;
            }
            
            switch (currentView) {
                case 'grid':
                    renderGridView();
                    break;
                case 'list':
                    renderListView();
                    break;
                case 'tree':
                    renderTreeView();
                    break;
            }
        }

        function hideAllViews() {
            document.getElementById('gridView').classList.add('hidden');
            document.getElementById('listView').classList.add('hidden');
            document.getElementById('treeView').classList.add('hidden');
            document.getElementById('emptyState').classList.add('hidden');
        }

        function renderGridView() {
            const container = document.getElementById('gridView');
            container.classList.remove('hidden');
            container.innerHTML = filteredMembers.map(member => renderMemberCard(member)).join('');
        }

        function renderListView() {
            const container = document.getElementById('listView');
            container.classList.remove('hidden');
            container.innerHTML = filteredMembers.map(member => renderMemberListItem(member)).join('');
        }

        function renderTreeView() {
            const container = document.getElementById('treeView');
            container.classList.remove('hidden');
            
            // Simple tree rendering - in a real implementation, you'd build a proper family tree
            const treeContainer = container.querySelector('.family-tree');
            treeContainer.innerHTML = `
                <div class="text-center text-gray-500 dark:text-gray-400 py-12">
                    <i class="fas fa-sitemap text-4xl mb-4"></i>
                    <p>Family tree visualization coming soon!</p>
                    <p class="text-sm mt-2">This will show family relationships and hierarchies</p>
                </div>
            `;
        }

        function renderMemberCard(member) {
            const roleColor = getRoleColor(member.role);
            const isOnline = member.last_login && isRecentlyActive(member.last_login);
            
            return `
                <div class="member-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 cursor-pointer" onclick="viewMemberProfile(${member.id})">
                    <div class="flex items-center space-x-4 mb-4">
                        <div class="relative">
                            ${member.profile_image ? `
                                <img src="/uploads/profiles/${member.profile_image}" alt="${member.first_name}" class="w-16 h-16 rounded-full object-cover">
                            ` : `
                                <div class="w-16 h-16 bg-blue-500 rounded-full flex items-center justify-center">
                                    <span class="text-white font-semibold text-xl">${member.first_name[0]}${member.last_name[0]}</span>
                                </div>
                            `}
                            ${isOnline ? '<div class="absolute -bottom-1 -right-1 w-5 h-5 bg-green-500 border-2 border-white rounded-full"></div>' : ''}
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-gray-800 dark:text-white truncate">${member.first_name} ${member.last_name}</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400">${member.relationship || 'Family Member'}</p>
                            <span class="inline-block px-2 py-1 bg-${roleColor}-100 dark:bg-${roleColor}-900 text-${roleColor}-600 text-xs rounded-full mt-1">
                                ${member.role}
                            </span>
                        </div>
                    </div>
                    
                    <div class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        ${member.email ? `
                            <div class="flex items-center">
                                <i class="fas fa-envelope w-4 mr-2"></i>
                                <span class="truncate">${member.email}</span>
                            </div>
                        ` : ''}
                        
                        ${member.phone ? `
                            <div class="flex items-center">
                                <i class="fas fa-phone w-4 mr-2"></i>
                                <span>${member.phone}</span>
                            </div>
                        ` : ''}
                        
                        ${member.date_of_birth ? `
                            <div class="flex items-center">
                                <i class="fas fa-birthday-cake w-4 mr-2"></i>
                                <span>${formatDate(member.date_of_birth)}</span>
                            </div>
                        ` : ''}
                        
                        <div class="flex items-center">
                            <i class="fas fa-calendar w-4 mr-2"></i>
                            <span>Joined ${formatDate(member.joined_date)}</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                        <div class="flex space-x-2">
                            <button onclick="event.stopPropagation(); messageUser(${member.id})" class="text-blue-600 hover:text-blue-500 transition duration-200">
                                <i class="fas fa-comment"></i>
                            </button>
                            <button onclick="event.stopPropagation(); callUser('${member.phone}')" class="text-green-600 hover:text-green-500 transition duration-200">
                                <i class="fas fa-phone"></i>
                            </button>
                            ${canEditMember(member) ? `
                                <button onclick="event.stopPropagation(); editMember(${member.id})" class="text-gray-600 dark:text-gray-400 hover:text-gray-500 transition duration-200">
                                    <i class="fas fa-edit"></i>
                                </button>
                            ` : ''}
                        </div>
                        
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            ${isOnline ? 'Online' : member.last_login ? `Last seen ${timeAgo(member.last_login)}` : 'Never logged in'}
                        </span>
                    </div>
                </div>
            `;
        }

        function renderMemberListItem(member) {
            const roleColor = getRoleColor(member.role);
            const isOnline = member.last_login && isRecentlyActive(member.last_login);
            
            return `
                <div class="member-card bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700 cursor-pointer" onclick="viewMemberProfile(${member.id})">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="relative">
                                ${member.profile_image ? `
                                    <img src="/uploads/profiles/${member.profile_image}" alt="${member.first_name}" class="w-12 h-12 rounded-full object-cover">
                                ` : `
                                    <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center">
                                        <span class="text-white font-semibold">${member.first_name[0]}${member.last_name[0]}</span>
                                    </div>
                                `}
                                ${isOnline ? '<div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></div>' : ''}
                            </div>
                            
                            <div>
                                <h3 class="font-semibold text-gray-800 dark:text-white">${member.first_name} ${member.last_name}</h3>
                                <div class="flex items-center space-x-2 text-sm text-gray-600 dark:text-gray-400">
                                    <span>${member.relationship || 'Family Member'}</span>
                                    <span>•</span>
                                    <span class="px-2 py-1 bg-${roleColor}-100 dark:bg-${roleColor}-900 text-${roleColor}-600 text-xs rounded-full">
                                        ${member.role}
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-6">
                            <div class="hidden md:flex flex-col text-sm text-gray-600 dark:text-gray-400">
                                ${member.email ? `<span>${member.email}</span>` : ''}
                                ${member.phone ? `<span>${member.phone}</span>` : ''}
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <button onclick="event.stopPropagation(); messageUser(${member.id})" class="p-2 text-blue-600 hover:text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900 rounded transition duration-200">
                                    <i class="fas fa-comment"></i>
                                </button>
                                <button onclick="event.stopPropagation(); callUser('${member.phone}')" class="p-2 text-green-600 hover:text-green-500 hover:bg-green-50 dark:hover:bg-green-900 rounded transition duration-200">
                                    <i class="fas fa-phone"></i>
                                </button>
                                ${canEditMember(member) ? `
                                    <button onclick="event.stopPropagation(); editMember(${member.id})" class="p-2 text-gray-600 dark:text-gray-400 hover:text-gray-500 hover:bg-gray-50 dark:hover:bg-gray-700 rounded transition duration-200">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                ` : ''}
                            </div>
                            
                            <div class="text-right">
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    ${isOnline ? '<span class="text-green-500">● Online</span>' : member.last_login ? `Last seen ${timeAgo(member.last_login)}` : 'Never logged in'}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    Joined ${formatDate(member.joined_date)}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Member actions
        async function viewMemberProfile(memberId) {
            try {
                const response = await fetch(`/api/members/${memberId}`);
                const data = await response.json();
                
                if (data.success) {
                    const member = data.member;
                    
                    document.getElementById('memberProfileContent').innerHTML = `
                        <div class="flex items-start space-x-6 mb-6">
                            <div class="relative">
                                ${member.profile_image ? `
                                    <img src="/uploads/profiles/${member.profile_image}" alt="${member.first_name}" class="w-24 h-24 rounded-full object-cover">
                                ` : `
                                    <div class="w-24 h-24 bg-blue-500 rounded-full flex items-center justify-center">
                                        <span class="text-white font-semibold text-2xl">${member.first_name[0]}${member.last_name[0]}</span>
                                    </div>
                                `}
                                ${member.last_login && isRecentlyActive(member.last_login) ? '<div class="absolute -bottom-1 -right-1 w-6 h-6 bg-green-500 border-2 border-white rounded-full"></div>' : ''}
                            </div>
                            
                            <div class="flex-1">
                                <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-2">${member.first_name} ${member.last_name}</h2>
                                <div class="flex items-center space-x-3 mb-3">
                                    <span class="px-3 py-1 bg-${getRoleColor(member.role)}-100 dark:bg-${getRoleColor(member.role)}-900 text-${getRoleColor(member.role)}-600 text-sm rounded-full">
                                        ${member.role}
                                    </span>
                                    ${member.relationship ? `<span class="text-gray-600 dark:text-gray-400">${member.relationship}</span>` : ''}
                                </div>
                                
                                <div class="flex space-x-3">
                                    <button onclick="messageUser(${member.id})" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
                                        <i class="fas fa-comment mr-2"></i>Message
                                    </button>
                                    ${member.phone ? `
                                        <button onclick="callUser('${member.phone}')" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition duration-200">
                                            <i class="fas fa-phone mr-2"></i>Call
                                        </button>
                                    ` : ''}
                                    ${canEditMember(member) ? `
                                        <button onclick="editMember(${member.id})" class="border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                                            <i class="fas fa-edit mr-2"></i>Edit
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h3 class="font-semibold text-gray-800 dark:text-white mb-3">Contact Information</h3>
                                <div class="space-y-2 text-sm">
                                    ${member.email ? `
                                        <div class="flex items-center">
                                            <i class="fas fa-envelope w-5 mr-3 text-gray-400"></i>
                                            <span class="text-gray-700 dark:text-gray-300">${member.email}</span>
                                        </div>
                                    ` : ''}
                                    
                                    ${member.phone ? `
                                        <div class="flex items-center">
                                            <i class="fas fa-phone w-5 mr-3 text-gray-400"></i>
                                            <span class="text-gray-700 dark:text-gray-300">${member.phone}</span>
                                        </div>
                                    ` : ''}
                                    
                                    ${member.current_address ? `
                                        <div class="flex items-start">
                                            <i class="fas fa-map-marker-alt w-5 mr-3 text-gray-400 mt-1"></i>
                                            <span class="text-gray-700 dark:text-gray-300">${member.current_address}</span>
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                            
                            <div>
                                <h3 class="font-semibold text-gray-800 dark:text-white mb-3">Personal Information</h3>
                                <div class="space-y-2 text-sm">
                                    ${member.date_of_birth ? `
                                        <div class="flex items-center">
                                            <i class="fas fa-birthday-cake w-5 mr-3 text-gray-400"></i>
                                            <span class="text-gray-700 dark:text-gray-300">${formatDate(member.date_of_birth)} (Age ${calculateAge(member.date_of_birth)})</span>
                                        </div>
                                    ` : ''}
                                    
                                    ${member.occupation ? `
                                        <div class="flex items-center">
                                            <i class="fas fa-briefcase w-5 mr-3 text-gray-400"></i>
                                            <span class="text-gray-700 dark:text-gray-300">${member.occupation}</span>
                                        </div>
                                    ` : ''}
                                    
                                    ${member.marital_status ? `
                                        <div class="flex items-center">
                                            <i class="fas fa-heart w-5 mr-3 text-gray-400"></i>
                                            <span class="text-gray-700 dark:text-gray-300">${member.marital_status}</span>
                                        </div>
                                    ` : ''}
                                    
                                    <div class="flex items-center">
                                        <i class="fas fa-calendar w-5 mr-3 text-gray-400"></i>
                                        <span class="text-gray-700 dark:text-gray-300">Member since ${formatDate(member.joined_date)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        ${member.achievements || member.hobbies ? `
                            <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                                ${member.achievements ? `
                                    <div class="mb-4">
                                        <h3 class="font-semibold text-gray-800 dark:text-white mb-2">Achievements</h3>
                                        <p class="text-gray-700 dark:text-gray-300 text-sm">${member.achievements}</p>
                                    </div>
                                ` : ''}
                                
                                ${member.hobbies ? `
                                    <div>
                                        <h3 class="font-semibold text-gray-800 dark:text-white mb-2">Hobbies & Interests</h3>
                                        <p class="text-gray-700 dark:text-gray-300 text-sm">${member.hobbies}</p>
                                    </div>
                                ` : ''}
                            </div>
                        ` : ''}
                    `;
                    
                    showModal('memberModal');
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error loading member profile:', error);
                showError('Failed to load member profile');
            }
        }

        function messageUser(userId) {
            // TODO: Implement messaging functionality
            console.log('Message user:', userId);
            showSuccess('Messaging feature coming soon!');
        }

        function callUser(phone) {
            if (phone) {
                window.open(`tel:${phone}`, '_self');
            } else {
                showError('Phone number not available');
            }
        }

        function editMember(memberId) {
            // TODO: Implement edit member functionality
            console.log('Edit member:', memberId);
            showSuccess('Edit member feature coming soon!');
        }

        function copyFamilyCode() {
            const code = document.getElementById('familyCode').textContent;
            navigator.clipboard.writeText(code).then(() => {
                showSuccess('Family code copied to clipboard!');
            }).catch(() => {
                showError('Failed to copy family code');
            });
        }

        // Utility functions
        function getRoleColor(role) {
            const colors = {
                'admin': 'red',
                'manager': 'orange',
                'member': 'blue',
                'viewer': 'gray'
            };
            return colors[role] || 'gray';
        }

        function canEditMember(member) {
            const userRole = '<?php echo $_SESSION['user_role']; ?>';
            const userId = <?php echo $_SESSION['user_id']; ?>;
            
            return userRole === 'admin' || (userRole === 'manager' && member.role !== 'admin') || member.id === userId;
        }

        function isRecentlyActive(lastLogin) {
            const fiveMinutesAgo = new Date(Date.now() - 5 * 60 * 1000);
            return new Date(lastLogin) > fiveMinutesAgo;
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }

        function timeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);
            
            if (diffMins < 1) return 'just now';
            if (diffMins < 60) return `${diffMins} min ago`;
            if (diffHours < 24) return `${diffHours} hr ago`;
            if (diffDays < 7) return `${diffDays} days ago`;
            return formatDate(dateString);
        }

        function calculateAge(birthDate) {
            const today = new Date();
            const birth = new Date(birthDate);
            let age = today.getFullYear() - birth.getFullYear();
            const monthDiff = today.getMonth() - birth.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
                age--;
            }
            
            return age;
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
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 5000);
        }

        function showSuccess(message) {
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 5000);
        }

        // Form handlers
        async function handleInviteMember(e) {
            e.preventDefault();
            
            try {
                const formData = new FormData(e.target);
                const data = {};
                for (let [key, value] of formData.entries()) {
                    data[key] = value;
                }
                
                const response = await fetch('/api/members/invite', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showSuccess('Invitation sent successfully!');
                    hideModal('inviteModal');
                    e.target.reset();
                } else {
                    showError(result.message);
                }
            } catch (error) {
                console.error('Error sending invitation:', error);
                showError('Failed to send invitation');
            }
        }
    </script>
</body>
</html>