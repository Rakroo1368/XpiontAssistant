    /*
============================================
Regions
============================================
*/
    const targetPhpFile = '/Regions-Branches/ajax-handler';

/***************************************************************************
 * Regions
 ***************************************************************************/

const REGION_OPERATIONS = {
    CREATE: 'regions_store',
    UPDATE: 'regions_update',
    DELETE: 'regions_delete',
};

(function () {

    const regionModal =
        new bootstrap.Modal(document.getElementById('regionModal'));

    const regionForm =
        document.getElementById('regionForm');

    const regionId =
        document.getElementById('regionId');

    const regionName =
        document.getElementById('regionName');

    const regionIsActive =
        document.getElementById('regionStatus');

    const regionModalTitle =
        document.getElementById('regionModalTitle');

    const regionSubmitBtn =
        document.getElementById('regionSubmitBtn');


    /*
    ===========================================
    Helpers
    ===========================================
    */

    function resetRegionForm() {

        regionForm.reset();

        regionId.value = '';

        if (regionIsActive) {
            regionIsActive.checked = true;
        }

    }

    function fillRegionForm(region) {

        regionId.value =
            region.id ?? '';

        regionName.value =
            region.name ?? '';

        if (regionIsActive) {

           regionIsActive.checked =
    !!parseInt(region.is_active, 10);

        }

    }

    async function submitRegion(operation) {

        const formData =
            createFormData(regionForm);

        const result =
            await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );

        handleAjaxResult(
            result,
            regionModal
        );

    }

    async function deleteRegion(id, name) {

        const confirmResult =
            await confirmAction(
                `آیا از حذف استان "${name}" مطمئن هستید؟`
            );

        if (!confirmResult.isConfirmed) {
            return;
        }

        const formData =
            createFormData({
                id
            });

        const result =
            await Ajax.send(
                targetPhpFile,
                REGION_OPERATIONS.DELETE,
                formData
            );

        handleAjaxResult(result);

    }


    /*
    ===========================================
    Events
    ===========================================
    */

    document.addEventListener('click', function (e) {

        /*
        -------------------------
        Create
        -------------------------
        */

        let btn =
            e.target.closest('[data-mode="create"]');

        if (
            btn &&
            btn.dataset.bsTarget === '#regionModal'
        ) {

            resetRegionForm();

            regionModalTitle.textContent =
                'ایجاد استان';

            regionSubmitBtn.textContent =
                'ایجاد';

            regionForm.dataset.operation =
                REGION_OPERATIONS.CREATE;

            regionModal.show();

            return;

        }


        /*
        -------------------------
        Edit
        -------------------------
        */

        btn =
            e.target.closest('[data-mode="edit"]');

        if (
            btn &&
            btn.dataset.region
        ) {

            const region =
                JSON.parse(btn.dataset.region);

            fillRegionForm(region);

            regionModalTitle.textContent =
                'ویرایش استان';

            regionSubmitBtn.textContent =
                'ذخیره تغییرات';

            regionForm.dataset.operation =
                REGION_OPERATIONS.UPDATE;

            regionModal.show();

            return;

        }


        /*
        -------------------------
        Delete
        -------------------------
        */

        btn =
            e.target.closest('[data-action="region-delete"]');

        if (btn) {

            deleteRegion(
                btn.dataset.id,
                btn.dataset.name
            );

        }

    });


    regionForm.addEventListener(
        'submit',
        async function (e) {

            e.preventDefault();

            await submitRegion(
                regionForm.dataset.operation
            );

        }
    );

})();



/***************************************************************************
 * Cities
 ***************************************************************************/
