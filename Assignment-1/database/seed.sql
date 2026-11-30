-- Optional Event Seed Data for MementoWall
-- Note: This file only creates sample event categories (no fabricated visitor photos).

USE mementowall_db;

INSERT IGNORE INTO events (event_uuid, name, description, theme, start_date, end_date, status) VALUES
('11111111-1111-4111-8111-111111111101', 'Annual Tech & Cultural Fest', 'Share candid moments from today''s campus showcase and stage performances.', 'college', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'active'),
('11111111-1111-4111-8111-111111111102', 'Evening Gala & Celebration', 'Capture warm portraits, toasts, and highlights from tonight''s gathering.', 'celebration', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'active'),
('11111111-1111-4111-8111-111111111103', 'Alumni Reunion Wall', 'Reconnect with classmates and add your favourite snapshots to the living wall.', 'midnight', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'inactive');
