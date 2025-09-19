-- Family Management Platform Database Schema
-- Database: vxjtgclw_family

-- Users table - Main user accounts
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    profile_image VARCHAR(255),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    role ENUM('admin', 'manager', 'member') DEFAULT 'member',
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    phone_verified BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_family_id (family_id),
    INDEX idx_email (email),
    INDEX idx_username (username)
);

-- Families table - Family groups
CREATE TABLE families (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_name VARCHAR(100) NOT NULL,
    family_code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    family_image VARCHAR(255),
    primary_color VARCHAR(7) DEFAULT '#3B82F6',
    secondary_color VARCHAR(7) DEFAULT '#10B981',
    accent_color VARCHAR(7) DEFAULT '#F59E0B',
    admin_id INT,
    total_members INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_family_code (family_code),
    INDEX idx_admin_id (admin_id)
);

-- Family members relationship table
CREATE TABLE family_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    user_id INT NOT NULL,
    relationship VARCHAR(50),
    role ENUM('admin', 'manager', 'member', 'viewer') DEFAULT 'member',
    permissions JSON,
    joined_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    added_by INT,
    UNIQUE KEY unique_family_user (family_id, user_id),
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_family_id (family_id),
    INDEX idx_user_id (user_id)
);

-- Groups table - Family subgroups (cousins, siblings, etc.)
CREATE TABLE family_groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    group_name VARCHAR(100) NOT NULL,
    description TEXT,
    group_image VARCHAR(255),
    group_type ENUM('cousins', 'siblings', 'work', 'location', 'custom') DEFAULT 'custom',
    created_by INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_group_type (group_type)
);

-- Group members
CREATE TABLE group_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    joined_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES family_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_group_user (group_id, user_id),
    INDEX idx_group_id (group_id),
    INDEX idx_user_id (user_id)
);

-- Contributions table
CREATE TABLE contributions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    target_amount DECIMAL(15,2) NOT NULL,
    current_amount DECIMAL(15,2) DEFAULT 0.00,
    currency VARCHAR(3) DEFAULT 'KES',
    deadline DATE,
    contribution_type ENUM('gathering', 'emergency', 'project', 'general') DEFAULT 'general',
    status ENUM('active', 'completed', 'cancelled', 'paused') DEFAULT 'active',
    created_by INT NOT NULL,
    image VARCHAR(255),
    is_recurring BOOLEAN DEFAULT FALSE,
    recurring_period ENUM('weekly', 'monthly', 'quarterly', 'yearly') NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_status (status),
    INDEX idx_type (contribution_type)
);

-- Individual contribution records
CREATE TABLE contribution_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contribution_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'KES',
    payment_method ENUM('mpesa', 'credit_card', 'cash', 'bank_transfer', 'manual') NOT NULL,
    payment_reference VARCHAR(100),
    payment_status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    processed_by INT,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL,
    FOREIGN KEY (contribution_id) REFERENCES contributions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (processed_by) REFERENCES users(id),
    INDEX idx_contribution_id (contribution_id),
    INDEX idx_user_id (user_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_payment_method (payment_method)
);

-- Announcements table
CREATE TABLE announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    announcement_type ENUM('general', 'urgent', 'event', 'reminder', 'celebration') DEFAULT 'general',
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    target_audience ENUM('all', 'adults', 'group_specific') DEFAULT 'all',
    group_id INT NULL,
    image VARCHAR(255),
    expires_at TIMESTAMP NULL,
    created_by INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (group_id) REFERENCES family_groups(id) ON DELETE SET NULL,
    INDEX idx_family_id (family_id),
    INDEX idx_type (announcement_type),
    INDEX idx_priority (priority)
);

-- News/Updates table
CREATE TABLE family_news (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    excerpt VARCHAR(500),
    featured_image VARCHAR(255),
    news_category ENUM('family_update', 'achievement', 'milestone', 'event', 'general') DEFAULT 'general',
    is_featured BOOLEAN DEFAULT FALSE,
    author_id INT NOT NULL,
    published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_published BOOLEAN DEFAULT TRUE,
    views_count INT DEFAULT 0,
    likes_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_category (news_category),
    INDEX idx_published (is_published),
    INDEX idx_featured (is_featured)
);

-- Media/Photos table
CREATE TABLE family_media (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    title VARCHAR(200),
    description TEXT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('image', 'video', 'document') NOT NULL,
    file_size BIGINT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    album_id INT NULL,
    event_id INT NULL,
    uploaded_by INT NOT NULL,
    is_public BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    views_count INT DEFAULT 0,
    likes_count INT DEFAULT 0,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_file_type (file_type),
    INDEX idx_album_id (album_id),
    INDEX idx_upload_date (upload_date)
);

-- Media albums
CREATE TABLE media_albums (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    album_name VARCHAR(100) NOT NULL,
    description TEXT,
    cover_image VARCHAR(255),
    created_by INT NOT NULL,
    is_public BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_family_id (family_id)
);

