<!-- ================================================================= -->
<!-- TAB 3: AGING HUTANG (STANDARD PIE CHART + TOGGLEABLE TABLE)       -->
<!-- ================================================================= -->
<section id="view-ap" class="hidden space-y-6">
  <!-- 3 Clean KPI Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="card p-5">
      <div class="text-xs font-medium text-slate-500">Total Hutang Terbuka (30 Nov 2026)</div>
      <div id="ap-kpi-total" class="num text-2xl font-bold text-slate-900 mt-2 tracking-tight">-</div>
      <div id="ap-kpi-total-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5 border-t-2 border-t-blue-900">
      <div class="flex items-center justify-between">
        <span class="text-xs font-medium text-slate-500">Belum Jatuh Tempo (Current)</span>
        <span id="ap-kpi-cur-pct" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-blue-50 text-blue-900">-</span>
      </div>
      <div id="ap-kpi-cur" class="num text-2xl font-bold text-blue-950 mt-2 tracking-tight">-</div>
      <div id="ap-kpi-cur-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
    <div class="card p-5 border-t-2 border-t-rose-600">
      <div class="flex items-center justify-between">
        <span class="text-xs font-medium text-slate-500">Lewat Jatuh Tempo (Overdue)</span>
        <span id="ap-kpi-od-pct" class="num text-[11px] font-semibold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700">-</span>
      </div>
      <div id="ap-kpi-od" class="num text-2xl font-bold text-rose-600 mt-2 tracking-tight">-</div>
      <div id="ap-kpi-od-sub" class="text-xs text-slate-400 mt-1.5">-</div>
    </div>
  </div>

  <!-- Spacious 2-Column Main Card: Standard Pie Chart + Clickable Bucket Cards -->
  <div class="card p-6 sm:p-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
      <div>
        <h2 class="text-base font-bold text-slate-900">Distribusi Umur Hutang Usaha (AP Aging)</h2>
        <p class="text-xs text-slate-400 mt-1">Klik potongan grafik pie atau kartu kategori di sebelah kanan untuk melihat Top Vendor &amp; daftar faktur</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button onclick="triggerExcelUpload()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-blue-200 bg-blue-50/70 hover:bg-blue-100 text-xs font-semibold text-blue-900 transition cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
          <span>Muat Semua Vendor (Excel)</span>
        </button>
        <button id="btn-reset-ap-excel" onclick="resetExcelAging()" class="hidden px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer">
          Reset
        </button>
        <button id="btn-toggle-ap-tbl" onclick="toggleTable('ap')" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-xs font-semibold text-slate-700 transition cursor-pointer">
          <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
          <span id="lbl-toggle-ap-tbl">Tampilkan Tabel</span>
        </button>
      </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
      <div class="lg:col-span-6 flex items-center justify-center">
        <div class="w-full max-w-md h-80 sm:h-96"><canvas id="chart-ap"></canvas></div>
      </div>
      <div id="ap-bucket-cards" class="lg:col-span-6 space-y-3"></div>
    </div>
  </div>

  <!-- Collapsible AP Vendor Table (Hidden by Default) -->
  <div id="ap-table-panel" class="hidden card overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h3 class="text-sm font-bold text-slate-900">Daftar Aging Hutang per Vendor (30 Nov 2026)</h3>
          <span id="ap-data-badge" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200">-</span>
        </div>
        <p class="text-xs text-slate-400 mt-0.5">Klik baris vendor untuk drill-down faktur &middot; Klik judul kolom untuk mengurutkan</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <select id="ap-bucket-filter" onchange="renderApTable()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 focus:outline-none focus:border-slate-400 cursor-pointer">
          <option value="all">Semua Kategori</option>
          <option value="cur">Belum Jatuh Tempo</option>
          <option value="d30">Lewat 1–30 Hari</option>
          <option value="d60">Lewat 31–60 Hari</option>
          <option value="d90">Lewat 61–90 Hari</option>
          <option value="d90p">Lewat &gt;90 Hari</option>
        </select>
        <input id="ap-search" type="text" oninput="renderApTable()" placeholder="Cari nama vendor..." class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-slate-400 w-full sm:w-52" />
        <button onclick="exportAgingCsv('ap')" class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer">
          Export CSV
        </button>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-xs text-right border-collapse">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold select-none">
            <th onclick="sortApTable('name')" class="py-3 px-4 text-left cursor-pointer hover:text-slate-900">Vendor &#8597;</th>
            <th onclick="sortApTable('cnt')" class="py-3 px-3 text-center cursor-pointer hover:text-slate-900">Faktur &#8597;</th>
            <th onclick="sortApTable('cur')" class="py-3 px-3 cursor-pointer hover:text-slate-900">Belum JT &#8597;</th>
            <th onclick="sortApTable('d30')" class="py-3 px-3 cursor-pointer hover:text-slate-900">1–30 Hr &#8597;</th>
            <th onclick="sortApTable('d60')" class="py-3 px-3 cursor-pointer hover:text-slate-900">31–60 Hr &#8597;</th>
            <th onclick="sortApTable('d90')" class="py-3 px-3 cursor-pointer hover:text-slate-900">61–90 Hr &#8597;</th>
            <th onclick="sortApTable('d90p')" class="py-3 px-3 cursor-pointer hover:text-slate-900">&gt;90 Hr &#8597;</th>
            <th onclick="sortApTable('total')" class="py-3 px-4 cursor-pointer hover:text-slate-900">Total Hutang &#8597;</th>
          </tr>
        </thead>
        <tbody id="ap-table-body" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</section>
