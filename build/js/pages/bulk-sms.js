
(function () {
    // جستجوپذیر کردن سلکتورهای پرتکرار در فرم‌های پیامک انبوه
    if (typeof makeSearchableSelectVer01 === 'function') {
        const searchableSelects = [
            ['bulkOrganization', 'انتخاب گروه گیرندگان', 'جستجوی نام گروه، استان یا شهر...'],
            ['bulkManualRegion', 'انتخاب استان کمپین', 'جستجوی نام استان...'],
            ['bulkGroupRegion', 'انتخاب استان گروه', 'جستجوی نام استان...'],
            ['bulkGroupCity', 'کل استان', 'جستجوی نام شهر...'],
            ['bulkGroupContract', 'بدون اتصال به قرارداد', 'جستجوی نام قرارداد...'],
            ['bulkImportOrganization', 'انتخاب گروه مقصد', 'جستجوی نام گروه، استان یا شهر...'],
            ['bulkManualOrganization', 'انتخاب گروه', 'جستجوی نام گروه، استان یا شهر...'],
            ['bulkGroupEditCity', 'کل استان', 'جستجوی نام شهر...'],
            ['bulkGroupEditContract', 'بدون اتصال به قرارداد', 'جستجوی نام قرارداد...']
        ];
        searchableSelects.forEach(([id, placeholder, searchPlaceholder]) => {
            const select = document.getElementById(id);
            if (select) makeSearchableSelectVer01(select, { placeholder, searchPlaceholder });
        });
    }

    // انتخاب پنل، حساب و سرشماره
    const panel = document.getElementById('bulkPanel');
    const account = document.getElementById('bulkAccount');
    const sender = document.getElementById('bulkSender');

    function filterOptions(select, panelId, placeholder) {
        if (!select) return;

        [...select.options].forEach((option, index) => {
            if (index === 0) {
                option.hidden = false;
                return;
            }

            option.hidden = String(option.dataset.panel) !== String(panelId);

            if (option.hidden && option.selected) {
                select.value = '';
            }
        });

        if (!panelId) select.value = '';

        if (placeholder && select.options[0]) {
            select.options[0].textContent = placeholder;
        }
    }

    function updatePanel() {
        if (!panel) return;

        const id = panel.value;

        filterOptions(account, id, 'انتخاب حساب پنل');
        filterOptions(sender, id, 'انتخاب سرشماره');

        const selected = panel.options[panel.selectedIndex];
        const method = document.getElementById('bulkMethod');

        if (!method) return;

        const fileOption = [...method.options].find(
            option => option.value === 'file'
        );

        if (fileOption) {
            fileOption.disabled = !!selected &&
                selected.dataset.class !== 'mediana';
        }

        if (method.value === 'file' && fileOption && fileOption.disabled) {
            method.value = 'webservice';
        }
    }

    if (panel) {
        panel.addEventListener('change', updatePanel);
        updatePanel();
    }

    // نمایش یا مخفی‌کردن ورود دستی شماره‌ها
    const org = document.getElementById('bulkOrganization');
    const manual = document.getElementById('bulkManualWrap');
    const manualRegion = document.getElementById('bulkManualRegionWrap');
    const manualRegionSelect = document.getElementById('bulkManualRegion');
    const recipientRange = document.getElementById('bulkRecipientRangeWrap');

    function updateManual() {
        const manualMode = !org || org.value === '0';

        // Manual numbers are always available, including as sample recipients
        // appended to a selected group's single campaign.
        if (manual) manual.style.display = 'block';

        // A manually assembled campaign needs an explicit region, while a
        // group campaign inherits its region from the selected group.
        if (manualRegion) manualRegion.style.display = manualMode ? 'block' : 'none';
        if (manualRegionSelect) {
            manualRegionSelect.required = manualMode;
            manualRegionSelect.disabled = !manualMode;
        }

        // Recipient row ranges apply only to the selected group's contacts.
        if (recipientRange) recipientRange.style.display = manualMode ? 'none' : 'grid';
    }

    if (org) {
        org.addEventListener('change', updateManual);
        updateManual();
    }

    // شهر گروه فقط از میان شهرهای استان انتخاب‌شده قابل انتخاب است.
    const groupRegion = document.getElementById('bulkGroupRegion');
    const groupCity = document.getElementById('bulkGroupCity');
    if (groupRegion && groupCity) {
        const groupCityOptions = [...groupCity.options].slice(1);
        function filterGroupCities() {
            const regionId = String(groupRegion.value || '');
            groupCityOptions.forEach(option => {
                const visible = regionId !== '' && option.dataset.regionId === regionId;
                option.hidden = !visible;
                option.disabled = !visible;
            });
            const selected = groupCityOptions.find(option => option.value === groupCity.value);
            if (selected && selected.dataset.regionId !== regionId) groupCity.value = '';
            if (groupCity._searchableInstance) groupCity._searchableInstance.setValue(groupCity.value);
        }
        groupRegion.addEventListener('change', filterGroupCities);
        filterGroupCities();
    }

    // قراردادهای مرتبط فقط برای استان انتخاب‌شده نمایش داده شوند.
    const groupContract = document.getElementById('bulkGroupContract');
    if (groupRegion && groupContract) {
        const options = [...groupContract.options].slice(1);
        function filterGroupContracts() {
            const regionId = String(groupRegion.value || '');
            options.forEach(option => {
                const isNational = option.dataset.contractType === 'national';
                const visible = isNational || (regionId !== '' && option.dataset.regionId === regionId);
                option.hidden = !visible;
                option.disabled = !visible;
            });
            const selectedOption = groupContract.selectedOptions[0];
            if (selectedOption && selectedOption.value &&
                selectedOption.dataset.contractType !== 'national' &&
                selectedOption.dataset.regionId !== regionId) {
                groupContract.value = '';
            }
            if (groupContract._searchableInstance) groupContract._searchableInstance.setValue(groupContract.value);
        }
        groupRegion.addEventListener('change', filterGroupContracts);
        filterGroupContracts();
    }

    // ویرایش گروه‌های موجود و اتصال آن‌ها به قرارداد مرتبط / شهر
    const groupEditModalElement = document.getElementById('bulkGroupEditModal');
    const groupEditModal = groupEditModalElement ? new bootstrap.Modal(groupEditModalElement) : null;
    const groupEditCity = document.getElementById('bulkGroupEditCity');
    const groupEditRegionId = document.getElementById('bulkGroupEditRegionId');
    const groupEditCityOptions = groupEditCity ? [...groupEditCity.options].slice(1) : [];
    const groupEditContract = document.getElementById('bulkGroupEditContract');
    const groupEditContractOptions = groupEditContract ? [...groupEditContract.options].slice(1) : [];

    function filterEditedGroupContracts(selectedId = '') {
        if (!groupEditContract || !groupEditRegionId) return;
        const regionId = String(groupEditRegionId.value || '');
        groupEditContractOptions.forEach(option => {
            const isNational = option.dataset.contractType === 'national';
            const visible = isNational || (regionId !== '' && option.dataset.regionId === regionId);
            option.hidden = !visible;
            option.disabled = !visible;
        });
        const selected = groupEditContractOptions.find(option =>
            option.value === String(selectedId || groupEditContract.value) &&
            (option.dataset.contractType === 'national' || option.dataset.regionId === regionId)
        );
        groupEditContract.value = selected ? selected.value : '';
        if (groupEditContract._searchableInstance) groupEditContract._searchableInstance.setValue(groupEditContract.value);
    }

    function filterEditedGroupCities(selectedId = '') {
        if (!groupEditCity || !groupEditRegionId) return;
        const regionId = String(groupEditRegionId.value || '');
        groupEditCityOptions.forEach(option => {
            const visible = regionId !== '' && option.dataset.regionId === regionId;
            option.hidden = !visible;
            option.disabled = !visible;
        });
        const selected = groupEditCityOptions.find(option =>
            option.value === String(selectedId || groupEditCity.value) &&
            option.dataset.regionId === regionId
        );
        groupEditCity.value = selected ? selected.value : '';
        if (groupEditCity._searchableInstance) groupEditCity._searchableInstance.setValue(groupEditCity.value);
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-group-edit]');
        if (!button || !groupEditModal) return;
        const group = JSON.parse(button.dataset.groupEdit);
        document.getElementById('bulkGroupEditId').value = group.id;
        document.getElementById('bulkGroupEditName').value = group.organization_name || '';
        document.getElementById('bulkGroupEditRegionId').value = group.region_id || '';
        const regionOption = [...document.getElementById('bulkGroupRegion').options]
            .find(option => option.value === String(group.region_id));
        document.getElementById('bulkGroupEditRegionName').value = regionOption ? regionOption.textContent.trim() : '';
        document.getElementById('bulkGroupEditContract').value = group.contract_id || '';
        const editMaster = document.getElementById('bulkGroupEditContract');
        if (editMaster._searchableInstance) editMaster._searchableInstance.setValue(editMaster.value);
        document.getElementById('bulkGroupEditDescription').value = group.description || '';
        filterEditedGroupCities(String(group.city_id || ''));
        filterEditedGroupContracts(String(group.contract_id || ''));
        groupEditModal.show();
    });

    // شمارش کاراکتر و بخش‌های پیامک
    const message = document.getElementById('bulkMessage');
    const chars = document.getElementById('bulkCharCount');
    const segments = document.getElementById('bulkSegmentCount');

    const faDigits = n =>
        String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);

    function updateCounter() {
        if (!message) return;

        const text = message.value;

        if (chars) {
            chars.textContent = faDigits([...text].length) + ' کاراکتر';
        }

        const gsm = /^[\x00-\x7F]*$/.test(text);
        const length = [...text].length;
        const size = gsm
            ? (length <= 160 ? 160 : 153)
            : (length <= 70 ? 70 : 67);

        const count = Math.max(1, Math.ceil(length / size));

        if (segments) {
            segments.textContent =
                'تعداد بخش تقریبی: ' + faDigits(count);
        }
    }

    if (message) {
        message.addEventListener('input', updateCounter);
        updateCounter();
    }

    // انتخاب ارسال فوری یا زمان‌بندی‌شده
    const scheduleRadios = document.querySelectorAll(
        'input[name="schedule_mode"]'
    );

    const scheduleFields = document.getElementById('bulkScheduleFields');
    const scheduleDate = document.getElementById('bulkScheduledDate');
    const scheduleTime = document.getElementById('bulkScheduledTime');

    function updateScheduleMode() {
        const selected = document.querySelector(
            'input[name="schedule_mode"]:checked'
        );

        const isScheduled =
            selected && selected.value === 'scheduled';

        if (scheduleFields) {
            scheduleFields.hidden = !isScheduled;
        }

        if (scheduleDate) {
            scheduleDate.required = !!isScheduled;
            scheduleDate.disabled = !isScheduled;
        }

        if (scheduleTime) {
            scheduleTime.required = !!isScheduled;
            scheduleTime.disabled = !isScheduled;
        }

        if (isScheduled) {
            updateMinimumTime();
        }
    }

    scheduleRadios.forEach(radio => {
        radio.addEventListener('change', updateScheduleMode);
    });

    // تبدیل ارقام فارسی و عربی به انگلیسی
    function normalizeDigits(value) {
        return String(value)
            .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
            .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
    }

    // یکسان‌سازی قالب تاریخ شمسی برای مقایسه
    function normalizeDate(value) {
        const parts = normalizeDigits(value)
            .replace(/-/g, '/')
            .split('/');

        if (parts.length !== 3) return '';

        const [year, month, day] = parts.map(Number);

        if (
            !year ||
            month < 1 || month > 12 ||
            day < 1 || day > 31
        ) {
            return '';
        }

        return [
            String(year).padStart(4, '0'),
            String(month).padStart(2, '0'),
            String(day).padStart(2, '0')
        ].join('/');
    }

    // تنظیم حداقل ساعت در صورت انتخاب امروز
    function updateMinimumTime() {
        if (!scheduleDate || !scheduleTime) return;

        const selectedDate = normalizeDate(scheduleDate.value);
        const today = normalizeDate(
            scheduleDate.getAttribute('min') || ''
        );

        if (selectedDate && today && selectedDate === today) {
            const now = new Date();

            const minTime =
                String(now.getHours()).padStart(2, '0') + ':' +
                String(now.getMinutes()).padStart(2, '0');

            scheduleTime.min = minTime;

            if (
                scheduleTime.value &&
                scheduleTime.value < minTime
            ) {
                scheduleTime.value = '';
            }
        } else {
            scheduleTime.removeAttribute('min');
        }
    }

    if (scheduleDate) {
        scheduleDate.addEventListener('change', updateMinimumTime);
        scheduleDate.addEventListener('jdp:change', updateMinimumTime);
    }

    if (scheduleTime) {
        scheduleTime.addEventListener('change', updateMinimumTime);
    }

    updateScheduleMode();

    // اعتبارسنجی نهایی قبل از ثبت کمپین
    const bulkSendForm = document.getElementById('bulkSendForm');

    if (bulkSendForm) {
        bulkSendForm.addEventListener('submit', function (e) {
            const selected = document.querySelector(
                'input[name="schedule_mode"]:checked'
            );

            // ارسال فوری نیازی به بررسی تاریخ و ساعت ندارد
            if (!selected || selected.value !== 'scheduled') {
                return;
            }

            if (!scheduleDate || !scheduleTime) {
                e.preventDefault();
                alert('فیلدهای تاریخ و ساعت ارسال پیدا نشدند.');
                return;
            }

            updateMinimumTime();

            const selectedDate = normalizeDate(scheduleDate.value);
            const today = normalizeDate(
                scheduleDate.getAttribute('min') || ''
            );

            const selectedTime = scheduleTime.value;

            if (!selectedDate || !selectedTime) {
                e.preventDefault();
                alert('تاریخ و ساعت ارسال را مشخص کنید.');
                return;
            }

            if (!today) {
                e.preventDefault();
                alert('تاریخ امروز قابل تشخیص نیست. صفحه را دوباره بارگذاری کنید.');
                return;
            }

            if (selectedDate < today) {
                e.preventDefault();
                alert('تاریخ ارسال نمی‌تواند در گذشته باشد.');
                return;
            }

            if (
                selectedDate === today &&
                selectedTime < scheduleTime.min
            ) {
                e.preventDefault();
                alert('ساعت ارسال نمی‌تواند از زمان فعلی عقب‌تر باشد.');
            }
        });
    }
})();
