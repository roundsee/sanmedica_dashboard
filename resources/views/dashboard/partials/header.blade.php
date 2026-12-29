<!-- =================================================================== -->
<!-- SLEEK STICKY EXECUTIVE TOP BAR                                      -->
<!-- =================================================================== -->
<header class="sticky top-0 z-30 bg-white/90 backdrop-blur-md border-b border-slate-200/80">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <!-- Brand Identity -->
    <div class="flex items-center gap-3.5">
      <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-sm shrink-0 relative overflow-hidden">
        <svg class="w-5 h-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M12 5v14M5 12h14"/>
        </svg>
      </div>
      <div>
        <div class="flex items-center gap-2">
          <h1 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 leading-none">San Medical Centre</h1>
          <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold tracking-wider uppercase bg-slate-100 text-slate-600">SMC</span>
        </div>
        <p class="text-xs text-slate-500 mt-1">Financial Executive Dashboard</p>
      </div>
    </div>

    <!-- 4 Clean Pill Navigation Tabs -->
    <nav class="flex flex-wrap items-center gap-1 bg-slate-100/90 p-1 rounded-xl border border-slate-200/70" aria-label="Navigasi Dashboard">
      <button id="tab-btn-lr" onclick="switchTab('lr')" class="tab-pill active px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
        Laba Rugi
      </button>
      <button id="tab-btn-cf" onclick="switchTab('cf')" class="tab-pill px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
        Proyeksi Cashflow
      </button>
      <button id="tab-btn-ap" onclick="switchTab('ap')" class="tab-pill px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
        Aging Hutang
      </button>
      <button id="tab-btn-ar" onclick="switchTab('ar')" class="tab-pill px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
        Aging Piutang
      </button>
    </nav>
  </div>
</header>
