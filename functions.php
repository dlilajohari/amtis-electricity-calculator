<?php
declare(strict_types=1);

/**
 * AMTIS Electricity Calculator — calculation, formatting and validation helpers.
 *
 * Formulas (confirmed by the reference example in calculater.pdf):
 *   Power (W)       = Voltage (V) × Current (A)
 *   Power (kW)      = Power (W) ÷ 1000
 *   Rate (RM/kWh)   = Rate (sen/kWh) ÷ 100
 *   Energy (kWh)    = Power (kW) × Hour          (i.e. Power (W) × Hour ÷ 1000)
 *   Total (RM)      = Energy (kWh) × Rate (RM/kWh)
 *
 * All calculations keep full floating-point precision. Rounding is applied
 * only by the display formatting helpers.
 */

const HOURS_PER_DAY = 24;

/* -------------------------------------------------------------------------
   Calculation functions
   ------------------------------------------------------------------------- */

/**
 * Calculate electrical power in kilowatts from voltage and current.
 */
function calculatePowerKw(float $voltageV, float $currentA): float
{
    return ($voltageV * $currentA) / 1000;
}

/**
 * Convert a tariff rate from sen/kWh to RM/kWh.
 */
function convertRateSenToRm(float $rateSenPerKwh): float
{
    return $rateSenPerKwh / 100;
}

/**
 * Calculate the energy and total charge for one specific hour.
 *
 * Energy (kWh) = Power (kW) × Hour
 * Total (RM)   = Energy (kWh) × Rate (RM/kWh)
 *
 * @return array{hour:int, energy_kwh:float, total_rm:float}
 */
function calculateHourlyRate(float $powerKw, float $rateRmPerKwh, int $hour): array
{
    $energyKwh = $powerKw * $hour;
    $totalRm = $energyKwh * $rateRmPerKwh;

    return [
        'hour' => $hour,
        'energy_kwh' => $energyKwh,
        'total_rm' => $totalRm,
    ];
}

/**
 * Calculate electricity rates per hour (hours 1–24) and per day (24 hours)
 * from user input of voltage (V), current (A) and current rate (sen/kWh).
 *
 * @return array{
 *     voltage_v: float,
 *     current_a: float,
 *     rate_sen_per_kwh: float,
 *     power_kw: float,
 *     rate_rm_per_kwh: float,
 *     hourly: array<int, array{hour:int, energy_kwh:float, total_rm:float}>,
 *     daily: array{hours:int, energy_kwh:float, total_rm:float}
 * }
 */
function calculateElectricityRates(float $voltageV, float $currentA, float $rateSenPerKwh): array
{
    $powerKw = calculatePowerKw($voltageV, $currentA);
    $rateRmPerKwh = convertRateSenToRm($rateSenPerKwh);

    $hourly = [];
    for ($hour = 1; $hour <= HOURS_PER_DAY; $hour++) {
        $hourly[] = calculateHourlyRate($powerKw, $rateRmPerKwh, $hour);
    }

    // Per-day rates cover the full 24-hour period (hour 24 = Power × 24).
    $endOfDay = $hourly[HOURS_PER_DAY - 1];

    return [
        'voltage_v' => $voltageV,
        'current_a' => $currentA,
        'rate_sen_per_kwh' => $rateSenPerKwh,
        'power_kw' => $powerKw,
        'rate_rm_per_kwh' => $rateRmPerKwh,
        'hourly' => $hourly,
        'daily' => [
            'hours' => HOURS_PER_DAY,
            'energy_kwh' => $endOfDay['energy_kwh'],
            'total_rm' => $endOfDay['total_rm'],
        ],
    ];
}

/* -------------------------------------------------------------------------
   Display formatting (rounding happens here only)
   ------------------------------------------------------------------------- */

/**
 * Format a number with at most the given number of decimals, trimming
 * trailing zeros (e.g. 0.061560 → "0.06156", 1.200000 → "1.2").
 */
function formatTrimmed(float $value, int $maxDecimals): string
{
    $text = number_format($value, $maxDecimals, '.', '');

    if (str_contains($text, '.')) {
        $text = rtrim(rtrim($text, '0'), '.');
    }

    return $text === '-0' ? '0' : $text;
}

/**
 * Power in kW: up to 6 decimal places, trailing zeros trimmed.
 */
function formatPower(float $powerKw): string
{
    return formatTrimmed($powerKw, 6);
}

/**
 * Energy in kWh: up to 6 decimal places, trailing zeros trimmed.
 */
function formatEnergy(float $energyKwh): string
{
    return formatTrimmed($energyKwh, 6);
}

/**
 * Rate in RM/kWh without the currency symbol: up to 4 decimals, trimmed.
 */
function formatRateValue(float $rateRmPerKwh): string
{
    return formatTrimmed($rateRmPerKwh, 4);
}

/**
 * Rate in RM/kWh with the RM prefix (e.g. "RM0.218").
 */
function formatRate(float $rateRmPerKwh): string
{
    return 'RM' . formatRateValue($rateRmPerKwh);
}

/**
 * Monetary total in RM: fixed 2 decimal places with thousands separators.
 */
function formatMoney(float $totalRm): string
{
    return number_format($totalRm, 2, '.', ',');
}

/* -------------------------------------------------------------------------
   Input validation and escaping
   ------------------------------------------------------------------------- */

/**
 * Validate and parse one submitted numeric field.
 *
 * Accepts any finite number greater than or equal to zero. The raw string is
 * kept by the caller so the form can be re-populated after submission.
 *
 * @return array{value:?float, error:string}
 */
function parseNonNegativeNumber(
    ?string $rawValue,
    string $emptyMessage,
    string $invalidMessage
): array {
    $text = trim((string) $rawValue);

    if ($text === '') {
        return ['value' => null, 'error' => $emptyMessage];
    }

    if (!is_numeric($text)) {
        return ['value' => null, 'error' => $invalidMessage];
    }

    $value = (float) $text;

    if (!is_finite($value) || $value < 0) {
        return ['value' => null, 'error' => $invalidMessage];
    }

    return ['value' => $value, 'error' => ''];
}

/**
 * Escape a value for safe output in HTML.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
