{{-- PTA confirm dialog. Parent x-data needs: confirmModal, confirmAction, confirmTitle, confirmMsg, confirmBtnText, confirmBtnClass, confirmIcon, confirmFormMethod --}}
<div x-show="confirmModal" x-cloak class="pt-dlg" x-transition.opacity @keydown.escape.window="confirmModal = false">
    <div class="pt-dlg-bg" @click="confirmModal = false"></div>
    <div class="pt-dlg-box" style="max-width:420px" @click.stop role="dialog" aria-modal="true">
        <div class="pt-dlg-h">
            <div class="pt-dlg-i" :style="confirmIcon === 'warning' ? 'background:var(--ax-red-soft);color:var(--ax-red)' : (confirmIcon === 'info' ? 'background:var(--ax-blue-soft);color:var(--ax-blue)' : '')">
                <svg x-show="confirmIcon === 'warning'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                <svg x-show="confirmIcon === 'info'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                <svg x-show="confirmIcon !== 'warning' && confirmIcon !== 'info'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="pt-dlg-t" x-text="confirmTitle"></div>
                <div class="pt-dlg-s" x-html="confirmMsg"></div>
            </div>
        </div>
        <form :action="confirmAction" method="POST" class="pt-dlg-f" style="margin-top:18px" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <template x-if="confirmFormMethod === 'DELETE'"><input type="hidden" name="_method" value="DELETE"></template>
            <button type="button" class="ax-tb" @click="confirmModal = false">Cancel</button>
            <button type="submit" class="ax-tb ax-tb-primary" :disabled="busy"
                    :style="confirmIcon === 'warning' ? 'background:var(--ax-red);box-shadow:none' : ''"
                    x-text="busy ? 'Working…' : confirmBtnText"></button>
        </form>
    </div>
</div>
