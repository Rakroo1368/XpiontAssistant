let organizationCache = [];

let categoryCache = [];

let productCache = [];
let isEditingCustomer = false;
let isEditingOrder = false;
const UI = {

    forms: {
        customer: document.getElementById('customerForm'),
        order: document.getElementById('OrderForm'),
    },

    customer: {
        phone: document.getElementById('customerPhone'),
        name: document.getElementById('customerName'),
        genderRadios: document.querySelectorAll('input[name="gender"]'),
        ageGroupRadios: document.querySelectorAll('input[name="age_group"]'),
        relationType: document.getElementById('relationType'),
        nationalCode: document.getElementById('nationalCode'),
        address: document.getElementById('customer_address'),
        description: document.getElementById('customer_description'),
        officialPosition: document.getElementById('customer_official_position'),
        visitReason: document.getElementById('visitReason'),
        visitResult: document.getElementById('visitResult'),
        orderCustomer: document.getElementById('order-customer'),

    },

    search: {
        organization: document.getElementById('organization'),
        category: document.getElementById('category'),
        product: document.getElementById('product'),
        organizationName: document.getElementById('organization-name'),
        categoryName: document.getElementById('category-name'),
        productName: document.getElementById('product-name'),

    },

    order: {
        description: document.getElementById('order_description'),
        productIds: document.getElementById('productIds'),
    },

    headers: {
        customer: document.getElementById('hader_content'),
        order: document.getElementById('order_hader_content'),
    },

    sections: {
        first: document.getElementById('firstFields'),
        extra: document.getElementById('extraFields'),
        order: document.getElementById('ordersFields'),
        orderToggle: document.getElementById('toggleordersFields'),
    },

    icons: {
        first: document.getElementById('firstIcon'),
        extra: document.getElementById('extraIcon'),
        order: document.getElementById('ordersextraIcon'),
    },

    buttons: {
        inquire: document.getElementById('inquire-button'),

        customerEdit: document.getElementById('btnEditCustomer'),
        customerDelete: document.getElementById('btnDeleteCustomer'),
        OrderUndo: document.getElementById('btnUndoOrder'),
        CustomerUndo: document.getElementById('btnUndoDeleteCustomer'),
        orderEdit: document.getElementById('btnEditOrder'),
        orderDelete: document.getElementById('btnDeleteOrder'),
        orderSave: document.getElementById('save-order-button'),

        customerSave: document.getElementById('customerForm').querySelector('.btn-primary[type="submit"]'),

        customerCancel: document.getElementById('customerForm').querySelector('.btn-cancel'),
    },

    errors: {
        phone: document.getElementById('error_customerPhone'),
        name: document.getElementById('error_name'),
        gender: document.getElementById('error_gender'),
        ageGroup: document.getElementById('error_age_group'),
        organization: document.getElementById('error_organization'),
        informationSource: document.getElementById('error_information_source'),
        category: document.getElementById('error_category'),
        product: document.getElementById('error_product'),
    },

    modals: {
        order: document.getElementById('modalOrder'),
        customer: document.getElementById('modalAddCustomer'),
    },
    tables: {
        customer: document.getElementById('dataTable'),
        order: document.getElementById('orderTable'),

    },
    hidden: {
        customerId: document.getElementById('customer_id'),
        orderId: document.getElementById('order_id'),
        organizationId: document.getElementById('organizationId'),
        category: document.getElementById('categoryId'),
        product: document.getElementById('productId'),
        categoryId: document.getElementById('categoryId'),
        productId: document.getElementById('productId'),

    },
    labels: {
        orderCustomer: document.getElementById('order-customer-span'),
    }

};
let isEditing = false; // آیا در حالت ویرایش هستیم؟
let originalCustomerPhone = ''; // ذخیره شماره تلفن اصلی برای غیرفعال کردن
const targetPhpFile = '/Customers/ajax_handler';
const targetPhpFileOrder = '/orders/ajax_handler';
const targetPhpFileBD = '/BasicData/ajax_handler';
const modalOrder = document.getElementById('modalOrder');
let orderFormMode = "edit"; // یا "addCustomer" هنگام فراخوانی از فرم مشتری تنظیم می‌شود

// const modalOrder = document.getElementById('modalOrder');
if (UI.forms.order) {

    UI.forms.order.addEventListener('submit', async (event) => {

        event.preventDefault();

        if (!validateOrderForm()) {
            console.error("Order form validation failed.");

            return;
        }

prepareProductIdsBeforeSubmit();
        const formData = createFormData(UI.forms.order);

        if (orderFormMode === "edit") {

            await Ajax.send(
                targetPhpFileOrder,
                'update_order',
                formData
            );

            closeOrderModal();
            getOrderList(1);

            return;
        }

        if (orderFormMode === "addByCustomerModal") {

            bootstrap.Modal
                .getInstance(UI.modals.order)
                ?.hide();

            openCustomerModal(isEditingCustomer ? "edit" : "add");
        }

    });

} else {

    console.error("Order form element not found!");

}
// 2. رویداد submit فرم (برای ارسال داده‌ها با fetch)
// فرض می‌کنیم customerForm، isEditing، validateCustomerForm، clearCustomerForm و displayError تعریف شده‌اند
//کدهای مربوط به ثبت مشتری و ویرایش آن

if (UI.forms.customer) {

    UI.forms.customer.addEventListener('submit', async (event) => {

        event.preventDefault();

        if (!validateCustomerForm()) {
            console.error("Customer form validation failed.");
            return;
        }

        prepareFormData();

        const formData = createFormData(UI.forms.customer);

        if (categorySelect.getValue()) {

            formData.append(
                'categoryId',
                categorySelect.getValue()
            );

        }


        const productSearchText = productSelect.getText().trim();

        formData.append(
            'product_search_text', productSearchText
        );
        
        formData.append(
            'order_description',
            UI.order.description.value || ''
        );

           formData.append(
            'productIds',
            UI.order.productIds.value || ''
        );     
        formData.append(
            'order_description',
            UI.order.description.value || ''
        );


        const operation = isEditingCustomer ?
            'update_customer' :
            'add_customer';

        // if (isEditing) {



        formData.set(
            'organizationId',
            UI.hidden.organizationId?.value ?? ''
        );
        // }
        formData.set(
            'customer_phone_number',
            UI.customer.phone.value.trim()
        );
        try {

            const result = await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );

            console.log('نتیجه:', result);

            // بعد از ثبت مشتری (یا ثبت سفارش برای مشتری موجود) مودال پیامک برای همان مشتری باز می‌شود
            const offerSms = result.success === true
                && Number(result.customer_id) > 0
                && (operation === 'add_customer' || result.order_created === true)
                && typeof openSmsModalForCustomer === 'function'
                && !!document.getElementById('openSmsModalBtn');

            if (offerSms) {
                await handleAjaxResult(result, null, false);
                closeCustomerModal();
                UI.modals.customer.addEventListener('hidden.bs.modal', () => {
                    openSmsModalForCustomer(Number(result.customer_id), () => location.reload());
                }, {once: true});
                return;
            }

            handleAjaxResult(result);

            if (!result.success) {
                return;
            }

            closeCustomerModal();
            getOrderList();


        } catch (error) {

            console.error(error);
            showError('خطا در ارتباط با سرور');

        }

    });

} else {

    console.error("Customer form element not found!");

}

