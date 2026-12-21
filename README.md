# AMTIS Electricity Calculator

A self-contained **Electricity Consumption Calculator** written in **plain (vanilla) PHP** for the AMTIS Junior Developer Internship Assessment. It calculates power (kW), the converted electricity rate (RM/kWh), and the energy and cost for every hour of the day (24 rows) plus the per-day totals from user input of voltage (V), current (A) and current rate (sen/kWh).

The layout and calculation structure follow the reference example in [`calculater.pdf`](calculater.pdf). No frameworks, Composer packages, JavaScript or build tools are required.

## Features

- **Vanilla PHP** — all calculation and rendering is done server-side in plain PHP 8 (no frameworks, no Composer, no JavaScript).
- **Required calculation function** — `calculateElectricityRates()` calculates electricity rates **per hour** (hours 1–24) and **per day** (24-hour totals) from voltage, current and current rate.
- **POWER** — calculates electrical power in kW from voltage and current.
- **RATE** — converts the electricity rate from sen/kWh to RM/kWh.
- **PER DAY** — shows the total energy (kWh) and total charge (RM) for a full 24-hour day.
- **24-hour calculation table** — exactly 24 hourly rows with columns **No.**, **Hour**, **Energy (kWh)** and **TOTAL (RM)**:
  - `Energy (kWh) = Power (kW) × Hour`
  - `TOTAL (RM) = Energy (kWh) × Rate (RM/kWh)`
- **Dynamic calculation** — every value is computed from the submitted inputs; nothing is hardcoded. The form keeps the entered values after **Calculate** is pressed.
- **Full internal precision** — calculations keep full floating-point precision; rounding is applied only for display (monetary values rounded to 2 decimal places).
- **Server-side validation** — empty, negative, non-numeric or malformed values show clear inline messages, and results fall back to a neutral placeholder until all inputs are valid.
- **Safe output** — all user-supplied values are escaped with `htmlspecialchars()` before being output.
- **Responsive & print-ready** — works on desktop, tablet and mobile screens (320px and wider); printing or saving as PDF produces a clean two-page document that mirrors the reference PDF.

## Assignment Requirements Coverage

| Requirement from the brief | How it is met |
| --- | --- |
| Programme written in plain (vanilla) PHP | `index.php` + `functions.php`, no frameworks or Composer packages |
| Calculate power, energy and total charge based on the current rate | `calculatePowerKw()`, `calculateElectricityRates()`, `calculateHourlyRate()` in `functions.php` |
| PHP function that calculates electricity rates per hour and per day from voltage, current and current rate | `calculateElectricityRates($voltageV, $currentA, $rateSenPerKwh)` returns `hourly` (24 entries) and `daily` totals |
| Follow the layout and calculation structure of `calculater.pdf` | `Calculate` heading → stacked inputs → centered button → `POWER` / `RATE` box → 24-row table |
| Upload source code to Git | Public GitHub repository: <https://github.com/dlilajohari/amtis-electricity-calculator> |

## Technologies

| Technology | Used for |
| --- | --- |
| PHP 8+ (vanilla, strict types) | Form handling, validation, calculations and server-side HTML rendering |
| HTML5 | Semantic page structure, form and accessible 24-row table |
| CSS3 | Custom properties, Flexbox, responsive media queries and print stylesheet |

No JavaScript, CSS framework, Composer dependencies or database are used. (The brief permits any CSS framework; plain CSS is used here to keep the project dependency-free.)

## Project Structure

```text
amtis-electricity-calculator/
├── index.php                 # Page + form controller: validates POST input and renders results
├── functions.php             # Calculation, formatting, validation and escaping functions
├── styles.css                # Visual design, responsive rules and print styles
├── tests/
│   └── calculator_test.php   # Plain-PHP verification script (no PHPUnit required)
├── calculater.pdf            # Reference example (layout and expected calculations)
├── README.md                 # Project documentation
└── .gitignore                # Files and folders excluded from version control
```

## Installation

**Requirements:** PHP 8.0 or newer (with the default built-in extensions). No database, Composer or Node.js is needed.

### Option 1 — Laragon (recommended on Windows)

