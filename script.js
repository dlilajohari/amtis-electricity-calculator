/* ==========================================================================
   AMTIS Electricity Calculator — Logic
   --------------------------------------------------------------------------
   Formulas
     Power (kW)        = Voltage (V) × Current (A) ÷ 1000
     Rate (RM/kWh)     = Rate (sen/kWh) ÷ 100
     Energy (kWh)      = Power (kW) × Hour            (Hour = 1 … 24)
     Total (RM)        = Energy (kWh) × Rate (RM/kWh)

   All calculations use full floating-point precision. Rounding is applied
   only when values are formatted for display.
   ========================================================================== */

(function (global) {
  'use strict';

  const HOURS = 24;

  const DECIMALS = {
    power: 6,
    energy: 6,
    rate: 4,
    money: 2
  };

  /* ------------------------------------------------------------------------
     Pure calculation helpers
     ------------------------------------------------------------------------ */

  function calculatePowerKw(voltageV, currentA) {
    return (voltageV * currentA) / 1000;
  }

  function convertRate(rateSenPerKwh) {
    return rateSenPerKwh / 100;
  }

  function calculateHourlyRows(powerKw, rateRmPerKwh) {
    const rows = [];
    for (let hour = 1; hour <= HOURS; hour += 1) {
      const energyKwh = powerKw * hour;
      const totalRm = energyKwh * rateRmPerKwh;
      rows.push({ no: hour, hour: hour, energyKwh: energyKwh, totalRm: totalRm });
    }
    return rows;
  }

  function calculateAll(voltageV, currentA, rateSenPerKwh) {
    const powerKw = calculatePowerKw(voltageV, currentA);
    const rateRmPerKwh = convertRate(rateSenPerKwh);
    return {
      powerKw: powerKw,
      rateRmPerKwh: rateRmPerKwh,
      rows: calculateHourlyRows(powerKw, rateRmPerKwh)
    };
  }

  /* ------------------------------------------------------------------------
     Formatting helpers (display only)
     ------------------------------------------------------------------------ */

  function trimDecimals(value, maxDecimals) {
    if (!Number.isFinite(value)) {
      return '\u2014';
    }
    let text = value.toFixed(maxDecimals);
    if (text.indexOf('.') !== -1) {
      text = text.replace(/0+$/, '').replace(/\.$/, '');
    }
    return text === '-0' ? '0' : text;
  }

  function formatPower(kw) {
    return trimDecimals(kw, DECIMALS.power);
  }

  function formatEnergy(kwh) {
    return trimDecimals(kwh, DECIMALS.energy);
  }

  function formatRateValue(rmPerKwh) {
    return trimDecimals(rmPerKwh, DECIMALS.rate);
  }

  function formatRate(rmPerKwh) {
    return 'RM' + formatRateValue(rmPerKwh);
  }

  function formatMoney(rm) {
    if (!Number.isFinite(rm)) {
      return '\u2014';
    }
    const fixed = rm.toFixed(DECIMALS.money);
    const parts = fixed.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return parts.join('.');
  }

  /* ------------------------------------------------------------------------
     Input parsing
     ------------------------------------------------------------------------ */

  function parseInput(rawValue, badInput) {
    if (badInput) {
      return { status: 'invalid' };
    }
    const text = String(rawValue == null ? '' : rawValue).trim();
    if (text === '') {
      return { status: 'empty' };
    }
    const value = Number(text);
    if (!Number.isFinite(value) || value < 0) {
      return { status: 'invalid' };
    }
    return { status: 'ok', value: value, text: text };
  }

  /* ------------------------------------------------------------------------
     Public API (also usable from Node for verification)
     ------------------------------------------------------------------------ */

  const api = {
    HOURS: HOURS,
    calculatePowerKw: calculatePowerKw,
    convertRate: convertRate,
    calculateHourlyRows: calculateHourlyRows,
    calculateAll: calculateAll,
    trimDecimals: trimDecimals,
    formatPower: formatPower,
    formatEnergy: formatEnergy,
    formatRateValue: formatRateValue,
    formatRate: formatRate,
    formatMoney: formatMoney,
    parseInput: parseInput
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
  if (typeof global !== 'undefined') {
    global.AmtisCalculator = api;
  }

  /* ------------------------------------------------------------------------
     Browser UI
     ------------------------------------------------------------------------ */

  if (typeof document === 'undefined') {
    return;
  }

  function init() {
    const form = document.getElementById('calculator-form');
    if (!form) {
      return;
    }

    const table = document.getElementById('calculation-table');
    const tableBody = document.getElementById('table-body');
    const resultBox = document.getElementById('result-box');
    const powerValue = document.getElementById('power-value');
    const rateValue = document.getElementById('rate-value');

    const fields = [
      {
        key: 'voltage',
        input: document.getElementById('voltage'),
        wrapper: document.querySelector('[data-field="voltage"]'),
        error: document.getElementById('voltage-error'),
        emptyMessage: 'Please enter the voltage.',
        invalidMessage: 'Enter a valid voltage (0 or greater).'
      },
      {
        key: 'current',
        input: document.getElementById('current'),
        wrapper: document.querySelector('[data-field="current"]'),
        error: document.getElementById('current-error'),
        emptyMessage: 'Please enter the current.',
        invalidMessage: 'Enter a valid current (0 or greater).'
      },
      {
        key: 'rate',
        input: document.getElementById('rate'),
        wrapper: document.querySelector('[data-field="rate"]'),
        error: document.getElementById('rate-error'),
        emptyMessage: 'Please enter the current rate.',
        invalidMessage: 'Enter a valid rate (0 or greater).'
      }
    ];

    const rowCells = [];
    let submitted = false;

    /* Build the 24 table rows once; only the value cells are updated later. */
    function buildTable() {
      const fragment = document.createDocumentFragment();

      for (let hour = 1; hour <= HOURS; hour += 1) {
        const tr = document.createElement('tr');

        const noCell = document.createElement('td');
        noCell.className = 'cell-no';
        noCell.textContent = String(hour);

        const hourCell = document.createElement('td');
        hourCell.className = 'cell-hour';
        hourCell.textContent = String(hour);

        const energyCell = document.createElement('td');
        energyCell.className = 'cell-energy';
        energyCell.textContent = '\u2014';

        const totalCell = document.createElement('td');
        totalCell.className = 'cell-total';
        totalCell.textContent = '\u2014';

        tr.append(noCell, hourCell, energyCell, totalCell);
        fragment.appendChild(tr);
        rowCells.push({ energyCell: energyCell, totalCell: totalCell });
      }

      tableBody.replaceChildren(fragment);
    }

    function setFieldError(field, message) {
      field.error.textContent = message;
      field.wrapper.classList.toggle('has-error', Boolean(message));
      field.input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }

    function renderEmpty() {
      resultBox.classList.add('is-empty');
      powerValue.textContent = '\u2014';
      rateValue.textContent = '\u2014';

      table.classList.add('is-empty');
      rowCells.forEach(function (cells) {
        cells.energyCell.textContent = '\u2014';
        cells.totalCell.textContent = '\u2014';
      });
    }

    function renderResults(result) {
      resultBox.classList.remove('is-empty');
      powerValue.textContent = formatPower(result.powerKw);
      rateValue.textContent = formatRateValue(result.rateRmPerKwh);

      result.rows.forEach(function (row, index) {
        rowCells[index].energyCell.textContent = formatEnergy(row.energyKwh);
        rowCells[index].totalCell.textContent = formatMoney(row.totalRm);
      });

      table.classList.remove('is-empty');
    }

    function evaluate(options) {
      const showErrors = Boolean(options && options.showErrors);
      const parsed = fields.map(function (field) {
        const badInput = Boolean(field.input.validity && field.input.validity.badInput);
        return parseInput(field.input.value, badInput);
      });

      let allValid = true;

      parsed.forEach(function (entry, index) {
        const field = fields[index];
        let message = '';

        if (entry.status === 'empty') {
          allValid = false;
          if (showErrors) {
            message = field.emptyMessage;
          }
        } else if (entry.status === 'invalid') {
          allValid = false;
          message = field.invalidMessage;
        }

        setFieldError(field, message);
      });

      if (!allValid) {
        renderEmpty();
        return false;
      }

      const voltage = parsed[0];
      const current = parsed[1];
      const rate = parsed[2];

      renderResults(calculateAll(voltage.value, current.value, rate.value));
      return true;
    }

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      submitted = true;
      const valid = evaluate({ showErrors: true });

      if (!valid) {
        const firstInvalid = fields.find(function (field) {
          return field.wrapper.classList.contains('has-error');
        });
        if (firstInvalid) {
          firstInvalid.input.focus();
        }
      }
    });

    fields.forEach(function (field) {
      field.input.addEventListener('input', function () {
        evaluate({ showErrors: submitted });
      });
    });

    buildTable();
    renderEmpty();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(typeof window !== 'undefined' ? window : globalThis);
