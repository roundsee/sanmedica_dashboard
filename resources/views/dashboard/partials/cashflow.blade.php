<!-- ================================================================= -->
<!-- TAB 2: PROYEKSI CASHFLOW (LINE CHART: PENERIMAAN vs PENGELUARAN)  -->
<!-- ================================================================= -->
<section id="view-cf" class="hidden space-y-6">
  <!-- 4 Clean KPI Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="card p-5">
      <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
        <span>Rata-Rata Penerimaan / Bln</span>
      </div>
      <div id="cf-kpi-in" class="num text-xl sm:text-2xl font-bold text-emerald-700 mt-2 tracking-tight">-</div>
      <div id="cf-kpi-in-sub" class="num text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5">
      <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
        <span class="w-2 h-2 rounded-full bg-rose-600"></span>
        <span>Rata-Rata Pengeluaran / Bln</span>
      </div>
      <div id="cf-kpi-out" class="num text-xl sm:text-2xl font-bold text-rose-600 mt-2 tracking-tight">-</div>
      <div id="cf-kpi-out-sub" class="num text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5">
      <div class="text-xs font-medium text-slate-500">Estimasi Saldo Akhir (<span id="cf-end-label">Mei 2027</span>)</div>
      <div id="cf-kpi-end" class="num text-xl sm:text-2xl font-bold text-slate-900 mt-2 tracking-tight">-</div>
      <div id="cf-kpi-end-sub" class="num text-xs text-slate-400 mt-1.5">Saldo 30 Nov 2026: -</div>
    </div>
    <div class="card p-5">
      <div class="text-xs font-medium text-slate-500">Ketahanan Kas (Runway)</div>
      <div id="cf-kpi-runway" class="num text-xl sm:text-2xl font-bold mt-2 tracking-tight">-</div>
      <div id="cf-kpi-runway-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
  </div>

  <!-- Compact Refined Simulator Card -->
  <div class="card p-5 sm:p-6 space-y-5">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <h2 class="text-sm font-bold text-slate-900">Simulasi Asumsi Proyeksi</h2>
        <p class="text-xs text-slate-400 mt-0.5">Berbasis rata-rata aktual Sep–Nov 2026 &middot; Biaya variabel PBF &amp; COGS ikut bergerak proporsional</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <!-- Mode Angsuran KI -->
        <div class="inline-flex bg-slate-100 p-1 rounded-xl border border-slate-200/80 text-xs">
          <button id="cf-ki-flat" onclick="setCfKiMode('flat')" class="seg-btn active px-3 py-1.5 rounded-lg font-semibold text-slate-600 cursor-pointer">Okt–Des Sama (Rp 793,8 jt)</button>
          <button id="cf-ki-exact" onclick="setCfKiMode('exact')" class="seg-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 cursor-pointer">Jadwal Exact BCA</button>
        </div>
        <!-- Horizon -->
        <div class="inline-flex bg-slate-100 p-1 rounded-xl border border-slate-200/80 text-xs">
          <button id="cf-hor-6" onclick="setCfHorizon(6)" class="seg-btn active px-3 py-1.5 rounded-lg font-semibold text-slate-600 cursor-pointer">6 Bln</button>
          <button id="cf-hor-12" onclick="setCfHorizon(12)" class="seg-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 cursor-pointer">12 Bln</button>
        </div>
        <!-- Reset -->
        <button onclick="resetCfSliders()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer">
          Reset
        </button>
      </div>
    </div>

    <!-- 3 Clean Sliders -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <div class="flex items-center justify-between text-xs font-semibold">
          <label for="sl-vol" class="text-slate-700">Volume &amp; Penerimaan Operasi</label>
          <span id="lbl-vol" class="num px-2 py-0.5 rounded-md bg-slate-100 text-slate-900">0%</span>
        </div>
        <input id="sl-vol" type="range" min="-20" max="40" step="1" value="0" class="w-full mt-2.5 cursor-pointer" oninput="renderCashflow()" />
        <div class="flex justify-between text-[11px] text-slate-400 mt-1">
          <span>-20%</span>
          <span>Impas: +6,2%</span>
          <span>+40%</span>
        </div>
      </div>
      <div>
        <div class="flex items-center justify-between text-xs font-semibold">
          <label for="sl-discr" class="text-slate-700">CAPEX &amp; Transfer PT SSM</label>
          <span id="lbl-discr" class="num px-2 py-0.5 rounded-md bg-slate-100 text-slate-900">0%</span>
        </div>
        <input id="sl-discr" type="range" min="-100" max="50" step="1" value="0" class="w-full mt-2.5 cursor-pointer" oninput="renderCashflow()" />
        <div class="flex justify-between text-[11px] text-slate-400 mt-1">
          <span>-100%</span>
          <span>Impas: -19,5%</span>
          <span>+50%</span>
        </div>
      </div>
      <div>
        <div class="flex items-center justify-between text-xs font-semibold">
          <label for="sl-bpjs" class="text-slate-700">Cair Piutang BPJS Nov (Jan 2027)</label>
          <span id="lbl-bpjs" class="num px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700">0%</span>
        </div>
        <input id="sl-bpjs" type="range" min="0" max="100" step="10" value="0" class="w-full mt-2.5 cursor-pointer" oninput="renderCashflow()" />
        <div class="flex justify-between text-[11px] text-slate-400 mt-1">
          <span>0%</span>
          <span id="sl-bpjs-total">Total Klaim: -</span>
          <span>100%</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Primary Visual: Sleek Line Chart (Total Penerimaan vs Total Pengeluaran) -->
  <div class="card p-6 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h2 class="text-base font-bold text-slate-900">Tren &amp; Proyeksi Arus Kas: Total Penerimaan vs Total Pengeluaran</h2>
        <p class="text-xs text-slate-400 mt-1">Aktual Sep–Nov 2026 dilanjutkan Proyeksi Des 2026 s.d. akhir horizon &middot; Klik titik bulan mana saja untuk drill-down rincian arus kas &amp; saldo 5 bank</p>
      </div>
      <button id="btn-toggle-cf-tbl" onclick="toggleTable('cf')" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-xs font-semibold text-slate-700 transition cursor-pointer shrink-0 w-fit">
        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        <span id="lbl-toggle-cf-tbl">Tampilkan Tabel</span>
      </button>
    </div>
    <div class="h-80 sm:h-96"><canvas id="chart-cf"></canvas></div>

    <!-- Subtle Clickable Month Pills Footer -->
    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2">
      <span class="text-[11px] font-semibold text-slate-400 mr-1">Drill-down bulan:</span>
      <div id="cf-month-pills" class="flex flex-wrap gap-1.5"></div>
    </div>
  </div>

  <!-- Collapsible Cashflow Table (Hidden by Default) -->
  <div id="cf-table-panel" class="hidden card overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-bold text-slate-900">Tabel Proyeksi Arus Kas Bulanan</h3>
        <p class="text-xs text-slate-400 mt-0.5">Klik baris bulan mana saja untuk melihat rincian 10 komponen arus kas &amp; 5 rekening bank</p>
      </div>
      <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600">Aktual &amp; Proyeksi</span>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-xs text-right border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold">
            <th class="py-3 px-4 text-left">Bulan</th>
            <th class="py-3 px-3">Total Penerimaan</th>
            <th class="py-3 px-3">Operasional</th>
            <th class="py-3 px-3">Bunga KI</th>
            <th class="py-3 px-3">Pokok KI</th>
            <th class="py-3 px-3">CAPEX &amp; PT SSM</th>
            <th class="py-3 px-3">Total Pengeluaran</th>
            <th class="py-3 px-3">Arus Kas Bersih</th>
            <th class="py-3 px-4">Saldo Kas Akhir</th>
          </tr>
        </thead>
        <tbody id="cf-table-body" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</section>
