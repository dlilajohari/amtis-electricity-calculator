# AMTIS Electricity Calculator

A self-contained **Electricity Consumption Calculator** that converts voltage, current and an electricity tariff rate (sen/kWh) into power (kW), the converted rate (RM/kWh), and a full 24-hour energy and cost breakdown.

The layout and calculation structure follow the reference example in [`calculater.pdf`](calculater.pdf). The project uses plain HTML, CSS and JavaScript with no frameworks, build tools or dependencies.

## Features

- **POWER** — calculates electrical power in kW from voltage and current.
- **RATE** — converts the electricity rate from sen/kWh to RM/kWh.
- **24-hour calculation table** — exactly 24 hourly rows with columns **No.**, **Hour**, **Energy (kWh)** and **TOTAL (RM)**:
  - `Energy (kWh) = Power (kW) × Hour`
  - `TOTAL (RM) = Energy (kWh) × Rate (RM/kWh)`
- **Dynamic recalculation** — results and all 24 rows update automatically as you type, and the **Calculate** button submits and validates the form.
- **Full internal precision** — calculations keep full floating-point precision; rounding is applied only for display (monetary values rounded to 2 decimal places).
- **Input validation** — empty, negative, non-numeric or malformed values show clear inline messages, and results fall back to a neutral placeholder until all inputs are valid.
- **Responsive design** — works on desktop, tablet and mobile screens (320px and wider).
- **Print-ready** — a print stylesheet hides the app header/footer so printing or saving as PDF produces a clean two-page document that mirrors the reference PDF.
- **Zero dependencies** — no installation or build step required.

## Technologies

| Technology | Used for |
| --- | --- |
| HTML5 | Semantic page structure, form and accessible 24-row table |
| CSS3 | Custom properties, Flexbox/Grid, responsive media queries and print stylesheet |
| Vanilla JavaScript (ES6+) | Calculation logic, number formatting, validation and dynamic table rendering |
| Node.js (optional) | Running the exported pure calculation helpers for verification |

No frameworks, libraries, package managers or build tools are used.

## Project Structure

```text
amtis-electricity-calculator/
├── index.html       # Page structure: form, POWER/RATE result box, 24-row table
├── styles.css       # Visual design, responsive rules and print styles
├── script.js        # Calculation logic, formatting, validation and rendering
├── calculater.pdf   # Reference example (layout and expected calculations)
├── README.md        # Project documentation
└── .gitignore       # Files and folders excluded from version control
```

## Installation

No build step, package install or database is required.

### Option 1 — Open directly

1. Clone or download this repository.
2. Open `index.html` in any modern web browser (Chrome, Edge, Firefox or Safari).

### Option 2 — Serve with Laragon (or any local web server)

1. Clone the repository into your web root (for example `C:\laragon\www\`):

   ```powershell
   git clone https://github.com/dlilajohari/amtis-electricity-calculator.git
   ```

2. Start Laragon (or your preferred Apache/Nginx server).
3. Open `http://localhost/amtis-electricity-calculator/` in your browser.

### Option 3 — Serve with Node.js

```powershell
git clone https://github.com/dlilajohari/amtis-electricity-calculator.git
cd amtis-electricity-calculator
npx serve .
```

Then open the URL printed in the terminal.

## Usage

1. Enter the **Voltage** in volts (V) — helper caption: `Voltage (V)`.
2. Enter the **Current** in amperes (A) — helper caption: `Ampere (A)`.
3. Enter the **Current Rate** in sen/kWh — helper caption: `sen/kWh`.
4. Press **Calculate** (or simply keep typing) to view:
   - `POWER : <value> kW` and `RATE : RM<value>/kWh` in the results box.
   - The 24-hour calculation table with each hour's energy and total cost.

## Formulas

| Quantity | Formula |
| --- | --- |
| Power (kW) | `Voltage (V) × Current (A) ÷ 1000` |
| Rate (RM/kWh) | `Rate (sen/kWh) ÷ 100` |
| Energy (kWh) — hour `h` | `Power (kW) × h`, for `h = 1 … 24` |
| Total (RM) — hour `h` | `Energy (kWh) × Rate (RM/kWh)` |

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

The example values are not hardcoded — they are reproduced purely by entering them into the calculator.

## Layout and Reference Alignment

The page mirrors the structure of `calculater.pdf`:

`Calculate` heading → stacked inputs with captions below each field → centered **Calculate** button → blue-bordered `POWER` / `RATE` results box → 24-row calculation table.

Printing the page (`Ctrl+P` → Save as PDF) hides the app header and footer and produces a two-page document closely matching the reference, with the table header repeated on page 2.

Intentional differences, per the written requirements:

- Table header uses **`No.`** (as required) instead of the PDF's `#`.
- Monetary totals always show **2 decimal places** (e.g. `0.20`, `0.30`) rather than dropping trailing zeros as the PDF did.
- Units are written clearly: `POWER : 0.06156 kW` and `RATE : RM0.218/kWh`.

## Verification (Node.js)

`script.js` exports its pure calculation helpers when loaded in Node.js, so the results can be verified from the command line without a browser:

```js
const calc = require('./script.js');
const result = calc.calculateAll(19, 3.24, 21.80);

calc.formatPower(result.powerKw);             // "0.06156"
calc.formatRate(result.rateRmPerKwh);         // "RM0.218"
result.rows.length;                           // 24
calc.formatEnergy(result.rows[0].energyKwh);  // "0.06156"
calc.formatMoney(result.rows[0].totalRm);     // "0.01"
calc.formatEnergy(result.rows[23].energyKwh); // "1.47744"
calc.formatMoney(result.rows[23].totalRm);    // "0.32"
```

## Acknowledgements

- Reference layout and expected output: `calculater.pdf` (AMTIS Junior Developer Internship Assessment).
