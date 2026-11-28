<?php

namespace App\Http\Livewire;

use App\Models\PatientAnnouncement;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class PatientAnnouncementManager extends Component
{
    use WithFileUploads;

    public $title = '';
    public $body = '';
    public $expiresAt = '';
    public $image;
    public $videoUrl = '';

    public function boot(): void
    {
        abort_unless(Auth::check() && Auth::user()->isDocteurProprietaire(), 403);
    }

    public function mount(): void
    {
        $this->expiresAt = now()->addDays(7)->format('Y-m-d\TH:i');
    }

    public function sendAnnouncement(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:1500'],
            'expiresAt' => ['nullable', 'date', 'after:now'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'videoUrl' => [
                'nullable',
                'url',
                'max:2048',
                function ($attribute, $value, $fail) {
                    if ($value && !$this->isSupportedVideoUrl($value)) {
                        $fail('Utilisez un lien YouTube, Facebook ou TikTok valide.');
                    }
                },
            ],
        ]);

        $imagePath = $this->image ? $this->image->store('patient-announcements', 'public') : null;

        try {
            $announcement = PatientAnnouncement::create([
                'cabinet_id' => Auth::user()->fkidcabinet,
                'token' => (string) Str::uuid(),
                'title' => trim($this->title),
                'body' => trim($this->body),
                'image_path' => $imagePath,
                'video_url' => trim($this->videoUrl) ?: null,
                'created_by' => Auth::id(),
                'published_at' => now(),
                'expires_at' => $this->expiresAt ?: null,
            ]);
        } catch (\Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            throw $exception;
        }

        $result = app(WebPushService::class)->notifyPatientAnnouncement($announcement);
        $announcement->update([
            'queued_count' => $result['queued'],
            'success_count' => $result['success'],
            'failed_count' => $result['failed'],
            'expired_count' => $result['expired'],
        ]);

        $this->reset(['title', 'body', 'image', 'videoUrl']);
        $this->expiresAt = now()->addDays(7)->format('Y-m-d\TH:i');

        session()->flash(
            'announcement-message',
            $result['success'] > 0
                ? "Annonce envoyée à {$result['success']} appareil(s)."
                : 'Annonce publiée, mais aucun appareil patient ne l’a encore reçue par Push.'
        );
    }

    public function expireAnnouncement(int $announcementId): void
    {
        PatientAnnouncement::where('cabinet_id', Auth::user()->fkidcabinet)
            ->findOrFail($announcementId)
            ->update(['expires_at' => now()]);

        session()->flash('announcement-message', 'Annonce retirée de l’application patient.');
    }

    public function render()
    {
        $cabinetId = Auth::user()->fkidcabinet;

        return view('livewire.patient-announcement-manager', [
            'subscriberCount' => PushSubscription::whereNull('user_id')
                ->where('cabinet_id', $cabinetId)
                ->distinct()
                ->count('endpoint_hash'),
            'announcements' => PatientAnnouncement::where('cabinet_id', $cabinetId)
                ->latest('published_at')
                ->limit(20)
                ->get(),
        ]);
    }

    private function isSupportedVideoUrl(string $url): bool
    {
        $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));
        $allowedHosts = [
            'youtube.com', 'youtu.be',
            'facebook.com', 'fb.watch',
            'tiktok.com',
        ];

        foreach ($allowedHosts as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.' . $allowedHost)) {
                return true;
            }
        }

        return false;
    }
}
