<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'home_hero_title', 'home_hero_sub', 'home_badge', 'home_cta_text',
        'seo_site_name', 'seo_title_suffix', 'seo_description', 'seo_keywords',
        'organization_name', 'organization_url', 'oa_url', 'logo_url',
        'footer_copyright', 'icp_number', 'icp_url', 'police_number', 'police_url',
        'contact_phone', 'contact_email', 'contact_address',
        'version', 'download_url', 'download_size',
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], []);
    }

    public function version_default(): string
    {
        return $this->version ?: 'v1.3.1';
    }

    public function download_url_default(): string
    {
        return $this->download_url ?: ('/downloads/' . 'haoxiaoyi-oa-source.zip');
    }

    public function seo_site_name_default(): string
    {
        return $this->seo_site_name ?: '好小蚁OA系统';
    }

    public function home_hero_title_default(): string
    {
        return $this->home_hero_title ?: '让每个企业，都有一套自己的 OA 系统';
    }

    public function home_hero_sub_default(): string
    {
        return $this->home_hero_sub ?: '从一次打卡，到一份工资，好小蚁OA 把企业日常的秩序，收敛进一套干净、克制而可靠的系统。为成长中的中国企业而作，免费开放，注册即用。';
    }

    public function seo_description_default(): string
    {
        return $this->seo_description ?: '好小蚁OA系统，福州好小蚁科技出品，为成长型企业精心打造的一体化智能办公平台：精准 GPS 定位考勤、灵活排班、在线审批、全自动薪资与个税核算、备用金、员工全生命周期、电子合同归档、加密资料库与精细权限体系。免费开放注册、功能全开、手机电脑自适应，并提供完整源码免费下载部署。';
    }

    public function seo_keywords_default(): string
    {
        return $this->seo_keywords ?: 'OA系统,免费OA,考勤系统,手机打卡软件,GPS打卡,薪资核算,五险一金,个税累计预扣,请假审批,备用金,员工管理,电子合同,福州OA系统,中小企业办公软件,好小蚁OA,好小蚁科技';
    }
}
