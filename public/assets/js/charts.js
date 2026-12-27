// ============ CHARTS (Chart.js) ============
// Requires: <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

function createRevenueChart(ctx, labels, revenue, cost, profit) {
    return new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Revenue', data: revenue, backgroundColor: '#1a73e8' },
                { label: 'Cost', data: cost, backgroundColor: '#ff6b35' },
                { label: 'Profit', data: profit, backgroundColor: '#28a745' }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
}

function createPaymentPieChart(ctx, paid, partial, unpaid) {
    return new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Partial', 'Unpaid'],
            datasets: [{
                data: [paid, partial, unpaid],
                backgroundColor: ['#28a745', '#ffc107', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

function createExpensePieChart(ctx, labels, data) {
    const colors = ['#1a73e8', '#ff6b35', '#28a745', '#6f42c1', '#17a2b8', '#ffc107'];
    return new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors.slice(0, labels.length)
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

function createLineChart(ctx, labels, datasets) {
    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
}
