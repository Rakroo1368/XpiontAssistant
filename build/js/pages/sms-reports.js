    const targetPhpFile = '/sms/ajax_handler';
    const rowsPerPage = 20;
    let currentPage = 1;

    const currentFilters = {
        receiver_number: "",
        template_id: "",
        panel_id: "",
        status: ""
    };

    function escapeHtml(text) {
        if (!text)
            return '';

        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function renderTable(rows) {
        const tbody = document.querySelector("#smsTable tbody");

        tbody.innerHTML = "";

        rows.forEach(row => {

            let badge = '';

            switch (row.status) {

                case 'pending':
                    badge = '<span class="badge bg-warning text-dark">در انتظار</span>';
                    break;

                case 'sent':
                    badge = '<span class="badge bg-info">تحویل به پنل</span>';
                    break;

                case 'delivered':
                    badge = '<span class="badge bg-success">تحویل به گوشی</span>';
                    break;

                case 'failed':
                    badge = '<span class="badge bg-danger">ناموفق</span>';
                    break;

                case 'expired':
                    badge = '<span class="badge bg-secondary">منقضی شده</span>';
                    break;

                case 'blacklist':
                    badge = '<span class="badge bg-dark">بلک لیست</span>';
                    break;

                default:
                    badge = `<span class="badge bg-light text-dark">${row.status ?? 'نامشخص'}</span>`;
            }

            tbody.innerHTML += `
        <tr>

            <td>${row.id}</td>

            <td>${row.receiver_number}</td>

            <td>

                <span
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    title="${escapeHtml(row.message_text ?? '')}"
                    style="cursor:pointer">

                    ${row.template_name ?? '-'}

                </span>

            </td>

            <td>${row.panel_name ?? '-'}</td>

            <td>${badge}</td>

            <td>${row.cost ?? 0}</td>

            <td>${row.send_datetime ?? '-'}</td>

            <td>

                <button type="button" class="btn btn-outline-primary btn-sm check-status" data-id="${row.id}">
                    بررسی وضعیت
                </button>

                <button
                    class="btn btn-info btn-sm view-report"

                    data-id="${row.id}"

                    data-sender="${escapeHtml(row.sender_name ?? '')}"

                    data-receiver="${escapeHtml(row.receiver_number ?? '')}"

                    data-panel="${escapeHtml(row.panel_name ?? '')}"

                    data-template="${escapeHtml(row.template_name ?? '')}"

                    data-message="${escapeHtml(row.message_text ?? '')}"

                    data-provider="${escapeHtml(row.provider_sms_id ?? '')}"

                    data-status="${escapeHtml(row.status ?? '')}"

                    data-delivery="${escapeHtml(row.delivery_datetime ?? '')}"

                    data-error="${escapeHtml(row.error_code ?? '')}"

                    data-operator="${escapeHtml(row.operator_name ?? '')}"

                    data-segments="${escapeHtml(row.segments ?? '')}"

                    data-ip="${escapeHtml(row.sender_ip ?? '')}"

                    data-response='${escapeHtml(row.api_response ?? "")}'>

                    جزئیات

                </button>

            </td>

        </tr>
        `;
        });

        bindReportButtons();

        tbody.querySelectorAll('.check-status').forEach(button => button.addEventListener('click', async () => {
            button.disabled = true;
            const result = await Ajax.send(targetPhpFile, 'check_sms_status', createFormData({ sms_id: button.dataset.id }));
            alert(result.message || 'استعلام انجام نشد.');
            button.disabled = false;
            if (result.success && result.changed) {
                getSmsList(currentPage);
            }
        }));

        const tooltipTriggerList = [].slice.call(
            document.querySelectorAll('[data-bs-toggle="tooltip"]')
        );

        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    function renderPagination(totalPages) {
        const container = document.getElementById("pagination");

        container.innerHTML = "";

        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement("button");

            btn.innerText = i;

            if (i === currentPage) {
                btn.classList.add("active");
            }

            btn.onclick = () => {

                if (i !== currentPage) {
                    getSmsList(i);
                }

            };

            container.appendChild(btn);
        }
    }

    document.querySelectorAll(".filter-input,.filter-select").forEach(el => {

        const key = el.dataset.col;

        const eventType =
            el.tagName.toLowerCase() === 'select' ?
            'change' :
            'input';

        el.addEventListener(eventType, function() {

            updateFilters({
                [key]: this.value.trim()
            });

        });

    });

    function updateFilters(newFilters) {
        Object.assign(currentFilters, newFilters);

        currentPage = 1;

        getSmsList();
    }

    async function getSmsList(page = 1) {
        currentPage = page;

        const data = {
            limit: rowsPerPage,
            offset: rowsPerPage * (currentPage - 1)
        };

        Object.entries(currentFilters).forEach(([key, value]) => {
            if (value !== '') {
                data[key] = value;
            }
        });

        const result = await Ajax.send(
            targetPhpFile,
            'get_sms_list',
            createFormData(data)
        );

        if (!result.success) {
            console.warn(result.message);
            return;
        }

        const rows = result.sms_logs.map(row => ({

            id: row.id,

            sender_name: row.sender_name,

            receiver_number: row.receiver_number,

            template_name: row.template_name,

            panel_name: row.panel_name,

            message_text: row.message_text,

            provider_sms_id: row.provider_sms_id,

            status: row.status,

            delivery_datetime: row.delivery_datetime,

            error_code: row.error_code,

            operator_name: row.operator_name,

            segments: row.segments,

            api_response: row.api_response,

            sender_ip: row.sender_ip,

            cost: row.cost,

            send_datetime: row.send_datetime

        }));
        renderTable(rows);

        renderPagination(result.total_pages);

        const container = document.getElementById("pagination");

        const btn = document.createElement("button");

        btn.innerText = `تعداد کل: ${result.total_rows}`;

        container.appendChild(btn);
    }

    function bindReportButtons() {
        document
            .querySelectorAll(".view-report")
            .forEach(btn => {

                btn.onclick = function() {
                    document
                        .getElementById("smsReportBody")
                        .innerHTML = `

            <table class="table table-bordered table-hover text-center">

                <tr>
                    <th width="35%">کاربر ارسال کننده</th>
                    <td>${this.dataset.sender}</td>
                </tr>

                <tr>
                    <th>شماره گیرنده</th>
                    <td>${this.dataset.receiver}</td>
                </tr>

                <tr>
                    <th>پنل</th>
                    <td>${this.dataset.panel}</td>
                </tr>

                <tr>
                    <th>قالب</th>
                    <td>${this.dataset.template}</td>
                </tr>

                <tr>
                    <th>متن پیامک</th>
                    <td style="white-space:pre-wrap">
                        ${this.dataset.message}
                    </td>
                </tr>

                <tr>
                    <th>Provider SMS ID</th>
                    <td>${this.dataset.provider}</td>
                </tr>

                <tr>
                    <th>وضعیت</th>
                    <td>${this.dataset.status}</td>
                </tr>

                <tr>
                    <th>زمان تحویل</th>
                    <td>${this.dataset.delivery}</td>
                </tr>

                <tr>
                    <th>اپراتور</th>
                    <td>${this.dataset.operator}</td>
                </tr>

                <tr>
                    <th>کد خطا</th>
                    <td>${this.dataset.error}</td>
                </tr>

                <tr>
                    <th>تعداد سگمنت</th>
                    <td>${this.dataset.segments}</td>
                </tr>

                <tr>
                    <th>IP ارسال کننده</th>
                    <td>${this.dataset.ip}</td>
                </tr>

                <tr>
                    <th>پاسخ API</th>
                    <td>
                        <pre style="max-height:250px;overflow:auto">
${this.dataset.response}
                        </pre>
                    </td>
                </tr>

            </table>
            `;

                    new bootstrap.Modal(
                        document.getElementById("smsReportModal")
                    ).show();
                };
            });
    }


    getSmsList(1);
