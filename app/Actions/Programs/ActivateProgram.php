<?php

namespace App\Actions\Programs;

use App\Models\Program;

final class ActivateProgram extends ProgramTransition
{
    public const ABILITY = 'activate';

    public const FROM = 'draft';

    protected const TO = 'active';

    protected const EVENT = 'program.activated';

    public const REASON_LABEL = 'aktivasi';

    protected const INVALID_STATUS = 'Hanya program berstatus draf yang dapat diaktifkan.';

    protected function prepare(Program $program): void
    {
        $program->fill(ProgramData::validated([
            'name' => $program->name,
            'objective' => $program->objective,
            'starts_on' => $program->starts_on?->toDateString(),
            'ends_on' => $program->ends_on?->toDateString(),
        ], activating: true));
    }
}
