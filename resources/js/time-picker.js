function createEl(tag, className, text) {
    const el = document.createElement(tag);
    if (className) {
        el.className = className;
    }
    if (text !== undefined) {
        el.textContent = text;
    }
    return el;
}

function pad2(value) {
    return String(value).padStart(2, '0');
}

function parseTimeValue(value) {
    const match = /^(\d{1,2}):(\d{2})(?::\d{2})?$/.exec(String(value || '').trim());
    if (!match) {
        return null;
    }

    const hour = Number(match[1]);
    const minute = Number(match[2]);
    if (hour < 0 || hour > 23 || minute < 0 || minute > 59) {
        return null;
    }

    return [hour, minute];
}

function formatTime(hour, minute) {
    return `${pad2(hour)}:${pad2(minute)}`;
}

function closeAllTimePopovers(except = null) {
    document.querySelectorAll('[data-time-popover].is-open').forEach((popover) => {
        if (popover !== except) {
            popover.classList.remove('is-open');
            popover.hidden = true;
        }
    });
}

function enhanceTimeInput(input) {
    if (input.dataset.timeEnhanced === '1') {
        return;
    }

    input.dataset.timeEnhanced = '1';

    const wrap = createEl('div', 'ui-time');
    const display = createEl('input', input.className || 'ui-input');
    display.type = 'text';
    display.readOnly = true;
    display.placeholder = input.placeholder || 'انتخاب ساعت (۲۴ ساعته)';
    display.autocomplete = 'off';
    display.inputMode = 'none';
    display.dir = 'ltr';

    if (input.id) {
        display.id = `${input.id}_time_display`;
        const label = document.querySelector(`label[for="${input.id}"]`);
        if (label) {
            label.setAttribute('for', display.id);
        }
    }
    if (input.required) {
        display.required = true;
    }
    if (input.disabled) {
        display.disabled = true;
    }

    const popover = createEl('div', 'ui-time__popover');
    popover.setAttribute('data-time-popover', '1');
    popover.hidden = true;

    const hidden = input.cloneNode(false);
    hidden.type = 'hidden';
    hidden.removeAttribute('class');
    hidden.removeAttribute('style');
    hidden.dataset.timeHidden = '1';

    const initial = parseTimeValue(input.value);
    let selectedHour = initial ? initial[0] : 9;
    let selectedMinute = initial ? initial[1] : 0;
    let hasValue = initial !== null;

    // Snap odd minutes to nearest 5 for the picker UI when editing.
    const minuteStep = 5;
    selectedMinute = Math.round(selectedMinute / minuteStep) * minuteStep;
    if (selectedMinute === 60) {
        selectedMinute = 55;
    }

    const syncDisplay = () => {
        if (!hasValue) {
            hidden.value = '';
            display.value = '';
            return;
        }

        hidden.value = formatTime(selectedHour, selectedMinute);
        display.value = formatTime(selectedHour, selectedMinute);
    };

    const scrollSelectedIntoView = (column, value) => {
        const active = column.querySelector(`[data-value="${value}"]`);
        if (active) {
            active.scrollIntoView({ block: 'center' });
        }
    };

    const render = () => {
        popover.replaceChildren();

        const head = createEl('div', 'ui-time__head');
        head.appendChild(createEl('div', 'ui-time__title', 'انتخاب ساعت ۲۴ ساعته'));
        head.appendChild(createEl('div', 'ui-time__preview', hasValue ? formatTime(selectedHour, selectedMinute) : '--:--'));
        popover.appendChild(head);

        const columns = createEl('div', 'ui-time__columns');
        const hourCol = createEl('div', 'ui-time__column');
        const minuteCol = createEl('div', 'ui-time__column');
        hourCol.appendChild(createEl('div', 'ui-time__column-label', 'ساعت'));
        minuteCol.appendChild(createEl('div', 'ui-time__column-label', 'دقیقه'));

        const hourList = createEl('div', 'ui-time__list');
        const minuteList = createEl('div', 'ui-time__list');

        for (let hour = 0; hour <= 23; hour += 1) {
            const btn = createEl('button', 'ui-time__option', pad2(hour));
            btn.type = 'button';
            btn.dataset.value = String(hour);
            if (hasValue && hour === selectedHour) {
                btn.classList.add('is-selected');
            }
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                selectedHour = hour;
                hasValue = true;
                syncDisplay();
                render();
                requestAnimationFrame(() => {
                    scrollSelectedIntoView(hourList, selectedHour);
                    scrollSelectedIntoView(minuteList, selectedMinute);
                });
            });
            hourList.appendChild(btn);
        }

        for (let minute = 0; minute < 60; minute += minuteStep) {
            const btn = createEl('button', 'ui-time__option', pad2(minute));
            btn.type = 'button';
            btn.dataset.value = String(minute);
            if (hasValue && minute === selectedMinute) {
                btn.classList.add('is-selected');
            }
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                selectedMinute = minute;
                hasValue = true;
                syncDisplay();
                render();
                requestAnimationFrame(() => {
                    scrollSelectedIntoView(hourList, selectedHour);
                    scrollSelectedIntoView(minuteList, selectedMinute);
                });
            });
            minuteList.appendChild(btn);
        }

        hourCol.appendChild(hourList);
        minuteCol.appendChild(minuteList);
        columns.append(hourCol, minuteCol);
        popover.appendChild(columns);

        const presets = createEl('div', 'ui-time__presets');
        [
            [8, 0],
            [9, 0],
            [10, 0],
            [12, 0],
            [14, 0],
            [16, 0],
            [18, 0],
        ].forEach(([hour, minute]) => {
            const chip = createEl('button', 'ui-time__chip', formatTime(hour, minute));
            chip.type = 'button';
            if (hasValue && selectedHour === hour && selectedMinute === minute) {
                chip.classList.add('is-selected');
            }
            chip.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                selectedHour = hour;
                selectedMinute = minute;
                hasValue = true;
                syncDisplay();
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
                closePopover();
            });
            presets.appendChild(chip);
        });
        popover.appendChild(presets);

        const actions = createEl('div', 'ui-time__actions');
        const confirmBtn = createEl('button', 'ui-time__confirm', 'تأیید');
        confirmBtn.type = 'button';
        confirmBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            hasValue = true;
            syncDisplay();
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            closePopover();
        });

        const clearBtn = createEl('button', 'ui-time__clear', 'پاک کردن');
        clearBtn.type = 'button';
        if (input.required) {
            clearBtn.hidden = true;
        }
        clearBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            hasValue = false;
            syncDisplay();
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
            closePopover();
        });

        actions.append(clearBtn, confirmBtn);
        popover.appendChild(actions);

        requestAnimationFrame(() => {
            scrollSelectedIntoView(hourList, selectedHour);
            scrollSelectedIntoView(minuteList, selectedMinute);
        });
    };

    const positionPopover = () => {
        const rect = display.getBoundingClientRect();
        const gap = 8;
        const width = Math.min(304, window.innerWidth - 16);
        let left = rect.left;
        if (left + width > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - width - 8);
        }
        if (left < 8) {
            left = 8;
        }

        const estimatedHeight = 380;
        const spaceBelow = window.innerHeight - rect.bottom - gap;
        const openUp = spaceBelow < estimatedHeight && rect.top > spaceBelow;

        popover.style.position = 'fixed';
        popover.style.zIndex = '80';
        popover.style.width = `${width}px`;
        popover.style.left = `${left}px`;
        popover.style.right = 'auto';
        popover.style.margin = '0';

        if (openUp) {
            popover.style.top = 'auto';
            popover.style.bottom = `${window.innerHeight - rect.top + gap}px`;
        } else {
            popover.style.top = `${rect.bottom + gap}px`;
            popover.style.bottom = 'auto';
        }
    };

    const openPopover = () => {
        if (display.disabled) {
            return;
        }
        render();
        if (!document.body.contains(popover)) {
            document.body.appendChild(popover);
        }
        popover.hidden = false;
        popover.classList.add('is-open');
        positionPopover();
        closeAllTimePopovers(popover);
    };

    const closePopover = () => {
        popover.classList.remove('is-open');
        popover.hidden = true;
    };

    display.addEventListener('click', (event) => {
        event.preventDefault();
        if (popover.classList.contains('is-open')) {
            closePopover();
        } else {
            openPopover();
        }
    });

    display.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openPopover();
        }
        if (event.key === 'Escape') {
            closePopover();
        }
    });

    window.addEventListener('resize', () => {
        if (popover.classList.contains('is-open')) {
            positionPopover();
        }
    });

    window.addEventListener(
        'scroll',
        () => {
            if (popover.classList.contains('is-open')) {
                positionPopover();
            }
        },
        true,
    );

    syncDisplay();
    input.replaceWith(wrap);
    wrap.append(display, hidden);
}

export function initTimePickers(root = document) {
    root.querySelectorAll('input[type="time"]').forEach((input) => enhanceTimeInput(input));
}

document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
        closeAllTimePopovers();
        return;
    }

    if (target.closest('.ui-time') || target.closest('[data-time-popover]')) {
        return;
    }

    closeAllTimePopovers();
});
