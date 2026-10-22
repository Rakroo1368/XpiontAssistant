/***************************************************************************
 * Master Data Management
 ***************************************************************************/

const targetPhpFile = '/data-management/ajax-handler';

/***************************************************************************
 * Information Sources
 ***************************************************************************/

const INFORMATION_SOURCE_OPERATIONS = {
    CREATE: 'information_sources_store',
    UPDATE: 'information_sources_update',
    DELETE: 'information_sources_delete',
};


(function () {


    const informationSourceModal =
        new bootstrap.Modal(
            document.getElementById('informationSourceModal')
        );


    const informationSourceForm =
        document.getElementById('informationSourceForm');


    const informationSourceId =
        document.getElementById('informationSourceId');


    const informationSourceName =
        document.getElementById('informationSourceName');


    const informationSourceStatus =
        document.getElementById('informationSourceStatus');


    const informationSourceModalTitle =
        document.getElementById('informationSourceModalTitle');


    const informationSourceSubmitBtn =
        document.getElementById('informationSourceSubmitBtn');



    /*
    ===========================================
    Helpers
    ===========================================
    */


    function resetInformationSourceForm() {

        informationSourceForm.reset();

        informationSourceId.value = '';

        informationSourceStatus.checked = true;

    }



    function fillInformationSourceForm(source) {


        informationSourceId.value =
            source.id ?? '';


        informationSourceName.value =
            source.source_name ?? '';


        informationSourceStatus.checked =
            parseInt(source.is_active, 10) === 1;

    }



    async function submitInformationSource(operation) {


        if (!operation) {

            console.error(
                'Information source operation is undefined'
            );

            return;

        }


        const formData =
            createFormData(
                informationSourceForm
            );


        const result =
            await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );


        handleAjaxResult(
            result,
            informationSourceModal
        );

    }




    async function deleteInformationSource(id, name) {


        const confirmResult =
            await confirmAction(
                `آیا از حذف منبع آشنایی "${name}" مطمئن هستید؟`
            );


        if (!confirmResult.isConfirmed) {
            return;
        }



        const formData =
            createFormData({
                id
            });



        const result =
            await Ajax.send(
                targetPhpFile,
                INFORMATION_SOURCE_OPERATIONS.DELETE,
                formData
            );


        handleAjaxResult(result);


    }





    /*
    ===========================================
    Events
    ===========================================
    */


    document.addEventListener(
        'click',
        function (e) {


            /*
            -------------------------
            Create
            -------------------------
            */


            let btn =
                e.target.closest(
                    '[data-bs-target="#informationSourceModal"][data-mode="create"]'
                );


            if (btn) {


                resetInformationSourceForm();


                informationSourceModalTitle.textContent =
                    'ایجاد منبع آشنایی';


                informationSourceSubmitBtn.textContent =
                    'ایجاد';


                informationSourceForm.dataset.operation =
                    INFORMATION_SOURCE_OPERATIONS.CREATE;


                informationSourceModal.show();


                return;

            }




            /*
            -------------------------
            Edit
            -------------------------
            */


            btn =
                e.target.closest(
                    '[data-bs-target="#informationSourceModal"][data-mode="edit"]'
                );


            if (
                btn &&
                btn.dataset.informationSource
            ) {


                const source =
                    JSON.parse(
                        btn.dataset.informationSource
                    );


                fillInformationSourceForm(source);



                informationSourceModalTitle.textContent =
                    'ویرایش منبع آشنایی';


                informationSourceSubmitBtn.textContent =
                    'ذخیره تغییرات';


                informationSourceForm.dataset.operation =
                    INFORMATION_SOURCE_OPERATIONS.UPDATE;


                informationSourceModal.show();


                return;

            }





            /*
            -------------------------
            Delete
            -------------------------
            */


            btn =
                e.target.closest(
                    '[data-action="delete-information-source"]'
                );


            if (btn) {


                deleteInformationSource(
                    btn.dataset.id,
                    btn.dataset.name
                );


            }


        }
    );





    informationSourceForm.addEventListener(
        'submit',
        async function(e) {


            e.preventDefault();



            const operation =
                informationSourceForm.dataset.operation;



            if (!operation) {

                console.error(
                    'Information source operation is undefined'
                );

                return;

            }



            await submitInformationSource(
                operation
            );


        }
    );



})();


