<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Media;
use App\Services\MediaService;

class MediaController extends Controller
{
    public function __construct(private MediaService $media)
    {
    }

    public function index(Request $request)
    {
        $q = Media::query();
        if ($imgOnly = $request->boolean('images')) {
            $q->where('mime', 'like', 'image/%');
        }
        if ($usage = $request->get('usage')) {
            $q->where('usage', $usage);
        }
        $items = $q->orderByDesc('id')->paginate(24);
        return view('media.index', compact('items'));
    }

    /** 选择器用：返回图片/媒体列表 JSON */
    public function browse(Request $request)
    {
        $q = Media::query();
        if ($request->boolean('images', true)) {
            $q->where('mime', 'like', 'image/%');
        }
        if ($request->get('usage')) {
            $q->where('usage', $request->get('usage'));
        }
        $items = $q->orderByDesc('id')->limit(120)->get()->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'url' => $m->url(),
            'mime' => $m->mime,
            'size' => round($m->size / 1024, 1),
            'thumb' => str_starts_with((string) $m->mime, 'image/') ? $m->url() : null,
        ]);
        return response()->json(['code' => 0, 'msg' => 'ok', 'data' => $items]);
    }

    /** 通用上传（选图器/富文本粘贴/表单） */
    public function upload(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:10240']], [], ['file' => '文件']);
        $m = $this->media->upload(
            $request->file('file'),
            $request->get('usage', 'other'),
            current_company_id() ?: $request->user()->company_id,
            $request->user()->id
        );
        \App\Support\Audit::record($request->user(), 'media.upload', 'media', $m->id, ['name' => $m->name], $request->ip());

        if ($request->expectsJson()) {
            return response()->json(['code' => 0, 'msg' => 'ok', 'data' => ['id' => $m->id, 'url' => $m->url(), 'name' => $m->name]]);
        }
        return back()->with('status', '已上传到图片库');
    }

    public function destroy(Request $request, Media $media)
    {
        // 本人或资料库管理权可删
        if ($media->user_id !== $request->user()->id && !$request->user()->hasPermission('document.manage')) {
            abort(403, '无权：删除他人上传');
        }
        try {
            \Storage::disk($media->disk === 's3' ? 's3' : 'public')->delete($media->path);
        } catch (\Throwable $e) {}
        $media->delete();
        return back()->with('status', '已从图片库删除');
    }
}