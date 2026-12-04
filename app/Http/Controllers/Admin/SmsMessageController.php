<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsMessageController extends Controller
{
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $recipient = trim((string) $request->query('recipient', ''));

        $messages = SmsMessage::query()
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($recipient !== '', fn ($query) => $query->where('recipient', 'like', '%'.$recipient.'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.sms-messages.index', [
            'title' => 'تاریخچه پیامک',
            'messages' => $messages,
            'status' => $status,
            'recipient' => $recipient,
        ]);
    }
}
