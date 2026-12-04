@php
    $user = auth('web')->user();
    $adminNav = app(\App\Support\AdminMenuStore::class)->navigation();
@endphp

<x-layouts.panel
    :title="$title ?? 'مدیریت'"
    panel-label="پنل مدیر"
    logout-route="logout"
    :user-label="$user?->username"
    :profile-route="route('admin.profile.edit')"
>
    <x-slot:nav>
        <x-admin-nav :items="$adminNav" />
    </x-slot:nav>

    @yield('content')
</x-layouts.panel>
