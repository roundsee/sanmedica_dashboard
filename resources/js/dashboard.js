import Chart from 'chart.js/auto';

// ============================================================================
// 1. DATA & APPLICATION STATE
// ============================================================================
const DATA = window.DASHBOARD_DATA;
const CONFIG = window.DASHBOARD_CONFIG;
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

const STATE = {
  tab: 'lr',
  lrPeriod: 'total', // 'total' | 'sep' | 'okt' | 'nov'
  cfKiMode: 'flat',  // 'flat' | 'exact'
  cfHorizon: 6,      // 6 | 12
  cfTimeline: [],    // populated by renderCashflow()
  activeArSlices: [],
  tablesOpen: { cf: false, ap: false, ar: false },
  apSort: { key: 'total', dir: 'desc' },
  arSort: { key: 'total', dir: 'desc' },
  excelLoaded: !!DATA.excel_loaded,
  excelFileName: DATA.excel_file_name || ''
};
const CHARTS = {};
let toastTimer = null;

function showToast(msg, tone = 'success') {
  const box = document.getElementById('toast-box');
  const styles = {
    success: 'bg-slate-900 text-white border-slate-700',
    info: 'bg-blue-900 text-white border-blue-700',
    error: 'bg-rose-700 text-white border-rose-600'
  };
  box.className = 'fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-xl shadow-lg border text-xs font-medium ' + (styles[tone] || styles.success);
  box.textContent = msg;
  box.classList.remove('hidden');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => box.classList.add('hidden'), 5000);
}

function fmtRp(v) {
  if (v === null || v === undefined || isNaN(v)) return '-';
  return (v < 0 ? '-Rp ' : 'Rp ') + Math.round(Math.abs(v)).toLocaleString('id-ID');
}

function fmtM(v) {
  if (v === null || v === undefined || isNaN(v)) return '-';
  return (v < 0 ? '-Rp ' : 'Rp ') + (Math.abs(v) / 1e9).toFixed(2).replace('.', ',') + ' M';
}

function fmtPct(v) {
  return v.toFixed(1).replace('.', ',') + '%';
}

function updateStaticLabels() {
  const bpjsText = fmtM(DATA.bpjs_nov_receivable);
  const slBpjsTotal = document.getElementById('sl-bpjs-total');
  if (slBpjsTotal) slBpjsTotal.textContent = 'Total Klaim: ' + bpjsText;

  const endSub = document.getElementById('cf-kpi-end-sub');
  if (endSub) endSub.textContent = 'Saldo 30 Nov 2026: ' + fmtRp(DATA.closing_nov30);

  const arBpjsAmount = document.getElementById('ar-bpjs-amount');
  if (arBpjsAmount) arBpjsAmount.textContent = '(+' + bpjsText + ')';
}

function applyPayload(payload) {
  Object.keys(DATA).forEach(key => { delete DATA[key]; });
  Object.assign(DATA, payload);
  STATE.excelLoaded = !!DATA.excel_loaded;
  STATE.excelFileName = DATA.excel_file_name || '';
}

// ============================================================================
// 2. NAVIGATION & SLIDE-OVER DRAWER
// ============================================================================
function switchTab(id) {
  STATE.tab = id;
  ['lr', 'cf', 'ap', 'ar'].forEach(t => {
    document.getElementById('view-' + t).classList.toggle('hidden', t !== id);
    document.getElementById('tab-btn-' + t).classList.toggle('active', t === id);
  });
  if (id === 'lr') renderLabaRugi();
  if (id === 'cf') renderCashflow();
  if (id === 'ap') renderAp();
  if (id === 'ar') renderAr();
}

function toggleTable(tab) {
  STATE.tablesOpen[tab] = !STATE.tablesOpen[tab];
  const isOpen = STATE.tablesOpen[tab];
  document.getElementById(tab + '-table-panel').classList.toggle('hidden', !isOpen);
  document.getElementById('lbl-toggle-' + tab + '-tbl').textContent = isOpen ? 'Sembunyikan Tabel' : 'Tampilkan Tabel';
}

function openDrawer(kicker, title, subtitle, html) {
  document.getElementById('drawer-kicker').textContent = kicker;
  document.getElementById('drawer-title').textContent = title;
  document.getElementById('drawer-subtitle').textContent = subtitle;
  document.getElementById('drawer-body').innerHTML = html;
  document.getElementById('drawer-backdrop').classList.remove('hidden');
  document.getElementById('detail-drawer').classList.remove('translate-x-full');
}

function closeDrawer() {
  document.getElementById('detail-drawer').classList.add('translate-x-full');
  document.getElementById('drawer-backdrop').classList.add('hidden');
}

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeDrawer();
});

// ============================================================================
// 3. TAB 1: LABA RUGI
// ============================================================================
function setLrPeriod(p) {
  STATE.lrPeriod = p;
  ['total', 'sep', 'okt', 'nov'].forEach(k => {
    document.getElementById('lr-p-' + k).classList.toggle('active', k === p);
  });
  renderLabaRugi();
}

function getLrAgg(p) {
  const h = DATA.historical_monthly;
  if (p === 'total') {
    const sum = (f) => h.reduce((s, x) => s + x[f], 0);
    return {
      label: 'Total 3 Bln (Sep–Nov 2026)',
      revenue: sum('revenue'), rev_ri: sum('rev_ri'), rev_rj: sum('rev_rj'), rev_nonmed: sum('rev_nonmed'),
      farmasi_exp: sum('farmasi_exp'), cogs_non_pbf: sum('cogs_non_pbf'),
      gross_profit: sum('gross_profit'), opex: sum('opex'),
      depreciation: sum('depreciation'), ebit: sum('ebit'),
      ki_bunga: sum('ki_bunga'), ebt: sum('ebt')
    };
  }
  const m = h.find(x => x.key === p);
  return { ...m, label: m.month };
}

