const CACHE_NAME = 'family-connect-v1.0.0';
const OFFLINE_URL = '/offline.html';

// Assets to cache for offline functionality
const CACHE_ASSETS = [
  '/',
  '/dashboard',
  '/login',
  '/register',
  '/offline.html',
  '/assets/css/app.css',
  '/assets/js/app.js',
  'https://cdn.tailwindcss.com',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
  'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap',
  'https://cdn.jsdelivr.net/npm/chart.js'
];

// Network-first routes (always try network first)
const NETWORK_FIRST_ROUTES = [
  '/api/',
  '/uploads/',
  '/dashboard',
  '/contributions',
  '/events',
  '/media',
  '/members'
];

// Cache-first routes (static assets)
const CACHE_FIRST_ROUTES = [
  '/assets/',
  'https://cdn.tailwindcss.com',
  'https://cdnjs.cloudflare.com',
  'https://fonts.googleapis.com',
  'https://fonts.gstatic.com',
  'https://cdn.jsdelivr.net'
];

// Install event - cache essential assets
self.addEventListener('install', event => {
  console.log('Service Worker installing...');
  
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Caching essential assets...');
        return cache.addAll(CACHE_ASSETS);
      })
      .then(() => {
        console.log('Service Worker installed successfully');
        return self.skipWaiting();
      })
      .catch(error => {
        console.error('Service Worker installation failed:', error);
      })
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', event => {
  console.log('Service Worker activating...');
  
  event.waitUntil(
    caches.keys()
      .then(cacheNames => {
        return Promise.all(
          cacheNames.map(cacheName => {
            if (cacheName !== CACHE_NAME) {
              console.log('Deleting old cache:', cacheName);
              return caches.delete(cacheName);
            }
          })
        );
      })
      .then(() => {
        console.log('Service Worker activated');
        return self.clients.claim();
      })
  );
});

// Fetch event - handle requests with appropriate strategy
self.addEventListener('fetch', event => {
  const { request } = event;
  const url = new URL(request.url);
  
  // Skip non-GET requests
  if (request.method !== 'GET') {
    return;
  }
  
  // Skip chrome-extension and other protocols
  if (!url.protocol.startsWith('http')) {
    return;
  }
  
  event.respondWith(handleRequest(request));
});

async function handleRequest(request) {
  const url = new URL(request.url);
  const pathname = url.pathname;
  
  try {
    // API requests - network first with fallback
    if (isNetworkFirstRoute(pathname)) {
      return await networkFirstStrategy(request);
    }
    
    // Static assets - cache first
    if (isCacheFirstRoute(pathname)) {
      return await cacheFirstStrategy(request);
    }
    
    // HTML pages - stale while revalidate
    if (request.headers.get('Accept')?.includes('text/html')) {
      return await staleWhileRevalidateStrategy(request);
    }
    
    // Default to network first
    return await networkFirstStrategy(request);
    
  } catch (error) {
    console.error('Request handling failed:', error);
    
    // Return offline page for navigation requests
    if (request.headers.get('Accept')?.includes('text/html')) {
      const cache = await caches.open(CACHE_NAME);
      return await cache.match(OFFLINE_URL) || new Response('Offline', { status: 503 });
    }
    
    return new Response('Network Error', { status: 503 });
  }
}

// Network first strategy
async function networkFirstStrategy(request) {
  try {
    const networkResponse = await fetch(request);
    
    // Cache successful responses
    if (networkResponse.ok) {
      const cache = await caches.open(CACHE_NAME);
      cache.put(request, networkResponse.clone());
    }
    
    return networkResponse;
  } catch (error) {
    // Fallback to cache
    const cache = await caches.open(CACHE_NAME);
    const cachedResponse = await cache.match(request);
    
    if (cachedResponse) {
      return cachedResponse;
    }
    
    throw error;
  }
}

// Cache first strategy
async function cacheFirstStrategy(request) {
  const cache = await caches.open(CACHE_NAME);
  const cachedResponse = await cache.match(request);
  
  if (cachedResponse) {
    return cachedResponse;
  }
  
  // If not in cache, fetch from network and cache
  const networkResponse = await fetch(request);
  
  if (networkResponse.ok) {
    cache.put(request, networkResponse.clone());
  }
  
  return networkResponse;
}

// Stale while revalidate strategy
async function staleWhileRevalidateStrategy(request) {
  const cache = await caches.open(CACHE_NAME);
  const cachedResponse = await cache.match(request);
  
  // Fetch from network in background
  const networkResponsePromise = fetch(request)
    .then(response => {
      if (response.ok) {
        cache.put(request, response.clone());
      }
      return response;
    })
    .catch(() => null);
  
  // Return cached version immediately if available
  if (cachedResponse) {
    return cachedResponse;
  }
  
  // Otherwise wait for network
  return await networkResponsePromise || cachedResponse;
}

// Helper functions
function isNetworkFirstRoute(pathname) {
  return NETWORK_FIRST_ROUTES.some(route => pathname.startsWith(route));
}

function isCacheFirstRoute(pathname) {
  return CACHE_FIRST_ROUTES.some(route => pathname.startsWith(route) || pathname.includes(route));
}

// Background sync for offline actions
self.addEventListener('sync', event => {
  console.log('Background sync triggered:', event.tag);
  
  if (event.tag === 'sync-contributions') {
    event.waitUntil(syncContributions());
  } else if (event.tag === 'sync-messages') {
    event.waitUntil(syncMessages());
  } else if (event.tag === 'sync-media') {
    event.waitUntil(syncMedia());
  }
});

