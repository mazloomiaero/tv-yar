@extends('layouts.admin')

@section('content')
    <x-dashboard.hero
        eyebrow="پیامک"
        title="تاریخچه پیامک"
        subtitle="وضعیت ارسال پیامک‌های OTP، ثبت درخواست و ارجاع تکنسین."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.sms-settings.edit') }}" variant="secondary">تنظیمات پیامک</x-button>
        </x-slot:actions>
    </x-dashboard.hero>

    <x-form-shell kicker="فیلتر" title="جستجو در تاریخچه" subtitle="بر اساس وضعیت ارسال یا شماره گیرنده فیلتر کنید." class="mb-6">
        <form method="GET" action="{{ route('admin.sms-messages.index') }}" class="ui-form-grid">
            <div class="ui-field">
                <label for="status" class="ui-label">وضعیت</label>
                <select id="status" name="status" class="ui-select">
                    <option value="">همه</option>
                    <option value="sent" @selected($status === 'sent')>ارسال شد</option>
                    <option value="failed" @selected($status === 'failed')>ناموفق</option>
                    <option value="skipped" @selected($status === 'skipped')>رد شد</option>
                </select>
            </div>
            <div class="ui-field">
                <label for="recipient" class="ui-label">شماره</label>
                <input id="recipient" type="text" name="recipient" value="{{ $recipient }}" class="ui-input" dir="ltr" placeholder="09...">
            </div>
            <div class="ui-field flex items-end">
                <x-button type="submit">اعمال فیلتر</x-button>
            </div>
        </form>
    </x-form-shell>

    @if ($messages->isEmpty())
        <x-empty-state>هنوز پیامکی ثبت نشده است.</x-empty-state>
    @else
        <div class="dash-table-panel">
            <x-table>
                <x-slot:head>
                    <th>زمان</th>
                    <th>گیرنده</th>
                    <th>نوع</th>
                    <th>مخاطب</th>
                    <th>پترن</th>
                    <th>وضعیت</th>
                    <th>توضیح</th>
                </x-slot:head>
                @foreach ($messages as $message)
                    <tr>
                        <td><x-jalali :value="$message->created_at" with-time /></td>
                        <td dir="ltr">{{ $message->recipient !== '' ? $message->recipient : '—' }}</td>
                        <td>{{ $message->purposeLabel() }}</td>
                        <td>{{ $message->audienceLabel() }}</td>
                        <td dir="ltr">{{ $message->pattern_code ?: '—' }}</td>
                        <td>
                            @if ($message->status === 'sent')
                                <span class="ui-badge">{{ $message->statusLabel() }}</span>
                            @elseif ($message->status === 'failed')
                                <span class="font-semibold text-red-600">{{ $message->statusLabel() }}</span>
                            @else
                                <span class="text-slate-600">{{ $message->statusLabel() }}</span>
                            @endif
                        </td>
                        <td class="max-w-xs text-sm text-slate-600">
                            {{ $message->error_message ?: '—' }}
                            @if ($message->related_type === 'service_request' && $message->related_id)
                                <div class="mt-1 text-xs text-slate-400">درخواست #{{ $message->related_id }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <div class="mt-4">
            {{ $messages->links() }}
        </div>
    @endif
@endsection
