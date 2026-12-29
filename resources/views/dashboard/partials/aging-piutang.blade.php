<!-- ================================================================= -->
<!-- TAB 4: AGING PIUTANG (STANDARD PIE CHART + TOGGLEABLE TABLE)      -->
<!-- ================================================================= -->
<section id="view-ar" class="hidden space-y-6">
  <!-- Top Control Strip with BPJS Toggle -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
      <h2 class="text-base font-bold text-slate-900">Distribusi Umur Piutang Usaha (AR Aging)</h2>
      <p class="text-xs text-slate-400 mt-0.5">Posisi per 30 November 2026 &middot; Umur dihitung sejak tanggal terbit invoice</p>
    </div>
    <label class="inline-flex items-center gap-3 px-4 py-2.5 rounded-xl bg-white border border-slate-200 shadow-2xs cursor-pointer select-none w-fit">
      <input id="ar-bpjs-toggle" type="checkbox" checked onchange="renderAr()" class="w-4 h-4 rounded accent-emerald-600 cursor-pointer" />
      <span class="text-xs font-semibold text-slate-700">Sertakan Klaim BPJS Kesehatan Nov 2026 <span id="ar-bpjs-amount" class="text-emerald-700">(+Rp 4,20 M)</span></span>
    </label>
  </div>

  <!-- 3 Clean KPI Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="card p-5">
      <div class="text-xs font-medium text-slate-500">Total Piutang Terbuka (30 Nov 2026)</div>
      <div id="ar-kpi-total" class="num text-2xl font-bold text-slate-900 mt-2 tracking-tight">-</div>
      <div id="ar-kpi-total-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5 border-t-2 border-t-emerald-600">
      <div class="flex items-center justify-between">
        <span class="text-xs font-medium text-slate-500">Lancar (0–30 Hari)</span>
        <span id="ar-kpi-cur-pct" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">-</span>
      </div>
      <div id="ar-kpi-cur" class="num text-2xl font-bold text-emerald-700 mt-2 tracking-tight">-</div>
      <div id="ar-kpi-cur-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5 border-t-2 border-t-rose-600">
      <div class="flex items-center justify-between">
        <span class="text-xs font-medium text-slate-500">Piutang &gt;30 Hari (31–90 Hari)</span>
        <span id="ar-kpi-od-pct" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700">-</span>
      </div>
      <div id="ar-kpi-od" class="num text-2xl font-bold text-rose-600 mt-2 tracking-tight">-</div>
      <div id="ar-kpi-od-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
  </div>

  <!-- Spacious 2-Column Main Card: Standard Pie Chart + Clickable Bucket Cards -->
  <div class="card p-6 sm:p-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
      <div>
        <h3 class="text-sm font-bold text-slate-900">Komposisi Piutang per Kategori Umur</h3>
        <p class="text-xs text-slate-400 mt-1">Klik potongan grafik pie atau kartu kategori di sebelah kanan untuk melihat Top Penjamin &amp; daftar invoice</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button onclick="triggerExcelUpload()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 text-xs font-semibold text-emerald-900 transition cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
          <span>Muat Semua Customer (Excel)</span>
        </button>
        <button id="btn-reset-ar-excel" onclick="resetExcelAging()" class="hidden px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer">
          Reset
        </button>
        <button id="btn-toggle-ar-tbl" onclick="toggleTable('ar')" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-xs font-semibold text-slate-700 transition cursor-pointer">
          <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
          <span id="lbl-toggle-ar-tbl">Tampilkan Tabel</span>
        </button>
      </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
      <div class="lg:col-span-6 flex items-center justify-center">
        <div class="w-full max-w-md h-80 sm:h-96"><canvas id="chart-ar"></canvas></div>
      </div>
      <div id="ar-bucket-cards" class="lg:col-span-6 space-y-3"></div>
    </div>
  </div>

  <!-- Collapsible AR Customer Table (Hidden by Default) -->
  <div id="ar-table-panel" class="hidden card overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h3 class="text-sm font-bold text-slate-900">Daftar Aging Piutang per Penjamin / Asuransi (30 Nov 2026)</h3>
          <span id="ar-data-badge" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">-</span>
        </div>
        <p class="text-xs text-slate-400 mt-0.5">Klik baris penjamin untuk drill-down invoice &middot; Klik judul kolom untuk mengurutkan</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <select id="ar-bucket-filter" onchange="renderArTable()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 focus:outline-none focus:border-slate-400 cursor-pointer">
          <option value="all">Semua Kategori</option>
          <option value="d30">0–30 Hari</option>
          <option value="d60">31–60 Hari</option>
          <option value="d90">61–90 Hari</option>
        </select>
        <input id="ar-search" type="text" oninput="renderArTable()" placeholder="Cari nama penjamin / asuransi..." class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-slate-400 w-full sm:w-56" />
        <button onclick="exportAgingCsv('ar')" class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer">
          Export CSV
        </button>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-xs text-right border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold select-none">
            <th onclick="sortArTable('name')" class="py-3 px-4 text-left cursor-pointer hover:text-slate-900">Penjamin / Asuransi &#8597;</th>
            <th onclick="sortArTable('cnt')" class="py-3 px-3 text-center cursor-pointer hover:text-slate-900">Inv &#8597;</th>
            <th onclick="sortArTable('d30')" class="py-3 px-3 cursor-pointer hover:text-slate-900">0–30 Hari &#8597;</th>
            <th onclick="sortArTable('d60')" class="py-3 px-3 cursor-pointer hover:text-slate-900">31–60 Hari &#8597;</th>
            <th onclick="sortArTable('d90')" class="py-3 px-3 cursor-pointer hover:text-slate-900">61–90 Hari &#8597;</th>
            <th onclick="sortArTable('total')" class="py-3 px-4 cursor-pointer hover:text-slate-900">Total Piutang &#8597;</th>
          </tr>
        </thead>
        <tbody id="ar-table-body" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</section>
