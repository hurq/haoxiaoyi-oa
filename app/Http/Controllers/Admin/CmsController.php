<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\SiteSetting;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * 总后台（平台超管）官网内容管理：新闻/功能/引导/产品文章 增删改查发布，首页与 SEO/页脚设置。
 */
class CmsController extends Controller
{
    private function guard(Request $request): void
    {
        abort_unless($request->user() && $request->user()->is_super_admin, 403, '仅平台超管可管理官网内容');
    }

    public function articles(Request $request)
    {
        $this->guard($request);
        $q = Article::withoutGlobalScopes();
        if ($cat = $request->get('cat')) {
            $q->where('category', $cat);
        }
        if ($kw = $request->get('q')) {
            $q->where('title', 'like', "%{$kw}%");
        }
        $articles = $q->orderByDesc('id')->paginate(20);
        return view('admin.cms.articles', compact('articles', 'cat', 'kw'));
    }

    public function create(Request $request)
    {
        $this->guard($request);
        return view('admin.cms.edit', ['a' => new Article(['published' => true, 'category' => 'news'])]);
    }

    public function edit(Request $request, Article $article)
    {
        $this->guard($request);
        return view('admin.cms.edit', ['a' => $article]);
    }

    private function rules(Request $request, ?int $id = null): array
    {
        return [
            'category' => ['required', 'in:' . implode(',', array_keys(Article::CATEGORIES))],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', $id ? 'unique:articles,slug,' . $id : 'unique:articles,slug'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string'],
            'cover' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:160'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer'],
        ];
    }

    public function store(Request $request)
    {
        $this->guard($request);
        $data = $request->validate($this->rules($request), [], ['title' => '标题', 'slug' => '别名', 'category' => '分类']);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['title']);
        $data['body'] = HtmlSanitizer::clean($data['body'] ?? '');
        $data['published'] = $request->boolean('published');
        $data['sort'] = $data['sort'] ?? 0;
        if ($data['published'] && empty($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }
        $a = Article::withoutGlobalScopes()->create($data);
        \App\Support\Audit::record($request->user(), 'cms.article', 'article', $a->id, ['op' => 'create', 'title' => $a->title], $request->ip());
        return redirect()->route('admin.articles')->with('status', '文章已保存');
    }

    public function update(Request $request, Article $article)
    {
        $this->guard($request);
        $data = $request->validate($this->rules($request, $article->id), [], ['title' => '标题', 'slug' => '别名', 'category' => '分类']);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['title'], $article->id);
        $data['body'] = HtmlSanitizer::clean($data['body'] ?? '');
        $data['published'] = $request->boolean('published');
        if ($data['published'] && !$article->published_at) {
            $data['published_at'] = now();
        }
        $article->fill($data)->save();
        \App\Support\Audit::record($request->user(), 'cms.article', 'article', $article->id, ['op' => 'update', 'title' => $article->title], $request->ip());
        return redirect()->route('admin.articles')->with('status', '文章已更新');
    }

    public function destroy(Request $request, Article $article)
    {
        $this->guard($request);
        $article->delete();
        \App\Support\Audit::record($request->user(), 'cms.article', 'article', $article->id, ['op' => 'delete', 'title' => $article->title], $request->ip());
        return back()->with('status', '文章已删除');
    }

    public function settings(Request $request)
    {
        $this->guard($request);
        $site = SiteSetting::current();
        return view('admin.cms.settings', compact('site'));
    }

    public function settingsUpdate(Request $request)
    {
        $this->guard($request);
        $data = $request->validate([
            'home_hero_title' => ['nullable', 'string', 'max:160'],
            'home_hero_sub' => ['nullable', 'string', 'max:300'],
            'home_badge' => ['nullable', 'string', 'max:80'],
            'home_cta_text' => ['nullable', 'string', 'max:60'],
            'seo_site_name' => ['nullable', 'string', 'max:80'],
            'seo_title_suffix' => ['nullable', 'string', 'max:40'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            'organization_name' => ['nullable', 'string', 'max:80'],
            'organization_url' => ['nullable', 'string', 'max:160'],
            'oa_url' => ['nullable', 'url', 'max:160'],
            'logo_url' => ['nullable', 'string', 'max:255'],
            'footer_copyright' => ['nullable', 'string', 'max:160'],
            'icp_number' => ['nullable', 'string', 'max:60'],
            'icp_url' => ['nullable', 'string', 'max:160'],
            'police_number' => ['nullable', 'string', 'max:80'],
            'police_url' => ['nullable', 'string', 'max:200'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'string', 'max:60'],
            'contact_address' => ['nullable', 'string', 'max:160'],
            'version' => ['nullable', 'string', 'max:20'],
            'download_url' => ['nullable', 'string', 'max:255'],
            'download_size' => ['nullable', 'string', 'max:40'],
        ]);
        $site = SiteSetting::current();
        $site->fill($data)->save();
        \App\Support\Audit::record($request->user(), 'cms.settings', 'site_setting', $site->id, ['op' => 'update'], $request->ip());
        return back()->with('status', '官网设置已保存');
    }

    private function uniqueSlug(string $slug, string $title, ?int $ignore = null): string
    {
        $base = Str::slug($slug ?: $title) ?: Str::random(8);
        $s = $base;
        $i = 1;
        while (Article::withoutGlobalScopes()->where('slug', $s)->when($ignore, fn($q) => $q->where('id', '!=', $ignore))->exists()) {
            $s = $base . '-' . (++$i);
        }
        return $s;
    }
}