const CITY_OPERATIONS = { CREATE: 'cities_store', UPDATE: 'cities_update', DELETE: 'cities_delete' };
(function () {
    const modalElement = document.getElementById('cityModal');
    const form = document.getElementById('cityForm');
    if (!modalElement || !form) return;
    const modal = new bootstrap.Modal(modalElement);
    const idInput = document.getElementById('cityId');
    const nameInput = document.getElementById('cityName');
    const regionInput = document.getElementById('cityRegionId');
    const statusInput = document.getElementById('cityStatus');
    const title = document.getElementById('cityModalTitle');
    const submitButton = document.getElementById('citySubmitBtn');

    function resetForm() {
        form.reset();
        idInput.value = '';
        statusInput.checked = true;
    }
    function fillForm(city) {
        idInput.value = city.id ?? '';
        nameInput.value = city.name ?? '';
        regionInput.value = String(city.region_id ?? '');
        statusInput.checked = Number(city.is_active) === 1;
    }

    document.addEventListener('click', async event => {
        let button = event.target.closest('[data-mode][data-bs-target="#cityModal"]');
        if (button) {
            if (button.dataset.mode === 'edit' && button.dataset.city) {
                fillForm(JSON.parse(button.dataset.city));
                title.textContent = 'ویرایش شهر';
                submitButton.textContent = 'ذخیره تغییرات';
                form.dataset.operation = CITY_OPERATIONS.UPDATE;
            } else {
                resetForm();
                title.textContent = 'افزودن شهر';
                submitButton.textContent = 'ایجاد';
                form.dataset.operation = CITY_OPERATIONS.CREATE;
            }
            return;
        }
        button = event.target.closest('[data-action="city-delete"]');
        if (!button) return;
        const confirmed = await confirmAction(`آیا از حذف شهر "${button.dataset.name}" مطمئن هستید؟`);
        if (!confirmed.isConfirmed) return;
        const result = await Ajax.send(targetPhpFile, CITY_OPERATIONS.DELETE, createFormData({ id: button.dataset.id }));
        handleAjaxResult(result);
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const result = await Ajax.send(targetPhpFile, form.dataset.operation, createFormData(form));
        handleAjaxResult(result, modal);
    });
})();

    /*
    ============================================
    Branches
    ============================================
    */

    const BRANCH_OPERATIONS = {
        CREATE: 'branches_store',
        UPDATE: 'branches_update',
        DELETE: 'branches_delete',
    };

    (function() {

        const branchModal =
            new bootstrap.Modal(document.getElementById('branchModal'));

        const branchForm =
            document.getElementById('branchForm');

        const branchId =
            document.getElementById('branchId');

        const branchName =
            document.getElementById('branchName');

        const branchNumber =
            document.getElementById('branchNumber');

        const branchRegionId =
            document.getElementById('branchRegionId');
        const branchCityId = document.getElementById('branchCityId');
        const cityOptions = branchCityId ? Array.from(branchCityId.options).slice(1) : [];

        function filterBranchCities(selectedId = '') {
            if (!branchCityId) return;
            const regionId = String(branchRegionId.value || '');
            cityOptions.forEach(option => {
                const visible = regionId !== '' && option.dataset.regionId === regionId;
                option.hidden = !visible;
                option.disabled = !visible;
            });
            const selectedOption = cityOptions.find(option => option.value === String(selectedId || branchCityId.value));
            if (selectedOption && selectedOption.dataset.regionId === regionId) {
                branchCityId.value = selectedOption.value;
            } else {
                branchCityId.value = '';
            }
        }
        if (branchCityId) branchRegionId.addEventListener('change', () => filterBranchCities(''));


        const fullName =
            document.getElementById('fullName');

        const address =
            document.getElementById('address');

        const location =
            document.getElementById('location');

        const selectedLocation =
            document.getElementById('selectedLocation');

        const branchModalTitle =
            document.getElementById('branchModalTitle');

        const branchSubmitBtn =
            document.getElementById('branchSubmitBtn');
            const branchSourceServerId =
    document.getElementById('branchSourceServerId');

function resetBranchForm() {
    branchForm.reset();

    branchId.value = '';
    branchSourceServerId.value = '';
    branchRegionId.value = '';
    filterBranchCities('');

    selectedLocation.innerHTML =
        'هنوز موقعیتی انتخاب نشده است';
}

function fillBranchForm(branch) {

    branchId.value =
        branch.id ?? '';

    branchName.value =
        branch.branch_name ?? '';

    branchNumber.value =
        branch.branch_number ?? '';

    branchSourceServerId.value =
        String(branch.source_server_id ?? '');

    branchRegionId.value =
        String(branch.region_id ?? '');
    filterBranchCities(String(branch.city_id ?? ''));

    fullName.value =
        branch.Full_Name ?? '';

    address.value =
        branch.address ?? '';

    location.value =
        branch.location ?? '';

    selectedLocation.innerHTML =
        branch.location
            ? 'مختصات انتخاب شده: ' + branch.location
            : 'هنوز موقعیتی انتخاب نشده است';
}

        async function submitBranch(operation) {

            const formData =
                createFormData(branchForm);

            const result =
                await Ajax.send(
                    targetPhpFile,
                    operation,
                    formData
                );

            handleAjaxResult(
                result,
                branchModal
            );

        }

        async function deleteBranch(id, name) {

            const confirmResult =
                await confirmAction(
                    `آیا از حذف شعبه "${name}" مطمئن هستید؟`
                );

            if (!confirmResult.isConfirmed) {
                return;
            }

            const formData =
                createFormData({
                    id
                });

            const result =
                await Ajax.send(
                    targetPhpFile,
                    BRANCH_OPERATIONS.DELETE,
                    formData
                );

            handleAjaxResult(result);

        }

        /*
        ============================================
        Events
        ============================================
        */

        document.addEventListener('click', function(e) {

            /*
            ----------------------------
            Create
            ----------------------------
            */

            let btn =
                e.target.closest('[data-mode="create"]');

            if (btn && btn.dataset.bsTarget === '#branchModal') {

                resetBranchForm();

                branchModalTitle.textContent =
                    'ایجاد شعبه';

                branchSubmitBtn.textContent =
                    'ایجاد';

                branchForm.dataset.operation =
                    BRANCH_OPERATIONS.CREATE;

                branchModal.show();

                return;

            }

            /*
            ----------------------------
            Edit
            ----------------------------
            */

            btn =
                e.target.closest('[data-mode="edit"]');

            if (btn && btn.dataset.branch) {

                const branch =
                    JSON.parse(btn.dataset.branch);

                fillBranchForm(branch);

                branchModalTitle.textContent =
                    'ویرایش شعبه';

                branchSubmitBtn.textContent =
                    'ذخیره تغییرات';

                branchForm.dataset.operation =
                    BRANCH_OPERATIONS.UPDATE;

                branchModal.show();

                return;

            }

            /*
            ----------------------------
            Delete
            ----------------------------
            */

            btn =
                e.target.closest('[data-action="branch-delete"]');

            if (btn) {

                deleteBranch(
                    btn.dataset.id,
                    btn.dataset.name
                );

            }

        });

        branchForm.addEventListener(
            'submit',
            async function(e) {

                e.preventDefault();

                await submitBranch(
                    branchForm.dataset.operation
                );

            }
        );

    })();

