<?php
declare(strict_types=1);

/**
 * Plain-PHP verification for the AMTIS Electricity Calculator.
 *
 * Run from the project root:
 *   php tests/calculator_test.php
 */

require_once __DIR__ . '/../functions.php';

$passed = 0;
$failed = 0;

function assertSame(mixed $expected, mixed $actual, string $label): void
{
    global $passed, $failed;

    if ($expected === $actual) {
        $passed++;
        echo "PASS  {$label}\n";
    } else {
        $failed++;
        echo "FAIL  {$label} (expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . ")\n";
    }
}

/* Reference example from calculater.pdf: 19 V, 3.24 A, 21.80 sen/kWh */
$result = calculateElectricityRates(19, 3.24, 21.80);

assertSame(24, count($result['hourly']), 'Example: table has exactly 24 hourly rows');
assertSame('0.06156', formatPower($result['power_kw']), 'Example: power is 0.06156 kW');
assertSame('RM0.218', formatRate($result['rate_rm_per_kwh']), 'Example: rate is RM0.218/kWh');
assertSame('0.06156', formatEnergy($result['hourly'][0]['energy_kwh']), 'Example: hour 1 energy is 0.06156 kWh');
assertSame('0.01', formatMoney($result['hourly'][0]['total_rm']), 'Example: hour 1 total is RM0.01');
assertSame('1.47744', formatEnergy($result['hourly'][23]['energy_kwh']), 'Example: hour 24 energy is 1.47744 kWh');
assertSame('0.32', formatMoney($result['hourly'][23]['total_rm']), 'Example: hour 24 total is RM0.32');
assertSame('1.47744', formatEnergy($result['daily']['energy_kwh']), 'Example: per-day energy is 1.47744 kWh');
assertSame('0.32', formatMoney($result['daily']['total_rm']), 'Example: per-day total is RM0.32');

/* Every row follows Energy = Power × Hour and Total = Energy × Rate */
$rowsValid = true;
foreach ($result['hourly'] as $index => $row) {
    $hour = $index + 1;
    if (
        $row['hour'] !== $hour
        || abs($row['energy_kwh'] - $result['power_kw'] * $hour) > 1e-12
        || abs($row['total_rm'] - $row['energy_kwh'] * $result['rate_rm_per_kwh']) > 1e-12
    ) {
        $rowsValid = false;
    }
}
assertSame(true, $rowsValid, 'All 24 rows satisfy Energy = Power × Hour and Total = Energy × Rate');

/* Full precision is retained internally (not pre-rounded) */
assertSame(true, abs($result['hourly'][0]['total_rm'] - 0.01342008) < 1e-12, 'Hour 1 total keeps full precision internally');

/* Dynamic recalculation for different user input */
$other = calculateElectricityRates(240, 5, 30);
assertSame('1.2', formatPower($other['power_kw']), 'Dynamic input: power is 1.2 kW');
assertSame('RM0.3', formatRate($other['rate_rm_per_kwh']), 'Dynamic input: rate is RM0.3/kWh');
assertSame('28.8', formatEnergy($other['hourly'][23]['energy_kwh']), 'Dynamic input: hour 24 energy is 28.8 kWh');
assertSame('8.64', formatMoney($other['hourly'][23]['total_rm']), 'Dynamic input: hour 24 total is RM8.64');

$decimalRate = calculateElectricityRates(230, 0.5, 21.85);
assertSame('0.2185', formatRateValue($decimalRate['rate_rm_per_kwh']), 'Decimal rate: RM0.2185/kWh');
assertSame('0.60', formatMoney($decimalRate['hourly'][23]['total_rm']), 'Monetary values show 2 decimal places');

$zero = calculateElectricityRates(0, 0, 0);
assertSame('0', formatPower($zero['power_kw']), 'Zero input: power is 0');
assertSame('0.00', formatMoney($zero['daily']['total_rm']), 'Zero input: total is 0.00');

/* Input validation */
assertSame('Please enter the voltage.', parseNonNegativeNumber('', 'Please enter the voltage.', 'Invalid')['error'], 'Empty input is rejected');
assertSame('Invalid', parseNonNegativeNumber('-5', 'Please enter the voltage.', 'Invalid')['error'], 'Negative input is rejected');
assertSame('Invalid', parseNonNegativeNumber('abc', 'Please enter the voltage.', 'Invalid')['error'], 'Non-numeric input is rejected');
assertSame(19.0, parseNonNegativeNumber('19', 'Please enter the voltage.', 'Invalid')['value'], 'Valid input is parsed as a float');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
