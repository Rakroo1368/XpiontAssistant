    targetPhpFile = '/users-management/ajax-handler'
    const USER_OPERATIONS = {
        CHANGE_PASSWORD: 'user_change_pass',
    };
    (function() {

        const form =
            document.getElementById('changePasswordForm');

        if (!form) {
            return;
        }

        form.addEventListener(
            'submit',
            async function(e) {

                e.preventDefault();

                const formData =
                    createFormData(form);

                const result =
                    await Ajax.send(
                        targetPhpFile,
                        USER_OPERATIONS.CHANGE_PASSWORD,
                        formData
                    );

                handleAjaxResult(
                    result,
                    null,
                    false
                );

                if (result.success) {
                    form.reset();
                }

            }
        );

    })();
