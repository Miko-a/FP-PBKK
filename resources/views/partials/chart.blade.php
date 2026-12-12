{{-- Grafik batang penjualan per hari (FR-34). Param: $id, $series (label => nilai) --}}
<canvas id="{{ $id }}" height="110" aria-label="Grafik penjualan per hari" role="img"></canvas>
@once
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    @endpush
@endonce
@push('scripts')
<script>
    new Chart(document.getElementById(@json($id)), {
        type: 'bar',
        data: {
            labels: @json(array_keys($series)),
            datasets: [{ data: @json(array_values($series)), backgroundColor: '#e8590c', borderRadius: 6, maxBarThickness: 36 }],
        },
        options: {
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => 'Rp' + c.parsed.y.toLocaleString('id-ID') } },
            },
            scales: {
                y: { beginAtZero: true, ticks: { callback: (v) => 'Rp' + (v >= 1000 ? (v / 1000).toLocaleString('id-ID') + 'rb' : v) }, grid: { color: '#f1ebe5' } },
                x: { grid: { display: false } },
            },
        },
    });
</script>
@endpush
