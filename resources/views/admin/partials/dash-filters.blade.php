@php
    $filterRoute = $filterRoute ?? route('admin.dashboard');
    $resetRoute = $resetRoute ?? $filterRoute;
@endphp
<form method="GET" action="{{ $filterRoute }}" class="dash-filters panel mb-2">
    <div class="dash-filters-row">
        <div class="dash-period-tabs" role="group" aria-label="Period">
            @foreach([
                'today' => 'Today',
                'week' => 'Weekly',
                'month' => 'Monthly',
                'day' => 'Daily',
                'custom' => 'Custom',
            ] as $key => $label)
                <label class="dash-period-tab {{ $period === $key ? 'is-active' : '' }}">
                    <input type="radio" name="period" value="{{ $key }}" @checked($period === $key)>
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <div class="dash-filter-fields">
            <div class="dash-day-field {{ $period === 'day' ? '' : 'd-none' }}" data-dash-day>
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $filters['date'] }}" title="Date">
            </div>
            <div class="dash-custom-fields {{ $period === 'custom' ? '' : 'd-none' }}" data-dash-custom>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from_date'] }}" title="From">
                <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to_date'] }}" title="To">
            </div>
            <button class="btn btn-sm btn-primary" type="submit">Apply</button>
            <a href="{{ $resetRoute }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
        <div class="dash-filter-meta">
            <span>{{ $filters['label'] }}</span>
            <span>{{ $rangeStats['orders'] }} orders · {{ $rangeStats['pairs'] }} pairs · {{ $money($rangeStats['revenue']) }}</span>
            @isset($metaLink['url'])
                <a href="{{ $metaLink['url'] }}">{{ $metaLink['label'] }}</a>
            @endisset
        </div>
    </div>
</form>

@once
    @push('scripts')
    <script>
    (() => {
      document.querySelectorAll('.dash-filters').forEach((form) => {
        const dayField = form.querySelector('[data-dash-day]');
        const customFields = form.querySelector('[data-dash-custom]');
        form.querySelectorAll('input[name="period"]').forEach((input) => {
          input.addEventListener('change', () => {
            const value = input.value;
            dayField?.classList.toggle('d-none', value !== 'day');
            customFields?.classList.toggle('d-none', value !== 'custom');
            form.querySelectorAll('.dash-period-tab').forEach((tab) => tab.classList.remove('is-active'));
            input.closest('.dash-period-tab')?.classList.add('is-active');
            if (value === 'today' || value === 'week' || value === 'month') {
              form.requestSubmit();
            }
          });
        });
      });
    })();
    </script>
    @endpush
@endonce