function renderLabaRugi() {
  const agg = getLrAgg(STATE.lrPeriod);
  const rev = agg.revenue;

  // Update 4 KPI Cards
  document.getElementById('lr-kpi-rev').textContent = fmtRp(rev);
  document.getElementById('lr-kpi-rev-sub').textContent = STATE.lrPeriod === 'total'
    ? 'Rata-rata: ' + fmtRp(rev / 3) + ' / bln'
    : 'Periode ' + agg.label;

  document.getElementById('lr-kpi-gp').textContent = fmtRp(agg.gross_profit);
  document.getElementById('lr-kpi-gp-mgn').textContent = fmtPct(agg.gross_profit / rev * 100);

  document.getElementById('lr-kpi-ebit').textContent = fmtRp(agg.ebit);
  document.getElementById('lr-kpi-ebit-mgn').textContent = fmtPct(agg.ebit / rev * 100);

  document.getElementById('lr-kpi-ebt').textContent = fmtRp(agg.ebt);
  document.getElementById('lr-kpi-ebt-mgn').textContent = fmtPct(agg.ebt / rev * 100);

  document.getElementById('lr-ledger-badge').textContent = agg.label;

  // Left: Executive Bar Chart (4 Metrics across Sep, Okt, Nov)
  const h = DATA.historical_monthly;
  if (CHARTS.lr) CHARTS.lr.destroy();
  CHARTS.lr = new Chart(document.getElementById('chart-lr'), {
    type: 'bar',
    data: {
      labels: h.map(x => x.month),
      datasets: [
        { label: 'Pendapatan', data: h.map(x => x.revenue), backgroundColor: '#0F172A', borderRadius: 5 },
        { label: 'Laba Kotor', data: h.map(x => x.gross_profit), backgroundColor: '#1E3A8A', borderRadius: 5 },
        { label: 'EBIT', data: h.map(x => x.ebit), backgroundColor: '#0EA5E9', borderRadius: 5 },
        { label: 'EBT', data: h.map(x => x.ebt), backgroundColor: '#059669', borderRadius: 5 }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      onClick: (evt, elems) => {
        if (elems.length > 0) openLrMonthDrawer(elems[0].index);
      },
      onHover: (evt, elems) => { evt.native.target.style.cursor = elems.length ? 'pointer' : 'default'; },
      plugins: {
        legend: { position: 'top', align: 'start', labels: { usePointStyle: true, boxWidth: 7, font: { size: 11, family: 'Inter' } } },
        tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': ' + fmtRp(ctx.parsed.y) } }
      },
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } },
        y: { border: { display: false }, grid: { color: '#F1F5F9' }, ticks: { callback: v => fmtM(v), font: { size: 11 } } }
      }
    }
  });

  // Right: Clean Ledger-Style Interactive Rows
  const rows = [
    { id: 'rev', label: 'Pendapatan Usaha & Non-Medis', val: agg.revenue, pct: 100, clickable: true, tone: 'text-slate-900 font-semibold' },
    { id: 'farmasi', label: '(-) Pembelian Farmasi (= Biaya)', val: -agg.farmasi_exp, pct: agg.farmasi_exp / rev * 100, clickable: true, tone: 'text-slate-700' },
    { id: 'cogs', label: '(-) COGS Medis Non-PBF', val: -agg.cogs_non_pbf, pct: agg.cogs_non_pbf / rev * 100, clickable: true, tone: 'text-slate-700' },
    { id: 'gp', label: '= Laba Kotor (Gross Profit)', val: agg.gross_profit, pct: agg.gross_profit / rev * 100, subtotal: true },
    { id: 'opex', label: '(-) Beban Usaha (OPEX)', val: -agg.opex, pct: agg.opex / rev * 100, clickable: true, tone: 'text-slate-700' },
    { id: 'depr', label: '(-) Biaya Penyusutan (Non-Kas)', val: -agg.depreciation, pct: agg.depreciation / rev * 100, clickable: true, tone: 'text-slate-600' },
    { id: 'ebit', label: '= Laba Operasi (EBIT)', val: agg.ebit, pct: agg.ebit / rev * 100, subtotal: true },
    { id: 'ki', label: '(-) Beban Bunga KI BCA (7,50% p.a.)', val: -agg.ki_bunga, pct: agg.ki_bunga / rev * 100, clickable: true, tone: 'text-amber-700 font-medium' },
    { id: 'ebt', label: '= Laba Sebelum Pajak (EBT)', val: agg.ebt, pct: agg.ebt / rev * 100, grand: true }
  ];

  document.getElementById('lr-ledger-list').innerHTML = rows.map(r => {
    if (r.grand) {
      return `
        <div class="px-6 py-4 bg-emerald-50/70 flex items-center justify-between gap-4">
          <div class="text-sm font-bold text-emerald-950">${r.label}</div>
          <div class="text-right">
            <div class="num text-base font-bold text-emerald-700">${fmtRp(r.val)}</div>
            <div class="num text-[11px] font-semibold text-emerald-600">Margin ${fmtPct(r.pct)}</div>
          </div>
        </div>`;
    }
    if (r.subtotal) {
      return `
        <div class="px-6 py-3.5 bg-slate-50/90 flex items-center justify-between gap-4">
          <div class="text-xs sm:text-sm font-bold text-slate-900">${r.label}</div>
          <div class="text-right">
            <div class="num text-sm font-bold text-slate-900">${fmtRp(r.val)}</div>
            <div class="num text-[11px] text-slate-500">${fmtPct(r.pct)}</div>
          </div>
        </div>`;
    }
    return `
      <button onclick="openLrRowDrawer('${r.id}')" class="ledger-row w-full px-6 py-3.5 flex items-center justify-between gap-4 text-left cursor-pointer group">
        <div class="text-xs sm:text-sm ${r.tone} group-hover:text-blue-900 transition">${r.label}</div>
        <div class="flex items-center gap-3 shrink-0">
          <div class="text-right">
            <div class="num text-xs sm:text-sm font-semibold ${r.val < 0 ? 'text-slate-800' : 'text-slate-900'}">${fmtRp(r.val)}</div>
            <div class="num text-[11px] text-slate-400">${fmtPct(r.pct)}</div>
          </div>
          <span class="text-slate-300 group-hover:text-slate-700 group-hover:translate-x-0.5 transition text-base leading-none">&rsaquo;</span>
        </div>
      </button>`;
  }).join('');
}

function openLrMonthDrawer(idx) {
  const m = DATA.historical_monthly[idx];
  const body = `
    <div class="grid grid-cols-2 gap-3">
      <div class="card p-4">
        <div class="text-[11px] text-slate-500">Laba Sebelum Pajak (EBT)</div>
        <div class="num text-lg font-bold text-emerald-700 mt-1">${fmtRp(m.ebt)}</div>
        <div class="num text-[11px] text-slate-400 mt-0.5">Margin ${fmtPct(m.ebt / m.revenue * 100)}</div>
      </div>
      <div class="card p-4">
        <div class="text-[11px] text-slate-500">Arus Kas Bersih</div>
        <div class="num text-lg font-bold mt-1 ${m.net_cash >= 0 ? 'text-emerald-700' : 'text-rose-600'}">${fmtRp(m.net_cash)}</div>
        <div class="num text-[11px] text-slate-400 mt-0.5">Saldo Akhir: ${fmtRp(m.ending_cash)}</div>
      </div>
    </div>
    <div class="card overflow-hidden">
      <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Ikhtisar Laba Rugi — ${m.month}</div>
      <div class="divide-y divide-slate-100 text-xs">
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Pendapatan Rawat Inap</span><span class="num font-semibold">${fmtRp(m.rev_ri)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Pendapatan Rawat Jalan</span><span class="num font-semibold">${fmtRp(m.rev_rj)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Pendapatan Non-Medis &amp; Jasa Giro</span><span class="num font-semibold">${fmtRp(m.rev_nonmed)}</span></div>
        <div class="px-4 py-2.5 flex justify-between bg-slate-50 font-bold"><span>Total Pendapatan</span><span class="num">${fmtRp(m.revenue)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Pembelian Farmasi (= Biaya)</span><span class="num">${fmtRp(-m.farmasi_exp)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">COGS Medis Non-PBF</span><span class="num">${fmtRp(-m.cogs_non_pbf)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Beban Usaha (OPEX)</span><span class="num">${fmtRp(-m.opex)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Penyusutan (Non-Kas)</span><span class="num">${fmtRp(-m.depreciation)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-amber-700">Beban Bunga KI BCA</span><span class="num text-amber-700">${fmtRp(-m.ki_bunga)}</span></div>
        <div class="px-4 py-3 flex justify-between bg-emerald-50 font-bold text-emerald-900"><span>Laba Sebelum Pajak (EBT)</span><span class="num">${fmtRp(m.ebt)}</span></div>
      </div>
    </div>`;
  openDrawer('Drill-Down Bulanan', 'Laba Rugi & Kas — ' + m.month, 'San Medical Centre', body);
}

