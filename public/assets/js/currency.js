// ============ CURRENCY CONVERTER ============

let currentRate = 1460;

async function fetchCurrencyRate() {
    try {
        const res = await fetch(window.APP_URL + '/api/currency.php');
        const data = await res.json();
        if (data.rate) {
            currentRate = parseFloat(data.rate);
        }
    } catch (e) {
        console.log('Using default currency rate');
    }
}

function convertToIQD(usd) {
    return (parseFloat(usd) || 0) * currentRate;
}

function convertToUSD(iqd) {
    return (parseFloat(iqd) || 0) / currentRate;
}

function formatCurrency(amount, currency) {
    if (currency === 'IQD') {
        return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(amount) + ' IQD';
    }
    return '$' + new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
}

// Auto-convert fields
document.addEventListener('DOMContentLoaded', function() {
    fetchCurrencyRate();

    const currencySelect = document.getElementById('currency');
    const salePriceEl = document.getElementById('sale_price');
    const convertedDisplay = document.getElementById('converted-display');

    if (currencySelect && salePriceEl && convertedDisplay) {
        const updateConverted = () => {
            const amount = parseFloat(salePriceEl.value) || 0;
            const currency = currencySelect.value;
            if (currency === 'USD') {
                convertedDisplay.textContent = formatCurrency(convertToIQD(amount), 'IQD');
            } else {
                convertedDisplay.textContent = formatCurrency(convertToUSD(amount), 'USD');
            }
        };
        salePriceEl.addEventListener('input', updateConverted);
        currencySelect.addEventListener('change', updateConverted);
    }
});
