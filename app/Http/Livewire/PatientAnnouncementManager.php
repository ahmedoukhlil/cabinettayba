<?php

namespace App\Http\Livewire;

use App\Models\PatientAnnouncement;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

class PatientAnnouncementManager extends Component
{
    public $title = '';
    public $body = '';
    public $expiresAt = '';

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
        ]);

        $announcement = PatientAnnouncement::create([
            'cabinet_id' => Auth::user()->fkidcabinet,
            'token' => (string) Str::uuid(),
            'title' => trim($this->title),
            'body' => trim($this->body),
            'created_by' => Auth::id(),
            'published_at' => now(),
            'expires_at' => $this->expiresAt ?: null,
        ]);

        $result = app(WebPushService::class)->notifyPatientAnnouncement($announcement);
        $announcement->update([
            'queued_count' => $result['queued'],
            'success_count' => $result['success'],
            'failed_count' => $result['failed'],
            'expired_count' => $result['expired'],
        ]);

        $this->reset(['title', 'body']);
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
                ->whereNull('public_appointment_request_id')
                ->where('cabinet_id', $cabinetId)
                ->distinct()
                ->count('endpoint_hash'),
            'announcements' => PatientAnnouncement::where('cabinet_id', $cabinetId)
                ->latest('published_at')
                ->limit(20)
                ->get(),
        ]);
    }
}