function appendFormData(target, source) {

    source.forEach((value, key) => {
        target.append(key, value);
    });

}
function clearValidationErrors(form) {


    // پاک کردن پیام خطای فرم
    const formError =
        form.querySelector('[id$="_form"]');


    if (formError) {

        formError.textContent = '';
        formError.style.display = 'none';

    }


    // حذف کادر قرمز
    form.querySelectorAll('.input-error')
        .forEach(el => {

            el.classList.remove('input-error');

        });

}
function showFormError(form, message) {

    const errorBox =
        form.querySelector('[id$="_form"]');

    if (!errorBox) return;


    errorBox.textContent = message;
    errorBox.style.display = 'block';

}

function displayClientValidationErrors(errors) {

    errors.forEach(error => {

        error.element?.classList.add('input-error');

        if (error.errorElement) {
            error.errorElement.textContent = error.message;
            error.errorElement.style.display = 'block';
        }

    });

    errors[0]?.element?.focus();

}

function addError(errors, element, errorElement, message) {

    errors.push({
        element,
        errorElement,
        message
    });

}

/** فیلدهای اختیاری مودال مشتری: فقط وقتی فعال (disabled نیست) و ضروری باشند اجباری‌اند. */
function isCustomerFieldRequired(field) {
    return !!field && !field.disabled && field.dataset.required === '1';
}

function validateCustomerForm() {


    prepareFormData();


    clearValidationErrors(UI.forms.customer);

    // تلفن

    const phone =
        UI.customer.phone.value.trim();



    if (!phone) {


        UI.customer.phone.classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'شماره تلفن الزامی است.'
        );


        UI.customer.phone.focus();


        return false;

    }
    if (!/^09\d{9}$/.test(phone)) {


        UI.customer.phone.classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'فرمت شماره تلفن صحیح نیست.'
        );


        UI.customer.phone.focus();


        return false;

    }

    // نام

    if (!UI.customer.name.value.trim()) {


        UI.customer.name.classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'نام مشتری الزامی است.'
        );


        UI.customer.name.focus();


        return false;

    }



    // جنسیت

    if (![...UI.customer.genderRadios].some(r => r.checked)) {


        UI.customer.genderRadios[0]
            .classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'جنسیت را انتخاب کنید.'
        );


        return false;

    }












    // سن

    if (![...UI.customer.ageGroupRadios].some(r => r.checked)) {


        UI.customer.ageGroupRadios[0]
            .classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'بازه سنی را انتخاب کنید.'
        );


        return false;

    }




    // سازمان

    if (!UI.hidden.organizationId?.value) {


        UI.search.organizationName
            .classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'قرارداد مرتبط را انتخاب کنید.'
        );


        return false;

    }




    // نحوه آشنایی

    if (isCustomerFieldRequired(UI.customer.relationType) && !UI.customer.relationType.value) {


        UI.customer.relationType
            .classList.add('input-error');


        showFormError(
            UI.forms.customer,
            'نحوه آشنایی را انتخاب کنید.'
        );


        return false;

    }

    // دلیل مراجعه
    if (isCustomerFieldRequired(UI.customer.visitReason) && !UI.customer.visitReason.value) {
        UI.customer.visitReason.classList.add('input-error');
        showFormError(UI.forms.customer, 'دلیل مراجعه را انتخاب کنید.');
        return false;
    }

    // نتیجه مراجعه
    if (isCustomerFieldRequired(UI.customer.visitResult) && !UI.customer.visitResult.value) {
        UI.customer.visitResult.classList.add('input-error');
        showFormError(UI.forms.customer, 'نتیجه مراجعه را انتخاب کنید.');
        return false;
    }



    return true;

}
function validateOrderForm() {


    prepareFormData();


    clearValidationErrors(UI.forms.order);



    const categoryId =
        UI.hidden.categoryId.value;



    const productText =
        productSelect.getText();



    if (!categoryId) {


        UI.search.categoryName
            .classList.add('input-error');


        showFormError(
            UI.forms.order,
            'گروه محصول را انتخاب کنید.'
        );


        return false;

    }




    if (categoryId && !productText) {


        UI.search.productName
            .classList.add('input-error');


        showFormError(
            UI.forms.order,
            'متن محصول را وارد کنید.'
        );


        return false;

    }



    return true;

}


// 1. رویداد کلیک روی دکمه استعلام/پاک کردن
// دکمه استعلام مشتری
if (UI.buttons.inquire) {

    UI.buttons.inquire.addEventListener('click', async (event) => {

        event.preventDefault();

        if (isEditingCustomer) {

            UI.headers.customer.textContent = "افزودن مشتری";

            clearCustomerForm();

            return;
        }

        const phone = UI.customer.phone.value.trim();

        // تلفن

        if (!phone) {


            UI.customer.phone.classList.add('input-error');


            showFormError(
                UI.forms.customer,
                'شماره تلفن الزامی است.'
            );


            UI.customer.phone.focus();


            return false;

        }
        if (!/^09\d{9}$/.test(phone)) {


            UI.customer.phone.classList.add('input-error');


            showFormError(
                UI.forms.customer,
                'فرمت شماره تلفن صحیح نیست.'
            );


            UI.customer.phone.focus();


            return false;

        }

        const formData = createFormData({
            customer_phone_number: phone
        });

        try {

            const result = await Ajax.send(
                targetPhpFile,
                'get_customer_by_number',
                formData
            );

            if (result.success && result.customer) {

                UI.headers.customer.textContent = "ویرایش مشتری";

                // UI.errors.phone.textContent = '';
                // UI.errors.phone.style.display = 'block';

                setCustomerFormState(
                    true,
                    result.customer
                );

                console.log("Customer found:", result.customer);

                return;
            }

            displayError(
                'customerPhone',
                'مشتری با این شماره تلفن یافت نشد.'
            );

        } catch (error) {

            console.error("Error caught in searchCustomer:", error);

            if (error.details) {

                showError(
                    `خطا: ${error.message}\n\nجزئیات: ${error.details.responseText || error.details.errorThrown}`
                );

            } else {

                showError(`خطا: ${error.message}`);

            }

        }

    });

}

// تابع برای تنظیم وضعیت فرم مشتری (فعال/غیرفعال کردن فیلدها، تغییر دکمه‌ها)
function setCustomerFormState(editMode, customer = null) {

    isEditingCustomer = editMode;
    if (editMode) {

        if (customer) {

            UI.hidden.customerId.value = customer.id ?? '';

            UI.customer.name.value = customer.customer_name ?? '';
            UI.customer.phone.value = customer.customer_phone_number ?? '';

            UI.customer.genderRadios.forEach(radio => {
                radio.checked = radio.value == customer.gender;
            });

            UI.customer.ageGroupRadios.forEach(radio => {
                radio.checked = radio.value == customer.age_group;
            });

            UI.customer.relationType.value =
                customer.information_source_id ?? '';

            UI.customer.nationalCode.value =
                customer.nationalCode ?? '';

            UI.customer.address.value =
                customer.customer_address ?? '';

            UI.customer.description.value =
                customer.customer_description ?? '';

            UI.customer.officialPosition.value =
                customer.customer_official_position ?? '';

            if (UI.customer.visitReason) UI.customer.visitReason.value = customer.visit_reason_id ?? '';
            if (UI.customer.visitResult) UI.customer.visitResult.value = customer.visit_result_id ?? '';

            setOrganizationField(
                customer.contract_id,
                customer.organization_name
            );

            clearErrors();

            originalCustomerPhone =
                customer.customer_phone_number;

        }

        UI.customer.phone.disabled = true;
        UI.customer.phone.readOnly = true;
        if (UI.buttons.inquire) {
            UI.buttons.inquire.textContent = 'پاک کردن فرم';
        }
        if (UI.buttons.customerSave) {
            UI.buttons.customerSave.textContent = 'ویرایش';
        }


    } else {

        UI.hidden.customerId.value = '';

        UI.customer.name.value = '';
        UI.customer.phone.value = '';
        UI.customer.relationType.value = '';
        UI.customer.nationalCode.value = '';
        UI.customer.address.value = '';
        UI.customer.description.value = '';
        UI.customer.officialPosition.value = '';
        if (UI.customer.visitReason) UI.customer.visitReason.value = '';
        if (UI.customer.visitResult) UI.customer.visitResult.value = '';

        UI.customer.genderRadios.forEach(r => r.checked = false);
        UI.customer.ageGroupRadios.forEach(r => r.checked = false);

        setOrganizationField('', '');

        originalCustomerPhone = '';

        UI.customer.phone.disabled = false;
        UI.customer.phone.readOnly = false;
        if (UI.buttons.inquire) {
            UI.buttons.inquire.textContent = 'استعلام';
        }
        if (UI.buttons.customerSave) {
            UI.buttons.customerSave.textContent = 'ذخیره';
        }


    }

}

