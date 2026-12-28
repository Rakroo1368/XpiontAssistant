// بارگذاری علاقه‌مندی‌های مخاطب با تغییر شماره در فرم.
(() => {
    if (window.interestsReady) return;
    window.interestsReady = true;

    const state = new WeakMap();
    const read = el => (el ? (el.value ?? el.textContent) : '').trim();

    async function refresh(box) {
        const phone = read(document.querySelector(box.dataset.phoneSource));
        if (state.get(box) === phone) return;
        state.set(box, phone);

        const marker = box.querySelector('input[name="interests_phone"]');
        const inputs = [...box.querySelectorAll('input[type="checkbox"]')];
        marker.value = '';
        if (phone.replace(/\D|[^۰-۹]/g, '').length < 10 && phone.length < 10) return;

        try {
            const response = await fetch(box.dataset.url + '?phone=' + encodeURIComponent(phone), { credentials: 'same-origin' });
            const result = await response.json();
            if (!result.success || state.get(box) !== phone) return;
            inputs.forEach(input => {
                input.checked = result.data[input.dataset.group].includes(Number(input.value));
            });
            marker.value = phone;
        } catch (error) {
            state.delete(box);
        }
    }

    // شماره گاهی با کد مقداردهی می‌شود و رویداد ندارد؛ پس دوره‌ای بررسی می‌شود.
    setInterval(() => document.querySelectorAll('.interest-box').forEach(box => {
        if (box.offsetParent !== null) refresh(box);
        else state.delete(box);
    }), 600);
})();
