@extends('layouts.admin')
@section('title', 'Reports')
@section('page_icon', 'fa-solid fa-chart-column')
@section('page_title', 'Reports')
@section('page_subtitle', 'Article, retailer, and brand · '.$filters['label'])

@php
    $period = $filters['period'];
    $money = fn ($n) => \App\Support\Money::inr($n);
    $query = request()->only(['period', 'date', 'from', 'to']);
    $statusClass = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'shipped' => 'primary',
        'dispatched' => 'primary',
        'in_transit' => 'primary',
        'out_for_delivery' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'paid' => 'success',
        'unpaid' => 'warning',
        'refunded' => 'secondary',
    ];
@endphp

@section('content')
<div class="dash">
    @include('admin.partials.dash-filters', [
        'filterRoute' => route('admin.reports'),
        'resetRoute' => route('admin.reports'),
        'metaLink' => [
            'url' => route('admin.dashboard', $query),
            'label' => 'Dashboard',
        ],
    ])

    <div class="report-kpi-grid mb-2">
        <div class="dash-kpi">
            <div class="dash-kpi-top"><span>Orders</span><i class="fa-solid fa-receipt"></i></div>
            <div class="dash-kpi-body"><strong>{{ $rangeStats['orders'] }}</strong></div>
        </div>
        <div class="dash-kpi">
            <div class="dash-kpi-top"><span>Pairs</span><i class="fa-solid fa-shoe-prints"></i></div>
            <div class="dash-kpi-body"><strong>{{ $rangeStats['pairs'] }}</strong></div>
        </div>
        <div class="dash-kpi">
            <div class="dash-kpi-top"><span>Value</span><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div class="dash-kpi-body"><strong>{{ $money($rangeStats['revenue']) }}</strong></div>
        </div>
        <div class="dash-kpi">
            <div class="dash-kpi-top"><span>Articles</span><i class="fa-solid fa-barcode"></i></div>
            <div class="dash-kpi-body"><strong>{{ $articleReport->count() }}</strong></div>
        </div>
        <div class="dash-kpi">
            <div class="dash-kpi-top"><span>Retailers</span><i class="fa-solid fa-store"></i></div>
            <div class="dash-kpi-body"><strong>{{ $shopReport->count() }}</strong></div>
        </div>
        <div class="dash-kpi">
            <div class="dash-kpi-top"><span>Brands</span><i class="fa-solid fa-tags"></i></div>
            <div class="dash-kpi-body"><strong>{{ $brandReport->count() }}</strong></div>
        </div>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-lg-6">
            <div class="panel dash-spotlight h-100">
                <div class="panel-head"><h2><i class="fa-solid fa-shoe-prints"></i> Top article</h2></div>
                @if($topArticle)
                    <div class="dash-spotlight-name">{{ $topArticle->article }}</div>
                    @if($topArticle->brand && $topArticle->brand !== '—')
                        <div class="dash-muted">{{ $topArticle->brand }}</div>
                    @endif
                    <div class="dash-spotlight-meta">
                        <span><strong>{{ $topArticle->pairs }}</strong> pairs</span>
                        <span><strong>{{ $topArticle->orders }}</strong> orders</span>
                        <span><strong>{{ $money($topArticle->value) }}</strong></span>
                    </div>
                @else
                    <div class="text-muted small">No article sales in this period.</div>
                @endif
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel dash-spotlight h-100">
                <div class="panel-head"><h2><i class="fa-solid fa-store"></i> Top retailer</h2></div>
                @if($topRetailer)
                    <div class="dash-spotlight-name">{{ $topRetailer->shop_name }}</div>
                    <div class="dash-spotlight-meta">
                        <span><strong>{{ $topRetailer->orders }}</strong> orders</span>
                        <span><strong>{{ $topRetailer->pairs }}</strong> pairs</span>
                        <span><strong>{{ $money($topRetailer->value) }}</strong></span>
                    </div>
                @else
                    <div class="text-muted small">No retailer orders in this period.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-2 mb-2">
        <div class="col-xl-8 col-lg-7">
            <div class="panel h-100">
                <div class="panel-head">
                    <h2><i class="fa-solid fa-chart-area"></i> Trend</h2>
                    <span class="dash-muted">Orders, pairs, value</span>
                </div>
                <div class="dash-chart-wrap">
                    <canvas id="dashTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-5">
            <div class="panel h-100">
                <div class="panel-head"><h2><i class="fa-solid fa-signal"></i> Status and payment</h2></div>
                <div class="dash-status-list">
                    @forelse($statusBreakdown as $row)
                        @php $pct = $rangeStats['orders'] > 0 ? round(($row->count / max(1, $rangeStats['orders'])) * 100) : 0; @endphp
                        <div class="dash-status-row">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="badge text-bg-{{ $statusClass[$row->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span>
                                <strong>{{ $row->count }} · {{ $pct }}%</strong>
                            </div>
                            <div class="dash-bar"><span style="width: {{ $pct }}%"></span></div>
                        </div>
                    @empty
                        <div class="text-muted small">No status rows in this period.</div>
                    @endforelse
                </div>
                @if($paymentBreakdown->isNotEmpty())
                <div class="dash-pay-row">
                    @foreach($paymentBreakdown as $pay)
                        <div>
                            <em>{{ ucfirst($pay->status) }}</em>
                            <strong>{{ $pay->count }}</strong>
                            <small>{{ $money($pay->amount) }}</small>
                        </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="panel mb-2 report-table-wrap">
        <div class="panel-head"><h2><i class="fa-solid fa-shoe-prints"></i> Article wise</h2></div>
        <table class="table table-sm align-middle mb-0 dash-table" id="reportArticles">
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Brand</th>
                    <th>Orders</th>
                    <th>Pairs</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
            @forelse($articleReport as $row)
                <tr>
                    <td class="fw-semibold">{{ $row->article }}</td>
                    <td>{{ $row->brand }}</td>
                    <td data-order="{{ $row->orders }}">{{ $row->orders }}</td>
                    <td data-order="{{ $row->pairs }}"><strong>{{ $row->pairs }}</strong></td>
                    <td data-order="{{ $row->value }}">{{ $money($row->value) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No article sales in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel mb-2 report-table-wrap">
        <div class="panel-head"><h2><i class="fa-solid fa-store"></i> Retailer wise</h2></div>
        <table class="table table-sm align-middle mb-0 dash-table" id="reportRetailers">
            <thead>
                <tr>
                    <th>Retailer</th>
                    <th>Orders</th>
                    <th>Pairs</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
            @forelse($shopReport as $row)
                <tr>
                    <td class="fw-semibold">{{ $row->shop_name }}</td>
                    <td data-order="{{ $row->orders }}">{{ $row->orders }}</td>
                    <td data-order="{{ $row->pairs }}"><strong>{{ $row->pairs }}</strong></td>
                    <td data-order="{{ $row->value }}">{{ $money($row->value) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted">No retailer orders in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="panel report-table-wrap">
        <div class="panel-head"><h2><i class="fa-solid fa-tags"></i> Brand wise</h2></div>
        <table class="table table-sm align-middle mb-0 dash-table" id="reportBrands">
            <thead>
                <tr>
                    <th>Brand</th>
                    <th>Orders</th>
                    <th>Pairs</th>
                    <th>Shops</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
            @forelse($brandReport as $row)
                <tr>
                    <td class="fw-semibold">{{ $row->name }}</td>
                    <td data-order="{{ $row->orders }}">{{ $row->orders }}</td>
                    <td data-order="{{ $row->pairs }}"><strong>{{ $row->pairs }}</strong></td>
                    <td data-order="{{ $row->shops }}">{{ $row->shops }}</td>
                    <td data-order="{{ $row->value }}">{{ $money($row->value) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">No brand sales in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('styles')
@include('admin.partials.dash-styles')
<style>
.report-kpi-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: .5rem;
}
.report-table-wrap .dataTables_wrapper { font-size: .82rem; }
.report-table-wrap .dataTables_filter input,
.report-table-wrap .dataTables_length select {
  font-size: .78rem;
  padding: .2rem .4rem;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
}
@media (max-width: 1200px) {
  .report-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
  .report-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
</style>
@endpush

@push('scripts')
<script>
(() => {
  const ctx = document.getElementById('dashTrendChart');
  if (ctx && window.Chart) {
    const inr = (v) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(Number(v) || 0);
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($chartLabels),
        datasets: [
          { label: 'Orders', data: @json($chartOrders), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.12)', fill: true, tension: .35, yAxisID: 'y' },
          { label: 'Pairs', data: @json($chartPairs), borderColor: '#0ea5e9', backgroundColor: 'transparent', tension: .35, yAxisID: 'y' },
          { label: 'Value', data: @json($chartRevenue), borderColor: '#16a34a', backgroundColor: 'transparent', borderDash: [5, 4], tension: .35, yAxisID: 'y1' }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,.2)' } },
          y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: (v) => inr(v) } },
          x: { grid: { display: false } }
        }
      }
    });
  }
})();
</script>
<script>
(() => {
  if (!window.jQuery || !$.fn.DataTable) return;
  const opts = {
    pageLength: 25,
    language: { search: '', searchPlaceholder: 'Search...' },
    columnDefs: [],
  };
  const articles = document.querySelector('#reportArticles tbody tr td[colspan]');
  const retailers = document.querySelector('#reportRetailers tbody tr td[colspan]');
  const brands = document.querySelector('#reportBrands tbody tr td[colspan]');
  if (!articles) $('#reportArticles').DataTable(Object.assign({}, opts, { order: [[3, 'desc']] }));
  if (!retailers) $('#reportRetailers').DataTable(Object.assign({}, opts, { order: [[2, 'desc']] }));
  if (!brands) $('#reportBrands').DataTable(Object.assign({}, opts, { order: [[2, 'desc']] }));
})();
</script>
@endpush
