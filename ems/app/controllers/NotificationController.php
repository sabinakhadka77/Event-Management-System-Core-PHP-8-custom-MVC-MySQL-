<?php
class NotificationController extends Controller
{
    public function index(): void
    {
        $items = Notification::recent(Auth::id());
        $this->view('notifications/index', ['title' => 'Notifications', 'items' => $items]);
        Notification::markAllRead(Auth::id());      // after render so unread items are still highlighted
    }
}
