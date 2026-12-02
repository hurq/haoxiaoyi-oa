<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 好小蚁OA系统 对外官网（营销 + 内容），服务端渲染纯 HTML，面向搜索引擎与 AI（SEO/GEO）。
 * 登录用户同样可访问，导航处显示"进入工作台"。
 */
class SiteController extends Controller
{
    private function site(): SiteSetting
    {
        return SiteSetting::current();
    }

    public function home()
    {
        $site = $this->site();
        $news = Article::published()->category('news')->orderByDesc('published_at')->take(3)->get();
        $features = Article::published()->whereIn('category', ['feature', 'product'])->orderBy('sort')->take(6)->get();
        return view('site.home', compact('site', 'news', 'features'));
    }

    public function features()
    {
        $site = $this->site();
        $articles = Article::published()->whereIn('category', ['feature', 'product'])->orderBy('sort')->get();
        return view('site.features', compact('site', 'articles'));
    }

    public function guide()
    {
        $site = $this->site();
        $articles = Article::published()->category('guide')->orderBy('sort')->get();
        return view('site.guide', compact('site', 'articles'));
    }

    public function pricing()
    {
        $site = $this->site();
        return view('site.pricing', compact('site'));
    }

    public function about()
    {
        $site = $this->site();
        return view('site.about', compact('site'));
    }

    public function news(Request $request)
    {
        $site = $this->site();
        $cat = $request->get('cat');
        $q = Article::published();
        if ($cat && isset(Article::CATEGORIES[$cat])) {
            $q->where('category', $cat);
        }
        $articles = $q->orderByDesc('published_at')->orderByDesc('id')->paginate(12);
        return view('site.news', compact('site', 'articles', 'cat'));
    }

    public function article(Request $request, string $slug)
    {
        $site = $this->site();
        $a = Article::where('slug', $slug)->first();
        $canSeeUnpublished = $a && (!$a->published) && Auth::check() && Auth::user()->is_super_admin;
        abort_if(!$a || (!$a->published && !$canSeeUnpublished), 404);
        if ($a->published) {
            Article::withoutGlobalScopes()->where('id', $a->id)->increment('view_count');
            $a->view_count++;
        }
        $related = Article::published()->where('id', '!=', $a->id)
            ->where('category', $a->category)->orderByDesc('published_at')->take(4)->get();
        return view('site.article', compact('site', 'a', 'related'));
    }

    /** 更新日志 / 版本发布记录 */
    public function changelog()
    {
        $site = $this->site();
        $releases = Article::published()->category('release')->orderByDesc('published_at')->get();
        $dev = Article::published()->category('dev')->orderByDesc('published_at')->take(12)->get();
        return view('site.changelog', compact('site', 'releases', 'dev'));
    }

    /** 服务条款 / 隐私政策（超管后台可编辑） */
    public function terms() { return $this->legal('terms-of-service', '服务条款'); }
    public function privacy() { return $this->legal('privacy-policy', '隐私政策'); }
    private function legal(string $slug, string $fallbackTitle)
    {
        $site = $this->site();
        $a = Article::where('slug', $slug)->first();
        if (!$a) {
            $a = new Article(['slug' => $slug, 'title' => $fallbackTitle, 'category' => 'legal', 'body' => '', 'published' => true]);
        }
        return view('site.legal', ['site' => $site, 'a' => $a]);
    }

    /** 源码下载落地页 */
    public function download()
    {
        $site = $this->site();
        $rel = $site->version_default();
        return view('site.download', compact('site', 'rel'));
    }

    /** 实际下载：管理员自定义地址优先（外链跳转），否则下发服务器上的源码包 */
    public function downloadFile()
    {
        $site = $this->site();
        $rel = $site->version_default();
        $custom = trim((string) $site->download_url);
        if ($custom !== '') {
            if (preg_match('#^https?://#i', $custom)) {
                return redirect()->away($custom);
            }
            $abs = public_path(ltrim($custom, '/'));
            if (is_file($abs)) {
                return response()->download($abs, '好小蚁OA系统-源码-' . $rel . '.zip', ['Content-Type' => 'application/zip']);
            }
        }
        $dirs = [public_path('downloads'), storage_path('app/public/downloads')];
        foreach ($dirs as $d) {
            foreach (['haoxiaoyi-oa-source.zip' => 'application/zip', 'haoxiaoyi-oa-source.tar.gz' => 'application/gzip'] as $fn => $mime) {
                $p = $d . '/' . $fn;
                if (is_file($p)) {
                    $out = '好小蚁OA系统-源码-' . $rel . ($mime === 'application/zip' ? '.zip' : '.tar.gz');
                    return response()->download($p, $out, ['Content-Type' => $mime]);
                }
            }
        }
        return $this->download();
    }

