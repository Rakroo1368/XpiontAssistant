// Shared actions for chat messages: attach files to a message and create an event linked to a message.
(() => {
    document.querySelectorAll('.workAttachmentUpload').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.uploadMessage');
            button.disabled = true;
            const body = new FormData(form);
            try {
                const response = await fetch('/work-attachments/upload', {method: 'POST', body, credentials: 'same-origin'});
                const result = await response.json();
                if (!result.success) throw new Error(result.message || 'بارگذاری فایل انجام نشد.');
                message.textContent = result.message;
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('.responseEventForm').forEach(form => {
        const regionSelect = form.querySelector('.responseEventRegion');
        const branchSelect = form.querySelector('.responseEventBranch');
        if (regionSelect && branchSelect) {
            if (branchSelect.dataset.branchScoped === '1') branchSelect.required = true;
            const allBranchOptions = Array.from(branchSelect.options).slice(1).map(option => option.cloneNode(true));
            const refreshBranches = (selectedBranchId = '') => {
                const regionId = regionSelect.value;
                branchSelect.innerHTML = '<option value="">انتخاب شعبه</option>';
                allBranchOptions.forEach(option => {
                    if (!regionId || option.dataset.regionId === regionId) branchSelect.add(option.cloneNode(true));
                });
                if (selectedBranchId && Array.from(branchSelect.options).some(option => option.value === selectedBranchId)) {
                    branchSelect.value = selectedBranchId;
                }
            };
            regionSelect.addEventListener('change', () => refreshBranches());
            branchSelect.addEventListener('change', () => {
                const selected = branchSelect.selectedOptions[0];
                if (selected && selected.dataset.regionId) {
                    regionSelect.value = selected.dataset.regionId;
                    refreshBranches(branchSelect.value);
                }
            });
            if (branchSelect.dataset.branchScoped === '1') {
                regionSelect.addEventListener('change', () => {
                    if (regionSelect.value && !Array.from(branchSelect.options).some(option => option.dataset.regionId === regionSelect.value && option.value)) {
                        branchSelect.value = '';
                    }
                });
            }
        }
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const body = new FormData(form); body.append('operation', 'create_response_event');
            const message = form.querySelector('.responseEventMessage');
            try {
                const response = await fetch('/tasks/ajax-handler', {method:'POST', body, credentials:'same-origin'});
                const result = await response.json(); if (!result.success) throw new Error(result.message || 'ثبت ایونت انجام نشد.');
                message.textContent = result.message; window.location.reload();
            } catch(error) { message.textContent = error.message; }
        });
    });
})();