-- Family registry/directory
CREATE TABLE family_registry (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    user_id INT NOT NULL,
    birth_date DATE,
    birth_place VARCHAR(100),
    current_address TEXT,
    occupation VARCHAR(100),
    education VARCHAR(200),
    marital_status ENUM('single', 'married', 'divorced', 'widowed') DEFAULT 'single',
    spouse_name VARCHAR(100),
    children_count INT DEFAULT 0,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    medical_info TEXT,
    achievements TEXT,
    hobbies TEXT,
    social_media JSON,
    privacy_settings JSON,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_family_user_registry (family_id, user_id),
    INDEX idx_family_id (family_id)
);

-- Events table
CREATE TABLE family_events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    event_name VARCHAR(200) NOT NULL,
    description TEXT,
    event_type ENUM('gathering', 'birthday', 'anniversary', 'wedding', 'graduation', 'memorial', 'holiday', 'other') NOT NULL,
    event_date DATETIME NOT NULL,
    end_date DATETIME NULL,
    location VARCHAR(200),
    address TEXT,
    organizer_id INT NOT NULL,
    max_attendees INT NULL,
    current_attendees INT DEFAULT 0,
    budget DECIMAL(15,2) DEFAULT 0.00,
    status ENUM('planning', 'confirmed', 'ongoing', 'completed', 'cancelled') DEFAULT 'planning',
    is_public BOOLEAN DEFAULT TRUE,
    requires_rsvp BOOLEAN DEFAULT TRUE,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (organizer_id) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_event_date (event_date),
    INDEX idx_status (status)
);

-- Event attendees
CREATE TABLE event_attendees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    rsvp_status ENUM('pending', 'attending', 'not_attending', 'maybe') DEFAULT 'pending',
    guests_count INT DEFAULT 0,
    dietary_requirements TEXT,
    notes TEXT,
    rsvp_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES family_events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_event_user (event_id, user_id),
    INDEX idx_event_id (event_id),
    INDEX idx_rsvp_status (rsvp_status)
);

-- Messages/Communication
CREATE TABLE family_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    sender_id INT NOT NULL,
    recipient_id INT NULL, -- NULL for group messages
    group_id INT NULL,
    message_type ENUM('direct', 'group', 'announcement') DEFAULT 'direct',
    subject VARCHAR(200),
    message TEXT NOT NULL,
    attachments JSON,
    parent_message_id INT NULL, -- For replies
    is_read BOOLEAN DEFAULT FALSE,
    is_important BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (recipient_id) REFERENCES users(id),
    FOREIGN KEY (group_id) REFERENCES family_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_message_id) REFERENCES family_messages(id),
    INDEX idx_family_id (family_id),
    INDEX idx_sender_id (sender_id),
    INDEX idx_recipient_id (recipient_id),
    INDEX idx_group_id (group_id),
    INDEX idx_sent_at (sent_at)
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    family_id INT NOT NULL,
    notification_type ENUM('contribution', 'event', 'message', 'announcement', 'system', 'payment', 'reminder') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    related_id INT NULL, -- ID of related record (contribution, event, etc.)
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_read BOOLEAN DEFAULT FALSE,
    is_sent_email BOOLEAN DEFAULT FALSE,
    is_sent_whatsapp BOOLEAN DEFAULT FALSE,
    send_email BOOLEAN DEFAULT TRUE,
    send_whatsapp BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_type (notification_type),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
);

-- Payment methods table
CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    method_type ENUM('mpesa', 'credit_card', 'bank_account') NOT NULL,
    method_name VARCHAR(100) NOT NULL,
    details JSON NOT NULL, -- Store encrypted payment details
    is_default BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_method_type (method_type)
);

-- Transactions log
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    user_id INT NOT NULL,
    transaction_type ENUM('contribution', 'expense', 'refund', 'transfer') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'KES',
    description VARCHAR(500),
    reference_type ENUM('contribution', 'event', 'manual') NOT NULL,
    reference_id INT NOT NULL,
    payment_method ENUM('mpesa', 'credit_card', 'cash', 'bank_transfer', 'manual') NOT NULL,
    payment_reference VARCHAR(100),
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (processed_by) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_user_id (user_id),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- System settings
CREATE TABLE family_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    setting_key VARCHAR(100) NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    updated_by INT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id),
    UNIQUE KEY unique_family_setting (family_id, setting_key),
    INDEX idx_family_id (family_id),
    INDEX idx_setting_key (setting_key)
);

-- Reports and analytics
CREATE TABLE family_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    report_type ENUM('financial', 'membership', 'activity', 'events', 'custom') NOT NULL,
    report_name VARCHAR(200) NOT NULL,
    report_data JSON NOT NULL,
    generated_by INT NOT NULL,
    date_from DATE NOT NULL,
    date_to DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_report_type (report_type),
    INDEX idx_created_at (created_at)
);

-- Activity logs
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_family_id (family_id),
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
);

-- User sessions
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    family_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity)
);

-- Add foreign key constraints after all tables are created
ALTER TABLE users ADD FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE SET NULL;
ALTER TABLE families ADD FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL;