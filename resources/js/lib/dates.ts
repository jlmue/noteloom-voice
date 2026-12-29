const DAY_IN_MS = 24 * 60 * 60 * 1000;
const DAYS_IN_WEEK = 7;

/** The regional format for each language of the app. */
const DATE_LOCALES: Record<string, string> = {
    en: 'en-GB',
    de: 'de-DE',
    ru: 'ru-RU',
};

/** Dates are written the way the language of the page writes them. */
function dateLocale(): string {
    const language = document.documentElement.lang;

    return DATE_LOCALES[language] ?? language;
}

function toDate(day: string): Date {
    return new Date(`${day}T00:00:00`);
}

function toLocalDay(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** The day of a moment on this device as YYYY-MM-DD. */
export function localDayOf(isoMoment: string): string {
    return toLocalDay(new Date(isoMoment));
}

/** Today on this device as YYYY-MM-DD. */
export function todayLocal(): string {
    return toLocalDay(new Date());
}

/** How many days a YYYY-MM-DD day lies after today; negative when it has passed. */
export function daysFromToday(day: string): number {
    const distance = toDate(day).getTime() - toDate(todayLocal()).getTime();

    return Math.round(distance / DAY_IN_MS);
}

export function isOverdue(day: string): boolean {
    return daysFromToday(day) < 0;
}

/** "Today", "Tomorrow", "Yesterday" or a short date such as "Fri 18 Dec". */
export function formatDueDate(day: string): string {
    const distance = daysFromToday(day);

    if (Math.abs(distance) <= 1) {
        const relative = new Intl.RelativeTimeFormat(dateLocale(), {
            numeric: 'auto',
        });

        return capitalize(relative.format(distance, 'day'));
    }

    const date = toDate(day);
    const sameYear = date.getFullYear() === new Date().getFullYear();

    return date.toLocaleDateString(dateLocale(), {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: sameYear ? undefined : 'numeric',
    });
}

/** "Friday, 18 December". */
export function formatDay(day: string): string {
    return toDate(day).toLocaleDateString(dateLocale(), {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
}

/** "15 Dec, 14:05" in the time zone of this device. */
export function formatMoment(isoMoment: string): string {
    return new Date(isoMoment).toLocaleString(dateLocale(), {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/** "15 Dec" in the time zone of this device. */
export function formatShortDate(isoMoment: string): string {
    return new Date(isoMoment).toLocaleDateString(dateLocale(), {
        day: 'numeric',
        month: 'short',
    });
}

/** A YYYY-MM-DD day as "21 Dec". */
export function formatDayMonth(day: string): string {
    return toDate(day).toLocaleDateString(dateLocale(), {
        day: 'numeric',
        month: 'short',
    });
}

/** Seconds as "0:07". */
export function formatDuration(seconds: number): string {
    const minutes = Math.floor(seconds / 60);
    const rest = String(seconds % 60).padStart(2, '0');

    return `${minutes}:${rest}`;
}

/** A YYYY-MM month as "December 2026". */
export function formatMonth(month: string): string {
    return capitalize(
        toDate(`${month}-01`).toLocaleDateString(dateLocale(), {
            month: 'long',
            year: 'numeric',
        }),
    );
}

/** The twelve months, each with its full name and a short one: "December" and "Dec". */
export function monthNames(): { long: string; short: string }[] {
    return Array.from({ length: 12 }, (_, index) => {
        const month = new Date(2026, index, 1);

        return {
            long: capitalize(
                month.toLocaleDateString(dateLocale(), { month: 'long' }),
            ),
            short: capitalize(
                month.toLocaleDateString(dateLocale(), { month: 'short' }),
            ),
        };
    });
}

/**
 * The calendar week of a YYYY-MM-DD day by ISO 8601, as used in Germany:
 * weeks start on Monday and week 1 is the one with the year's first Thursday.
 */
export function calendarWeekOf(day: string): number {
    const thursday = toDate(day);

    // The Thursday of a week decides which year the week belongs to.
    thursday.setDate(thursday.getDate() + 3 - ((thursday.getDay() + 6) % 7));

    const firstThursday = new Date(thursday.getFullYear(), 0, 4);

    firstThursday.setDate(
        firstThursday.getDate() + 3 - ((firstThursday.getDay() + 6) % 7),
    );

    return (
        1 +
        Math.round(
            (thursday.getTime() - firstThursday.getTime()) /
                (DAYS_IN_WEEK * DAY_IN_MS),
        )
    );
}

/** The month a number of months before or after a YYYY-MM month. */
export function shiftMonth(month: string, months: number): string {
    const date = toDate(`${month}-01`);

    date.setMonth(date.getMonth() + months);

    return toLocalDay(date).slice(0, 7);
}

/** The day a number of days before or after a YYYY-MM-DD day. */
export function shiftDay(day: string, days: number): string {
    const date = toDate(day);

    date.setDate(date.getDate() + days);

    return toLocalDay(date);
}

/** Short weekday names from Monday to Sunday: "Mon", "Tue", … */
export function weekdayNames(): string[] {
    // 5 January 2026 is a Monday.
    return Array.from({ length: DAYS_IN_WEEK }, (_, index) =>
        new Date(2026, 0, 5 + index).toLocaleDateString(dateLocale(), {
            weekday: 'short',
        }),
    );
}

/**
 * The days a month calendar shows: whole weeks from Monday to Sunday, so it
 * starts and ends with days of the neighbouring months. Days are YYYY-MM-DD.
 */
export function calendarDays(month: string): string[] {
    const first = toDate(`${month}-01`);
    const daysBeforeFirst = (first.getDay() + 6) % DAYS_IN_WEEK;
    const daysInMonth = new Date(
        first.getFullYear(),
        first.getMonth() + 1,
        0,
    ).getDate();
    const cells =
        Math.ceil((daysBeforeFirst + daysInMonth) / DAYS_IN_WEEK) *
        DAYS_IN_WEEK;

    return Array.from({ length: cells }, (_, index) =>
        toLocalDay(
            new Date(
                first.getFullYear(),
                first.getMonth(),
                index - daysBeforeFirst + 1,
            ),
        ),
    );
}
