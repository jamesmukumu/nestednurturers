<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Services extends Model
{
    /** @use HasFactory<\Database\Factories\ServicesFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('sitemap:version'));
        static::deleted(fn () => Cache::forget('sitemap:version'));
    }

    protected $fillable = [
        'title',
        'slug',
        'admins_id',
        'meta_overview',
        'meta_description',
        'image_path',
        'published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    public function getDisplayOverviewAttribute(): string
    {
        foreach ([$this->meta_overview, $this->meta_description] as $html) {
            $spaced = preg_replace('/<(?:br\b[^>]*|\/(?:p|div|li|h[1-6]|section|article|blockquote|tr))\s*>/i', ' ', (string) $html);
            $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));

            if ($text !== '') {
                return Str::limit($text, 180, '…');
            }
        }

        return '';
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admins_id');
    }
}