function openLrRowDrawer(id) {
  const h = DATA.historical_monthly;
  if (id === 'rev') {
    const totRi = h.reduce((s, x) => s + x.rev_ri, 0);
    const totRj = h.reduce((s, x) => s + x.rev_rj, 0);
    const totNm = h.reduce((s, x) => s + x.rev_nonmed, 0);
    const body = `
      <div class="grid grid-cols-3 gap-3">
        <div class="card p-3.5"><div class="text-[11px] text-slate-500">Rawat Inap</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(totRi)}</div></div>
        <div class="card p-3.5"><div class="text-[11px] text-slate-500">Rawat Jalan</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(totRj)}</div></div>
        <div class="card p-3.5"><div class="text-[11px] text-slate-500">Non-Medis</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(totNm)}</div></div>
      </div>
      <div class="card overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Tren Pendapatan Bulanan (Sep–Nov 2026)</div>
        <div class="divide-y divide-slate-100 text-xs">
          ${h.map(m => `
            <div class="p-4 flex items-center justify-between">
              <div>
                <div class="font-bold text-slate-900">${m.month}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">RI: ${fmtM(m.rev_ri)} &middot; RJ: ${fmtM(m.rev_rj)}</div>
              </div>
              <div class="num font-bold text-slate-900">${fmtRp(m.revenue)}</div>
            </div>`).join('')}
        </div>
      </div>`;
    openDrawer('Drill-Down Pendapatan', 'Pendapatan Usaha & Non-Medis', 'San Medical Centre · Sep–Nov 2026', body);
    return;
  }

  if (id === 'farmasi') {
    const tot = h.reduce((s, x) => s + x.farmasi_exp, 0);
    const body = `
      <div class="grid grid-cols-2 gap-3">
        <div class="card p-4"><div class="text-[11px] text-slate-500">Total Pembelian Farmasi (3 Bln)</div><div class="num text-base font-bold text-slate-900 mt-1">${fmtRp(tot)}</div></div>
        <div class="card p-4"><div class="text-[11px] text-slate-500">Rata-Rata / Bulan</div><div class="num text-base font-bold text-slate-700 mt-1">${fmtRp(tot / 3)}</div></div>
      </div>
      <div class="card overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Faktur Pembelian Farmasi Terbesar</div>
        <div class="divide-y divide-slate-100">
          ${DATA.farmasi_top_invs.map(it => `
            <div class="p-4 flex items-center justify-between gap-3 text-xs">
              <div>
                <div class="font-semibold text-slate-800">${it.uraian}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">${it.tgl}</div>
              </div>
              <div class="num font-bold text-slate-900 shrink-0">${fmtRp(it.nilai)}</div>
            </div>`).join('')}
        </div>
      </div>`;
    openDrawer('Drill-Down COGS', 'Pembelian Farmasi (= Biaya)', 'San Medical Centre · Sep–Nov 2026', body);
    return;
  }

  if (id === 'cogs' || id === 'opex') {
    const list = id === 'cogs' ? DATA.pnl_cogs_sub : DATA.pnl_opex_sub;
    const title = id === 'cogs' ? 'COGS Medis Non-PBF' : 'Beban Usaha (OPEX)';
    const body = list.map(sub => {
      const subTot = sub.sep + sub.okt + sub.nov;
      return `
        <div class="card overflow-hidden">
          <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
            <div>
              <div class="text-xs font-bold text-slate-900">${sub.name}</div>
              <div class="num text-[11px] text-slate-400 mt-0.5">Sep: ${fmtM(sub.sep)} &middot; Okt: ${fmtM(sub.okt)} &middot; Nov: ${fmtM(sub.nov)}</div>
            </div>
            <div class="num text-xs font-bold text-blue-900 shrink-0">${fmtRp(subTot)}</div>
          </div>
          <div class="divide-y divide-slate-100">
            ${sub.items.map(it => `
              <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                <div>
                  <div class="text-slate-700 font-medium">${it.uraian}</div>
                  <div class="text-[11px] text-slate-400">${it.tgl}</div>
                </div>
                <div class="num font-semibold text-slate-900 shrink-0">${fmtRp(it.nilai)}</div>
              </div>`).join('')}
          </div>
        </div>`;
    }).join('');
    openDrawer('Drill-Down Rincian Biaya', title, 'Sub-pos & transaksi riil terbesar · Sep–Nov 2026', body);
    return;
  }

  if (id === 'depr') {
    const body = `
      <div class="card p-5 space-y-3 text-xs text-slate-600">
        <div class="flex justify-between items-center pb-3 border-b border-slate-100">
          <span class="font-medium">Penyusutan per Tahun</span>
          <span class="num text-base font-bold text-slate-900">${fmtRp(DATA.depr_annual)}</span>
        </div>
        <div class="flex justify-between items-center pb-3 border-b border-slate-100">
          <span class="font-medium">Alokasi per Bulan (Sep, Okt, Nov)</span>
          <span class="num text-sm font-bold text-slate-900">${fmtRp(DATA.depr_monthly)}</span>
        </div>
        <div class="flex justify-between items-center">
          <span class="font-medium">Total 3 Bulan (Sep–Nov 2026)</span>
          <span class="num text-sm font-bold text-slate-900">${fmtRp(DATA.depr_monthly * 3)}</span>
        </div>
        <p class="pt-2 text-[11px] text-slate-400 leading-relaxed">Biaya penyusutan bersifat <strong>non-kas</strong> sehingga mengurangi Laba Operasi (EBIT), namun tidak memotong saldo kas &amp; bank pada proyeksi cashflow.</p>
      </div>`;
    openDrawer('Drill-Down Non-Kas', 'Biaya Penyusutan Aset Tetap', 'San Medical Centre', body);
    return;
  }

  if (id === 'ki') {
    const km = DATA.ki_meta;
    const body = `
      <div class="grid grid-cols-2 gap-3">
        <div class="card p-4"><div class="text-[11px] text-slate-500">Plafon Awal (5 Tahap)</div><div class="num text-base font-bold text-slate-900 mt-1">${fmtRp(km.plafon_total)}</div></div>
        <div class="card p-4"><div class="text-[11px] text-slate-500">Sisa Pokok (30 Nov 2026)</div><div class="num text-base font-bold text-blue-900 mt-1">${fmtRp(km.sisa_pokok_nov30)}</div></div>
      </div>
      <div class="card overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Struktur Cicilan Pokok Tetap — 5 Tahap KI BCA</div>
        <div class="divide-y divide-slate-100 text-xs">
          <div class="px-4 py-3 flex justify-between"><span class="text-slate-700 font-medium">Tahap 1 (Plafon Rp 10 M &middot; 96 bln)</span><span class="num font-bold text-slate-900">${fmtRp(km.pokok_t1)} / bln</span></div>
          <div class="px-4 py-3 flex justify-between"><span class="text-slate-700 font-medium">Tahap 2–5 (4 &times; Rp 9,6 M &middot; 97 bln)</span><span class="num font-bold text-slate-900">4 &times; ${fmtRp(km.pokok_t2_each)} / bln</span></div>
          <div class="px-4 py-3 flex justify-between bg-slate-50 font-bold"><span>Total Pokok Tetap (Arus Kas Pendanaan)</span><span class="num text-blue-900">${fmtRp(km.pokok_bulanan)} / bln</span></div>
        </div>
      </div>
      <div class="card overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Realisasi Beban Bunga KI BCA (Sep–Nov 2026 @ 7,50% Act/360)</div>
        <div class="divide-y divide-slate-100 text-xs">
          ${h.map(m => `
            <div class="px-4 py-3 flex items-center justify-between">
              <span class="font-semibold text-slate-800">${m.month}</span>
              <div class="text-right">
                <div class="num font-bold text-amber-700">Bunga: ${fmtRp(m.ki_bunga)}</div>
                <div class="num text-[11px] text-slate-400">Total Angsuran: ${fmtRp(m.ki_bank)}</div>
              </div>
            </div>`).join('')}
        </div>
      </div>`;
    openDrawer('Drill-Down Pembiayaan', 'Beban Bunga & Struktur KI BCA (5 Tahap)', 'Suku bunga 7,50% p.a. Actual/360', body);
  }
}

// ============================================================================
// 4. TAB 2: PROYEKSI CASHFLOW (LINE CHART: PENERIMAAN vs PENGELUARAN)
// ============================================================================
function setCfKiMode(m) {
  STATE.cfKiMode = m;
  document.getElementById('cf-ki-flat').classList.toggle('active', m === 'flat');
  document.getElementById('cf-ki-exact').classList.toggle('active', m === 'exact');
  renderCashflow();
}

function setCfHorizon(h) {
  STATE.cfHorizon = h;
  document.getElementById('cf-hor-6').classList.toggle('active', h === 6);
  document.getElementById('cf-hor-12').classList.toggle('active', h === 12);
  renderCashflow();
}

function resetCfSliders() {
  document.getElementById('sl-vol').value = 0;
  document.getElementById('sl-discr').value = 0;
  document.getElementById('sl-bpjs').value = 0;
  renderCashflow();
}

// Custom Chart.js plugin: vertical dashed divider between Actual (Nov 2026) and Forecast (Des 2026)
const forecastDividerPlugin = {
  id: 'forecastDivider',
  afterDatasetsDraw(chart) {
    const { ctx, chartArea: { top, bottom }, scales: { x } } = chart;
    if (!x || x.ticks.length < 4) return;
    const xNov = x.getPixelForValue(2);
    const xDes = x.getPixelForValue(3);
    const xMid = (xNov + xDes) / 2;

    ctx.save();
    ctx.beginPath();
    ctx.setLineDash([5, 5]);
    ctx.strokeStyle = '#94A3B8';
    ctx.lineWidth = 1.25;
    ctx.moveTo(xMid, top);
    ctx.lineTo(xMid, bottom);
    ctx.stroke();

    ctx.setLineDash([]);
    ctx.fillStyle = '#64748B';
    ctx.font = '600 11px Inter, sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('Proyeksi \u2192', xMid + 8, top + 14);
    ctx.restore();
  }
};

