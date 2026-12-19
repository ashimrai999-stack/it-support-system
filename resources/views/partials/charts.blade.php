<div class="row g-3 mb-4">
    @if (isset($charts['status']))
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header">Tickets by status</div>
                <div class="card-body"><canvas id="chartStatus"></canvas></div>
            </div>
        </div>
    @endif

    @if (isset($charts['priority']))
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header">Tickets by priority</div>
                <div class="card-body"><canvas id="chartPriority"></canvas></div>
            </div>
        </div>
    @endif

    @if (isset($charts['monthly']))
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header">Created per month (last 6)</div>
                <div class="card-body"><canvas id="chartMonthly"></canvas></div>
            </div>
        </div>
    @endif

    @if (isset($charts['category']))
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Tickets by category</div>
                <div class="card-body"><canvas id="chartCategory"></canvas></div>
            </div>
        </div>
    @endif

    @if (isset($charts['branch']))
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Tickets by branch</div>
                <div class="card-body"><canvas id="chartBranch"></canvas></div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded. Check resources/js/app.js and restart npm run dev.');
        return;
    }

    const charts = @json($charts);

    const defs = {
        chartStatus:   ['status', 'doughnut'],
        chartPriority: ['priority', 'bar'],
        chartMonthly:  ['monthly', 'line'],
        chartCategory: ['category', 'bar'],
        chartBranch:   ['branch', 'bar'],
    };

    Object.entries(defs).forEach(function ([id, [key, type]]) {
        const el = document.getElementById(id);
        const c = charts[key];
        if (!el || !c) return;

        new Chart(el, {
            type: type,
            data: {
                labels: c.labels,
                datasets: [{
                    label: 'Tickets',
                    data: c.data,
                    backgroundColor: c.colors,
                    borderColor: type === 'line' ? '#0d6efd' : undefined,
                    tension: 0.3,
                    fill: type === 'line',
                }],
            },
            options: {
                plugins: { legend: { display: type === 'doughnut' } },
                scales: type === 'doughnut' ? {} : {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    });
});
</script>
@endpush