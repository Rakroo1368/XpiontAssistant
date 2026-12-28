// دکمه تاریخچه مشتری در لیست تماس‌ها. عنوان و شرح از سرور escape شده می‌آیند.
document.addEventListener('click', async event => {
    const button = event.target.closest('.contact-history-btn');
    if (!button) return;
    event.preventDefault();
    event.stopPropagation();

    const modal = document.getElementById('callHistoryModal');
    const body = modal.querySelector('.modal-body');
    body.textContent = 'در حال دریافت...';
    bootstrap.Modal.getOrCreateInstance(modal).show();

    try {
        const response = await fetch(button.dataset.url + '?phone=' + encodeURIComponent(button.dataset.phone), { credentials: 'same-origin' });
        const result = await response.json();
        if (!result.success) {
            body.textContent = result.message || 'خطا در دریافت تاریخچه';
            return;
        }
        body.innerHTML = result.data.map(item => `
            <div class="border rounded p-2 mb-2 bg-light">
                <div class="d-flex justify-content-between">
                    <strong>${item.title}</strong><small dir="ltr">${item.event_time}</small>
                </div>
                <div class="small mt-1">${item.description}</div>
            </div>`).join('') || 'موردی یافت نشد';
    } catch (error) {
        body.textContent = 'خطا در دریافت تاریخچه';
    }
}, true);
