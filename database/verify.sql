-- Read-only seed audit. Run after schema.sql + seed.sql in a DEVELOPMENT database.
-- Every *_violations result must be 0. Counts describe the untouched seed only.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET SESSION time_zone = '+07:00';

SELECT VERSION() AS database_version, DATABASE() AS database_name, @@session.time_zone AS session_time_zone;
SELECT 'admins' AS table_name, COUNT(*) AS row_count FROM admins
UNION ALL SELECT 'users', COUNT(*) FROM users
UNION ALL SELECT 'classrooms', COUNT(*) FROM classrooms
UNION ALL SELECT 'device_types', COUNT(*) FROM device_types
UNION ALL SELECT 'devices', COUNT(*) FROM devices
UNION ALL SELECT 'device_images', COUNT(*) FROM device_images
UNION ALL SELECT 'transactions', COUNT(*) FROM transactions
UNION ALL SELECT 'transaction_images', COUNT(*) FROM transaction_images
UNION ALL SELECT 'announcements', COUNT(*) FROM announcements;

SELECT COUNT(*) AS device_prefix_violations
FROM devices d JOIN device_types dt ON dt.id = d.device_type_id
WHERE LEFT(d.code, 2) <> dt.code;

SELECT COUNT(*) AS seed_duration_violations
FROM transactions t JOIN devices d ON d.id = t.device_id
JOIN device_types dt ON dt.id = d.device_type_id
WHERE TIMESTAMPDIFF(SECOND, t.start_transaction_plan, t.end_transaction_plan) <= 0
   OR TIMESTAMPDIFF(SECOND, t.start_transaction_plan, t.end_transaction_plan) > dt.max_hours * 3600;

SELECT COUNT(*) AS duplicate_open_device_violations
FROM (SELECT device_id FROM transactions WHERE returned_date IS NULL
      GROUP BY device_id HAVING COUNT(*) > 1) AS duplicates;

SELECT COUNT(*) AS invalid_open_loan_violations
FROM transactions t JOIN devices d ON d.id = t.device_id JOIN users u ON u.id = t.user_id
WHERE t.returned_date IS NULL AND (d.available_flag <> 1 OR u.status <> 1);

SELECT COUNT(*) AS missing_device_image_violations
FROM devices d WHERE NOT EXISTS (SELECT 1 FROM device_images i WHERE i.device_id = d.id);

SELECT COUNT(*) AS missing_transaction_image_violations
FROM transactions t
WHERE NOT EXISTS (SELECT 1 FROM transaction_images i WHERE i.transaction_id = t.id AND i.type = 1)
   OR (t.returned_date IS NOT NULL AND NOT EXISTS
       (SELECT 1 FROM transaction_images i WHERE i.transaction_id = t.id AND i.type = 2));

SELECT COUNT(*) AS non_fixture_email_violations FROM users WHERE email NOT LIKE '%@example.invalid';
SELECT COUNT(*) AS missing_password_hash_violations FROM users WHERE password NOT LIKE '$2y$%';
SELECT COUNT(*) AS invalid_activation_state_violations FROM users
WHERE (status = 0 AND (activation_token = '' OR token_expired IS NULL))
   OR (status <> 0 AND (activation_token <> '' OR token_expired IS NOT NULL));

SELECT COUNT(*) AS user_visible_devices FROM devices WHERE available_flag = 1;
SELECT COUNT(*) AS open_loans FROM transactions WHERE returned_date IS NULL;
SELECT COUNT(*) AS overdue_loans FROM transactions WHERE returned_date IS NULL AND end_transaction_plan < NOW();
SELECT id, email, status, reset_requested, created, token_expired FROM users WHERE id >= 18 ORDER BY id;