// تابع برای تنظیم وضعیت فرم مشتری (فعال/غیرفعال کردن فیلدها، تغییر دکمه‌ها)
async function setOrderFormState(editMode, order = null) {


    isEditing = editMode;


    if (editMode) {


        if (order) {


            UI.hidden.orderId.value =
                order.id ?? '';



            UI.order.description.value =
                order.order_description ?? '';



            setCategoryField(
                order.category_id,
                order.category_name
            );


            await loadCategoryProducts(
                order.category_id
            );


            setProductField(
                order.product_ids,
                order.product_search_text
            );



            clearValidationErrors(UI.forms.order);


        }


    } else {


        UI.order.description.value = '';

        UI.hidden.orderId.value = '';

        setCategoryField('', '');

        setProductField('', '');

    }

}


// تابع برای تنظیم فیلدهای سازمان (سازگار با کامپوننت شما)

function setSearchField(input, hidden, id = '', name = '') {
    if (!input || !hidden) return;

    input.value = name;
    hidden.value = id;
    input.dataset.value = id;

}

function setOrganizationField(orgId, orgName) {
    const orgInput = document.getElementById("organization-name");
    const orgHidden = document.getElementById("organizationId");
    setSearchField(


        orgInput,
        orgHidden,
        orgId,
        orgName
    );
}


function setCategoryField(catId, catName) {
    const catInput = document.getElementById("category-name");
    const catHidden = document.getElementById("categoryId");
    setSearchField(
        catInput,
        catHidden,
        catId,
        catName
    );
}

function setProductField(proId, proName) {
    const proInput = document.getElementById("product-name");
    const proHidden = document.getElementById("productId");
    setSearchField(
        proInput,
        proHidden,
        proId,
        proName
    );
}

function clearForm(modal, resetCallback) {

    resetCallback(false);

    modal.querySelectorAll('.aut-error').forEach(error => {
        error.textContent = '';
    });

    modal.querySelectorAll('.input-error').forEach(field => {
        field.classList.remove('input-error');
    });

}

function clearCustomerForm() {
    clearForm(
        UI.modals.customer,
        setCustomerFormState
    );
}

function clearOrderForm() {
    clearForm(
        UI.modals.order,
        setOrderFormState
    );
}

function displayError(elementId, message) {

    const errorElement = document.getElementById(`error_${elementId}`);
    if (errorElement) {
        // alert(`error_${elementId}-${message}`);
        errorElement.textContent = message;
        errorElement.style.display = "block";
    }
    // همچنین می‌توانید کلاسی برای هایلایت کردن فیلد اضافه کنید
    const inputElement = document.getElementById(elementId === 'customer_phone_number' ? 'customerPhone' :
        elementId ===
            'customer_name' ? 'customerName' : elementId);
    if (inputElement) {
        inputElement.classList.add('input-error'); // فرض می‌کنیم کلاسی برای نمایش خطا داریم
    }
}

// تابع پاک کردن خطاها
function clearErrors() {
    const errorElements = document.querySelectorAll('.aut-error');
    errorElements.forEach(el => el.textContent = "");
    const errorclass = document.querySelectorAll('.input-error');
    //alert(errorclass.length);
    errorclass.forEach(el => {
        el.classList.remove('input-error');
    });

}

// کدهای انتقال مقادیر ورودی دراباکس لایوسرچ به input پنهان
function prepareFormData() {


    UI.hidden.organizationId.value =
        organizationSelect.getValue() || '';



    UI.hidden.categoryId.value =
        categorySelect.getValue() || '';



    document
        .getElementById('productSearchText')
        .value =
        productSelect.getText();



}

//کد های مربوط به ایجاد دراپ باکس های لایو سرچ 
function createSearchSelect(containerId, options = {}) {

    const {
        items = [],
        onSelect = null
    } = options;


    const container = UI.search[containerId];

    container.classList.add("search-select");


    container.innerHTML = `

        <input 
            type="text" 
            id="${containerId}-name" 
            class="search-input"
            autocomplete="off">
<input 
    type="hidden"
    id="${containerId}Id"
    name="${containerId}Id">


        <ul class="search-list"></ul>

    `;


    const input =
        container.querySelector(".search-input");


    const list =
        container.querySelector(".search-list");


    let sourceItems = items;



    function render(items) {


        list.innerHTML = "";


        items.forEach(item => {


            const li = document.createElement("li");


            li.textContent = item.label;

            li.dataset.value = item.value;


            list.appendChild(li);


        });


        list.style.display =
            items.length ? "block" : "none";

    }



    function prepareSearchWords(text) {

        text = text
            .trim()
            .toLowerCase();

        const words = text
            .split(/\s+/)
            .filter(word => word);


        return words.map(word => {

            // اگر فقط عدد بود
            if (/^\d+$/.test(word)) {

                return {
                    value: ` ${word} `,
                    isNumber: true
                };

            }


            return {
                value: word,
                isNumber: false
            };

        });

    }
    // function search(term) {


    //     if (!term.trim()) {

    //         render(sourceItems.slice(0, 50));

    //         return;

    //     }



    //     const words = prepareSearchWords(term);



    //     const result =
    //         sourceItems.filter(item => {


    //             const label =
    //                 ` ${item.label.toLowerCase()} `;



    //             return words.every(word => {


    //                 if (word.isNumber) {

    //                     return label.includes(word.value);

    //                 }


    //                 return label.includes(word.value);


    //             });


    //         });



    //     render(result);

    // }


function search(term) {
    const productIdsInput = document.getElementById("productIds");

    if (!term.trim()) {
        render(sourceItems.slice(0, 50));
        if (productIdsInput) productIdsInput.value = '';
        return;
    }

    const words = prepareSearchWords(term);

    const result = sourceItems.filter(item => {
        const label = ` ${item.label.toLowerCase()} `;
        return words.every(word => label.includes(word.value));
    });

    render(result);

    if (productIdsInput) {
        if (result.length === 1) {
            productIdsInput.value = `|${result[0].value}|`;
        } else {
            productIdsInput.value = '|' + result.map(item => item.value).join('|') + '|';
        }
    }
}


    input.addEventListener("focus", () => {

        render(sourceItems.slice(0, 50));

    });


    input.addEventListener("input", () => {


        if (input.value.trim() === '') {


            input.dataset.value = '';


            document
                .getElementById(containerId + "Id")
                .value = '';


        }



        if (containerId === "product") {


            clearProductIds();


        }



        search(input.value);


    });





    list.addEventListener("click", e => {


        if (e.target.tagName === "LI") {


            input.value =
                e.target.textContent;


            input.dataset.value =
                e.target.dataset.value;



            document
                .getElementById(containerId + "Id")
                .value =
                e.target.dataset.value;



            list.style.display = "none";



            onSelect?.({

                value: e.target.dataset.value,

                label: e.target.textContent

            });


        }


    });





    document.addEventListener("click", e => {

        if (!container.contains(e.target)) {

            list.style.display = "none";

        }

    });





    return {


        getValue() {

            return input.dataset.value || null;

        },


        getText() {

            return input.value.trim();

        },


        setItems(newItems) {


            sourceItems = newItems;


            render(sourceItems.slice(0, 50));


        },


        clear() {

            input.value = "";

            input.dataset.value = "";


            document
                .getElementById(containerId + "Id")
                .value = "";


            if (containerId === "product") {

                const searchText =
                    document.getElementById("productSearchText");


                if (searchText) {
                    searchText.value = "";
                }

            }

        },


        setValue(id, name) {


            input.value = name;

            input.dataset.value = id;


            document
                .getElementById(containerId + "Id")
                .value = id;


        }


    };


}
function prepareProductIdsBeforeSubmit(){


    const productIds =
        document.getElementById("productIds");


    const text =
        productSelect.getText();



    // اگر قبلاً انتخاب شده
    if(productIds.value){

        return;

    }



    // اگر فقط متن وارد شده
    if(text){


        const result =
            productCache.filter(item=>{


                return item.label
                .toLowerCase()
                .includes(
                    text.toLowerCase()
                );


            });



        if(result.length){


            productIds.value =
                "|" +
                result
                .map(item=>item.value)
                .join("|")
                +
                "|";


        }


    }


}


