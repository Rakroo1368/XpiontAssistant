// 'use strict';

/*----------------------------------------------------------
| Context
----------------------------------------------------------*/

const smsContext = {

    source: '',
    categoryKey: '',
    selectedIds: [],

    accounts: [],
    selectedAccountId: null,

    checkboxSelector: '',

    modalId: 'smsTemplateModal',
    listId: 'smsTemplateList',
    accountListId: 'smsAccountList',
    searchId: 'smsTemplateSearch',
    counterId: 'smsSelectedCount'
};
/*----------------------------------------------------------
| Init
----------------------------------------------------------*/


// تابع دریافت اکانت‌ها
async function loadSmsAccounts() {
const formData = createFormData();
    const response = await Ajax.send(

        '/sms/ajax_handler',

        'get_sms_accounts',
        formData
    );
    console.log(response);

    if (!response.success) {

        smsContext.accounts = [];

        return;
    }

    smsContext.accounts = response.accounts ?? [];
}

document.addEventListener('DOMContentLoaded', async () => {

    await loadSmsAccounts();

});
function initSmsSender(options = {}) {

Object.assign(smsContext, options);

    const openBtn = document.getElementById(options.openButtonId);

    if (!openBtn || openBtn.dataset.bound === '1') {
        return;
    }

    openBtn.dataset.bound = '1';

    openBtn.addEventListener('click', async () => {

        const ids = getSelectedRowIds(
            smsContext.checkboxSelector
        );

        if (ids.length === 0) {
            showWarning('لطفاً حداقل یک ردیف را انتخاب کنید');
            return;
        }
        await openSmsModal(ids);

    });

    bindSmsSearch();
}

// دریافت ردیف های انتخاب شده
function getSelectedRowIds(selector) {

    return [...document.querySelectorAll(`${selector}:checked`)]
        .map(item => item.value)
        .filter(Boolean);

}
// باز کردن مودال
async function openSmsModal(selectedIds) {

    if (!Array.isArray(selectedIds)) {
        selectedIds = [selectedIds];
    }

    selectedIds = selectedIds
        .map(Number)
        .filter(id => id > 0);

    if (!selectedIds.length) {

        showWarning('شناسه معتبری انتخاب نشده است.');

        return;
    }

    smsContext.selectedIds = selectedIds;
renderSmsAccounts();
    document.getElementById(
        smsContext.counterId
    ).textContent =
        `${selectedIds.length} مورد انتخاب شده`;

    await loadSmsTemplates();

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById(smsContext.modalId)
    ).show();

}

// باز کردن مودال پیامک برای یک مشتری مشخص (مثلاً بعد از ثبت مشتری)؛ در صفحه‌ی سفارشات هم منبع «مشتریان» استفاده می‌شود.
async function openSmsModalForCustomer(customerId, onClosed = null) {
    const modalEl = document.getElementById(smsContext.modalId);
    const id = Number(customerId);

    if (!modalEl || !(id > 0)) {
        if (typeof onClosed === 'function') onClosed();
        return false;
    }

    const previous = {source: smsContext.source, categoryKey: smsContext.categoryKey};
    smsContext.source = 'customers';
    smsContext.categoryKey = 'customers';

    modalEl.addEventListener('hidden.bs.modal', () => {
        smsContext.source = previous.source;
        smsContext.categoryKey = previous.categoryKey;
        if (typeof onClosed === 'function') onClosed();
    }, {once: true});

    try {
        await openSmsModal([id]);
    } catch (error) {
        console.error(error);
        smsContext.source = previous.source;
        smsContext.categoryKey = previous.categoryKey;
        if (typeof onClosed === 'function') onClosed();
        return false;
    }
    return true;
}

