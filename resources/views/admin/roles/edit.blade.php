@extends('layouts.admin')

@php
    $groupLabels = [
        'customers' => 'مشتریان',
        'devices' => 'دستگاه‌ها',
        'requests' => 'درخواست‌ها',
        'reports' => 'گزارش‌ها',
        'invoices' => 'فاکتورها',
        'payments' => 'پرداخت‌ها',
        'feedback' => 'بازخورد',
    ];
    $roleEnum = \App\Support\RoleName::tryFrom($role->name);
@endphp

@section('content')
    <x-dashboard.hero
        eyebrow="دسترسی"
        title="{{ $roleEnum?->label() ?? $role->name }}"
        subtitle="مجوزهای این نقش را انتخاب کنید."
    >
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('admin.roles.index') }}">بازگشت</x-button>
        </x-slot:actions>
    </x-dashboard.hero>

    @if ($locked)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            نقش مدیر شرکت همیشه همه مجوزها را دارد و قابل کاهش نیست.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.roles.update', $role) }}">
        @csrf
        @method('PUT')
        <x-form-shell kicker="مجوزها" title="ماتریس دسترسی" subtitle="فقط مجوزهای تعریف‌شده در قرارداد سامانه.">
            @foreach ($permissionGroups as $group => $permissions)
                <fieldset class="ui-fieldset" @disabled($locked)>
                    <legend class="ui-legend">{{ $groupLabels[$group] ?? $group }}</legend>
                    <div class="ui-check-grid">
                        @foreach ($permissions as $permission)
                            <label class="ui-check-pill">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->name }}"
                                    class="ui-checkbox"
                                    @checked(in_array($permission->name, old('permissions', $selected), true))
                                    @disabled($locked)
                                >
                                <span>{{ $permission->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <x-slot:actions>
                @unless ($locked)
                    <x-button>ذخیره</x-button>
                @endunless
                <x-button variant="secondary" href="{{ route('admin.roles.index') }}">بازگشت</x-button>
            </x-slot:actions>
        </x-form-shell>
    </form>
@endsection
