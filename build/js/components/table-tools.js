(function () {
    "use strict";
    const DEFAULT_PAGE_SIZE = 20;
    const filters = new WeakMap();
    const normalize = value => String(value || "").toLocaleLowerCase().replace(/[يى]/g, "ی").replace(/ك/g, "ک").trim();

    function initTable(table) {
        if (!table || table.dataset.tableToolsReady === "1" || !table.tBodies[0]) return;
        table.dataset.tableToolsReady = "1";
        const tbody = table.tBodies[0];
        let page = 1, pageSize = DEFAULT_PAGE_SIZE, query = "";
        const responsive = table.closest(".table-responsive");
        const host = responsive ? responsive.parentElement : table.parentElement;

        const controls = document.createElement("div");
        controls.className = "d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 border-bottom";
        const searchWrap = document.createElement("div");
        searchWrap.className = "flex-grow-1";
        searchWrap.style.minWidth = "220px";
        const search = document.createElement("input");
        search.type = "search";
        search.className = "form-control form-control-sm";
        search.placeholder = "جستجو در این جدول...";
        search.setAttribute("aria-label", "جستجو در جدول");
        searchWrap.appendChild(search);

        const sizeWrap = document.createElement("div");
        sizeWrap.className = "d-flex align-items-center gap-2";
        const label = document.createElement("label");
        label.className = "small text-muted mb-0";
        label.textContent = "تعداد در هر صفحه";
        const sizeSelect = document.createElement("select");
        sizeSelect.className = "form-select form-select-sm";
        sizeSelect.style.width = "auto";
        [20, 50, 100].forEach(size => {
            const option = document.createElement("option");
            option.value = String(size); option.textContent = String(size); sizeSelect.appendChild(option);
        });
        sizeSelect.value = "20";
        sizeWrap.append(label, sizeSelect);
        controls.append(searchWrap, sizeWrap);

        const footer = document.createElement("div");
        footer.className = "d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 border-top";
        const info = document.createElement("small"); info.className = "text-muted";
        const pager = document.createElement("div"); pager.className = "d-flex align-items-center gap-2";
        const prev = document.createElement("button"); prev.type = "button"; prev.className = "btn btn-outline-secondary btn-sm"; prev.textContent = "قبلی";
        const pageLabel = document.createElement("small"); pageLabel.className = "text-muted";
        const next = document.createElement("button"); next.type = "button"; next.className = "btn btn-outline-secondary btn-sm"; next.textContent = "بعدی";
        pager.append(prev, pageLabel, next); footer.append(info, pager);
        const tableContainer = responsive || table;
        host.insertBefore(controls, tableContainer);
        host.insertBefore(footer, tableContainer.nextSibling);

        function render() {
            const rows = Array.from(tbody.rows).filter(row => !row.hasAttribute("data-table-empty-state"));
            const external = filters.get(table);
            const matched = rows.filter(row => (!query || normalize(row.textContent).includes(query)) && (!external || external(row)));
            const pages = Math.max(1, Math.ceil(matched.length / pageSize));
            page = Math.min(page, pages);
            const start = (page - 1) * pageSize;
            const visible = new Set(matched.slice(start, start + pageSize));
            rows.forEach(row => { row.hidden = !visible.has(row); });
            const empty = tbody.querySelector("[data-table-empty-state]");
            if (empty) empty.hidden = rows.length > 0;
            info.textContent = matched.length ? "نمایش " + (start + 1) + " تا " + Math.min(start + pageSize, matched.length) + " از " + matched.length + " ردیف" : (rows.length ? "موردی مطابق جستجو یا فیلتر پیدا نشد." : "رکوردی برای نمایش وجود ندارد.");
            pageLabel.textContent = page + " از " + pages;
            prev.disabled = page <= 1; next.disabled = page >= pages; pager.hidden = pages <= 1;
            matched.forEach((row, index) => { if (row.cells[0]) row.cells[0].textContent = String(index + 1); });
        }
        search.addEventListener("input", () => { query = normalize(search.value); page = 1; render(); });
        sizeSelect.addEventListener("change", () => { pageSize = Number(sizeSelect.value) || DEFAULT_PAGE_SIZE; page = 1; render(); });
        prev.addEventListener("click", () => { if (page > 1) { page--; render(); } });
        next.addEventListener("click", () => { page++; render(); });
        table._tableToolsRender = render; render();
    }

    function init() { document.querySelectorAll("table[data-table-tools]").forEach(initTable); }
    window.TableTools = {
        init,
        setFilter(selector, predicate) {
            const table = typeof selector === "string" ? document.querySelector(selector) : selector;
            if (!table) return;
            if (typeof predicate === "function") filters.set(table, predicate); else filters.delete(table);
            if (table._tableToolsRender) table._tableToolsRender();
        }
    };
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();