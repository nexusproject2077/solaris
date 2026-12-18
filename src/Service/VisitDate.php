<?php

namespace App\Service;

final class VisitDate
{
    public static function parse(string $value, ?\DateTimeImmutable $today = null): ?\DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }
        $zone = new \DateTimeZone('Europe/Paris');
        $today = $today ? $today->setTimezone($zone)->setTime(0, 0) : new \DateTimeImmutable('today', $zone);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);

        if (!$date || $date->format('Y-m-d') !== $value || $date < $today || $date > $today->modify('+2 years')) {
            return null;
        }

        return $date;
    }
}
