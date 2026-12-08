<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

/** The single "Campus & Facilities" block of the home page. */
class CampusSection extends Model
{
    use Translates;

    protected $guarded = [];

    /** Video id from any common YouTube link, or null when the link is not a YouTube video. */
    public static function youtubeIdFrom(?string $url): ?string
    {
        $pattern = '~^(?:https?://)?(?:www\.|m\.)?(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~';

        return preg_match($pattern, (string) $url, $matches) ? $matches[1] : null;
    }

    public function youtubeId(): ?string
    {
        return self::youtubeIdFrom($this->youtube_url);
    }
}
