/**
 * File: assets/js/estimate_calc.js
 * Purpose: Handle dynamic calculations and field management for estimates
 * 
 * Features:
 * - Calculate day differences
 * - Calculate totals, GST, PG charges
 * - Dynamic row management
 * - Form validation
 */

// ════════════════════════════════════════════════════════════════════════
// UTILITY FUNCTIONS
// ════════════════════════════════════════════════════════════════════════

function formatCurrency(val) {
    const num = parseFloat(val) || 0;
    return '₹ ' + num.toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function toNumber(val) {
    return parseFloat(val) || 0;
}

function showError(message) {
    const errorDiv = document.getElementById('validationAlert');
    if (errorDiv) {
        const errorList = errorDiv.querySelector('#validationList');
        if (errorList) {
            errorList.innerHTML = '<li>' + message + '</li>';
        }
        errorDiv.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        alert('ERROR: ' + message);
    }
}

function hideError() {
    const errorDiv = document.getElementById('validationAlert');
    if (errorDiv) {
        errorDiv.style.display = 'none';
    }
}

function showSuccess(title, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show';
    alertDiv.role = 'alert';
    alertDiv.innerHTML = `
        <strong>${title}</strong> ${message}
        <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
        </button>
    `;
    document.querySelector('.content-wrapper').insertBefore(alertDiv, document.querySelector('form'));
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// ════════════════════════════════════════════════════════════════════════
// DATE CALCULATIONS
// ════════════════════════════════════════════════════════════════════════

function calculateDays() {
    // FIXED: Support both direct names and array-based names for forms
    const startDateInput = document.querySelector('input[name="start_date"]') || document.querySelector('input[name="service_data[start_date]"]');
    const endDateInput = document.querySelector('input[name="end_date"]') || document.querySelector('input[name="service_data[end_date]"]');
    const noDaysInput = document.getElementById('noOfDays');
    
    if (!startDateInput || !endDateInput || !noDaysInput) return;
    
    const startDate = new Date(startDateInput.value);
    const endDate = new Date(endDateInput.value);
    
    if (!startDateInput.value || !endDateInput.value) {
        noDaysInput.value = '0';
        return;
    }
    
    if (isNaN(startDate) || isNaN(endDate)) {
        noDaysInput.value = '0';
        return;
    }
    
    if (endDate < startDate) {
        noDaysInput.value = '0';
        showError('End date must be after start date');
        return;
    }
    
    const diffTime = Math.abs(endDate - startDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
    noDaysInput.value = diffDays;
    
    hideError();
    calculateTotal();
}

// ════════════════════════════════════════════════════════════════════════
// PRICING CALCULATIONS
// ════════════════════════════════════════════════════════════════════════

function calculateNetAmount(rowIndex) {
    const amountInput = document.querySelector(`input[name="items[${rowIndex}][amount]"]`);
    const discountInput = document.querySelector(`input[name="items[${rowIndex}][discount]"]`);
    const netDisplay = document.querySelector(`#pricing-row-${rowIndex} .itemNetAmount`);
    
    if (!amountInput || !discountInput || !netDisplay) return;
    
    const amount = toNumber(amountInput.value);
    const discount = toNumber(discountInput.value);
    const net = amount - (amount * discount / 100);
    
    netDisplay.textContent = formatCurrency(net);
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    
    // Sum all pricing items
    const pricingRows = document.querySelectorAll('tr[id^="pricing-row-"]');
    pricingRows.forEach(row => {
        const amountInput = row.querySelector('.itemAmount');
        const discountInput = row.querySelector('.itemDiscount');
        
        if (amountInput && discountInput) {
            const amount = toNumber(amountInput.value);
            const discount = toNumber(discountInput.value);
            const net = amount - (amount * discount / 100);
            subtotal += net;
        }
    });
    
    // FIXED: Find dropdowns whether they are named with or without _percent
    const gstSelect = document.querySelector('select[name="gst_percent"]') || document.querySelector('select[name="gst"]');
    const pgSelect = document.querySelector('select[name="pg_charges_percent"]') || document.querySelector('select[name="pg_charges"]');
    
    const gstPercent = gstSelect ? toNumber(gstSelect.value) : 18; // Default 18% fallback
    const pgPercent = pgSelect ? toNumber(pgSelect.value) : 2;   // Default 2% fallback
    
    // Calculate amounts
    const gstAmount = (subtotal * gstPercent) / 100;
    const pgCharges = ((subtotal + gstAmount) * pgPercent) / 100;
    const finalAmount = subtotal + gstAmount + pgCharges;
    
    // Update displays
    const subtotalDisplay = document.getElementById('subtotalDisplay');
    const gstDisplay = document.getElementById('gstDisplay');
    const gstPercentDisplay = document.getElementById('gstPercentDisplay');
    const pgChargesDisplay = document.getElementById('pgChargesDisplay');
    const pgPercentDisplay = document.getElementById('pgPercentDisplay');
    const finalDisplay = document.getElementById('finalAmountDisplay');
    
    // Hidden Fields For Backend Save
    const hiddenFinal = document.getElementById('finalAmountHidden');
    const hiddenSubtotal = document.getElementById('hiddenSubtotal');
    const hiddenGstAmount = document.getElementById('hiddenGstAmount');
    const hiddenPgAmount = document.getElementById('hiddenPgAmount');
    
    if (subtotalDisplay) subtotalDisplay.textContent = formatCurrency(subtotal);
    if (gstDisplay) gstDisplay.textContent = formatCurrency(gstAmount);
    if (gstPercentDisplay) gstPercentDisplay.textContent = gstPercent;
    if (pgChargesDisplay) pgChargesDisplay.textContent = formatCurrency(pgCharges);
    if (pgPercentDisplay) pgPercentDisplay.textContent = pgPercent;
    if (finalDisplay) finalDisplay.textContent = formatCurrency(finalAmount);
    
    // Update Hidden Values securely so DB receives correct tax values
    if (hiddenFinal) hiddenFinal.value = finalAmount.toFixed(2);
    if (hiddenSubtotal) hiddenSubtotal.value = subtotal.toFixed(2);
    if (hiddenGstAmount) hiddenGstAmount.value = gstAmount.toFixed(2);
    if (hiddenPgAmount) hiddenPgAmount.value = pgCharges.toFixed(2);
}

// ════════════════════════════════════════════════════════════════════════
// DYNAMIC ROW MANAGEMENT
// ════════════════════════════════════════════════════════════════════════

window.haltRowIndex = 0;
function addHaltRow() {
    const tbody = document.getElementById('haltsTableBody');
    if (!tbody) return;
    const rowId = 'halt-row-' + window.haltRowIndex;
    const html = `
        <tr id="${rowId}">
            <td><input type="text" name="halts[${window.haltRowIndex}][location]" class="form-control" placeholder="e.g. Jim Corbett National Park" required></td>
            <td><input type="date" name="halts[${window.haltRowIndex}][start_date]" class="form-control" required></td>
            <td><input type="date" name="halts[${window.haltRowIndex}][end_date]" class="form-control" required></td>
            <td><button type="button" class="btn-remove-row" onclick="removeHaltRow('${rowId}')">Remove</button></td>
        </tr>`;
    tbody.insertAdjacentHTML('beforeend', html);
    window.haltRowIndex++;
}

function removeHaltRow(rowId) {
    const row = document.getElementById(rowId);
    if (row) row.remove();
}

window.pricingRowIndex = 1;
function addPricingRow() {
    const tbody = document.getElementById('pricingTableBody');
    if (!tbody) return;
    const rowId = 'pricing-row-' + window.pricingRowIndex;
    const html = `
        <tr id="${rowId}">
            <td><input type="text" name="items[${window.pricingRowIndex}][description]" class="form-control" placeholder="e.g. Cab rental" required></td>
            <td><input type="number" name="items[${window.pricingRowIndex}][amount]" class="form-control itemAmount" min="0" value="0" oninput="calculateNetAmount(${window.pricingRowIndex})"></td>
            <td><input type="number" name="items[${window.pricingRowIndex}][discount]" class="form-control itemDiscount" min="0" max="100" value="0" oninput="calculateNetAmount(${window.pricingRowIndex})"></td>
            <td><span class="itemNetAmount">₹ 0</span></td>
            <td><button type="button" class="btn-remove-row" onclick="removePricingRow('${rowId}')">Remove</button></td>
        </tr>`;
    tbody.insertAdjacentHTML('beforeend', html);
    window.pricingRowIndex++;
}

function removePricingRow(rowId) {
    const row = document.getElementById(rowId);
    if (row) {
        row.remove();
        calculateTotal();
    }
}

window.inclItemIndex = 2;
function addInclusionItem() {
    const container = document.getElementById('inclusionsTableBody');
    if (!container) return;
    const itemId = 'incl-item-' + window.inclItemIndex;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="inclusions[${window.inclItemIndex}]" class="form-control" placeholder="e.g. Fuel charges included" required>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeInclusionItem('${itemId}')">Remove</button>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    window.inclItemIndex++;
}

function removeInclusionItem(itemId) {
    const item = document.getElementById(itemId);
    if (item) item.remove();
}

window.exclItemIndex = 2;
function addExclusionItem() {
    const container = document.getElementById('exclusionsTableBody');
    if (!container) return;
    const itemId = 'excl-item-' + window.exclItemIndex;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="exclusions[${window.exclItemIndex}]" class="form-control" placeholder="e.g. Toll charges extra" required>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeExclusionItem('${itemId}')">Remove</button>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    window.exclItemIndex++;
}

function removeExclusionItem(itemId) {
    const item = document.getElementById(itemId);
    if (item) item.remove();
}

window.termItemIndex = 2;
function addTermItem() {
    const container = document.getElementById('termsBody');
    if (!container) return;
    const itemId = 'term-item-' + window.termItemIndex;
    const html = `
        <div class="input-group mb-2" id="${itemId}">
            <input type="text" name="terms[${window.termItemIndex}]" class="form-control" placeholder="e.g. Payment due before travel" required>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeTermItem('${itemId}')">Remove</button>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    window.termItemIndex++;
}

function removeTermItem(itemId) {
    const item = document.getElementById(itemId);
    if (item) item.remove();
}

// ════════════════════════════════════════════════════════════════════════
// INITIALIZATION
// ════════════════════════════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', function() {
    // Support Both direct names and Array Names
    const startDateInput = document.querySelector('input[name="start_date"]') || document.querySelector('input[name="service_data[start_date]"]');
    const endDateInput = document.querySelector('input[name="end_date"]') || document.querySelector('input[name="service_data[end_date]"]');
    const gstSelect = document.querySelector('select[name="gst_percent"]') || document.querySelector('select[name="gst"]');
    const pgSelect = document.querySelector('select[name="pg_charges_percent"]') || document.querySelector('select[name="pg_charges"]');
    
    if (startDateInput) startDateInput.addEventListener('change', calculateDays);
    if (endDateInput) endDateInput.addEventListener('change', calculateDays);
    if (gstSelect) gstSelect.addEventListener('change', calculateTotal);
    if (pgSelect) pgSelect.addEventListener('change', calculateTotal);
    
    // Add event listeners to all amount/discount inputs for live recalculations
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('itemAmount') || e.target.classList.contains('itemDiscount')) {
            calculateTotal();
        }
    });
    
    // Initial calculations on page load
    calculateDays();
    calculateTotal();
});