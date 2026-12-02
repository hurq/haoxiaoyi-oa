<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\CalendarMemo;

/**
 * 日程备忘：真实月历 + 按日备忘（个人）。
 */
class MemoController extends Controller
{
    private const COLORS = ['#1677ff', '#16a34a', '#ea8a1f', '#8b5cf6', '#e05252', '#64748b'];

    public function index(Request $request)
    {
        $month = $request->get('month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $gridStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $start->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $memos = CalendarMemo::where('user_id', $request->user()->id)
            ->whereBetween('memo_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->orderBy('memo_date')->orderBy('id')->get();

        $byDate = [];
        foreach ($memos as $m) {
            $byDate[$m->memo_date->toDateString()][] = [
                'id' => $m->id, 'title' => $m->title, 'content' => (string) $m->content, 'color' => $m->color,
            ];
        }

        // 真实月历网格（周一起）
        $weeks = [];
        $cursor = $gridStart->copy();
        while ($cursor <= $gridEnd) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = [
                    'date' => $cursor->toDateString(),
                    'day' => (int) $cursor->format('j'),
                    'in_month' => $cursor->month === $start->month,
                    'is_today' => $cursor->isToday(),
                    'count' => count($byDate[$cursor->toDateString()] ?? []),
                ];
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return view('calendar.index', [
            'month' => $month,
            'monthLabel' => $start->format('Y年n月'),
            'prev' => $start->copy()->subMonth()->format('Y-m'),
            'next' => $start->copy()->addMonth()->format('Y-m'),
            'weeks' => $weeks,
            'memosJson' => $byDate,
            'colors' => self::COLORS,
            'today' => now()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        CalendarMemo::create([
            'company_id' => acting_company_id() ?: $request->user()->company_id,
            'user_id' => $request->user()->id,
            'memo_date' => $data['memo_date'],
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'color' => $data['color'],
        ]);
        return back()->with('status', '备忘已保存');
    }

    public function update(Request $request, CalendarMemo $memo)
    {
        abort_unless((int) $memo->user_id === (int) $request->user()->id, 403);
        $data = $this->validated($request);
        $memo->update([
            'memo_date' => $data['memo_date'],
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'color' => $data['color'],
        ]);
        return back()->with('status', '备忘已更新');
    }

    public function destroy(Request $request, CalendarMemo $memo)
    {
        abort_unless((int) $memo->user_id === (int) $request->user()->id, 403);
        $memo->delete();
        return back()->with('status', '备忘已删除');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'memo_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:120'],
            'content' => ['nullable', 'string', 'max:2000'],
            'color' => ['nullable', 'string', 'in:' . implode(',', self::COLORS)],
        ], [], ['memo_date' => '日期', 'title' => '标题']);
    }
}
