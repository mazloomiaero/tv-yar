function serializeList(list) {
    return Array.from(list.children)
        .filter((el) => el.matches('[data-menu-item]'))
        .map((item) => {
            const labelInput = item.querySelector(':scope > .ui-menu-editor__row [data-menu-label]');
            const urlInput = item.querySelector(':scope > .ui-menu-editor__row [data-menu-url]');
            const childrenList = item.querySelector(':scope > [data-menu-children]');
            const label = labelInput?.value?.trim() || null;
            const url = urlInput?.value?.trim() || null;

            return {
                key: item.dataset.key,
                label,
                url: item.dataset.menuCustom === '1' ? url : null,
                children: childrenList ? serializeList(childrenList) : [],
            };
        });
}

function syncTreeInput(root) {
    const input = root.querySelector('[data-menu-tree-input]');
    const list = root.querySelector('[data-menu-list]');
    if (!input || !list) {
        return;
    }
    input.value = JSON.stringify(serializeList(list));
}

function moveItem(item, direction) {
    const parent = item.parentElement;
    if (!parent) {
        return;
    }
    if (direction < 0 && item.previousElementSibling) {
        parent.insertBefore(item, item.previousElementSibling);
    }
    if (direction > 0 && item.nextElementSibling) {
        parent.insertBefore(item.nextElementSibling, item);
    }
}

function indentItem(item) {
    const prev = item.previousElementSibling;
    if (!prev || !prev.matches('[data-menu-item]')) {
        return;
    }
    if (item.querySelector(':scope > [data-menu-children] [data-menu-item]')) {
        return;
    }
    const nested = prev.querySelector(':scope > [data-menu-children]');
    if (!nested) {
        return;
    }
    nested.appendChild(item);
}

function outdentItem(item) {
    const parentItem = item.parentElement?.closest('[data-menu-item]');
    if (!parentItem) {
        return;
    }
    const parentList = parentItem.parentElement;
    if (!parentList) {
        return;
    }
    parentList.insertBefore(item, parentItem.nextElementSibling);
}

