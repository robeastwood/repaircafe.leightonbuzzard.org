// Events happen in Leighton Buzzard, so always show UK time, wherever the
// person reading happens to be.
const timeZone = 'Europe/London';

const format = (options: Intl.DateTimeFormatOptions) => {
    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        ...options,
    });

    return (date: string) => formatter.format(new Date(date));
};

/** Saturday 24 January 2026 */
export const longDate = format({
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

/** 24 Jan 2026 */
export const shortDate = format({
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/** 10:30 */
export const time = format({ hour: '2-digit', minute: '2-digit' });

export const timeRange = (start: string, end: string) =>
    `${time(start)} to ${time(end)}`;

export const dayOfMonth = format({ day: 'numeric' });

export const monthName = format({ month: 'short' });

export const plural = (count: number, one: string, many = `${one}s`) =>
    `${count} ${count === 1 ? one : many}`;
