@extends('layouts.admin')

@section('content')
    <x-dashboard.hero
        eyebrow="امنیت و دسترسی"
        title="دسترسی نقش‌ها"
        subtitle="برای هر نقش مشخص کنید کدام مجوزهای سامانه فعال باشد."
    />

    <div class="dash-table-panel">
        <x-table>
            <x-slot:head>
                <th>نقش</th>
                <th>تعداد مجوز</th>
                <th></th>
            </x-slot:head>
            @foreach ($roles as $role)
                @php
                    $roleEnum = \App\Support\RoleName::tryFrom($role->name);
                @endphp
                <tr>
                    <td class="font-medium text-slate-900">{{ $roleEnum?->label() ?? $role->name }}</td>
                    <td>{{ $role->permissions_count }}</td>
                    <td>
                        <a class="ui-link" href="{{ route('admin.roles.edit', $role) }}">ویرایش دسترسی</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </div>
@endsection