function removeItem(item, root) {
    const key = item.dataset.key;
    const isCustom = item.dataset.menuCustom === '1';
    const label = item.querySelector('[data-menu-label]')?.placeholder || key;
    item.remove();

    if (isCustom || !key) {
        return;
    }

    const available = root.querySelector('[data-menu-available]');
    const wrap = root.querySelector('[data-menu-available-wrap]');
    if (!available) {
        return;
    }
    if (available.querySelector(`[data-menu-add][data-key="${key}"]`)) {
        return;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'ui-btn-secondary';
    button.dataset.menuAdd = '1';
    button.dataset.key = key;
    button.dataset.label = label;
    button.textContent = `+ ${label}`;
    available.appendChild(button);
    wrap?.classList.remove('hidden');
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function createItem(key, label, { custom = false, url = '' } = {}) {
    const li = document.createElement('li');
    li.className = 'ui-menu-editor__item';
    li.dataset.menuItem = '1';
    li.dataset.key = key;
    if (custom) {
        li.dataset.menuCustom = '1';
    }
    li.draggable = true;

    const safeLabel = escapeHtml(label);
    const safeKey = escapeHtml(key);
    const safeUrl = escapeHtml(url);
    const fields = custom
        ? `
            <input type="text" class="ui-input" data-menu-label value="${safeLabel}" placeholder="برچسب منو" maxlength="80" required>
            <input type="text" class="ui-input" data-menu-url value="${safeUrl}" placeholder="/admin/..." maxlength="500" dir="ltr">
            <p class="ui-menu-editor__meta">لینک سفارشی · مسیر نسبی همین سامانه</p>
        `
        : `
            <input type="text" class="ui-input" data-menu-label value="" placeholder="${safeLabel}" maxlength="80">
            <p class="ui-menu-editor__meta">${safeLabel} · <span dir="ltr">${safeKey}</span></p>
        `;

    li.innerHTML = `
        <div class="ui-menu-editor__row">
            <span class="ui-menu-editor__handle" aria-hidden="true">⋮⋮</span>
            <div class="ui-menu-editor__fields">
                ${fields}
            </div>
            <div class="ui-menu-editor__actions">
                <button type="button" class="ui-btn-ghost" data-menu-up title="بالا">↑</button>
                <button type="button" class="ui-btn-ghost" data-menu-down title="پایین">↓</button>
                <button type="button" class="ui-btn-ghost" data-menu-indent title="زیرمنو کردن">↳</button>
                <button type="button" class="ui-btn-ghost" data-menu-outdent title="خروج از زیرمنو">↰</button>
                <button type="button" class="ui-btn-ghost text-red-600" data-menu-remove title="حذف از منو">حذف</button>
            </div>
        </div>
        <ul class="ui-menu-editor__children" data-menu-children></ul>
    `;
    return li;
}

function createCustomKey() {
    const rand = Math.random().toString(36).slice(2, 10);
    const time = Date.now().toString(36);
    return `custom:${time}${rand}`.slice(0, 47);
}

function bindDrag(list) {
    let dragging = null;

    list.addEventListener('dragstart', (event) => {
        const item = event.target.closest('[data-menu-item]');
        if (!item || !list.contains(item)) {
            return;
        }
        dragging = item;
        item.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
    });

    list.addEventListener('dragend', () => {
        dragging?.classList.remove('is-dragging');
        dragging = null;
        list.querySelectorAll('.is-drop-target').forEach((el) => el.classList.remove('is-drop-target'));
    });

    list.addEventListener('dragover', (event) => {
        event.preventDefault();
        const target = event.target.closest('[data-menu-item]');
        if (!dragging || !target || target === dragging || dragging.contains(target)) {
            return;
        }
        list.querySelectorAll('.is-drop-target').forEach((el) => el.classList.remove('is-drop-target'));
        target.classList.add('is-drop-target');
        const rect = target.getBoundingClientRect();
        const before = event.clientY < rect.top + rect.height / 2;
        const parent = target.parentElement;
        if (!parent) {
            return;
        }
        if (before) {
            parent.insertBefore(dragging, target);
        } else {
            parent.insertBefore(dragging, target.nextElementSibling);
        }
    });
}

export function initMenuEditor() {
    document.querySelectorAll('[data-menu-editor]').forEach((root) => {
        const list = root.querySelector('[data-menu-list]');
        if (!list) {
            return;
        }

        bindDrag(list);

        root.addEventListener('click', (event) => {
            const up = event.target.closest('[data-menu-up]');
            const down = event.target.closest('[data-menu-down]');
            const indent = event.target.closest('[data-menu-indent]');
            const outdent = event.target.closest('[data-menu-outdent]');
            const remove = event.target.closest('[data-menu-remove]');
            const add = event.target.closest('[data-menu-add]');
            const customAdd = event.target.closest('[data-menu-custom-add]');
            const item = event.target.closest('[data-menu-item]');

            if (up && item) {
                moveItem(item, -1);
            }
            if (down && item) {
                moveItem(item, 1);
            }
            if (indent && item) {
                indentItem(item);
            }
            if (outdent && item) {
                outdentItem(item);
            }
            if (remove && item) {
                removeItem(item, root);
            }
            if (add) {
                const key = add.dataset.key;
                const label = add.dataset.label || key;
                if (!key) {
                    return;
                }
                list.appendChild(createItem(key, label));
                add.remove();
                const available = root.querySelector('[data-menu-available]');
                if (available && available.children.length === 0) {
                    root.querySelector('[data-menu-available-wrap]')?.classList.add('hidden');
                }
            }
            if (customAdd) {
                const labelInput = root.querySelector('[data-menu-custom-label]');
                const urlInput = root.querySelector('[data-menu-custom-url]');
                const label = labelInput?.value?.trim() || '';
                const url = urlInput?.value?.trim() || '';
                if (!label) {
                    labelInput?.focus();
                    return;
                }
                if (!url) {
                    // Group-only custom parent is allowed; still add with empty url.
                }
                list.appendChild(createItem(createCustomKey(), label, { custom: true, url }));
                if (labelInput) {
                    labelInput.value = '';
                }
                if (urlInput) {
                    urlInput.value = '';
                }
                syncTreeInput(root);
            }
        });

        root.addEventListener('submit', () => {
            syncTreeInput(root);
        });

        syncTreeInput(root);
    });
}
