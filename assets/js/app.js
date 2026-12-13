/**
 * HMS - Hospital Management System
 * Main JavaScript file
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── Sidebar Toggle ─────────────────────────────────────────
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const pageContent = document.getElementById('page-content');

    if (sidebarToggle && sidebar && pageContent) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            pageContent.classList.toggle('expanded');
        });
    }

    // ── Auto-dismiss alerts after 5 seconds ───────────────────
    document.querySelectorAll('.alert:not(.alert-permanent)').forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // ── Confirm delete modals ──────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'هل أنت متأكد؟';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // ── Dynamic prescription items ─────────────────────────────
    const addMedBtn = document.getElementById('add-medicine-row');
    const medTable = document.getElementById('medicine-rows');
    let rowIndex = document.querySelectorAll('.medicine-row').length;

    if (addMedBtn && medTable) {
        addMedBtn.addEventListener('click', function () {
            const template = document.getElementById('medicine-row-template');
            if (!template) return;
            const clone = template.content.cloneNode(true);
            // Update indexes
            clone.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace('[0]', '[' + rowIndex + ']');
            });
            medTable.appendChild(clone);
            rowIndex++;
        });

        medTable.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-medicine-row') ||
                e.target.closest('.remove-medicine-row')) {
                const row = e.target.closest('.medicine-row');
                if (row && document.querySelectorAll('.medicine-row').length > 1) {
                    row.remove();
                }
            }
        });
    }

    // ── Dynamic invoice items ──────────────────────────────────
    const addItemBtn = document.getElementById('add-invoice-item');
    const itemsBody = document.getElementById('invoice-items-body');
    let invoiceRowIndex = document.querySelectorAll('.invoice-item-row').length;

    if (addItemBtn && itemsBody) {
        addItemBtn.addEventListener('click', function () {
            const template = document.getElementById('invoice-item-template');
            if (!template) return;
            const clone = template.content.cloneNode(true);
            clone.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace('[0]', '[' + invoiceRowIndex + ']');
            });
            itemsBody.appendChild(clone);
            invoiceRowIndex++;
        });

        itemsBody.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-item') ||
                e.target.closest('.remove-item')) {
                const row = e.target.closest('.invoice-item-row');
                if (row && document.querySelectorAll('.invoice-item-row').length > 1) {
                    row.remove();
                    recalculateTotal();
                }
            }
        });

        itemsBody.addEventListener('input', function (e) {
            if (e.target.classList.contains('item-qty') ||
                e.target.classList.contains('item-price')) {
                const row = e.target.closest('.invoice-item-row');
                if (row) {
                    const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
                    const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
                    const totalCell = row.querySelector('.item-total');
                    if (totalCell) totalCell.value = (qty * price).toFixed(2);
                    recalculateTotal();
                }
            }
        });
    }

    function recalculateTotal() {
        let subtotal = 0;
        document.querySelectorAll('.item-total').forEach(function (el) {
            subtotal += parseFloat(el.value) || 0;
        });
        const subtotalEl = document.getElementById('invoice-subtotal');
        const totalEl = document.getElementById('invoice-total');
        if (subtotalEl) subtotalEl.value = subtotal.toFixed(2);
        if (totalEl) {
            const discount = parseFloat(document.getElementById('invoice-discount')?.value) || 0;
            const tax = parseFloat(document.getElementById('invoice-tax')?.value) || 0;
            totalEl.value = (subtotal - discount + tax).toFixed(2);
        }
    }

    // Recalculate when discount/tax changes
    ['invoice-discount', 'invoice-tax'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', recalculateTotal);
    });

    // ── Date pickers default to today ─────────────────────────
    document.querySelectorAll('input[type="date"][data-today]').forEach(function (el) {
        if (!el.value) {
            el.value = new Date().toISOString().split('T')[0];
        }
    });

    // ── Print button ───────────────────────────────────────────
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // ── Active nav link highlight ──────────────────────────────
    const currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar .nav-link').forEach(function (link) {
        const href = link.getAttribute('href');
        if (href && currentPath.startsWith(href) && href !== '/') {
            link.classList.add('active', 'bg-primary');
        }
    });

});
