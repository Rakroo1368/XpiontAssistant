#!/usr/bin/env bash
# آزمون کامل روی دیتابیس موقت (MariaDB محلی). دیتابیس contacts_test ساخته و پاک می‌شود.
# استفاده: DB_USER=.. DB_PASS=.. bash tests/contacts/run_all.sh
set -eu
cd "$(dirname "$0")/../.."
export DB_NAME=contacts_test
M="mariadb --default-character-set=utf8mb4 -u${DB_USER:?} -p${DB_PASS:?}"
$M -e "DROP DATABASE IF EXISTS $DB_NAME; CREATE DATABASE $DB_NAME"
M="$M $DB_NAME"

# ساختار مرجع؛ CHECK های بخش وظایف که به ارتباط با مخاطبین مربوط نیستند حذف می‌شوند.
{ echo "SET FOREIGN_KEY_CHECKS=0;"; sed -z 's/,\n  CONSTRAINT `chk_[^\n]*//g' total_sql.sql; } | $M

$M -e "INSERT INTO regions(id,name,is_active) VALUES(1,'R',1);
INSERT INTO branches(id,branch_name,branch_number,region_id) VALUES(1,'B','1',1);
INSERT INTO contracts(id,organization_name) VALUES(1,'سازمان الف')"
for i in $(seq 1 40); do
  $M -e "INSERT INTO customers_tb(id,customer_name,customer_phone_number,gender,age_group,contract_id,region_id,customer_branch_id)
         VALUES($i,'c$i','0912$(printf '%07d' $i)','آقا','جوان',1,1,1)"
done

for f in contacts_core_schema contacts_import_tables contacts_sync_triggers customers_soft_delete_phone contacts_load customers_fill_region_city \
         scenarios interests interest_campaigns view_region_contacts_permission scenario_permissions contact_reports_permission; do
  echo "install $f"; $M < "$(ls database/migrations/*_$f.sql)"
done
$M < database/checks/contacts_verify.sql

failed=0
for t in tests/contacts/*Test.php; do
  echo "== $t"; php "$t" || failed=1
done
exit $failed
