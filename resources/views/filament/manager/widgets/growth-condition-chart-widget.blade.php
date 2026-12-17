<x-filament-widgets::widget>
    <style>
        .m15-condition-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgb(15 23 42 / 4%);
            overflow: hidden;
        }

        .m15-condition-header {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .m15-condition-title {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
            color: #0f172a;
        }

        .m15-condition-subtitle {
            margin: 2px 0 0;
            font-size: 12px;
            color: #64748b;
        }

        .m15-condition-total {
            font-size: 12px;
            font-weight: 500;
            background: #f1f5f9;
            color: #475569;
            padding: 4px 10px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .m15-condition-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .m15-condition-row {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .m15-condition-row-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
        }

        .m15-condition-label-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .m15-condition-dot {
            width: 10px;
            height: 10px;
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .m15-condition-label {
            font-weight: 500;
            color: #334155;
        }

        .m15-condition-metric {
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
        }

        .m15-condition-percent {
            font-weight: 400;
            color: #64748b;
        }

        .m15-condition-track {
            width: 100%;
            height: 8px;
            background: #f1f5f9;
            border-radius: 9999px;
            overflow: hidden;
        }

        .m15-condition-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        .m15-condition-footer {
            padding: 12px 20px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            font-size: 12px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .m15-condition-footer-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            color: #94a3b8;
        }
    </style>

    <div class="m15-condition-card">
        <div class="m15-condition-header">
            <div>
                <h2 class="m15-condition-title">Kondisi Pohon Terpantau</h2>
                <p class="m15-condition-subtitle">Grafik Kondisi Fisik Pohon (Non-SDG) - Distribusi status verifikasi fisik</p>
            </div>
            <span class="m15-condition-total">Total: {{ $totalTrees }} Pohon</span>
        </div>

        <div class="m15-condition-body">
            @foreach ($items as $item)
                <div class="m15-condition-row">
                    <div class="m15-condition-row-top">
                        <div class="m15-condition-label-wrap">
                            <span class="m15-condition-dot" style="background-color: {{ $item['color'] }};"></span>
                            <span class="m15-condition-label">{{ $item['label'] }}</span>
                        </div>
                        <div class="m15-condition-metric">
                            {{ $item['count'] }} <span class="m15-condition-percent">Pohon ({{ number_format($item['percentage'], 1) }}%)</span>
                        </div>
                    </div>
                    <div class="m15-condition-track">
                        <div class="m15-condition-fill" style="width: {{ $item['percentage'] }}%; background-color: {{ $item['color'] }};"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="m15-condition-footer">
            <svg class="m15-condition-footer-icon" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <span>{{ $disclaimer }}</span>
        </div>
    </div>
</x-filament-widgets::widget>
