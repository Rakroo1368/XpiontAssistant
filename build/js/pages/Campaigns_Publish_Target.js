(() => {

    const TARGET = '/campaigns_publish_target/ajax-handler';

    const OPERATION = {


        PUBLISH_TARGET_CREATE: 'create_publish_target',
        PUBLISH_TARGET_UPDATE: 'update_publish_target',
        PUBLISH_TARGET_DELETE: 'delete_publish_target',

        CAMPAIGN_CREATE: 'create_campaign',
CAMPAIGN_UPDATE: 'update_campaign',
CAMPAIGN_DELETE: 'delete_campaign',

    };

    // Helpers


    /*
|--------------------------------------------------------------------------
| Publish Target Module
|--------------------------------------------------------------------------
*/

    const publishTargetModal =
        document.getElementById('publishTargetModal');

    const publishTargetForm =
        document.getElementById('publishTargetForm');


    if (publishTargetModal && publishTargetForm) {

        const titleEl =
            document.getElementById(
                'publishTargetModalTitle'
            );

        const submitBtn =
            document.getElementById(
                'publishTargetSubmitBtn'
            );

        const idInput =
            document.getElementById(
                'publishTargetId'
            );

        const nameInput =
            document.getElementById(
                'publishTargetName'
            );

        const trackingCodeInput =
            document.getElementById(
                'publishTargetTrackingCode'
            );

        const descriptionInput =
            document.getElementById(
                'publishTargetDescription'
            );


        /*
        |--------------------------------------------------------------------------
        | Modal
        |--------------------------------------------------------------------------
        */

        publishTargetModal.addEventListener(
            'show.bs.modal',
            function (event) {

                const btn =
                    event.relatedTarget;

                if (!btn) {
                    return;
                }


                const mode =
                    btn.dataset.mode || 'create';


                /*
                |------------------------------------------------------------------
                | Edit
                |------------------------------------------------------------------
                */

                if (mode === 'edit') {

                    let data = {};

                    try {

                        data = JSON.parse(
                            btn.dataset.target || '{}'
                        );

                    } catch (e) {

                        data = {};

                    }


                    publishTargetForm.dataset.operation =
                        OPERATION.PUBLISH_TARGET_UPDATE;


                    titleEl.textContent =
                        'ویرایش محل انتشار';


                    submitBtn.textContent =
                        'ذخیره تغییرات';


                    idInput.value =
                        data.id || '';


                    nameInput.value =
                        data.name || '';


                    trackingCodeInput.value =
                        data.tracking_code || '';


                    descriptionInput.value =
                        data.description || '';


                }

                /*
                |------------------------------------------------------------------
                | Create
                |------------------------------------------------------------------
                */

                else {

                    publishTargetForm.reset();


                    publishTargetForm.dataset.operation =
                        OPERATION.PUBLISH_TARGET_CREATE;


                    titleEl.textContent =
                        'ثبت محل انتشار جدید';


                    submitBtn.textContent =
                        'ایجاد';


                    idInput.value =
                        '';

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | Submit
        |--------------------------------------------------------------------------
        */

        publishTargetForm.addEventListener(
            'submit',
            async function (e) {

                e.preventDefault();


                submitBtn.disabled =
                    true;


                try {

                    const result =
                        await Ajax.send(
                            TARGET,
                            this.dataset.operation,
                            createFormData(this)
                        );


                    handleAjaxResult(
                        result,
                        publishTargetModal
                    );


                } finally {

                    submitBtn.disabled =
                        false;

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | Delete Publish Target
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'click',
        async function (e) {

            const btn =
                e.target.closest(
                    '.btn-delete-publish-target'
                );


            if (!btn) {
                return;
            }


            const confirmResult =
                await confirmAction(
                    'آیا از حذف این محل انتشار مطمئن هستید؟'
                );


            if (!confirmResult.isConfirmed) {
                return;
            }


            const result =
                await Ajax.send(
                    TARGET,
                    OPERATION.PUBLISH_TARGET_DELETE,
                    createFormData({
                        id: btn.dataset.id
                    })
                );


            handleAjaxResult(result);

        }
    );



    /* 
|--------------------------------------------------------------------------
| Campaign Module
|--------------------------------------------------------------------------
*/

    const campaignModal =
        document.getElementById('campaignModal');

    const campaignForm =
        document.getElementById('campaignForm');


    if (campaignModal && campaignForm) {

        const titleEl =
            document.getElementById('campaignModalTitle');

        const submitBtn =
            document.getElementById('campaignSubmitBtn');

        const idInput =
            document.getElementById('campaignId');

        const nameInput =
            document.getElementById('campaignName');

        const trackingCodeInput =
            document.getElementById('campaignTrackingCode');

        const descriptionInput =
            document.getElementById('campaignDescription');


        /*
        |--------------------------------------------------------------------------
        | Open Modal
        |--------------------------------------------------------------------------
        */

        campaignModal.addEventListener(
            'show.bs.modal',
            function (event) {

                const btn =
                    event.relatedTarget;

                if (!btn) {
                    return;
                }

                const mode =
                    btn.dataset.mode || 'create';


                /*
                |--------------------------------------------------------------------------
                | Edit
                |--------------------------------------------------------------------------
                */

                if (mode === 'edit') {

                    let data = {};

                    try {

                        data = JSON.parse(
                            btn.dataset.campaign || '{}'
                        );

                    } catch (e) {

                        data = {};

                    }


                    campaignForm.dataset.operation =
                        OPERATION.CAMPAIGN_UPDATE;


                    titleEl.textContent =
                        'ویرایش کمپین';


                    submitBtn.textContent =
                        'ذخیره تغییرات';


                    idInput.value =
                        data.id || '';


                    nameInput.value =
                        data.name || '';


                    trackingCodeInput.value =
                        data.tracking_code || '';


                    descriptionInput.value =
                        data.description || '';


                }


                /*
                |--------------------------------------------------------------------------
                | Create
                |--------------------------------------------------------------------------
                */

                else {

                    campaignForm.reset();


                    campaignForm.dataset.operation =
                        OPERATION.CAMPAIGN_CREATE;


                    titleEl.textContent =
                        'ثبت کمپین جدید';


                    submitBtn.textContent =
                        'ایجاد';


                    idInput.value =
                        '';

                }

            }
        );


        /*
        |--------------------------------------------------------------------------
        | Submit
        |--------------------------------------------------------------------------
        */

        campaignForm.addEventListener(
            'submit',
            async function (e) {

                e.preventDefault();


                submitBtn.disabled =
                    true;


                try {

                    const result =
                        await Ajax.send(
                            TARGET,
                            this.dataset.operation,
                            createFormData(this)
                        );


                    handleAjaxResult(
                        result,
                        campaignModal
                    );


                } finally {

                    submitBtn.disabled =
                        false;

                }

            }
        );

    }


    /*
    |--------------------------------------------------------------------------
    | Delete Campaign
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'click',
        async function (e) {

            const btn =
                e.target.closest(
                    '.btn-delete-campaign'
                );


            if (!btn) {
                return;
            }


            const confirmed =
                await confirmAction(
                    'آیا از حذف این کمپین مطمئن هستید؟'
                );


            if (!confirmed.isConfirmed) {
                return;
            }


            const result =
                await Ajax.send(
                    TARGET,
                    OPERATION.CAMPAIGN_DELETE,
                    createFormData({
                        id: btn.dataset.id
                    })
                );


            handleAjaxResult(result);

        }
    );
  


})();
