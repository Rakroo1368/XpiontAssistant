const Ajax = (() => {

    async function send(target, operation, formData = new FormData()) {

        formData.set('operation', operation);
        if (!formData.get('_csrf_token')) {
            formData.set('_csrf_token', window.CSRF_TOKEN
                || document.querySelector('input[name="_csrf_token"]')?.value || '');
        }
logFormData(formData)
        try {

            const response = await fetch(target, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });

            const text = await response.text();

            let data;

            try {

                data = JSON.parse(text);

            } catch {

                return {
                    success: false,
                    message: 'پاسخ سرور معتبر نیست.',
                    html: text
                };

            }

            if (!response.ok) {

                return {
                    success: false,
                    message: data.message ?? 'خطا',
                    errors: data.errors ?? null
                };

            }
// console.log(data);
            return data;

        } catch (err) {

            return {
                success: false,
                message: err.message
            };

        }

    }

    return {
        send
    };

})();

// function createFormData(data = {}) {

//     let fd;

//     if (data instanceof HTMLFormElement) {

//         fd = new FormData(data);

//     } else {

//         fd = new FormData();

//         Object.entries(data).forEach(([key, value]) => {
//             fd.append(key, value);
//         });

//     }

//     const token =
//         document.querySelector('input[name="_csrf_token"]')?.value ?? '';

//     fd.set('_csrf_token', token);

//     return fd;
// }
function createFormData(data = {}) {

    let fd;

    if (data instanceof HTMLFormElement) {

        fd = new FormData(data);

    } else {

        fd = new FormData();

        Object.entries(data).forEach(([key, value]) => {

            if (Array.isArray(value)) {

                value.forEach(item => {
                    fd.append(key, item);
                });

            } else {

                fd.append(key, value);

            }

        });

    }

    const token =
        document.querySelector('input[name="_csrf_token"]')?.value ?? '';

    fd.set('_csrf_token', token);

    return fd;
}
function logFormData(formData) {
    console.log(
        Object.fromEntries(formData.entries())
    );
}