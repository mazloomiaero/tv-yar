@extends('layouts.admin')

@section('content')
    <x-page-header title="وضعیت‌های خدمت">
        <x-slot:actions>
            <x-button href="{{ route('admin.service-statuses.create') }}">وضعیت جدید</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($serviceStatuses->isEmpty())
        <x-empty-state>وضعیتی ثبت نشده است.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>نام</th>
                <th></th>
            </x-slot:head>
            @foreach ($serviceStatuses as $serviceStatus)
                <tr>
                    <td>{{ $serviceStatus->name }}</td>
                    <td class="text-left ps-8">
                        <div class="flex flex-wrap items-center justify-end gap-4">
                            <a class="text-sm font-semibold hover:underline" style="color:#059669" href="{{ route('admin.service-statuses.edit', $serviceStatus) }}">ویرایش</a>
                            <form method="POST" action="{{ route('admin.service-statuses.destroy', $serviceStatus) }}" onsubmit="return confirm('این وضعیت حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold hover:underline" style="color:#dc2626">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
