<?php

namespace Tests\Unit;

use App\Filament\Shared\Tables\GrowthObservationAuditTrail;
use App\Models\GrowthObservation;
use PHPUnit\Framework\TestCase;

class GrowthObservationAuditTrailTest extends TestCase
{
    public function test_empty_history_keeps_the_existing_message(): void
    {
        $observation = $this->createStub(GrowthObservation::class);
        $observation->method('getAuditSummary')->willReturn([]);

        $this->assertSame(
            '<p class="text-xs text-gray-500 italic">Belum ada riwayat audit tercatat.</p>',
            GrowthObservationAuditTrail::render($observation)->toHtml(),
        );
    }

    public function test_history_preserves_order_labels_and_escaped_text(): void
    {
        $observation = $this->createStub(GrowthObservation::class);
        $observation->method('getAuditSummary')->willReturn([
            [
                'actor' => 'A & B',
                'role' => 'field_staff',
                'time' => '01 Jun 2026 09:00:00',
                'action' => 'Pengamatan Diajukan',
                'note' => null,
                'changes' => null,
            ],
            [
                'actor' => 'Pengelola',
                'role' => 'manager',
                'time' => '02 Jun 2026 09:00:00',
                'action' => 'Koreksi Data Tercatat',
                'note' => '<b>Hasil pengukuran ulang</b>',
                'changes' => [
                    'condition' => ['from' => 'healthy', 'to' => 'needs_recovery'],
                    'height_cm' => ['from' => '180.00', 'to' => '195.50'],
                ],
            ],
        ]);

        $html = GrowthObservationAuditTrail::render($observation)->toHtml();

        $this->assertStringContainsString('A &amp; B (field_staff)', $html);
        $this->assertStringContainsString('Pengamatan Diajukan', $html);
        $this->assertStringContainsString('Koreksi Data Tercatat', $html);
        $this->assertLessThan(strpos($html, 'Koreksi Data Tercatat'), strpos($html, 'Pengamatan Diajukan'));
        $this->assertStringContainsString('&lt;b&gt;Hasil pengukuran ulang&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Hasil pengukuran ulang</b>', $html);
        $this->assertStringContainsString('Kondisi: Baik / Sehat -> Perlu Pemulihan', $html);
        $this->assertStringContainsString('Tinggi (cm): 180.00 -> 195.50', $html);
    }
}
