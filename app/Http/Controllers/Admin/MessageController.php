<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $unreadOnly = $request->query('filter') === 'unread';

        return view('admin.messages.index', [
            'messages' => ContactMessage::when($unreadOnly, fn ($q) => $q->where('is_read', false))
                ->latest()->latest('id')->paginate(15)->withQueryString(),
            'unreadOnly' => $unreadOnly,
            'unreadCount' => ContactMessage::where('is_read', false)->count(),
            'totalCount' => ContactMessage::count(),
        ]);
    }

    public function read(ContactMessage $message)
    {
        $message->update(['is_read' => true]);

        return back()->with('success', 'বার্তাটি পঠিত হিসেবে চিহ্নিত হয়েছে।');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return back()->with('success', 'বার্তাটি মুছে ফেলা হয়েছে।');
    }
}
