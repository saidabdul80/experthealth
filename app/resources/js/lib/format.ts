const dateFormat = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

const dateTimeFormat = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});

const fullDateTimeFormat = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const dayMonthFormat = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
});

const timeFormat = new Intl.DateTimeFormat('en-GB', {
    hour: '2-digit',
    minute: '2-digit',
});

const longDayFormat = new Intl.DateTimeFormat('en-GB', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
});

const numberFormat = new Intl.NumberFormat('en-GB');

const compactFormat = new Intl.NumberFormat('en-GB', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

export function formatDate(value: string | null | undefined): string {
    return value ? dateFormat.format(new Date(value)) : '';
}

export function formatDateTime(value: string | null | undefined): string {
    return value ? dateTimeFormat.format(new Date(value)) : '';
}

/** With the year, for anything that may be printed or kept. */
export function formatFullDateTime(value: string | null | undefined): string {
    return value ? fullDateTimeFormat.format(new Date(value)) : '';
}

export function formatDayMonth(value: string): string {
    return dayMonthFormat.format(new Date(value));
}

/** The time for today's entries, otherwise the date. */
export function formatWhen(value: string): string {
    const date = new Date(value);

    return date.toDateString() === new Date().toDateString()
        ? `Today, ${timeFormat.format(date)}`
        : dateFormat.format(date);
}

export function formatTime(value: string): string {
    return timeFormat.format(new Date(value));
}

/** Heading between the days of a conversation. */
export function formatDay(value: string): string {
    const date = new Date(value);
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);

    if (date.toDateString() === new Date().toDateString()) {
        return 'Today';
    }

    return date.toDateString() === yesterday.toDateString()
        ? 'Yesterday'
        : dateFormat.format(date);
}

export function formatLongDay(value: Date): string {
    return longDayFormat.format(value);
}

export function formatNumber(value: number): string {
    return value >= 10000
        ? compactFormat.format(value)
        : numberFormat.format(value);
}

export function capitalize(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1).replaceAll('_', ' ');
}

export function initials(name: string): string {
    return name
        .replace(/^(Dr|Nurse|Mr|Mrs|Ms)\.?\s+/i, '')
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

export function plural(
    count: number,
    singular: string,
    pluralForm = `${singular}s`,
): string {
    return `${formatNumber(count)} ${count === 1 ? singular : pluralForm}`;
}

export function formatDuration(days: number | null): string | null {
    if (days === null) {
        return null;
    }

    return days === 0 ? 'since today' : plural(days, 'day');
}

/** Only http(s) links are ever rendered as links. */
export function safeExternalUrl(
    value: string | null | undefined,
): string | undefined {
    return value && /^https?:\/\//i.test(value) ? value : undefined;
}