async function loadSearchItems(operation, mapItem, params = {}) {

    const formData = createFormData(params);

    const data = await Ajax.send(
        targetPhpFileBD,
        operation,
        formData
    );

    if (!data?.success) {
        console.error(data?.message);
        return [];
    }

    return data.items.map(mapItem);

}

function clearProductIds() {

    const input =
        document.getElementById("productIds");


    if (input) {

        input.value = "";

    }

}
const productSelect =
    createSearchSelect(
        "product",
        {

            onSelect: (item) => {


                const productIds =
                    document.getElementById("productIds");


                if (productIds) {

                    productIds.value =
                        "|" + item.value + "|";

                }


            }

        });




const categorySelect =
    createSearchSelect(
        "category",
        {

            onSelect: (item) => {


                productSelect.clear();


                clearProductIds();


                loadCategoryProducts(
                    item.value
                );


            }

        });

const organizationSelect =
    createSearchSelect("organization");

function refreshSearchElements() {

    UI.search.organizationName =
        document.getElementById('organization-name');

    UI.search.categoryName =
        document.getElementById('category-name');

    UI.search.productName =
        document.getElementById('product-name');

    UI.hidden.organizationId =
        document.getElementById('organizationId');

    UI.hidden.categoryId =
        document.getElementById('categoryId');

    UI.hidden.productId =
        document.getElementById('productId');
}
async function loadBaseSelectors() {


    const org =
        await Ajax.send(
            targetPhpFileBD,
            'get_organizations',
            createFormData()
        );


    if (org.success) {


        organizationCache =
            org.items.map(item => ({

                value: item.id,

                label: item.organization_name

            }));


        organizationSelect.setItems(
            organizationCache
        );

    }




    const cat =
        await Ajax.send(
            targetPhpFileBD,
            'get_categories',
            createFormData()
        );



    if (cat.success) {


        categoryCache =
            cat.items.map(item => ({

                value: item.id,

                label: item.category_name

            }));


        categorySelect.setItems(
            categoryCache
        );


    }



}



loadBaseSelectors();

refreshSearchElements();
async function loadCategoryProducts(categoryId) {


    const data =
        await Ajax.send(

            targetPhpFileBD,

            'get_products',

            createFormData({

                categoryId

            })

        );



    if (!data.success) {

        productCache = [];

        productSelect.setItems([]);

        return;

    }



    productCache =
        data.items.map(item => ({

            value: item.id,

            label: item.product_name

        }));



    productSelect.setItems(
        productCache
    );


}
function toggleExtraFields() {

    if (
        UI.sections.extra.style.display === "none" ||
        UI.sections.extra.style.display === ""
    ) {

        UI.sections.extra.style.display = "contents";
        UI.sections.first.style.display = "none";

        UI.icons.extra.textContent = "-";
        UI.icons.first.textContent = "+";

    } else {

        UI.sections.extra.style.display = "none";
        UI.icons.extra.textContent = "+";

    }

}

function toggleFirstFields() {

    if (
        UI.sections.first.style.display === "none" ||
        UI.sections.first.style.display === ""
    ) {

        UI.sections.first.style.display = "contents";
        UI.sections.extra.style.display = "none";

        UI.icons.first.textContent = "-";
        UI.icons.extra.textContent = "+";

    } else {

        UI.sections.first.style.display = "none";
        UI.icons.first.textContent = "+";

    }

}

function openCustomerModal(mode = "add") {

    UI.headers.customer.textContent =
        mode === "edit" ?
            "ویرایش مشتری" :
            "افزودن مشتری";

    new bootstrap.Modal(UI.modals.customer).show();

}

function closeCustomerModal(mode = "cancel") {

    clearCustomerForm();

    if (mode === "cancel") {
        clearOrderForm();
    }

    bootstrap.Modal
        .getInstance(UI.modals.customer)
        ?.hide();

}

function openOrderModal(mode = "edit") {

    orderFormMode = mode === "edit" ?
        "edit" :
        "addByCustomerModal";

    UI.headers.order.textContent =
        mode === "edit" ?
            "ویرایش سفارش" :
            "افزودن سفارش";

    bootstrap.Modal
        .getInstance(UI.modals.customer)
        ?.hide();

    new bootstrap.Modal(UI.modals.order).show();

}

function closeOrderModal(mode = "cancel") {

    UI.labels.orderCustomer.style.display = "none";

    if (mode === "cancel") {
        clearOrderForm();
    }

    if (orderFormMode === "addByCustomerModal") {
        openCustomerModal(isEditingCustomer ? "edit" : "add");
    }

    bootstrap.Modal
        .getInstance(UI.modals.order)
        ?.hide();

}

