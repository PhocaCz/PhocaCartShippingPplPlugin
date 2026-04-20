var phParamsPlgPcsPpl = Joomla.getOptions('phParamsPlgPcsPpl');
var phLangPlgPcsPpl = Joomla.getOptions('phLangPlgPcsPpl');
var phLastOpenedPplShippingId = null;

function phSetPplCheckboxActive(id) {
    var el = document.getElementById(id);
    if (el) { el.checked = true; }
}

function phGetPplSelectedShippingMethod() {
    const infoElements = document.getElementsByName('phshippingopt');
    let selectedShippingMethod = null;

    for (let i = 0; i < infoElements.length; i++) {
        if (infoElements[i].checked && phParamsPlgPcsPpl[infoElements[i].value]) {
            selectedShippingMethod = infoElements[i].value;
            break;
        }
    }
    return selectedShippingMethod || phLastOpenedPplShippingId;
}

function phOpenPplModal(id) {
    phLastOpenedPplShippingId = id;
    var el = document.getElementById('ppl-parcelshop-map-' + id);
    if (el && !el.dataset.initialized) {
        var existing = document.getElementById('ppl-parcelshop-map');
        if (existing) { existing.id = 'ppl-parcelshop-map-inactive'; }

        el.id = 'ppl-parcelshop-map';
        el.dataset.initialized = 'true';
        
        var s = document.createElement('script');
        s.src = 'https://www.ppl.cz/sources/map/main.js';
        s.async = true;
        el.appendChild(s);
    }
}

function phGetPplDay(dayNr) {
    if (!dayNr) return '';
    var day = phLangPlgPcsPpl['MONDAY'];
    switch(dayNr.toLowerCase()) {
        case "monday":    day = phLangPlgPcsPpl['MONDAY']; break;
        case "tuesday":   day = phLangPlgPcsPpl['TUESDAY']; break;
        case "wednesday": day = phLangPlgPcsPpl['WEDNESDAY']; break;
        case "thursday":  day = phLangPlgPcsPpl['THURSDAY']; break;
        case "friday":    day = phLangPlgPcsPpl['FRIDAY']; break;
        case "saturday":  day = phLangPlgPcsPpl['SATURDAY']; break;
        case "sunday":    day = phLangPlgPcsPpl['SUNDAY']; break;
    }
    return day;
}

function phGetPplDayFromCode(code) {
    var map = { 'Mon': 'monday', 'Tue': 'tuesday', 'Wed': 'wednesday', 'Thu': 'thursday', 'Fri': 'friday', 'Sat': 'saturday', 'Sun': 'sunday' };
    return phGetPplDay(map[code] || code);
}

function phShowPplSelectedPickupPoint(point, shippingId) {
    if (!point || !shippingId) return;
    var suffix      = '-' + shippingId;
    var infoElement = document.getElementById('ppl-point-info' + suffix);
    if (!infoElement) return;

    // Map PPL fields to our storage fields
    if (!point.id && point.code) { point.id = point.code; }

    var info = '<div class="ph-checkout-ppl-info-name">' + (point.name || '') + '<br>' 
             + (point.street || '') + '<br>' + (point.zipCode || point.zip || '') + ' ' + (point.city || '') + '</div>';

    // Opening Hours display - Parse the "Day;Open;Close;Open;Close" string array
    var oh = point.openHours;
    var displayOH = phParamsPlgPcsPpl[shippingId]?.display_opening_hours;

    if (oh && Array.isArray(oh) && (displayOH == 1 || displayOH == '1')) {
        var openHoursHtml = '';
        oh.forEach(function(row) {
            var parts = row.split(';');
            if (parts.length >= 3) {
                var dayName = phGetPplDayFromCode(parts[0]);
                var times = [];
                for (var i = 1; i < parts.length; i += 2) {
                    if (parts[i] && parts[i+1]) {
                        times.push(parts[i] + ' - ' + parts[i+1]);
                    }
                }
                if (times.length > 0) {
                    openHoursHtml += '<div><div>' + dayName + '</div><div>' + times.join(', ') + '</div></div>';
                }
            }
        });

        if (openHoursHtml) {
            info += '<div class="ph-checkout-ppl-info-opening-hours">' + openHoursHtml + '</div>';
        }
    }

    infoElement.innerHTML = info;

    if (phParamsPlgPcsPpl[shippingId]?.fields) {
        phParamsPlgPcsPpl[shippingId].fields.forEach(f => {
            var el = document.getElementById('ppl-field-' + f + suffix);
            if (el) {
                var val = '';
                if (f === 'opening_hours' || f === 'openHours') {
                    val = JSON.stringify(oh);
                } else if (f === 'zip' && point.zipCode) {
                    val = point.zipCode;
                } else {
                    val = point[f] || '';
                }
                el.value = val;
            }
        });
    }
}

// Global handler for PPL event
function phHandlePplEvent(e) {
    var point = e.detail || e;
    if (!point) return;

    var shippingId = phGetPplSelectedShippingMethod();
    if (shippingId) {
        phShowPplSelectedPickupPoint(point, shippingId);
        
        // Close modal
        var modalEl = document.getElementById('phPcsPplPopup' + shippingId);
        if (modalEl && typeof bootstrap !== 'undefined') {
            var bsModal = bootstrap.Modal.getInstance(modalEl);
            if (bsModal) bsModal.hide();
        }
    }
}

// Listen on both document and window for maximum compatibility
document.addEventListener('Ppl-parcelshop-map', phHandlePplEvent);
window.addEventListener('Ppl-parcelshop-map', phHandlePplEvent);
// Also support lowercase just in case
document.addEventListener('ppl-parcelshop-map', phHandlePplEvent);

// Validation on Save
document.addEventListener('DOMContentLoaded', function() {
    var button = document.querySelector('.ph-checkout-shipping-save .ph-btn');
    if (button) {
        button.addEventListener('click', function(e) {
            var shippingId = phGetPplSelectedShippingMethod();
            if (!shippingId) return;
            var suffix = '-' + shippingId;
            var idField = document.getElementById('ppl-field-id' + suffix);
            var checkboxId = document.getElementById('ppl-checkbox-id' + suffix);
            if (idField && checkboxId) {
                var checkbox = document.getElementById(checkboxId.value);
                if (phParamsPlgPcsPpl[shippingId]?.validate_pickup_point == 1 && checkbox?.checked && idField.value === '') {
                    e.preventDefault();
                    alert(phLangPlgPcsPpl['PLG_PCS_SHIPPING_PPL_ERROR_PLEASE_SELECT_PICK_UP_POINT']);
                }
            }
        });
    }
});
