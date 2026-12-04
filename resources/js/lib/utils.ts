import type { LinkComponentBaseProps } from '@inertiajs/core';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(
    href: NonNullable<LinkComponentBaseProps['href']>,
): string {
    return typeof href === 'string' ? href : href.url;
}

/**
 * Formats a date string (YYYY-MM-DD or ISO string) to Peruvian/Spanish standard local format (DD/MM/YYYY).
 */
export function formatLocalDate(dateString?: string | null): string {
    if (!dateString) return '—';
    const cleanStr = String(dateString).trim();
    const match = cleanStr.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (match) {
        return `${match[3]}/${match[2]}/${match[1]}`;
    }
    try {
        const d = new Date(cleanStr);
        if (isNaN(d.getTime())) return cleanStr;
        return d.toLocaleDateString('es-PE', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            timeZone: 'America/Lima',
        });
    } catch {
        return cleanStr;
    }
}

/**
 * Formats a date string into human readable localized text in Spanish (e.g. "09 de marzo de 2026").
 */
export function formatLongDate(
    dateString?: string | null,
    includeWeekday: boolean = false,
): string {
    if (!dateString) return '—';
    const cleanStr = String(dateString).trim();
    const match = cleanStr.match(/^(\d{4})-(\d{2})-(\d{2})/);
    let d: Date;
    if (match) {
        d = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
    } else {
        d = new Date(cleanStr);
    }
    if (isNaN(d.getTime())) return cleanStr;

    const options: Intl.DateTimeFormatOptions = {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    };
    if (includeWeekday) {
        options.weekday = 'long';
    }

    return d.toLocaleDateString('es-PE', options);
}
