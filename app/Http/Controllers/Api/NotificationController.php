<?php

namespace App\Http\Controllers\Api;

use App\Models\Notification;
use App\Support\ApiList;
use Illuminate\Http\Request;

class NotificationController extends ApiController
{
    /** GET /notifications?filter=all|unread|read */
    public function index(Request $request)
    {
        $query = Notification::orderByDesc('date');
        match ($request->query('filter')) {
            'unread' => $query->where('read', false),
            'read' => $query->where('read', true),
            default => null,
        };
        $res = ApiList::paginate($query, $request, ['text'], ignore: ['filter']);

        return [...$res, 'unread' => Notification::where('read', false)->count()];
    }

    public function toggleRead($id)
    {
        $n = $this->findOr404(Notification::class, $id);
        $n->update(['read' => ! $n->read]);

        return $n->fresh();
    }

    public function destroy($id)
    {
        Notification::whereKey($id)->delete();

        return ['ok' => true];
    }
}
