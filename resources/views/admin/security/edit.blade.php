@extends('layouts.admin')

@section('content')
    <x-dashboard.hero
        eyebrow="امنیت"
        title="امنیت سایت"
        subtitle="بلاک دستی آی‌پی و قوانین خودکار برای مسیرها، رمز اشتباه و نام‌های کاربری تله."
    />

    <div class="space-y-6">
        <x-form-shell kicker="بلاک دستی" title="افزودن آی‌پی" subtitle="آی‌پی همین نشست خودتان بلاک نمی‌شود.">
            <form method="POST" action="{{ route('admin.security.ips.store') }}" class="space-y-4">
                @csrf
                <div class="ui-form-grid">
                    <div class="ui-field">
                        <label for="ip" class="ui-label">آی‌پی <span class="ui-required">*</span></label>
                        <input id="ip" type="text" name="ip" value="{{ old('ip') }}" required class="ui-input" dir="ltr" placeholder="203.0.113.10">
                        @error('ip')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="ui-field">
                        <label for="reason" class="ui-label">دلیل</label>
                        <input id="reason" type="text" name="reason" value="{{ old('reason') }}" maxlength="255" class="ui-input">
                    </div>
                </div>
                <x-button>بلاک</x-button>
            </form>
        </x-form-shell>

        <x-dashboard.section title="آی‌پی‌های بلاک‌شده" subtitle="{{ count($blocked) }} مورد فعال">
            @if ($blocked === [])
                <x-empty-state>آی‌پی بلاک‌شده‌ای نیست.</x-empty-state>
            @else
                <div class="dash-table-panel">
                    <x-table>
                        <x-slot:head>
                            <th>آی‌پی</th>
                            <th>دلیل</th>
                            <th>منبع</th>
                            <th>زمان</th>
                            <th></th>
                        </x-slot:head>
                        @foreach ($blocked as $row)
                            <tr>
                                <td dir="ltr">{{ $row['ip'] }}</td>
                                <td>{{ $row['reason'] ?: '—' }}</td>
                                <td>{{ $row['source'] }}</td>
                                <td><x-jalali :value="$row['blocked_at'] ?: null" with-time /></td>
                                <td>
                                    <form method="POST" action="{{ route('admin.security.ips.destroy') }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="ip" value="{{ $row['ip'] }}">
                                        <button type="submit" class="ui-link text-red-600">رفع بلاک</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                </div>
            @endif
        </x-dashboard.section>

        <form method="POST" action="{{ route('admin.security.rules.update') }}">
            @csrf
            @method('PUT')
            <x-form-shell kicker="قوانین" title="بلاک خودکار" subtitle="مسیرهای حساس و تلاش ناموفق ورود.">
                <div class="ui-field">
                    <label for="paths" class="ui-label">مسیرهای ممنوع (هر خط یک مسیر)</label>
                    <textarea id="paths" name="paths" rows="5" class="ui-textarea" dir="ltr" placeholder="/wp-admin">{{ old('paths', $paths) }}</textarea>
                    <p class="ui-form-section__hint">مسیرهای پنل ادمین و ورود را اینجا نگذارید.</p>
                    @error('paths')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ui-form-grid">
                    <div class="ui-field">
                        <label for="password_attempts" class="ui-label">حد تلاش رمز اشتباه</label>
                        <input id="password_attempts" type="number" min="0" max="30" name="password_attempts" value="{{ old('password_attempts', $passwordAttempts) }}" required class="ui-input" dir="ltr">
                        <p class="ui-form-section__hint">صفر یعنی خاموش.</p>
                        @error('password_attempts')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="ui-field">
                    <label for="usernames" class="ui-label">نام‌های کاربری تله (هر خط یکی)</label>
                    <textarea id="usernames" name="usernames" rows="4" class="ui-textarea" dir="ltr" placeholder="admin&#10;root">{{ old('usernames', $usernames) }}</textarea>
                    @error('usernames')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-slot:actions>
                    <x-button>ذخیره قوانین</x-button>
                </x-slot:actions>
            </x-form-shell>
        </form>
    </div>
@endsection
