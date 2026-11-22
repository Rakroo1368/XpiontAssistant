/**
 * پیام موفقیت
 */
function showSuccess(message = 'عملیات با موفقیت انجام شد', title = 'موفق') {

    return Swal.fire({
        icon: 'success',
        title,
        text: message,
        confirmButtonText: 'باشه'
    });

}

/**
 * پیام خطا
 */
function showError(message = 'خطایی رخ داده است', title = 'خطا') {
    return Swal.fire({
        icon: 'error',
        title: title,
        text: message,
        confirmButtonText: 'متوجه شدم'
    });
}

/**
 * پیام هشدار
 */
function showWarning(message = '', title = 'توجه') {
   return  Swal.fire({
        icon: 'warning',
        title: title,
        text: message,
        confirmButtonText: 'باشه'
    });
}

/**
 * پیام اطلاع
 */
function showInfo(message = '', title = 'اطلاع') {
   return  Swal.fire({
        icon: 'info',
        title: title,
        text: message,
        confirmButtonText: 'باشه'
    });
}

/**
 * تایید عملیات (دو دکمه)
 */
function confirmAction(message = 'آیا مطمئن هستید؟', title = 'تایید عملیات') {

    return Swal.fire({
        title: title,
        text: message,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'بله',
        cancelButtonText: 'انصراف',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#6c757d'
    });

}

/**
 * تایید حذف
 */
function confirmDelete(message = 'آیا مطمئن هستید؟', title = 'عملیات حذف') {

    return Swal.fire({
        title: 'حذف اطلاعات',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'بله، حذف شود',
        cancelButtonText: 'انصراف',
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d'
    });

}

/**
 * نمایش لودینگ
 */