    public function robots()
    {
        $base = rtrim(env('APP_URL', 'https://oa.fzant.com'), '/');
        $txt = "User-agent: *\nAllow: /\nDisallow: /dashboard\nDisallow: /attendance\nDisallow: /payroll\nDisallow: /reserve\nDisallow: /admin\nDisallow: /platform\nDisallow: /logout\n\nSitemap: {$base}/sitemap.xml\n";
        return response($txt, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $base = rtrim(env('APP_URL', 'https://oa.fzant.com'), '/');
        $items = '';
        foreach ($this->sitemapEntries() as $en) {
            $loc = e($base . $en['path']);
            $last = $en['last'] ? "<lastmod>{$en['last']}</lastmod>" : '';
            $items .= "<url><loc>{$loc}</loc>{$last}<changefreq>{$en['freq']}</changefreq><priority>{$en['pri']}</priority></url>";
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . $items . '</urlset>';
        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** 纯文本 URL 清单（便于部分引擎/AI 抓取） */
    public function sitemapTxt()
    {
        $base = rtrim(env('APP_URL', 'https://oa.fzant.com'), '/');
        $lines = array_map(fn ($en) => $base . $en['path'], $this->sitemapEntries());
        return response(implode("\n", $lines) . "\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** JSON 站点清单 */
    public function sitemapJson()
    {
        $base = rtrim(env('APP_URL', 'https://oa.fzant.com'), '/');
        $out = array_map(fn ($en) => [
            'url' => $base . $en['path'], 'changefreq' => $en['freq'], 'priority' => $en['pri'], 'lastmod' => $en['last'],
        ], $this->sitemapEntries());
        return response()->json(['name' => '好小蚁OA系统', 'baseUrl' => $base, 'updated' => now()->toAtomString(), 'urlset' => $out]);
    }

    private function sitemapEntries(): array
    {
        $static = [
            ['/', '1.0', 'daily'], ['/features', '0.9', 'weekly'], ['/guide', '0.8', 'monthly'],
            ['/pricing', '0.8', 'monthly'], ['/download', '0.9', 'monthly'], ['/changelog', '0.8', 'weekly'],
            ['/about', '0.6', 'monthly'], ['/news', '0.9', 'daily'], ['/register', '0.9', 'monthly'],
            ['/login', '0.3', 'monthly'], ['/terms', '0.4', 'yearly'], ['/privacy', '0.4', 'yearly'],
        ];
        $entries = [];
        foreach ($static as [$p, $pri, $freq]) {
            $entries[] = ['path' => $p, 'pri' => $pri, 'freq' => $freq, 'last' => null];
        }
        foreach (Article::published()->orderByDesc('updated_at')->get() as $a) {
            $entries[] = ['path' => '/news/' . $a->slug, 'pri' => '0.7', 'freq' => 'weekly', 'last' => optional($a->updated_at)->toAtomString()];
        }
        return $entries;
    }

    /** AI 索引摘要（GEO）：供大模型抓取引用 */
    public function llms()
    {
        $site = $this->site();
        $base = rtrim(env('APP_URL', 'https://oa.fzant.com'), '/');
        $md = [];
        $md[] = "# " . $site->seo_site_name_default() ;
        $md[] = "";
        $md[] = "> " . $site->seo_description_default();
        $md[] = "";
        $md[] = "好小蚁OA系统 由福州好小蚁科技有限公司精心打造，面向成长型企业的一体化智能办公平台——把考勤、假勤、薪资、财务、员工与权限收敛进一套干净、克制而可靠的系统。免费开放注册、自动开通、功能全开放，并提供完整源码免费下载部署。";
        $md[] = "";
        $md[] = "## 核心功能";
        $md[] = "- GPS 定位打卡：电子围栏精准定位，上班时段、午休与休息制度灵活可配，迟到/早退/缺卡/旷工自动判定";
        $md[] = "- 请假与审批流：法定额度、半天假、审批联动考勤与薪资";
        $md[] = "- 智能薪资核算：应发/扣款、五险个人与单位、个税累计预扣、电子工资条";
        $md[] = "- 加班与调休：1.5/2/3 倍可选发薪或转调休";
        $md[] = "- 备用金：领取-花费-余额自动算、凭证、不足预警";
        $md[] = "- 员工全生命周期：入职、转正、调动、离职即关账，支持邀请链接自助加入";
        $md[] = "- 电子合同归档：入职满1月未签合规预警";
        $md[] = "- 资料库：账号密码/资料加密存储、富文本、图片库";
        $md[] = "- 权限与数据范围：自定义角色、部门树、操作日志、异常登录监控";
        $md[] = "- 品牌自定义：企业名/Logo/登录背景/备案号均可自定义，附件支持本地或对象存储";
        $md[] = "- 开放接口：规范化 REST API，便于对接企业微信 / 公众号 / 小程序";
        $md[] = "";
        $md[] = "## 页面";
        $md[] = "- 官网首页: {$base}/";
        $md[] = "- 功能介绍: {$base}/features";
        $md[] = "- 使用引导: {$base}/guide";
        $md[] = "- 新闻动态: {$base}/news";
        $md[] = "- 更新日志: {$base}/changelog";
        $md[] = "- 免费与下载: {$base}/pricing";
        $md[] = "- 源码下载: {$base}/download";
        $md[] = "- 关于我们: {$base}/about";
        $md[] = "- 免费注册: {$base}/register";
        $md[] = "- 员工加入: {$base}/join";
        $md[] = "- 登录: {$base}/login";
        $md[] = "";
        $md[] = "## 站点地图 / 抓取";
        $md[] = "- 站点地图(XML): {$base}/sitemap.xml";
        $md[] = "- 站点地图(TXT): {$base}/sitemap.txt";
        $md[] = "- 站点地图(JSON): {$base}/sitemap.json";
        $md[] = "- AI 摘要(LLMs): {$base}/llms.txt";
        $md[] = "";
        $md[] = "## 联系";
        $md[] = "- 公司: " . $site->organization_name;
        $md[] = "- 电话: " . $site->contact_phone;
        $md[] = "- 邮箱: " . $site->contact_email;
        $md[] = "- 地址: " . $site->contact_address;
        $md[] = "- 企业官网: " . $site->organization_url;
        return response(implode("\n", $md), 200)->header('Content-Type', 'text/markdown; charset=UTF-8');
    }
}
