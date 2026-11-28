<?php

namespace App\Http\Controllers;

use App\Models\MedicalDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MedicalDocumentController extends Controller
{
    public function show(MedicalDocument $medicalDocument)
    {
        abort_unless(
            (int) $medicalDocument->cabinet_id === (int) Auth::user()->fkidcabinet,
            404
        );
        abort_unless(Storage::disk('local')->exists($medicalDocument->storage_path), 404);

        return Storage::disk('local')->response(
            $medicalDocument->storage_path,
            $medicalDocument->original_name,
            ['Content-Type' => $medicalDocument->mime_type],
            str_starts_with($medicalDocument->mime_type, 'image/') ? 'inline' : 'attachment'
        );
    }
}
