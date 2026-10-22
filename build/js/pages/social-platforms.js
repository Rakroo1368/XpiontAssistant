(() => {

    const TARGET = '/social-platforms/ajax-handler';

    const OPERATION = {

        PLATFORM_CREATE: 'create_platform',
        PLATFORM_UPDATE: 'update_platform',
        PLATFORM_DELETE: 'delete_platform',

        LINK_CREATE: 'create_link',
        LINK_UPDATE: 'update_link',
        LINK_DELETE: 'delete_link',

        GET_PLATFORMS: 'get_platforms_for_branch',
        GET_LINKS: 'get_links_by_platform',

        ASSIGN_CREATE: 'assign_link_to_branch',
        ASSIGN_DELETE: 'delete_assign'


    };

    // Helpers

    /*
    |--------------------------------------------------------------------------
    | Platform Module
    |--------------------------------------------------------------------------
    */

    const platformModal = document.getElementById('platformModal');
    const platformForm = document.getElementById('platformForm');

    if (platformModal && platformForm) {

        const titleEl = document.getElementById('platformModalTitle');
        const submitBtn = document.getElementById('platformSubmitBtn');

        const idInput = document.getElementById('platformId');
        const nameFaInput = document.getElementById('platformNameFa');
        const nameEnInput = document.getElementById('platformNameEn');
        const iconInput = document.getElementById('platformIcon');
        const statusInput = document.getElementById('platformStatus');

        platformModal.addEventListener('show.bs.modal', function (event) {

            const btn = event.relatedTarget;

            if (!btn) {
                return;
            }

            const mode = btn.dataset.mode || 'create';

            if (mode === 'edit') {

                let data = {};

                try {
                    data = JSON.parse(btn.dataset.platform || '{}');
                } catch (e) { }

                platformForm.dataset.operation = OPERATION.PLATFORM_UPDATE;

                titleEl.textContent = 'ویرایش پلتفرم اجتماعی';
                submitBtn.textContent = 'ذخیره تغییرات';

                idInput.value = data.id || '';
                nameFaInput.value = data.name_fa || '';
                nameEnInput.value = data.name_en || '';
                iconInput.value = data.icon || '';
                statusInput.checked = String(data.is_active) === '1';

            } else {

                platformForm.reset();

                platformForm.dataset.operation = OPERATION.PLATFORM_CREATE;

                titleEl.textContent = 'ایجاد پلتفرم جدید';
                submitBtn.textContent = 'ایجاد';

                idInput.value = '';
                statusInput.checked = true;

            }

        });

        platformForm.addEventListener('submit', async function (e) {

            e.preventDefault();

            submitBtn.disabled = true;

            const result = await Ajax.send(
                TARGET,
                this.dataset.operation,
                createFormData(this)
            );

            submitBtn.disabled = false;

            handleAjaxResult(result, platformModal);

        });

    }

    /*
    |--------------------------------------------------------------------------
    | Delete Platform
    |--------------------------------------------------------------------------
    */

    document.addEventListener('click', async function (e) {

        const btn = e.target.closest('.btn-delete-platform');

        if (!btn) {
            return;
        }

        if (!(await confirmAction(
            'آیا از حذف این پلتفرم مطمئن هستید؟'))
            .isConfirmed) {
            return;
        }
        const result = await Ajax.send(

            TARGET,

            OPERATION.PLATFORM_DELETE,

            createFormData({
                id: btn.dataset.id
            })

        );

        handleAjaxResult(result);

    });
    /*
    |--------------------------------------------------------------------------
    | Link Module
    |--------------------------------------------------------------------------
    */

    const linkModal = document.getElementById('linkModal');
    const linkForm = document.getElementById('linkForm');
    if (linkModal && linkForm) {

        const titleEl = document.getElementById('linkModalTitle');
        const submitBtn = document.getElementById('linkSubmitBtn');
        const shortCodeInput = document.getElementById('linkShortCode');

        const idInput = document.getElementById('linkId');
        const platformInput = document.getElementById('linkPlatformId');
        const valueInput = document.getElementById('linkValue');
        const descriptionInput = document.getElementById('linkBranchTags');
        const statusInput = document.getElementById('linkStatus');

        linkModal.addEventListener('show.bs.modal', function (event) {

            const btn = event.relatedTarget;

            if (!btn) {
                return;
            }

            const mode = btn.dataset.mode || 'create';

            if (mode === 'edit') {

                let data = {};

                try {
                    data = JSON.parse(btn.dataset.link || '{}');
                } catch (e) { }

                linkForm.dataset.operation = OPERATION.LINK_UPDATE;

                titleEl.textContent = 'ویرایش لینک پلتفرم';
                submitBtn.textContent = 'ذخیره تغییرات';

                idInput.value = data.id || '';
                platformInput.value = data.platform_id || '';
                valueInput.value = data.link_value || '';
                shortCodeInput.value = data.short_code || '';
                descriptionInput.value = data.description || '';
                statusInput.checked = String(data.is_active) === '1';

            } else {

                linkForm.reset();

                linkForm.dataset.operation = OPERATION.LINK_CREATE;

                titleEl.textContent = 'ثبت لینک جدید';
                submitBtn.textContent = 'ایجاد';

                idInput.value = '';
                statusInput.checked = true;

            }

        });

        linkForm.addEventListener('submit', async function (e) {

            e.preventDefault();

            submitBtn.disabled = true;

            const result = await Ajax.send(

                TARGET,

                this.dataset.operation,

                createFormData(this)

            );

            submitBtn.disabled = false;

            handleAjaxResult(result, linkModal);

        });

    }

    /*
    |--------------------------------------------------------------------------
    | Delete Link
    |--------------------------------------------------------------------------
    */

    document.addEventListener('click', async function (e) {

        const btn = e.target.closest('.btn-delete-link');

        if (!btn) {
            return;
        }


        if (!(await confirmAction(
            'آیا از حذف این لینک مطمئن هستید؟'))
            .isConfirmed) {
            return;
        }
        const result = await Ajax.send(

            TARGET,

            OPERATION.LINK_DELETE,

            createFormData({
                id: btn.dataset.id
            })

        );

        handleAjaxResult(result);

    });





    /*
    |--------------------------------------------------------------------------
    | Assignment Module
    |--------------------------------------------------------------------------
    */

    const assignModal = document.getElementById('assignModal');
    const assignForm = document.getElementById('assignForm');

    if (assignModal && assignForm) {

        const branchSelect = document.getElementById('assignBranchId');
        const platformSelect = document.getElementById('assignPlatformId');
        const linkSelect = document.getElementById('assignSocialLinkId');
        const submitBtn = document.getElementById('assignSubmitBtn');

        function resetSelect(select, placeholder) {

            select.innerHTML = `<option value="">${placeholder}</option>`;
            select.disabled = true;

        }

        function fillSelect(select, items, placeholder, valueKey, textBuilder) {

            select.innerHTML = `<option value="">${placeholder}</option>`;

            items.forEach(item => {

                const option = document.createElement('option');

                option.value = item[valueKey];
                option.textContent = textBuilder(item);

                select.appendChild(option);

            });

            select.disabled = items.length === 0;

        }

        async function loadPlatforms(branchId) {

            resetSelect(
                platformSelect,
                'در حال بارگذاری پلتفرم‌ها...'
            );

            resetSelect(
                linkSelect,
                'ابتدا پلتفرم را انتخاب کنید...'
            );

            const result = await Ajax.send(

                TARGET,

                OPERATION.GET_PLATFORMS,

                createFormData({
                    branch_id: branchId
                })

            );

            if (!result.success) {

                showError(result.message || 'خطا در دریافت پلتفرم‌ها');

                return;

            }

            fillSelect(

                platformSelect,

                result.data || [],

                'انتخاب کنید...',

                'id',

                item => item.name_fa || item.name_en

            );

        }

        async function loadLinks(platformId, branchId) {

            resetSelect(
                linkSelect,
                'در حال بارگذاری لینک‌ها...'
            );

            const result = await Ajax.send(

                TARGET,

                OPERATION.GET_LINKS,

                createFormData({
                    platform_id: platformId,
                    branch_id: branchId
                })

            );

            if (!result.success) {

                showError(result.message || 'خطا در دریافت لینک‌ها');

                return;

            }

            fillSelect(

                linkSelect,

                result.data || [],

                'انتخاب کنید...',

                'id',

                item => item.link_value

            );

        }

        assignModal.addEventListener('show.bs.modal', function () {

            assignForm.reset();

            resetSelect(
                platformSelect,
                'ابتدا شعبه را انتخاب کنید...'
            );

            resetSelect(
                linkSelect,
                'ابتدا پلتفرم را انتخاب کنید...'
            );

        });

        branchSelect.addEventListener('change', async function () {

            if (!this.value) {

                resetSelect(
                    platformSelect,
                    'ابتدا شعبه را انتخاب کنید...'
                );

                resetSelect(
                    linkSelect,
                    'ابتدا پلتفرم را انتخاب کنید...'
                );

                return;

            }

            await loadPlatforms(this.value);

        });

        platformSelect.addEventListener('change', async function () {

            if (!this.value) {

                resetSelect(
                    linkSelect,
                    'ابتدا پلتفرم را انتخاب کنید...'
                );

                return;

            }

            await loadLinks(
                this.value,
                branchSelect.value
            );

        });

        assignForm.addEventListener('submit', async function (e) {

            e.preventDefault();

            submitBtn.disabled = true;

            const result = await Ajax.send(

                TARGET,

                OPERATION.ASSIGN_CREATE,

                createFormData(this)

            );

            submitBtn.disabled = false;

            handleAjaxResult(result, assignModal);

        });

    }

    /*
    |--------------------------------------------------------------------------
    | Delete Assignment
    |--------------------------------------------------------------------------
    */

    document.addEventListener('click', async function (e) {

        const btn = e.target.closest('.btn-delete-assign');

        if (!btn) {
            return;
        }


        if (!(await confirmAction(
            'آیا از حذف این تخصیص مطمئن هستید؟'))
            .isConfirmed) {
            return;
        }
        const result = await Ajax.send(

            TARGET,

            OPERATION.ASSIGN_DELETE,

            createFormData({

                branch_id: btn.dataset.branchId,

                social_link_id: btn.dataset.socialLinkId

            })

        );

        handleAjaxResult(result);

    });
})();
