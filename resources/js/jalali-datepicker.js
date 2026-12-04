import {
    JALALI_MONTHS,
    JALALI_WEEKDAYS,
    formatGregorianIso,
    formatJalaliDisplay,
    gregorianToJalali,
    jalaliMonthLength,
    jalaliToGregorian,
    jalaliWeekdayIndex,
    parseGregorianIso,
    todayJalali,
} from './jalali';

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

function closeAll(except = null) {
    document.querySelectorAll('[data-jalali-popover].is-open').forEach((popover) => {
        if (popover !== except) {
            popover.classList.remove('is-open');
            popover.hidden = true;
        }
    });
}

function enhanceDateInput(input) {
    if (input.dataset.jalaliEnhanced === '1') {
        return;
    }

    input.dataset.jalaliEnhanced = '1';

    const wrap = createEl('div', 'ui-jalali');
    const display = createEl('input', input.className || 'ui-input');
    display.type = 'text';
    display.readOnly = true;
    display.placeholder = input.placeholder || 'انتخاب تاریخ از تقویم';
    display.autocomplete = 'off';
    display.inputMode = 'none';
    if (input.id) {
        display.id = `${input.id}_jalali_display`;
        display.setAttribute('aria-labelledby', input.getAttribute('aria-labelledby') || '');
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

    const popover = createEl('div', 'ui-jalali__popover');
    popover.setAttribute('data-jalali-popover', '1');
    popover.hidden = true;

    const gregorian = input.cloneNode(false);
    gregorian.type = 'hidden';
    gregorian.removeAttribute('class');
    gregorian.removeAttribute('style');
    gregorian.dataset.jalaliHidden = '1';

    const initial = parseGregorianIso(input.value);
    let selected = initial ? gregorianToJalali(...initial) : null;
    let view = selected ? [...selected] : todayJalali();
    const today = todayJalali();
    const minYear = today[0] - 80;
    const maxYear = today[0] + 20;

    const syncDisplay = () => {
        if (!selected) {
            gregorian.value = '';
            display.value = '';
            return;
        }

        const [gy, gm, gd] = jalaliToGregorian(...selected);
        gregorian.value = formatGregorianIso(gy, gm, gd);
        display.value = formatJalaliDisplay(...selected);
    };

    const clampDay = (year, month, day) => Math.min(day, jalaliMonthLength(year, month));

    const render = () => {
        const [vy, vm] = view;
        popover.replaceChildren();

        const head = createEl('div', 'ui-jalali__head');
        const prev = createEl('button', 'ui-jalali__nav', '‹');
        prev.type = 'button';
        prev.setAttribute('aria-label', 'ماه قبل');
        const next = createEl('button', 'ui-jalali__nav', '›');
        next.type = 'button';
        next.setAttribute('aria-label', 'ماه بعد');

        const selectors = createEl('div', 'ui-jalali__selectors');
        const monthSelect = createEl('select', 'ui-jalali__select');
        monthSelect.setAttribute('aria-label', 'ماه');
        JALALI_MONTHS.forEach((name, index) => {
            const option = createEl('option', null, name);
            option.value = String(index + 1);
            if (index + 1 === vm) {
                option.selected = true;
            }
            monthSelect.appendChild(option);
        });

        const yearSelect = createEl('select', 'ui-jalali__select ui-jalali__select--year');
        yearSelect.setAttribute('aria-label', 'سال');
        for (let year = maxYear; year >= minYear; year -= 1) {
            const option = createEl('option', null, String(year));
            option.value = String(year);
            if (year === vy) {
                option.selected = true;
            }
            yearSelect.appendChild(option);
        }

        monthSelect.addEventListener('change', (event) => {
            event.stopPropagation();
            view = [vy, Number(monthSelect.value), 1];
            render();
        });
        yearSelect.addEventListener('change', (event) => {
            event.stopPropagation();
            view = [Number(yearSelect.value), vm, 1];
            render();
        });
        monthSelect.addEventListener('click', (event) => event.stopPropagation());
        yearSelect.addEventListener('click', (event) => event.stopPropagation());

        selectors.append(monthSelect, yearSelect);

        prev.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            let month = vm - 1;
            let year = vy;
            if (month < 1) {
                month = 12;
                year -= 1;
            }
            view = [year, month, 1];
            render();
        });

        next.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            let month = vm + 1;
            let year = vy;
            if (month > 12) {
                month = 1;
                year += 1;
            }
            view = [year, month, 1];
            render();
        });

        head.append(prev, selectors, next);
        popover.appendChild(head);

        const week = createEl('div', 'ui-jalali__weekdays');
        JALALI_WEEKDAYS.forEach((day) => week.appendChild(createEl('span', null, day)));
        popover.appendChild(week);

        const grid = createEl('div', 'ui-jalali__grid');
        const firstWeekday = jalaliWeekdayIndex(vy, vm, 1);
        const daysInMonth = jalaliMonthLength(vy, vm);

        for (let i = 0; i < firstWeekday; i += 1) {
            grid.appendChild(createEl('span', 'ui-jalali__day is-empty'));
        }

        for (let day = 1; day <= daysInMonth; day += 1) {
            const btn = createEl('button', 'ui-jalali__day', String(day));
            btn.type = 'button';

            if (selected && selected[0] === vy && selected[1] === vm && selected[2] === day) {
                btn.classList.add('is-selected');
            }
            if (today[0] === vy && today[1] === vm && today[2] === day) {
                btn.classList.add('is-today');
            }

            btn.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                selected = [vy, vm, clampDay(vy, vm, day)];
                syncDisplay();
                gregorian.dispatchEvent(new Event('change', { bubbles: true }));
                closePopover();
            });

            grid.appendChild(btn);
        }

        popover.appendChild(grid);

        const actions = createEl('div', 'ui-jalali__actions');
        const todayBtn = createEl('button', 'ui-jalali__action', 'امروز');
        todayBtn.type = 'button';
        todayBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            selected = todayJalali();
            view = [...selected];
            syncDisplay();
            gregorian.dispatchEvent(new Event('change', { bubbles: true }));
            closePopover();
        });

        const clearBtn = createEl('button', 'ui-jalali__action', 'پاک کردن');
        clearBtn.type = 'button';
        if (input.required) {
            clearBtn.hidden = true;
        }
        clearBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            selected = null;
            syncDisplay();
            gregorian.dispatchEvent(new Event('change', { bubbles: true }));
            closePopover();
        });

        actions.append(todayBtn, clearBtn);
        popover.appendChild(actions);
    };

    const positionPopover = () => {
        const rect = display.getBoundingClientRect();
        const gap = 8;
        const width = Math.min(312, window.innerWidth - 16);
        let left = rect.left;
        if (left + width > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - width - 8);
        }
        if (left < 8) {
            left = 8;
        }

        const estimatedHeight = 360;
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
        closeAll(popover);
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
    wrap.append(display, gregorian);
}

export function initJalaliDatepickers(root = document) {
    root.querySelectorAll('input[type="date"]').forEach((input) => enhanceDateInput(input));
}

document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
        closeAll();
        return;
    }

    if (target.closest('.ui-jalali') || target.closest('[data-jalali-popover]')) {
        return;
    }

    closeAll();
});