// Push notifications
self.addEventListener('push', event => {
  console.log('Push notification received:', event);
  
  if (!event.data) {
    return;
  }
  
  const data = event.data.json();
  const options = {
    body: data.body || 'New family notification',
    icon: '/assets/icons/icon-192.png',
    badge: '/assets/icons/badge.png',
    image: data.image,
    data: data.data || {},
    actions: [
      {
        action: 'view',
        title: 'View',
        icon: '/assets/icons/action-view.png'
      },
      {
        action: 'dismiss',
        title: 'Dismiss',
        icon: '/assets/icons/action-dismiss.png'
      }
    ],
    tag: data.tag || 'family-notification',
    requireInteraction: data.priority === 'high',
    vibrate: [200, 100, 200],
    timestamp: Date.now()
  };
  
  event.waitUntil(
    self.registration.showNotification(data.title || 'Family Connect', options)
  );
});

// Notification click handling
self.addEventListener('notificationclick', event => {
  console.log('Notification clicked:', event);
  
  event.notification.close();
  
  const action = event.action;
  const data = event.notification.data;
  
  if (action === 'dismiss') {
    return;
  }
  
  // Default action or 'view' action
  let url = '/dashboard';
  
  if (data.url) {
    url = data.url;
  } else if (data.type === 'contribution') {
    url = `/contributions/${data.id}`;
  } else if (data.type === 'event') {
    url = `/events/${data.id}`;
  } else if (data.type === 'message') {
    url = `/messages/${data.id}`;
  }
  
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true })
      .then(clientList => {
        // Check if a window is already open
        for (const client of clientList) {
          if (client.url.includes(url) && 'focus' in client) {
            return client.focus();
          }
        }
        
        // Open new window
        if (clients.openWindow) {
          return clients.openWindow(url);
        }
      })
  );
});

// Sync functions for offline operations
async function syncContributions() {
  try {
    console.log('Syncing offline contributions...');
    
    // Get pending contributions from IndexedDB
    const pendingContributions = await getPendingContributions();
    
    for (const contribution of pendingContributions) {
      try {
        const response = await fetch('/api/contributions', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(contribution.data)
        });
        
        if (response.ok) {
          await removePendingContribution(contribution.id);
          console.log('Contribution synced successfully');
        }
      } catch (error) {
        console.error('Failed to sync contribution:', error);
      }
    }
  } catch (error) {
    console.error('Contribution sync failed:', error);
  }
}

async function syncMessages() {
  try {
    console.log('Syncing offline messages...');
    
    // Get pending messages from IndexedDB
    const pendingMessages = await getPendingMessages();
    
    for (const message of pendingMessages) {
      try {
        const response = await fetch('/api/messages', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(message.data)
        });
        
        if (response.ok) {
          await removePendingMessage(message.id);
          console.log('Message synced successfully');
        }
      } catch (error) {
        console.error('Failed to sync message:', error);
      }
    }
  } catch (error) {
    console.error('Message sync failed:', error);
  }
}

async function syncMedia() {
  try {
    console.log('Syncing offline media uploads...');
    
    // Get pending media from IndexedDB
    const pendingMedia = await getPendingMedia();
    
    for (const media of pendingMedia) {
      try {
        const formData = new FormData();
        formData.append('file', media.file);
        formData.append('title', media.title);
        formData.append('description', media.description);
        
        const response = await fetch('/api/media', {
          method: 'POST',
          body: formData
        });
        
        if (response.ok) {
          await removePendingMedia(media.id);
          console.log('Media synced successfully');
        }
      } catch (error) {
        console.error('Failed to sync media:', error);
      }
    }
  } catch (error) {
    console.error('Media sync failed:', error);
  }
}

// IndexedDB operations (simplified - would need proper implementation)
async function getPendingContributions() {
  // Implementation would use IndexedDB to get pending contributions
  return [];
}

async function removePendingContribution(id) {
  // Implementation would remove from IndexedDB
}

async function getPendingMessages() {
  // Implementation would use IndexedDB to get pending messages
  return [];
}

async function removePendingMessage(id) {
  // Implementation would remove from IndexedDB
}

async function getPendingMedia() {
  // Implementation would use IndexedDB to get pending media
  return [];
}

async function removePendingMedia(id) {
  // Implementation would remove from IndexedDB
}

// Periodic background sync
self.addEventListener('periodicsync', event => {
  console.log('Periodic sync triggered:', event.tag);
  
  if (event.tag === 'family-updates') {
    event.waitUntil(syncFamilyUpdates());
  }
});

async function syncFamilyUpdates() {
  try {
    console.log('Syncing family updates...');
    
    // Fetch latest family data and update cache
    const response = await fetch('/api/family/updates');
    
    if (response.ok) {
      const data = await response.json();
      
      // Show notification if there are important updates
      if (data.hasImportantUpdates) {
        await self.registration.showNotification('Family Updates', {
          body: 'New family updates are available',
          icon: '/assets/icons/icon-192.png',
          tag: 'family-updates'
        });
      }
    }
  } catch (error) {
    console.error('Family updates sync failed:', error);
  }
}

// Error handling
self.addEventListener('error', event => {
  console.error('Service Worker error:', event.error);
});

self.addEventListener('unhandledrejection', event => {
  console.error('Service Worker unhandled rejection:', event.reason);
});

console.log('Service Worker loaded successfully');