<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/DashboardService.php';

/**
 * نمایش داشبوردها (بر اساس نقش) و مدیریت آن‌ها (permission: manage_dashboards).
 */
class DashboardsController
{
    private mysqli $db;

    public function __construct($mysqli)
    {
        $this->db = $mysqli;
    }

    /* ------------------------------------------------------------------ نمایش */

    /** از DashboardController::index صدا زده می‌شود؛ اگر کاربر داشبوردی نداشته باشد false برمی‌گرداند. */
    public function tryRender(): bool
    {
        $svc = new DashboardService($this->db);
        $dashboards = $svc->dashboardsForUser();
        if (!$dashboards) return false;
        $this->render($svc, $dashboards);
        return true;
    }

    public function index(): void
    {
        require_login();
        if (!$this->tryRender()) {
            header('Location: /dashboard');
        }
    }

    private function render(DashboardService $svc, array $dashboards): void
    {
        $current = $this->pick($dashboards, (string)($_GET['d'] ?? ''));
        [$jy, $jm] = $this->requestedMonth();
        $branches = $svc->accessibleBranches();
        $branchId = $this->requestedBranch($branches);
        $widgets = DashboardService::widgetsOf($current);

        $prev = $jm === 1 ? [$jy - 1, 12] : [$jy, $jm - 1];
        $next = $jm === 12 ? [$jy + 1, 1] : [$jy, $jm + 1];
        $showLegacy = function_exists('can') && can(['view_customers', 'view_orders', 'view_contact_bank']);
        $isManager = $svc->isManager();
        $dashJson = [
            'dataUrl' => '/dashboards/data?' . http_build_query(['d' => $current['slug'], 'jy' => $jy, 'jm' => $jm, 'branch' => $branchId ?? '']),
            'widgets' => $widgets,
        ];

        $user_info = current_user();
        $NAV = (string)$current['title'];
        require BASE_PATH . '/app/views/dashboards/view.php';
    }

    public function data(): void
    {
        require_login();
        header('Cache-Control: no-store');
        $svc = new DashboardService($this->db);
        $dashboards = $svc->dashboardsForUser();
        $current = $dashboards ? $this->pick($dashboards, (string)($_GET['d'] ?? '')) : null;
        if (!$current) {
            json_response(['success' => false, 'message' => 'داشبورد در دسترس نیست.'], 403);
        }

        [$jy, $jm] = $this->requestedMonth();
        $branchId = $this->requestedBranch($svc->accessibleBranches());
        $keys = array_column(DashboardService::widgetsOf($current), 'key');
        json_response(['success' => true] + $svc->build($keys, $jy, $jm, $branchId));
    }

    private function pick(array $dashboards, string $slug): array
    {
        foreach ($dashboards as $dashboard) {
            if ($dashboard['slug'] === $slug) return $dashboard;
        }
        return $dashboards[0];
    }

    private function requestedMonth(): array
    {
        [$cy, $cm] = DashboardService::currentJalaliMonth();
        $jy = (int)($_GET['jy'] ?? $cy);
        $jm = (int)($_GET['jm'] ?? $cm);
        if ($jy < $cy - 6 || $jy > $cy + 2) $jy = $cy;
        if ($jm < 1 || $jm > 12) $jm = $cm;
        return [$jy, $jm];
    }

    /** شعبه‌ی انتخابی فقط در صورتی معتبر است که جزو شعب مجاز کاربر باشد. */
    private function requestedBranch(array $branches): ?int
    {
        $raw = $_GET['branch'] ?? '';
        if ($raw === '' || !ctype_digit((string)$raw)) return null;
        foreach ($branches as $branch) {
            if ((int)$branch['id'] === (int)$raw) return (int)$raw;
        }
        return null;
    }

    /* ------------------------------------------------------------------ مدیریت */

    public function manage(): void
    {
        require_login();
        abort_if_cannot('manage_dashboards');
        $dashboards = $this->rows(
            "SELECT d.*, GROUP_CONCAT(r.role_name ORDER BY r.role_name SEPARATOR '، ') AS role_names
             FROM dashboards d
             LEFT JOIN dashboard_roles dr ON dr.dashboard_id = d.id
             LEFT JOIN roles r ON r.id = dr.role_id
             GROUP BY d.id ORDER BY d.sort_order, d.id"
        );
        $user_info = current_user();
        $NAV = 'مدیریت داشبوردها';
        require BASE_PATH . '/app/views/dashboards/manage.php';
    }

