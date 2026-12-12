<ul class="nav nav-pills">
    @foreach (\App\Services\ReportService::PERIODS as $key => $label)
        <li class="nav-item"><a class="nav-link {{ $period === $key ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['period' => $key]) }}">{{ $label }}</a></li>
    @endforeach
</ul>