if (UI.buttons.customerEdit) {

    UI.buttons.customerEdit.addEventListener('click', async () => {

        const selectedCheckboxes =
            UI.tables.customer.querySelectorAll('tbody .rowCheck:checked');

        const selectedIds = [];

        selectedCheckboxes.forEach(checkbox => {

            const rowId = checkbox.getAttribute('name');

            if (rowId) {
                selectedIds.push(rowId);
            }

        });

        if (selectedIds.length === 0) {

            showInfo("لطفاً حداقل یک مورد برای ویرایش انتخاب کنید.", 'توجه');
            return;

        }

        if (selectedIds.length > 1) {

            showWarning("فقط یک مشتری را برای ویرایش انتخاب کنید.");
            return;

        }

        const formData = createFormData({
            id: selectedIds[0]
        });

        try {

            const result = await Ajax.send(
                targetPhpFile,
                'get_customer_by_id',
                formData
            );

            if (result.success && result.customer) {

                if (UI.errors.phone) {

                    UI.errors.phone.textContent = '';
                    UI.errors.phone.style.display = 'block';

                }



                openCustomerModal("edit");

                setCustomerFormState(true, result.customer);

                console.log("Customer found:", result.customer);

                return;
            } else {

                showError(result);
            }

            displayError(
                'customerPhone',
                'مشتری با این شماره تلفن یافت نشد.'
            );

            setCustomerFormState(false);

        } catch (error) {

            console.error("خطا در دریافت یا نمایش اطلاعات مشتری:", error);

            showError("خطا در بارگذاری اطلاعات مشتری. لطفاً دوباره امتحان کنید.");

        }

    });

} else {

    console.error("دکمه ویرایش مشتری پیدا نشد.");

}
if (UI.buttons.OrderUndo) {

    UI.buttons.OrderUndo.addEventListener('click', async () => {

        const selectedCheckboxes = document.querySelectorAll(
            '#orderTable tbody tr .rowCheckOrder:checked'
        );

        const selectedIds = [];

        selectedCheckboxes.forEach(checkbox => {

            const rowId = checkbox.getAttribute('name');

            if (rowId) {
                selectedIds.push(rowId);
            }

        });


        if (selectedIds.length > 0) {

            if (!(await confirmAction(
                `آیا اطمینان دارید که می‌خواهید ${selectedIds.length} مورد انتخاب شده را برگشت (فعال) کنید؟`
            )).isConfirmed) {
                return;
            }


            console.log(
                "ارسال درخواست برگشت برای ID های:",
                selectedIds
            );

            await sendOrderUndoRequest(selectedIds);

            getOrderList();

        } else {

            showInfo("هیچ موردی برای برگشت انتخاب نشده است.");

        }

    });

} else {

    console.error("دکمه برگشت سفارش پیدا نشد.");

}


async function sendOrderUndoRequest(ids) {
    const formData = createFormData();

    if (Array.isArray(ids)) {

        if (ids.length === 1) {

            formData.append('id', ids[0]);

        } else {

            ids.forEach(id => {
                formData.append('ids[]', id);
            });

        }

    } else {

        formData.append('id', ids);

    }


    const result = await Ajax.send(targetPhpFileOrder, 'undo_delete_order', formData);
    console.log("orders Delet :", JSON.stringify(result));
}
//توابع مربوط دکمه برگشت مشتری
// دکمه حذف مشتری
if (UI.buttons.CustomerUndo) {

    UI.buttons.CustomerUndo.addEventListener('click', async () => {

        const selectedIds = [...UI.tables.customer.querySelectorAll('tbody .rowCheck:checked')]
            .map(item => item.getAttribute('name'))
            .filter(Boolean);

        if (!selectedIds.length) {
            showInfo("هیچ موردی برای برگشت انتخاب نشده است.", 'توجه');
            return;
        }


        if (!(await confirmAction(
            `آیا اطمینان دارید که می‌خواهید ${selectedIds.length} مورد انتخاب شده را برگشت (فعال) کنید؟`
        )).isConfirmed) {
            return;
        }

        console.log("ارسال درخواست برگشت:", selectedIds);

        await sendCustomerUndoRequest(selectedIds);

        getCustomerList();

    });

} else {

    console.error("دکمه برگشت مشتری پیدا نشد.");

}

async function sendCustomerUndoRequest(ids) {
    let formData;

    if (Array.isArray(ids)) {

        if (ids.length === 1) {

            formData = createFormData({
                id: ids[0]
            });

        } else {

            formData = createFormData();

            ids.forEach(id => formData.append('ids[]', id));

        }

    } else {

        formData = createFormData({
            id: ids
        });

    }

    const result = await Ajax.send(targetPhpFile, 'undo_delete_customer', formData);
    console.log("Customer Delet :", JSON.stringify(result));


}

//---------------- جدول سفارشات  ----------------------
// داده‌های نمونه برای سفارشات

const branchSelect_order = document.getElementById('branch_id_order');
const startDateInput_order = document.getElementById('start_date_order');
const endDateInput_order = document.getElementById('end_date_order');
let currentPage = 1;
const orderData = [];

let filteredOrderData = [...orderData];
let currentOrderPage = 1;
const orderRowsPerPage = 10; // یا هر تعداد که می‌خواهید

const CurrentOrderFilters = {
    customer_name: "",
    customer_phone: "",
    customer_age_group: "",
    organization_name: "",
    category_name: "",
    product_name: "",
    order_status_name: "",
    customer_branch_name: "",
    created_at: "",
    branch_id: "", // اضافه شد
    start_date: "", // اضافه شد
    end_date: "" // اضافه شد
};

function renderOrderTable(tableRowsData) {
    const tbody = document.querySelector("#orderTable tbody");
    tbody.innerHTML = "";

    tableRowsData.forEach(row => {
        tbody.innerHTML += `
        <tr>
             
                                <td><input value="${row.id}" name="${row.id}" type="checkbox" class="rowCheckOrder"></td>             
      
            <td>${row.customer_gender} ${row.customer_name}</td>
            <td>${row.customer_phone}</td>
            <td>${row.customer_age_group}</td>
            <td>${row.organization_name}</td>
            <td>${row.category_name}</td>
            <td>${row.product_name}</td>
            <td>${row.order_description}</td>
            <td>${row.order_status_name}</td>
            <td>${row.customer_branch_name}</td>
            <td data-value="${row.created_at}">${row.created_at_sh}</td>
            <td>
                <div class="dropdown">
                    <button
                        class="btn btn-danger btn-sm dropdown-toggle"
                        type="button"
                        data-bs-toggle="dropdown">
                        مشاهده
                    </button>

                    <ul class="dropdown-menu shadow">
                        <li>
                            <a class="dropdown-item order-history" href="#" data-id="${row.id}">
                                تاریخچه سفارش
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <a class="dropdown-item text-danger order-delete" href="#" data-id="${row.id}">
                                برگشت سفارش
                            </a>
                        </li>
                    </ul>
                </div>
            </td>
        </tr>`;
    });

    bindOrderActions();
}

let orderActionsBound = false;

function bindOrderActions() {
    if (orderActionsBound) {
        return;
    }


    orderActionsBound = true;

    document.addEventListener('click', async function (e) {

        if (e.target.classList.contains('order-history')) {
            e.preventDefault();
            const orderId = e.target.dataset.id;
            showOrderHistory(orderId);
        }

        if (e.target.classList.contains('order-sms')) {
            e.preventDefault();
            const orderId = e.target.dataset.id;
            openSmsModal(orderId);
        }

        if (e.target.classList.contains('order-status')) {
            e.preventDefault();
            const orderId = e.target.dataset.id;

            openOrderStatusModal(orderId);
        }

        if (e.target.classList.contains('order-delete')) {
            e.preventDefault();
            const orderId = e.target.dataset.id;


            if (!(await confirmAction(
                'آیا از برگشت این سفارش مطمئن هستید؟'
            )).isConfirmed) {
                return;
            }

            await sendOrderUndoRequest([orderId]);
            getOrderList(currentPage);
        }
    });
}

function openOrderStatusModal(orderId) {
    // مقداردهی ID سفارش به اینپوت مخفی
    document.getElementById('statusOrderId').value = orderId;
    document.getElementById('statusModalOrderNo').innerText = '#' + orderId;

    // نمایش مودال بوت استرپ
    const statusModal = new bootstrap.Modal(document.getElementById('orderStatusModal'));
    statusModal.show();
}



// async function showOrderHistory(orderId) {
//     const formData = createFormData({
//         orderId: orderId
//     });

//     const result = await Ajax.send(targetPhpFileOrder, 'get_order_history', formData);

//     if (!result.success) {
//         showError(result.message);
//         return;
//     }

//     // renderTimeline(result.data.timeline);

//     const myModal = new bootstrap.Modal(document.getElementById('orderHistoryModal'));
//     renderTimeline(result.data.timeline, result.data.productMap, result.data.categoryMap);

