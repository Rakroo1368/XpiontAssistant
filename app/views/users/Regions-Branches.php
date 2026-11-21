<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/Regions-Branches.css" />



<?php if (can('manage_regions')): ?>

    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت استان‌ها
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#regionModal"
                data-mode="create">

                افزودن استان

            </button>

        </div>

        <div class="card-body p-0">

            <div class="mb-3">

                <input type="text" id="regionsSearch" class="form-control" placeholder="جستجوی استان ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="regionsTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>نام استان</th>

                            <th style="width:120px">وضعیت</th>

                            <th style="width:220px" class="text-end">

                                عملیات

                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($regionsRows as $index => $region): ?>

                            <?php

                            $regionJson = htmlspecialchars(
                                json_encode([
                                    'id' => (int)$region['id'],
                                    'name' => $region['name'],
                                    'is_active' => (int)$region['is_active']
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>

                                    <?= htmlspecialchars($region['name']) ?>

                                </td>

                                <td>

                                    <?php if ((int)$region['is_active'] === 1): ?>

                                        <span class="badge bg-success">

                                            فعال

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-danger">

                                            غیرفعال

                                        </span>

                                    
    
<?php endif; ?>

                                </td>

                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">

                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#regionModal" data-mode="edit" data-region='<?= $regionJson ?>'>

                                            ویرایش

                                        </button>

                                        <button type="button" class="btn btn-outline-danger" data-action="region-delete"
                                            data-id="<?= $region['id'] ?>" data-name="<?= htmlspecialchars($region['name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="regionsPagination" class="mt-3"></div>

        </div>

    </div>


    <form id="regionActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" name="id" id="actionRegionId">

    </form>



    <div class="modal fade" id="regionModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="regionForm" method="post">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <div class="modal-header">

                        <h5 id="regionModalTitle">

                            ایجاد استان

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">

                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="regionId" name="id">

                        <div class="mb-3">

                            <label class="form-label">

                                نام استان

                            </label>

                            <input type="text" class="form-control" id="regionName" name="name" required>

                        </div>

                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="regionStatus" name="is_active" value="1"
                                checked>

                            <label class="form-check-label" for="regionStatus">

                                فعال باشد

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="regionSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<div class="card mt-4 mb-4" id="citiesCard">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div class="fw-bold">مدیریت شهرها</div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#cityModal" data-mode="create">افزودن شهر</button>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <input type="text" id="citiesSearch" class="form-control" placeholder="جستجوی شهر یا استان ...">
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="citiesTable">
                <thead class="table-light"><tr><th>#</th><th>استان</th><th>شهر</th><th>وضعیت</th><th class="text-end">عملیات</th></tr></thead>
                <tbody>
                <?php foreach ($citiesRows as $index => $city): ?>
                    <?php $cityJson = htmlspecialchars(json_encode([
                        'id' => (int)$city['id'], 'name' => $city['name'],
                        'region_id' => (int)$city['region_id'], 'is_active' => (int)$city['is_active']
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($city['region_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($city['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$city['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#cityModal" data-mode="edit" data-city='<?= $cityJson ?>'>ویرایش</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-action="city-delete" data-id="<?= (int)$city['id'] ?>" data-name="<?= htmlspecialchars($city['name'], ENT_QUOTES, 'UTF-8') ?>">حذف</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="citiesPagination" class="mt-3"></div>
    </div>
</div>

<div class="modal fade" id="cityModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="cityForm" method="post">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" id="cityId">
                <div class="modal-header"><h5 id="cityModalTitle">افزودن شهر</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label" for="cityRegionId">استان</label>
                    <select class="form-select mb-3" id="cityRegionId" name="region_id" required>
                        <option value="">انتخاب استان</option>
                        <?php foreach ($regionsRows as $region): ?>
                            <?php if ((int)$region['is_active'] === 1): ?>
                                <option value="<?= (int)$region['id'] ?>"><?= htmlspecialchars($region['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label" for="cityName">نام شهر</label>
                    <input class="form-control mb-3" id="cityName" name="name" maxlength="120" required>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="cityStatus" name="is_active" value="1" checked><label class="form-check-label" for="cityStatus">فعال باشد</label></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button type="submit" class="btn btn-primary" id="citySubmitBtn">ذخیره</button></div>
            </form>
        </div>
    </div>
</div>

<div class="card mt-4 mb-4" id="userRegionsCard">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="fw-bold">تخصیص استان‌ها مجاز به کاربران</div>
            <small class="text-muted">دسترسی استانی مستقل از دسترسی شعب است.</small>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="userRegionUser" class="form-label">انتخاب کاربر</label>
                <select class="form-select" id="userRegionUser">
                    <option value="">-- انتخاب کاربر --</option>
                    <?php foreach ($usersRows as $user): ?>
                        <option value="<?= (int)$user['id'] ?>"><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="userRegionInfo" class="alert alert-light border d-none"></div>
            <div id="userRegionOptions" class="row g-2">
                <?php foreach ($regionsRows as $region): ?>
                    <div class="col-12 col-sm-6 col-lg-4">
                        <label class="border rounded p-3 d-flex align-items-center gap-2 h-100">
                            <input type="checkbox" class="form-check-input user-region-checkbox mt-0" value="<?= (int)$region['id'] ?>">
                            <span><?= htmlspecialchars($region['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!(int)$region['is_active']): ?><span class="badge bg-secondary ms-auto">غیرفعال</span><?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-primary" id="saveUserRegions" disabled>ذخیره استان‌های کاربر</button>
            </div>
        </div>
    </div>


<?php endif; ?>


<?php if (can('manage_branches')): ?>
    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت شعب
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#branchModal"
                data-mode="create">

                افزودن شعبه

            </button>

        </div>

        <div class="card-body p-0">
            <div class="mb-3">

                <input type="text" id="branchesSearch" class="form-control" placeholder="جستجوی واحد ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="branchesTable">

                    <thead class="table-light">

                        <tr>

                            <th>#</th>
                            <th>نام شعبه</th>
                            <th>شماره شعبه</th>
                            <th>استان</th>
                            <th>شهر</th>
                            <th>نام کامل</th>
                            <th>آدرس</th>
                            <th>لوکیشن</th>
                            <th class="text-end">عملیات</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($branchesRows as $index => $branch): ?>

                            <?php

                            $branchJson = htmlspecialchars(
                                json_encode([
                                    'id' => $branch['id'],
                                    'branch_name' => $branch['branch_name'],
                                    'branch_number' => $branch['branch_number'],
                                    'source_server_id' => $branch['source_server_id'],
                                    'address' => $branch['address'],
                                    'location' => $branch['location'],
                                    'Full_Name' => $branch['Full_Name'],
                                    'region_id' => $branch['region_id'],
                                    'city_id' => $branch['city_id']
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td><?= htmlspecialchars($branch['branch_name']) ?></td>

                                <td><?= htmlspecialchars($branch['branch_number']) ?></td>

                                <td><?= htmlspecialchars($branch['region_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($branch['city_name'] ?? '-') ?></td>

                                <td><?= htmlspecialchars($branch['Full_Name']) ?></td>

                                <td><?= htmlspecialchars($branch['address']) ?></td>

                                <td>
                                    <?php
                                    $location = trim($branch['location'] ?? '');
                                    $coords = array_map('trim', explode(',', $location));

                                    if (
                                        count($coords) === 2 &&
                                        is_numeric($coords[0]) &&
                                        is_numeric($coords[1])
                                    ) {

                                        $lat = $coords[0];
                                        $lng = $coords[1];

                                        $googleMapUrl =
                                            "https://www.google.com/maps?q=" .
                                            rawurlencode($lat . ',' . $lng);
                                    ?>
                                        <a href="<?= htmlspecialchars($googleMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                                            rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                                            مشاهده
                                        </a>
                                    <?php
                                    }
                                    ?>


                                </td>

                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">

                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#branchModal" data-mode="edit" data-branch='<?= $branchJson ?>'>

                                            ویرایش

                                        </button>

                                        <button type="button" class="btn btn-outline-danger" data-action="branch-delete"
                                            data-id="<?= $branch['id'] ?>"
                                            data-name="<?= htmlspecialchars($branch['branch_name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="branchesPagination" class="mt-3"></div>

        </div>

    </div>
    <form id="branchActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" name="id" id="actionBranchId">

    </form>

    <div class="modal fade" id="branchModal">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <form id="branchForm" method="post">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <!-- Header -->
                    <div class="modal-header">

                        <h5 id="branchModalTitle">
                            ایجاد شعبه
                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">
                        </button>

                    </div>

                    <!-- Body - Scrollable -->
                    <div class="modal-body">

                        <input type="hidden" id="branchId" name="id">

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    نام شعبه
                                </label>

                                <input type="text" class="form-control" id="branchName" name="branch_name" required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    شماره شعبه
                                </label>

                                <input type="text" class="form-control" id="branchNumber" name="branch_number" required>

                            </div>
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    مرکز تماس
                                </label>

                                <select class="form-select" id="branchSourceServerId" name="source_server_id">
                                    <option value="">
                                        انتخاب مرکز تماس
                                    </option>

                                    <?php foreach ($sourceServersRows as $server): ?>

                                        <?php if ((int)$server['is_active'] === 1): ?>

                                            <option value="<?= (int)$server['id'] ?>">
                                                <?= htmlspecialchars($server['name']) ?>
                                                <?php if (!empty($server['code'])): ?>
                                                    (<?= htmlspecialchars($server['code']) ?>)
                                                <?php endif; ?>
                                            </option>

                                        <?php endif; ?>

                                    <?php endforeach; ?>

                                </select>

                            </div>
                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    استان
                                </label>

                                <select class="form-select" id="branchRegionId" name="region_id">

                                    <option value="">
                                        انتخاب استان
                                    </option>

                                    <?php foreach ($regionsRows as $region): ?>

                                        <option value="<?= $region['id'] ?>">
                                            <?= htmlspecialchars($region['name']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="branchCityId">شهر</label>
                                <select class="form-select" id="branchCityId" name="city_id" required>
                                    <option value="">ابتدا استان را انتخاب کنید</option>
                                    <?php foreach ($citiesRows as $city): ?>
                                        <?php if ((int)$city['is_active'] === 1): ?>
                                            <option value="<?= (int)$city['id'] ?>" data-region-id="<?= (int)$city['region_id'] ?>">
                                                <?= htmlspecialchars($city['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    نام کامل شعبه
                                </label>

                                <input type="text" class="form-control" id="fullName" name="Full_Name">

                            </div>

                            <div class="col-12 mb-3">

                                <label class="form-label">
                                    آدرس
                                </label>

                                <textarea class="form-control" id="address" name="address" rows="2"></textarea>

                            </div>

                            <!-- Location -->
                            <div class="col-12 mb-3">

                                <label class="form-label">
                                    موقعیت مکانی
                                </label>

                                <div class="input-group">

                                    <input type="text" class="form-control" id="location" name="location"
                                        placeholder="مثال: 35.689200,51.389000" autocomplete="off">

                                    <button type="button" class="btn btn-outline-primary" id="showLocationOnMap">

                                        نمایش روی نقشه

                                    </button>

                                </div>

                                <small class="text-muted">
                                    می‌توانید مختصات را به صورت دستی وارد کنید یا روی نقشه کلیک کنید.
                                </small>

                            </div>

                            <!-- Map -->
                            <div class="col-12">

                                <div id="branchMap" style="
                                    height:350px;
                                    width:100%;
                                    border-radius:10px;
                                 ">
                                </div>

                                <div class="mt-2 text-muted" id="selectedLocation">

                                    هنوز موقعیتی انتخاب نشده است

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- Footer -->
                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="branchSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


<?php endif ?>

<link rel="stylesheet" href="<?= BASE_URL ?>build/css/leaflet.css">
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
<script src="<?= BASE_URL ?>build/js/leaflet.js"></script>
<script src="<?= BASE_URL ?>build/js/ClientTable.js"></script>

<script>
    const regionsTable = new ClientTable({

        table: '#regionsTable',

        pageSize: 10,

        paginationContainer: '#regionsPagination'

    });

    regionsTable.init();
    document
        .getElementById('regionsSearch')
        .addEventListener('input', function() {

            regionsTable.filter(this.value);

        });

    const citiesTable = new ClientTable({
        table: '#citiesTable',
        pageSize: 20,
        paginationContainer: '#citiesPagination'
    });

    citiesTable.init();
    document
        .getElementById('citiesSearch')
        .addEventListener('input', function() {
            citiesTable.filter(this.value);
        });

    const branchesTable = new ClientTable({

        table: '#branchesTable',

        pageSize: 10,

        paginationContainer: '#branchesPagination'

    });

    branchesTable.init();
    document
        .getElementById('branchesSearch')
        .addEventListener('input', function() {

            branchesTable.filter(this.value);

        });
</script>
<script>
window.UserRegionData = {
    assignments: <?= json_encode($userRegionMap, JSON_UNESCAPED_UNICODE) ?>,
    users: <?= json_encode(array_map(static function ($user) {
        return ['id' => (int)$user['id'], 'name' => $user['full_name']];
    }, $usersRows), JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script src="<?= BASE_URL ?>build/js/pages/Regions-Branches.js"></script>