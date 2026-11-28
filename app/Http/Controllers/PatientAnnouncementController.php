<?php

namespace App\Http\Controllers;

use App\Models\PatientAnnouncement;
use Illuminate\Http\Request;

class PatientAnnouncementController extends Controller
{
    public function current(Request $request)
    {
        $query = PatientAnnouncement::where(
            'cabinet_id',
            (int) config('appointments.public_cabinet_id', 1)
        )->where('published_at', '<=', now())
            ->where(function ($expires) {
                $expires->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });

        $token = trim((string) $request->query('announcement'));
        if ($token !== '') {
            $query->where('token', $token);
        }

        $announcement = $query->latest('published_at')->first();
        if (!$announcement) {
            return response()->noContent();
        }

        return response()->json([
            'id' => $announcement->token,
            'title' => $announcement->title,
            'body' => $announcement->body,
            'imageUrl' => $announcement->image_url,
            'videoUrl' => $announcement->video_url,
            'videoEmbedUrl' => $announcement->video_embed_url,
            'publishedAt' => $announcement->published_at?->toIso8601String(),
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
