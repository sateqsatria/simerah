@php
    $count = count($summaryABT);
@endphp

<div class="w-full min-w-0 overflow-x-auto py-3">

    <div class="grid gap-6 w-full" style="grid-template-columns: repeat({{ max($count, 1) }}, minmax(0, 1fr));">

        @foreach ($summaryABT as $commodity)
            @php
                $progress = $commodity['progress'];

                if ($progress < 50) {
                    $progressColor = 'bg-red-500';
                } elseif ($progress < 75) {
                    $progressColor = 'bg-yellow-400';
                } else {
                    $progressColor = 'bg-green-500';
                }
            @endphp

            <div class="dashboard-card w-full min-w-0">

                <div class="flex items-center justify-between">
                    <h2 class="dashboard-card-title">
                        {{ $commodity['name'] }}
                    </h2>

                    <img src="{{ asset($commodity['icon']) }}" class="h-20 w-20">
                </div>

                <div class="mt-6">
                    <p class="dashboard-card-label">Target</p>
                    <h3 class="dashboard-card-value">
                        {{ $commodity['target'] }}
                    </h3>
                </div>

                <div class="mt-5">
                    <p class="dashboard-card-label">Realisasi</p>
                    <h3 class="dashboard-card-value-success">
                        {{ $commodity['realisasi'] }}
                    </h3>
                </div>

                <div class="mt-6">
                    <div class="mb-2 flex justify-between">
                        <span class="dashboard-card-label">Progress</span>
                        <span class="font-semibold">{{ $progress }}%</span>
                    </div>

                    <div class="dashboard-progress">
                        <div class="dashboard-progress-fill {{ $progressColor }}"
                            style="width: {{ min($progress, 100) }}%">
                        </div>
                    </div>
                </div>

            </div>
        @endforeach

    </div>
</div>
