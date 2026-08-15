-- Insert demo roles
INSERT IGNORE INTO Role (name, description) VALUES 
('Manager', 'Full access to all features'),
('Assistant Manager', 'Limited management access'),
('Member', 'View own data only');

-- Insert demo members
INSERT IGNORE INTO Member (name, email, password, phone, join_date, is_active, exit_date, Role_id) VALUES 
('Manager User', 'manager@mess.com', '$2y$10$YourHashedPasswordHere', '9999999999', CURDATE(), 1, '2099-12-31', 1),
('Assistant Manager', 'assistant@mess.com', '$2y$10$YourHashedPasswordHere', '8888888888', CURDATE(), 1, '2099-12-31', 2),
('Member User', 'member@mess.com', '$2y$10$YourHashedPasswordHere', '7777777777', CURDATE(), 1, '2099-12-31', 3);
