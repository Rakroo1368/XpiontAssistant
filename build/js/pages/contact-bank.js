(function () {
    const endpoint = '/contact-bank/ajax-handler';
    const detailsForm = document.getElementById('contactDetailsForm');
    const modalElement = document.getElementById('contactDetailsModal');
    const modal = modalElement ? new bootstrap.Modal(modalElement) : null;
    const regionSelect = document.getElementById('contactRegion');
    const citySelect = document.getElementById('contactCity');
    const cityOptions = citySelect ? [...citySelect.options].slice(1) : [];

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
    }

    if (regionSelect) regionSelect.addEventListener('change', () => filterCities(''));

    document.addEventListener('click', async event => {
        const checkButton = event.target.closest('[data-contact-check]');
        if (checkButton) {
            const data = new FormData();
            data.append('_csrf_token', detailsForm?.querySelector('input[name="_csrf_token"]')?.value || '');
            data.append('operation', 'check_number');
            data.append('number_id', checkButton.dataset.contactCheck);
            data.append('branch_id', detailsForm?.querySelector('input[name="branch_id"]')?.value || new URLSearchParams(location.search).get('branch_id') || '');
            checkButton.disabled = true;
            const result = await Ajax.send(endpoint, 'check_number', data);
            alert(result.message || (result.success ? 'بررسی انجام شد.' : 'بررسی شماره ناموفق بود.'));
            if (result.success) location.reload();
            checkButton.disabled = false;
            return;
        }

        const detailsButton = event.target.closest('[data-contact-details]');
        if (!detailsButton || !detailsForm || !modal) return;
        const contact = JSON.parse(detailsButton.dataset.contactDetails);
        document.getElementById('contactNumberId').value = contact.id;
        document.getElementById('contactModalPhone').textContent = contact.phone || '';
        document.getElementById('contactCustomerName').value = contact.name || '';
        document.getElementById('contactMasterOrganization').value = contact.master_organization_id || '';
        document.getElementById('contactGender').value = contact.gender || 'نامشخص';
        document.getElementById('contactAgeGroup').value = contact.age_group || 'نامشخص';
        regionSelect.value = String(contact.region_id || '');
        filterCities(String(contact.city_id || ''));
        modal.show();
    });

    if (detailsForm) {
        detailsForm.addEventListener('submit', async event => {
            event.preventDefault();
            const button = document.getElementById('contactSaveButton');
            button.disabled = true;
            const result = await Ajax.send(endpoint, 'save_contact', new FormData(detailsForm));
            alert(result.message || (result.success ? 'اطلاعات ذخیره شد.' : 'ذخیره اطلاعات ناموفق بود.'));
            if (result.success) location.reload();
            button.disabled = false;
        });
    }
    filterCities('');
})();
