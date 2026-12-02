<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class Media extends Model
{
    use HasCompany;

    protected $table = 'media';

    protected $fillable = ['company_id', 'user_id', 'name', 'path', 'disk', 'mime', 'size', 'usage'];

    protected $casts = ['size' => 'integer'];

    public function url(): string
    {
        if ($this->disk === 's3') {
            $cfg = optional(CompanySetting::withoutGlobalScopes()->where('company_id', $this->company_id)->first())->storage_config ?? [];
            $domain = $cfg['domain'] ?? '';
            return $domain ? rtrim($domain, '/') . '/' . $this->path : \Storage::disk('s3')->url($this->path);
        }
        return \Storage::disk('public')->url($this->path);
    }
}