function renderCashflow() {
  const volPct = Number(document.getElementById('sl-vol').value);
  const discrPct = Number(document.getElementById('sl-discr').value);
  const bpjsPct = Number(document.getElementById('sl-bpjs').value);
  const hor = STATE.cfHorizon;

  document.getElementById('lbl-vol').textContent = (volPct > 0 ? '+' : '') + volPct + '%';
  document.getElementById('lbl-discr').textContent = (discrPct > 0 ? '+' : '') + discrPct + '%';
  document.getElementById('lbl-bpjs').textContent = bpjsPct + '%';

  updateStaticLabels();

  const avg = DATA.monthly_avg_cashflow;
  const inOps = avg.in_ops * (1 + volPct / 100);
  const outPbf = avg.var_pbf * (1 + volPct / 100);
  const outCogs = avg.var_cogs * (1 + volPct / 100);
  const outOpex = avg.fix_opex;
  const outPajak = avg.fix_pajak;
  const outCapex = avg.discr_capex * (1 + discrPct / 100);
  const outSsm = avg.discr_ssm * (1 + discrPct / 100);
  const bpjsTotal = DATA.bpjs_nov_receivable * (bpjsPct / 100);

  // Build unified timeline: 3 Actual months + hor Projected months
  const timeline = DATA.historical_monthly.map(m => ({
    isActual: true,
    month: m.month,
    short: m.short,
    bankKey: m.bankKey,
    totalIn: m.cash_in,
    inOps: m.cash_in,
    bpjsIn: 0,
    outPbf: m.out_pbf,
    outCogs: m.out_cogs,
    outOpex: m.out_opex,
    outPajak: m.out_pajak,
    kiBunga: m.ki_bunga,
    kiPokok: m.ki_pokok,
    capex: m.capex,
    ssm: m.pt_ssm,
    totalOut: m.cash_out,
    net: m.net_cash,
    endBal: m.ending_cash
  }));

  let runningBal = DATA.closing_nov30;
  let sumProjIn = 0, sumProjOut = 0, sumProjNetRec = 0;
  let negMonth = null;

  const projSlice = DATA.ki_proj_12m.slice(0, hor);
  projSlice.forEach((p, idx) => {
    const kiBunga = (STATE.cfKiMode === 'flat' && idx === 0) ? p.bunga_flat : p.bunga_exact;
    const kiPokok = p.pokok;
    const bpjsIn = (idx === 1) ? bpjsTotal : 0; // Jan 2027
    const totalIn = inOps + bpjsIn;
    const totalOut = outPbf + outCogs + outOpex + outPajak + kiBunga + kiPokok + outCapex + outSsm;
    const netRec = inOps - totalOut;
    const net = totalIn - totalOut;

    runningBal += net;
    sumProjIn += totalIn;
    sumProjOut += totalOut;
    sumProjNetRec += netRec;
    if (negMonth === null && runningBal < 0) negMonth = p.month;

    timeline.push({
      isActual: false,
      month: p.month,
      short: p.short,
      totalIn,
      inOps,
      bpjsIn,
      outPbf,
      outCogs,
      outOpex,
      outPajak,
      kiBunga,
      kiPokok,
      bungaT1: p.bunga_t1,
      bungaT2Each: p.bunga_t2_each,
      capex: outCapex,
      ssm: outSsm,
      totalOut,
      net,
      endBal: runningBal
    });
  });

  STATE.cfTimeline = timeline;

  // Update 4 KPI Cards
  const avgIn = sumProjIn / hor;
  const avgOut = sumProjOut / hor;
  const avgNetRec = sumProjNetRec / hor;

  document.getElementById('cf-kpi-in').textContent = fmtRp(avgIn);
  document.getElementById('cf-kpi-in-sub').textContent = bpjsTotal > 0 ? 'Termasuk cair BPJS ' + fmtM(bpjsTotal) : 'Rata-rata ' + hor + ' bln proyeksi';

  document.getElementById('cf-kpi-out').textContent = fmtRp(avgOut);
  document.getElementById('cf-kpi-out-sub').textContent = 'Selisih rutin: ' + fmtRp(avgNetRec) + '/bln';

  document.getElementById('cf-end-label').textContent = projSlice[hor - 1].month;
  const elEnd = document.getElementById('cf-kpi-end');
  elEnd.textContent = fmtRp(runningBal);
  elEnd.className = 'num text-xl sm:text-2xl font-bold mt-2 tracking-tight ' + (runningBal >= 0 ? 'text-slate-900' : 'text-rose-600');

  const elRw = document.getElementById('cf-kpi-runway');
  if (avgNetRec >= 0) {
    elRw.textContent = 'Surplus (Aman)';
    elRw.className = 'num text-xl sm:text-2xl font-bold mt-2 tracking-tight text-emerald-700';
    document.getElementById('cf-kpi-runway-sub').textContent = 'Arus kas rutin bulanan positif';
  } else {
    const rw = (DATA.closing_nov30 + bpjsTotal) / Math.abs(avgNetRec);
    elRw.textContent = rw.toFixed(1).replace('.', ',') + ' Bulan';
    elRw.className = 'num text-xl sm:text-2xl font-bold mt-2 tracking-tight ' + (rw < 6 ? 'text-rose-600' : 'text-amber-600');
    document.getElementById('cf-kpi-runway-sub').textContent = negMonth ? 'Saldo minus mulai ' + negMonth : 'Saldo positif s.d. ' + projSlice[hor - 1].month;
  }

  // Render Line Chart: Total Penerimaan (Emerald) vs Total Pengeluaran (Rose)
  if (CHARTS.cf) CHARTS.cf.destroy();
  CHARTS.cf = new Chart(document.getElementById('chart-cf'), {
    type: 'line',
    plugins: [forecastDividerPlugin],
    data: {
      labels: timeline.map(x => x.month),
      datasets: [
        {
          label: 'Total Penerimaan',
          data: timeline.map(x => x.totalIn),
          borderColor: '#059669',
          backgroundColor: 'rgba(5, 150, 105, 0.06)',
          borderWidth: 3,
          fill: true,
          tension: 0.25,
          pointRadius: 5,
          pointHoverRadius: 7,
          pointBackgroundColor: '#FFFFFF',
          pointBorderColor: '#059669',
          pointBorderWidth: 2.5
        },
        {
          label: 'Total Pengeluaran',
          data: timeline.map(x => x.totalOut),
          borderColor: '#E11D48',
          backgroundColor: 'rgba(225, 29, 72, 0.05)',
          borderWidth: 3,
          fill: true,
          tension: 0.25,
          pointRadius: 5,
          pointHoverRadius: 7,
          pointBackgroundColor: '#FFFFFF',
          pointBorderColor: '#E11D48',
          pointBorderWidth: 2.5
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      onClick: (evt, elems) => {
        if (elems.length > 0) openCfMonthDrawer(elems[0].index);
      },
      onHover: (evt, elems) => { evt.native.target.style.cursor = elems.length ? 'pointer' : 'default'; },
      plugins: {
        legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8, font: { size: 12, weight: '600', family: 'Inter' } } },
        tooltip: {
          padding: 12,
          callbacks: {
            label: ctx => ctx.dataset.label + ': ' + fmtRp(ctx.parsed.y),
            afterBody: items => {
              const i = items[0].dataIndex;
              const row = timeline[i];
              return [
                '────────────────────────',
                'Net Bulan Ini: ' + fmtRp(row.net),
                'Saldo Akhir: ' + fmtRp(row.endBal)
              ];
            }
          }
        }
      },
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11, weight: '500' } } },
        y: { border: { display: false }, grid: { color: '#F1F5F9' }, ticks: { callback: v => fmtM(v), font: { size: 11 } } }
      }
    }
  });

  // Render Clickable Month Pills Footer
  document.getElementById('cf-month-pills').innerHTML = timeline.map((m, idx) => `
    <button onclick="openCfMonthDrawer(${idx})" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition cursor-pointer ${m.isActual ? 'bg-slate-100 border-slate-200 text-slate-700 hover:bg-slate-200' : 'bg-white border-slate-200 text-slate-600 hover:border-slate-900 hover:text-slate-900'}">
      ${m.short}
    </button>`).join('');

  // Render Collapsible Cashflow Table Rows
  document.getElementById('cf-table-body').innerHTML = timeline.map((m, idx) => {
    const opsOut = m.outPbf + m.outCogs + m.outOpex + m.outPajak;
    const capexSsm = m.capex + m.ssm;
    return `
      <tr onclick="openCfMonthDrawer(${idx})" class="ledger-row cursor-pointer ${m.endBal < 0 ? 'bg-rose-50/40' : ''}">
        <td class="py-3 px-4 text-left font-semibold text-slate-900 whitespace-nowrap">
          ${m.month}
          <span class="ml-1.5 text-[10px] font-semibold px-1.5 py-0.5 rounded ${m.isActual ? 'bg-slate-100 text-slate-600' : 'bg-blue-50 text-blue-700'}">${m.isActual ? 'Aktual' : 'Proyeksi'}</span>
        </td>
        <td class="py-3 px-3 num font-semibold text-emerald-700">${fmtRp(m.totalIn)}</td>
        <td class="py-3 px-3 num text-slate-600">${fmtRp(-opsOut)}</td>
        <td class="py-3 px-3 num text-amber-700">${fmtRp(-m.kiBunga)}</td>
        <td class="py-3 px-3 num text-slate-700">${fmtRp(-m.kiPokok)}</td>
        <td class="py-3 px-3 num text-slate-600">${fmtRp(-capexSsm)}</td>
        <td class="py-3 px-3 num font-semibold text-rose-600">${fmtRp(-m.totalOut)}</td>
        <td class="py-3 px-3 num font-bold ${m.net >= 0 ? 'text-emerald-700' : 'text-rose-600'}">${fmtRp(m.net)}</td>
        <td class="py-3 px-4 num font-bold ${m.endBal >= 0 ? 'text-slate-900' : 'text-rose-700'}">${fmtRp(m.endBal)}</td>
      </tr>`;
  }).join('');
}

