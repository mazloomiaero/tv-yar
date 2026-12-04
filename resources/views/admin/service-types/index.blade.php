@extends('layouts.admin')

@section('content')
    <x-page-header title="انواع خدمات">
        <x-slot:actions>
            <x-button href="{{ route('admin.service-types.create') }}">نوع خدمت جدید</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($serviceTypes->isEmpty())
        <x-empty-state>نوع خدمتی ثبت نشده است.</x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>نام</th>
                <th></th>
            </x-slot:head>
            @foreach ($serviceTypes as $serviceType)
                <tr>
                    <td>{{ $serviceType->name }}</td>
                    <td class="text-left ps-8">
                        <div class="flex flex-wrap items-center justify-end gap-4">
                            <a class="text-sm font-semibold hover:underline" style="color:#059669" href="{{ route('admin.service-types.edit', $serviceType) }}">ویرایش</a>
                            <form method="POST" action="{{ route('admin.service-types.destroy', $serviceType) }}" onsubmit="return confirm('این نوع خدمت حذف شود؟')">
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
