<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PatientAnnouncement extends Model
{
    protected $fillable = [
        'cabinet_id', 'token', 'title', 'body', 'image_path', 'video_url', 'created_by', 'published_at',
        'expires_at', 'queued_count', 'success_count', 'failed_count', 'expired_count',
    ];

    protected $casts = [
        'cabinet_id' => 'integer',
        'created_by' => 'integer',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'queued_count' => 'integer',
        'success_count' => 'integer',
        'failed_count' => 'integer',
        'expired_count' => 'integer',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (!$this->video_url) {
            return null;
        }

        $url = trim($this->video_url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($host === 'youtu.be' || str_ends_with($host, '.youtu.be')) {
            $videoId = trim(explode('/', trim($path, '/'))[0] ?? '');
            return $this->youtubeEmbedUrl($videoId);
        }

        if ($host === 'youtube.com' || str_ends_with($host, '.youtube.com')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $videoId = (string) ($query['v'] ?? '');
            if ($videoId === '' && preg_match('~/(?:shorts|embed|live)/([A-Za-z0-9_-]+)~', $path, $matches)) {
                $videoId = $matches[1];
            }
            return $this->youtubeEmbedUrl($videoId);
        }

        if ($host === 'facebook.com' || str_ends_with($host, '.facebook.com')
            || $host === 'fb.watch' || str_ends_with($host, '.fb.watch')) {
            return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url)
                . '&show_text=false&width=560';
        }

        if (($host === 'tiktok.com' || str_ends_with($host, '.tiktok.com'))
            && preg_match('~/video/(\d+)~', $path, $matches)) {
            return 'https://www.tiktok.com/player/v1/' . $matches[1] . '?autoplay=0&loop=0';
        }

        return null;
    }

    private function youtubeEmbedUrl(string $videoId): ?string
    {
        return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $videoId)
            ? 'https://www.youtube-nocookie.com/embed/' . $videoId . '?rel=0'
            : null;
    }
}
