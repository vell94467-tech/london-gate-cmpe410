// ============ TRAVEL AGENCY - MAIN JS ============

document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Sidebar toggle (admin)
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.getElementById('sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });

        // Close sidebar on outside click (mobile)
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992 &&
                sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // Confirm delete
    document.querySelectorAll('.confirm-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // Auto-calculate profit
    const salePrice = document.getElementById('sale_price');
    const costPrice = document.getElementById('cost_price');
    const profitField = document.getElementById('profit');
    if (salePrice && costPrice && profitField) {
        const calcProfit = () => {
            const sale = parseFloat(salePrice.value) || 0;
            const cost = parseFloat(costPrice.value) || 0;
            profitField.value = (sale - cost).toFixed(2);
        };
        salePrice.addEventListener('input', calcProfit);
        costPrice.addEventListener('input', calcProfit);
    }

    // Invoice item management
    const addItemBtn = document.getElementById('add-invoice-item');
    if (addItemBtn) {
        let itemCount = document.querySelectorAll('.invoice-item-row').length || 1;
        addItemBtn.addEventListener('click', () => {
            itemCount++;
            const row = document.createElement('div');
            row.className = 'invoice-item-row form-grid';
            row.innerHTML = `
                <div class="form-group">
                    <input type="text" name="items[${itemCount}][description]" placeholder="Description" required>
                </div>
                <div class="form-group">
                    <input type="number" name="items[${itemCount}][quantity]" placeholder="Qty" value="1" min="1" class="item-qty" required>
                </div>
                <div class="form-group">
                    <input type="number" name="items[${itemCount}][unit_price]" placeholder="Unit Price" step="0.01" class="item-price" required>
                </div>
                <div class="form-group" style="display:flex;align-items:end;gap:10px;">
                    <input type="text" class="item-total" readonly placeholder="Total">
                    <button type="button" class="btn btn-danger btn-sm remove-item" style="flex-shrink:0;">&times;</button>
                </div>
            `;
            document.getElementById('invoice-items-container').appendChild(row);
            bindItemCalc();
        });
    }

    bindItemCalc();
    initSearch();
});

function bindItemCalc() {
    document.querySelectorAll('.invoice-item-row').forEach(row => {
        const qty = row.querySelector('.item-qty');
        const price = row.querySelector('.item-price');
        const total = row.querySelector('.item-total');
        const removeBtn = row.querySelector('.remove-item');

        if (qty && price && total) {
            const calc = () => {
                const q = parseFloat(qty.value) || 0;
                const p = parseFloat(price.value) || 0;
                total.value = (q * p).toFixed(2);
                updateInvoiceTotal();
            };
            qty.addEventListener('input', calc);
            price.addEventListener('input', calc);
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                row.remove();
                updateInvoiceTotal();
            });
        }
    });
}

function updateInvoiceTotal() {
    let subtotal = 0;
    document.querySelectorAll('.item-total').forEach(el => {
        subtotal += parseFloat(el.value) || 0;
    });
    const discountEl = document.getElementById('discount');
    const discount = discountEl ? parseFloat(discountEl.value) || 0 : 0;
    const total = subtotal - discount;

    const subtotalEl = document.getElementById('subtotal-display');
    const totalEl = document.getElementById('total-display');
    if (subtotalEl) subtotalEl.textContent = subtotal.toFixed(2);
    if (totalEl) totalEl.textContent = total.toFixed(2);
}

function initSearch() {
    const searchInput = document.getElementById('table-search');
    if (!searchInput) return;
    searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        const table = document.querySelector('.data-table');
        if (!table) return;
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });
}

// Payment filter
function filterPayments(status) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
    const rows = document.querySelectorAll('.data-table tbody tr');
    rows.forEach(row => {
        if (status === 'all') {
            row.style.display = '';
        } else {
            const statusCell = row.querySelector('.payment-status');
            if (statusCell) {
                row.style.display = statusCell.textContent.trim().toLowerCase() === status ? '' : 'none';
            }
        }
    });
}
