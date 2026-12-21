<?php

namespace App\Actions\Programs;

final class ArchiveProgram extends ProgramTransition
{
    public const ABILITY = 'archive';

    public const FROM = 'completed';

    protected const TO = 'archived';

    protected const EVENT = 'program.archived';

    public const REASON_LABEL = 'pengarsipan';

    protected const INVALID_STATUS = 'Hanya program berstatus selesai yang dapat diarsipkan.';
}