/***************************************************************************
 * Order Statuses
 ***************************************************************************/

const ORDER_STATUS_OPERATIONS = {
    CREATE: 'order_statuses_store',
    UPDATE: 'order_statuses_update',
    DELETE: 'order_statuses_delete',
};


(function () {


    const orderStatusModal =
        new bootstrap.Modal(
            document.getElementById('orderStatusModal')
        );


    const orderStatusForm =
        document.getElementById('orderStatusForm');


    const orderStatusId =
        document.getElementById('orderStatusId');


    const orderStatusName =
        document.getElementById('orderStatusName');


    const orderStatusActive =
        document.getElementById('orderStatusActive');


    const orderStatusModalTitle =
        document.getElementById('orderStatusModalTitle');


    const orderStatusSubmitBtn =
        document.getElementById('orderStatusSubmitBtn');



    /*
    ===========================================
    Helpers
    ===========================================
    */


    function resetOrderStatusForm() {


        orderStatusForm.reset();


        orderStatusId.value = '';


        orderStatusActive.checked = true;


    }





    function fillOrderStatusForm(status) {


        orderStatusId.value =
            status.id ?? '';



        orderStatusName.value =
            status.status_name ?? '';



        orderStatusActive.checked =
            parseInt(status.is_active, 10) === 1;


    }






    async function submitOrderStatus(operation) {


        if (!operation) {

            console.error(
                'Order status operation is undefined'
            );

            return;

        }



        const formData =
            createFormData(
                orderStatusForm
            );



        const result =
            await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );



        handleAjaxResult(
            result,
            orderStatusModal
        );


    }







    async function deleteOrderStatus(id, name) {


        const confirmResult =
            await confirmAction(
                `آیا از حذف وضعیت سفارش "${name}" مطمئن هستید؟`
            );



        if (!confirmResult.isConfirmed) {

            return;

        }





        const formData =
            createFormData({
                id
            });





        const result =
            await Ajax.send(
                targetPhpFile,
                ORDER_STATUS_OPERATIONS.DELETE,
                formData
            );



        handleAjaxResult(result);


    }






    /*
    ===========================================
    Events
    ===========================================
    */


    document.addEventListener(
        'click',
        function (e) {



            /*
            -------------------------
            Create
            -------------------------
            */


            let btn =
                e.target.closest(
                    '[data-bs-target="#orderStatusModal"][data-mode="create"]'
                );



            if (btn) {


                resetOrderStatusForm();



                orderStatusModalTitle.textContent =
                    'ایجاد وضعیت سفارش';



                orderStatusSubmitBtn.textContent =
                    'ایجاد';



                orderStatusForm.dataset.operation =
                    ORDER_STATUS_OPERATIONS.CREATE;



                orderStatusModal.show();



                return;

            }







            /*
            -------------------------
            Edit
            -------------------------
            */


            btn =
                e.target.closest(
                    '[data-bs-target="#orderStatusModal"][data-mode="edit"]'
                );



            if (
                btn &&
                btn.dataset.orderStatus
            ) {



                const status =
                    JSON.parse(
                        btn.dataset.orderStatus
                    );



                fillOrderStatusForm(status);




                orderStatusModalTitle.textContent =
                    'ویرایش وضعیت سفارش';




                orderStatusSubmitBtn.textContent =
                    'ذخیره تغییرات';




                orderStatusForm.dataset.operation =
                    ORDER_STATUS_OPERATIONS.UPDATE;




                orderStatusModal.show();



                return;

            }








            /*
            -------------------------
            Delete
            -------------------------
            */


            btn =
                e.target.closest(
                    '[data-action="delete-order-status"]'
                );



            if (btn) {


                deleteOrderStatus(
                    btn.dataset.id,
                    btn.dataset.name
                );


            }



        }
    );









    orderStatusForm.addEventListener(
        'submit',
        async function(e) {



            e.preventDefault();



            const operation =
                orderStatusForm.dataset.operation;



            if (!operation) {


                console.error(
                    'Order status operation is undefined'
                );


                return;


            }




            await submitOrderStatus(
                operation
            );



        }
    );



})();



