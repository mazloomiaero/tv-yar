@extends('layouts.admin')

@section('content')
    <x-dashboard.hero
        eyebrow="ظاهر پنل"
        title="سفارشی‌سازی منو"
        subtitle="ترتیب آیتم‌ها را عوض کنید، زیرمنو بسازید، برچسب‌ها را تغییر دهید و لینک سفارشی اضافه کنید."
    />

    <form method="POST" action="{{ route('admin.menu.update') }}" data-menu-editor>
        @csrf
        @method('PUT')
        <input type="hidden" name="tree" value="[]" data-menu-tree-input>

        <x-form-shell kicker="منو" title="ساختار ناوبری" subtitle="برای زیرمنو کردن، آیتم را یک سطح به داخل بکشید یا از دکمه «زیرمنو» استفاده کنید.">
            <div class="ui-menu-editor">
                <ul class="ui-menu-editor__list" data-menu-list>
                    @foreach ($tree as $node)
                        @include('admin.menu._item', ['node' => $node, 'catalog' => $catalog, 'depth' => 0])
                    @endforeach
                </ul>

                <div class="ui-menu-editor__available">
                    <p class="ui-form-section__title mb-2">لینک سفارشی</p>
                    <div class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]" data-menu-custom-form>
                        <input
                            type="text"
                            class="ui-input"
                            data-menu-custom-label
                            placeholder="برچسب منو"
                            maxlength="80"
                        >
                        <input
                            type="text"
                            class="ui-input"
                            data-menu-custom-url
                            placeholder="/admin/..."
                            maxlength="500"
                            dir="ltr"
                        >
                        <button type="button" class="ui-btn-secondary" data-menu-custom-add>افزودن</button>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">فقط مسیر نسبی همین سامانه (مثل <span dir="ltr">/admin/staff</span>). برای گروه بدون لینک، آدرس را خالی بگذارید و بعد زیرمنو اضافه کنید.</p>
                </div>

                <div class="ui-menu-editor__available" @class(['hidden' => $available === []]) data-menu-available-wrap>
                    <p class="ui-form-section__title mb-2">افزودن از کاتالوگ</p>
                    <div class="flex flex-wrap gap-2" data-menu-available>
                        @foreach ($available as $item)
                            <button
                                type="button"
                                class="ui-btn-secondary"
                                data-menu-add
                                data-key="{{ $item['key'] }}"
                                data-label="{{ $item['label'] }}"
                            >
                                + {{ $item['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-slot:actions>
                <x-button>ذخیره منو</x-button>
                <x-button variant="secondary" href="{{ route('admin.dashboard') }}">بازگشت</x-button>
            </x-slot:actions>
        </x-form-shell>
    </form>

    <form method="POST" action="{{ route('admin.menu.reset') }}" class="mt-4" onsubmit="return confirm('منو به حالت پیش‌فرض برگردد؟');">
        @csrf
        <x-button variant="ghost" type="submit">بازنشانی منوی پیش‌فرض</x-button>
    </form>
@endsection