function openCfMonthDrawer(idx) {
  const m = STATE.cfTimeline[idx];
  if (!m) return;

  const opsOut = m.outPbf + m.outCogs + m.outOpex + m.outPajak;
  const bankSection = m.isActual
    ? `
      <div class="card overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Posisi Saldo 5 Rekening Akhir ${m.month}</div>
        <div class="divide-y divide-slate-100 text-xs">
          ${DATA.bank_balances.map(b => `
            <div class="px-4 py-2.5 flex justify-between">
              <span class="font-semibold text-slate-700">${b.bank}</span>
              <span class="num font-bold text-slate-900">${fmtRp(b[m.bankKey])}</span>
            </div>`).join('')}
          <div class="px-4 py-3 flex justify-between bg-slate-50 font-bold text-slate-900">
            <span>Total Saldo Kas &amp; Bank</span>
            <span class="num">${fmtRp(m.endBal)}</span>
          </div>
        </div>
      </div>`
    : `
      <div class="card overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Rincian Angsuran KI BCA (5 Tahap) — ${m.month}</div>
        <div class="divide-y divide-slate-100 text-xs">
          <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Tahap 1 — Pokok + Bunga</span><span class="num font-semibold">${fmtRp(DATA.ki_meta.pokok_t1 + (m.bungaT1 || 0))}</span></div>
          <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Tahap 2–5 (4 &times;) — Pokok + Bunga</span><span class="num font-semibold">${fmtRp(4 * (DATA.ki_meta.pokok_t2_each + (m.bungaT2Each || 0)))}</span></div>
          <div class="px-4 py-2.5 flex justify-between bg-slate-50 font-bold"><span>Total Pokok (Pendanaan)</span><span class="num text-blue-900">${fmtRp(m.kiPokok)}</span></div>
          <div class="px-4 py-2.5 flex justify-between bg-amber-50/70 font-bold text-amber-800"><span>Total Bunga (Operasi/Keuangan)</span><span class="num">${fmtRp(m.kiBunga)}</span></div>
        </div>
      </div>`;

  const body = `
    <div class="grid grid-cols-3 gap-3">
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Total Penerimaan</div><div class="num text-sm font-bold text-emerald-700 mt-1">${fmtRp(m.totalIn)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Total Pengeluaran</div><div class="num text-sm font-bold text-rose-600 mt-1">${fmtRp(m.totalOut)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Saldo Kas Akhir</div><div class="num text-sm font-bold ${m.endBal >= 0 ? 'text-slate-900' : 'text-rose-700'} mt-1">${fmtRp(m.endBal)}</div></div>
    </div>

    <div class="card overflow-hidden">
      <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Rincian Komponen Arus Kas — ${m.month}</div>
      <div class="divide-y divide-slate-100 text-xs">
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">Penerimaan Operasional (Piutang, Kasir, Parkir)</span><span class="num font-semibold text-emerald-700">${fmtRp(m.inOps)}</span></div>
        ${m.bpjsIn > 0 ? `<div class="px-4 py-2.5 flex justify-between bg-emerald-50/60"><span class="font-semibold text-emerald-800">Pencairan Piutang BPJS Kesehatan Nov</span><span class="num font-bold text-emerald-700">${fmtRp(m.bpjsIn)}</span></div>` : ''}
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">(-) Pelunasan Utang Farmasi (PBF)</span><span class="num">${fmtRp(-m.outPbf)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">(-) COGS Medis (Jasmed, Gizi, BHP, Lab)</span><span class="num">${fmtRp(-m.outCogs)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">(-) Beban Usaha (OPEX)</span><span class="num">${fmtRp(-m.outOpex)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">(-) Setoran Pajak (PPN &amp; PPh)</span><span class="num">${fmtRp(-m.outPajak)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-amber-700">(-) Beban Bunga KI BCA</span><span class="num text-amber-700">${fmtRp(-m.kiBunga)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-blue-900">(-) Cicilan Pokok KI BCA (Pendanaan)</span><span class="num text-blue-900">${fmtRp(-m.kiPokok)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">(-) Belanja Modal (CAPEX)</span><span class="num">${fmtRp(-m.capex)}</span></div>
        <div class="px-4 py-2.5 flex justify-between"><span class="text-slate-600">(-) Transfer Pihak Berelasi (PT SSM)</span><span class="num">${fmtRp(-m.ssm)}</span></div>
        <div class="px-4 py-3 flex justify-between bg-slate-50 font-bold">
          <span>Arus Kas Bersih Bulan Ini (Ops Keluar: ${fmtM(opsOut)})</span>
          <span class="num ${m.net >= 0 ? 'text-emerald-700' : 'text-rose-600'}">${fmtRp(m.net)}</span>
        </div>
      </div>
    </div>
    ${bankSection}`;

  openDrawer(
    m.isActual ? 'Drill-Down Arus Kas Aktual' : 'Drill-Down Proyeksi Cashflow',
    'Arus Kas — ' + m.month,
    'San Medical Centre',
    body
  );
}

// ============================================================================
// 5. TAB 3: AGING HUTANG (STANDARD PIE CHART + TOGGLEABLE TABLE)
// ============================================================================
function renderAp() {
  const buckets = DATA.ap_buckets;
  const grandTotal = buckets.reduce((s, b) => s + b.total, 0);
  const grandInv = buckets.reduce((s, b) => s + b.inv_cnt, 0);
  const curBucket = buckets[0] || { total: 0, inv_cnt: 0, vendor_cnt: 0 };
  const odTotal = grandTotal - curBucket.total;
  const odInv = grandInv - curBucket.inv_cnt;

  // Dynamic KPI Cards
  document.getElementById('ap-kpi-total').textContent = fmtRp(grandTotal);
  document.getElementById('ap-kpi-total-sub').textContent = `${grandInv} faktur · ${DATA.ap_vendor_total_count} vendor aktif`;
  document.getElementById('ap-kpi-cur').textContent = fmtRp(curBucket.total);
  document.getElementById('ap-kpi-cur-pct').textContent = grandTotal ? fmtPct(curBucket.total / grandTotal * 100) : '0,0%';
  document.getElementById('ap-kpi-cur-sub').textContent = `${curBucket.inv_cnt} faktur · ${curBucket.vendor_cnt} vendor`;
  document.getElementById('ap-kpi-od').textContent = fmtRp(odTotal);
  document.getElementById('ap-kpi-od-pct').textContent = grandTotal ? fmtPct(odTotal / grandTotal * 100) : '0,0%';
  document.getElementById('ap-kpi-od-sub').textContent = `${odInv} faktur melewati jatuh tempo`;

  const badge = document.getElementById('ap-data-badge');
  const resetBtn = document.getElementById('btn-reset-ap-excel');
  if (STATE.excelLoaded) {
    badge.textContent = `Data Penuh Excel: ${DATA.ap_vendors.length} Vendor (${STATE.excelFileName})`;
    badge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200';
    resetBtn.classList.remove('hidden');
  } else {
    badge.textContent = `Ringkasan 15 Besar + Lainnya (Upload Excel utk ${DATA.ap_vendor_total_count} Vendor)`;
    badge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200';
    resetBtn.classList.add('hidden');
  }

  // Standard Pie Chart (cutout: 0)
  if (CHARTS.ap) CHARTS.ap.destroy();
  CHARTS.ap = new Chart(document.getElementById('chart-ap'), {
    type: 'pie',
    data: {
      labels: buckets.map(b => b.label),
      datasets: [{
        data: buckets.map(b => b.total),
        backgroundColor: buckets.map(b => b.color),
        borderColor: '#FFFFFF',
        borderWidth: 2,
        hoverOffset: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: 0,
      onClick: (evt, elems) => {
        if (elems.length > 0) openApBucketDrawer(elems[0].index);
      },
      onHover: (evt, elems) => { evt.native.target.style.cursor = elems.length ? 'pointer' : 'default'; },
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16, font: { size: 11, family: 'Inter' } } },
        tooltip: {
          padding: 12,
          callbacks: {
            label: ctx => {
              const b = buckets[ctx.dataIndex];
              const pct = fmtPct(b.total / grandTotal * 100);
              return ` ${b.label}: ${fmtRp(b.total)} (${pct})`;
            }
          }
        }
      }
    }
  });

  // 5 Clickable Aging Bucket Cards
  document.getElementById('ap-bucket-cards').innerHTML = buckets.map((b, idx) => {
    const pct = b.total / grandTotal * 100;
    return `
      <button onclick="openApBucketDrawer(${idx})" class="bucket-card card w-full p-4 text-left cursor-pointer group">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-3 h-3 rounded-full shrink-0" style="background-color:${b.color}"></span>
            <div class="min-w-0">
              <div class="text-sm font-bold text-slate-900 truncate">${b.label}</div>
              <div class="text-[11px] text-slate-400 mt-0.5">${b.vendor_cnt} vendor &middot; ${b.inv_cnt} faktur</div>
            </div>
          </div>
          <div class="flex items-center gap-3 shrink-0">
            <div class="text-right">
              <div class="num text-sm font-bold text-slate-900">${fmtRp(b.total)}</div>
              <div class="num text-[11px] font-semibold text-slate-500">${fmtPct(pct)}</div>
            </div>
            <span class="text-slate-300 group-hover:text-slate-800 group-hover:translate-x-0.5 transition text-lg leading-none">&rsaquo;</span>
          </div>
        </div>
        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-3">
          <div class="h-full rounded-full" style="width:${Math.max(pct, 1.5)}%; background-color:${b.color}"></div>
        </div>
      </button>`;
  }).join('');

  renderApTable();
}

