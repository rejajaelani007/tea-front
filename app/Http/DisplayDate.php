<?php

namespace App\Http;

use Carbon\CarbonImmutable;

class DisplayDate
{
    public static function value(string $field, mixed $value, array $profile): mixed
    {
        if (!$value || !is_string($value)) return $value;
        $date=$profile['settings']['date_format'] ?? 'd/m/Y';
        $time=$profile['settings']['time_format'] ?? 'H:i';
        if (in_array($field,['captured_at','effective_at','received_at','requested_at','created_at','last_login_at','decided_at'],true))
            return CarbonImmutable::parse($value,'UTC')->timezone($profile['timezone'])->translatedFormat("$date $time");
        if (in_array($field,['work_date','contract_start','contract_end','start_date','end_date','acquired_on'],true))
            return CarbonImmutable::parse($value,$profile['timezone'])->translatedFormat($date);
        if (in_array($field,['start_time','end_time'],true))
            return CarbonImmutable::parse($value,$profile['timezone'])->format($time);
        return $value;
    }
}

