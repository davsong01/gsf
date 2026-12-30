<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $guarded = [];

    public function youtubeEmbedUrl(): ?string
    {
        if ($this->type !== 'video' || !$this->url) {
            return null;
        }

        $host = strtolower(parse_url($this->url, PHP_URL_HOST) ?: '');
        $path = trim(parse_url($this->url, PHP_URL_PATH) ?: '', '/');
        $videoId = null;

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $videoId = explode('/', $path)[0] ?? null;
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            parse_str(parse_url($this->url, PHP_URL_QUERY) ?: '', $query);
            $videoId = $query['v'] ?? null;

            if (!$videoId && preg_match('~^(?:embed|shorts|live)/([^/]+)~', $path, $matches)) {
                $videoId = $matches[1];
            }
        }

        return $videoId && preg_match('/^[a-zA-Z0-9_-]{11}$/', $videoId)
            ? 'https://www.youtube-nocookie.com/embed/'.$videoId
            : null;
    }
}