//     myModal.show();
// }
async function showOrderHistory(orderId) {
    const formData = createFormData({
        orderId: orderId
    });

    const result = await Ajax.send(
        targetPhpFileOrder,
        'get_order_history',
        formData
    );

    if (!result.success) {
        showError(result.message);
        return;
    }

    const container = document.getElementById(
        'orderTimelineContainer'
    );

    if (!container) {
        console.error(
            'المنت orderTimelineContainer پیدا نشد.'
        );
        return;
    }

    renderTimeline(
        result.data.timeline,
        container,
        result.data.productMap || {},
        result.data.categoryMap || {}
    );

    const modalElement = document.getElementById(
        'orderHistoryModal'
    );

    if (!modalElement) {
        console.error(
            'المنت orderHistoryModal پیدا نشد.'
        );
        return;
    }

    const myModal = new bootstrap.Modal(modalElement);
    myModal.show();
}


function renderTimeline(timeline, container, productMap = {}, categoryMap = {}) {


    const actionMap = {
        create_order: 'ایجاد سفارش',
        update_order: 'ویرایش سفارش',
        delete_order: 'حذف سفارش',
        create_customer: 'ایجاد مشتری',
        add_customer: 'ایجاد مشتری',
        update_customer: 'ویرایش مشتری',
        send_sms: 'ارسال پیامک'
    };
    if (!timeline.length) {
        container.innerHTML = '<div class="text-muted text-center p-3">موردی یافت نشد</div>';
        return;
    }

    // دیکشنری ترجمه فیلدها برای نمایش زیباتر
    const fieldLabels = {
        'product_id': 'محصول',
        'category_id': 'دسته بندی',
        'order_status_id': 'وضعیت سفارش',
        'customer_id': 'مشتری',
        'order_description': 'توضیحات سفارش',
        'customer_name': 'نام مشتری',
        'customer_phone_number': 'شماره تماس'
    };

    let html = `<div class="timeline">`;

    timeline.forEach(item => {
        let logHtml = '';
        const titleParts = item.title.split(' (توسط: ');
        let displayTitle = item.title;
        let actionText = actionMap[titleParts[0]] || titleParts[0];

        if (titleParts.length > 1) {
            // جدا کردن نام کاربر برای استایل‌دهی رنگی
            displayTitle = `<span class="badge bg-info-subtle text-info fw-normal float-start" style="font-size:12px;">
                        ${actionText}
                        </span><span class="badge bg-info-subtle text-info fw-normal float-start" style="font-size:12px;">
                        👤 ${titleParts[1].replace(')', '')}
                        </span>`;
        }
        // بررسی وجود دیتای تغییرات (JSON)
        if (item.log_json) {
            try {
                const changes = JSON.parse(item.log_json);
                logHtml =
                    '<div class="mt-2 p-2 bg-white rounded border-start border-3 border-warning small">';

                for (const [field, values] of Object.entries(changes)) {
                    if (values && typeof values === 'object' && 'old' in values) {

                        let oldValue = values.old;
                        let newValue = values.new;

                        // عملیات ترجمه ID به نام
                        if (field === 'product_id') {
                            oldValue = productMap[oldValue] || oldValue;
                            newValue = productMap[newValue] || newValue;
                        } else if (field === 'category_id') {
                            oldValue = categoryMap[oldValue] || oldValue;
                            newValue = categoryMap[newValue] || newValue;
                        }

                        const label = fieldLabels[field] || field;
                        logHtml += `
                            <div class="mb-1">
                                <span class="fw-bold text-secondary">${label}:</span> 
                                <span class="text-danger text-decoration-line-through mx-1">${oldValue ?? 'خالی'}</span>
                                <span class="text-muted">←</span>
                                <span class="text-success fw-bold mx-1">${newValue ?? 'خالی'}</span>
                            </div>`;
                    }
                }
                logHtml += '</div>';
            } catch (e) {
                console.error(e);
            }
        }

        html += `
            <div class="timeline-item mb-3 p-3 border rounded shadow-sm bg-light">
              <div class="d-flex justify-content-between align-items-center mb-1">
               <div class="fw-bold text-primary border-bottom border-primary pb-1 w-100">
            ${displayTitle}
             </div>
             <div class="small text-muted ps-2" style="direction: ltr; min-width: 140px; text-align: right;">
                    ${item.event_time}
                </div>
            </div>

            <div class="text-dark mt-2" style="font-size: 0.9rem;">
                ${item.description ?? ''}
            </div>

            ${logHtml} <!-- نمایش تغییرات فیلدها اینجا اضافه شد -->
         </div>`;
    });
    html += `</div>`;
    container.innerHTML = html;
}



function renderOrderPagination(totalPages) {
    const container = document.getElementById("orderPagination");
    container.innerHTML = "";

    if (totalPages <= 1) return;

    const maxVisible = 5;
    const pages = new Set();

    // صفحه اول و آخر همیشه نمایش داده شوند
    pages.add(1);
    pages.add(totalPages);

    // تعیین محدوده صفحات اطراف صفحه جاری
    const half = Math.floor(maxVisible / 2);

    let start = Math.max(2, currentPage - half);
    let end = Math.min(
        totalPages - 1,
        start + maxVisible - 3
    );

    // تنظیم محدوده در نزدیکی انتهای صفحات
    start = Math.max(2, end - (maxVisible - 3));

    for (let i = start; i <= end; i++) {
        pages.add(i);
    }

    const sortedPages = [...pages].sort((a, b) => a - b);

    // ساخت دکمه صفحه
    function addButton(label, page, disabled = false, active = false) {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.innerText = label;
        btn.disabled = disabled;

        if (active) {
            btn.classList.add("active");
        }

        btn.onclick = () => {
            if (!disabled && page !== currentPage) {
                getOrderList(page);
            }
        };

        container.appendChild(btn);
    }

    // صفحه قبلی
    addButton("‹", currentPage - 1, currentPage === 1);

    let previous = 0;

    sortedPages.forEach(page => {
        // نمایش سه‌نقطه بین صفحات غیرمتوالی
        if (previous && page - previous > 1) {
            const dots = document.createElement("span");
            dots.innerText = "…";
            dots.className = "pagination-dots";
            container.appendChild(dots);
        }

        addButton(
            page,
            page,
            false,
            page === currentPage
        );

        previous = page;
    });

    // صفحه بعدی
    addButton("›", currentPage + 1, currentPage === totalPages);
}


document.querySelectorAll(".filter-input-order, .filter-select-order").forEach(el => {
    const key = el.dataset.col;

    const eventType = el.tagName.toLowerCase() === "select" ? "change" : "input";
    el.addEventListener(eventType, function () {
        const value = el.value.trim();
        updateOrderFilters({
            [key]: value
        });
    });
});



function updateOrderFilters(newFilters) {
    Object.assign(CurrentOrderFilters, newFilters);
    currentPage = 1; // ریست کردن صفحه به صفحه اول هنگام تغییر فیلتر
    getOrderList(); // دریافت مجدد لیست با فیلترهای جدید
}