// نمایش اکانت‌ها
function renderSmsAccounts() {

    const container = document.getElementById(
        smsContext.accountListId
    );

    if (!smsContext.accounts.length) {

        container.innerHTML = `

            <div class="alert alert-warning mb-0">

                هیچ پنل پیامکی برای این شعبه تعریف نشده است.

            </div>

        `;

        return;
    }

container.innerHTML = smsContext.accounts.map(account => `

<div class="sms-account-item" data-id="${account.id}">

    <div>

        <strong>${escapeHtml(account.account_name)}</strong>

        <div class="small text-muted">
            ${escapeHtml(account.panel_name)}
        </div>

    </div>

    <div class="text-end">

        <span
            class="badge bg-success sms-account-balance"
            id="smsBalance_${account.id}"
            data-id="${account.id}"
            title="برای بروزرسانی اعتبار کلیک کنید">

            <i class="fa fa-wallet me-1"></i>

            ${Number(account.balance).toLocaleString('fa-IR')} ریال

            <i class="fa fa-sync-alt ms-1"></i>

        </span>

    </div>

</div>

`).join('');
container
.querySelectorAll('.sms-account-balance')
.forEach(item=>{

    item.addEventListener('click',async e=>{

        e.stopPropagation();

        const accountId=
            Number(item.dataset.id);

        item.classList.add('loading');

        const response=
            await fetchCreditFromPanel(accountId);

        item.classList.remove('loading');

        if(!response.success){

            showError(response.message);

            return;
        }

        item.innerHTML=`

            <i class="fa fa-wallet me-1"></i>
${Math.round(Number(response.credit)).toLocaleString('fa-IR')} ریال

            <i class="fa fa-sync-alt ms-1"></i>

        `;

    });

});

    container.querySelectorAll('.sms-account-item')
        .forEach(item => {

            item.addEventListener('click', () => {

                container.querySelectorAll('.sms-account-item')
                    .forEach(x => x.classList.remove('active'));

                item.classList.add('active');

                smsContext.selectedAccountId =
                    Number(item.dataset.id);

            });

        });

    const first = container.querySelector('.sms-account-item');

    if (first) {

        first.classList.add('active');

        smsContext.selectedAccountId =
            Number(first.dataset.id);
    }
}
// دریافت الگوها
async function loadSmsTemplates() {

    const list = document.getElementById(
        smsContext.listId
    );

    list.innerHTML = `
        <div class="text-center py-4 text-muted">
            در حال دریافت الگوها...
        </div>
    `;

    const formData = createFormData({
        category_key: smsContext.categoryKey
    });

    const response = await Ajax.send(
        '/sms/ajax_handler',
        'get_sms_templates',
        formData
    );

    if (!response.success) {

        list.innerHTML = `
            <div class="alert alert-danger">
                ${response.message}
            </div>
        `;

        return;
    }

    renderSmsTemplates(
        response.templates ?? []
    );

}
// نمایش الگوها
function renderSmsTemplates(templates) {

    const list = document.getElementById(
        smsContext.listId
    );

    if (!templates.length) {

        list.innerHTML = `
            <div class="alert alert-warning">
                الگویی یافت نشد
            </div>
        `;

        return;
    }

    list.innerHTML = templates.map(template => `

        <div class="sms-template-item"

            data-title="${escapeHtml(template.template_name)}"

            data-preview="${escapeHtml(template.template_text)}"

            data-id="${template.id}">

            <div class="d-flex justify-content-between">

                <strong>

                    ${escapeHtml(template.template_name)}

                </strong>

                <span class="badge bg-primary">

                    الگو

                </span>

            </div>

            <div class="sms-template-preview">

                ${escapeHtml(
                    shortText(
                        template.template_text,
                        120
                    )
                )}

            </div>

        </div>

    `).join('');

    list.querySelectorAll('.sms-template-item')
        .forEach(item => {

            item.addEventListener('click', () => {

                confirmSmsTemplate(
                    Number(item.dataset.id)
                );

            });

        });

}
// تایید ارسال
async function confirmSmsTemplate(templateId) {

    const result = await confirmAction(

        `آیا از ارسال پیامک برای ${smsContext.selectedIds.length} مورد مطمئن هستید؟`,

        'ارسال پیامک'

    );

    if (!result.isConfirmed) {
        return;
    }

    await sendSmsByTemplate(templateId);

}
// ارسال پیامک
async function sendSmsByTemplate(templateId) {
    if (!smsContext.selectedAccountId) {

    showWarning('پنل ارسال را انتخاب کنید');

    return;
}
    showLoading('در حال ارسال...');


const formData = createFormData({

    source: smsContext.source,

    template_id: templateId,

    sms_account_id: smsContext.selectedAccountId,

    'selected_ids[]': smsContext.selectedIds

});

    const response = await Ajax.send(

        '/sms/ajax_handler',

        'send_sms_by_template',

        formData

    );

    closeLoading();

    if (!response.success) {

        showError(
            response.message ??
            'خطا در ارسال'
        );

        return;
    }

    showSuccess(response.message);

    bootstrap.Modal
        .getInstance(
            document.getElementById(
                smsContext.modalId
            )
        )
        ?.hide();

}
// جستجو
function bindSmsSearch() {

    const input = document.getElementById(
        smsContext.searchId
    );

    if (!input || input.dataset.bound === '1') {
        return;
    }

    input.dataset.bound = '1';

    input.addEventListener('input', () => {

        filterSmsTemplates(input.value);

    });

}

function filterSmsTemplates(keyword) {

    keyword = keyword
        .trim()
        .toLowerCase();

    document.querySelectorAll('.sms-template-item')
        .forEach(item => {

            const visible =
                item.dataset.title
                .toLowerCase()
                .includes(keyword)

                ||

                item.dataset.preview
                .toLowerCase()
                .includes(keyword);

            item.style.display = visible
                ? ''
                : 'none';

        });

}
// Helper
function shortText(text, length = 120) {

    if (!text) {
        return '';
    }

    return text.length > length
        ? text.substring(0, length) + '...'
        : text;

}

function escapeHtml(text) {

    if (!text) {
        return '';
    }

    return String(text)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

}