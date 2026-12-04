const GREGORIAN_EPOCH = 1721425.5;
const JALALI_EPOCH = 1948320.5;

function div(a, b) {
    return Math.floor(a / b);
}

function mod(a, b) {
    return a - b * div(a, b);
}

function gregorianToJd(year, month, day) {
    return (
        GREGORIAN_EPOCH -
        1 +
        365 * (year - 1) +
        div(year - 1, 4) -
        div(year - 1, 100) +
        div(year - 1, 400) +
        div(367 * month - 362, 12) +
        (month <= 2 ? 0 : isGregorianLeap(year) ? -1 : -2) +
        day
    );
}

function jdToGregorian(jd) {
    const wjd = Math.floor(jd - 0.5) + 0.5;
    const depoch = wjd - GREGORIAN_EPOCH;
    const quadricent = div(depoch, 146097);
    const dqc = mod(depoch, 146097);
    const cent = div(dqc, 36524);
    const dcent = mod(dqc, 36524);
    const quad = div(dcent, 1461);
    const dquad = mod(dcent, 1461);
    const yindex = div(dquad, 365);
    let year = quadricent * 400 + cent * 100 + quad * 4 + yindex;

    if (!(cent === 4 || yindex === 4)) {
        year += 1;
    }

    const yearday = wjd - gregorianToJd(year, 1, 1);
    const leapadj = wjd < gregorianToJd(year, 3, 1) ? 0 : isGregorianLeap(year) ? 1 : 2;
    const month = div((yearday + leapadj) * 12 + 373, 367);
    const day = wjd - gregorianToJd(year, month, 1) + 1;

    return [year, month, day];
}

function isGregorianLeap(year) {
    return year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0);
}

function jalaliToJd(year, month, day) {
    const epbase = year - (year >= 0 ? 474 : 473);
    const epyear = 474 + mod(epbase, 2820);

    return (
        day +
        (month <= 7 ? (month - 1) * 31 : (month - 1) * 30 + 6) +
        div(epyear * 682 - 110, 2816) +
        (epyear - 1) * 365 +
        div(epbase, 2820) * 1029983 +
        (JALALI_EPOCH - 1)
    );
}

function jdToJalali(jd) {
    const depoch = jd - jalaliToJd(475, 1, 1);
    const cycle = div(depoch, 1029983);
    const cyear = mod(depoch, 1029983);
    let ycycle;

    if (cyear === 1029982) {
        ycycle = 2820;
    } else {
        const aux1 = div(cyear, 366);
        const aux2 = mod(cyear, 366);
        ycycle = div(2134 * aux1 + 2816 * aux2 + 2815, 1028522) + aux1 + 1;
    }

    const year = ycycle + 2820 * cycle + 474;
    const yday = jd - jalaliToJd(year, 1, 1) + 1;
    const month = yday <= 186 ? Math.ceil(yday / 31) : Math.ceil((yday - 6) / 30);
    const day = jd - jalaliToJd(year, month, 1) + 1;

    return [year, month, day];
}

export function isJalaliLeap(year) {
    return (((year + 2346) * 683) % 2820) < 683;
}

export function jalaliMonthLength(year, month) {
    if (month <= 6) {
        return 31;
    }

    if (month <= 11) {
        return 30;
    }

    return isJalaliLeap(year) ? 30 : 29;
}

export function gregorianToJalali(gy, gm, gd) {
    return jdToJalali(gregorianToJd(gy, gm, gd));
}

export function jalaliToGregorian(jy, jm, jd) {
    return jdToGregorian(jalaliToJd(jy, jm, jd));
}

export function parseGregorianIso(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || '').trim());
    if (!match) {
        return null;
    }

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);

    if (!year || month < 1 || month > 12 || day < 1 || day > 31) {
        return null;
    }

    return [year, month, day];
}

export function formatGregorianIso(year, month, day) {
    return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

export function formatJalaliDisplay(year, month, day) {
    return `${String(year).padStart(4, '0')}/${String(month).padStart(2, '0')}/${String(day).padStart(2, '0')}`;
}

export const JALALI_MONTHS = [
    'فروردین',
    'اردیبهشت',
    'خرداد',
    'تیر',
    'مرداد',
    'شهریور',
    'مهر',
    'آبان',
    'آذر',
    'دی',
    'بهمن',
    'اسفند',
];

export const JALALI_WEEKDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

export function jalaliWeekdayIndex(jy, jm, jd) {
    // JS: 0=Sunday ... convert so Saturday=0 for Iranian calendars.
    const [gy, gm, gd] = jalaliToGregorian(jy, jm, jd);
    const jsDay = new Date(Date.UTC(gy, gm - 1, gd)).getUTCDay();

    return (jsDay + 1) % 7;
}

export function todayJalali() {
    const now = new Date();

    return gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
}
