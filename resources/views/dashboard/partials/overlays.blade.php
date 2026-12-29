<!-- Hidden Excel File Input & Non-Blocking Toast Notification -->
<input id="excel-file-input" type="file" accept=".xlsx,.xls" class="hidden" onchange="handleExcelUpload(event)" />
<div id="toast-box" class="hidden fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-xl shadow-lg border text-xs font-medium transition-all"></div>

<!-- SUBTLE EXECUTIVE FOOTER -->
<footer class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 border-t border-slate-200/70 text-xs text-slate-400 flex flex-col sm:flex-row justify-between gap-2">
  <span>&copy; 2026 San Medical Centre &middot; Executive Financial Suite</span>
  <span>Data terrekonsiliasi periode September – November 2026</span>
</footer>

<!-- =================================================================== -->
<!-- UNIVERSAL SLIDE-OVER DETAIL DRAWER (max-w-2xl)                      -->
<!-- =================================================================== -->
<div id="drawer-backdrop" onclick="closeDrawer()" class="hidden fixed inset-0 z-40 bg-slate-900/35 backdrop-blur-xs transition-opacity"></div>
<aside id="detail-drawer" class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl bg-white shadow-2xl transform translate-x-full transition-transform duration-300 ease-out flex flex-col">
  <div class="px-6 py-5 border-b border-slate-200 flex items-start justify-between gap-4 bg-white">
    <div>
      <div id="drawer-kicker" class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rincian</div>
      <h3 id="drawer-title" class="text-lg font-bold text-slate-900 mt-0.5 leading-snug">-</h3>
      <p id="drawer-subtitle" class="text-xs text-slate-500 mt-1">-</p>
    </div>
    <button onclick="closeDrawer()" class="p-2 rounded-xl text-slate-400 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" aria-label="Tutup Panel">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
  </div>
  <div id="drawer-body" class="p-6 overflow-y-auto flex-1 space-y-5 bg-slate-50/70"></div>
  <div class="px-6 py-3.5 border-t border-slate-200 bg-white flex items-center justify-between text-xs text-slate-400">
    <span>Tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">ESC</kbd> untuk menutup</span>
    <button onclick="closeDrawer()" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800 transition cursor-pointer">Tutup</button>
  </div>
</aside>
