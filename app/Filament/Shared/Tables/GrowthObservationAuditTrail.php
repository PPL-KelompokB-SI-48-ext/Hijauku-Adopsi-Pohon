<?php

namespace App\Filament\Shared\Tables;

use App\Models\GrowthObservation;
use Illuminate\Support\HtmlString;

final class GrowthObservationAuditTrail
{
    /**
     * Render riwayat audit dan rincian perubahan pengamatan untuk modal detail.
     */
    public static function render(GrowthObservation $record): HtmlString
    {
        $logs = $record->getAuditSummary();
        if (empty($logs)) {
            return new HtmlString('<p class="text-xs text-gray-500 italic">Belum ada riwayat audit tercatat.</p>');
        }

        $fieldLabels = [
            'observed_on' => 'Tanggal',
            'height_cm' => 'Tinggi (cm)',
            'diameter_cm' => 'Diameter (cm)',
            'condition' => 'Kondisi',
        ];

        $html = '<div class="space-y-2 mt-1">';
        foreach ($logs as $log) {
            $noteHtml = $log['note']
                ? '<div class="text-xs mt-1 text-gray-600 bg-gray-50 p-2 rounded border border-gray-100"><strong>Catatan / Alasan:</strong> '.e($log['note']).'</div>'
                : '';

            $changesHtml = '';
            if (! empty($log['changes']) && is_array($log['changes'])) {
                $parts = [];
                foreach ($log['changes'] as $field => $diff) {
                    $label = $fieldLabels[$field] ?? $field;
                    $from = $field === 'condition'
                        ? GrowthObservation::conditionLabel((string) ($diff['from'] ?? '-'))
                        : (string) ($diff['from'] ?? '-');
                    $to = $field === 'condition'
                        ? GrowthObservation::conditionLabel((string) ($diff['to'] ?? '-'))
                        : (string) ($diff['to'] ?? '-');
                    $parts[] = e($label).': '.e($from).' -> '.e($to);
                }
                if ($parts !== []) {
                    $changesHtml = '<div class="text-xs mt-1 text-gray-600"><strong>Perubahan data:</strong> '.implode('; ', $parts).'</div>';
                }
            }

            $html .= sprintf(
                '<div class="p-2.5 rounded-lg border border-gray-200 bg-white text-xs">
                    <div class="flex items-center justify-between text-gray-500 mb-1">
                        <span class="font-medium text-gray-700">%s (%s)</span>
                        <span>%s</span>
                    </div>
                    <div class="font-semibold text-gray-800">%s</div>
                    %s
                    %s
                </div>',
                e($log['actor']),
                e($log['role']),
                e($log['time']),
                e($log['action']),
                $noteHtml,
                $changesHtml,
            );
        }
        $html .= '</div>';

        return new HtmlString($html);
    }
}
