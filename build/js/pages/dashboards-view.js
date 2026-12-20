/* نمایش ویجت‌های داشبورد: کارت، نمودار (Chart.js)، لیست و تقویم شمسی */
(function () {
    'use strict';

    var config = window.XP_DASH;
    if (!config) return;

    var nf = new Intl.NumberFormat('fa-IR');
    var charts = [];
    var KIND = {
        event: {label: 'ایونت', color: '#7c3aed'},
        task: {label: 'تسک', color: '#2563eb'},
        reminder: {label: 'یادآوری', color: '#d97706'},
        contract: {label: 'پایان قرارداد', color: '#dc2626'},
        campaign: {label: 'کمپین پیامکی', color: '#0891b2'}
    };
    var WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function num(value) {
        return typeof value === 'number' ? nf.format(value) : String(value);
    }

    function note(target, text, icon) {
        target.textContent = '';
        var box = el('div', 'dash-note');
        box.appendChild(el('i', 'fa ' + (icon || 'fa-info-circle')));
        box.appendChild(document.createTextNode(' ' + text));
        target.appendChild(box);
    }

    /* ---------------------------------------------------------------- کارت */
    function renderCard(target, data) {
        target.textContent = '';
        var box = el('div', 'dash-stat dash-' + (data.tone || 'muted'));
        var caption = el('div', 'dash-stat-caption', data.caption || '');
        if (data.hint) { caption.title = data.hint; caption.appendChild(el('i', 'fa fa-info-circle dash-hint')); }
        box.appendChild(caption);
        if (data.pending) {
            box.appendChild(el('div', 'dash-stat-value dash-stat-empty', '—'));
            box.appendChild(el('div', 'dash-stat-note', data.note || ''));
        } else {
            var value = el('div', 'dash-stat-value', num(data.value));
            if (data.unit) value.appendChild(el('small', 'dash-stat-unit', ' ' + data.unit));
            box.appendChild(value);
            var parts = el('div', 'dash-stat-parts');
            (data.parts || []).forEach(function (part) {
                var chip = el('span', 'dash-chip dash-chip-' + (part.tone || 'muted'));
                if (part.hint) chip.title = part.hint;
                chip.appendChild(document.createTextNode(part.label + ': '));
                chip.appendChild(el('b', '', num(part.value)));
                parts.appendChild(chip);
            });
            box.appendChild(parts);
        }
        target.appendChild(box);
    }

    /* ---------------------------------------------------------------- دکمه‌های میان‌بر */
    function renderAction(target, data) {
        target.textContent = '';
        if (!data.buttons || !data.buttons.length) return note(target, data.note || 'دکمه‌ای در دسترس نیست.', 'fa-lock');
        var box = el('div', 'dash-actions');
        data.buttons.forEach(function (button) {
            var link = el('a', 'btn btn-' + (button.tone || 'primary') + ' btn-lg w-100');
            link.href = button.url;
            if (button.icon) {
                link.appendChild(el('i', 'fa ' + button.icon));
                link.appendChild(document.createTextNode(' '));
            }
            link.appendChild(document.createTextNode(button.label));
            box.appendChild(link);
        });
        target.appendChild(box);
    }

    /* ---------------------------------------------------------------- نمودار */
    function renderChart(target, data) {
        target.textContent = '';
        if (data.pending) return note(target, data.note, 'fa-plug');
        if (typeof Chart === 'undefined') return note(target, 'کتابخانه‌ی نمودار بارگذاری نشد.', 'fa-exclamation-triangle');

        var total = 0;
        data.datasets.forEach(function (set) {
            set.data.forEach(function (v) { total += Number(v) || 0; });
        });
        if (total === 0) return note(target, 'در این بازه داده‌ای ثبت نشده است.', 'fa-bar-chart');

        var wrap = el('div', 'dash-chart');
        var canvas = el('canvas');
        wrap.appendChild(canvas);
        target.appendChild(wrap);

        var doughnut = data.type === 'doughnut';
        var datasets = data.datasets.map(function (set) {
            if (doughnut) return {label: set.label, data: set.data, backgroundColor: set.colors, borderWidth: 1};
            return {
                label: set.label, data: set.data, borderColor: set.color, backgroundColor: set.color + (data.type === 'line' ? '33' : 'cc'),
                borderWidth: 2, tension: 0.25, fill: data.type === 'line', pointRadius: data.type === 'line' ? 2 : 0, borderRadius: 3
            };
        });
        var options = {
            responsive: true, maintainAspectRatio: false, locale: 'fa-IR',
            plugins: {legend: {position: 'bottom', rtl: true, labels: {usePointStyle: true, boxWidth: 8}}},
            interaction: {mode: 'index', intersect: false}
        };
        if (!doughnut) {
            options.scales = {
                x: {stacked: !!data.stacked, grid: {display: false}, title: {display: true, text: 'روز ماه'}},
                y: {stacked: !!data.stacked, beginAtZero: true, ticks: {precision: 0}}
            };
        } else {
            options.interaction = {mode: 'nearest', intersect: true};
        }
        charts.push(new Chart(canvas, {type: data.type, data: {labels: data.labels, datasets: datasets}, options: options}));
    }

    /* ---------------------------------------------------------------- لیست */
    function renderList(target, data) {
        target.textContent = '';
        if (data.pending) return note(target, data.note, 'fa-plug');
        if (!data.rows.length) return note(target, 'موردی برای نمایش وجود ندارد.', 'fa-inbox');

        if (data.meta) target.appendChild(el('div', 'dash-list-meta', data.meta));

        var scroller = el('div', 'dash-table-wrap');
        var table = el('table', 'table table-sm table-hover align-middle mb-0 dash-table');
        var head = el('tr');
        data.columns.forEach(function (name) { head.appendChild(el('th', '', name)); });
        table.appendChild(el('thead')).appendChild(head);

        var body = el('tbody');
        data.rows.forEach(function (row) {
            var tr = el('tr');
            row.forEach(function (cell, index) {
                var td = el('td');
                var align = (data.align || [])[index] || '';
                if (align === 'num') td.className = 'text-center';
                if (align === 'ltr') { td.className = 'text-start'; td.setAttribute('dir', 'ltr'); }
                if (cell && typeof cell === 'object') {
                    var link = el('a', '', cell.text);
                    link.href = cell.url;
                    td.appendChild(link);
                } else {
                    td.textContent = typeof cell === 'number' ? nf.format(cell) : cell;
                }
                tr.appendChild(td);
            });
            body.appendChild(tr);
        });
        table.appendChild(body);
        scroller.appendChild(table);
        target.appendChild(scroller);
    }

    /* ---------------------------------------------------------------- تقویم */
    function renderCalendar(target, data) {
        target.textContent = '';
        var legend = el('div', 'dash-cal-legend');
        Object.keys(KIND).forEach(function (kind) {
            var item = el('span', 'dash-cal-legend-item');
            var dot = el('i', 'dash-cal-dot');
            dot.style.background = KIND[kind].color;
            item.appendChild(dot);
            item.appendChild(document.createTextNode(KIND[kind].label));
            legend.appendChild(item);
        });
        target.appendChild(legend);

        var byDate = {};
        data.items.forEach(function (item) { (byDate[item.date] = byDate[item.date] || []).push(item); });

        var grid = el('div', 'dash-cal');
        WEEKDAYS.forEach(function (name, index) {
            grid.appendChild(el('div', 'dash-cal-head' + (index === 6 ? ' is-friday' : ''), name));
        });
        for (var i = 0; i < data.first_offset; i++) grid.appendChild(el('div', 'dash-cal-cell is-empty'));

        data.dates.forEach(function (date, index) {
            var cell = el('div', 'dash-cal-cell');
            var column = (data.first_offset + index) % 7;
            if (column === 6) cell.classList.add('is-friday');
            if (date === data.today) cell.classList.add('is-today');
            cell.appendChild(el('div', 'dash-cal-day', nf.format(index + 1)));

            var items = byDate[date] || [];
            var list = el('div', 'dash-cal-items');
            items.forEach(function (item, n) {
                var chip = el('a', 'dash-cal-chip' + (item.done ? ' is-done' : '') + (n >= 3 ? ' is-extra' : ''));
                chip.href = item.url;
                chip.title = item.title + (item.time && item.time !== '00:00' ? ' — ' + item.time : '');
                chip.style.borderRightColor = KIND[item.kind].color;
                chip.style.background = KIND[item.kind].color + '18';
                chip.textContent = (item.time && item.time !== '00:00' ? item.time + ' ' : '') + item.title;
                list.appendChild(chip);
            });
            cell.appendChild(list);
            if (items.length > 3) {
                var more = el('button', 'dash-cal-more', '+' + nf.format(items.length - 3) + ' مورد دیگر');
                more.type = 'button';
                more.addEventListener('click', function () {
                    var open = cell.classList.toggle('is-open');
                    more.textContent = open ? 'کمتر' : '+' + nf.format(items.length - 3) + ' مورد دیگر';
                });
                cell.appendChild(more);
            }
            grid.appendChild(cell);
        });
        target.appendChild(grid);
    }

    var RENDERERS = {action: renderAction, card: renderCard, chart: renderChart, list: renderList, calendar: renderCalendar, error: function (target, data) {
        note(target, data.message || 'خطا در دریافت داده.', 'fa-exclamation-triangle');
    }};

    function render(result) {
        charts.forEach(function (chart) { chart.destroy(); });
        charts = [];
        config.widgets.forEach(function (widget) {
            var target = document.getElementById('w-' + widget.key);
            var data = result.widgets[widget.key];
            if (!target || !data) return;
            (RENDERERS[data.kind] || RENDERERS.error)(target, data);
        });
    }

    function load() {
        fetch(config.dataUrl, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (!result.success) throw new Error(result.message || 'error');
                render(result);
            })
            .catch(function () {
                config.widgets.forEach(function (widget) {
                    var target = document.getElementById('w-' + widget.key);
                    if (target) note(target, 'دریافت اطلاعات داشبورد ناموفق بود. صفحه را دوباره بارگذاری کنید.', 'fa-exclamation-triangle');
                });
            });
    }

    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    }
    load();
    if (window.XP_DASH_TEST) window.XP_DASH_TEST.render = render;
})();