let branchMap = null;
let marker = null;

const branchModalElement =
    document.getElementById('branchModal');

const locationInput =
    document.getElementById('location');

const selectedLocation =
    document.getElementById('selectedLocation');

const showLocationOnMap =
    document.getElementById('showLocationOnMap');


/*
============================================
نمایش نقشه
============================================
*/

branchModalElement.addEventListener(
    'shown.bs.modal',
    function () {

        if (!branchMap) {

            branchMap = L.map('branchMap')
                .setView([35.6892, 51.3890], 6);

            L.tileLayer(
                'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }
            ).addTo(branchMap);


            /*
            ----------------------------
            کلیک روی نقشه
            ----------------------------
            */

            branchMap.on('click', function (e) {

                setLocation(
                    e.latlng.lat,
                    e.latlng.lng,
                    true
                );

            });

        }

        /*
        برای نمایش صحیح نقشه داخل Modal
        */

        setTimeout(function () {

            branchMap.invalidateSize();

        }, 100);


        /*
        اگر قبلاً لوکیشن داشته‌ایم
        روی نقشه نمایش بده
        */

        showExistingLocation();

    }
);


/*
============================================
تنظیم لوکیشن
============================================
*/

function setLocation(lat, lng, moveMap = false) {

    lat = Number(lat);
    lng = Number(lng);

    if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng)
    ) {
        return;
    }

    /*
    محدودیت مختصات جغرافیایی
    */

    if (
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180
    ) {
        return;
    }


    /*
    نمایش با 8 رقم اعشار
    */

    const locationValue =
        lat.toFixed(8) + ',' + lng.toFixed(8);

    locationInput.value =
        locationValue;


    /*
    حذف Marker قبلی
    */

    if (marker) {

        branchMap.removeLayer(marker);

    }


    /*
    ایجاد Marker جدید
    */

    marker =
        L.marker([lat, lng])
            .addTo(branchMap);


    /*
    متن زیر نقشه
    */

    selectedLocation.innerHTML =
        'مختصات انتخاب شده: ' +
        lat.toFixed(8) +
        ' , ' +
        lng.toFixed(8);


    /*
    انتقال نقشه به نقطه انتخاب شده
    */

    if (moveMap && branchMap) {

        branchMap.setView(
            [lat, lng],
            16
        );

    }

}


