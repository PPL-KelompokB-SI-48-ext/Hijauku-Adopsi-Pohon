<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\StreamsPrivatePhoto;
use App\Models\GrowthObservation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrowthObservationPhotoController extends Controller
{
    use StreamsPrivatePhoto;

    /**
     * Melayani berkas foto bukti pengamatan pertumbuhan dari disk privat.
     * Otorisasi ditegakkan melalui GrowthObservationPolicy::downloadPhoto.
     */
    public function __invoke(Request $request, GrowthObservation $observation): StreamedResponse
    {
        return $this->streamPrivatePhoto(
            $observation,
            $observation->photo_path,
            'Tidak ada foto bukti untuk pengamatan ini.',
        );
    }
}
