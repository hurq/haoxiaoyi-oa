<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = [
        'category', 'title', 'slug', 'summary', 'body', 'cover', 'tags', 'attachment',
        'seo_title', 'seo_description', 'published', 'sort', 'view_count', 'published_at',
    ];

    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
        'sort' => 'integer',
        'view_count' => 'integer',
    ];

    public const CATEGORIES = [
        'news' => '新闻动态',
        'product' => '产品介绍',
        'feature' => '功能介绍',
        'guide' => '使用引导',
        'dev' => '开发动态',
        'release' => '更新日志',
        'legal' => '法律条款',
    ];

    public function scopePublished($q)
    {
        return $q->where('published', true);
    }

    public function scopeCategory($q, string $cat)
    {
        return $q->where('category', $cat);
    }

    public function categoryName(): string
    {
        return self::CATEGORIES[$this->category] ?? '文章';
    }

    public function url(): string
    {
        return '/news/' . $this->slug;
    }
}
