(() => {
  const form = document.getElementById('weekly-form');
  const presets = document.getElementById('week-presets');
  if (!form || !presets) return;
  presets.hidden = false;
  const rows = Array.from(form.querySelectorAll('[data-weekday]'));
  const get = (row, type) => row.querySelector('[name$="[' + type + ']"]');
  presets.querySelectorAll('[data-days]').forEach(button => {
    button.addEventListener('click', () => {
      const mode = button.dataset.days;
      rows.forEach(row => {
        get(row, 'open').checked = mode === 'all' || (mode === 'weekdays' && Number(row.dataset.weekday) <= 5);
      });
    });
  });
  presets.querySelector('[data-copy-hours]').addEventListener('click', () => {
    const monday = rows[0];
    rows.slice(1).filter(row => get(row, 'open').checked).forEach(row => {
      get(row, 'start').value = get(monday, 'start').value;
      get(row, 'end').value = get(monday, 'end').value;
      get(row, 'midnight').checked = get(monday, 'midnight').checked;
    });
  });
})();
