/**
 * Observer (مطلع) picker used by the task create and edit forms.
 *
 * Source list  : roles or people (chosen by the type selector), optionally searched.
 * Target list  : entries added with "افزودن"; removed with "حذف از لیست".
 * On submit the target list is flattened into hidden inputs:
 *   observers[role_ids][] / observers[user_ids][] / observers[unit_ids][]
 * The server expands roles to active users and merges them with the people list
 * (a person who is in both is one observer, notified once).
 *
 * Edit mode with existing observers is locked: observers are stored as a merged
 * snapshot, so partial edits are not possible. "حذف مطلعین" clears the list and
 * unlocks the picker so a new selection can be made.
 */
(function () {
    'use strict';

    function init(root, options) {
        const csrf = options.csrf;
        const el = name => root.querySelector('[data-role="' + name + '"]');
        const units = el('units');
        const kind = el('kind');
        const search = el('search');
        const source = el('source');
        const chosen = el('chosen');
        const hidden = el('hidden');
        const addBtn = el('add');
        const removeBtn = el('remove');
        const clearBtn = el('clear');
        const counter = el('count');
        const note = el('lockedNote');

        const entries = new Map(); // key => {type:'role'|'user', id, label}
        const usedUnits = new Set();
        let locked = false;
        let sourceItems = [];

        async function post(operation, extra) {
            const body = new FormData();
            body.append('_csrf_token', csrf);
            body.append('operation', operation);
            Object.entries(extra || {}).forEach(([key, value]) => body.append(key, value));
            const response = await fetch('/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
            return response.json();
        }

        function selectedUnitIds() {
            const picked = Array.from(units.selectedOptions).map(o => o.value);
            return picked.length ? picked : Array.from(units.options).map(o => o.value);
        }

        function renderSource() {
            const query = search.value.trim().toLocaleLowerCase('fa');
            source.innerHTML = '';
            sourceItems
                .filter(item => !query || item.label.toLocaleLowerCase('fa').includes(query))
                .forEach(item => {
                    const option = new Option(item.label, item.id);
                    option.disabled = entries.has(item.type + ':' + item.id);
                    source.add(option);
                });
        }

        async function loadSource() {
            sourceItems = [];
            const type = kind.value;
            const seen = new Set();
            for (const unitId of selectedUnitIds()) {
                const data = type === 'role'
                    ? await post('eligible_observer_roles', {unit_id: unitId})
                    : await post('eligible_observer_users', {unit_id: unitId});
                const rows = type === 'role' ? (data.roles || []) : (data.users || []);
                rows.forEach(row => {
                    const key = String(row.id);
                    if (seen.has(key)) return;
                    seen.add(key);
                    sourceItems.push({
                        type: type === 'role' ? 'role' : 'user',
                        id: key,
                        unitId: unitId,
                        label: type === 'role' ? row.role_name : row.full_name + ' — ' + row.role_name,
                    });
                });
            }
            renderSource();
        }

        function renderChosen() {
            chosen.innerHTML = '';
            hidden.innerHTML = '';
            entries.forEach((entry, key) => {
                const prefix = entry.type === 'role' ? 'سمت: ' : 'فرد: ';
                const option = new Option(prefix + entry.label, key);
                chosen.add(option);
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = entry.type === 'role' ? 'observers[role_ids][]' : 'observers[user_ids][]';
                input.value = entry.id;
                hidden.appendChild(input);
            });
            usedUnits.forEach(unitId => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'observers[unit_ids][]';
                input.value = unitId;
                hidden.appendChild(input);
            });
            counter.textContent = entries.size + ' مورد در فهرست مطلعین';
            clearBtn.classList.toggle('d-none', entries.size === 0);
            renderSource();
        }

        function applyLock() {
            [units, kind, search, source, addBtn, removeBtn].forEach(node => { node.disabled = locked; });
            note.classList.toggle('d-none', !locked);
            removeBtn.classList.toggle('d-none', locked);
        }

        addBtn.addEventListener('click', () => {
            if (locked) return;
            Array.from(source.selectedOptions).forEach(option => {
                const item = sourceItems.find(i => i.id === option.value);
                if (!item) return;
                const key = item.type + ':' + item.id;
                if (entries.has(key)) return;
                entries.set(key, {type: item.type, id: item.id, label: item.label});
                usedUnits.add(String(item.unitId));
            });
            renderChosen();
        });

        removeBtn.addEventListener('click', () => {
            if (locked) return;
            Array.from(chosen.selectedOptions).forEach(option => entries.delete(option.value));
            renderChosen();
        });

        clearBtn.addEventListener('click', () => {
            entries.clear();
            usedUnits.clear();
            locked = false;
            applyLock();
            renderChosen();
            loadSource().catch(() => {});
        });

        kind.addEventListener('change', () => loadSource().catch(() => {}));
        units.addEventListener('change', () => loadSource().catch(() => {}));
        search.addEventListener('input', renderSource);

        (options.existing || []).forEach(item => {
            entries.set('user:' + item.id, {type: 'user', id: String(item.id), label: item.label});
        });
        locked = entries.size > 0 && !!options.lockExisting;

        post('eligible_units').then(data => {
            (data.units || []).forEach(unit => units.add(new Option(unit.name, unit.id)));
            applyLock();
            renderChosen();
            if (!locked) return loadSource();
        }).catch(() => {});
        applyLock();
        renderChosen();
    }

    window.TaskObserverPicker = {init: init};
})();
