class ClientTable {

    constructor(options) {

        this.options = options;

        this.table =
            document.querySelector(options.table);

        /*
        |--------------------------------------------------------------------------
        | اگر جدول وجود نداشت
        |--------------------------------------------------------------------------
        | یعنی این جدول برای کاربر فعلی نمایش داده نشده است.
        | بنابراین کلاس را غیرفعال می‌کنیم و خطا نمی‌دهیم.
        |--------------------------------------------------------------------------
        */

        if (!this.table) {
            this.disabled = true;
            return;
        }

        this.disabled = false;

        this.tbody =
            this.table.querySelector('tbody');

        this.pageSize =
            options.pageSize ?? 20;

        this.currentPage =
            1;

        this.rows =
            [];

        this.filteredRows =
            [];

        this.totalPages =
            1;

        this.sortColumn =
            null;

        this.sortDirection =
            'asc';

        this.paginationContainer =
            options.paginationContainer
                ? document.querySelector(
                    options.paginationContainer
                )
                : null;

        this.searchable =
            options.searchable ?? false;

        this.sortable =
            options.sortable ?? false;
    }


    init() {

        if (this.disabled) {
            return;
        }

        this.readRows();

        this.filteredRows =
            [...this.rows];

        this.createPaginationContainer();

        this.render();
    }


    render() {

        if (this.disabled) {
            return;
        }

        this.tbody.innerHTML = '';

        const rows =
            this.getCurrentRows();

        rows.forEach(row => {

            this.tbody.appendChild(row);

        });

        this.renderPagination();
    }


    renderPagination() {

        if (this.disabled) {
            return;
        }

        this.totalPages =
            Math.max(
                1,
                Math.ceil(
                    this.filteredRows.length /
                    this.pageSize
                )
            );

        /*
        |--------------------------------------------------------------------------
        | اگر paginationContainer وجود نداشت،
        | خودش ایجاد شود.
        |--------------------------------------------------------------------------
        */

        if (!this.paginationContainer) {
            this.createPaginationContainer();
        }

        if (!this.paginationContainer) {
            return;
        }

        this.paginationContainer.innerHTML = '';

        const nav =
            document.createElement('nav');

        const ul =
            document.createElement('ul');

        ul.className =
            'pagination justify-content-center mb-0';

        // فقط پنج صفحه اطراف صفحه جاری نمایش داده می‌شود.
        // برای رفتن به صفحات دورتر از دکمه‌های قبلی و بعدی استفاده می‌شود.
        ul.appendChild(
            this.createPageButton(
                'قبلی',
                this.currentPage - 1,
                this.currentPage === 1
            )
        );

        const windowSize = 2;
        const startPage = Math.max(
            1,
            this.currentPage - windowSize
        );
        const endPage = Math.min(
            this.totalPages,
            this.currentPage + windowSize
        );

        for (let i = startPage; i <= endPage; i++) {
            ul.appendChild(
                this.createPageButton(
                    i,
                    i,
                    false,
                    i === this.currentPage
                )
            );
        }

        ul.appendChild(
            this.createPageButton(
                'بعدی',
                this.currentPage + 1,
                this.currentPage === this.totalPages
            )
        );

        nav.appendChild(ul);

        this.paginationContainer.appendChild(nav);
    }


    gotoPage(page) {

        if (this.disabled) {
            return;
        }

        if (
            page < 1 ||
            page > this.totalPages
        ) {
            return;
        }

        this.currentPage =
            page;

        this.render();
    }


    nextPage() {

        if (this.disabled) {
            return;
        }

        this.gotoPage(
            this.currentPage + 1
        );
    }


    prevPage() {

        if (this.disabled) {
            return;
        }

        this.gotoPage(
            this.currentPage - 1
        );
    }


    getCurrentRows() {

        if (this.disabled) {
            return [];
        }

        const start =
            (this.currentPage - 1) *
            this.pageSize;

        const end =
            start + this.pageSize;

        return this.filteredRows.slice(
            start,
            end
        );
    }


    filter(keyword) {

        if (this.disabled) {
            return;
        }

        keyword =
            keyword
                .trim()
                .toLowerCase();

        if (!keyword) {

            this.clearFilter();

            return;
        }

        this.filteredRows =
            this.rows.filter(row =>
                row.textContent
                    .toLowerCase()
                    .includes(keyword)
            );

        this.currentPage =
            1;

        this.render();
    }


    clearFilter() {

        if (this.disabled) {
            return;
        }

        this.filteredRows =
            [...this.rows];

        this.currentPage =
            1;

        this.render();
    }


    sort(column, direction = 'asc') {

        if (this.disabled) {
            return;
        }

        this.sortColumn =
            column;

        this.sortDirection =
            direction;

        this.filteredRows.sort((a, b) => {

            const av =
                a.children[column]
                    .textContent
                    .trim();

            const bv =
                b.children[column]
                    .textContent
                    .trim();

            return direction === 'asc'
                ? av.localeCompare(
                    bv,
                    'fa'
                )
                : bv.localeCompare(
                    av,
                    'fa'
                );
        });

        this.currentPage =
            1;

        this.render();
    }


    refresh() {

        if (this.disabled) {
            return;
        }

        this.readRows();

        this.filteredRows =
            [...this.rows];

        this.currentPage =
            1;

        this.render();
    }


    readRows() {

        if (this.disabled || !this.tbody) {
            return;
        }

        this.rows =
            Array.from(
                this.tbody.querySelectorAll('tr')
            );
    }


    createPaginationContainer() {

        if (this.disabled) {
            return;
        }

        if (this.paginationContainer) {
            return;
        }

        this.paginationContainer =
            document.createElement('div');

        this.paginationContainer.className =
            'client-table-pagination mt-3';

        this.table
            .parentNode
            .appendChild(
                this.paginationContainer
            );
    }


    createPageButton(
        text,
        page,
        disabled = false,
        active = false
    ) {

        if (this.disabled) {
            return document.createElement('li');
        }

        const li =
            document.createElement('li');

        li.className =
            'page-item';

        if (disabled)
            li.classList.add('disabled');

        if (active)
            li.classList.add('active');

        const a =
            document.createElement('a');

        a.href = '#';

        a.className =
            'page-link';

        a.textContent =
            text;

        a.addEventListener(
            'click',
            e => {

                e.preventDefault();

                if (disabled)
                    return;

                this.gotoPage(page);

            }
        );

        li.appendChild(a);

        return li;
    }

}