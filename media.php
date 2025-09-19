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
    <title>Media Gallery - <?php echo htmlspecialchars($family['family_name']); ?></title>
    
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
        .media-item { transition: all 0.3s ease; }
        .media-item:hover { transform: scale(1.02); }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem; }
        .masonry-grid { columns: 4; column-gap: 1rem; }
        @media (max-width: 768px) { .masonry-grid { columns: 2; } }
        @media (max-width: 480px) { .masonry-grid { columns: 1; } }
        .filter-tab.active { background: var(--primary-color); color: white; }
        .upload-area { transition: all 0.3s ease; }
        .upload-area.dragover { border-color: var(--primary-color); background: rgba(var(--primary-rgb), 0.1); }
        .lightbox { backdrop-filter: blur(10px); }
        .video-player { aspect-ratio: 16/9; }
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
                        <i class="fas fa-images mr-3 text-blue-600"></i>Family Media Gallery
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">Share and preserve precious family memories</p>
                </div>
                
                <div class="mt-4 md:mt-0 flex space-x-3">
                    <button onclick="showModal('uploadModal')" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center">
                        <i class="fas fa-upload mr-2"></i>Upload Media
                    </button>
                    <button onclick="showModal('albumModal')" class="border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 px-6 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200 flex items-center">
                        <i class="fas fa-folder-plus mr-2"></i>New Album
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-images text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Photos</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalPhotos">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-video text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Videos</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalVideos">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-folder text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Albums</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalAlbums">0</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-heart text-orange-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Likes</p>
                            <p class="text-2xl font-bold text-gray-800 dark:text-white" id="totalLikes">0</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters and View Options -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700 mb-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <!-- Filter Tabs -->
                    <div class="flex flex-wrap gap-2">
                        <button class="filter-tab active px-4 py-2 rounded-lg text-sm font-medium transition duration-200" data-type="all">
                            All Media
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-type="image">
                            Photos
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-type="video">
                            Videos
                        </button>
                        <button class="filter-tab px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition duration-200" data-type="albums">
                            Albums
                        </button>
                    </div>
                    
                    <!-- View and Sort Options -->
                    <div class="flex items-center gap-3">
                        <select id="sortBy" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                            <option value="newest">Newest First</option>
                            <option value="oldest">Oldest First</option>
                            <option value="most_liked">Most Liked</option>
                            <option value="most_viewed">Most Viewed</option>
                        </select>
                        
                        <select id="albumFilter" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm dark:bg-gray-700 dark:text-white">
                            <option value="all">All Albums</option>
                            <!-- Albums will be loaded dynamically -->
                        </select>
                        
                        <div class="flex items-center space-x-2">
                            <button onclick="toggleView('grid')" id="gridViewBtn" class="p-2 text-blue-600">
                                <i class="fas fa-th"></i>
                            </button>
                            <button onclick="toggleView('masonry')" id="masonryViewBtn" class="p-2 text-gray-600 dark:text-gray-400 hover:text-blue-600 transition duration-200">
                                <i class="fas fa-columns"></i>
                            </button>
                            <button onclick="toggleView('list')" id="listViewBtn" class="p-2 text-gray-600 dark:text-gray-400 hover:text-blue-600 transition duration-200">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Media Container -->
            <div id="mediaContainer">
                <!-- Grid View -->
                <div id="gridView" class="gallery-grid">
                    <!-- Media items will be loaded here -->
                </div>

                <!-- Masonry View -->
                <div id="masonryView" class="masonry-grid hidden">
                    <!-- Media items will be loaded here -->
                </div>

                <!-- List View -->
                <div id="listView" class="space-y-4 hidden">
                    <!-- Media items will be loaded here -->
                </div>

                <!-- Albums View -->
                <div id="albumsView" class="hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Albums will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Loading State -->
            <div id="loadingState" class="text-center py-12">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                <p class="text-gray-600 dark:text-gray-400">Loading media...</p>
            </div>

            <!-- Empty State -->
            <div id="emptyState" class="text-center py-12 hidden">
                <i class="fas fa-camera text-6xl text-gray-300 dark:text-gray-600 mb-6"></i>
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">No Media Yet</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6">Start building your family's digital memory collection</p>
                <button onclick="showModal('uploadModal')" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-upload mr-2"></i>Upload First Photo
                </button>
            </div>
        </div>
    </main>

    <!-- Upload Modal -->
    <div id="uploadModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Upload Media</h3>
                <button onclick="hideModal('uploadModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="uploadForm" class="space-y-6">
                <!-- Drag and Drop Area -->
                <div id="dropArea" class="upload-area border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-8 text-center cursor-pointer hover:border-blue-500 transition duration-200">
                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                    <p class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Drop files here or click to browse</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Support for images, videos up to 10MB each</p>
                    <input type="file" id="fileInput" multiple accept="image/*,video/*" class="hidden">
                </div>

                <!-- File Preview -->
                <div id="filePreview" class="hidden">
                    <h4 class="font-medium text-gray-800 dark:text-white mb-3">Selected Files</h4>
                    <div id="previewContainer" class="grid grid-cols-2 md:grid-cols-3 gap-4 max-h-60 overflow-y-auto">
                        <!-- File previews will be shown here -->
                    </div>
                </div>

                <!-- Upload Details -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Album (Optional)
                        </label>
                        <select name="album_id" id="albumSelect" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                            <option value="">No Album</option>
                            <!-- Albums will be loaded here -->
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Title (Optional)
                        </label>
                        <input type="text" name="title" maxlength="200"
                               class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="Give your upload a title">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Description
                        </label>
                        <textarea name="description" rows="3" maxlength="1000"
                                  class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                                  placeholder="Describe your photos/videos..."></textarea>
                    </div>

                    <div class="flex items-center space-x-4">
                        <label class="flex items-center">
                            <input type="checkbox" name="is_public" checked class="w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Visible to all family members</span>
                        </label>
                        
                        <label class="flex items-center">
                            <input type="checkbox" name="is_featured" class="w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Feature this media</span>
                        </label>
                    </div>
                </div>

                <!-- Upload Progress -->
                <div id="uploadProgress" class="hidden">
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                        <div id="progressBar" class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                    </div>
                    <p id="progressText" class="text-sm text-gray-600 dark:text-gray-400 mt-2">Uploading... 0%</p>
                </div>

                <div class="flex space-x-3 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" onclick="hideModal('uploadModal')" 
                            class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" id="uploadBtn"
                            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-upload mr-2"></i>Upload Media
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Album Modal -->
    <div id="albumModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white">Create New Album</h3>
                <button onclick="hideModal('albumModal')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form id="albumForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Album Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="album_name" required maxlength="100"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                           placeholder="e.g., Summer Vacation 2024">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Description
                    </label>
                    <textarea name="description" rows="3" maxlength="500"
                              class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe what this album is about..."></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Cover Image (Optional)
                    </label>
                    <input type="file" name="cover_image" accept="image/*"
                           class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="is_public" checked class="w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Visible to all family members</span>
                </div>

                <div class="flex space-x-3 pt-4">
                    <button type="button" onclick="hideModal('albumModal')" 
                            class="flex-1 px-6 py-3 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-200">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition duration-200">
                        <i class="fas fa-folder-plus mr-2"></i>Create Album
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lightbox Modal -->
    <div id="lightboxModal" class="fixed inset-0 bg-black bg-opacity-90 flex items-center justify-center z-50 hidden lightbox">
        <div class="relative w-full h-full flex items-center justify-center p-4">
            <!-- Close Button -->
            <button onclick="closeLightbox()" class="absolute top-4 right-4 text-white hover:text-gray-300 z-10">
                <i class="fas fa-times text-2xl"></i>
            </button>
            
            <!-- Navigation Arrows -->
            <button onclick="previousMedia()" class="absolute left-4 top-1/2 transform -translate-y-1/2 text-white hover:text-gray-300 z-10">
                <i class="fas fa-chevron-left text-3xl"></i>
            </button>
            <button onclick="nextMedia()" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-white hover:text-gray-300 z-10">
                <i class="fas fa-chevron-right text-3xl"></i>
            </button>
            
            <!-- Media Content -->
            <div id="lightboxContent" class="max-w-full max-h-full">
                <!-- Media will be displayed here -->
            </div>
            
            <!-- Media Info -->
            <div id="mediaInfo" class="absolute bottom-4 left-4 right-4 bg-black bg-opacity-70 text-white p-4 rounded-lg">
                <!-- Media information will be displayed here -->
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let currentView = 'grid';
        let currentFilter = 'all';
        let mediaItems = [];
        let albums = [];
        let selectedFiles = [];
        let lightboxIndex = 0;

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadMedia();
            loadAlbums();
            initializeEventListeners();
            setupDragAndDrop();
        });

        function initializeEventListeners() {
            // Filter tabs
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    setActiveFilter(this.dataset.type);
                });
            });

            // Sort and filter changes
            document.getElementById('sortBy').addEventListener('change', filterAndSortMedia);
            document.getElementById('albumFilter').addEventListener('change', filterAndSortMedia);

            // Forms
            document.getElementById('uploadForm').addEventListener('submit', handleUpload);
            document.getElementById('albumForm').addEventListener('submit', handleCreateAlbum);
            
            // File input
            document.getElementById('fileInput').addEventListener('change', handleFileSelect);
            document.getElementById('dropArea').addEventListener('click', () => {
                document.getElementById('fileInput').click();
            });

            // Keyboard navigation for lightbox
            document.addEventListener('keydown', function(e) {
                if (document.getElementById('lightboxModal').classList.contains('hidden')) return;
                
                if (e.key === 'Escape') closeLightbox();
                if (e.key === 'ArrowLeft') previousMedia();
                if (e.key === 'ArrowRight') nextMedia();
            });
        }

        function setupDragAndDrop() {
            const dropArea = document.getElementById('dropArea');
            
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
            });
            
            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.add('dragover'), false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.remove('dragover'), false);
            });
            
            dropArea.addEventListener('drop', handleDrop, false);
        }

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFiles(files);
        }

        function handleFileSelect(e) {
            handleFiles(e.target.files);
        }

        function handleFiles(files) {
            selectedFiles = Array.from(files);
            showFilePreview();
        }

        function showFilePreview() {
            const previewContainer = document.getElementById('previewContainer');
            const filePreview = document.getElementById('filePreview');
            
            if (selectedFiles.length === 0) {
                filePreview.classList.add('hidden');
                return;
            }
            
            filePreview.classList.remove('hidden');
            previewContainer.innerHTML = '';
            
            selectedFiles.forEach((file, index) => {
                const preview = document.createElement('div');
                preview.className = 'relative bg-gray-100 dark:bg-gray-700 rounded-lg p-2';
                
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.className = 'w-full h-20 object-cover rounded';
                    preview.appendChild(img);
                } else if (file.type.startsWith('video/')) {
                    const video = document.createElement('video');
                    video.src = URL.createObjectURL(file);
                    video.className = 'w-full h-20 object-cover rounded';
                    preview.appendChild(video);
                }
                
                const removeBtn = document.createElement('button');
                removeBtn.className = 'absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs hover:bg-red-600';
                removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                removeBtn.onclick = () => removeFile(index);
                
                const fileName = document.createElement('p');
                fileName.className = 'text-xs text-gray-600 dark:text-gray-400 mt-1 truncate';
                fileName.textContent = file.name;
                
                preview.appendChild(removeBtn);
                preview.appendChild(fileName);
                previewContainer.appendChild(preview);
            });
        }

        function removeFile(index) {
            selectedFiles.splice(index, 1);
            showFilePreview();
        }

        async function loadMedia() {
            try {
                showLoading();
                
                const response = await fetch('/api/media');
                const data = await response.json();
                
                if (data.success) {
                    mediaItems = data.media;
                    updateStatistics();
                    filterAndSortMedia();
                } else {
                    throw new Error(data.message);
                }
                
            } catch (error) {
                console.error('Error loading media:', error);
                showError('Failed to load media');
            } finally {
                hideLoading();
            }
        }

        async function loadAlbums() {
            try {
                const response = await fetch('/api/media/albums');
                const data = await response.json();
                
                if (data.success) {
                    albums = data.albums;
                    updateAlbumSelectors();
                }
                
            } catch (error) {
                console.error('Error loading albums:', error);
            }
        }

        function updateStatistics() {
            const photos = mediaItems.filter(item => item.file_type === 'image').length;
            const videos = mediaItems.filter(item => item.file_type === 'video').length;
            const totalLikes = mediaItems.reduce((sum, item) => sum + (item.likes_count || 0), 0);
            
            document.getElementById('totalPhotos').textContent = photos;
            document.getElementById('totalVideos').textContent = videos;
            document.getElementById('totalAlbums').textContent = albums.length;
            document.getElementById('totalLikes').textContent = totalLikes;
        }

        function updateAlbumSelectors() {
            const selectors = ['albumSelect', 'albumFilter'];
            
            selectors.forEach(selectorId => {
                const selector = document.getElementById(selectorId);
                const currentValue = selector.value;
                
                // Clear existing options (except the first one)
                while (selector.children.length > 1) {
                    selector.removeChild(selector.lastChild);
                }
                
                albums.forEach(album => {
                    const option = document.createElement('option');
                    option.value = album.id;
                    option.textContent = album.album_name;
                    selector.appendChild(option);
                });
                
                selector.value = currentValue;
            });
        }

        function setActiveFilter(type) {
            currentFilter = type;
            
            // Update tab styles
            document.querySelectorAll('.filter-tab').forEach(tab => {
                tab.classList.remove('active');
                tab.style.background = '';
                tab.style.color = '';
                tab.classList.add('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
            });
            
            const activeTab = document.querySelector(`[data-type="${type}"]`);
            activeTab.classList.add('active');
            activeTab.classList.remove('bg-gray-100', 'dark:bg-gray-700', 'text-gray-700', 'dark:text-gray-300');
            activeTab.style.background = 'var(--primary-color)';
            activeTab.style.color = 'white';
            
            filterAndSortMedia();
        }

        function filterAndSortMedia() {
            hideAllViews();
            
            if (currentFilter === 'albums') {
                renderAlbumsView();
                return;
            }
            
            let filtered = mediaItems;
            
            // Filter by type
            if (currentFilter !== 'all') {
                filtered = filtered.filter(item => item.file_type === currentFilter);
            }
            
            // Filter by album
            const albumFilter = document.getElementById('albumFilter').value;
            if (albumFilter !== 'all') {
                filtered = filtered.filter(item => item.album_id == albumFilter);
            }
            
            // Sort
            const sortBy = document.getElementById('sortBy').value;
            filtered.sort((a, b) => {
                switch (sortBy) {
                    case 'newest':
                        return new Date(b.upload_date) - new Date(a.upload_date);
                    case 'oldest':
                        return new Date(a.upload_date) - new Date(b.upload_date);
                    case 'most_liked':
                        return (b.likes_count || 0) - (a.likes_count || 0);
                    case 'most_viewed':
                        return (b.views_count || 0) - (a.views_count || 0);
                    default:
                        return 0;
                }
            });
            
            if (filtered.length === 0) {
                document.getElementById('emptyState').classList.remove('hidden');
                return;
            }
            
            renderMediaView(filtered);
        }

        function hideAllViews() {
            document.getElementById('gridView').classList.add('hidden');
            document.getElementById('masonryView').classList.add('hidden');
            document.getElementById('listView').classList.add('hidden');
            document.getElementById('albumsView').classList.add('hidden');
            document.getElementById('emptyState').classList.add('hidden');
        }

        function renderMediaView(items) {
            switch (currentView) {
                case 'grid':
                    renderGridView(items);
                    break;
                case 'masonry':
                    renderMasonryView(items);
                    break;
                case 'list':
                    renderListView(items);
                    break;
            }
        }

        function renderGridView(items) {
            const container = document.getElementById('gridView');
            container.classList.remove('hidden');
            container.innerHTML = items.map((item, index) => renderMediaCard(item, index)).join('');
        }

        function renderMasonryView(items) {
            const container = document.getElementById('masonryView');
            container.classList.remove('hidden');
            container.innerHTML = items.map((item, index) => renderMediaCard(item, index, true)).join('');
        }

        function renderListView(items) {
            const container = document.getElementById('listView');
            container.classList.remove('hidden');
            container.innerHTML = items.map((item, index) => renderMediaListItem(item, index)).join('');
        }

        function renderAlbumsView() {
            const container = document.getElementById('albumsView');
            container.classList.remove('hidden');
            container.innerHTML = albums.map(album => renderAlbumCard(album)).join('');
        }

        function renderMediaCard(item, index, isMasonry = false) {
            const isVideo = item.file_type === 'video';
            const cardClass = isMasonry ? 'break-inside-avoid mb-4' : '';
            
            return `
                <div class="media-item ${cardClass} bg-white dark:bg-gray-800 rounded-lg overflow-hidden shadow-lg cursor-pointer" onclick="openLightbox(${index})">
                    <div class="relative">
                        ${isVideo ? `
                            <video class="w-full h-48 object-cover" preload="metadata">
                                <source src="/uploads/media/${item.file_name}" type="${item.mime_type}">
                            </video>
                            <div class="absolute inset-0 flex items-center justify-center bg-black bg-opacity-30">
                                <i class="fas fa-play text-white text-3xl"></i>
                            </div>
                        ` : `
                            <img src="/uploads/media/${item.file_name}" alt="${item.title || 'Family photo'}" class="w-full h-48 object-cover">
                        `}
                        
                        <div class="absolute top-2 right-2 flex space-x-1">
                            ${item.is_featured ? '<span class="bg-yellow-500 text-white px-2 py-1 rounded text-xs"><i class="fas fa-star"></i></span>' : ''}
                            <span class="bg-black bg-opacity-50 text-white px-2 py-1 rounded text-xs">
                                <i class="fas fa-${isVideo ? 'video' : 'image'} mr-1"></i>
                            </span>
                        </div>
                        
                        <div class="absolute bottom-2 left-2 right-2 flex justify-between items-center">
                            <div class="flex space-x-2">
                                <button onclick="event.stopPropagation(); likeMedia(${item.id})" class="bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-70 transition duration-200">
                                    <i class="fas fa-heart ${item.user_liked ? 'text-red-500' : ''}"></i>
                                </button>
                                <button onclick="event.stopPropagation(); shareMedia(${item.id})" class="bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-70 transition duration-200">
                                    <i class="fas fa-share"></i>
                                </button>
                            </div>
                            
                            ${canEditMedia(item) ? `
                                <div class="flex space-x-1">
                                    <button onclick="event.stopPropagation(); editMedia(${item.id})" class="bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-70 transition duration-200">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="event.stopPropagation(); deleteMedia(${item.id})" class="bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-70 transition duration-200">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    
                    ${item.title || item.description ? `
                        <div class="p-4">
                            ${item.title ? `<h3 class="font-semibold text-gray-800 dark:text-white mb-1">${item.title}</h3>` : ''}
                            ${item.description ? `<p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">${item.description}</p>` : ''}
                            
                            <div class="flex items-center justify-between mt-3 text-xs text-gray-500 dark:text-gray-400">
                                <span><i class="fas fa-user mr-1"></i>By ${item.uploader_name}</span>
                                <span><i class="fas fa-calendar mr-1"></i>${formatDate(item.upload_date)}</span>
                            </div>
                            
                            <div class="flex items-center space-x-4 mt-2 text-xs text-gray-500 dark:text-gray-400">
                                <span><i class="fas fa-heart mr-1"></i>${item.likes_count || 0}</span>
                                <span><i class="fas fa-eye mr-1"></i>${item.views_count || 0}</span>
                                ${item.file_size ? `<span><i class="fas fa-file mr-1"></i>${formatFileSize(item.file_size)}</span>` : ''}
                            </div>
                        </div>
                    ` : ''}
                </div>
            `;
        }

        function renderMediaListItem(item, index) {
            const isVideo = item.file_type === 'video';
            
            return `
                <div class="media-item bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 cursor-pointer hover:shadow-lg transition duration-200" onclick="openLightbox(${index})">
                    <div class="flex items-start space-x-4">
                        <div class="relative w-24 h-24 flex-shrink-0">
                            ${isVideo ? `
                                <video class="w-full h-full object-cover rounded" preload="metadata">
                                    <source src="/uploads/media/${item.file_name}" type="${item.mime_type}">
                                </video>
                                <div class="absolute inset-0 flex items-center justify-center bg-black bg-opacity-30 rounded">
                                    <i class="fas fa-play text-white text-lg"></i>
                                </div>
                            ` : `
                                <img src="/uploads/media/${item.file_name}" alt="${item.title || 'Family photo'}" class="w-full h-full object-cover rounded">
                            `}
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="font-semibold text-gray-800 dark:text-white">${item.title || 'Untitled'}</h3>
                                <div class="flex space-x-2">
                                    ${item.is_featured ? '<span class="bg-yellow-500 text-white px-2 py-1 rounded text-xs"><i class="fas fa-star mr-1"></i>Featured</span>' : ''}
                                    <span class="bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 px-2 py-1 rounded text-xs">
                                        <i class="fas fa-${isVideo ? 'video' : 'image'} mr-1"></i>${isVideo ? 'Video' : 'Photo'}
                                    </span>
                                </div>
                            </div>
                            
                            ${item.description ? `<p class="text-gray-600 dark:text-gray-400 text-sm mb-3">${item.description}</p>` : ''}
                            
                            <div class="flex items-center justify-between text-sm text-gray-500 dark:text-gray-400">
                                <div class="flex items-center space-x-4">
                                    <span><i class="fas fa-user mr-1"></i>${item.uploader_name}</span>
                                    <span><i class="fas fa-calendar mr-1"></i>${formatDate(item.upload_date)}</span>
                                    <span><i class="fas fa-heart mr-1"></i>${item.likes_count || 0}</span>
                                    <span><i class="fas fa-eye mr-1"></i>${item.views_count || 0}</span>
                                </div>
                                
                                <div class="flex space-x-2">
                                    <button onclick="event.stopPropagation(); likeMedia(${item.id})" class="text-gray-600 dark:text-gray-400 hover:text-red-500 transition duration-200">
                                        <i class="fas fa-heart ${item.user_liked ? 'text-red-500' : ''}"></i>
                                    </button>
                                    <button onclick="event.stopPropagation(); shareMedia(${item.id})" class="text-gray-600 dark:text-gray-400 hover:text-blue-500 transition duration-200">
                                        <i class="fas fa-share"></i>
                                    </button>
                                    ${canEditMedia(item) ? `
                                        <button onclick="event.stopPropagation(); editMedia(${item.id})" class="text-gray-600 dark:text-gray-400 hover:text-blue-500 transition duration-200">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="event.stopPropagation(); deleteMedia(${item.id})" class="text-gray-600 dark:text-gray-400 hover:text-red-500 transition duration-200">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderAlbumCard(album) {
            return `
                <div class="bg-white dark:bg-gray-800 rounded-lg overflow-hidden shadow-lg cursor-pointer hover:shadow-xl transition duration-200" onclick="viewAlbum(${album.id})">
                    <div class="relative h-48 bg-gray-200 dark:bg-gray-700">
                        ${album.cover_image ? `
                            <img src="/uploads/albums/${album.cover_image}" alt="${album.album_name}" class="w-full h-full object-cover">
                        ` : `
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="fas fa-folder text-4xl text-gray-400"></i>
                            </div>
                        `}
                        
                        <div class="absolute top-2 right-2">
                            <span class="bg-black bg-opacity-50 text-white px-2 py-1 rounded text-xs">
                                <i class="fas fa-images mr-1"></i>${album.media_count || 0}
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-800 dark:text-white mb-2">${album.album_name}</h3>
                        ${album.description ? `<p class="text-sm text-gray-600 dark:text-gray-400 mb-3">${album.description}</p>` : ''}
                        
                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                            <span><i class="fas fa-user mr-1"></i>By ${album.creator_name}</span>
                            <span><i class="fas fa-calendar mr-1"></i>${formatDate(album.created_at)}</span>
                        </div>
                    </div>
                </div>
            `;
        }

        // Lightbox functions
        function openLightbox(index) {
            lightboxIndex = index;
            const item = mediaItems[index];
            
            // Increment view count
            incrementViewCount(item.id);
            
            const lightbox = document.getElementById('lightboxModal');
            const content = document.getElementById('lightboxContent');
            const info = document.getElementById('mediaInfo');
            
            if (item.file_type === 'video') {
                content.innerHTML = `
                    <video controls class="max-w-full max-h-full" autoplay>
                        <source src="/uploads/media/${item.file_name}" type="${item.mime_type}">
                        Your browser does not support the video tag.
                    </video>
                `;
            } else {
                content.innerHTML = `
                    <img src="/uploads/media/${item.file_name}" alt="${item.title || 'Family photo'}" class="max-w-full max-h-full object-contain">
                `;
            }
            
            info.innerHTML = `
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-lg">${item.title || 'Untitled'}</h3>
                        ${item.description ? `<p class="text-sm mt-1">${item.description}</p>` : ''}
                        <div class="flex items-center space-x-4 mt-2 text-sm">
                            <span><i class="fas fa-user mr-1"></i>${item.uploader_name}</span>
                            <span><i class="fas fa-calendar mr-1"></i>${formatDate(item.upload_date)}</span>
                            <span><i class="fas fa-heart mr-1"></i>${item.likes_count || 0}</span>
                            <span><i class="fas fa-eye mr-1"></i>${item.views_count || 0}</span>
                        </div>
                    </div>
                    
                    <div class="flex space-x-2">
                        <button onclick="likeMedia(${item.id})" class="bg-white bg-opacity-20 text-white p-2 rounded hover:bg-opacity-30 transition duration-200">
                            <i class="fas fa-heart ${item.user_liked ? 'text-red-500' : ''}"></i>
                        </button>
                        <button onclick="shareMedia(${item.id})" class="bg-white bg-opacity-20 text-white p-2 rounded hover:bg-opacity-30 transition duration-200">
                            <i class="fas fa-share"></i>
                        </button>
                        <button onclick="downloadMedia(${item.id})" class="bg-white bg-opacity-20 text-white p-2 rounded hover:bg-opacity-30 transition duration-200">
                            <i class="fas fa-download"></i>
                        </button>
                    </div>
                </div>
            `;
            
            lightbox.classList.remove('hidden');
        }

        function closeLightbox() {
            document.getElementById('lightboxModal').classList.add('hidden');
        }

        function previousMedia() {
            if (lightboxIndex > 0) {
                openLightbox(lightboxIndex - 1);
            }
        }

        function nextMedia() {
            if (lightboxIndex < mediaItems.length - 1) {
                openLightbox(lightboxIndex + 1);
            }
        }

        // Media actions
        async function likeMedia(mediaId) {
            try {
                const response = await fetch(`/api/media/${mediaId}/like`, {
                    method: 'POST'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Update the media item in our array
                    const mediaIndex = mediaItems.findIndex(item => item.id === mediaId);
                    if (mediaIndex !== -1) {
                        mediaItems[mediaIndex].user_liked = data.liked;
                        mediaItems[mediaIndex].likes_count = data.likes_count;
                    }
                    
                    // Refresh the current view
                    filterAndSortMedia();
                    updateStatistics();
                }
            } catch (error) {
                console.error('Error liking media:', error);
            }
        }

        async function shareMedia(mediaId) {
            const url = `${window.location.origin}/media/${mediaId}`;
            
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Family Media',
                        text: 'Check out this family photo/video!',
                        url: url
                    });
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        fallbackShare(url);
                    }
                }
            } else {
                fallbackShare(url);
            }
        }

        function fallbackShare(url) {
            navigator.clipboard.writeText(url).then(() => {
                showSuccess('Media link copied to clipboard!');
            }).catch(() => {
                prompt('Copy this link:', url);
            });
        }

        async function downloadMedia(mediaId) {
            try {
                const response = await fetch(`/api/media/${mediaId}/download`);
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                
                const a = document.createElement('a');
                a.href = url;
                a.download = ''; // Let browser determine filename
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
            } catch (error) {
                console.error('Error downloading media:', error);
                showError('Failed to download media');
            }
        }

        async function incrementViewCount(mediaId) {
            try {
                await fetch(`/api/media/${mediaId}/view`, {
                    method: 'POST'
                });
            } catch (error) {
                console.error('Error incrementing view count:', error);
            }
        }

        function editMedia(mediaId) {
            // TODO: Implement edit modal
            console.log('Edit media:', mediaId);
        }

        async function deleteMedia(mediaId) {
            if (!confirm('Are you sure you want to delete this media? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch(`/api/media/${mediaId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('Media deleted successfully');
                    loadMedia(); // Reload media list
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error deleting media:', error);
                showError('Failed to delete media');
            }
        }

        function viewAlbum(albumId) {
            window.location.href = `/media/albums/${albumId}`;
        }

        // View toggle
        function toggleView(view) {
            currentView = view;
            
            // Update button states
            document.getElementById('gridViewBtn').classList.toggle('text-blue-600', view === 'grid');
            document.getElementById('gridViewBtn').classList.toggle('text-gray-600', view !== 'grid');
            document.getElementById('masonryViewBtn').classList.toggle('text-blue-600', view === 'masonry');
            document.getElementById('masonryViewBtn').classList.toggle('text-gray-600', view !== 'masonry');
            document.getElementById('listViewBtn').classList.toggle('text-blue-600', view === 'list');
            document.getElementById('listViewBtn').classList.toggle('text-gray-600', view !== 'list');
            
            filterAndSortMedia();
        }

        // Utility functions
        function canEditMedia(item) {
            return item.uploaded_by == <?php echo $_SESSION['user_id']; ?> || 
                   ['admin', 'manager'].includes('<?php echo $_SESSION['user_role']; ?>');
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }

        function formatFileSize(bytes) {
            const sizes = ['B', 'KB', 'MB', 'GB'];
            if (bytes === 0) return '0 B';
            const i = Math.floor(Math.log(bytes) / Math.log(1024));
            return Math.round(bytes / Math.pow(1024, i) * 100) / 100 + ' ' + sizes[i];
        }

        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            
            // Reset forms and file selections
            if (modalId === 'uploadModal') {
                selectedFiles = [];
                showFilePreview();
                document.getElementById('uploadForm').reset();
            }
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
        async function handleUpload(e) {
            e.preventDefault();
            
            if (selectedFiles.length === 0) {
                showError('Please select files to upload');
                return;
            }
            
            try {
                const formData = new FormData();
                
                // Add files
                selectedFiles.forEach(file => {
                    formData.append('files[]', file);
                });
                
                // Add form data
                const form = e.target;
                formData.append('album_id', form.album_id.value);
                formData.append('title', form.title.value);
                formData.append('description', form.description.value);
                formData.append('is_public', form.is_public.checked ? '1' : '0');
                formData.append('is_featured', form.is_featured.checked ? '1' : '0');
                
                // Show progress
                const uploadProgress = document.getElementById('uploadProgress');
                const progressBar = document.getElementById('progressBar');
                const progressText = document.getElementById('progressText');
                const uploadBtn = document.getElementById('uploadBtn');
                
                uploadProgress.classList.remove('hidden');
                uploadBtn.disabled = true;
                
                const xhr = new XMLHttpRequest();
                
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        const percentComplete = (e.loaded / e.total) * 100;
                        progressBar.style.width = percentComplete + '%';
                        progressText.textContent = `Uploading... ${Math.round(percentComplete)}%`;
                    }
                });
                
                xhr.addEventListener('load', () => {
                    const response = JSON.parse(xhr.responseText);
                    
                    if (response.success) {
                        showSuccess('Media uploaded successfully!');
                        hideModal('uploadModal');
                        loadMedia();
                    } else {
                        showError(response.message || 'Upload failed');
                    }
                    
                    uploadProgress.classList.add('hidden');
                    uploadBtn.disabled = false;
                    progressBar.style.width = '0%';
                    progressText.textContent = 'Uploading... 0%';
                });
                
                xhr.addEventListener('error', () => {
                    showError('Upload failed');
                    uploadProgress.classList.add('hidden');
                    uploadBtn.disabled = false;
                });
                
                xhr.open('POST', '/api/media/upload');
                xhr.send(formData);
                
            } catch (error) {
                console.error('Upload error:', error);
                showError('Upload failed');
            }
        }

        async function handleCreateAlbum(e) {
            e.preventDefault();
            
            try {
                const formData = new FormData(e.target);
                
                const response = await fetch('/api/media/albums', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('Album created successfully!');
                    hideModal('albumModal');
                    e.target.reset();
                    loadAlbums();
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error creating album:', error);
                showError('Failed to create album');
            }
        }
    </script>
</body>
</html>