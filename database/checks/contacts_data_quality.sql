-- Read-only. Returns counts only.
SELECT match_status, COUNT(*) AS n FROM customer_organization_contract_migration_map GROUP BY match_status;

SELECT COUNT(*) AS total,
  SUM(contract_id IS NULL) AS no_contract,
  SUM(organization_id IS NULL) AS no_organization,
  SUM(gender IS NULL OR gender = 'نامشخص') AS no_gender,
  SUM(age_group IS NULL OR age_group = 'نامشخص') AS no_age,
  SUM(customer_branch_id IS NULL) AS no_branch,
  SUM(deleted_at IS NOT NULL) AS deleted,
  SUM(customer_phone_number IS NULL OR customer_phone_number = '') AS no_phone
FROM customers_tb;

SELECT COUNT(*) AS duplicate_numbers FROM (
  SELECT RIGHT(REPLACE(REPLACE(REPLACE(customer_phone_number,' ',''),'-',''),'+',''),10) AS p
  FROM customers_tb WHERE customer_phone_number <> ''
  GROUP BY p HAVING COUNT(*) > 1
) AS d;

SELECT COUNT(*) AS total,
  COUNT(DISTINCT normalized_phone) AS unique_numbers,
  SUM(customer_id IS NOT NULL) AS linked_customers,
  SUM(contract_id IS NULL) AS no_contract
FROM sms_bulk_numbers;
