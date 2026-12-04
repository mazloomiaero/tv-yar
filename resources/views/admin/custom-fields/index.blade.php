@extends('layouts.admin')

@section('content')
    <x-page-header title="فیلدهای سفارشی">
        <x-slot:actions>
            <x-button href="{{ route('admin.custom-fields.create') }}">فیلد جدید</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($customFields->isEmpty())
        <x-empty-state>فیلدی ثبت نشده است.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>نام</th>
                <th></th>
            </x-slot:head>
            @foreach ($customFields as $customField)
                <tr>
                    <td>{{ $customField->name }}</td>
                    <td class="text-left ps-8">
                        <div class="flex flex-wrap items-center justify-end gap-4">
                            <a class="text-sm font-semibold hover:underline" style="color:#059669" href="{{ route('admin.custom-fields.edit', $customField) }}">ویرایش</a>
                            <form method="POST" action="{{ route('admin.custom-fields.destroy', $customField) }}" onsubmit="return confirm('این فیلد سفارشی حذف شود؟')">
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
