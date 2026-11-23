(() => {

    const TARGET = '/social-platforms/ajax-handler';

    const OPERATION = {

        PLATFORM_CREATE: 'create_platform',
        PLATFORM_UPDATE: 'update_platform',
        PLATFORM_DELETE: 'delete_platform',

        LINK_CREATE: 'create_link',
        LINK_UPDATE: 'update_link',
        LINK_DELETE: 'delete_link',

        GET_LINKS: 'get_links_by_platform',
        GET_BRANCHES: 'get_branches_without_platform_link',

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
        const platformSelect = document.getElementById('assignPlatformId');
        const linkSelect = document.getElementById('assignSocialLinkId');
        const branchElement = document.getElementById('assignBranchIds');
        const emptyBranchesEl = document.getElementById('assignBranchesEmpty');
        const submitBtn = document.getElementById('assignSubmitBtn');
        const selectAllBtn = document.getElementById('assignSelectAllBranches');
        const clearBranchesBtn = document.getElementById('assignClearBranches');

        // Searchable multi-select, consistent with the SMS template branch selector.
        const branchSelect = typeof TomSelect !== 'undefined'
            ? new TomSelect(branchElement, {
                plugins: ['remove_button'],
                create: false,
                persist: false,
                hidePlaceholder: true,
                closeAfterSelect: false,
                placeholder: 'جستجو و انتخاب شعب...'
            })
            : null;

        function resetSelect(select, placeholder) {
            select.innerHTML = '';
            const option = document.createElement('option');
            option.value = '';
            option.textContent = placeholder;
            select.appendChild(option);
            select.disabled = true;
        }

        function fillSelect(select, items, placeholder, valueKey, textBuilder) {
            resetSelect(select, placeholder);
            items.forEach(item => {
                const option = document.createElement('option');
                option.value = item[valueKey];
                option.textContent = textBuilder(item);
                select.appendChild(option);
            });
            select.disabled = items.length === 0;
        }

        function updateBranchActions() {
            const hasBranches = branchSelect
                ? Object.keys(branchSelect.options).some(value => value !== '')
                : branchElement.options.length > 0;
            const selectedCount = branchSelect
                ? branchSelect.items.length
                : branchElement.selectedOptions.length;

            submitBtn.disabled = selectedCount === 0;
            if (selectAllBtn) selectAllBtn.disabled = !hasBranches;
            if (clearBranchesBtn) clearBranchesBtn.disabled = selectedCount === 0;
        }

        function resetBranches() {
            if (branchSelect) {
                branchSelect.clear(true);
                branchSelect.clearOptions();
                branchSelect.disable();
            } else {
                branchElement.innerHTML = '';
                branchElement.disabled = true;
            }

            emptyBranchesEl.hidden = true;
            submitBtn.disabled = true;
            if (selectAllBtn) selectAllBtn.disabled = true;
            if (clearBranchesBtn) clearBranchesBtn.disabled = true;
        }

        async function loadLinks(platformId) {
            resetSelect(linkSelect, 'در حال بارگذاری لینک‌ها...');
            const result = await Ajax.send(TARGET, OPERATION.GET_LINKS, createFormData({ platform_id: platformId }));

            if (!result.success) {
                resetSelect(linkSelect, 'دریافت لینک‌ها ناموفق بود.');
                showError(result.message || 'خطا در دریافت لینک‌ها');
                return;
            }

            fillSelect(
                linkSelect,
                result.data || [],
                result.data && result.data.length ? 'لینک موردنظر را انتخاب کنید...' : 'برای این پلتفرم لینک فعالی ثبت نشده است.',
                'id',
                item => item.link_value
            );
        }

        async function loadEligibleBranches(platformId) {
            resetBranches();
            const result = await Ajax.send(TARGET, OPERATION.GET_BRANCHES, createFormData({ platform_id: platformId }));

            if (!result.success) {
                resetBranches();
                showError(result.message || 'خطا در دریافت فهرست شعب');
                return;
            }

            const branches = result.data || [];
            if (branchSelect) {
                branchSelect.clear(true);
                branchSelect.clearOptions();
                branchSelect.addOptions(branches.map(branch => ({
                    value: String(branch.id),
                    text: branch.branch_name
                })));
                branchSelect.refreshOptions(false);
                if (branches.length) branchSelect.enable();
                else branchSelect.disable();
            } else {
                branchElement.innerHTML = '';
                branches.forEach(branch => {
                    const option = document.createElement('option');
                    option.value = branch.id;
                    option.textContent = branch.branch_name;
                    branchElement.appendChild(option);
                });
                branchElement.disabled = branches.length === 0;
            }

            emptyBranchesEl.hidden = branches.length !== 0;
            updateBranchActions();
        }

        assignModal.addEventListener('show.bs.modal', function () {
            assignForm.reset();
            resetSelect(linkSelect, 'ابتدا پلتفرم را انتخاب کنید...');
            resetBranches();
        });

        platformSelect.addEventListener('change', async function () {
            resetSelect(linkSelect, 'ابتدا پلتفرم را انتخاب کنید...');
            resetBranches();
            if (this.value) await loadLinks(this.value);
        });

        linkSelect.addEventListener('change', async function () {
            resetBranches();
            if (this.value && platformSelect.value) await loadEligibleBranches(platformSelect.value);
        });

        if (branchSelect) {
            branchSelect.on('change', updateBranchActions);
        } else {
            branchElement.addEventListener('change', updateBranchActions);
        }

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                const values = branchSelect
                    ? Object.keys(branchSelect.options).filter(value => value !== '')
                    : Array.from(branchElement.options, option => option.value).filter(Boolean);

                if (branchSelect) branchSelect.setValue(values);
                else Array.from(branchElement.options).forEach(option => option.selected = true);

                updateBranchActions();
            });
        }

        if (clearBranchesBtn) {
            clearBranchesBtn.addEventListener('click', function () {
                if (branchSelect) branchSelect.clear();
                else Array.from(branchElement.options).forEach(option => option.selected = false);

                updateBranchActions();
            });
        }

        assignForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const selectedBranches = branchSelect
                ? branchSelect.getValue()
                : Array.from(branchElement.selectedOptions).map(option => option.value).filter(Boolean);

            if (!platformSelect.value || !linkSelect.value || selectedBranches.length === 0) {
                showError('پلتفرم، لینک و حداقل یک شعبه را انتخاب کنید.');
                return;
            }

            submitBtn.disabled = true;
            const formData = new FormData();
            formData.append('_csrf_token', assignForm.querySelector('[name="_csrf_token"]').value);
            formData.append('social_link_id', linkSelect.value);
            selectedBranches.forEach(branchId => formData.append('branch_ids[]', branchId));

            const result = await Ajax.send(TARGET, OPERATION.ASSIGN_CREATE, formData);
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
