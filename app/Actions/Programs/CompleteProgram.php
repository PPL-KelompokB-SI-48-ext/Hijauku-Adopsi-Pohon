<?php

namespace App\Actions\Programs;

use App\Models\Program;
use Illuminate\Validation\ValidationException;

final class CompleteProgram extends ProgramTransition
{
    public const ABILITY = 'complete';

    public const FROM = 'active';

    protected const TO = 'completed';

    protected const EVENT = 'program.completed';

    public const REASON_LABEL = 'penyelesaian';

    protected const INVALID_STATUS = 'Hanya program berstatus aktif yang dapat diselesaikan.';

    protected function prepare(Program $program): void
    {
        if (! $program->canBeCompleted()) {
            throw ValidationException::withMessages([
                'ends_on' => 'Penyelesaian memerlukan periode yang valid dan tanggal akhir yang sudah tercapai.',
            ]);
        }
    }
}
