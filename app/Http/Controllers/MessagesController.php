<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\NotificationService;

class MessagesController extends Controller
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function index(Request $request)
    {
        $list = $this->notifications->queryFor($request->user())->limit(200)->get();
        $this->notifications->queryFor($request->user())->where('is_read', false)->update(['is_read' => true]);
        return view('messages.index', compact('list'));
    }
}