    public function edit(): void
    {
        require_login();
        abort_if_cannot('manage_dashboards');
        $id = (int)($_GET['id'] ?? 0);
        $dashboard = $id > 0 ? ($this->rows('SELECT * FROM dashboards WHERE id = ? LIMIT 1', [$id])[0] ?? null) : null;
        if ($id > 0 && !$dashboard) {
            set_flash('error', 'داشبورد پیدا نشد.');
            header('Location: /dashboards/manage');
            exit;
        }

        $roles = $this->rows('SELECT id, role_name FROM roles WHERE is_active = 1 ORDER BY role_name');
        $selectedRoles = $dashboard
            ? array_map('intval', array_column($this->rows('SELECT role_id FROM dashboard_roles WHERE dashboard_id = ?', [$id]), 'role_id'))
            : [];
        $selectedWidgets = [];
        foreach ($dashboard ? DashboardService::widgetsOf($dashboard) : [] as $index => $widget) {
            $selectedWidgets[$widget['key']] = ['w' => $widget['w'], 'order' => ($index + 1) * 10];
        }
        $catalog = DashboardRegistry::all();
        $user_info = current_user();
        $NAV = $dashboard ? 'ویرایش داشبورد' : 'داشبورد جدید';
        require BASE_PATH . '/app/views/dashboards/edit.php';
    }

    public function save(): void
    {
        require_login();
        abort_if_cannot('manage_dashboards');
        verify_csrf();

        $id = (int)($_POST['id'] ?? 0);
        $back = '/dashboards/manage/edit' . ($id > 0 ? '?id=' . $id : '');
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 150) {
            set_flash('error', 'عنوان داشبورد الزامی است (حداکثر ۱۵۰ کاراکتر).');
            header('Location: ' . $back);
            exit;
        }

        $widgets = [];
        foreach (DashboardRegistry::all() as $key => $meta) {
            $row = $_POST['widgets'][$key] ?? null;
            if (!is_array($row) || empty($row['enabled'])) continue;
            $w = (int)($row['w'] ?? $meta['w']);
            $widgets[] = ['key' => $key, 'w' => isset(DashboardRegistry::WIDTHS[$w]) ? $w : $meta['w'], 'order' => (int)($row['order'] ?? 0)];
        }
        if (!$widgets) {
            set_flash('error', 'حداقل یک ویجت برای داشبورد انتخاب کنید.');
            header('Location: ' . $back);
            exit;
        }
        usort($widgets, static fn(array $a, array $b): int => $a['order'] <=> $b['order']);
        $widgetsJson = json_encode(array_map(static fn(array $w): array => ['key' => $w['key'], 'w' => $w['w']], $widgets), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $description = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 500);
        $sortOrder = (int)($_POST['sort_order'] ?? 100);
        $isActive = empty($_POST['is_active']) ? 0 : 1;
        $roleIds = array_values(array_unique(array_map('intval', (array)($_POST['role_ids'] ?? []))));
        if ($roleIds) {
            $valid = $this->rows('SELECT id FROM roles WHERE id IN (' . implode(',', array_fill(0, count($roleIds), '?')) . ')', $roleIds);
            $roleIds = array_map('intval', array_column($valid, 'id'));
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);

        $this->db->begin_transaction();
        try {
            if ($id > 0) {
                $this->run(
                    'UPDATE dashboards SET title = ?, description = ?, widgets_json = ?, sort_order = ?, is_active = ?, updated_by = ? WHERE id = ?',
                    [$title, $description, $widgetsJson, $sortOrder, $isActive, $userId, $id]
                );
            } else {
                $stmt = $this->run(
                    'INSERT INTO dashboards (slug, title, description, widgets_json, sort_order, is_active, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->uniqueSlug((string)($_POST['slug'] ?? '')), $title, $description, $widgetsJson, $sortOrder, $isActive, $userId, $userId]
                );
                $id = (int)$stmt->insert_id;
            }

            $this->run('DELETE FROM dashboard_roles WHERE dashboard_id = ?', [$id]);
            foreach ($roleIds as $roleId) {
                $this->run('INSERT INTO dashboard_roles (dashboard_id, role_id) VALUES (?, ?)', [$id, $roleId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('[DashboardsController::save] ' . $e->getMessage());
            set_flash('error', 'ذخیره‌ی داشبورد انجام نشد.');
            header('Location: ' . $back);
            exit;
        }

        set_flash('success', 'داشبورد ذخیره شد.');
        header('Location: /dashboards/manage');
        exit;
    }

    public function delete(): void
    {
        require_login();
        abort_if_cannot('manage_dashboards');
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->run('DELETE FROM dashboards WHERE id = ?', [$id]);
            set_flash('success', 'داشبورد حذف شد.');
        }
        header('Location: /dashboards/manage');
        exit;
    }

    /* ------------------------------------------------------------------ کمک‌ها */

    private function uniqueSlug(string $input): string
    {
        $base = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($input)), '-');
        if ($base === '') $base = 'dashboard-' . substr(bin2hex(random_bytes(4)), 0, 6);
        $base = substr($base, 0, 70);
        $slug = $base;
        for ($i = 2; $this->rows('SELECT id FROM dashboards WHERE slug = ? LIMIT 1', [$slug]); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    private function run(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException($this->db->error);
        if ($params) {
            $types = '';
            foreach ($params as $value) $types .= is_int($value) ? 'i' : 's';
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) throw new RuntimeException($stmt->error);
        return $stmt;
    }

    private function rows(string $sql, array $params = []): array
    {
        $stmt = $this->run($sql, $params);
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}
