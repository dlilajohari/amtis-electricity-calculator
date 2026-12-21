<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

$input = [
    'voltage' => '',
    'current' => '',
    'rate' => '',
];
$errors = [
    'voltage' => '',
    'current' => '',
    'rate' => '',
];
$result = null;

if ($isPost) {
    $input['voltage'] = trim((string) ($_POST['voltage'] ?? ''));
    $input['current'] = trim((string) ($_POST['current'] ?? ''));
    $input['rate'] = trim((string) ($_POST['rate'] ?? ''));

    $checks = [
        'voltage' => parseNonNegativeNumber(
            $input['voltage'],
            'Please enter the voltage.',
            'Enter a valid voltage (0 or greater).'
        ),
        'current' => parseNonNegativeNumber(
            $input['current'],
            'Please enter the current.',
            'Enter a valid current (0 or greater).'
        ),
        'rate' => parseNonNegativeNumber(
            $input['rate'],
            'Please enter the current rate.',
            'Enter a valid rate (0 or greater).'
        ),
    ];

    foreach ($checks as $field => $check) {
        $errors[$field] = $check['error'];
    }

    if ($errors['voltage'] === '' && $errors['current'] === '' && $errors['rate'] === '') {
        $result = calculateElectricityRates(
            $checks['voltage']['value'],
            $checks['current']['value'],
            $checks['rate']['value']
        );
    }
}

$hasResult = $result !== null;

// The table always renders exactly 24 hourly rows. Before a valid calculation
// the energy and total cells show a neutral placeholder.
$hourlyRows = $hasResult
    ? $result['hourly']
    : array_map(
        static fn (int $hour): array => ['hour' => $hour, 'energy_kwh' => null, 'total_rm' => null],
        range(1, HOURS_PER_DAY)
    );
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>AMTIS Electricity Calculator</title>
  <meta name="description" content="Calculate electrical power in kW, the converted electricity rate in RM/kWh, and the hourly energy and cost for all 24 hours with the AMTIS Electricity Calculator." />
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230e2a47'/%3E%3Cpolygon points='36 8 14 36 30 36 28 56 50 28 34 28 36 8' fill='%23f7b731'/%3E%3C/svg%3E" />
  <link rel="stylesheet" href="styles.css" />