//تابع getOrderList 
async function getOrderList(page = 1) {

    currentPage = page;

    const filters = {
        limit: orderRowsPerPage,
        offset: orderRowsPerPage * (currentPage - 1),
        ...Object.fromEntries(
            Object.entries(CurrentOrderFilters)
                .filter(([_, value]) => value !== "")
        )
    };

    const formData = createFormData(filters);


    const debugData = {};

    for (const [key, value] of formData.entries()) {

        if (!debugData[key]) {
            debugData[key] = [];
        }

        debugData[key].push(value);
    }

    console.log(
        "ارسال سفارشات:",
        JSON.stringify(debugData, null, 2)
    );


    const result = await Ajax.send(
        targetPhpFileOrder,
        "get_deleted_order_list",
        formData
    );


    console.log("Order found:", result.orders);


    if (!result.success) {

        console.warn(
            "Server returned error:",
            result.message
        );

        return;
    }


    const orderDataForPage = result.orders.map(order => ({

        id: order.id,
        customer_id: order.customer_id,

        customer_name: order.customer_name,
        customer_gender: order.customer_gender,
        customer_phone: order.customer_phone,
        customer_age_group: order.customer_age_group,

        category_name: order.category_name,
        product_name: order.product_search_text,

        order_description: order.order_description,

        organization_name: order.organization_name,
        customer_branch_name: order.customer_branch_name,

        order_status_name: order.order_status_name,

        created_at_sh: order.created_at_sh,
        created_at: order.created_at

    }));


    console.log("result found:", result.orders);


    filteredOrderData = orderDataForPage;


    renderOrderTable(orderDataForPage);

    renderOrderPagination(result.total_pages);


    const container = document.getElementById("orderPagination");

    const btn = document.createElement("button");

    btn.innerText = `تعداد کل: ${result.total_rows}`;

    container.appendChild(btn);

}
document.getElementById("selectAllOrders").addEventListener("change", function () {
    document.querySelectorAll(".rowCheckOrder").forEach(ch => ch.checked = this.checked);
});

getOrderList(1);

if (branchSelect_order) {
    branchSelect_order.addEventListener('change', function () {
        updateOrderFilters({
            branch_id: this.value
        });
    });
}

if (startDateInput_order) {
    startDateInput_order.addEventListener('change', function () {
        updateOrderFilters({
            start_date: this.value
        });
    });
}

if (endDateInput_order) {
    endDateInput_order.addEventListener('change', function () {
        updateOrderFilters({
            end_date: this.value
        });
    });
}

const branchSelect = document.getElementById('branch_id');
const startDateInput = document.getElementById('start_date');
const endDateInput = document.getElementById('end_date');
const data = [];
let filteredData = [...data];

const rowsPerPage = 7;

const currentFilters = {
    customer_name: "",
    gender: "",
    customer_phone_number: "",
    age_group: "",
    organizationId: "",
    information_source: "",
    branch_id: "", // اضافه شد
    start_date: "", // اضافه شد
    end_date: "" // اضافه شد
};


function renderTable(tableRowsData) {

    const tbody = document.querySelector("#dataTable tbody");
    tbody.innerHTML = "";

    tableRowsData.forEach(row => {

        tbody.innerHTML += `
        <tr>

            <td>
                <input name="${row.id}" value="${row.id}" type="checkbox" class="rowCheck">
            </td>

            <td>${row.customer_name}</td>
            <td>${row.gender}</td>
            <td>${row.customer_phone_number}</td>
            <td>${row.age_group}</td>
            <td>${row.organization}</td>
            <td>${row.information_source}</td>
            <td data-value="${row.created_at}">
                ${row.created_at_sh}
            </td>

           <td>

    <div class="dropdown">

        <button
            class="btn btn-sm btn-danger dropdown-toggle"
            type="button"
            data-bs-toggle="dropdown"
            aria-expanded="false">

            مشاهده

        </button>

        <ul class="dropdown-menu">

            <li>
                <a class="dropdown-item customer-history"
                   href="#"
                   data-id="${row.id}"
                   
                   >
                    تاریخچه مشتری
                </a>
            </li>
           <li><hr class="dropdown-divider"></li>

            <li>
                <a class="dropdown-item text-danger customer-delete"
                   href="#"
                   data-id="${row.id}">
                    برگشت  مشتری
                </a>
            </li>

        </ul>

    </div>

</td>

        </tr>`;
    });

    bindCustomerActions();
}

let customerActionsBound = false;


function bindCustomerActions() {


    if (customerActionsBound) {
        return;
    }


    customerActionsBound = true;


    document.addEventListener('click', async function (e) {


        // تاریخچه مشتری
        if (e.target.classList.contains('customer-history')) {

            e.preventDefault();


            const customerId = e.target.dataset.id;


            console.log('History:', customerId);


            showCustomerHistory(customerId);

            return;
        }

        if (e.target.classList.contains('customer-delete')) {

            e.preventDefault();


            const customerId = e.target.dataset.id;



            if (!(await confirmAction(
                'آیا از برگشت این مشتری مطمئن هستید؟'
            )).isConfirmed) {
                return;
            }

            await sendCustomerUndoRequest([
                customerId
            ]);


            await getCustomerList(currentPage);


            return;
        }

    });

}

async function showCustomerHistory(customerId) {

    const formData = createFormData({
        customer_id: customerId
    });
    const result = await Ajax.send(targetPhpFile, 'get_customer_history', formData);


    if (!result.success) {
        showError(result.message);
        return;
    }

    let container = document.getElementById('customerTimelineContainer');
    // پاس دادن تایم‌لاین و نقشه‌های ترجمه
    renderTimeline(result.data.timeline, container, result.data.productMap, result.data.categoryMap);

    const myModal = new bootstrap.Modal(document.getElementById('customerHistoryModal'));
    myModal.show();
}


// تابع renderPagination باید تعداد کل صفحات را دریافت کند
function renderPagination(totalPages) {
    const container = document.getElementById("pagination");
    container.innerHTML = "";

    if (totalPages <= 1) return;

    const maxVisible = 5;
    const pages = new Set();

    // همیشه صفحه اول و آخر
    pages.add(1);
    pages.add(totalPages);

    // صفحات اطراف صفحه فعلی
    const half = Math.floor(maxVisible / 2);

    let start = Math.max(2, currentPage - half);
    let end = Math.min(totalPages - 1, start + maxVisible - 3);

    // اگر به انتهای فهرست نزدیک شدیم
    start = Math.max(2, end - (maxVisible - 3));

    for (let i = start; i <= end; i++) {
        pages.add(i);
    }

    const sortedPages = [...pages].sort((a, b) => a - b);

    function addButton(label, page, disabled = false, active = false) {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.innerText = label;
        btn.disabled = disabled;

        if (active) btn.classList.add("active");

        btn.onclick = () => {
            if (!disabled && page !== currentPage) {
                getCustomerList(page);
            }
        };

        container.appendChild(btn);
    }

    // صفحه قبلی
    addButton("‹", currentPage - 1, currentPage === 1);

    let previous = 0;

    sortedPages.forEach(page => {
        if (previous && page - previous > 1) {
            const dots = document.createElement("span");
            dots.innerText = "…";
            dots.className = "pagination-dots";
            container.appendChild(dots);
        }

        addButton(
            page,
            page,
            false,
            page === currentPage
        );

        previous = page;
    });

    // صفحه بعدی
    addButton("›", currentPage + 1, currentPage === totalPages);
}

document.querySelectorAll(".filter-input, .filter-select").forEach(el => {
    const key = el.dataset.col;

    const eventType = el.tagName.toLowerCase() === "select" ? "change" : "input";
    el.addEventListener(eventType, function () {
        const value = el.value.trim();
        updateFilters({
            [key]: value
        });
    });
});

