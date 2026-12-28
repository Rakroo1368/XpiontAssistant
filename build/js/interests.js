// علاقه‌مندی‌ها: انتخابگر Tom Select، بخش آکاردئونی و بارگذاری بر اساس شماره فرم.
(() => {
    if (window.interestsReady) return;
    window.interestsReady = true;

    const state = new WeakMap();
    const read = el => (el ? (el.value ?? el.textContent) : '').trim();
    const selects = box => [...box.querySelectorAll('select[data-group]')];

    function enhance() {
        if (!window.TomSelect) return;
        document.querySelectorAll('.interest-box select[data-group]').forEach(select => {
            if (!select.tomselect) {
                new TomSelect(select, { plugins: ['remove_button'], hideSelected: true, closeAfterSelect: false });
            }
        });
    }

    function setValues(select, values) {
        const list = values.map(String);
        if (select.tomselect) {
            select.tomselect.setValue(list, true);
        } else {
            [...select.options].forEach(option => { option.selected = list.includes(option.value); });
        }
    }

    function collapse(box) {
        const body = box.querySelector('.interest-body');
        if (!body) return;
        body.style.display = 'none';
        box.querySelector('.interest-icon').textContent = '+';
    }

    // باز شدن یک بخش، بخش‌های دیگر همان فرم را می‌بندد.
    document.addEventListener('click', event => {
        const header = event.target.closest('.section-toggle');
        if (!header) return;
        const form = header.closest('form');
        if (!form) return;

        if (header.classList.contains('interest-toggle')) {
            const box = header.closest('.interest-box');
            const body = box.querySelector('.interest-body');
            const open = body.style.display === 'none';
            if (open) {
                form.querySelectorAll('#firstFields, #extraFields').forEach(el => { el.style.display = 'none'; });
                form.querySelectorAll('#firstIcon, #extraIcon').forEach(el => { el.textContent = '+'; });
                body.style.display = '';
                box.querySelector('.interest-icon').textContent = '-';
            } else {
                collapse(box);
            }
        } else {
            form.querySelectorAll('.interest-box').forEach(collapse);
        }
    });

    async function refresh(box) {
        const phone = read(document.querySelector(box.dataset.phoneSource));
        if (state.get(box) === phone) return;
        state.set(box, phone);

        const marker = box.querySelector('input[name="interests_phone"]');
        marker.value = '';
        selects(box).forEach(select => setValues(select, []));
        if (phone.length < 10) return;

        try {
            const response = await fetch(box.dataset.url + '?phone=' + encodeURIComponent(phone), { credentials: 'same-origin' });
            const result = await response.json();
            if (!result.success || state.get(box) !== phone) return;
            selects(box).forEach(select => setValues(select, result.data[select.dataset.group]));
            marker.value = phone;
        } catch (error) {
            state.delete(box);
        }
    }

    const first = document.querySelector('.interest-box');
    if (!window.TomSelect && first) {
        const script = document.createElement('script');
        script.src = first.dataset.script;
        script.onload = enhance;
        document.head.appendChild(script);
    }
    enhance();

    // شماره گاهی با کد مقداردهی می‌شود و رویداد ندارد؛ پس دوره‌ای بررسی می‌شود.
    setInterval(() => document.querySelectorAll('.interest-box').forEach(box => {
        if (box.offsetParent !== null) {
            refresh(box);
        } else {
            state.delete(box);
            collapse(box);
        }
    }), 600);
})();