/*
============================================
خواندن مختصات از Input
============================================
*/

function getCoordinatesFromInput() {

    const value =
        locationInput.value.trim();

    if (!value) {

        return null;

    }


    /*
    فرمت:

    35.689200,51.389000

    */

    const parts =
        value.split(',');


    if (parts.length !== 2) {

        return null;

    }


    const lat =
        Number(parts[0].trim());

    const lng =
        Number(parts[1].trim());


    if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng)
    ) {

        return null;

    }


    if (
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180
    ) {

        return null;

    }


    return {
        lat,
        lng
    };

}


/*
============================================
نمایش مختصات دستی روی نقشه
============================================
*/

showLocationOnMap.addEventListener(
    'click',
    function () {

        const coordinates =
            getCoordinatesFromInput();


        if (!coordinates) {

            alert(
                'مختصات وارد شده صحیح نیست.\n\n' +
                'فرمت صحیح:\n' +
                '35.689200,51.389000'
            );

            return;

        }


        setLocation(
            coordinates.lat,
            coordinates.lng,
            true
        );

    }
);


/*
============================================
اگر کاربر دستی Input را تغییر داد
============================================
*/

locationInput.addEventListener(
    'change',
    function () {

        const coordinates =
            getCoordinatesFromInput();


        if (!coordinates) {

            return;

        }


        setLocation(
            coordinates.lat,
            coordinates.lng,
            true
        );

    }
);


/*
============================================
نمایش لوکیشن موجود هنگام ویرایش
============================================
*/

function showExistingLocation() {

    const value =
        locationInput.value.trim();


    if (!value) {

        selectedLocation.innerHTML =
            'هنوز موقعیتی انتخاب نشده است';

        return;

    }


    const coordinates =
        getCoordinatesFromInput();


    if (!coordinates) {

        selectedLocation.innerHTML =
            'مقدار لوکیشن موجود قابل تشخیص نیست';

        return;

    }


    setLocation(
        coordinates.lat,
        coordinates.lng,
        true
    );

}

/*
============================================
User Region Assignments
============================================
*/
(function () {
    const userSelect = document.getElementById('userRegionUser');
    const options = document.getElementById('userRegionOptions');
    const info = document.getElementById('userRegionInfo');
    const saveButton = document.getElementById('saveUserRegions');
    if (!userSelect || !options || !saveButton) return;

    const assignments = window.UserRegionData?.assignments || {};
    const endpoint = '/Regions-Branches/ajax-handler';

    function applyUser(userId) {
        const selected = (assignments[userId] || []).map(Number);
        options.querySelectorAll('.user-region-checkbox').forEach(box => {
            box.checked = selected.includes(Number(box.value));
        });
        const user = (window.UserRegionData?.users || []).find(item => String(item.id) === String(userId));
        if (userId && user) {
            info.textContent = `استان‌ها تخصیص‌یافته به ${user.name}: ${selected.length} استان`;
            info.classList.remove('d-none');
        } else {
            info.classList.add('d-none');
        }
        saveButton.disabled = !userId;
    }

    userSelect.addEventListener('change', () => applyUser(userSelect.value));

    options.addEventListener('change', event => {
        if (event.target.matches('.user-region-checkbox') && userSelect.value) {
            const count = options.querySelectorAll('.user-region-checkbox:checked').length;
            const user = (window.UserRegionData?.users || []).find(item => String(item.id) === String(userSelect.value));
            info.textContent = `استان‌ها انتخاب‌شده برای ${user?.name || 'کاربر'}: ${count} استان`;
        }
    });

    saveButton.addEventListener('click', async () => {
        const userId = userSelect.value;
        if (!userId) return;
        const formData = new FormData();
        formData.append('_csrf_token', document.querySelector('input[name="_csrf_token"]')?.value || '');
        formData.append('user_id', userId);
        options.querySelectorAll('.user-region-checkbox:checked').forEach(box => {
            formData.append('regions[]', box.value);
        });

        saveButton.disabled = true;
        const result = await Ajax.send(endpoint, 'update_user_regions', formData);
        handleAjaxResult(result, null, false);
        saveButton.disabled = false;
        if (result.success) {
            assignments[userId] = [...options.querySelectorAll('.user-region-checkbox:checked')]
                .map(box => Number(box.value));
            applyUser(userId);
        }
    });
})();
