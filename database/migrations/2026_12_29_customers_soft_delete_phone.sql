-- A deleted customer keeps the row but frees the phone for a new registration.
-- Run AFTER re-running 2026_12_27_contacts_sync_triggers.sql. Safe to run again.
SET NAMES utf8mb4;

ALTER TABLE customers_tb
  ADD COLUMN IF NOT EXISTS active_phone VARCHAR(20)
    AS (IF(deleted_at IS NULL, customer_phone_number, NULL)) PERSISTENT;
ALTER TABLE customers_tb
  ADD UNIQUE KEY IF NOT EXISTS uq_customers_active_phone (active_phone),
  ADD KEY IF NOT EXISTS idx_customers_phone (customer_phone_number);
ALTER TABLE customers_tb DROP INDEX IF EXISTS phone_number;

-- Release the phone of customers that were already deleted (fires the sync trigger).
UPDATE customers_tb SET deleted_at = deleted_at WHERE deleted_at IS NOT NULL;