function updateFilters(newFilters) {
    Object.assign(currentFilters, newFilters);
    currentPage = 1; // ریست کردن صفحه به صفحه اول هنگام تغییر فیلتر
    getCustomerList(); // دریافت مجدد لیست با فیلترهای جدید
}
//تابع getCustomerList 
async function getCustomerList(page = 1) { // یک پارامتر برای شماره صفحه اضافه می‌کنیم
    currentPage = page; // بروزرسانی currentPage

    const formData = createFormData({
        limit: rowsPerPage,
        offset: rowsPerPage * (currentPage - 1),
        ...Object.fromEntries(
            Object.entries(currentFilters).filter(([_, value]) => value !== '')
        )
    });
    // logFormData(formData);

    // فرض می‌کنیم Ajax.send از سرور اطلاعات pagination را برمی‌گرداند
    const result = await Ajax.send(targetPhpFile, "get_deleted_customer_list", formData);
    // console.log(result);
    console.log("Customer found:", result.customers);
    if (!result.success) {

        console.warn("Server returned error:", result.message);
        return;
    }

    // بروزرسانی کل داده‌ها یا داده‌های صفحه فعلی
    // اگر می‌خواهید فقط داده‌های صفحه فعلی را نگه دارید:
    const dataForPage = result.customers.map(c => ({
        id: c.id,
        customer_name: c.customer_name,
        gender: c.gender,
        customer_phone_number: c.customer_phone_number,
        age_group: c.age_group,
        organization: c.organization_name,
        information_source: c.information_source_name,
        created_at_sh: c.created_at_sh,
        created_at: c.created_at
    }));
    // console.log("dataForPage found:", dataForPage);
    // اگر داده‌های صفحه فعلی را نگه می‌دارید، پس filteredData را به این داده‌ها تغییر دهید
    // یا بهتر است یک ساختار داده جداگانه برای داده‌های کامل و فیلتر شده داشته باشید
    // فعلا فرض می‌کنیم filteredData را با داده‌های صفحه فعلی بروزرسانی می‌کنیم
    filteredData = dataForPage; // توجه: این ممکن است رفتار فیلترینگ را تحت تاثیر قرار دهد اگر فیلترها را اضافه کنید

    // استفاده از اطلاعات pagination از سرور


    // نمایش جدول با داده‌های صفحه فعلی
    renderTable(dataForPage); // تابع renderTable باید داده‌ها را به عنوان آرگومان بگیرد

    // نمایش pagination با استفاده از total_pages از سرور
    renderPagination(result.total_pages);
    const container = document.getElementById("pagination");
    const btn = document.createElement("button");
    btn.innerText = `تعداد کل: ${result.total_rows}`;
    // container.innerHTML = "";
    container.appendChild(btn);
}



document.getElementById("selectAll").addEventListener("change", function () {
    document.querySelectorAll(".rowCheck").forEach(ch => ch.checked = this.checked);
});
getCustomerList(1);


if (branchSelect) {
    branchSelect.addEventListener('change', function () {
        updateFilters({
            branch_id: this.value
        });
    });
}

if (startDateInput) {
    startDateInput.addEventListener('change', function () {
        updateFilters({
            start_date: this.value
        });
    });
}

if (endDateInput) {
    endDateInput.addEventListener('change', function () {
        updateFilters({
            end_date: this.value
        });
    });
}

// مربوط به export


if (window.permissions.exportOrders) {
    document.getElementById('exportOrderExcelBtn').addEventListener('click', function () {
        exportOrdersExcel();
    });

    function exportOrdersExcel() {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/orders/export'; // مسیر اکسپورت سفارشات
        form.style.display = 'none';

        const filters = collectOrderFilters();
        filters.deleted = 'deleted';
        console.table(filters); // جهت خطایابی در کنسول مرورگر

        Object.keys(filters).forEach(key => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = filters[key] ?? '';
            form.appendChild(input);
        });

        // افزودن توکن CSRF برای امنیت در سیستم شما
        const csrfToken = document.querySelector('input[name="_csrf_token"]')?.value;
        if (csrfToken) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_csrf_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function getFilterValue(id) {
        const el = document.getElementById(id);
        if (!el) {
            console.warn('Element not found:', id);
            return '';
        }
        return el.value || '';
    }

    function collectOrderFilters() {
        return {
            // فیلترهای بالای صفحه (شعبه، تاریخ شروع و پایان)
            branch_id: getFilterValue('branch_id_order'),
            start_date: getFilterValue('start_date_order'),
            end_date: getFilterValue('end_date_order'),
            customer_branch_id: getFilterValue('customer_branch_id_Filter'),

            // فیلترهای هدر جدول سفارشات بر اساس شناسه‌های دقیق شما
            customer_name: getFilterValue('customer_name_Filter'),
            customer_phone_number: getFilterValue('customer_phone_number_Filter'),
            age_group: getFilterValue('age_group_Filter'),
            organizationId: getFilterValue('organizationId_Filter'),
            categoryId: getFilterValue('categoryId_Filter'),
            productId: getFilterValue('productId_Filter'),
            order_status_id: getFilterValue('order_status_id_Filter')
        };
    }

}

if (window.permissions.exportCustomers) {

    document.getElementById('exportCustomerExcelBtn').addEventListener('click', function () {
        exportCustomersExcel();
    });

    function exportCustomersExcel() {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/customers/export';
        form.style.display = 'none';

        const filters = collectCustomerFilters();
        filters.deleted = 'deleted';
        console.table(filters);


        Object.keys(filters).forEach(key => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = filters[key] ?? '';
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function getFilterValue(id) {
        const el = document.getElementById(id);

        if (!el) {
            console.warn('Element not found:', id);
            return '';
        }

        console.log(id, '=>', el.value);

        return el.value || '';
    }

    function collectCustomerFilters() {
        return {
            branch_id: getFilterValue('branch_id'),
            start_date: getFilterValue('start_date'),
            end_date: getFilterValue('end_date'),
            customer_name: getFilterValue('customer_name_Filter'),
            gender: getFilterValue('gender_Filter'),
            customer_phone_number: getFilterValue('phone_number_Filter'),
            age_group: getFilterValue('age_group_Filter'),
            organizationId: getFilterValue('organization_Filter'),
            information_source: getFilterValue('information_source_Filter')
        };
    }

}


// توابع سرچ پذیر ی سلکتور ها
const productFilter =
    makeSearchableSelect(
        document.getElementById(
            'productId_Filter'
        ),
        {

            searchPlaceholder:
                'جستجوی محصول...',

            noResultsText:
                'محصولی پیدا نشد.',

            maxResults: 50,

            onChange(value, text) {

                console.log(
                    'productId:',
                    value
                );

                console.log(
                    'product:',
                    text
                );

            },

            onClear() {

                console.log(
                    'فیلتر محصول پاک شد.'
                );

            }

        }
    );

const categoryFilter =
    makeSearchableSelect(
        document.getElementById('categoryId_Filter'),
        {
            searchPlaceholder: 'جستجوی گروه‌محصول...'
        }
    );
    const customer_branch_id_Filter =
    makeSearchableSelect(
        document.getElementById('customer_branch_id_Filter'),
        {
            searchPlaceholder: 'جستجوی شعبه ...'
        }
    ); 
       const organizationId_Filter =
    makeSearchableSelect(
        document.getElementById('organizationId_Filter'),
        {
            searchPlaceholder: 'جستجوی قرارداد ...'
        }
    );
    const branch_id =
    makeSearchableSelect(
        document.getElementById('branch_id'),
        {
            searchPlaceholder: 'جستجوی شعبه  ...'
        }
    );
    const branch_id_order =
    makeSearchableSelect(
        document.getElementById('branch_id_order'),
        {
            searchPlaceholder: 'جستجوی شعبه ...'
        }
    );

        const organization_Filter =
    makeSearchableSelect(
        document.getElementById('organization_Filter'),
        {
            searchPlaceholder: 'جستجوی قرارداد ...'
        }
    );