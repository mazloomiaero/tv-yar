@php
    $isCustom = \App\Support\AdminMenuCatalog::isCustomKey($node['key']);
    $defaultLabel = $isCustom
        ? ($node['label'] ?: 'لینک سفارشی')
        : ($catalog[$node['key']]['label'] ?? $node['key']);
    $labelValue = $node['label'] ?? '';
    $urlValue = $node['url'] ?? '';
@endphp
<li
    class="ui-menu-editor__item"
    data-menu-item
    data-key="{{ $node['key'] }}"
    @if ($isCustom) data-menu-custom="1" @endif
    draggable="true"
>
    <div class="ui-menu-editor__row">
        <span class="ui-menu-editor__handle" title="جابه‌جایی" aria-hidden="true">⋮⋮</span>
        <div class="ui-menu-editor__fields">
            <input
                type="text"
                class="ui-input"
                data-menu-label
                value="{{ $labelValue }}"
                placeholder="{{ $defaultLabel }}"
                maxlength="80"
                @if ($isCustom) required @endif
            >
            @if ($isCustom)
                <input
                    type="text"
                    class="ui-input"
                    data-menu-url
                    value="{{ $urlValue }}"
                    placeholder="/admin/..."
                    maxlength="500"
                    dir="ltr"
                >
                <p class="ui-menu-editor__meta">لینک سفارشی · مسیر نسبی همین سامانه</p>
            @else
                <p class="ui-menu-editor__meta">{{ $defaultLabel }} · <span dir="ltr">{{ $node['key'] }}</span></p>
            @endif
        </div>
        <div class="ui-menu-editor__actions">
            <button type="button" class="ui-btn-ghost" data-menu-up title="بالا">↑</button>
            <button type="button" class="ui-btn-ghost" data-menu-down title="پایین">↓</button>
            <button type="button" class="ui-btn-ghost" data-menu-indent title="زیرمنو کردن" @disabled(($depth ?? 0) > 0)>↳</button>
            <button type="button" class="ui-btn-ghost" data-menu-outdent title="خروج از زیرمنو" @disabled(($depth ?? 0) < 1)>↰</button>
            <button type="button" class="ui-btn-ghost text-red-600" data-menu-remove title="حذف از منو">حذف</button>
        </div>
    </div>
    <ul class="ui-menu-editor__children" data-menu-children>
        @foreach (($node['children'] ?? []) as $child)
            @include('admin.menu._item', ['node' => $child, 'catalog' => $catalog, 'depth' => 1])
        @endforeach
    </ul>
</li>
