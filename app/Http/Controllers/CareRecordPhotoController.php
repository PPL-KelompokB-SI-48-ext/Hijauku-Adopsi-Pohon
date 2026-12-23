<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\StreamsPrivatePhoto;
use App\Models\CareRecord;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CareRecordPhotoController extends Controller
{
    use StreamsPrivatePhoto;

    /**
     * Melayani berkas foto bukti realisasi perawatan dari disk privat.
     * Otorisasi ditegakkan melalui CareRecordPolicy::downloadPhoto.
     */
    public function __invoke(Request $request, CareRecord $record): StreamedResponse
    {
        return $this->streamPrivatePhoto(
            $record,
            $record->photo_path,
            'Tidak ada foto bukti untuk realisasi perawatan ini.',
            preview: $request->boolean('preview'),
        );
    }
}
