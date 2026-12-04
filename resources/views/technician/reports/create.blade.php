@extends('layouts.technician')

@php
    $catalogParts = $parts;
    $oldParts = collect(old('parts', []))->values()->all();
    $imageKindLabels = [
        'problems' => 'مشکل',
        'before' => 'قبل از تعمیر',
        'after' => 'بعد از تعمیر',
        'damaged-parts' => 'قطعات آسیب‌دیده',
    ];
@endphp

@section('content')
    <x-page-header title="ثبت گزارش خدمت" subtitle="درخواست: {{ $serviceRequest?->request_number }}" />

    <form method="POST" action="{{ route('technician.reports.store', $assignment) }}" enctype="multipart/form-data" data-report-form>
        @csrf
        <x-form-shell kicker="گزارش" title="ثبت گزارش خدمت" subtitle="شرح کار را بنویسید؛ در صورت نیاز قطعه یا تصویر اضافه کنید، سپس وضعیت بعدی را انتخاب کنید.">
            <div class="ui-field ui-field--full">
                <label for="description" class="ui-label">شرح گزارش <span class="ui-required">*</span></label>
                <textarea id="description" name="description" required minlength="10" class="ui-textarea" rows="5">{{ old('description') }}</textarea>
                <p class="ui-form-section__hint">حداقل ۱۰ نویسه.</p>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="ui-form-section">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="ui-form-section__title">قطعات</h3>
                        <p class="ui-form-section__hint">اختیاری. قیمت قطعه کاتالوگ ثابت است؛ برای قطعه آزاد نام و قیمت واحد الزامی است.</p>
                    </div>
                    <x-button type="button" variant="secondary" data-add-part>افزودن قطعه</x-button>
                </div>
            </div>

            <div class="space-y-4" data-parts-list>
                @foreach ($oldParts as $i => $oldPart)
                    @php
                        $selectedPartId = (string) ($oldPart['part_id'] ?? '');
                        $selectedPart = $catalogParts->first(fn ($part): bool => (string) $part->id === $selectedPartId);
                        $priceLocked = $selectedPart !== null;
                        $priceValue = $priceLocked ? $selectedPart->default_unit_price : ($oldPart['unit_price'] ?? '');
                    @endphp
                    <fieldset class="ui-fieldset" data-part-row>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <legend class="ui-legend !mb-0">سطر قطعه</legend>
                            <button type="button" class="text-sm font-semibold text-red-600 hover:text-red-700" data-remove-part>حذف</button>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="ui-label">قطعه کاتالوگ</label>
                                <select name="parts[{{ $i }}][part_id]" class="ui-select" data-part-select>
                                    <option value="">قطعه متن آزاد</option>
                                    @foreach ($catalogParts as $part)
                                        <option value="{{ $part->id }}" data-price="{{ $part->default_unit_price }}" @selected($selectedPartId === (string) $part->id)>
                                            {{ $part->name }} ({{ $part->default_unit_price }} / {{ $part->unit }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">نام (برای قطعه آزاد)</label>
                                <input type="text" name="parts[{{ $i }}][name]" value="{{ $oldPart['name'] ?? '' }}" maxlength="150" class="ui-input">
                            </div>
                            <div>
                                <label class="ui-label">مقدار</label>
                                <input type="text" name="parts[{{ $i }}][quantity]" value="{{ $oldPart['quantity'] ?? '' }}" class="ui-input" required>
                            </div>
                            <div>
                                <label class="ui-label">قیمت واحد</label>
                                <input type="text" name="parts[{{ $i }}][unit_price]" value="{{ $priceValue }}" class="ui-input" data-unit-price @readonly($priceLocked)>
                            </div>
                        </div>
                    </fieldset>
                @endforeach
            </div>

            <div class="ui-form-section">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="ui-form-section__title">تصاویر</h3>
                        <p class="ui-form-section__hint">اختیاری. فرمت‌های مجاز: JPEG، PNG، WebP</p>
                    </div>
                    <x-button type="button" variant="secondary" data-add-image>افزودن تصویر</x-button>
                </div>
            </div>

            <div class="space-y-4" data-images-list></div>

            <div class="ui-field">
                <label for="status_id" class="ui-label">وضعیت بعدی <span class="ui-required">*</span></label>
                <select id="status_id" name="status_id" required class="ui-select">
                    <option value="">انتخاب وضعیت</option>
                    @foreach ($allowedStatuses as $status)
                        <option value="{{ $status->id }}" @selected((string) old('status_id') === (string) $status->id)>
                            {{ $status->name }}
                        </option>
                    @endforeach
                </select>
                @if ($serviceRequest?->status)
                    <p class="ui-form-section__hint">وضعیت فعلی: {{ $serviceRequest->status->name }}</p>
                @endif
                @error('status_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-slot:actions>
                <x-button>ذخیره گزارش</x-button>
                <x-button variant="secondary" href="{{ route('technician.assignments.show', $assignment) }}">بازگشت</x-button>
            </x-slot:actions>
        </x-form-shell>
    </form>

    <template id="part-row-template">
        <fieldset class="ui-fieldset" data-part-row>
            <div class="mb-3 flex items-center justify-between gap-3">
                <legend class="ui-legend !mb-0">سطر قطعه</legend>
                <button type="button" class="text-sm font-semibold text-red-600 hover:text-red-700" data-remove-part>حذف</button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="ui-label">قطعه کاتالوگ</label>
                    <select class="ui-select" data-part-select data-name="part_id">
                        <option value="">قطعه متن آزاد</option>
                        @foreach ($catalogParts as $part)
                            <option value="{{ $part->id }}" data-price="{{ $part->default_unit_price }}">
                                {{ $part->name }} ({{ $part->default_unit_price }} / {{ $part->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ui-label">نام (برای قطعه آزاد)</label>
                    <input type="text" maxlength="150" class="ui-input" data-name="name">
                </div>
                <div>
                    <label class="ui-label">مقدار</label>
                    <input type="text" class="ui-input" data-name="quantity" required>
                </div>
                <div>
                    <label class="ui-label">قیمت واحد</label>
                    <input type="text" class="ui-input" data-name="unit_price" data-unit-price>
                </div>
            </div>
        </fieldset>
    </template>

    <template id="image-row-template">
        <fieldset class="ui-fieldset" data-image-row>
            <div class="mb-3 flex items-center justify-between gap-3">
                <legend class="ui-legend !mb-0">سطر تصویر</legend>
                <button type="button" class="text-sm font-semibold text-red-600 hover:text-red-700" data-remove-image>حذف</button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="ui-label">نوع تصویر</label>
                    <select class="ui-select" data-image-kind>
                        @foreach ($imageKinds as $kind)
                            <option value="{{ $kind->value }}">{{ $imageKindLabels[$kind->value] ?? $kind->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ui-label">فایل</label>
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="ui-file" data-image-file>
                </div>
            </div>
        </fieldset>
    </template>

    <script>
        (function () {
            var form = document.querySelector('[data-report-form]');
            if (!form) {
                return;
            }

            var partsList = form.querySelector('[data-parts-list]');
            var imagesList = form.querySelector('[data-images-list]');
            var partTemplate = document.getElementById('part-row-template');
            var imageTemplate = document.getElementById('image-row-template');
            var partIndex = partsList ? partsList.querySelectorAll('[data-part-row]').length : 0;

            function bindPartRow(row) {
                var select = row.querySelector('[data-part-select]');
                var price = row.querySelector('[data-unit-price]');
                if (!select || !price) {
                    return;
                }

                function sync() {
                    var option = select.options[select.selectedIndex];
                    var catalogPrice = option ? option.getAttribute('data-price') : '';

                    if (catalogPrice) {
                        if (!price.readOnly) {
                            price.setAttribute('data-free-price', price.value);
                        }
                        price.value = catalogPrice;
                        price.readOnly = true;
                        return;
                    }

                    if (price.readOnly) {
                        var saved = price.getAttribute('data-free-price');
                        price.value = saved === null ? '' : saved;
                        price.readOnly = false;
                    }
                }

                select.addEventListener('change', sync);
                sync();
            }

            function wirePartNames(row, index) {
                row.querySelectorAll('[data-name]').forEach(function (el) {
                    el.setAttribute('name', 'parts[' + index + '][' + el.getAttribute('data-name') + ']');
                });
                var select = row.querySelector('[data-part-select]');
                if (select && !select.getAttribute('name')) {
                    select.setAttribute('name', 'parts[' + index + '][part_id]');
                }
            }

            function addPartRow() {
                if (!partTemplate || !partsList) {
                    return;
                }

                var node = partTemplate.content.firstElementChild.cloneNode(true);
                wirePartNames(node, partIndex);
                partIndex += 1;
                partsList.appendChild(node);
                bindPartRow(node);
            }

            function addImageRow() {
                if (!imageTemplate || !imagesList) {
                    return;
                }

                var node = imageTemplate.content.firstElementChild.cloneNode(true);
                var kind = node.querySelector('[data-image-kind]');
                var file = node.querySelector('[data-image-file]');

                function syncName() {
                    if (!kind || !file) {
                        return;
                    }
                    file.setAttribute('name', 'images[' + kind.value + '][]');
                }

                kind.addEventListener('change', syncName);
                syncName();
                imagesList.appendChild(node);
            }

            form.querySelector('[data-add-part]')?.addEventListener('click', function (event) {
                event.preventDefault();
                addPartRow();
            });

            form.querySelector('[data-add-image]')?.addEventListener('click', function (event) {
                event.preventDefault();
                addImageRow();
            });

            form.addEventListener('click', function (event) {
                var removePart = event.target.closest('[data-remove-part]');
                if (removePart) {
                    event.preventDefault();
                    removePart.closest('[data-part-row]')?.remove();
                    return;
                }

                var removeImage = event.target.closest('[data-remove-image]');
                if (removeImage) {
                    event.preventDefault();
                    removeImage.closest('[data-image-row]')?.remove();
                }
            });

            partsList?.querySelectorAll('[data-part-row]').forEach(bindPartRow);
        })();
    </script>
@endsection