function sortApTable(key) {
  if (STATE.apSort.key === key) {
    STATE.apSort.dir = STATE.apSort.dir === 'desc' ? 'asc' : 'desc';
  } else {
    STATE.apSort = { key, dir: key === 'name' ? 'asc' : 'desc' };
  }
  renderApTable();
}

function renderApTable() {
  const q = (document.getElementById('ap-search')?.value || '').trim().toLowerCase();
  const bf = document.getElementById('ap-bucket-filter')?.value || 'all';
  let list = DATA.ap_vendors.filter(v => {
    if (q && !v.name.toLowerCase().includes(q)) return false;
    if (bf !== 'all' && !(v[bf] > 0)) return false;
    return true;
  });

  const { key, dir } = STATE.apSort;
  list = [...list].sort((a, b) => {
    const cmp = key === 'name' ? a.name.localeCompare(b.name) : (a[key] - b[key]);
    return dir === 'asc' ? cmp : -cmp;
  });

  const tbody = document.getElementById('ap-table-body');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="py-6 text-center text-slate-400">Tidak ada vendor yang cocok dengan filter / pencarian.</td></tr>';
    return;
  }
  const sum = (f) => list.reduce((s, x) => s + x[f], 0);
  tbody.innerHTML = list.map(v => {
    const idx = DATA.ap_vendors.indexOf(v);
    const isAgg = !!v.is_aggregate;
    return `
      <tr onclick="openApVendorDrawer(${idx})" class="ledger-row cursor-pointer ${isAgg ? 'bg-amber-50/40' : ''}">
        <td class="py-3 px-4 text-left font-semibold ${isAgg ? 'text-amber-900' : 'text-slate-900'}">${v.name}</td>
        <td class="py-3 px-3 text-center num text-slate-600">${v.cnt}</td>
        <td class="py-3 px-3 num text-slate-700">${v.cur ? fmtRp(v.cur) : '-'}</td>
        <td class="py-3 px-3 num text-slate-700">${v.d30 ? fmtRp(v.d30) : '-'}</td>
        <td class="py-3 px-3 num text-amber-700">${v.d60 ? fmtRp(v.d60) : '-'}</td>
        <td class="py-3 px-3 num text-orange-700">${v.d90 ? fmtRp(v.d90) : '-'}</td>
        <td class="py-3 px-3 num text-rose-700">${v.d90p ? fmtRp(v.d90p) : '-'}</td>
        <td class="py-3 px-4 num font-bold text-slate-900">${fmtRp(v.total)}</td>
      </tr>`;
  }).join('') + `
    <tr class="bg-slate-50 font-bold text-slate-900 border-t border-slate-200">
      <td class="py-3 px-4 text-left">Total (${list.length} baris)</td>
      <td class="py-3 px-3 text-center num">${sum('cnt')}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('cur'))}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d30'))}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d60'))}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d90'))}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d90p'))}</td>
      <td class="py-3 px-4 num">${fmtRp(sum('total'))}</td>
    </tr>`;
}

function openApVendorDrawer(idx) {
  const v = DATA.ap_vendors[idx];
  if (!v) return;
  const odTot = v.d30 + v.d60 + v.d90 + v.d90p;
  const isAgg = !!v.is_aggregate;
  const aggBanner = isAgg ? `
    <div class="card p-4 bg-blue-50/70 border-blue-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="text-xs text-blue-900">Baris ini adalah gabungan 17 vendor sisanya. Muat file Excel <strong>GABUNGAN_...V6.xlsx</strong> untuk menampilkan ke-17 vendor beserta seluruh fakturnya secara terpisah.</div>
      <button onclick="closeDrawer(); triggerExcelUpload();" class="px-3.5 py-2 rounded-xl bg-blue-900 hover:bg-blue-800 text-white text-xs font-semibold shrink-0 cursor-pointer">Muat Excel Lengkap</button>
    </div>` : '';
  const body = `
    ${aggBanner}
    <div class="grid grid-cols-3 gap-3">
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Total Hutang</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(v.total)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Belum JT</div><div class="num text-sm font-bold text-blue-900 mt-1">${fmtRp(v.cur)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Overdue</div><div class="num text-sm font-bold text-rose-600 mt-1">${fmtRp(odTot)}</div></div>
    </div>
    <div class="card overflow-hidden">
      <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Daftar Faktur Terbuka (${v.invs.length} ditampilkan dari ${v.cnt} Faktur)</div>
      <div class="divide-y divide-slate-100">
        ${v.invs.map(inv => `
          <div class="p-4 flex items-start justify-between gap-3 text-xs">
            <div class="min-w-0">
              <div class="font-bold text-slate-900 break-all">${inv.no}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Tgl: ${inv.tgl} &middot; JT: ${inv.jt}</div>
            </div>
            <div class="text-right shrink-0">
              <div class="num font-bold text-slate-900">${fmtRp(inv.saldo)}</div>
              <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold ${inv.od <= 0 ? 'bg-blue-50 text-blue-800' : 'bg-rose-50 text-rose-700'}">
                ${inv.od <= 0 ? 'Belum JT (' + Math.abs(inv.od) + 'h)' : 'Lewat ' + inv.od + ' hr'}
              </span>
            </div>
          </div>`).join('')}
      </div>
    </div>`;
  openDrawer('Drill-Down Vendor', v.name, 'Posisi per 30 November 2026 · San Medical Centre', body);
}

function openApBucketDrawer(idx) {
  const b = DATA.ap_buckets[idx];
  if (!b) return;
  const maxV = Math.max(...b.vendors.map(v => v.total), 1);

  const body = `
    <div class="grid grid-cols-3 gap-3">
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Total Kategori</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(b.total)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Jumlah Faktur</div><div class="num text-sm font-bold text-slate-900 mt-1">${b.inv_cnt} Faktur</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Jumlah Vendor</div><div class="num text-sm font-bold text-slate-900 mt-1">${b.vendor_cnt} Vendor</div></div>
    </div>

    <div class="card p-5 space-y-3.5">
      <div class="text-xs font-bold text-slate-800">Top Vendor di Kategori Ini</div>
      ${b.vendors.map(v => `
        <div class="space-y-1">
          <div class="flex justify-between text-xs gap-2">
            <span class="font-semibold text-slate-800 truncate">${v.name} <span class="text-slate-400 font-normal">(${v.cnt} fkt)</span></span>
            <span class="num font-bold text-slate-900 shrink-0">${fmtRp(v.total)}</span>
          </div>
          <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full rounded-full" style="width:${(v.total / maxV * 100).toFixed(1)}%; background-color:${b.color}"></div>
          </div>
        </div>`).join('')}
    </div>

    <div class="card overflow-hidden">
      <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Daftar Faktur Terbesar di Kategori Ini</div>
      <div class="divide-y divide-slate-100">
        ${b.invs.map(inv => `
          <div class="p-4 flex items-start justify-between gap-3 text-xs">
            <div class="min-w-0">
              <div class="font-bold text-slate-900 break-all">${inv.no}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">${inv.vendor} &middot; JT: ${inv.jt}</div>
            </div>
            <div class="text-right shrink-0">
              <div class="num font-bold text-slate-900">${fmtRp(inv.saldo)}</div>
              <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold ${inv.od <= 0 ? 'bg-blue-50 text-blue-800' : 'bg-rose-50 text-rose-700'}">
                ${inv.od <= 0 ? 'Belum JT (' + Math.abs(inv.od) + 'h)' : 'Lewat ' + inv.od + ' hr'}
              </span>
            </div>
          </div>`).join('')}
      </div>
    </div>`;

  openDrawer('Drill-Down Aging Hutang', b.label, 'Posisi per 30 November 2026 · San Medical Centre', body);
}

