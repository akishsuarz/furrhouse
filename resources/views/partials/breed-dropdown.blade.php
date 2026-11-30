<script>
(function () {
    var DOG_BREEDS = [
        'Aspin (Asong Pinoy)', 'Akita', 'Beagle', 'Border Collie', 'Boxer', 'Bulldog', 'Chihuahua', 'Chow Chow',
        'Cocker Spaniel', 'Corgi', 'Dachshund', 'Dalmatian', 'Doberman', 'French Bulldog', 'German Shepherd',
        'Golden Retriever', 'Great Dane', 'Jack Russell Terrier', 'Labrador Retriever', 'Maltese', 'Pomeranian',
        'Poodle', 'Pug', 'Rottweiler', 'Samoyed', 'Shiba Inu', 'Shih Tzu', 'Siberian Husky', 'Yorkshire Terrier',
        'Mixed breed'
    ];
    var CAT_BREEDS = [
        'Puspin (Pusang Pinoy)', 'Abyssinian', 'American Shorthair', 'Bengal', 'Birman', 'British Shorthair', 'Burmese',
        'Exotic Shorthair', 'Maine Coon', 'Munchkin', 'Norwegian Forest Cat', 'Persian', 'Ragdoll', 'Russian Blue',
        'Scottish Fold', 'Siamese', 'Sphynx', 'Mixed breed'
    ];
    var OTHER = '__other__';
    var registry = [];

    function esc(s) {
        return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    // Is this form control the "species" of a pet? By name or id, or a list that offers Dog and Cat.
    function isSpecies(el) {
        var key = ((el.name || '') + ' ' + (el.id || '') + ' ' + (el.className || '')).toLowerCase();
        // The "Please specify" box (species_other) is NOT the species choice; it only appears when "Other" is picked.
        if (key.indexOf('other') !== -1) { return false; }
        if (key.indexOf('species') !== -1) { return true; }
        if (el.tagName === 'SELECT') {
            var text = Array.prototype.map.call(el.options, function (o) { return (o.text + ' ' + o.value).toLowerCase(); }).join('|');
            return text.indexOf('dog') !== -1 && text.indexOf('cat') !== -1;
        }
        if (el.type === 'radio') {
            var v = (el.value || '').toLowerCase();
            return v === 'dog' || v === 'cat';
        }
        return false;
    }

    function speciesIn(scope) {
        return Array.prototype.filter.call(scope.querySelectorAll('select, input[type="radio"], input[type="hidden"], input[type="text"]'), function (el) {
            return el.dataset.breedReady ? false : isSpecies(el);
        });
    }

    // The species control that belongs to this breed box: the nearest one before it in the page.
    function speciesControls(input) {
        var el = input.parentElement, all = [];
        while (el && el !== document.documentElement) {
            all = speciesIn(el);
            if (all.length) { break; }
            el = el.parentElement;
        }
        var before = all.filter(function (c) { return c.compareDocumentPosition(input) & Node.DOCUMENT_POSITION_FOLLOWING; });
        if (!before.length) { return all; }
        var last = before[before.length - 1];
        if (last.type === 'radio') {
            return before.filter(function (c) { return c.name === last.name; });
        }
        return [last];
    }

    function speciesValue(controls) {
        for (var i = 0; i < controls.length; i++) {
            var c = controls[i];
            if (c.type === 'radio' || c.type === 'checkbox') { if (c.checked) { return c.value; } }
            else if (c.tagName === 'SELECT') { var o = c.options[c.selectedIndex]; if (o && (o.value || o.text)) { return (o.value || '') + ' ' + (o.text || ''); } }
            else if (c.value) { return c.value; }
        }
        return '';
    }

    function enhance(input) {
        if (input.dataset.breedReady || input.type === 'hidden' || input.disabled) { return; }
        input.dataset.breedReady = '1';

        var required = input.required;
        var select = document.createElement('select');
        select.className = input.className;
        select.style.cssText = input.style.cssText;
        select.setAttribute('aria-label', 'Breed');
        input.parentNode.insertBefore(select, input);

        function applySelection() {
            if (select.value === OTHER) {
                input.style.display = '';
                input.required = required;
                input.placeholder = 'Type the breed';
                if (document.activeElement === select) { input.focus(); }
            } else {
                input.value = select.value;
                input.style.display = 'none';
                input.required = false;
            }
            select.required = required;
        }

        function rebuild() {
            var species = speciesValue(speciesControls(input)).toLowerCase();
            var list = species.indexOf('dog') !== -1 ? DOG_BREEDS : (species.indexOf('cat') !== -1 ? CAT_BREEDS : null);

            if (!list) {
                select.style.display = 'none';
                select.required = false;
                input.style.display = '';
                input.required = required;
                return;
            }

            var current = input.value.trim();
            select.innerHTML = '<option value="">— Select breed —</option>'
                + list.map(function (b) { return '<option value="' + esc(b) + '">' + esc(b) + '</option>'; }).join('')
                + '<option value="' + OTHER + '">Other (type it)</option>';
            select.style.display = '';

            if (current && list.indexOf(current) !== -1) { select.value = current; }
            else if (current) { select.value = OTHER; }
            else { select.value = ''; }

            applySelection();
        }

        select.addEventListener('change', applySelection);
        registry.push({
            controls: function () { return speciesControls(input); },
            reset: function () { input.value = ''; },
            rebuild: rebuild
        });
        rebuild();
    }

    function scan() {
        var boxes = document.querySelectorAll('input[name*="breed"], input[id*="breed"]');
        for (var i = 0; i < boxes.length; i++) { enhance(boxes[i]); }
    }

    // The species changed: the breed list changes too.
    function onSpeciesChange(e) {
        var target = e.target;
        if (!target || !isSpecies(target)) { return; }
        registry.forEach(function (r) {
            if (r.controls().indexOf(target) !== -1) { r.reset(); r.rebuild(); }
        });
    }
    document.addEventListener('change', onSpeciesChange);
    document.addEventListener('input', onSpeciesChange);

    // Pets added later (the "add another pet" button) are picked up too.
    new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
    scan();
    window.addEventListener('load', scan);
})();
</script>