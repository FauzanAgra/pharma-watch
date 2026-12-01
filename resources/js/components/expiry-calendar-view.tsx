import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';

export interface CalendarDayBucket {
    date: string; // YYYY-MM-DD
    month: string; // YYYY-MM
    batch_count: number;
    total_qty: number;
    total_value: number;
    worst_tier: 'expired' | 'critical' | 'warning' | 'safe';
}

interface Props {
    calendarDays: CalendarDayBucket[];
    onSelectMonth: (monthKey: string) => void;
}

const DAY_HEADERS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const TIER_CELL: Record<CalendarDayBucket['worst_tier'], string> = {
    expired:
        'border-tier-expired-border bg-tier-expired-bg text-tier-expired-ink',
    critical:
        'border-tier-critical-border bg-tier-critical-bg text-tier-critical-ink',
    warning:
        'border-tier-warning-border bg-tier-warning-bg text-tier-warning-ink',
    safe: 'border-tier-safe-border bg-tier-safe-bg text-tier-safe-ink',
};

function formatCompactRupiah(value: number): string {
    if (value >= 1_000_000) return `Rp ${(value / 1_000_000).toFixed(1)}jt`;
    if (value >= 1_000) return `Rp ${Math.round(value / 1_000)}rb`;
    return `Rp ${value}`;
}

export function ExpiryCalendarView({ calendarDays, onSelectMonth }: Props) {
    const initialDate = useMemo(() => {
        const now = new Date();
        return new Date(now.getFullYear(), now.getMonth(), 1);
    }, []);

    const [cursor, setCursor] = useState<Date>(initialDate);

    const year = cursor.getFullYear();
    const monthIdx = cursor.getMonth();
    const monthKey = `${year}-${String(monthIdx + 1).padStart(2, '0')}`;

    const monthLabel = new Intl.DateTimeFormat('id-ID', {
        month: 'long',
        year: 'numeric',
    }).format(cursor);

    const byDate = useMemo(() => {
        const map = new Map<string, CalendarDayBucket>();
        for (const d of calendarDays) {
            map.set(d.date, d);
        }
        return map;
    }, [calendarDays]);

    const monthStats = useMemo(() => {
        let batches = 0;
        let value = 0;
        for (const d of calendarDays) {
            if (d.month === monthKey) {
                batches += d.batch_count;
                value += d.total_value;
            }
        }
        return { batches, value };
    }, [calendarDays, monthKey]);

    const firstWeekday = (new Date(year, monthIdx, 1).getDay() + 6) % 7; // Mon=0
    const daysInMonth = new Date(year, monthIdx + 1, 0).getDate();

    const cells: Array<{ day: number | null; dateStr: string | null }> = [];
    for (let i = 0; i < firstWeekday; i++) {
        cells.push({ day: null, dateStr: null });
    }
    for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${monthKey}-${String(d).padStart(2, '0')}`;
        cells.push({ day: d, dateStr });
    }

    return (
        <div className="rounded-[10px] border border-border bg-card p-5">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
                <div>
                    <h2 className="text-base font-semibold text-foreground capitalize">
                        Kalender Kadaluarsa — {monthLabel}
                    </h2>
                    <p className="mt-0.5 text-xs text-muted-foreground tabular-nums">
                        {monthStats.batches} batch jatuh tempo di bulan ini ·
                        Total {formatCompactRupiah(monthStats.value)}
                    </p>
                </div>

                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            setCursor(new Date(year, monthIdx - 1, 1))
                        }
                    >
                        <ChevronLeft className="h-4 w-4" />
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() => setCursor(initialDate)}
                    >
                        Bulan Ini
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            setCursor(new Date(year, monthIdx + 1, 1))
                        }
                    >
                        <ChevronRight className="h-4 w-4" />
                    </Button>
                    {monthStats.batches > 0 && (
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => onSelectMonth(monthKey)}
                        >
                            Filter Daftar ({monthStats.batches})
                        </Button>
                    )}
                </div>
            </div>

            {/* Day-of-week header */}
            <div className="mt-4 grid grid-cols-7 gap-2 text-center text-xs font-semibold text-muted-foreground">
                {DAY_HEADERS.map((h) => (
                    <div key={h} className="py-1">
                        {h}
                    </div>
                ))}
            </div>

            {/* Calendar cells */}
            <div className="mt-1 grid grid-cols-7 gap-2">
                {cells.map((cell, idx) => {
                    if (cell.day === null || cell.dateStr === null) {
                        return (
                            <div
                                key={`empty-${idx}`}
                                className="min-h-[82px] rounded-[8px] bg-muted/20"
                            />
                        );
                    }

                    const bucket = byDate.get(cell.dateStr);
                    return (
                        <button
                            key={cell.dateStr}
                            type="button"
                            disabled={!bucket}
                            onClick={() => bucket && onSelectMonth(monthKey)}
                            className={`flex min-h-[82px] flex-col justify-between rounded-[8px] border p-2 text-left transition-colors ${
                                bucket
                                    ? `${TIER_CELL[bucket.worst_tier]} cursor-pointer hover:opacity-90`
                                    : 'border-border bg-background text-muted-foreground/70'
                            }`}
                        >
                            <span className="font-mono text-xs font-semibold tabular-nums">
                                {cell.day}
                            </span>
                            {bucket && (
                                <div className="space-y-0.5 tabular-nums">
                                    <div className="text-[11px] font-bold">
                                        {bucket.batch_count} batch
                                    </div>
                                    <div className="text-[10px] font-medium opacity-90">
                                        {formatCompactRupiah(
                                            bucket.total_value,
                                        )}
                                    </div>
                                </div>
                            )}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
