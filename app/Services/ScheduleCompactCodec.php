<?php

namespace App\Services;

use InvalidArgumentException;

class ScheduleCompactCodec
{
    /**
     * @return list<array{id: string, time: string, action: 'ON'|'OFF', label: string, enabled: bool}>
     */
    public function parse(string $compact): array
    {
        if (! $this->isValid($compact)) {
            throw new InvalidArgumentException('ESP32 schedule data has an invalid compact format.');
        }

        if ($compact === '') {
            return [];
        }

        $schedules = [];
        $occurrences = [];

        foreach (explode(';', $compact) as $entry) {
            [$enabled, $time, $action] = explode('|', $entry);
            $identity = $time.'|'.$action;
            $occurrence = $occurrences[$identity] ?? 0;
            $occurrences[$identity] = $occurrence + 1;

            $schedules[] = [
                'id' => hash('sha256', $identity.'|'.$occurrence),
                'time' => $time,
                'action' => $action,
                'label' => 'Memori Flash ESP32',
                'enabled' => $enabled === '1',
            ];
        }

        usort(
            $schedules,
            static fn (array $first, array $second): int => strcmp($first['time'], $second['time']),
        );

        return $schedules;
    }

    public function isValid(?string $compact): bool
    {
        $compact ??= '';

        if ($compact === '') {
            return true;
        }

        foreach (explode(';', $compact) as $entry) {
            $fields = explode('|', $entry);

            if (count($fields) !== 3
                || ! in_array($fields[0], ['0', '1'], true)
                || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $fields[1]) !== 1
                || ! in_array($fields[2], ['ON', 'OFF'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<array{time: string, action: 'ON'|'OFF', enabled: bool}>  $schedules
     */
    public function encode(array $schedules): string
    {
        $entries = [];

        foreach ($schedules as $schedule) {
            if (! is_string($schedule['time'] ?? null)
                || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $schedule['time']) !== 1
                || ! in_array($schedule['action'] ?? null, ['ON', 'OFF'], true)
                || ! is_bool($schedule['enabled'] ?? null)) {
                throw new InvalidArgumentException('AeroNova schedule data is invalid.');
            }

            $entries[] = ($schedule['enabled'] ? '1' : '0')
                .'|'.$schedule['time']
                .'|'.$schedule['action'];
        }

        return implode(';', $entries);
    }
}