// ============================================================================
// 6. TAB 4: AGING PIUTANG (STANDARD PIE CHART + TOGGLEABLE TABLE)
// ============================================================================
function renderAr() {
  const incBpjs = document.getElementById('ar-bpjs-toggle').checked;
  const bpjsSlice = {
    key: 'bpjs',
    label: 'BPJS Kesehatan Nov (0–30 Hr)',
    color: '#059669',
    total: DATA.bpjs_nov_receivable,
    inv_cnt: 1,
    cust_cnt: 1,
    isBpjs: true
  };

  const slices = incBpjs ? [bpjsSlice, ...DATA.ar_buckets] : [...DATA.ar_buckets];
  const grandTotal = slices.reduce((s, x) => s + x.total, 0);
  const curTotal = incBpjs ? (DATA.bpjs_nov_receivable + DATA.ar_buckets[0].total) : DATA.ar_buckets[0].total;
  const odTotal = DATA.ar_buckets[1].total + DATA.ar_buckets[2].total;
  const odInv = DATA.ar_buckets[1].inv_cnt + DATA.ar_buckets[2].inv_cnt;
  const totalInv = DATA.ar_buckets.reduce((s, b) => s + b.inv_cnt, 0);

  // Update 3 KPI Cards
  document.getElementById('ar-kpi-total').textContent = fmtRp(grandTotal);
  document.getElementById('ar-kpi-total-sub').textContent = incBpjs
    ? `Termasuk klaim JKN Nov ${fmtM(DATA.bpjs_nov_receivable)} · ${DATA.ar_cust_total_count} penjamin`
    : `${totalInv} invoice · ${DATA.ar_cust_total_count} penjamin korporasi/asuransi`;

  document.getElementById('ar-kpi-cur').textContent = fmtRp(curTotal);
  document.getElementById('ar-kpi-cur-pct').textContent = grandTotal ? fmtPct(curTotal / grandTotal * 100) : '0,0%';
  document.getElementById('ar-kpi-cur-sub').textContent = incBpjs ? `BPJS Nov + ${DATA.ar_buckets[0].inv_cnt} inv korporasi` : `${DATA.ar_buckets[0].inv_cnt} invoice lancar`;
  document.getElementById('ar-kpi-od').textContent = fmtRp(odTotal);
  document.getElementById('ar-kpi-od-pct').textContent = grandTotal ? fmtPct(odTotal / grandTotal * 100) : '0,0%';
  document.getElementById('ar-kpi-od-sub').textContent = `${odInv} invoice · Prioritas penagihan`;

  const badge = document.getElementById('ar-data-badge');
  const resetBtn = document.getElementById('btn-reset-ar-excel');
  if (STATE.excelLoaded) {
    badge.textContent = `Data Penuh Excel: ${DATA.ar_customers.length} Penjamin (${STATE.excelFileName})`;
    badge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200';
    resetBtn.classList.remove('hidden');
  } else {
    badge.textContent = `Ringkasan 15 Besar + Lainnya (Upload Excel utk ${DATA.ar_cust_total_count} Penjamin)`;
    badge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200';
    resetBtn.classList.add('hidden');
  }

  // Standard Pie Chart (cutout: 0)
  if (CHARTS.ar) CHARTS.ar.destroy();
  CHARTS.ar = new Chart(document.getElementById('chart-ar'), {
    type: 'pie',
    data: {
      labels: slices.map(s => s.label),
      datasets: [{
        data: slices.map(s => s.total),
        backgroundColor: slices.map(s => s.color),
        borderColor: '#FFFFFF',
        borderWidth: 2,
        hoverOffset: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: 0,
      onClick: (evt, elems) => {
        if (elems.length > 0) openArBucketDrawer(slices[elems[0].index]);
      },
      onHover: (evt, elems) => { evt.native.target.style.cursor = elems.length ? 'pointer' : 'default'; },
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16, font: { size: 11, family: 'Inter' } } },
        tooltip: {
          padding: 12,
          callbacks: {
            label: ctx => {
              const s = slices[ctx.dataIndex];
              const pct = fmtPct(s.total / grandTotal * 100);
              return ` ${s.label}: ${fmtRp(s.total)} (${pct})`;
            }
          }
        }
      }
    }
  });

  // Clickable Aging Bucket Cards
  document.getElementById('ar-bucket-cards').innerHTML = slices.map((s, idx) => {
    const pct = s.total / grandTotal * 100;
    const subText = s.isBpjs ? 'Akrual Billing RJ & RI Nov 2026' : `${s.cust_cnt} penjamin &middot; ${s.inv_cnt} invoice`;
    return `
      <button onclick="openArBucketDrawerByIdx(${idx})" class="bucket-card card w-full p-4 text-left cursor-pointer group">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <span class="w-3 h-3 rounded-full shrink-0" style="background-color:${s.color}"></span>
            <div class="min-w-0">
              <div class="text-sm font-bold text-slate-900 truncate">${s.label}</div>
              <div class="text-[11px] text-slate-400 mt-0.5">${subText}</div>
            </div>
          </div>
          <div class="flex items-center gap-3 shrink-0">
            <div class="text-right">
              <div class="num text-sm font-bold text-slate-900">${fmtRp(s.total)}</div>
              <div class="num text-[11px] font-semibold text-slate-500">${fmtPct(pct)}</div>
            </div>
            <span class="text-slate-300 group-hover:text-slate-800 group-hover:translate-x-0.5 transition text-lg leading-none">&rsaquo;</span>
          </div>
        </div>
        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-3">
          <div class="h-full rounded-full" style="width:${Math.max(pct, 2)}%; background-color:${s.color}"></div>
        </div>
      </button>`;
  }).join('');

  // Store active slices for card click
  STATE.activeArSlices = slices;
  renderArTable();
}

function sortArTable(key) {
  if (STATE.arSort.key === key) {
    STATE.arSort.dir = STATE.arSort.dir === 'desc' ? 'asc' : 'desc';
  } else {
    STATE.arSort = { key, dir: key === 'name' ? 'asc' : 'desc' };
  }
  renderArTable();
}

function renderArTable() {
  const incBpjs = document.getElementById('ar-bpjs-toggle').checked;
  const q = (document.getElementById('ar-search')?.value || '').trim().toLowerCase();
  const bf = document.getElementById('ar-bucket-filter')?.value || 'all';
  const baseRows = incBpjs
    ? [{ name: 'BPJS Kesehatan (Billing Nov 2026)', cnt: 1, d30: DATA.bpjs_nov_receivable, d60: 0, d90: 0, total: DATA.bpjs_nov_receivable, isBpjs: true }, ...DATA.ar_customers]
    : [...DATA.ar_customers];

  let list = baseRows.filter(c => {
    if (q && !c.name.toLowerCase().includes(q)) return false;
    if (bf !== 'all' && !(c[bf] > 0)) return false;
    return true;
  });

  const { key, dir } = STATE.arSort;
  list = [...list].sort((a, b) => {
    const cmp = key === 'name' ? a.name.localeCompare(b.name) : (a[key] - b[key]);
    return dir === 'asc' ? cmp : -cmp;
  });

  const tbody = document.getElementById('ar-table-body');
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Tidak ada penjamin yang cocok dengan filter / pencarian.</td></tr>';
    return;
  }
  const sum = (f) => list.reduce((s, x) => s + x[f], 0);
  tbody.innerHTML = list.map(c => {
    const isAgg = !!c.is_aggregate;
    const clickAttr = c.isBpjs
      ? `openArBucketDrawer({ isBpjs: true, label: 'BPJS Kesehatan Nov (0–30 Hr)' })`
      : `openArCustomerDrawer(${DATA.ar_customers.indexOf(c)})`;
    return `
      <tr onclick="${clickAttr}" class="ledger-row cursor-pointer ${c.isBpjs ? 'bg-emerald-50/40' : (isAgg ? 'bg-amber-50/40' : '')}">
        <td class="py-3 px-4 text-left font-semibold ${c.isBpjs ? 'text-emerald-800' : (isAgg ? 'text-amber-900' : 'text-slate-900')}">${c.name}</td>
        <td class="py-3 px-3 text-center num text-slate-600">${c.isBpjs ? 'Klaim' : c.cnt}</td>
        <td class="py-3 px-3 num text-slate-700">${c.d30 ? fmtRp(c.d30) : '-'}</td>
        <td class="py-3 px-3 num text-amber-700">${c.d60 ? fmtRp(c.d60) : '-'}</td>
        <td class="py-3 px-3 num text-rose-700">${c.d90 ? fmtRp(c.d90) : '-'}</td>
        <td class="py-3 px-4 num font-bold text-slate-900">${fmtRp(c.total)}</td>
      </tr>`;
  }).join('') + `
    <tr class="bg-slate-50 font-bold text-slate-900 border-t border-slate-200">
      <td class="py-3 px-4 text-left">Total (${list.length} baris)</td>
      <td class="py-3 px-3 text-center num">${sum('cnt')}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d30'))}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d60'))}</td>
      <td class="py-3 px-3 num">${fmtRp(sum('d90'))}</td>
      <td class="py-3 px-4 num">${fmtRp(sum('total'))}</td>
    </tr>`;
}

