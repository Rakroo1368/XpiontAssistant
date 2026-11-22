(function () {
    const endpoint = '/contact-bank/ajax-handler';
    const detailsForm = document.getElementById('contactDetailsForm');
    const modalElement = document.getElementById('contactDetailsModal');
    const modal = modalElement ? new bootstrap.Modal(modalElement) : null;
    const regionSelect = document.getElementById('contactRegion');
    const citySelect = document.getElementById('contactCity');
    const cityOptions = citySelect ? [...citySelect.options].slice(1) : [];
    const branchFilter = document.querySelector('.contact-bank-filters select[name="branch_id"]');
    const groupFilter = document.querySelector('.contact-bank-filters select[name="group_id"]');

    // استفاده از جستجوی یکسان و موجود در پروژه برای سلکتورهای فیلتر
    if (typeof makeSearchableSelectVer01 === 'function') {
        if (branchFilter) {
            makeSearchableSelectVer01(branchFilter, {
                placeholder: 'انتخاب شعبه',
                searchPlaceholder: 'جستجوی نام شعبه یا شهر...'
            });
        }
        if (groupFilter && !groupFilter.disabled) {
            makeSearchableSelectVer01(groupFilter, {
                placeholder: 'انتخاب گروه مخاطبان',
                searchPlaceholder: 'جستجوی نام گروه یا استان...'
            });
        }
        const modalSelects = [
            [document.getElementById('contactRegion'), 'انتخاب استان', 'جستجوی نام استان...'],
            [document.getElementById('contactCity'), 'بدون انتخاب شهر', 'جستجوی نام شهر...'],
            [document.getElementById('contactMasterOrganization'), 'انتخاب سازمان', 'جستجوی نام سازمان...']
        ];
        modalSelects.forEach(([select, placeholder, searchPlaceholder]) => {
            if (select) makeSearchableSelectVer01(select, { placeholder, searchPlaceholder });
        });
    }

    function filterCities(selectedId = '') {
        if (!regionSelect || !citySelect) return;
        const regionId = String(regionSelect.value || '');
        cityOptions.forEach(option => {
            const visible = regionId !== '' && option.dataset.regionId === regionId;
            option.hidden = !visible;
            option.disabled = !visible;
        });
        const wanted = String(selectedId || citySelect.value || '');
        const selected = cityOptions.find(option => option.value === wanted && option.dataset.regionId === regionId);
        citySelect.value = selected ? selected.value : '';
        if (citySelect._searchableInstance) citySelect._searchableInstance.setValue(citySelect.value);
    }

    if (regionSelect) regionSelect.addEventListener('change', () => filterCities(''));

    document.addEventListener('click', async event => {
        const checkButton = event.target.closest('[data-contact-check]');
        if (checkButton) {
            const data = new FormData();
            data.append('_csrf_token', detailsForm?.querySelector('input[name="_csrf_token"]')?.value || '');
            data.append('number_id', checkButton.dataset.contactCheck);
            data.append('branch_id', detailsForm?.querySelector('input[name="branch_id"]')?.value || new URLSearchParams(location.search).get('branch_id') || '');
            checkButton.disabled = true;

            const result = await Ajax.send(endpoint, 'check_number', data);
            if (result.success) {
                if (result.found) {
                    await showSuccess(result.message || 'این شماره در باشگاه مشتریان وجود دارد.');
                } else {
                    await showInfo(result.message || 'برای این شماره اطلاعاتی در باشگاه مشتریان پیدا نشد.');
                }
                location.reload();
            } else {
                await showError(result.message || 'بررسی شماره ناموفق بود.');
                checkButton.disabled = false;
            }
            return;
        }

        const detailsButton = event.target.closest('[data-contact-details]');
        if (!detailsButton || !detailsForm || !modal) return;
        const contact = JSON.parse(detailsButton.dataset.contactDetails);
        document.getElementById('contactNumberId').value = contact.id;
        document.getElementById('contactModalPhone').textContent = contact.phone || '';
        document.getElementById('contactCustomerName').value = contact.name || '';
        document.getElementById('contactMasterOrganization').value = contact.master_organization_id || '';
        const masterSelect = document.getElementById('contactMasterOrganization');
        if (masterSelect._searchableInstance) masterSelect._searchableInstance.setValue(masterSelect.value);
        document.getElementById('contactGender').value = ['آقا', 'خانم'].includes(contact.gender) ? contact.gender : '';
        document.getElementById('contactAgeGroup').value = ['جوان', 'میانسال', 'کهنسال'].includes(contact.age_group) ? contact.age_group : '';
        regionSelect.value = String(contact.region_id || '');
        if (regionSelect._searchableInstance) regionSelect._searchableInstance.setValue(regionSelect.value);
        filterCities(String(contact.city_id || ''));
        modal.show();
    });

    if (detailsForm) {
        detailsForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (!detailsForm.reportValidity()) return;

            const button = document.getElementById('contactSaveButton');
            button.disabled = true;
            const result = await Ajax.send(endpoint, 'save_contact', new FormData(detailsForm));
            if (result.success) {
                await showSuccess(result.message || 'اطلاعات مخاطب ذخیره شد.');
                location.reload();
            } else {
                await showError(result.message || 'ذخیره اطلاعات ناموفق بود.');
                button.disabled = false;
            }
        });
    }

    filterCities('');
})();