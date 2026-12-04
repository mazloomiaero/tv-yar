@extends('layouts.admin')

@section('content')
    <x-page-header title="کاتالوگ قطعات">
        <x-slot:actions>
            <x-button href="{{ route('admin.parts.create') }}">قطعه جدید</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($parts->isEmpty())
        <x-empty-state>قطعه‌ای ثبت نشده است.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>نام</th>
                <th>کد</th>
                <th>قیمت واحد</th>
                <th>واحد</th>
                <th>وضعیت</th>
                <th></th>
            </x-slot:head>
            @foreach ($parts as $part)
                <tr>
                    <td>{{ $part->name }}</td>
                    <td>{{ $part->code }}</td>
                    <td>{{ $part->default_unit_price }}</td>
                    <td>{{ $part->unit }}</td>
                    <td>{{ $part->status }}</td>
                    <td class="text-left ps-8">
                        <div class="flex flex-wrap items-center justify-end gap-4">
                            <a class="text-sm font-semibold hover:underline" style="color:#059669" href="{{ route('admin.parts.edit', $part) }}">ویرایش</a>
                            <form method="POST" action="{{ route('admin.parts.destroy', $part) }}" onsubmit="return confirm('این قطعه حذف شود؟')">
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
