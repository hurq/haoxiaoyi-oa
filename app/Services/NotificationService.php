<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

/**
 * 站内消息通知：可定向到用户（审批结果、工资条发放、异常登录），
 * 也可按角色广播给公司内某角色成员（备用金不足 → owner）。
 */
class NotificationService
{
    public function toUser(User $user, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        Notification::withoutGlobalScopes()->create([
            'company_id' => $user->company_id ?: null,
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'audience_role' => 'user',
            'is_read' => false,
        ]);
    }

    /** 广播给公司内某角色（如 owner / finance） */
    public function toRole(int $companyId, string $roleSlug, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        Notification::withoutGlobalScopes()->create([
            'company_id' => $companyId,
            'user_id' => null,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'audience_role' => $roleSlug,
            'is_read' => false,
        ]);
    }

    /** 某用户可见的消息（定向 + 其角色广播） */
    public function queryFor(User $user)
    {
        $roles = $user->roles->pluck('slug')->all();
        if ($user->is_super_admin) {
            $roles[] = 'owner';
        }
        return Notification::withoutGlobalScopes()
            ->where(function ($q) use ($user, $roles) {
                $q->where('user_id', $user->id);
                if ($user->company_id) {
                    $q->orWhere(function ($q2) use ($user, $roles) {
                        $q2->whereNull('user_id')
                           ->where('company_id', $user->company_id)
                           ->whereIn('audience_role', $roles);
                    });
                }
            })
            ->orderByDesc('id');
    }

    public function unreadCount(User $user): int
    {
        return $this->queryFor($user)->where('is_read', false)->count();
    }
}