/***************************************************************************
 * Organizations
 ***************************************************************************/

const ORGANIZATION_OPERATIONS = {

CREATE:'organization_store',
UPDATE:'organization_update',
DELETE:'organization_delete',

};


(function(){


const modal =
new bootstrap.Modal(
document.getElementById('organizationModal')
);


const form =
document.getElementById('organizationForm');


const id =
document.getElementById('organizationId');


const name =
document.getElementById('organizationName');


const status =
document.getElementById('organizationStatus');



function resetOrganization(){

form.reset();

id.value='';

status.checked=true;

}



function fillOrganization(data){

id.value=data.id ?? '';

name.value=data.organization_name ?? '';

status.checked =
parseInt(data.is_active,10)===1;

}



async function submitOrganization(operation){


const formData=createFormData(form);


const result =
await Ajax.send(
targetPhpFile,
operation,
formData
);


handleAjaxResult(result,modal);


}



async function deleteOrganization(id,name){


const confirmResult =
await confirmAction(
`آیا از حذف سازمان "${name}" مطمئن هستید؟`
);


if(!confirmResult.isConfirmed)
return;



const result =
await Ajax.send(
targetPhpFile,
ORGANIZATION_OPERATIONS.DELETE,
createFormData({id})
);


handleAjaxResult(result);


}



document.addEventListener(
'click',
function(e){



let btn =
e.target.closest(
'[data-bs-target="#organizationModal"][data-mode="create"]'
);


if(btn){

resetOrganization();

form.dataset.operation =
ORGANIZATION_OPERATIONS.CREATE;

modal.show();

return;

}



btn =
e.target.closest(
'[data-bs-target="#organizationModal"][data-mode="edit"]'
);



if(btn && btn.dataset.organization){


fillOrganization(
JSON.parse(btn.dataset.organization)
);


form.dataset.operation =
ORGANIZATION_OPERATIONS.UPDATE;


modal.show();


return;

}




btn =
e.target.closest(
'[data-action="delete-organization"]'
);


if(btn){


deleteOrganization(
btn.dataset.id,
btn.dataset.name
);


}


});


form.addEventListener(
'submit',
async function(e){

e.preventDefault();


await submitOrganization(
form.dataset.operation
);


});


})();





// مربوط به سرچ جدول ها
    const orderStatusesTable = new ClientTable({

        table: '#orderStatusesTable',

        pageSize: 10,

        paginationContainer: '#orderStatusesPagination'

    });

    orderStatusesTable.init();
    
    const orderStatusesSearch = document.getElementById('orderStatusesSearch');

if (orderStatusesSearch) {
    orderStatusesSearch.addEventListener('input', function() {
        orderStatusesTable.filter(this.value);
    });
}
    
    const informationSourcesTable = new ClientTable({

        table: '#informationSourcesTable',

        pageSize: 10,

        paginationContainer: '#informationSourcesPagination'

    });

    informationSourcesTable.init();
    
    const informationSourcesSearch = document.getElementById('informationSourcesSearch');

if (informationSourcesSearch) {
    informationSourcesSearch.addEventListener('input', function() {
        informationSourcesTable.filter(this.value);
    });
}
    



            const organizationsTable = new ClientTable({

        table: '#organizationsTable',

        pageSize: 10,

        paginationContainer: '#organizationsPagination'

    });

    organizationsTable.init();
    
    const organizationsSearch = document.getElementById('organizationsSearch');

if (organizationsSearch) {
    organizationsSearch.addEventListener('input', function() {
        organizationsTable.filter(this.value);
    });
}
