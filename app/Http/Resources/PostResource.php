<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        // Memetakan kolom asli ke nama alias (abstraksi)
        return [
            'article_id' => $this->id,
            'headline' => $this->title,
            'body_text' => $this->content,
            'image_url' => $this->image ? asset('storage/' . $this->image) : null,
            'is_published' => $this->status === 'published' ? true : false,
            'author_reference' => $this->user_id,
            // Link dapat disisipkan langsung di lapisan resource ini
            'links' => [
                'self' => "/api/posts/{$this->id}"
            ]
        ];
    }
}