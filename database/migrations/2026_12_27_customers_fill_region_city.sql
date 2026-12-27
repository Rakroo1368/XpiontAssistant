-- Fill empty region/city of customers from the registering branch.
-- Update customers_tb (still the source); the sync trigger copies it to contacts.
UPDATE customers_tb c
LEFT JOIN users u ON u.id = c.created_by
JOIN branches b ON b.id = COALESCE(c.customer_branch_id, u.user_branch_id)
SET c.city_id = COALESCE(c.city_id, IF(COALESCE(c.region_id, b.region_id) = b.region_id, b.city_id, NULL)),
    c.region_id = COALESCE(c.region_id, b.region_id)
WHERE c.region_id IS NULL OR c.city_id IS NULL;

-- What is still empty (customer without branch, or branch without region/city):
SELECT
  SUM(region_id IS NULL) AS no_region,
  SUM(city_id IS NULL) AS no_city
FROM contacts
WHERE id < 1000000;
