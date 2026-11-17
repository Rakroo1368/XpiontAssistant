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
                `آیا از حذف منطقه "${name}" مطمئن هستید؟`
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
                'ایجاد منطقه';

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
                'ویرایش منطقه';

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
            info.textContent = `مناطق تخصیص‌یافته به ${user.name}: ${selected.length} منطقه`;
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
            info.textContent = `مناطق انتخاب‌شده برای ${user?.name || 'کاربر'}: ${count} منطقه`;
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
