(() => {
  'use strict';
  const form = document.getElementById('weekly-form');
  const presets = document.getElementById('week-presets');
  if (form && presets) {
    presets.hidden = false;
    const rows = Array.from(form.querySelectorAll('[data-weekday]'));
    const get = (row, type) => row.querySelector('[name$="[' + type + ']"]');
    const paint = row => {
      row.classList.toggle('roy-row-closed', !get(row, 'open').checked);
      get(row, 'end').readOnly = get(row, 'midnight').checked;
    };
    rows.forEach(row => {
      get(row, 'open').addEventListener('change', () => paint(row));
      get(row, 'midnight').addEventListener('change', () => paint(row));
      paint(row);
    });
    presets.querySelectorAll('[data-days]').forEach(button => {
      button.addEventListener('click', () => {
        const mode = button.dataset.days;
        rows.forEach(row => {
          get(row, 'open').checked = mode === 'all' || (mode === 'weekdays' && Number(row.dataset.weekday) <= 5);
          paint(row);
        });
      });
    });
    presets.querySelector('[data-copy-hours]')?.addEventListener('click', () => {
      const monday = rows[0];
      rows.slice(1).filter(row => get(row, 'open').checked).forEach(row => {
        get(row, 'start').value = get(monday, 'start').value;
        get(row, 'end').value = get(monday, 'end').value;
        get(row, 'midnight').checked = get(monday, 'midnight').checked;
        paint(row);
      });
    });
  }

  const amenityForm = document.getElementById('amenities-form');
  const amenityCount = document.querySelector('[data-amenity-count]');
  if (amenityForm && amenityCount) {
    amenityForm.addEventListener('change', () => {
      amenityCount.textContent = amenityForm.querySelectorAll('input[name="amenity_ids[]"]:checked').length + ' selected';
    });
  }

  const exception = document.getElementById('exception-form');
  if (exception) {
    const full = exception.querySelector('[name="full_day"]');
    const times = document.getElementById('exception-times');
    const toggle = () => {
      times.hidden = full.checked;
      times.querySelectorAll('input').forEach(input => { input.disabled = full.checked; });
    };
    full.addEventListener('change', toggle);
    toggle();
  }

  const cover = document.getElementById('roy-cover-image');
  const coverLink = document.getElementById('roy-cover-link');
  if (cover && coverLink) {
    document.querySelectorAll('[data-gallery-photo]').forEach(link => {
      link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        cover.src = link.href;
        cover.alt = link.querySelector('img').alt;
        coverLink.href = link.href;
        document.querySelectorAll('[data-gallery-photo]').forEach(other => {
          other.classList.toggle('active', other === link);
          if (other === link) other.setAttribute('aria-current', 'true');
          else other.removeAttribute('aria-current');
        });
      });
    });
  }

  // Progressive enhancement for date inputs: use one accessible modal date picker.
  // The original native date input remains usable when JS or dialog support is absent.
  const dateInputs = [...document.querySelectorAll('input[type="date"][data-royal-date]')];
  if (!dateInputs.length || typeof HTMLDialogElement === 'undefined' || typeof HTMLDialogElement.prototype.showModal !== 'function') return;
  const dialog = document.createElement('dialog');
  dialog.id = 'roy-date-dialog';
  dialog.className = 'roy-date-dialog';
  dialog.setAttribute('aria-labelledby', 'roy-date-title');
  dialog.innerHTML = '<div class="roy-cal-heading"><h2 id="roy-date-title">Choose a date</h2><button type="button" class="roy-icon-button" data-cancel aria-label="Close date picker">×</button></div>' +
    '<div class="roy-cal-heading"><h3 data-month-label></h3><div class="roy-cal-arrows"><button type="button" class="roy-icon-button" data-prev aria-label="Previous month">‹</button><button type="button" class="roy-icon-button" data-next aria-label="Next month">›</button></div></div>' +
    '<div class="roy-cal-nav"><select data-month aria-label="Month"></select><select data-year aria-label="Year"></select></div>' +
    '<div class="roy-calendar-grid" data-grid></div>' +
    '<div class="roy-date-dialog-actions"><button type="button" class="roy-btn roy-btn-outline roy-small" data-clear>Clear date</button><button type="button" class="roy-btn roy-btn-outline roy-small" data-today>Today</button></div>';
  document.body.append(dialog);
  const $ = selector => dialog.querySelector(selector);
  const monthSelect = $('[data-month]'), yearSelect = $('[data-year]');
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const pretty = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  const fullMonth = new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' });
  const fullDate = new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
  const iso = date => [date.getFullYear(), String(date.getMonth()+1).padStart(2,'0'), String(date.getDate()).padStart(2,'0')].join('-');
  const parse = value => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const [y,m,d] = value.split('-').map(Number);
    const date = new Date(y,m-1,d);
    return iso(date) === value ? date : null;
  };
  const monthKey = date => date.getFullYear()*12 + date.getMonth();
  const fromKey = key => new Date(Math.floor(key/12),key%12,1);
  const make = (tag, cls, label) => {
    const element = document.createElement(tag);
    if (cls) element.className = cls;
    if (label !== undefined) element.textContent = label;
    return element;
  };
  let active = null, currentKey = 0;
  function updateButton(item) {
    const date = parse(item.input.value);
    item.text.textContent = date ? pretty.format(date) : 'Choose date';
    item.trigger.setAttribute('aria-label', item.label + ': ' + item.text.textContent);
  }
  function choose(value) {
    if (!active) return;
    if (!value && !active.optional) return;
    if (value && (!parse(value) || value < active.min || value > active.max)) return;
    active.input.value = value;
    updateButton(active);
    active.input.dispatchEvent(new Event('change', {bubbles:true}));
    dialog.close();
  }
  function render() {
    const minKey = monthKey(parse(active.min)), maxKey = monthKey(parse(active.max));
    currentKey = Math.max(minKey, Math.min(maxKey,currentKey));
    const first = fromKey(currentKey);
    $('[data-month-label]').textContent = fullMonth.format(first);
    $('[data-prev]').disabled = currentKey <= minKey;
    $('[data-next]').disabled = currentKey >= maxKey;
    yearSelect.replaceChildren();
    for (let y = parse(active.min).getFullYear(); y <= parse(active.max).getFullYear(); y++) {
      const option = make('option','',String(y)); option.value = y; yearSelect.append(option);
    }
    yearSelect.value = first.getFullYear();
    monthSelect.replaceChildren();
    months.forEach((label,m) => {
      const option = make('option','',label); option.value = m;
      const key = first.getFullYear()*12 + m;
      option.disabled = key < minKey || key > maxKey;
      monthSelect.append(option);
    });
    monthSelect.value = first.getMonth();
    const grid = $('[data-grid]');
    grid.replaceChildren();
    ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'].forEach(label => grid.append(make('div','roy-week-label',label)));
    const offset = (first.getDay()+6)%7;
    for (let i=0;i<offset;i++) grid.append(make('div','roy-cal-blank',''));
    const count = new Date(first.getFullYear(),first.getMonth()+1,0).getDate();
    for (let n=1;n<=count;n++) {
      const date = new Date(first.getFullYear(),first.getMonth(),n);
      const value = iso(date), selected = active.input.value === value;
      const button = make('button','roy-day' + (selected?' is-selected':''),String(n));
      button.type = 'button'; button.disabled = value < active.min || value > active.max;
      if (button.disabled) button.classList.add('is-disabled');
      button.setAttribute('aria-label',fullDate.format(date));
      if (selected) button.setAttribute('aria-current','date');
      button.addEventListener('click',() => choose(value));
      grid.append(button);
    }
    const today = active.serverToday;
    $('[data-clear]').hidden = !active.optional;
    $('[data-today]').disabled = today < active.min || today > active.max;
  }
  $('[data-prev]').addEventListener('click',()=>{currentKey--;render();});
  $('[data-next]').addEventListener('click',()=>{currentKey++;render();});
  monthSelect.addEventListener('change',()=>{currentKey=Number(yearSelect.value)*12+Number(monthSelect.value);render();});
  yearSelect.addEventListener('change',()=>{currentKey=Number(yearSelect.value)*12+Number(monthSelect.value);render();});
  $('[data-cancel]').addEventListener('click',()=>dialog.close());
  $('[data-clear]').addEventListener('click',()=>choose(''));
  $('[data-today]').addEventListener('click',()=>choose(active.serverToday));
  dialog.addEventListener('close',()=>{if(active) active.trigger.focus(); active=null;});
  // Click on the backdrop closes the modal, without changing the date value.
  dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
  const labels = {effective_from:'Starting date',first_date:'First date',last_date:'Last date'};
  const items = new Map();
  dateInputs.forEach(input => {
    const min = input.min, max = input.max;
    if (!parse(min) || !parse(max)) return;
    const originalValue = input.value;
    const trigger = make('button','roy-date-trigger');
    trigger.type='button'; trigger.setAttribute('aria-haspopup','dialog'); trigger.setAttribute('aria-controls',dialog.id);
    const text = make('span','', '');
    const symbol = make('span','roy-calendar-symbol',''); symbol.setAttribute('aria-hidden','true');
    trigger.append(text,symbol);
    const item = {input,trigger,text,min,max,baseMin:min,baseMax:max,serverToday:min,optional:!input.required,label:labels[input.name] || 'Date'};
    items.set(input.name,item);
    // Preserve the submitted ISO value and existing field name.
    input.type = 'hidden';
    input.value = originalValue;
    input.after(trigger);
    updateButton(item);
    trigger.addEventListener('click',()=>{
      active=item;
      item.min=item.baseMin; item.max=item.baseMax;
      // Limit the optional last date to the chosen first date and 31-day range.
      const firstInput = exception?.querySelector('[name="first_date"]');
      if (input.name === 'last_date' && parse(firstInput?.value || '')) {
        const firstDate = parse(firstInput.value);
        const lastDate = new Date(firstDate.getFullYear(),firstDate.getMonth(),firstDate.getDate()+30);
        item.min = firstInput.value > item.baseMin ? firstInput.value : item.baseMin;
        const limit = iso(lastDate);
        item.max = limit < item.baseMax ? limit : item.baseMax;
      }
      let initial = input.value || (input.name === 'last_date' ? firstInput?.value : '') || item.min;
      if (!parse(initial)) initial = item.min;
      initial = initial < item.min ? item.min : initial > item.max ? item.max : initial;
      currentKey=monthKey(parse(initial));
      render(); dialog.showModal();
      (dialog.querySelector('.roy-day.is-selected:not(:disabled)') || monthSelect).focus();
    });
  });
  const firstItem = items.get('first_date'), lastItem = items.get('last_date');
  if (firstItem && lastItem) {
    firstItem.input.addEventListener('change', () => {
      const first = parse(firstItem.input.value);
      const last = parse(lastItem.input.value);
      if (!first || !last) return;
      const upper = new Date(first.getFullYear(),first.getMonth(),first.getDate()+30);
      if (last < first || last > upper) {
        lastItem.input.value = '';
        updateButton(lastItem);
      }
    });
  }
})();
