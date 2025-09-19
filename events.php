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
    <title>Events - <?php echo htmlspecialchars($family['family_name']); ?></title>
    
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
        .event-card { transition: all 0.3s ease; }
        .event-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); }
        .calendar-day { aspect-ratio: 1; }
        .filter-tab.active { background: var(--primary-color); color: white; }
        .rsvp-button { transition: all 0.2s ease; }
        .rsvp-button:hover { transform: scale(1.05); }
        .event-type-badge { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); }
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
                        <i class="fas fa-calendar-alt mr-3 text-blue-600"></i>Family Events
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">Plan and organize memorable family gatherings</p>
                </div>
                
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <button onclick="showModal('eventModal')" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center">
                        <i class="fas fa-plus mr-2"></i>New Event
                    </button>
                    <button onclick="toggleView('calendar')" id="calendarViewBtn" class="border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-6 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 flex items-center">
                        <i class="fas fa-calendar mr-2"></i>Calendar
                    </button>
                </div>
            </div>

            <!-- View Toggle -->
            <div class="flex items-center justify-between mb-8">
                <div class="flex space-x-2">
                    <button onclick="toggleView('list')" id="listViewBtn" class="filter-tab active px-4 py-2 rounded-lg text-sm font-medium">
                        <i class="fas fa-list mr-2"></i>List View
                    </button>
                    <button onclick="toggleView('calendar')" id="calendarViewBtn2" class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <i class="fas fa-calendar mr-2"></i>Calendar View
                    </button>
                    <button onclick="toggleView('timeline')" id="timelineViewBtn" class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <i class="fas fa-clock mr-2"></i>Timeline
                    </button>
                </div>
                
                <div class="flex items-center space-x-3">
                    <select id="statusFilter" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                        <option value="all">All Events</option>
                        <option value="upcoming">Upcoming</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                    
                    <select id="typeFilter" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                        <option value="all">All Types</option>
                        <option value="gathering">Family Gathering</option>
                        <option value="birthday">Birthday</option>
                        <option value="anniversary">Anniversary</option>
                        <option value="wedding">Wedding</option>
                        <option value="graduation">Graduation</option>
                        <option value="memorial">Memorial</option>
                        <option value="holiday">Holiday</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>

            <!-- Events Container -->
            <div id="eventsContainer">
                <!-- List View -->
                <div id="listView" class="space-y-6">
                    <!-- Events will be loaded here -->
                </div>

                <!-- Calendar View -->
                <div id="calendarView" class="hidden">
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <!-- Calendar Header -->
                        <div class="flex items-center justify-between p-6 border-b border-gray-200 dark:border-gray-700">
                            <h2 class="text-xl font-semibold text-gray-800 dark:text-white" id="calendarMonthYear"></h2>
                            <div class="flex space-x-2">
                                <button onclick="changeMonth(-1)" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                                    <i class="fas fa-chevron-left text-gray-600 dark:text-gray-400"></i>
                                </button>
                                <button onclick="goToToday()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
                                    Today
                                </button>
                                <button onclick="changeMonth(1)" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                                    <i class="fas fa-chevron-right text-gray-600 dark:text-gray-400"></i>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Calendar Grid -->
                        <div class="calendar-grid border-b border-gray-200 dark:border-gray-700">
                            <!-- Days of week -->
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">Sun</div>
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">Mon</div>
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">Tue</div>
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">Wed</div>
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">Thu</div>
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">Fri</div>
                            <div class="p-3 text-center font-medium text-gray-500 dark:text-gray-400">Sat</div>
                        </div>
                        
                        <!-- Calendar Days -->
                        <div id="calendarDays" class="calendar-grid">
                            <!-- Calendar days will be generated here -->
                        </div>
                    </div>
                </div>

                <!-- Timeline View -->
                <div id="timelineView" class="hidden">
                    <div class="relative">
                        <!-- Timeline will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Loading State -->
            <div id="loadingState" class="text-center py-12">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                <p class="text-gray-600 dark:text-gray-400">Loading events...</p>
            </div>

            <!-- Empty State -->
            <div id="emptyState" class="text-center py-12 hidden">
                <i class="fas fa-calendar-plus text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">No Events Planned</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6">Start planning your first family event to bring everyone together</p>
                <button onclick="showModal('eventModal')" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-plus mr-2"></i>Plan First Event
                </button>
            </div>
        </div>
    </main>

    <!-- Create Event Modal -->
    <div id="eventModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Plan New Event</h3>
                <button onclick="hideModal('eventModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="eventForm" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Event Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="event_name" required maxlength="200"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Annual Family Reunion">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Event Type <span class="text-red-500">*</span>
                        </label>
                        <select name="event_type" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                            <option value="">Select Type</option>
                            <option value="gathering">Family Gathering</option>
                            <option value="birthday">Birthday</option>
                            <option value="anniversary">Anniversary</option>
                            <option value="wedding">Wedding</option>
                            <option value="graduation">Graduation</option>
                            <option value="memorial">Memorial</option>
                            <option value="holiday">Holiday</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Event Date <span class="text-red-500">*</span>
                        </label>
                        <input type="datetime-local" name="event_date" required
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               min="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            End Date/Time (Optional)
                        </label>
                        <input type="datetime-local" name="end_date"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Location
                        </label>
                        <input type="text" name="location" maxlength="200"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Community Center">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Max Attendees (Optional)
                        </label>
                        <input type="number" name="max_attendees" min="1"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="Leave empty for unlimited">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Full Address
                    </label>
                    <textarea name="address" rows="2" maxlength="500"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Complete address with directions if needed"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Event Description
                    </label>
                    <textarea name="description" rows="4" maxlength="1000"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe the event, activities, what to bring, dress code, etc."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Event Image
                    </label>
                    <input type="file" name="image" accept="image/*"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Budget (KSh)
                        </label>
                        <input type="number" name="budget" min="0" step="0.01"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="0">
                    </div>

                    <div class="flex items-center space-x-4 pt-8">
                        <label class="flex items-center">
                            <input type="checkbox" name="requires_rsvp" checked class="w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Require RSVP</span>
                        </label>
                        
                        <label class="flex items-center">
                            <input type="checkbox" name="is_public" checked class="w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Public Event</span>
                        </label>
                    </div>
                </div>

                <div class="flex space-x-3 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="hideModal('eventModal')" 
                            class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-calendar-plus mr-2"></i>Create Event
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- RSVP Modal -->
    <div id="rsvpModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">RSVP to Event</h3>
                <button onclick="hideModal('rsvpModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div id="eventDetailsRsvp" class="mb-6">
                <!-- Event details will be loaded here -->
            </div>
            
            <form id="rsvpForm" class="space-y-4">
                <input type="hidden" id="eventId" name="event_id">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                        Your Response <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center justify-center p-4 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                            <input type="radio" name="rsvp_status" value="attending" required class="sr-only">
                            <div class="text-center">
                                <i class="fas fa-check-circle text-green-600 text-2xl mb-2"></i>
                                <span class="text-sm font-medium">Attending</span>
                            </div>
                        </label>
                        
                        <label class="flex items-center justify-center p-4 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                            <input type="radio" name="rsvp_status" value="not_attending" required class="sr-only">
                            <div class="text-center">
                                <i class="fas fa-times-circle text-red-600 text-2xl mb-2"></i>
                                <span class="text-sm font-medium">Can't Attend</span>
                            </div>
                        </label>
                        
                        <label class="flex items-center justify-center p-4 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                            <input type="radio" name="rsvp_status" value="maybe" required class="sr-only">
                            <div class="text-center">
                                <i class="fas fa-question-circle text-yellow-600 text-2xl mb-2"></i>
                                <span class="text-sm font-medium">Maybe</span>
                            </div>
                        </label>
                        
                        <label class="flex items-center justify-center p-4 border border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                            <input type="radio" name="rsvp_status" value="pending" required class="sr-only">
                            <div class="text-center">
                                <i class="fas fa-clock text-blue-600 text-2xl mb-2"></i>
                                <span class="text-sm font-medium">Thinking</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Number of Guests
                    </label>
                    <input type="number" name="guests_count" min="0" max="10" value="0"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Dietary Requirements
                    </label>
                    <textarea name="dietary_requirements" rows="2"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Any dietary restrictions or preferences?"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Additional Notes
                    </label>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Any questions or comments about the event?"></textarea>
                </div>

                <div class="flex space-x-3 pt-4">
                    <button type="button" onclick="hideModal('rsvpModal')" 
                            class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-check mr-2"></i>Submit RSVP
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Global variables
        let currentView = 'list';
        let currentDate = new Date();
        let events = [];
        let filteredEvents = [];

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadEvents();
            initializeEventListeners();
            initializeCalendar();
        });

        function initializeEventListeners() {
            // Filter selectors
            document.getElementById('statusFilter').addEventListener('change', filterEvents);
            document.getElementById('typeFilter').addEventListener('change', filterEvents);
            
            // Forms
            document.getElementById('eventForm').addEventListener('submit', handleCreateEvent);
            document.getElementById('rsvpForm').addEventListener('submit', handleRSVP);
            
            // RSVP radio buttons
            document.querySelectorAll('input[name="rsvp_status"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    // Style the selected option
                    document.querySelectorAll('input[name="rsvp_status"]').forEach(r => {
                        r.closest('label').classList.remove('border-blue-500', 'bg-blue-50', 'dark:bg-blue-900');
                    });
                    this.closest('label').classList.add('border-blue-500', 'bg-blue-50', 'dark:bg-blue-900');
                });
            });
        }

        async function loadEvents() {
            try {
                showLoading();
                
                const response = await fetch('/api/events');
                const data = await response.json();
                
                if (data.success) {
                    events = data.events;
                    filterEvents();
                } else {
                    throw new Error(data.message);
                }
                
            } catch (error) {
                console.error('Error loading events:', error);
                showError('Failed to load events');
            } finally {
                hideLoading();
            }
        }

        function filterEvents() {
            const statusFilter = document.getElementById('statusFilter').value;
            const typeFilter = document.getElementById('typeFilter').value;
            
            filteredEvents = events.filter(event => {
                const matchesStatus = statusFilter === 'all' || getEventStatus(event) === statusFilter;
                const matchesType = typeFilter === 'all' || event.event_type === typeFilter;
                return matchesStatus && matchesType;
            });
            
            renderCurrentView();
        }

        function getEventStatus(event) {
            const now = new Date();
            const eventDate = new Date(event.event_date);
            const endDate = event.end_date ? new Date(event.end_date) : eventDate;
            
            if (now < eventDate) return 'upcoming';
            if (now >= eventDate && now <= endDate) return 'ongoing';
            return 'completed';
        }

        function renderCurrentView() {
            hideAllViews();
            
            if (filteredEvents.length === 0) {
                document.getElementById('emptyState').classList.remove('hidden');
                return;
            }
            
            switch (currentView) {
                case 'list':
                    renderListView();
                    break;
                case 'calendar':
                    renderCalendarView();
                    break;
                case 'timeline':
                    renderTimelineView();
                    break;
            }
        }

        function hideAllViews() {
            document.getElementById('listView').classList.add('hidden');
            document.getElementById('calendarView').classList.add('hidden');
            document.getElementById('timelineView').classList.add('hidden');
            document.getElementById('emptyState').classList.add('hidden');
        }

        function renderListView() {
            document.getElementById('listView').classList.remove('hidden');
            
            const container = document.getElementById('listView');
            container.innerHTML = filteredEvents.map(event => renderEventCard(event)).join('');
        }

        function renderEventCard(event) {
            const status = getEventStatus(event);
            const statusColor = getStatusColor(status);
            const typeIcon = getEventTypeIcon(event.event_type);
            const eventDate = new Date(event.event_date);
            
            return `
                <div class="event-card bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex-1">
                            <div class="flex items-center mb-2">
                                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mr-3">${event.event_name}</h3>
                                <span class="px-3 py-1 bg-${statusColor}-100 dark:bg-${statusColor}-900 text-${statusColor}-600 text-sm rounded-full">
                                    ${status}
                                </span>
                            </div>
                            
                            <div class="flex items-center text-gray-600 dark:text-gray-400 mb-3">
                                <i class="${typeIcon} mr-2"></i>
                                <span class="mr-4">${event.event_type}</span>
                                <i class="fas fa-calendar mr-2"></i>
                                <span class="mr-4">${formatEventDate(event.event_date, event.end_date)}</span>
                                ${event.location ? `
                                    <i class="fas fa-map-marker-alt mr-2"></i>
                                    <span>${event.location}</span>
                                ` : ''}
                            </div>
                            
                            ${event.description ? `
                                <p class="text-gray-600 dark:text-gray-400 mb-4">${event.description.substring(0, 200)}${event.description.length > 200 ? '...' : ''}</p>
                            ` : ''}
                            
                            <div class="flex items-center text-sm text-gray-500 dark:text-gray-400">
                                <span class="mr-4">
                                    <i class="fas fa-user mr-1"></i>
                                    Organized by ${event.organizer_first_name} ${event.organizer_last_name}
                                </span>
                                <span class="mr-4">
                                    <i class="fas fa-users mr-1"></i>
                                    ${event.attendees_count || 0} attending
                                </span>
                                ${event.max_attendees ? `
                                    <span>
                                        <i class="fas fa-users-cog mr-1"></i>
                                        Max: ${event.max_attendees}
                                    </span>
                                ` : ''}
                            </div>
                        </div>
                        
                        ${event.image ? `
                            <div class="ml-6 w-24 h-24 bg-gray-200 dark:bg-gray-700 rounded-lg overflow-hidden flex-shrink-0">
                                <img src="/uploads/events/${event.image}" alt="${event.event_name}" class="w-full h-full object-cover">
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="flex space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        ${status !== 'completed' ? `
                            <button onclick="rsvpToEvent(${event.id})" class="rsvp-button bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200 text-sm font-medium">
                                <i class="fas fa-check mr-2"></i>RSVP
                            </button>
                        ` : ''}
                        
                        <button onclick="viewEvent(${event.id})" class="border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 text-sm">
                            <i class="fas fa-eye mr-2"></i>View Details
                        </button>
                        
                        ${canEditEvent(event) ? `
                            <button onclick="editEvent(${event.id})" class="border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 text-sm">
                                <i class="fas fa-edit mr-2"></i>Edit
                            </button>
                        ` : ''}
                        
                        <button onclick="shareEvent(${event.id})" class="border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 px-4 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 text-sm">
                            <i class="fas fa-share mr-2"></i>Share
                        </button>
                    </div>
                </div>
            `;
        }

        // Calendar functions
        function initializeCalendar() {
            updateCalendarDisplay();
            renderCalendarDays();
        }

        function updateCalendarDisplay() {
            const monthNames = ["January", "February", "March", "April", "May", "June",
                "July", "August", "September", "October", "November", "December"];
            
            document.getElementById('calendarMonthYear').textContent = 
                `${monthNames[currentDate.getMonth()]} ${currentDate.getFullYear()}`;
        }

        function renderCalendarDays() {
            const container = document.getElementById('calendarDays');
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            
            let html = '';
            
            // Empty cells for days before month starts
            for (let i = 0; i < firstDay; i++) {
                html += '<div class="calendar-day p-2 border-r border-b border-gray-200 dark:border-gray-700"></div>';
            }
            
            // Days of the month
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(year, month, day);
                const isToday = isDateToday(date);
                const dayEvents = getEventsForDate(date);
                
                html += `
                    <div class="calendar-day p-2 border-r border-b border-gray-200 dark:border-gray-700 ${isToday ? 'bg-blue-50 dark:bg-blue-900' : 'hover:bg-gray-50 dark:hover:bg-gray-700'} cursor-pointer" onclick="selectDate('${date.toISOString()}')">
                        <div class="text-center">
                            <span class="text-sm ${isToday ? 'font-bold text-blue-600' : 'text-gray-700 dark:text-gray-300'}">${day}</span>
                            ${dayEvents.length > 0 ? `
                                <div class="mt-1 space-y-1">
                                    ${dayEvents.slice(0, 2).map(event => `
                                        <div class="text-xs bg-blue-100 dark:bg-blue-800 text-blue-700 dark:text-blue-300 px-1 py-0.5 rounded truncate">
                                            ${event.event_name}
                                        </div>
                                    `).join('')}
                                    ${dayEvents.length > 2 ? `
                                        <div class="text-xs text-gray-500">+${dayEvents.length - 2} more</div>
                                    ` : ''}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `;
            }
            
            container.innerHTML = html;
        }

        function renderCalendarView() {
            document.getElementById('calendarView').classList.remove('hidden');
            renderCalendarDays();
        }

        function renderTimelineView() {
            document.getElementById('timelineView').classList.remove('hidden');
            
            const container = document.getElementById('timelineView');
            const sortedEvents = [...filteredEvents].sort((a, b) => new Date(a.event_date) - new Date(b.event_date));
            
            container.innerHTML = `
                <div class="relative">
                    <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-300 dark:bg-gray-600"></div>
                    ${sortedEvents.map((event, index) => renderTimelineEvent(event, index)).join('')}
                </div>
            `;
        }

        function renderTimelineEvent(event, index) {
            const status = getEventStatus(event);
            const statusColor = getStatusColor(status);
            
            return `
                <div class="relative flex items-start mb-8">
                    <div class="absolute left-4 w-3 h-3 bg-${statusColor}-500 rounded-full transform -translate-x-1/2 mt-2"></div>
                    <div class="ml-10 bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 w-full">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-semibold text-gray-800 dark:text-white">${event.event_name}</h3>
                            <span class="text-sm text-gray-500 dark:text-gray-400">${formatDate(event.event_date)}</span>
                        </div>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">${event.description || 'No description'}</p>
                        <div class="mt-2 flex space-x-2">
                            <button onclick="rsvpToEvent(${event.id})" class="text-blue-600 hover:text-blue-500 text-sm">RSVP</button>
                            <button onclick="viewEvent(${event.id})" class="text-gray-600 dark:text-gray-400 hover:text-gray-500 text-sm">View</button>
                        </div>
                    </div>
                </div>
            `;
        }

        // Utility functions
        function getStatusColor(status) {
            const colors = {
                'upcoming': 'blue',
                'ongoing': 'green',
                'completed': 'gray'
            };
            return colors[status] || 'gray';
        }

        function getEventTypeIcon(type) {
            const icons = {
                'gathering': 'fas fa-users',
                'birthday': 'fas fa-birthday-cake',
                'anniversary': 'fas fa-heart',
                'wedding': 'fas fa-ring',
                'graduation': 'fas fa-graduation-cap',
                'memorial': 'fas fa-candle-holder',
                'holiday': 'fas fa-gift',
                'other': 'fas fa-calendar'
            };
            return icons[type] || 'fas fa-calendar';
        }

        function canEditEvent(event) {
            return event.organizer_id == <?php echo $_SESSION['user_id']; ?> || 
                   ['admin', 'manager'].includes('<?php echo $_SESSION['user_role']; ?>');
        }

        function formatEventDate(startDate, endDate) {
            const start = new Date(startDate);
            const end = endDate ? new Date(endDate) : null;
            
            const formatOptions = {
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            };
            
            if (end && start.toDateString() === end.toDateString()) {
                return `${start.toLocaleDateString('en-US', formatOptions)} - ${end.toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}`;
            } else if (end) {
                return `${start.toLocaleDateString('en-US', formatOptions)} - ${end.toLocaleDateString('en-US', formatOptions)}`;
            } else {
                return start.toLocaleDateString('en-US', formatOptions);
            }
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit'
            });
        }

        function isDateToday(date) {
            const today = new Date();
            return date.toDateString() === today.toDateString();
        }

        function getEventsForDate(date) {
            return filteredEvents.filter(event => {
                const eventDate = new Date(event.event_date);
                return eventDate.toDateString() === date.toDateString();
            });
        }

        // View toggle functions
        function toggleView(view) {
            currentView = view;
            
            // Update button states
            document.querySelectorAll('.filter-tab').forEach(btn => {
                btn.classList.remove('active');
                btn.style.background = '';
                btn.style.color = '';
                btn.classList.add('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
            });
            
            const activeBtn = view === 'list' ? 'listViewBtn' : 
                             view === 'calendar' ? 'calendarViewBtn2' : 'timelineViewBtn';
            
            document.getElementById(activeBtn).classList.add('active');
            document.getElementById(activeBtn).classList.remove('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
            document.getElementById(activeBtn).style.background = 'var(--primary-color)';
            document.getElementById(activeBtn).style.color = 'white';
            
            renderCurrentView();
        }

        // Calendar navigation
        function changeMonth(direction) {
            currentDate.setMonth(currentDate.getMonth() + direction);
            updateCalendarDisplay();
            renderCalendarDays();
        }

        function goToToday() {
            currentDate = new Date();
            updateCalendarDisplay();
            renderCalendarDays();
        }

        function selectDate(dateString) {
            const date = new Date(dateString);
            const dayEvents = getEventsForDate(date);
            
            if (dayEvents.length > 0) {
                // Show events for this date
                alert(`Events on ${date.toLocaleDateString()}:\n` + 
                      dayEvents.map(e => `• ${e.event_name}`).join('\n'));
            }
        }

        // Event actions
        async function rsvpToEvent(eventId) {
            try {
                const response = await fetch(`/api/events/${eventId}`);
                const data = await response.json();
                
                if (data.success) {
                    const event = data.event;
                    
                    document.getElementById('eventId').value = eventId;
                    document.getElementById('eventDetailsRsvp').innerHTML = `
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 dark:text-white mb-2">${event.event_name}</h4>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                <p><i class="fas fa-calendar mr-2"></i>${formatEventDate(event.event_date, event.end_date)}</p>
                                ${event.location ? `<p><i class="fas fa-map-marker-alt mr-2"></i>${event.location}</p>` : ''}
                                <p><i class="fas fa-users mr-2"></i>${event.attendees_count || 0} attending</p>
                            </div>
                        </div>
                    `;
                    
                    showModal('rsvpModal');
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error loading event:', error);
                showError('Failed to load event details');
            }
        }

        function viewEvent(eventId) {
            window.location.href = `/events/${eventId}`;
        }

        function editEvent(eventId) {
            window.location.href = `/events/${eventId}/edit`;
        }

        function shareEvent(eventId) {
            if (navigator.share) {
                navigator.share({
                    title: 'Family Event',
                    text: 'Check out this family event!',
                    url: `${window.location.origin}/events/${eventId}`
                });
            } else {
                // Fallback to clipboard
                const url = `${window.location.origin}/events/${eventId}`;
                navigator.clipboard.writeText(url).then(() => {
                    showSuccess('Event link copied to clipboard!');
                });
            }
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
        async function handleCreateEvent(e) {
            e.preventDefault();
            
            try {
                document.getElementById('loadingOverlay').classList.remove('hidden');
                
                const formData = new FormData(e.target);
                
                const response = await fetch('/api/events', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('Event created successfully!');
                    hideModal('eventModal');
                    e.target.reset();
                    loadEvents();
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error creating event:', error);
                showError('Failed to create event');
            } finally {
                document.getElementById('loadingOverlay').classList.add('hidden');
            }
        }

        async function handleRSVP(e) {
            e.preventDefault();
            
            try {
                const formData = new FormData(e.target);
                const eventId = formData.get('event_id');
                
                const data = {};
                for (let [key, value] of formData.entries()) {
                    data[key] = value;
                }
                
                const response = await fetch(`/api/events/${eventId}/rsvp`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showSuccess('RSVP submitted successfully!');
                    hideModal('rsvpModal');
                    e.target.reset();
                    loadEvents();
                } else {
                    showError(result.message);
                }
            } catch (error) {
                console.error('Error submitting RSVP:', error);
                showError('Failed to submit RSVP');
            }
        }
    </script>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 flex items-center">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mr-3"></div>
            <span class="text-gray-700 dark:text-gray-300">Processing...</span>
        </div>
    </div>
</body>
</html>