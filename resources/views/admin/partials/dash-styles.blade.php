<style>
.dash .panel { padding: .65rem .75rem; }
.dash .panel-head { margin-bottom: .45rem; }
.dash-filters { padding: .55rem .7rem; }
.dash-filters-row {
  display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem;
}
.dash-period-tabs { display: inline-flex; flex-wrap: wrap; gap: .2rem; background: #f1f5f9; padding: .2rem; border-radius: 9px; }
.dash-period-tab {
  margin: 0; padding: .28rem .6rem; border-radius: 7px; font-size: .74rem; font-weight: 700;
  color: #64748b; cursor: pointer; user-select: none;
}
.dash-period-tab input { position: absolute; opacity: 0; pointer-events: none; }
.dash-period-tab.is-active { background: #fff; color: #0f172a; box-shadow: 0 1px 2px rgba(15,23,42,.08); }
.dash-filter-fields { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; }
.dash-custom-fields { display: flex; gap: .4rem; flex-wrap: wrap; }
.dash-filter-meta {
  margin-left: auto; display: flex; flex-wrap: wrap; gap: .35rem .75rem;
  color: #64748b; font-size: .74rem; font-weight: 600;
}
.dash-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: .5rem;
}
.dash-kpi {
  display: flex; flex-direction: column; justify-content: space-between; gap: .25rem;
  text-decoration: none; color: inherit;
  background: var(--panel); border: 1px solid var(--line); border-radius: 10px;
  padding: .55rem .7rem; min-height: 78px;
  transition: border-color .15s ease, box-shadow .15s ease;
}
.dash-kpi:hover { border-color: #93c5fd; box-shadow: 0 4px 12px rgba(37,99,235,.08); }
.dash-kpi.is-active { border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,.14); }
.dash-kpi-top { display: flex; justify-content: space-between; align-items: center; color: #64748b; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
.dash-kpi-top i { color: #3b82f6; font-size: .75rem; }
.dash-kpi-body { display: flex; align-items: flex-end; justify-content: space-between; gap: .5rem; }
.dash-kpi strong { display: block; font-size: 1.35rem; line-height: 1; color: #0f172a; }
.dash-kpi-meta { display: flex; flex-direction: column; align-items: flex-end; gap: .05rem; color: #64748b; font-size: .7rem; font-weight: 600; line-height: 1.2; text-align: right; }
.dash-strip {
  display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .45rem;
}
.dash-filter-meta a { color: #2563eb; font-weight: 700; text-decoration: none; }
.dash-filter-meta a:hover { text-decoration: underline; }
.dash-spotlight-name { font-size: 1.15rem; font-weight: 800; color: #0f172a; line-height: 1.25; }
.dash-spotlight-meta {
  display: flex; flex-wrap: wrap; gap: .35rem 1rem; margin-top: .4rem;
  color: #64748b; font-size: .78rem; font-weight: 600;
}
.dash-spotlight-meta strong { color: #0f172a; font-size: .95rem; }
.dash-rank { color: #94a3b8; font-weight: 800; width: 1.5rem; }
.dash-strip-item {
  background: #f8fbff; border: 1px solid #e2e8f0; border-radius: 8px; padding: .4rem .55rem;
  display: flex; align-items: baseline; gap: .35rem; flex-wrap: wrap;
}
.dash-strip-item em { font-style: normal; color: #64748b; font-size: .66rem; font-weight: 700; text-transform: uppercase; }
.dash-strip-item strong { font-size: .95rem; color: #0f172a; }
.dash-strip-item small { color: #94a3b8; font-size: .68rem; }
.dash-muted { color: #94a3b8; font-size: .72rem; }
.dash-chart-wrap { position: relative; height: 220px; }
.dash-status-list { display: grid; gap: .4rem; }
.dash-status-row strong { font-size: .74rem; }
.dash-bar { height: 5px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: .2rem; }
.dash-bar span { display: block; height: 100%; background: linear-gradient(90deg, #60a5fa, #2563eb); border-radius: inherit; }
.dash-pay-row {
  display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: .4rem;
  border-top: 1px solid var(--line); margin-top: .65rem; padding-top: .65rem;
}
.dash-pay-row > div { background: #f8fafc; border-radius: 8px; padding: .4rem .5rem; }
.dash-pay-row em { display: block; font-style: normal; color: #64748b; font-size: .64rem; font-weight: 700; text-transform: uppercase; }
.dash-pay-row strong { display: block; font-size: .9rem; }
.dash-pay-row small { color: #94a3b8; font-size: .7rem; }
.dash-table { width: 100%; }
.dash-table thead th { white-space: nowrap; font-size: .7rem; color: #475569; text-transform: uppercase; letter-spacing: .03em; }
.dash .dash-table > :not(caption) > * > * { padding: .35rem .45rem; }
.dash-table-scroll { max-height: 320px; overflow: auto; }
@media (max-width: 1200px) {
  .dash-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .dash-strip { grid-template-columns: repeat(2, minmax(0,1fr)); }
}
@media (max-width: 768px) {
  .dash-filter-meta { margin-left: 0; width: 100%; }
  .dash-kpi-grid { grid-template-columns: 1fr 1fr; }
  .dash-chart-wrap { height: 180px; }
  .dash-pay-row { grid-template-columns: 1fr; }
}
</style>