</head>
<body>
  <header class="topbar">
    <div class="topbar__inner">
      <a class="brand" href="index.php" aria-label="AMTIS Electricity Calculator">
        <span class="brand__mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" focusable="false"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" fill="currentColor"/></svg>
        </span>
        <span class="brand__text">
          <span class="brand__name">AMTIS</span>
          <span class="brand__tag">Electricity Calculator</span>
        </span>
      </a>
      <span class="topbar__meta">Power &middot; Rate &middot; 24-Hour Energy Cost</span>
    </div>
  </header>

  <main class="page">
    <div class="sheet">
      <header class="sheet__head">
        <p class="eyebrow">AMTIS Electricity Calculator</p>
        <h1>Calculate</h1>
      </header>

      <form id="calculator-form" class="calc-form" method="post" action="index.php" novalidate autocomplete="off">
        <div class="field<?= $errors['voltage'] !== '' ? ' has-error' : '' ?>" data-field="voltage">
          <label for="voltage">Voltage</label>
          <input
            id="voltage"
            name="voltage"
            type="number"
            inputmode="decimal"
            step="any"
            min="0"
            placeholder="e.g. 19"
            value="<?= e($input['voltage']) ?>"
            aria-describedby="voltage-hint voltage-error"
            <?= $errors['voltage'] !== '' ? 'aria-invalid="true"' : '' ?>
          />
          <p class="field__hint" id="voltage-hint">Voltage (V)</p>
          <p class="field__error" id="voltage-error" role="alert"><?= e($errors['voltage']) ?></p>
        </div>

        <div class="field<?= $errors['current'] !== '' ? ' has-error' : '' ?>" data-field="current">
          <label for="current">Current</label>
          <input
            id="current"
            name="current"
            type="number"
            inputmode="decimal"
            step="any"
            min="0"
            placeholder="e.g. 3.24"
            value="<?= e($input['current']) ?>"
            aria-describedby="current-hint current-error"
            <?= $errors['current'] !== '' ? 'aria-invalid="true"' : '' ?>
          />
          <p class="field__hint" id="current-hint">Ampere (A)</p>
          <p class="field__error" id="current-error" role="alert"><?= e($errors['current']) ?></p>
        </div>

        <div class="field<?= $errors['rate'] !== '' ? ' has-error' : '' ?>" data-field="rate">
          <label for="rate" class="label--caps">Current Rate</label>
          <input
            id="rate"
            name="rate"
            type="number"
            inputmode="decimal"
            step="any"
            min="0"
            placeholder="e.g. 21.80"
            value="<?= e($input['rate']) ?>"
            aria-describedby="rate-hint rate-error"
            <?= $errors['rate'] !== '' ? 'aria-invalid="true"' : '' ?>
          />
          <p class="field__hint" id="rate-hint">sen/kWh</p>
          <p class="field__error" id="rate-error" role="alert"><?= e($errors['rate']) ?></p>
        </div>

        <div class="actions">
          <button type="submit" class="btn-calculate" id="calculate-button">Calculate</button>
        </div>
      </form>

      <!-- Results -->
      <section class="results" aria-labelledby="results-title">
        <h2 class="sr-only" id="results-title">Results</h2>
        <div class="result-box<?= $hasResult ? '' : ' is-empty' ?>" id="result-box" aria-live="polite">
          <p class="result-line">
            <span class="result-line__label">POWER</span> :
            <?php if ($hasResult): ?>
              <span class="result-line__value"><?= e(formatPower($result['power_kw'])) ?> <span class="result-line__unit">kW</span></span>
            <?php else: ?>
              <span class="result-line__value">&mdash;</span>
            <?php endif; ?>
          </p>
          <p class="result-line">
            <span class="result-line__label">RATE</span> :
            <?php if ($hasResult): ?>
              <span class="result-line__value"><span class="result-line__currency">RM</span><?= e(formatRateValue($result['rate_rm_per_kwh'])) ?><span class="result-line__unit">/kWh</span></span>
            <?php else: ?>
              <span class="result-line__value">&mdash;</span>
            <?php endif; ?>
          </p>
          <p class="result-line result-line--day">
            <span class="result-line__label">PER DAY</span> :
            <?php if ($hasResult): ?>
              <span class="result-line__value"><?= e(formatEnergy($result['daily']['energy_kwh'])) ?> <span class="result-line__unit">kWh</span> / <span class="result-line__currency">RM</span><?= e(formatMoney($result['daily']['total_rm'])) ?></span>
            <?php else: ?>
              <span class="result-line__value">&mdash;</span>
            <?php endif; ?>
          </p>
        </div>
      </section>

      <!-- Calculation table -->
      <section class="table-section" aria-labelledby="table-title">
        <h2 class="sr-only" id="table-title">Hourly calculation table</h2>
        <div class="table-wrap">
          <table class="calc-table<?= $hasResult ? '' : ' is-empty' ?>" id="calculation-table">
            <caption class="sr-only">Hourly energy consumption and electricity cost for hours 1 to 24</caption>
            <thead>
              <tr>
                <th scope="col" class="col-no">No.</th>
                <th scope="col" class="col-hour">Hour</th>
                <th scope="col" class="col-energy">Energy (kWh)</th>
                <th scope="col" class="col-total">TOTAL (RM)</th>
              </tr>
            </thead>
            <tbody id="table-body">
              <?php foreach ($hourlyRows as $row): ?>
                <tr>
                  <td class="cell-no"><?= (int) $row['hour'] ?></td>
                  <td class="cell-hour"><?= (int) $row['hour'] ?></td>
                  <td class="cell-energy"><?= $row['energy_kwh'] !== null ? e(formatEnergy($row['energy_kwh'])) : '&mdash;' ?></td>
                  <td class="cell-total"><?= $row['total_rm'] !== null ? e(formatMoney($row['total_rm'])) : '&mdash;' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  <footer class="site-footer">
    <strong>AMTIS Electricity Calculator</strong> &middot; Power (kW) = Voltage &times; Current &divide; 1000 &middot; Rate (RM/kWh) = Rate (sen/kWh) &divide; 100
  </footer>
</body>
</html>
