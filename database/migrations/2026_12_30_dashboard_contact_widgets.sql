-- Adds the visit and interest widgets to the branch status dashboard. Safe to run again.
SET NAMES utf8mb4;
UPDATE dashboards SET widgets_json = JSON_ARRAY_APPEND(widgets_json, '$', JSON_OBJECT('key', 'chart_visit_reasons', 'w', 4))
WHERE slug = 'branch-status' AND widgets_json NOT LIKE '%"chart_visit_reasons"%';
UPDATE dashboards SET widgets_json = JSON_ARRAY_APPEND(widgets_json, '$', JSON_OBJECT('key', 'chart_visit_results', 'w', 4))
WHERE slug = 'branch-status' AND widgets_json NOT LIKE '%"chart_visit_results"%';
UPDATE dashboards SET widgets_json = JSON_ARRAY_APPEND(widgets_json, '$', JSON_OBJECT('key', 'chart_interest_topics', 'w', 4))
WHERE slug = 'branch-status' AND widgets_json NOT LIKE '%"chart_interest_topics"%';
UPDATE dashboards SET widgets_json = JSON_ARRAY_APPEND(widgets_json, '$', JSON_OBJECT('key', 'list_interest_categories', 'w', 6))
WHERE slug = 'branch-status' AND widgets_json NOT LIKE '%"list_interest_categories"%';
SELECT slug, title FROM dashboards WHERE widgets_json LIKE '%"chart_interest_topics"%';