1. Clone the repository into your web root (for example `C:\laragon\www\`):

   ```powershell
   git clone https://github.com/dlilajohari/amtis-electricity-calculator.git
   ```

2. Start Laragon (Apache + PHP).
3. Open <http://localhost/amtis-electricity-calculator/> in your browser.

### Option 2 — PHP built-in server (any OS)

```powershell
git clone https://github.com/dlilajohari/amtis-electricity-calculator.git
cd amtis-electricity-calculator
php -S localhost:8000
```

Then open <http://localhost:8000/index.php> in your browser. If `php` is not on your PATH with Laragon, use the full path, e.g. `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe -S localhost:8000`.

## Usage

1. Enter the **Voltage** in volts (V) — helper caption: `Voltage (V)`.
2. Enter the **Current** in amperes (A) — helper caption: `Ampere (A)`.
3. Enter the **Current Rate** in sen/kWh — helper caption: `sen/kWh`.
4. Press **Calculate** to submit the form. The page recalculates and displays:
   - `POWER : <value> kW` and `RATE : RM<value>/kWh` in the results box.
   - `PER DAY : <energy> kWh / RM<total>` for the full 24-hour day.
   - The 24-hour calculation table with each hour's energy and total cost.

## Functions (`functions.php`)

### `calculateElectricityRates(float $voltageV, float $currentA, float $rateSenPerKwh): array`

The main function required by the brief. It calculates electricity rates **per hour** and **per day** from user input of voltage (V), current (A) and current rate (sen/kWh). It returns:

```php
[
    'voltage_v'         => 19.0,
    'current_a'         => 3.24,
    'rate_sen_per_kwh'  => 21.8,
    'power_kw'          => 0.06156,
    'rate_rm_per_kwh'   => 0.218,
    'hourly'            => [ // 24 entries, hours 1–24
        ['hour' => 1,  'energy_kwh' => 0.06156, 'total_rm' => 0.01342008],
        // ...
        ['hour' => 24, 'energy_kwh' => 1.47744, 'total_rm' => 0.32208192],
    ],
    'daily'             => [ // per-day totals for the 24-hour period
        'hours'      => 24,
        'energy_kwh' => 1.47744,
        'total_rm'   => 0.32208192,
    ],
]
```

### Supporting functions

| Function | Purpose |
| --- | --- |
| `calculatePowerKw($voltageV, $currentA)` | Power in kW: `(Voltage × Current) ÷ 1000` |
| `convertRateSenToRm($rateSenPerKwh)` | Rate in RM/kWh: `Rate (sen/kWh) ÷ 100` |
| `calculateHourlyRate($powerKw, $rateRmPerKwh, $hour)` | Energy and total charge for one specific hour |
| `parseNonNegativeNumber($raw, $emptyMsg, $invalidMsg)` | Validates and parses one submitted numeric field |
| `formatPower()`, `formatEnergy()`, `formatRate()`, `formatRateValue()`, `formatMoney()` | Display formatting (rounding happens here only) |
| `e($value)` | Escapes output with `htmlspecialchars()` |

## Formulas

| Quantity | Formula |
| --- | --- |
| Power (W) | `Voltage (V) × Current (A)` |
| Power (kW) | `Voltage (V) × Current (A) ÷ 1000` |
| Rate (RM/kWh) | `Rate (sen/kWh) ÷ 100` |
| Energy (kWh) — hour `h` | `Power (kW) × h`, for `h = 1 … 24` (equivalently `Power (W) × h ÷ 1000`) |
| Total (RM) — hour `h` | `Energy (kWh) × Rate (RM/kWh)` |
| Per-day energy (kWh) | `Power (kW) × 24` |
| Per-day total (RM) | `Per-day energy (kWh) × Rate (RM/kWh)` |

> **Note on the brief's formula:** the brief writes `Energy (kWh) = Power * Hour * 1000`. The reference example in `calculater.pdf` shows hour 1 = `0.06156 kWh` and hour 24 = `1.47744 kWh` for `19 V × 3.24 A = 61.56 W`, which corresponds to dividing by 1000 (`Power (W) × Hour ÷ 1000`). This implementation follows the reference example.

Display formatting:

- **Power / Energy** — up to 6 decimal places, trailing zeros trimmed
- **Rate** — up to 4 decimal places, trailing zeros trimmed, prefixed with `RM`
- **TOTAL (RM)** — fixed 2 decimal places (e.g. `0.01`, `0.20`, `0.32`)

## Example Calculation (matches `calculater.pdf`)

| Input | Value |
| --- | --- |
| Voltage | 19 V |
| Current | 3.24 A |
| Current Rate | 21.80 sen/kWh |

| Result | Value |
| --- | --- |
| Power | 0.06156 kW |
| Rate | RM0.218/kWh |
| Hour 1 Energy | 0.06156 kWh |
| Hour 1 Total | RM0.01 |
| Hour 24 Energy | 1.47744 kWh |
| Hour 24 Total | RM0.32 |
| Per-day Energy (24 h) | 1.47744 kWh |
| Per-day Total (24 h) | RM0.32 |

The example values are not hardcoded — they are reproduced purely by entering them into the form.

## Layout and Reference Alignment

The page mirrors the structure of `calculater.pdf`:

`Calculate` heading → stacked inputs with captions below each field → centered **Calculate** button → blue-bordered `POWER` / `RATE` results box → 24-row calculation table.

Printing the page (`Ctrl+P` → Save as PDF) hides the app header and footer and produces a two-page document closely matching the reference, with the table header repeated on page 2.

Intentional differences, per the written requirements:

- Table header uses **`No.`** (as required) instead of the PDF's `#`.
- Monetary totals always show **2 decimal places** (e.g. `0.20`, `0.30`) rather than dropping trailing zeros as the PDF did.
- Units are written clearly: `POWER : 0.06156 kW` and `RATE : RM0.218/kWh`.
- A **`PER DAY`** line is added to the results box to surface the per-day rates required by the brief.

## Verification

A plain-PHP test script (no PHPUnit needed) verifies the example, the 24 rows, full precision, dynamic inputs and validation:

```powershell
php tests/calculator_test.php
```

Expected result: `23 passed, 0 failed`.

## Acknowledgements

- Reference layout and expected output: `calculater.pdf` (AMTIS Junior Developer Internship Assessment).
- Tariff reference: [TNB residential pricing & tariffs](https://www.tnb.com.my/residential/pricing-tariffs).
