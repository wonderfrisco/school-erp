{{--
 * _filter-utils.blade.php
 * Shared JS utilities for grade-module filter selectors.
 *
 * Required variables (passed from the including view):
 *   $termsByYear  – array keyed by academic_year_id → [['id'=>…,'name'=>…],…]
 *   $bandMap      – array keyed by class_id          → band key string ('shs-1', etc.)
 *
 * Exposes two global functions:
 *   filterUtils.updateTerms(yearSelId, termSelId)
 *   filterUtils.filterClasses(bandSelId, classSelId)
 *   filterUtils.init(yearSelId, termSelId, bandSelId, classSelId)
 --}}
<script>
var filterUtils = (function () {
    var _termsByYear = @json($termsByYear ?? []);
    var _bandMap     = @json($bandMap ?? []);

    /**
     * Cascade year → term dropdown.
     * Hides/disables options whose data-year doesn't match the selected year.
     * Falls back to rebuilding from _termsByYear if no data-year attrs present.
     */
    function updateTerms(yearSelId, termSelId, preserveTermId) {
        var yearSel = document.getElementById(yearSelId);
        var termSel = document.getElementById(termSelId);
        if (!yearSel || !termSel) return;

        var yearId = yearSel.value;
        var terms  = _termsByYear[yearId] || [];

        // If options have data-year attributes, just hide/show them
        var hasDataYear = Array.from(termSel.options).some(function(o) { return o.dataset.year; });

        if (hasDataYear) {
            Array.from(termSel.options).forEach(function(opt) {
                if (!opt.dataset.year) return; // "Select term…" placeholder
                var show = opt.dataset.year == yearId;
                opt.hidden = !show; opt.disabled = !show;
            });
            if (termSel.options[termSel.selectedIndex]?.hidden) termSel.value = '';
        } else {
            // Rebuild from _termsByYear
            var current = preserveTermId || termSel.value;
            termSel.innerHTML = '<option value="">Select term…</option>';
            terms.forEach(function(t) {
                var opt = document.createElement('option');
                opt.value = t.id; opt.textContent = t.name;
                if (String(t.id) === String(current)) opt.selected = true;
                termSel.appendChild(opt);
            });
            if (terms.length === 1) termSel.value = terms[0].id;
        }
    }

    /**
     * Band → class filter.
     * Hides/disables class options whose data-band doesn't match the selected band.
     * Clears class selection if the current choice was hidden.
     */
    function filterClasses(bandSelId, classSelId) {
        var bandSel  = document.getElementById(bandSelId);
        var classSel = document.getElementById(classSelId);
        if (!bandSel || !classSel) return;

        var bandKey = bandSel.value;
        Array.from(classSel.options).forEach(function(opt) {
            if (!opt.dataset.band) return; // placeholder option
            var show = !bandKey || opt.dataset.band === bandKey;
            opt.hidden = !show; opt.disabled = !show;
        });
        if (classSel.options[classSel.selectedIndex]?.hidden) classSel.value = '';
    }

    /**
     * init() — call once on DOMContentLoaded equivalent.
     * Applies initial state and wires change listeners.
     */
    function init(yearSelId, termSelId, bandSelId, classSelId) {
        var yearSel  = document.getElementById(yearSelId);
        var bandSel  = document.getElementById(bandSelId);
        var classSel = document.getElementById(classSelId);

        // Initial term filter
        updateTerms(yearSelId, termSelId);

        // Restore band from current class selection
        if (classSel && bandSel && classSel.value) {
            var savedBand = _bandMap[classSel.value];
            if (savedBand) {
                bandSel.value = savedBand;
                filterClasses(bandSelId, classSelId);
            }
        }

        // Wire year change
        if (yearSel) {
            yearSel.addEventListener('change', function() {
                updateTerms(yearSelId, termSelId);
            });
        }

        // Wire band change
        if (bandSel) {
            bandSel.addEventListener('change', function() {
                filterClasses(bandSelId, classSelId);
            });
        }
    }

    return { updateTerms: updateTerms, filterClasses: filterClasses, init: init };
})();
</script>
