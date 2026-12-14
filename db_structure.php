<?php

declare(strict_types=1);

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

// Developer-only tool: never reachable without a full-system-access login (the file is web-accessible).
require_login();
if (!function_exists('has_full_system_access') || !has_full_system_access()) {
    http_response_code(403);
    exit('Forbidden');
}

global $mysqli;

if (!isset($mysqli) || !($mysqli instanceof mysqli)) {
    exit('اتصال MySQLi در bootstrap پیدا نشد.');
}

try {
    // نام دیتابیس فعال
    $dbResult = $mysqli->query('SELECT DATABASE()');
    $database = $dbResult->fetch_row()[0] ?? null;

    if (!$database) {
        exit('هیچ دیتابیسی برای اتصال فعلی انتخاب نشده است.');
    }

    // دریافت جدول‌ها و Viewها
    $tables = fetch_all(
        "SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_ROWS
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = ?
         ORDER BY TABLE_NAME",
        [$database]
    );

    $output = [];
    $output[] = '-- Database: ' . $database;
    $output[] = '-- Generated: ' . date('Y-m-d H:i:s');
    $output[] = '-- No data rows are exported.';
    $output[] = '';

    foreach ($tables as $table) {
        $tableName = $table['TABLE_NAME'];
        $tableType = $table['TABLE_TYPE'];

        $output[] = '';
        $output[] = '-- ========================================';
        $output[] = '-- Object: ' . $tableName;
        $output[] = '-- Type: ' . $tableType;
        $output[] = '-- ========================================';

        // نام امن جدول
        $safeName = '`' . str_replace('`', '``', $tableName) . '`';

        if ($tableType === 'VIEW') {
            $output[] = '-- View definition is not included in this version.';
        } else {
            $createResult = $mysqli->query(
                'SHOW CREATE TABLE ' . $safeName
            );

            $createRow = $createResult->fetch_assoc();

            if ($createRow && isset($createRow['Create Table'])) {
                $output[] = $createRow['Create Table'] . ';';
            }
        }

        $output[] = '';
        $output[] = '-- Columns:';

        $columns = fetch_all(
            "SELECT
                COLUMN_NAME,
                COLUMN_TYPE,
                IS_NULLABLE,
                COLUMN_DEFAULT,
                COLUMN_KEY,
                EXTRA,
                COLUMN_COMMENT
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY ORDINAL_POSITION",
            [$database, $tableName]
        );

        foreach ($columns as $column) {
            $output[] = '-- ' . implode(' | ', [
                $column['COLUMN_NAME'],
                $column['COLUMN_TYPE'],
                'Nullable=' . $column['IS_NULLABLE'],
                'Key=' . $column['COLUMN_KEY'],
                'Default=' . var_export(
                    $column['COLUMN_DEFAULT'],
                    true
                ),
                'Extra=' . $column['EXTRA'],
                'Comment=' . $column['COLUMN_COMMENT']
            ]);
        }

        // ایندکس‌ها
        $indexes = fetch_all(
            "SELECT
                INDEX_NAME,
                COLUMN_NAME,
                NON_UNIQUE,
                SEQ_IN_INDEX
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY INDEX_NAME, SEQ_IN_INDEX",
            [$database, $tableName]
        );

        $output[] = '';
        $output[] = '-- Indexes:';

        foreach ($indexes as $index) {
            $output[] = '-- ' . implode(' | ', [
                $index['INDEX_NAME'],
                $index['COLUMN_NAME'] ?? '',
                'Unique=' . ((int) $index['NON_UNIQUE'] === 0 ? 'YES' : 'NO'),
                'Sequence=' . $index['SEQ_IN_INDEX']
            ]);
        }

        // ارتباط‌های Foreign Key
        $foreignKeys = fetch_all(
            "SELECT
                COLUMN_NAME,
                CONSTRAINT_NAME,
                REFERENCED_TABLE_NAME,
                REFERENCED_COLUMN_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION",
            [$database, $tableName]
        );

        $output[] = '';
        $output[] = '-- Foreign Keys:';

        foreach ($foreignKeys as $fk) {
            $output[] = '-- ' . implode(' -> ', [
                $fk['COLUMN_NAME'],
                $fk['REFERENCED_TABLE_NAME'],
                $fk['REFERENCED_COLUMN_NAME']
            ]) . ' | Constraint=' . $fk['CONSTRAINT_NAME'];
        }

        $output[] = '';
    }

    $sqlText = implode("\n", $output);
} catch (Throwable $e) {
    error_log('DB structure export failed: ' . $e->getMessage());
    http_response_code(500);
    exit('خطا در استخراج ساختار دیتابیس. فایل لاگ پروژه را بررسی کن.');
}
?>
<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ساختار دیتابیس</title>
    <style>
    body {
        font-family: Tahoma, Arial, sans-serif;
        margin: 24px;
        background: #f3f4f6;
    }

    main {
        max-width: 1200px;
        margin: auto;
        padding: 24px;
        background: white;
        border-radius: 10px;
    }

    textarea {
        box-sizing: border-box;
        width: 100%;
        min-height: 65vh;
        direction: ltr;
        text-align: left;
        font: 13px Consolas, monospace;
    }

    button {
        padding: 10px 18px;
        margin: 10px 0;
        cursor: pointer;
    }
    </style>
</head>

<body>
    <main>
        <h2>ساختار دیتابیس</h2>

        <p>
            نام دیتابیس:
            <strong><?= htmlspecialchars($database, ENT_QUOTES, 'UTF-8') ?></strong>
            <br>
            تعداد جدول‌ها و Viewها: <?= count($tables) ?>
        </p>

        <button type="button" onclick="copyStructure()">
            کپی ساختار
        </button>

        <button type="button" onclick="downloadStructure()">
            دریافت فایل متنی
        </button>

        <textarea id="structure" readonly><?= htmlspecialchars(
                                                $sqlText,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?></textarea>
    </main>

    <script>
    function copyStructure() {
        const field = document.getElementById('structure');

        field.select();
        field.setSelectionRange(0, field.value.length);

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(field.value)
                .then(() => alert('ساختار کپی شد.'))
                .catch(() => {
                    document.execCommand('copy');
                    alert('ساختار کپی شد.');
                });
        } else {
            document.execCommand('copy');
            alert('ساختار کپی شد.');
        }
    }

    function downloadStructure() {
        const text = document.getElementById('structure').value;
        const blob = new Blob([text], {
            type: 'text/plain;charset=utf-8'
        });

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = 'database_structure.sql';
        link.click();

        URL.revokeObjectURL(url);
    }
    </script>
</body>

</html>