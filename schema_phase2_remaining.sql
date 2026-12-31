-- SynergySpace Phase 2
-- Creates the remaining 21 tables without deleting the existing six tables.

USE synergyspace;

-- Professional profile data
CREATE TABLE IF NOT EXISTS skills (
    skill_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    skill_name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_skills (
    user_id INT UNSIGNED NOT NULL,
    skill_id INT UNSIGNED NOT NULL,
    skill_level ENUM('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'beginner',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, skill_id),
    CONSTRAINT fk_user_skills_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_user_skills_skill FOREIGN KEY (skill_id) REFERENCES skills(skill_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interests (
    interest_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    interest_name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_interests (
    user_id INT UNSIGNED NOT NULL,
    interest_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, interest_id),
    CONSTRAINT fk_user_interests_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_user_interests_interest FOREIGN KEY (interest_id) REFERENCES interests(interest_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Add verification status to the profile table if it is not already present.
ALTER TABLE user_profiles
    ADD COLUMN IF NOT EXISTS verification_status ENUM('unverified','pending','verified','rejected')
    NOT NULL DEFAULT 'unverified' AFTER visibility;

-- Workspace support
CREATE TABLE IF NOT EXISTS workspace_images (
    image_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN NOT NULL DEFAULT FALSE,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_workspace_images_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_workspace_images_workspace (workspace_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS amenities (
    amenity_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    amenity_name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workspace_amenities (
    workspace_id INT UNSIGNED NOT NULL,
    amenity_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (workspace_id, amenity_id),
    CONSTRAINT fk_workspace_amenities_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_workspace_amenities_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(amenity_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workspace_availability (
    availability_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    available_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('available','blocked') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_workspace_availability_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_workspace_availability_lookup (workspace_id, available_date, status)
) ENGINE=InnoDB;

-- Payments
CREATE TABLE IF NOT EXISTS payments (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    payment_method ENUM('online','cash') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    transaction_reference VARCHAR(255) NULL,
    confirmed_by INT UNSIGNED NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_payments_confirmer FOREIGN KEY (confirmed_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_payments_booking (booking_id),
    INDEX idx_payments_status (payment_status)
) ENGINE=InnoDB;

-- Automatic professional networking
CREATE TABLE IF NOT EXISTS connections (
    connection_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_one_id INT UNSIGNED NOT NULL,
    user_two_id INT UNSIGNED NOT NULL,
    workspace_id INT UNSIGNED NOT NULL,
    booking_one_id INT UNSIGNED NULL,
    booking_two_id INT UNSIGNED NULL,
    connection_type ENUM('shared_workspace','project_collaboration','manual') NOT NULL DEFAULT 'shared_workspace',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_connections_user_one FOREIGN KEY (user_one_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_connections_user_two FOREIGN KEY (user_two_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_connections_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_connections_booking_one FOREIGN KEY (booking_one_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_connections_booking_two FOREIGN KEY (booking_two_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY uq_connection_pair_workspace (user_one_id, user_two_id, workspace_id),
    INDEX idx_connections_user_one (user_one_id),
    INDEX idx_connections_user_two (user_two_id)
) ENGINE=InnoDB;

-- Messaging
CREATE TABLE IF NOT EXISTS conversations (
    conversation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_type ENUM('direct','group') NOT NULL DEFAULT 'direct',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_conversations_creator FOREIGN KEY (created_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conversation_members (
    conversation_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_read_at DATETIME NULL,
    PRIMARY KEY (conversation_id, user_id),
    CONSTRAINT fk_conversation_members_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(conversation_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_conversation_members_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
    message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    message_text TEXT NOT NULL,
    sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    edited_at DATETIME NULL,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(conversation_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_messages_conversation_time (conversation_id, sent_at)
) ENGINE=InnoDB;

-- Projects and teams
CREATE TABLE IF NOT EXISTS projects (
    project_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100) NULL,
    status ENUM('open','in_progress','completed','cancelled') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_projects_status (status),
    INDEX idx_projects_owner (owner_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_required_skills (
    project_id INT UNSIGNED NOT NULL,
    skill_id INT UNSIGNED NOT NULL,
    required_level ENUM('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'beginner',
    PRIMARY KEY (project_id, skill_id),
    CONSTRAINT fk_project_required_skills_project FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_project_required_skills_skill FOREIGN KEY (skill_id) REFERENCES skills(skill_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_members (
    project_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    member_role VARCHAR(100) NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    member_status ENUM('active','removed','left') NOT NULL DEFAULT 'active',
    PRIMARY KEY (project_id, user_id),
    CONSTRAINT fk_project_members_project FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_project_members_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_applications (
    application_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    applicant_id INT UNSIGNED NOT NULL,
    message TEXT NULL,
    status ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_project_applications_project FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_project_applications_applicant FOREIGN KEY (applicant_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_project_applicant (project_id, applicant_id)
) ENGINE=InnoDB;

-- Reputation
CREATE TABLE IF NOT EXISTS reviews (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reviewer_id INT UNSIGNED NOT NULL,
    reviewed_user_id INT UNSIGNED NULL,
    workspace_id INT UNSIGNED NULL,
    booking_id INT UNSIGNED NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    review_type ENUM('workspace','tenant','professional') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reviews_reviewed_user FOREIGN KEY (reviewed_user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_reviews_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_reviews_workspace (workspace_id),
    INDEX idx_reviews_reviewed_user (reviewed_user_id)
) ENGINE=InnoDB;

-- Notifications and recommendation support
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    notification_type VARCHAR(50) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    related_type VARCHAR(50) NULL,
    related_id INT UNSIGNED NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_notifications_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_interactions (
    interaction_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    entity_type ENUM('workspace','user','project') NOT NULL,
    entity_id INT UNSIGNED NOT NULL,
    interaction_type ENUM('view','search','save','booking','rating','application','message') NOT NULL,
    metadata JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_interactions_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_interactions_user_time (user_id, created_at),
    INDEX idx_interactions_entity (entity_type, entity_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recommendations (
    recommendation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recommended_type ENUM('workspace','user','project') NOT NULL,
    recommended_id INT UNSIGNED NOT NULL,
    score DECIMAL(6,5) NOT NULL,
    reason VARCHAR(255) NULL,
    algorithm VARCHAR(50) NOT NULL DEFAULT 'content_based',
    generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    CONSTRAINT fk_recommendations_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_recommendations_user (user_id, recommended_type, score)
) ENGINE=InnoDB;

-- Reference data
INSERT INTO skills (skill_name, description) VALUES
('PHP', 'Backend web development using PHP'),
('MySQL', 'Relational database design and SQL'),
('JavaScript', 'Frontend and interactive web development'),
('HTML and CSS', 'Web page structure and styling'),
('UI/UX Design', 'User interface and user experience design'),
('Graphic Design', 'Visual and graphic content creation'),
('Digital Marketing', 'Online advertising and marketing'),
('Project Management', 'Planning and managing projects')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO interests (interest_name, description) VALUES
('Web Development', 'Building websites and web applications'),
('Mobile Applications', 'Developing mobile software'),
('Startups', 'Entrepreneurship and new businesses'),
('Artificial Intelligence', 'AI and machine learning'),
('Education', 'Educational projects and technology'),
('E-commerce', 'Online shops and digital commerce'),
('Graphic Design', 'Creative and visual design'),
('Business Networking', 'Professional relationships and collaboration')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO amenities (amenity_name, description) VALUES
('Wi-Fi', 'Wireless internet access'),
('Meeting room', 'Shared meeting room'),
('Printer', 'Printer access'),
('Parking', 'Parking availability'),
('Kitchen', 'Kitchen or refreshment area'),
('Air conditioning', 'Air conditioning available')
ON DUPLICATE KEY UPDATE description = VALUES(description);
