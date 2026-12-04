@extends($layout)

@section('content')
    <x-page-header title="پروفایل من" subtitle="مشخصات تماس و رمز عبور حساب خود را مدیریت کنید." />

    <x-card class="mb-6">
        <dl class="ui-dl">
            <div>
                <dt>نام کاربری ورود</dt>
                <dd dir="ltr">{{ $user->username }}</dd>
            </div>
            <div>
                <dt>نقش‌ها</dt>
                <dd>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($user->roles as $role)
                            <span class="ui-badge">{{ $role->name }}</span>
                        @empty
                            —
                        @endforelse
                    </div>
                </dd>
            </div>
        </dl>
        <p class="mt-3 text-xs text-slate-500">نام کاربری فقط توسط مدیر سیستم قابل تغییر است.</p>
    </x-card>

    <form method="POST" action="{{ route($updateRoute) }}">
        @csrf
        @method('PUT')
        <x-form-shell kicker="حساب" title="ویرایش پروفایل" subtitle="نام، شماره همراه و رمز عبور اختیاری.">
            <div class="ui-form-grid">
                <div class="ui-field">
                    <label for="first_name" class="ui-label">نام <span class="ui-required">*</span></label>
                    <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $user->first_name ?: $user->givenName()) }}" maxlength="100" required class="ui-input">
                    @error('first_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="ui-field">
                    <label for="last_name" class="ui-label">نام خانوادگی <span class="ui-required">*</span></label>
                    <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $user->last_name ?: $user->familyName()) }}" maxlength="100" required class="ui-input">
                    @error('last_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="ui-field">
                    <label for="mobile" class="ui-label">شماره همراه <span class="ui-required">*</span></label>
                    <input id="mobile" type="text" name="mobile" value="{{ old('mobile', $user->mobile) }}" maxlength="11" required class="ui-input" dir="ltr">
                    @error('mobile')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <fieldset class="ui-fieldset">
                <legend class="ui-legend">تغییر رمز عبور</legend>
                <div class="ui-form-grid">
                    <div class="ui-field">
                        <label for="password" class="ui-label">رمز عبور جدید</label>
                        <input id="password" type="password" name="password" class="ui-input" autocomplete="new-password">
                        <p class="ui-form-section__hint">در صورت خالی بودن، رمز فعلی حفظ می‌شود.</p>
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="ui-field">
                        <label for="password_confirmation" class="ui-label">تأیید رمز عبور</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="ui-input" autocomplete="new-password">
                    </div>
                </div>
            </fieldset>

            <x-slot:actions>
                <x-button>ذخیره پروفایل</x-button>
            </x-slot:actions>
        </x-form-shell>
    </form>
@endsection
