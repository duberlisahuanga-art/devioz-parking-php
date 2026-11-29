ALTER TABLE users
    MODIFY role ENUM('admin', 'security', 'driver') NOT NULL DEFAULT 'driver';
