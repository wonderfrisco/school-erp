@once
{{-- Live check for phone fields marked data-phone. Mirrors App\Support\PhoneNumber::entryError();
     the server check is the one that counts. Optional data-phone-other="…" adds advice for a second number. --}}
<script>
(() => {
    const isGh = c => /^0\d{9}$/.test(c) || /^233\d{9}$/.test(c) || /^\+233\d{9}$/.test(c);
    const local = c => '0' + c.replace(/^\+?233|^0/, '');
    const blank = v => ['', 'n/a', 'na', 'nil', 'none', 'null', '-', '--', '0', 'no'].includes(v.toLowerCase());

    function read(v) {
        v = v.trim().replace(/(?<=\d)[oO]|[oO](?=\d)/g, '0');
        const one = v.replace(/[^\d+]/g, '');
        if (isGh(one)) return { found: [local(one)] };
        const digits = v.replace(/\D/g, '');
        if (digits.length === 9 && /^[25]/.test(digits) && /^[\d\s.\-()]+$/.test(v)) return { found: ['0' + digits], fixed: true };
        const found = []; let buf = '';
        for (const t of v.split(/[^\d+]+/).filter(Boolean)) {
            buf += t;
            if (isGh(buf)) { found.push(local(buf)); buf = ''; }
            else if (buf.replace('+', '').length >= 12) { if (isGh(t)) { found.push(local(t)); buf = ''; } else buf = t; }
        }
        return { found: [...new Set(found)], digits, compact: v.replace(/[^\d+]/g, '') };
    }

    function message(input) {
        const v = input.value;
        if (blank(v.trim())) return null;
        const r = read(v);
        if (r.found.length > 1) return ['err', 'One number only. ' + (input.dataset.phoneOther || 'Put any other number in its own field.')];
        if (r.found.length === 1) return r.fixed || r.found[0] !== v.trim() ? ['ok', 'Will be saved as ' + r.found[0]] : null;
        if (/^(\+|00)/.test(v.trim()) && !/^(\+|00)233/.test(r.compact) && r.digits.length >= 8 && r.digits.length <= 15)
            return ['warn', 'Number abroad: kept for calls and WhatsApp, but SMS can’t reach it.'];
        const d = r.digits;
        if (d.length < 5) return ['err', 'That isn’t a phone number.'];
        if (d.length === 9 && d[0] === '0') return ['err', 'A digit is missing.'];
        if (d.length < 9) return ['err', 'Too short to be a phone number.'];
        if (d.length === 11 && d[0] === '0') return ['err', 'One digit too many.'];
        return ['err', 'Not a valid Ghana mobile number.'];
    }

    const colours = { err: '#dc2626', warn: '#b45309', ok: '#047857' };
    function show(input) {
        let hint = input.parentElement.querySelector(':scope > .phone-hint');
        const m = message(input);
        if (!m) { hint?.remove(); input.setCustomValidity(''); return; }
        if (!hint) {
            hint = document.createElement('p');
            hint.className = 'phone-hint';
            hint.style.cssText = 'font-size:12px;margin-top:4px;flex-basis:100%;white-space:normal;';
            input.insertAdjacentElement('afterend', hint);
        }
        hint.style.color = colours[m[0]];
        hint.textContent = m[1];
        input.setCustomValidity(m[0] === 'err' && input.dataset.phoneStrict !== undefined ? m[1] : '');
    }

    document.addEventListener('input', e => e.target.matches?.('input[data-phone]') && show(e.target));
    document.addEventListener('focusout', e => e.target.matches?.('input[data-phone]') && show(e.target));
})();
</script>
@endonce