function openArCustomerDrawer(idx) {
  const c = DATA.ar_customers[idx];
  if (!c) return;
  const odTot = c.d60 + c.d90;
  const isAgg = !!c.is_aggregate;
  const aggBanner = isAgg ? `
    <div class="card p-4 bg-emerald-50/70 border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="text-xs text-emerald-950">Baris ini adalah gabungan 90 penjamin sisanya. Muat file Excel <strong>GABUNGAN_...V6.xlsx</strong> untuk menampilkan seluruh 105 penjamin beserta semua invoicenya secara utuh.</div>
      <button onclick="closeDrawer(); triggerExcelUpload();" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shrink-0 cursor-pointer">Muat Excel Lengkap</button>
    </div>` : '';
  const body = `
    ${aggBanner}
    <div class="grid grid-cols-3 gap-3">
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Total Piutang</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(c.total)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">0–30 Hari</div><div class="num text-sm font-bold text-emerald-700 mt-1">${fmtRp(c.d30)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">&gt;30 Hari</div><div class="num text-sm font-bold text-rose-600 mt-1">${fmtRp(odTot)}</div></div>
    </div>
    <div class="card overflow-hidden">
      <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Daftar Invoice Terbuka (${c.invs.length} ditampilkan dari ${c.cnt} Invoice)</div>
      <div class="divide-y divide-slate-100">
        ${c.invs.map(inv => `
          <div class="p-4 flex items-start justify-between gap-3 text-xs">
            <div class="min-w-0">
              <div class="font-bold text-slate-900 break-all">${inv.no}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Tgl Invoice: ${inv.tgl}</div>
            </div>
            <div class="text-right shrink-0">
              <div class="num font-bold text-slate-900">${fmtRp(inv.saldo)}</div>
              <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">Umur ${inv.age} hari</span>
            </div>
          </div>`).join('')}
      </div>
    </div>`;
  openDrawer('Drill-Down Penjamin', c.name, 'Posisi per 30 November 2026 · San Medical Centre', body);
}

function openArBucketDrawerByIdx(idx) {
  if (STATE.activeArSlices && STATE.activeArSlices[idx]) {
    openArBucketDrawer(STATE.activeArSlices[idx]);
  }
}

function openArBucketDrawer(s) {
  if (s.isBpjs) {
    const body = `
      <div class="card p-5 space-y-4">
        <div class="flex items-center justify-between">
          <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700">Klaim JKN Baru</span>
          <span class="text-xs text-slate-400">Periode November 2026</span>
        </div>
        <div>
          <div class="text-xs text-slate-500">Total Akrual Klaim BPJS Kesehatan</div>
          <div class="num text-2xl font-bold text-emerald-700 mt-1">${fmtRp(DATA.bpjs_nov_receivable)}</div>
        </div>
        <p class="text-xs text-slate-600 leading-relaxed">
          Berasal dari tagihan billing layanan <strong>Rawat Inap &amp; Rawat Jalan November 2026</strong> di San Medical Centre. Pencairan klaim diperkirakan masuk pada <strong>Januari 2027</strong> dan dapat disimulasikan langsung pengaruhnya terhadap likuiditas pada tab Proyeksi Cashflow.
        </p>
        <button onclick="closeDrawer(); switchTab('cf');" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer">
          Simulasikan Pencairan BPJS di Proyeksi Cashflow &rarr;
        </button>
      </div>`;
    openDrawer('Drill-Down Piutang BPJS', 'BPJS Kesehatan Nov (0–30 Hr)', 'San Medical Centre · Posisi 30 Nov 2026', body);
    return;
  }

  const maxC = Math.max(...s.customers.map(c => c.total), 1);
  const body = `
    <div class="grid grid-cols-3 gap-3">
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Total Kategori</div><div class="num text-sm font-bold text-slate-900 mt-1">${fmtRp(s.total)}</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Jumlah Invoice</div><div class="num text-sm font-bold text-slate-900 mt-1">${s.inv_cnt} Invoice</div></div>
      <div class="card p-3.5"><div class="text-[11px] text-slate-500">Jumlah Penjamin</div><div class="num text-sm font-bold text-slate-900 mt-1">${s.cust_cnt} Penjamin</div></div>
    </div>

    <div class="card p-5 space-y-3.5">
      <div class="text-xs font-bold text-slate-800">Top Penjamin / Asuransi di Kategori Ini</div>
      ${s.customers.map(c => `
        <div class="space-y-1">
          <div class="flex justify-between text-xs gap-2">
            <span class="font-semibold text-slate-800 truncate">${c.name} <span class="text-slate-400 font-normal">(${c.cnt} inv)</span></span>
            <span class="num font-bold text-slate-900 shrink-0">${fmtRp(c.total)}</span>
          </div>
          <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full rounded-full" style="width:${(c.total / maxC * 100).toFixed(1)}%; background-color:${s.color}"></div>
          </div>
        </div>`).join('')}
    </div>

    <div class="card overflow-hidden">
      <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">Daftar Invoice Terbesar di Kategori Ini</div>
      <div class="divide-y divide-slate-100">
        ${s.invs.map(inv => `
          <div class="p-4 flex items-start justify-between gap-3 text-xs">
            <div class="min-w-0">
              <div class="font-bold text-slate-900 break-all">${inv.no}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">${inv.cust} &middot; Tgl: ${inv.tgl}</div>
            </div>
            <div class="text-right shrink-0">
              <div class="num font-bold text-slate-900">${fmtRp(inv.saldo)}</div>
              <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">Umur ${inv.age} hari</span>
            </div>
          </div>`).join('')}
      </div>
    </div>`;

  openDrawer('Drill-Down Aging Piutang', s.label, 'Posisi per 30 November 2026 · San Medical Centre', body);
}

// ============================================================================
// 7. EXCEL IMPORT (SERVER-SIDE) + CSV EXPORT + RESET
// ============================================================================
function triggerExcelUpload() {
  const input = document.getElementById('excel-file-input');
  input.value = '';
  input.click();
}

async function handleExcelUpload(event) {
  const input = event.target;
  const file = input.files && input.files[0];
  if (!file) return;

  const form = new FormData();
  form.append('file', file);

  try {
    const response = await fetch(CONFIG.importUrl, {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN
      },
      body: form
    });
    const json = await response.json().catch(() => ({}));

    if (!response.ok) {
      const message = (json.errors && json.errors.file && json.errors.file[0]) || json.message || 'Gagal memproses file Excel.';
      showToast(message, 'error');
      return;
    }

    applyPayload(json.payload);
    if (STATE.tab === 'ap' && !STATE.tablesOpen.ap) toggleTable('ap');
    if (STATE.tab === 'ar' && !STATE.tablesOpen.ar) toggleTable('ar');
    updateStaticLabels();
    renderAp();
    renderAr();
    showToast(json.message || 'Berhasil memuat data Excel.', 'success');
  } catch (err) {
    showToast('Gagal membaca file Excel: ' + (err.message || err), 'error');
  } finally {
    input.value = '';
  }
}

async function resetExcelAging() {
  try {
    const response = await fetch(CONFIG.resetUrl, {
      method: 'DELETE',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN
      }
    });
    const json = await response.json().catch(() => ({}));

    if (!response.ok) {
      showToast(json.message || 'Gagal mengembalikan data aging.', 'error');
      return;
    }

    applyPayload(json.payload);
    updateStaticLabels();
    renderAp();
    renderAr();
    showToast(json.message || 'Data aging dikembalikan ke ringkasan bawaan.', 'info');
  } catch (err) {
    showToast('Gagal mengembalikan data aging: ' + (err.message || err), 'error');
  }
}

function exportAgingCsv(type) {
  const filename = type === 'ap'
    ? 'Aging_Hutang_San_Medical_Centre.csv'
    : 'Aging_Piutang_San_Medical_Centre.csv';
  let url = type === 'ap' ? CONFIG.exportApUrl : CONFIG.exportArUrl;

  if (type === 'ar' && document.getElementById('ar-bpjs-toggle').checked) {
    url += '?bpjs=1';
  }

  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  showToast('File CSV berhasil diunduh: ' + filename, 'info');
}

// ============================================================================
// 8. GLOBAL HANDLERS (for inline Blade event attributes) & INITIALIZATION
// ============================================================================
Object.assign(window, {
  switchTab,
  toggleTable,
  openDrawer,
  closeDrawer,
  setLrPeriod,
  renderLabaRugi,
  openLrMonthDrawer,
  openLrRowDrawer,
  setCfKiMode,
  setCfHorizon,
  resetCfSliders,
  renderCashflow,
  openCfMonthDrawer,
  renderAp,
  sortApTable,
  renderApTable,
  openApVendorDrawer,
  openApBucketDrawer,
  renderAr,
  sortArTable,
  renderArTable,
  openArCustomerDrawer,
  openArBucketDrawer,
  openArBucketDrawerByIdx,
  triggerExcelUpload,
  handleExcelUpload,
  resetExcelAging,
  exportAgingCsv
});

function initDashboard() {
  updateStaticLabels();
  renderLabaRugi();
}

if (document.readyState === 'complete') {
  initDashboard();
} else {
  window.addEventListener('load', initDashboard);
}
