{{-- Session timeout warning - include in main layouts --}}
<div id="sessionWarning" style="display:none" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center">
        <div class="w-14 h-14 rounded-2xl bg-amber-100 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Session Expiring Soon</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Your session will expire in</p>
        <p class="text-3xl font-extrabold text-amber-500 mb-4" id="sessionCountdown">5:00</p>
        <div class="flex gap-3">
            <button onclick="window._extendSession()"
                    class="flex-1 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-xl text-sm transition-colors">
                Stay Signed In
            </button>
            <a href="javascript:window.location.reload()"
               class="flex-1 py-2.5 border border-gray-200 text-gray-600 font-medium rounded-xl text-sm hover:bg-gray-50 transition-colors">
               Sign Out
            </a>
        </div>
    </div>
</div>
<script>
(function() {
    const LIFETIME = {{ (int)(current_school()?->getSetting('session_timeout_minutes') ?? config('session.lifetime', 120)) }} * 60;
    const WARN     = 5 * 60;
    let last = Date.now(), shown = false, iv = null;
    ['click','keypress','scroll'].forEach(e => document.addEventListener(e, () => last = Date.now(), {passive:true}));
    window._extendSession = function() {
        fetch('/ping-session', {method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}})
            .finally(() => { last = Date.now(); document.getElementById('sessionWarning').style.display='none'; shown=false; clearInterval(iv); });
    };
    setInterval(() => {
        const rem = LIFETIME - (Date.now()-last)/1000;
        if (rem <= WARN && !shown) {
            shown = true;
            document.getElementById('sessionWarning').style.display = 'flex';
            let s = Math.floor(rem);
            const el = document.getElementById('sessionCountdown');
            iv = setInterval(() => { s--; if(s<=0){clearInterval(iv);window.location.reload();return;} el.textContent=Math.floor(s/60)+':'+String(s%60).padStart(2,'0'); }, 1000);
        }
        if (rem <= 0 && shown) window.location.reload();
    }, 15000);
})();
</script>
