<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\Setting;
use App\Models\SlaPolicy;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

// Adds and measures time either on the calendar (24/7) or in working hours only.
class SlaClock
{
    public const DEFAULT_DAYS = [0, 1, 2, 3, 4, 5]; // Sunday to Friday (0 = Sunday)

    public const DEFAULT_START = '10:00';

    public const DEFAULT_END = '17:00';

    private ?array $schedule = null;

    private ?array $business = null;

    // Forget what was read from the database (call it after the admin changes the settings).
    public function flush(): void
    {
        $this->schedule = null;
        $this->business = null;
    }

    public function schedule(): array
    {
        if ($this->schedule !== null) {
            return $this->schedule;
        }

        $settings = Setting::whereIn('name', ['sla_work_days', 'sla_work_start', 'sla_work_end'])->pluck('value', 'name');

        $days = collect(explode(',', (string) ($settings['sla_work_days'] ?? '')))
            ->map(fn ($d) => trim($d))
            ->filter(fn ($d) => ctype_digit($d) && (int) $d <= 6)
            ->map(fn ($d) => (int) $d)
            ->unique()->sort()->values()->all();

        if ($days === []) {
            $days = self::DEFAULT_DAYS;
        }

        $start = $this->minutes((string) ($settings['sla_work_start'] ?? ''), self::DEFAULT_START);
        $end = $this->minutes((string) ($settings['sla_work_end'] ?? ''), self::DEFAULT_END);

        // Nonsense values (closing before opening) fall back to the defaults.
        if ($start >= $end) {
            $start = $this->minutes('', self::DEFAULT_START);
            $end = $this->minutes('', self::DEFAULT_END);
        }

        return $this->schedule = [
            'days' => $days,
            'start' => $start,
            'end' => $end,
            'start_time' => sprintf('%02d:%02d', intdiv($start, 60), $start % 60),
            'end_time' => sprintf('%02d:%02d', intdiv($end, 60), $end % 60),
            'holidays' => array_flip(DB::table('sla_holidays')->pluck('date')->all()),
        ];
    }

    // Does this priority count working hours only?
    public function isBusinessFor(TicketPriority|string|null $priority): bool
    {
        $key = $priority instanceof TicketPriority ? $priority->value : (string) $priority;

        $this->business ??= SlaPolicy::pluck('business_hours_only', 'priority')
            ->map(fn ($flag) => (bool) $flag)
            ->all();

        return $this->business[$key] ?? false;
    }

    // $from plus $seconds of working time (or plain calendar time).
    public function addSeconds(CarbonInterface $from, int $seconds, bool $business): CarbonInterface
    {
        if ($seconds <= 0) {
            return $from->copy();
        }

        if (! $business) {
            return $from->copy()->addSeconds($seconds);
        }

        $cursor = $this->nextOpening($from->copy()->setTimezone(config('app.timezone')));
        $remaining = $seconds;

        for ($i = 0; $i < 5000; $i++) {
            $close = $this->closeOf($cursor);
            $available = $close->timestamp - $cursor->timestamp;

            if ($remaining <= $available) {
                return $cursor->copy()->addSeconds($remaining);
            }

            $remaining -= $available;
            $cursor = $this->nextOpening($close);
        }

        return $from->copy()->addSeconds($seconds);
    }

    // Working seconds (or calendar seconds) between two moments.
    public function secondsBetween(CarbonInterface $from, CarbonInterface $to, bool $business): int
    {
        if ($to->timestamp <= $from->timestamp) {
            return 0;
        }

        if (! $business) {
            return $to->timestamp - $from->timestamp;
        }

        $end = $to->copy()->setTimezone(config('app.timezone'));
        $cursor = $this->nextOpening($from->copy()->setTimezone(config('app.timezone')));
        $total = 0;

        for ($i = 0; $i < 5000 && $cursor->lt($end); $i++) {
            $close = $this->closeOf($cursor);
            $segmentEnd = $close->lt($end) ? $close : $end;
            $total += max(0, $segmentEnd->timestamp - $cursor->timestamp);
            $cursor = $this->nextOpening($close);
        }

        return $total;
    }

    // $at if the office is open then, otherwise the next moment it opens.
    public function nextOpening(CarbonInterface $at): CarbonInterface
    {
        $schedule = $this->schedule();
        $t = $at->copy();

        for ($i = 0; $i < 800; $i++) {
            if ($this->isWorkingDay($t)) {
                $open = $t->copy()->startOfDay()->addMinutes($schedule['start']);
                $close = $t->copy()->startOfDay()->addMinutes($schedule['end']);

                if ($t->lt($open)) {
                    return $open;
                }

                if ($t->lt($close)) {
                    return $t;
                }
            }

            $t = $t->copy()->addDay()->startOfDay();
        }

        return $at->copy();
    }

    private function closeOf(CarbonInterface $day): CarbonInterface
    {
        return $day->copy()->startOfDay()->addMinutes($this->schedule()['end']);
    }

    private function isWorkingDay(CarbonInterface $day): bool
    {
        $schedule = $this->schedule();

        return in_array($day->dayOfWeek, $schedule['days'], true)
            && ! isset($schedule['holidays'][$day->format('Y-m-d')]);
    }

    private function minutes(string $time, string $fallback): int
    {
        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($time), $m)) {
            preg_match('/^(\d+):(\d+)$/', $fallback, $m);
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }
}
