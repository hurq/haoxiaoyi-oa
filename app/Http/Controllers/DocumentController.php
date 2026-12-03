<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\Employee;
use App\Support\DataScope;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $q = Document::query();

        // 非全局管理者只能看到自己创建的
        if (!$request->user()->hasPermission('document.manage')) {
            $q->where('owner_employee_id', $request->user()->employee?->id ?? 0);
        } elseif ($request->get('only_mine')) {
            $q->where('owner_employee_id', $request->user()->employee?->id ?? 0);
        }

        $kw = $request->get('q');
        if ($kw) {
            $q->where(function ($x) use ($kw) {
                $x->where('title', 'like', "%{$kw}%")
                  ->orWhere('category', 'like', "%{$kw}%")
                  ->orWhere('remark', 'like', "%{$kw}%");
            });
        }
        $cat = $request->get('category');
        if ($cat) $q->where('category', $cat);

        $docs = $q->with('owner')->orderByDesc('updated_at')->paginate(20)->withQueryString();
        $canManage = $request->user()->hasPermission('document.manage');

        return view('documents.index', compact('docs', 'canManage'));
    }

    public function create(Request $request)
    {
        return view('documents.form', ['doc' => new Document()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $doc = new Document();
        $doc->company_id = $request->user()->is_super_admin ? current_company_id() : $request->user()->company_id;
        $doc->owner_employee_id = $request->user()->employee?->id;
        $this->fill($doc, $request, $data);
        $doc->save();

        \App\Support\Audit::record($request->user(), 'document.create', 'document', $doc->id,
            ['title' => $doc->title, 'category' => $doc->category, 'secret' => $doc->secret], $request->ip());

        return redirect()->route('documents.show', $doc->id)->with('status', '已保存');
    }

    public function show(Request $request, Document $document)
    {
        $this->authorize($request, $document);
        // 敏感内容不在页面源码中预置明文，仅通过 reveal 接口按需获取
        $content = $document->secret ? null : $document->content;
        return view('documents.show', compact('document', 'content'));
    }

    public function edit(Request $request, Document $document)
    {
        $this->authorize($request, $document);
        if ($document->secret) {
            $document->content = \Illuminate\Support\Facades\Crypt::decryptString($document->content ?? '');
        }
        return view('documents.form', ['doc' => $document]);
    }

    public function update(Request $request, Document $document)
    {
        $this->authorize($request, $document);
        $data = $this->validated($request);
        $this->fill($document, $request, $data);
        $document->save();
        \App\Support\Audit::record($request->user(), 'document.update', 'document', $document->id, ['title' => $document->title], $request->ip());
        return redirect()->route('documents.show', $document->id)->with('status', '已更新');
    }

    public function destroy(Request $request, Document $document)
    {
        $this->authorize($request, $document);
        $document->delete();
        \App\Support\Audit::record($request->user(), 'document.delete', 'document', $document->id, ['title' => $document->title], $request->ip());
        return redirect()->route('documents.index')->with('status', '已删除');
    }

    /** 复制密码（前端点击展示敏感内容用） */
    public function reveal(Request $request, Document $document)
    {
        $this->authorize($request, $document);
        $content = $document->secret ? \Illuminate\Support\Facades\Crypt::decryptString($document->content ?? '') : $document->content;
        \App\Support\Audit::record($request->user(), 'document.reveal', 'document', $document->id, ['title' => $document->title], $request->ip());
        return response()->json(['code' => 0, 'msg' => 'ok', 'data' => ['content' => $content]]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:note,credential,file'],
            'content' => ['nullable', 'string'],
            'remark' => ['nullable', 'string', 'max:500'],
            'secret' => ['nullable', 'boolean'],
        ], [], ['title' => '标题', 'category' => '类型']);
    }

    private function fill(Document $doc, Request $request, array $data): void
    {
        $doc->title = $data['title'];
        $doc->category = $data['category'];
        $doc->secret = $request->boolean('secret');
        $doc->remark = $data['remark'] ?? null;

        if ($request->hasFile('file')) {
            $m = app(\App\Services\MediaService::class)->upload($request->file('file'), 'doc', $doc->company_id ?: $request->user()->company_id, $request->user()->id);
            $doc->file_path = $m->url();
            $doc->file_name = $m->name;
            $doc->file_mime = $m->mime;
            $doc->file_size = $m->size;
        } elseif ($request->input('file_url')) {
            // 来自图片库选择：仅接受站内 /storage 或 http(s) 资源，拒绝 javascript: 等危险协议
            $url = trim((string) $request->input('file_url'));
            $ok = str_starts_with($url, '/storage/') || preg_match('#^https?://#i', $url);
            if (!$ok) {
                $url = '';
            }
            if ($url !== '') {
                $doc->file_path = $url;
                $doc->file_name = basename(parse_url($url, PHP_URL_PATH) ?: $url);
                $doc->file_mime = str_ends_with(strtolower($url), '.pdf') ? 'application/pdf' : 'image/png';
                $doc->file_size = 0;
            }
        }

        // 内容按 secret 加密存储；富文本做白名单消毒。敏感项留空 = 保持原内容
        if (array_key_exists('content', $data)) {
            $content = \App\Support\HtmlSanitizer::clean($data['content']);
            if ($doc->secret && ($content === null || $content === '' || $content === '<br>')) {
                // 敏感文档不回显明文；空提交 = 不修改
            } else {
                $doc->content = ($content !== null && $doc->secret)
                    ? \Illuminate\Support\Facades\Crypt::encryptString($content)
                    : $content;
            }
        }
    }

    private function authorize(Request $request, Document $document): void
    {
        // 全局管理权限者（老板/HR/超管）看得到全部；其他人仅自己创建的
        if ($request->user()->hasPermission('document.manage') || $request->user()->is_super_admin) {
            return;
        }
        abort_unless($document->owner_employee_id === $request->user()->employee?->id, 403, '无权限：查看他人资料');
    }
}