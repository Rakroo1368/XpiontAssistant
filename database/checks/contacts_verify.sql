-- Read-only. Run right after the load. Every "diff" must be 0.
SELECT 'customers' AS check_name,
  (SELECT COUNT(*) FROM customers_tb) - (SELECT COUNT(*) FROM contacts WHERE id < 1000000) AS diff
UNION ALL SELECT 'club members',
  (SELECT COUNT(*) FROM customers_tb) - (SELECT COUNT(*) FROM contact_club_profiles)
UNION ALL SELECT 'groups',
  (SELECT COUNT(*) FROM sms_bulk_organizations) - (SELECT COUNT(*) FROM contact_groups WHERE system_key IS NULL)
UNION ALL SELECT 'group memberships',
  (SELECT COUNT(DISTINCT organization_id, normalized_phone) FROM sms_bulk_numbers)
  - (SELECT COUNT(*) FROM contact_group_members WHERE group_id <> 1000000)
UNION ALL SELECT 'orders without club member',
  (SELECT COUNT(*) FROM orders_tb o LEFT JOIN contact_club_profiles p ON p.contact_id = o.customer_id
   WHERE p.contact_id IS NULL);

-- Informational
SELECT comm_status, COUNT(*) AS n FROM contacts GROUP BY comm_status;
SELECT COUNT(*) AS bulk_only_contacts FROM contacts WHERE id >= 1000000;
