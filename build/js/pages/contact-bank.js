(function () {
    const endpoint = '/contact-bank/ajax-handler';
    const detailsForm = document.getElementById('contactDetailsForm');
    const modalElement = document.getElementById('contactDetailsModal');
    const modal = modalElement ? new bootstrap.Modal(modalElement) : null;
    const smsModalElement = document.getElementById('contactSmsModal');
    const smsModal = smsModalElement ? bootstrap.Modal.getOrCreateInstance(smsModalElement) : null;
    const regionSelect = document.getElementById('contactRegion');
    const citySelect = document.getElementById('contactCity');
    const cityOptions = citySelect ? [...citySelect.options].slice(1) : [];
    const contractSelect = document.getElementById('contactMasterOrganization');
    const contractOptions = contractSelect ? [...contractSelect.options].slice(1) : [];
    const pageRegionFilter = document.querySelector('.contact-bank-filters select[name="region_id"]');
    const pageCityFilter = document.querySelector('.contact-bank-filters select[name="city_id"]');
    const pageCityOptions = pageCityFilter ? [...pageCityFilter.options].slice(1) : [];
    const groupFilter = document.querySelector('.contact-bank-filters select[name="group_id"]');
    const storeSelect = document.getElementById('contactSmsStore');
    const accountList = document.getElementById('contactSmsAccountList');
    const templateList = document.getElementById('contactSmsTemplateList');
    const templateSearch = document.getElementById('contactSmsTemplateSearch');
    const sendSmsButton = document.getElementById('contactSmsSendButton');
    const optionsElement = document.getElementById('contactBankSmsOptions');

    let smsOptions = { accounts: [], templates: [] };
    let smsCustomerId = 0;
    let selectedAccountId = 0;
    let selectedTemplateId = 0;
    let storeUpdatePending = false;
    let reloadAfterSmsClose = false;

    try {
        if (optionsElement) smsOptions = JSON.parse(optionsElement.textContent || '{}');
    } catch (error) {
        console.error('Invalid contact bank SMS options', error);
    }

    const csrfToken = () =>
        detailsForm?.querySelector('input[name="_csrf_token"]')?.value || '';

    const makeRequestData = values => {
        const data = new FormData();
        data.append('_csrf_token', csrfToken());
        Object.entries(values).forEach(([key, value]) => data.append(key, value == null ? '' : String(value)));
        return data;
    };

    const escapeHtml = value => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    // جستجوی یکسان و موجود در پروژه برای سلکتورها
    if (typeof makeSearchableSelectVer01 === 'function') {
        if (pageRegionFilter) {
            makeSearchableSelectVer01(pageRegionFilter, {
                placeholder: 'همه استان‌های مجاز',
                searchPlaceholder: 'جستجوی نام استان...'
            });
        }
        if (pageCityFilter) {
            makeSearchableSelectVer01(pageCityFilter, {
                placeholder: 'همه شهرهای مجاز',
                searchPlaceholder: 'جستجوی نام شهر...'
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
            [document.getElementById('contactMasterOrganization'), 'انتخاب قرارداد مرتبط', 'جستجوی نام قرارداد...'],
            [storeSelect, 'انتخاب فروشگاه', 'جستجوی نام فروشگاه یا شهر...']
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

    function filterContracts(selectedId = '') {
        if (!regionSelect || !contractSelect) return;
        const regionId = String(regionSelect.value || '');
        contractOptions.forEach(option => {
            const isNational = option.dataset.contractType === 'national';
            const visible = isNational || (regionId !== '' && option.dataset.regionId === regionId);
            option.hidden = !visible;
            option.disabled = !visible;
        });
        const wanted = String(selectedId || contractSelect.value || '');
        const selected = contractOptions.find(option =>
            option.value === wanted &&
            (option.dataset.contractType === 'national' || option.dataset.regionId === regionId)
        );
        contractSelect.value = selected ? selected.value : '';
        if (contractSelect._searchableInstance) contractSelect._searchableInstance.setValue(contractSelect.value);
    }

    if (regionSelect) regionSelect.addEventListener('change', () => {
        filterCities('');
        filterContracts('');
    });
    filterContracts('');

    function filterPageCities() {
        if (!pageRegionFilter || !pageCityFilter) return;
        const selectedRegion = String(pageRegionFilter.value || '');
        pageCityOptions.forEach(option => {
            const visible = selectedRegion === '' || option.dataset.regionId === selectedRegion;
            option.hidden = !visible;
            option.disabled = !visible;
        });
        const selectedCity = pageCityOptions.find(option => option.value === pageCityFilter.value && !option.disabled);
        if (pageCityFilter.value && !selectedCity) {
            pageCityFilter.value = '';
            if (pageCityFilter._searchableInstance) pageCityFilter._searchableInstance.setValue('');
        }
    }

    if (pageRegionFilter) pageRegionFilter.addEventListener('change', filterPageCities);
    filterPageCities();

    function refreshSendButton() {
        if (sendSmsButton) {
            sendSmsButton.disabled = !(
                smsCustomerId > 0 &&
                Number(storeSelect?.value || 0) > 0 &&
                selectedAccountId > 0 &&
                selectedTemplateId > 0 &&
                !storeUpdatePending
            );
        }
    }

    function renderSmsAccounts() {
        if (!accountList) return;
        const accounts = Array.isArray(smsOptions.accounts) ? smsOptions.accounts : [];
        if (!accounts.length) {
            accountList.innerHTML = '<div class="alert alert-warning mb-0">هیچ پنل پیامکی فعالی برای شعبه اصلی شما تعریف نشده است.</div>';
            selectedAccountId = 0;
            refreshSendButton();
            return;
        }

        accountList.innerHTML = accounts.map(account => `
            <button type="button" class="sms-account-item ${Number(account.id) === selectedAccountId ? 'active' : ''}" data-id="${Number(account.id)}">
                <div class="sms-account-details">
                    <strong>${escapeHtml(account.account_name)}</strong>
                    <div class="small text-muted">${escapeHtml(account.panel_name)}</div>
                </div>
                <span
                    class="badge bg-success sms-account-balance"
                    data-id="${Number(account.id)}"
                    title="برای به‌روزرسانی اعتبار کلیک کنید">
                    <i class="fa fa-wallet me-1"></i>
                    <span class="sms-account-balance-value">${Number(account.balance || 0).toLocaleString('fa-IR')}</span>
                    ریال
                    <i class="fa fa-sync-alt ms-1"></i>
                </span>
            </button>
        `).join('');

        accountList.querySelectorAll('.sms-account-balance').forEach(item => {
            item.addEventListener('click', async event => {
                event.stopPropagation();
                const accountId = Number(item.dataset.id);
                item.classList.add('loading');

                const response = await fetchCreditFromPanel(accountId);

                item.classList.remove('loading');
                if (!response.success) {
                    await showError(response.message || 'به‌روزرسانی اعتبار اکانت ناموفق بود.');
                    return;
                }

                const balanceValue = item.querySelector('.sms-account-balance-value');
                if (balanceValue) {
                    balanceValue.textContent = Math.round(Number(response.credit || 0)).toLocaleString('fa-IR');
                }
            });
        });

        accountList.querySelectorAll('.sms-account-item').forEach(item => {
            item.addEventListener('click', () => {
                selectedAccountId = Number(item.dataset.id);
                accountList.querySelectorAll('.sms-account-item').forEach(node => node.classList.toggle('active', node === item));
                refreshSendButton();
            });
        });
    }

    function renderSmsTemplates(keyword = '') {
        if (!templateList) return;
        const templates = Array.isArray(smsOptions.templates) ? smsOptions.templates : [];
        const normalizedKeyword = String(keyword).trim().toLocaleLowerCase();
        const filtered = templates.filter(template =>
            String(template.template_name || '').toLocaleLowerCase().includes(normalizedKeyword) ||
            String(template.template_text || '').toLocaleLowerCase().includes(normalizedKeyword)
        );

        if (!filtered.length) {
            templateList.innerHTML = '<div class="alert alert-warning mb-0">الگوی فعالی در دسته «بانک مخاطبین» برای شعبه شما پیدا نشد.</div>';
            selectedTemplateId = 0;
            refreshSendButton();
            return;
        }

        templateList.innerHTML = filtered.map(template => `
            <button type="button" class="sms-template-item ${Number(template.id) === selectedTemplateId ? 'active' : ''}" data-id="${Number(template.id)}">
                <strong>${escapeHtml(template.template_name)}</strong>
                <div class="sms-template-preview">${escapeHtml(String(template.template_text || '').slice(0, 150))}</div>
            </button>
        `).join('');

        templateList.querySelectorAll('.sms-template-item').forEach(item => {
            item.addEventListener('click', () => {
                selectedTemplateId = Number(item.dataset.id);
                templateList.querySelectorAll('.sms-template-item').forEach(node => node.classList.toggle('active', node === item));
                refreshSendButton();
            });
        });
    }

    async function persistSelectedStore() {
        const storeId = Number(storeSelect?.value || 0);
        if (!smsCustomerId || !storeId) {
            refreshSendButton();
            return;
        }

        storeUpdatePending = true;
        refreshSendButton();
        const result = await Ajax.send(
            endpoint,
            'update_customer_store',
            makeRequestData({ customer_id: smsCustomerId, store_id: storeId })
        );
        storeUpdatePending = false;

        if (!result.success) {
            await showError(result.message || 'ذخیره فروشگاه مخاطب ناموفق بود.');
        }
        refreshSendButton();
    }

    if (storeSelect) {
        storeSelect.addEventListener('change', persistSelectedStore);
    }

    if (templateSearch) {
        templateSearch.addEventListener('input', () => renderSmsTemplates(templateSearch.value));
    }

    if (sendSmsButton) {
        sendSmsButton.addEventListener('click', async () => {
            if (sendSmsButton.disabled) return;
            const confirmed = await confirmAction('آیا از ارسال پیامک برای این مخاطب مطمئن هستید؟', 'ارسال پیامک');
            if (!confirmed.isConfirmed) return;

            sendSmsButton.disabled = true;
            const result = await Ajax.send(
                endpoint,
                'send_contact_sms',
                makeRequestData({
                    customer_id: smsCustomerId,
                    store_id: Number(storeSelect.value),
                    sms_account_id: selectedAccountId,
                    template_id: selectedTemplateId
                })
            );

            if (!result.success) {
                await showError(result.message || 'ارسال پیامک ناموفق بود.');
                refreshSendButton();
                return;
            }

            await showSuccess(result.message || 'پیامک با موفقیت ارسال شد.');
            smsModal.hide();
        });
    }

    if (smsModalElement) {
        smsModalElement.addEventListener('hidden.bs.modal', () => {
            if (reloadAfterSmsClose) location.reload();
        });
    }

    document.addEventListener('click', async event => {
        const checkButton = event.target.closest('[data-contact-check]');
        if (checkButton) {
            const data = makeRequestData({
                number_id: checkButton.dataset.contactCheck
            });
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
        document.getElementById('contactMasterOrganization').value = contact.contract_id || '';
        const masterSelect = document.getElementById('contactMasterOrganization');
        if (masterSelect._searchableInstance) masterSelect._searchableInstance.setValue(masterSelect.value);
        document.getElementById('contactGender').value = ['آقا', 'خانم'].includes(contact.gender) ? contact.gender : '';
        document.getElementById('contactAgeGroup').value = ['جوان', 'میانسال', 'کهنسال'].includes(contact.age_group) ? contact.age_group : '';
        regionSelect.value = String(contact.region_id || '');
        if (regionSelect._searchableInstance) regionSelect._searchableInstance.setValue(regionSelect.value);
        filterCities(String(contact.city_id || ''));
        filterContracts(String(contact.contract_id || ''));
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
                smsCustomerId = Number(result.customer_id || 0);
                selectedAccountId = 0;
                selectedTemplateId = 0;
                if (storeSelect) {
                    storeSelect.value = String(result.sms_store_id || '');
                    if (storeSelect._searchableInstance) storeSelect._searchableInstance.setValue(storeSelect.value);
                }
                if (templateSearch) templateSearch.value = '';
                renderSmsAccounts();
                renderSmsTemplates('');
                refreshSendButton();
                reloadAfterSmsClose = true;

                modalElement.addEventListener('hidden.bs.modal', () => smsModal?.show(), { once: true });
                modal.hide();
            } else {
                await showError(result.message || 'ذخیره اطلاعات ناموفق بود.');
                button.disabled = false;
            }
        });
    }

    filterCities('');
})();
