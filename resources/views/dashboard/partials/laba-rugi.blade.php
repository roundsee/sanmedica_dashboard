<!-- ================================================================= -->
<!-- TAB 1: LABA RUGI (DEFAULT INITIAL VIEW)                           -->
<!-- ================================================================= -->
<section id="view-lr" class="space-y-6">
  <!-- Top Control Strip -->
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
    <div class="inline-flex flex-wrap items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200/80 w-fit">
      <button id="lr-p-total" onclick="setLrPeriod('total')" class="seg-btn active px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 cursor-pointer">Total 3 Bln</button>
      <button id="lr-p-sep" onclick="setLrPeriod('sep')" class="seg-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 cursor-pointer">Sep 2026</button>
      <button id="lr-p-okt" onclick="setLrPeriod('okt')" class="seg-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 cursor-pointer">Okt 2026</button>
      <button id="lr-p-nov" onclick="setLrPeriod('nov')" class="seg-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 cursor-pointer">Nov 2026</button>
    </div>
    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200 text-[11px] font-medium text-slate-500 w-fit">
      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
      <span>Persediaan = Biaya Langsung &middot; Penyusutan Rp 95,99 jt/thn &middot; Bunga KI 7,50% p.a.</span>
    </div>
  </div>

  <!-- 4 Minimalist KPI Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="card p-5">
      <div class="text-xs font-medium text-slate-500">Total Pendapatan</div>
      <div id="lr-kpi-rev" class="num text-xl sm:text-2xl font-bold text-slate-900 mt-2 tracking-tight">-</div>
      <div id="lr-kpi-rev-sub" class="num text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5">
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-slate-500">Laba Kotor (Gross Profit)</span>
        <span id="lr-kpi-gp-mgn" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">-</span>
      </div>
      <div id="lr-kpi-gp" class="num text-xl sm:text-2xl font-bold text-slate-900 mt-2 tracking-tight">-</div>
      <div class="text-xs text-slate-400 mt-1.5">Setelah Farmasi &amp; COGS Medis</div>
    </div>
    <div class="card p-5">
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-slate-500">Laba Operasi (EBIT)</span>
        <span id="lr-kpi-ebit-mgn" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-blue-50 text-blue-800">-</span>
      </div>
      <div id="lr-kpi-ebit" class="num text-xl sm:text-2xl font-bold text-slate-900 mt-2 tracking-tight">-</div>
      <div class="text-xs text-slate-400 mt-1.5">Setelah OPEX &amp; Penyusutan</div>
    </div>
    <div class="card p-5 border-t-2 border-t-emerald-600">
      <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-medium text-slate-500">Laba Sebelum Pajak (EBT)</span>
        <span id="lr-kpi-ebt-mgn" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">-</span>
      </div>
      <div id="lr-kpi-ebt" class="num text-xl sm:text-2xl font-bold text-emerald-700 mt-2 tracking-tight">-</div>
      <div class="text-xs text-slate-400 mt-1.5">Setelah Beban Bunga KI BCA</div>
    </div>
  </div>

  <!-- Main 2-Column Executive Layout -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left (5 cols): Executive Bar Chart -->
    <div class="card p-6 lg:col-span-5">
      <div class="mb-5">
        <h2 class="text-sm font-bold text-slate-900">Performa Profitabilitas Bulanan</h2>
        <p class="text-xs text-slate-400 mt-0.5">Klik batang bulan untuk rincian Laba Rugi &amp; rekonsiliasi kas</p>
      </div>
      <div class="h-80"><canvas id="chart-lr"></canvas></div>
    </div>

    <!-- Right (7 cols): Sleek Ledger-Style Ringkasan Laporan Laba Rugi -->
    <div class="card overflow-hidden lg:col-span-7">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Ringkasan Laporan Laba Rugi</h2>
          <p class="text-xs text-slate-400 mt-0.5">Klik baris akun untuk melihat transaksi riil &amp; rincian sub-pos</p>
        </div>
        <span id="lr-ledger-badge" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600">Total 3 Bln</span>
      </div>
      <div id="lr-ledger-list" class="divide-y divide-slate-100"></div>
    </div>
  </div>
</section>
