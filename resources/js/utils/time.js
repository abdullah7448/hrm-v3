/**
 * Format a 24-hour time string (e.g. "18:51:26", "09:05") or ISO datetime
 * into clean 12-hour AM/PM format (e.g. "06:51 PM" or "06:51:26 PM").
 */
export function formatTime12h(value, includeSeconds = false) {
    if (!value) return '--:--';

    const str = String(value).trim();
    if (!str) return '--:--';

    // Already contains AM/PM
    if (/\b(am|pm)\b/i.test(str)) {
        return str;
    }

    // Pure SQL time format: HH:MM or HH:MM:SS
    const timeMatch = str.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
    if (timeMatch) {
        let hour = parseInt(timeMatch[1], 10);
        const minute = timeMatch[2];
        const second = timeMatch[3] ?? '00';
        const period = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12;
        if (hour === 0) hour = 12;
        const hh = String(hour).padStart(2, '0');
        return includeSeconds ? `${hh}:${minute}:${second} ${period}` : `${hh}:${minute} ${period}`;
    }

    // Full datetime string
    const parsed = new Date(str);
    if (!Number.isNaN(parsed.getTime())) {
        return parsed.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            ...(includeSeconds ? { second: '2-digit' } : {}),
            hour12: true,
        });
    }

    return str;
}

/**
 * Format an ISO / SQL datetime string into readable 12-hour date + time
 * (e.g. "Dec 9, 2026, 06:51:26 PM").
 */
export function formatDateTime12h(value, includeSeconds = true) {
    if (!value) return '';

    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) {
        return String(value);
    }

    return parsed.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        ...(includeSeconds ? { second: '2-digit' } : {}),
        hour12: true,
    });
}

/**
 * Convert any embedded 24-hour "HH:MM:SS" times inside log messages into 12-hour format.
 */
export function formatMessageTimes12h(message) {
    if (!message) return '';
    return String(message).replace(/\b([01]?\d|2[0-3]):([0-5]\d):([0-5]\d)\b/g, (match) =>
        formatTime12h(match, false)
    );
}

/**
 * Format a minute count into compact human duration (e.g. 25 -> "25m", 95 -> "1h 35m").
 */
export function formatMinutesShort(totalMinutes) {
    const mins = Math.max(0, Math.round(Number(totalMinutes) || 0));
    if (mins < 60) return `${mins}m`;
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return m > 0 ? `${h}h ${m}m` : `${h}h`;
}