function showLoading(title = 'در حال پردازش...') {

    Swal.fire({
        title: title,
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

}

/**
 * بستن لودینگ
 */
function closeLoading() {
    Swal.close();
}

/**
 * بستن مودال، نمایش پیام و سپس رفرش صفحه
 */
async function closeModalAndReload(modalElement, message, type = 'success') {

    const modal = bootstrap.Modal.getInstance(modalElement);

    modalElement.addEventListener('hidden.bs.modal', async () => {

        if (type === 'success') {
            await showSuccess(message);
        } else if (type === 'error') {
            await showError(message);
        } else if (type === 'warning') {
            await showWarning(message);
        } else {
            await showInfo(message);
        }

        location.reload();

    }, { once: true });

    modal.hide();
}

async function successReload(modalElement, message) {

    const modal = bootstrap.Modal.getInstance(modalElement);

    // modalElement.addEventListener('hidden.bs.modal', async () => {

    //     await showSuccess(message);
    //     location.reload();

    // }, { once: true });

    modal.hide();

await showSuccess(message);

location.reload();
}
async function handleAjaxResult(result, modal = null, reload = true) {

    if (modal) {

        if (modal instanceof bootstrap.Modal) {
            modal.hide();
        } else {
            bootstrap.Modal.getInstance(modal)?.hide();
        }

    }

    if (result.success) {

        await showSuccess(result.message);

        if (reload) {
            location.reload();
        }

    } else {

        await showError(result.message);

    }
}

async function fetchCreditFromPanel(accountId) {

    if (!accountId) {
        return {
            success: false,
            message: 'شناسه اکانت پیامکی نامعتبر است.'
        };
    }

    try {

        const response = await Ajax.send(
            '/sms/ajax_handler',
            'get_sms_panel_credit',
            createFormData({
                sms_account_id: accountId
            })
        );

        console.log('SMS Credit Response:', response);

        return response;

    } catch (error) {

        console.error(
            'fetchCreditFromPanel error:',
            error
        );

        return {
            success: false,
            message: 'خطا در ارتباط با سرور'
        };
    }
}


        function createSearchSelect(selector, placeholder = 'جستجو...',maxItems=1) {

    return new TomSelect(selector, {
        create: false,
        maxItems: maxItems,
        allowEmptyOption: true,
        searchField: ['text'],
        placeholder
    });

}

// تابع سرچ پذیری سلکتور 

function makeSearchableSelectVer01(select, options = {}) {

    if (!select) {
        console.warn('Searchable select: element not found.');
        return null;
    }

    const config = {
        placeholder: 'جستجو...',
        searchPlaceholder: 'جستجوی موردنظر...',
        minChars: 0,
        maxResults: 100,
        allowClear: true,
        ...options
    };

    // جلوگیری از دوباره‌سازی
    if (select.dataset.searchableInitialized === 'true') {
        return select._searchableInstance || null;
    }

    select.dataset.searchableInitialized = 'true';

    /*
    |--------------------------------------------------------------------------
    | ذخیره Option های اصلی
    |--------------------------------------------------------------------------
    */

    // Read live options so dependent selects can update their available choices.
    const getOptions = () => Array.from(select.options).map(option => ({
        value: option.value,
        text: option.textContent.trim(),
        disabled: option.disabled || option.hidden
    }));


    /*
    |--------------------------------------------------------------------------
    | ساخت Wrapper
    |--------------------------------------------------------------------------
    */

    const wrapper = document.createElement('div');

    wrapper.className = 'searchable-select';

    select.parentNode.insertBefore(wrapper, select);

    wrapper.appendChild(select);


    /*
    |--------------------------------------------------------------------------
    | مخفی کردن Select اصلی
    |--------------------------------------------------------------------------
    */

    select.style.display = 'none';


    /*
    |--------------------------------------------------------------------------
    | ساخت Input
    |--------------------------------------------------------------------------
    */

    const inputWrapper = document.createElement('div');

    inputWrapper.className = 'searchable-select-input-wrapper';

    inputWrapper.innerHTML = `

        <input
            type="text"
            class="form-control form-control-sm searchable-select-input"
            autocomplete="off"
            placeholder="${config.searchPlaceholder}"
        >

        ${
            config.allowClear
                ? `
                    <button
                        type="button"
                        class="searchable-select-clear"
                        title="پاک کردن"
                        style="display:none;">
                        ×
                    </button>
                `
                : ''
        }

    `;


    wrapper.insertBefore(inputWrapper, select);


    const input =
        inputWrapper.querySelector('.searchable-select-input');


    const clearButton =
        inputWrapper.querySelector('.searchable-select-clear');


    /*
    |--------------------------------------------------------------------------
    | ساخت Dropdown
    |--------------------------------------------------------------------------
    */

    const dropdown = document.createElement('div');

    dropdown.className = 'searchable-select-dropdown';

    dropdown.style.display = 'none';

    wrapper.appendChild(dropdown);


    /*
    |--------------------------------------------------------------------------
    | نرمال‌سازی متن
    |--------------------------------------------------------------------------
    */

    function normalizeText(text) {

        return String(text || '')
            .trim()
            .toLowerCase()
            .replace(/ي/g, 'ی')
            .replace(/ك/g, 'ک')
            .replace(/\s+/g, ' ');

    }


    /*
    |--------------------------------------------------------------------------
    | گرفتن کلمات جستجو
    |--------------------------------------------------------------------------
    */

    function getSearchWords(text) {

        return normalizeText(text)
            .split(/\s+/)
            .filter(Boolean);

    }


    /*
    |--------------------------------------------------------------------------
    | بررسی تطابق
    |--------------------------------------------------------------------------
    */

    function matches(option, searchText) {

        if (!searchText.trim()) {
            return true;
        }

        const words =
            getSearchWords(searchText);

        const label =
            normalizeText(option.text);

        /*
         * تمام کلمات باید داخل نام محصول باشند
         */
        return words.every(word =>
            label.includes(word)
        );

    }


    /*
    |--------------------------------------------------------------------------
    | نمایش نتایج
    |--------------------------------------------------------------------------
    */

    function render(searchText = '') {

        dropdown.innerHTML = '';

        const results =
            getOptions()
                .filter(option => !option.disabled)
                .filter(option =>
                    matches(option, searchText)
                )
                .slice(0, config.maxResults);


        if (!results.length) {

            dropdown.innerHTML = `
                <div class="searchable-select-empty">
                    موردی پیدا نشد
                </div>
            `;

            dropdown.style.display = 'block';

            return;
        }


        results.forEach(option => {

            const item =
                document.createElement('div');

            item.className =
                'searchable-select-option';


            item.dataset.value =
                option.value;


            item.textContent =
                option.text;


            if (
                option.value ===
                select.value
            ) {

                item.classList.add('selected');

            }


            dropdown.appendChild(item);

        });


        dropdown.style.display = 'block';

    }


    /*
    |--------------------------------------------------------------------------
    | انتخاب گزینه
    |--------------------------------------------------------------------------
    */

    function selectOption(value) {

        const option =
            getOptions().find(
                item => item.value === value
            );


        if (!option) {
            return;
        }


        select.value =
            option.value;


        input.value =
            option.text;


        if (clearButton) {
            clearButton.style.display = 'block';
        }


        dropdown.style.display = 'none';


        /*
         * ایجاد event واقعی روی Select
         */
        select.dispatchEvent(
            new Event('change', {
                bubbles: true
            })
        );


        /*
         * Callback
         */
        if (typeof config.onSelect === 'function') {

            config.onSelect({
                value: option.value,
                text: option.text,
                option
            });

        }

    }


    /*
    |--------------------------------------------------------------------------
    | پاک کردن
    |--------------------------------------------------------------------------
    */

    function clear() {

        select.value = '';

        input.value = '';

        if (clearButton) {
            clearButton.style.display = 'none';
        }

        dropdown.style.display = 'none';


        select.dispatchEvent(
            new Event('change', {
                bubbles: true
            })
        );


        if (typeof config.onClear === 'function') {

            config.onClear();

        }

    }


    /*
    |--------------------------------------------------------------------------
    | Focus
    |--------------------------------------------------------------------------
    */

    input.addEventListener('focus', () => {

        render(input.value);

    });


    /*
    |--------------------------------------------------------------------------
    | جستجو
    |--------------------------------------------------------------------------
    */

    input.addEventListener('input', () => {

        const value =
            input.value.trim();


        if (
            value.length <
            config.minChars
        ) {

            dropdown.style.display =
                'none';

            return;

        }


        /*
         * اگر متن تغییر کرد،
         * انتخاب قبلی دیگر معتبر نیست.
         */
        if (
            select.value &&
            normalizeText(value) !==
            normalizeText(
                getOptions().find(
                    item =>
                        item.value === select.value
                )?.text || ''
            )
        ) {

            select.value = '';

            if (clearButton) {
                clearButton.style.display = 'none';
            }

        }


        render(value);

    });


    /*
    |--------------------------------------------------------------------------
    | انتخاب از Dropdown
    |--------------------------------------------------------------------------
    */

    dropdown.addEventListener('click', event => {

        const item =
            event.target.closest(
                '.searchable-select-option'
            );


        if (!item) {
            return;
        }


        selectOption(
            item.dataset.value
        );

    });


    /*
    |--------------------------------------------------------------------------
    | پاک کردن
    |--------------------------------------------------------------------------
    */

    if (clearButton) {

        clearButton.addEventListener(
            'click',
            clear
        );

    }


    /*
    |--------------------------------------------------------------------------
    | کلیک بیرون
    |--------------------------------------------------------------------------
    */

    document.addEventListener('click', event => {

        if (!wrapper.contains(event.target)) {

            dropdown.style.display =
                'none';

        }

    });


    /*
    |--------------------------------------------------------------------------
    | اگر Select از قبل مقدار داشت
    |--------------------------------------------------------------------------
    */

    if (select.value) {

        const selected =
            getOptions().find(
                item =>
                    item.value === select.value
            );


        if (selected) {

            input.value =
                selected.text;


            if (clearButton) {
                clearButton.style.display =
                    'block';
            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | API
    |--------------------------------------------------------------------------
    */

    const instance = {

        getValue() {
            return select.value;
        },

        getText() {
            return input.value.trim();
        },

        setValue(value) {
            selectOption(String(value));
        },

        clear() {
            clear();
        },

        open() {
            render(input.value);
            input.focus();
        },

        close() {
            dropdown.style.display =
                'none';
        },

        search(text) {
            input.value = text || '';
            render(input.value);
        },

        getSelect() {
            return select;
        }

    };


    select._searchableInstance =
        instance;


    return instance;

}
function makeSearchableSelect(select, options = {}) {

    /*
    |--------------------------------------------------------------------------
    | اعتبارسنجی
    |--------------------------------------------------------------------------
    */

    if (!select) {

        console.warn(
            'makeSearchableSelect: select element not found.'
        );

        return null;
    }


    /*
    |--------------------------------------------------------------------------
    | تنظیمات پیش‌فرض
    |--------------------------------------------------------------------------
    */

    const config = {

        placeholder: 'انتخاب کنید...',

        searchPlaceholder: 'جستجو...',

        noResultsText: 'موردی پیدا نشد.',

        minChars: 0,

        maxResults: 100,

        searchable: true,

        multiWordSearch: true,

        caseInsensitive: true,

        normalizePersian: true,

        clearable: true,

        closeOnSelect: true,

        sort: false,

        sortDirection: 'asc',

        openOnFocus: true,

        keyboardNavigation: true,

        ...options

    };


    /*
    |--------------------------------------------------------------------------
    | جلوگیری از Initialize دوباره
    |--------------------------------------------------------------------------
    */

    if (
        select.dataset.searchableInitialized === 'true'
    ) {

        return select._searchableInstance || null;

    }


    select.dataset.searchableInitialized = 'true';


    /*
    |--------------------------------------------------------------------------
    | ذخیره Option های اصلی
    |--------------------------------------------------------------------------
    */

    let originalOptions =
        Array.from(select.options).map(option => ({

            value: option.value,

            text: option.textContent.trim(),

            disabled: option.disabled,

            selected: option.selected

        }));


    /*
    |--------------------------------------------------------------------------
    | Wrapper
    |--------------------------------------------------------------------------
    */

    const wrapper =
        document.createElement('div');

    wrapper.className =
        'searchable-select';


    select.parentNode.insertBefore(
        wrapper,
        select
    );


    wrapper.appendChild(select);


    /*
    |--------------------------------------------------------------------------
    | Select اصلی مخفی می‌شود
    |--------------------------------------------------------------------------
    */

    select.style.display = 'none';


    /*
    |--------------------------------------------------------------------------
    | Input Wrapper
    |--------------------------------------------------------------------------
    */

    const inputWrapper =
        document.createElement('div');

    inputWrapper.className =
        'searchable-select-input-wrapper';


    /*
    |--------------------------------------------------------------------------
    | Input
    |--------------------------------------------------------------------------
    */

    const input =
        document.createElement('input');

    input.type = 'text';

    input.className =
        'form-control form-control-sm searchable-select-input';

    input.autocomplete = 'off';

    input.placeholder =
        config.searchPlaceholder;

    input.setAttribute(
        'aria-haspopup',
        'listbox'
    );

    input.setAttribute(
        'aria-expanded',
        'false'
    );


    inputWrapper.appendChild(input);


    /*
    |--------------------------------------------------------------------------
    | دکمه Clear
    |--------------------------------------------------------------------------
    */

    let clearButton = null;


    if (config.clearable) {

        clearButton =
            document.createElement('button');

        clearButton.type = 'button';

        clearButton.className =
            'searchable-select-clear';

        clearButton.innerHTML = '×';

        clearButton.title =
            'پاک کردن';

        clearButton.style.display =
            'none';

        inputWrapper.appendChild(
            clearButton
        );

    }


    wrapper.insertBefore(
        inputWrapper,
        select
    );


    /*
    |--------------------------------------------------------------------------
    | Dropdown
    |--------------------------------------------------------------------------
    */

    const dropdown =
        document.createElement('div');

    dropdown.className =
        'searchable-select-dropdown';

    dropdown.style.display =
        'none';

    dropdown.setAttribute(
        'role',
        'listbox'
    );


    wrapper.appendChild(
        dropdown
    );


    /*
    |--------------------------------------------------------------------------
    | وضعیت داخلی
    |--------------------------------------------------------------------------
    */

    let filteredOptions = [];

    let activeIndex = -1;

    let isOpen = false;


    /*
    |--------------------------------------------------------------------------
    | نرمال‌سازی متن
    |--------------------------------------------------------------------------
    */

    function normalizeText(text) {

        let value =
            String(text ?? '').trim();


        if (config.caseInsensitive) {

            value =
                value.toLowerCase();

        }


        if (config.normalizePersian) {

            value =
                value
                    .replace(/ي/g, 'ی')
                    .replace(/ى/g, 'ی')
                    .replace(/ك/g, 'ک');

        }


        return value
            .replace(/\s+/g, ' ');

    }


    /*
    |--------------------------------------------------------------------------
    | تقسیم عبارت جستجو
    |--------------------------------------------------------------------------
    */

    function getSearchWords(text) {

        const normalized =
            normalizeText(text);


        if (!normalized) {
            return [];
        }


        return normalized
            .split(/\s+/)
            .filter(Boolean);

    }


    /*
    |--------------------------------------------------------------------------
    | بررسی تطابق
    |--------------------------------------------------------------------------
    */

    function matchesSearch(option, searchText) {

        if (!searchText.trim()) {

            return true;

        }


        const label =
            normalizeText(option.text);


        /*
        |--------------------------------------------------------------------------
        | جستجوی معمولی
        |--------------------------------------------------------------------------
        */

        if (!config.multiWordSearch) {

            return label.includes(
                normalizeText(searchText)
            );

        }


        /*
        |--------------------------------------------------------------------------
        | جستجوی چند کلمه‌ای
        |
        | مثال:
        | تلویزیون سونی 65
        |
        | باید هر سه کلمه وجود داشته باشند.
        |--------------------------------------------------------------------------
        */

        const words =
            getSearchWords(searchText);


        return words.every(word =>
            label.includes(word)
        );

    }


    /*
    |--------------------------------------------------------------------------
    | مرتب‌سازی
    |--------------------------------------------------------------------------
    */

    function sortOptions(items) {

        if (!config.sort) {

            return items;

        }


        const sorted =
            [...items].sort((a, b) => {

                return normalizeText(
                    a.text
                ).localeCompare(
                    normalizeText(b.text),
                    'fa'
                );

            });


        if (
            config.sortDirection === 'desc'
        ) {

            sorted.reverse();

        }


        return sorted;

    }


    /*
    |--------------------------------------------------------------------------
    | ساخت نتایج
    |--------------------------------------------------------------------------
    */

    function getFilteredOptions(searchText = '') {

        let results =
            originalOptions.filter(
                option => !option.disabled
            );


        results =
            results.filter(
                option =>
                    matchesSearch(
                        option,
                        searchText
                    )
            );


        results =
            sortOptions(results);


        return results.slice(
            0,
            config.maxResults
        );

    }


    /*
    |--------------------------------------------------------------------------
    | باز کردن Dropdown
    |--------------------------------------------------------------------------
    */

    function open() {

        if (!config.searchable) {
            return;
        }


        render(
            input.value
        );


        isOpen = true;


        input.setAttribute(
            'aria-expanded',
            'true'
        );


        if (
            typeof config.onOpen ===
            'function'
        ) {

            config.onOpen();

        }

    }


    /*
    |--------------------------------------------------------------------------
    | بستن Dropdown
    |--------------------------------------------------------------------------
    */

    function close() {

        dropdown.style.display =
            'none';

        isOpen = false;

        activeIndex = -1;


        input.setAttribute(
            'aria-expanded',
            'false'
        );


        if (
            typeof config.onClose ===
            'function'
        ) {

            config.onClose();

        }

    }


    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    function render(searchText = '') {

        dropdown.innerHTML = '';

        activeIndex = -1;


        filteredOptions =
            getFilteredOptions(
                searchText
            );


        /*
        |--------------------------------------------------------------------------
        | نتیجه‌ای وجود ندارد
        |--------------------------------------------------------------------------
        */

        if (!filteredOptions.length) {

            const empty =
                document.createElement('div');

            empty.className =
                'searchable-select-empty';

            empty.textContent =
                config.noResultsText;


            dropdown.appendChild(
                empty
            );


            dropdown.style.display =
                'block';

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | ساخت گزینه‌ها
        |--------------------------------------------------------------------------
        */

        filteredOptions.forEach(
            (option, index) => {

                const item =
                    document.createElement('div');


                item.className =
                    'searchable-select-option';


                item.textContent =
                    option.text;


                item.dataset.value =
                    option.value;


                item.dataset.index =
                    index;


                item.setAttribute(
                    'role',
                    'option'
                );


                /*
                |--------------------------------------------------------------------------
                | گزینه انتخاب‌شده
                |--------------------------------------------------------------------------
                */

                if (
                    String(select.value) ===
                    String(option.value)
                ) {

                    item.classList.add(
                        'selected'
                    );

                }


                dropdown.appendChild(
                    item
                );

            }
        );


        dropdown.style.display =
            'block';

    }


    /*
    |--------------------------------------------------------------------------
    | فعال کردن گزینه
    |--------------------------------------------------------------------------
    */

    function setActive(index) {

        const items =
            dropdown.querySelectorAll(
                '.searchable-select-option'
            );


        if (!items.length) {

            activeIndex = -1;

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | حلقه کردن Navigation
        |--------------------------------------------------------------------------
        */

        if (index < 0) {

            index =
                items.length - 1;

        }


        if (
            index >= items.length
        ) {

            index = 0;

        }


        /*
        |--------------------------------------------------------------------------
        | حذف Active قبلی
        |--------------------------------------------------------------------------
        */

        items.forEach(item => {

            item.classList.remove(
                'active'
            );

        });


        /*
        |--------------------------------------------------------------------------
        | Active جدید
        |--------------------------------------------------------------------------
        */

        const activeItem =
            items[index];


        if (!activeItem) {

            return;

        }


        activeItem.classList.add(
            'active'
        );


        activeIndex =
            index;


        /*
        |--------------------------------------------------------------------------
        | اسکرول خودکار
        |--------------------------------------------------------------------------
        */

        activeItem.scrollIntoView({

            block: 'nearest',

            behavior: 'auto'

        });

    }


    /*
    |--------------------------------------------------------------------------
    | انتخاب گزینه
    |--------------------------------------------------------------------------
    */

    function selectOption(value) {

        const option =
            originalOptions.find(
                item =>
                    String(item.value) ===
                    String(value)
            );


        if (!option) {

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | مقدار واقعی Select
        |--------------------------------------------------------------------------
        */

        select.value =
            option.value;


        /*
        |--------------------------------------------------------------------------
        | متن Input
        |--------------------------------------------------------------------------
        */

        input.value =
            option.text;


        /*
        |--------------------------------------------------------------------------
        | Clear Button
        |--------------------------------------------------------------------------
        */

        updateClearButton();


        /*
        |--------------------------------------------------------------------------
        | بستن لیست
        |--------------------------------------------------------------------------
        */

        if (
            config.closeOnSelect
        ) {

            close();

        }


        /*
        |--------------------------------------------------------------------------
        | Event واقعی Select
        |--------------------------------------------------------------------------
        */

        select.dispatchEvent(
            new Event(
                'change',
                {
                    bubbles: true
                }
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Callback
        |--------------------------------------------------------------------------
        */

        if (
            typeof config.onChange ===
            'function'
        ) {

            config.onChange(
                option.value,
                option.text,
                option
            );

        }

    }


    /*
    |--------------------------------------------------------------------------
    | پاک کردن
    |--------------------------------------------------------------------------
    */

    function clear() {

    select.value = '';

    input.value = '';

    activeIndex = -1;

    updateClearButton();

    close();

    select.dispatchEvent(
        new Event(
            'change',
            {
                bubbles: true
            }
        )
    );

    if (
        typeof config.onClear ===
        'function'
    ) {

        config.onClear();

    }

}


    /*
    |--------------------------------------------------------------------------
    | نمایش/مخفی کردن Clear
    |--------------------------------------------------------------------------
    */

    function updateClearButton() {

        if (!clearButton) {
            return;
        }


        clearButton.style.display =
            select.value
                ? 'block'
                : 'none';

    }


    /*
    |--------------------------------------------------------------------------
    | انتخاب از طریق Mouse
    |--------------------------------------------------------------------------
    */

    dropdown.addEventListener(
        'mousedown',
        event => {

            const item =
                event.target.closest(
                    '.searchable-select-option'
                );


            if (!item) {
                return;
            }


            event.preventDefault();


            selectOption(
                item.dataset.value
            );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Mouse Over
    |--------------------------------------------------------------------------
    */

    dropdown.addEventListener(
        'mousemove',
        event => {

            const item =
                event.target.closest(
                    '.searchable-select-option'
                );


            if (!item) {
                return;
            }


            const index =
                Number(
                    item.dataset.index
                );


            setActive(index);

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Input
    |--------------------------------------------------------------------------
    */

    input.addEventListener(
        'input',
        () => {

            const text =
                input.value.trim();


            /*
            |--------------------------------------------------------------------------
            | اگر متن تغییر کرد، انتخاب قبلی
            | دیگر معتبر نیست.
            |--------------------------------------------------------------------------
            */

            const selectedOption =
                originalOptions.find(
                    option =>
                        String(
                            option.value
                        ) ===
                        String(
                            select.value
                        )
                );


            if (
                selectedOption &&
                normalizeText(text) !==
                normalizeText(
                    selectedOption.text
                )
            ) {

                select.value = '';

                updateClearButton();

            }


            /*
            |--------------------------------------------------------------------------
            | حداقل تعداد حروف
            |--------------------------------------------------------------------------
            */

            if (
                text.length <
                config.minChars
            ) {

                close();

                return;

            }


            render(text);

            isOpen = true;


            input.setAttribute(
                'aria-expanded',
                'true'
            );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Focus
    |--------------------------------------------------------------------------
    */

    input.addEventListener(
        'focus',
        () => {

            if (
                config.openOnFocus
            ) {

                open();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Keyboard Navigation
    |--------------------------------------------------------------------------
    */

    input.addEventListener(
        'keydown',
        event => {

            if (
                !config.keyboardNavigation
            ) {

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | Arrow Down
            |--------------------------------------------------------------------------
            */

            if (
                event.key ===
                'ArrowDown'
            ) {

                event.preventDefault();


                if (!isOpen) {

                    open();

                }


                setActive(
                    activeIndex + 1
                );


                return;

            }


            /*
            |--------------------------------------------------------------------------
            | Arrow Up
            |--------------------------------------------------------------------------
            */

            if (
                event.key ===
                'ArrowUp'
            ) {

                event.preventDefault();


                if (!isOpen) {

                    open();

                }


                setActive(
                    activeIndex - 1
                );


                return;

            }


            /*
            |--------------------------------------------------------------------------
            | Enter
            |--------------------------------------------------------------------------
            */

            if (
                event.key ===
                'Enter'
            ) {

                if (
                    !isOpen
                ) {

                    return;

                }


                if (
                    activeIndex >= 0 &&
                    filteredOptions[
                        activeIndex
                    ]
                ) {

                    event.preventDefault();


                    selectOption(
                        filteredOptions[
                            activeIndex
                        ].value
                    );

                }


                return;

            }


            /*
            |--------------------------------------------------------------------------
            | Escape
            |--------------------------------------------------------------------------
            */

            if (
                event.key ===
                'Escape'
            ) {

                event.preventDefault();

                close();

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | Home
            |--------------------------------------------------------------------------
            */

            if (
                event.key ===
                'Home'
            ) {

                if (isOpen) {

                    event.preventDefault();

                    setActive(0);

                }

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | End
            |--------------------------------------------------------------------------
            */

            if (
                event.key ===
                'End'
            ) {

                if (isOpen) {

                    event.preventDefault();


                    setActive(
                        filteredOptions.length - 1
                    );

                }

                return;

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Clear Button
    |--------------------------------------------------------------------------
    */

    if (clearButton) {

        clearButton.addEventListener(
            'click',
            event => {

                event.preventDefault();

                clear();

                input.focus();

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | بستن با کلیک بیرون
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'click',
        event => {

            if (
                !wrapper.contains(
                    event.target
                )
            ) {

                close();

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | اگر Select از قبل مقدار داشت
    |--------------------------------------------------------------------------
    */

    if (select.value) {

        const selected =
            originalOptions.find(
                option =>
                    String(
                        option.value
                    ) ===
                    String(
                        select.value
                    )
            );


        if (selected) {

            input.value =
                selected.text;

        }

    }


    updateClearButton();


    /*
    |--------------------------------------------------------------------------
    | API عمومی
    |--------------------------------------------------------------------------
    */

    const instance = {

        /*
        |--------------------------------------------------------------------------
        | گرفتن ID / Value
        |--------------------------------------------------------------------------
        */

        getValue() {

            return select.value;

        },


        /*
        |--------------------------------------------------------------------------
        | گرفتن متن
        |--------------------------------------------------------------------------
        */

        getText() {

            return input.value.trim();

        },


        /*
        |--------------------------------------------------------------------------
        | تنظیم Value
        |--------------------------------------------------------------------------
        */

        setValue(value) {

            selectOption(
                String(value)
            );

        },


        /*
        |--------------------------------------------------------------------------
        | پاک کردن
        |--------------------------------------------------------------------------
        */

        clear() {

            clear();

        },


        /*
        |--------------------------------------------------------------------------
        | باز کردن
        |--------------------------------------------------------------------------
        */

        open() {

            open();

        },


        /*
        |--------------------------------------------------------------------------
        | بستن
        |--------------------------------------------------------------------------
        */

        close() {

            close();

        },


        /*
        |--------------------------------------------------------------------------
        | جستجوی برنامه‌ریزی‌شده
        |--------------------------------------------------------------------------
        */

        search(text) {

            input.value =
                text || '';

            render(
                input.value
            );

        },


        /*
        |--------------------------------------------------------------------------
        | گرفتن Select اصلی
        |--------------------------------------------------------------------------
        */

        getSelect() {

            return select;

        },


        /*
        |--------------------------------------------------------------------------
        | گرفتن Input
        |--------------------------------------------------------------------------
        */

        getInput() {

            return input;

        },


        /*
        |--------------------------------------------------------------------------
        | گرفتن گزینه‌ها
        |--------------------------------------------------------------------------
        */

        getOptions() {

            return [...originalOptions];

        },


        /*
        |--------------------------------------------------------------------------
        | به‌روزرسانی Options
        |--------------------------------------------------------------------------
        */

refresh() {

    originalOptions =
        Array.from(select.options).map(option => ({

            value: option.value,

            text: option.textContent.trim(),

            disabled: option.disabled,

            selected: option.selected

        }));


    const selected =
        originalOptions.find(
            option =>
                String(option.value) ===
                String(select.value)
        );


    if (selected) {

        input.value = selected.text;

    } else {

        input.value = '';

    }


    updateClearButton();

},


        /*
        |--------------------------------------------------------------------------
        | Destroy
        |--------------------------------------------------------------------------
        */

        destroy() {

            /*
             * بازگرداندن Select
             */

            select.style.display = '';


            /*
             * انتقال Select به جای اصلی
             */

            wrapper.parentNode.insertBefore(
                select,
                wrapper
            );


            /*
             * حذف Wrapper
             */

            wrapper.remove();


            /*
             * پاک کردن State
             */

            delete select.dataset
                .searchableInitialized;

            delete select
                ._searchableInstance;

        }

    };


    /*
    |--------------------------------------------------------------------------
    | ذخیره Instance
    |--------------------------------------------------------------------------
    */

    select._searchableInstance =
        instance;


    return instance;

}




//نمونه با جزئیات

// const productFilter =
//     makeSearchableSelect(
//         document.getElementById('productId_Filter'),
//         {
//             searchPlaceholder: 'جستجوی محصول...',
//             maxResults: 100,

//             onSelect(item) {

//                 console.log(
//                     'Product selected:',
//                     item.value,
//                     item.text
//                 );

//             },

//             onClear() {

//                 console.log(
//                     'Product filter cleared'
//                 );

//             }

//         }
//     );

// نمونه ساده
// const categoryFilter =
//     makeSearchableSelect(
//         document.getElementById('categoryId_Filter'),
//         {
//             searchPlaceholder: 'جستجوی گروه محصول...'
//         }
//     );