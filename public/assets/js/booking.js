(() => {
  'use strict';
  document.querySelectorAll('form[data-confirm-action]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!window.confirm(form.dataset.confirmAction)) event.preventDefault();
    });
  });
  const history = document.querySelector('[data-booking-history]');
  if (history && (location.protocol==='http:' || location.protocol==='https:')) {
    let submitting=false;
    const serverAt=Number(history.dataset.serverNow), started=performance.now();
    history.querySelectorAll('form').forEach(f=>f.addEventListener('submit',()=>{submitting=true;}));
    const tick=()=>{
      history.querySelectorAll('[data-approval-deadline]').forEach(el=>{
        const seconds=Math.max(0,Number(el.dataset.approvalDeadline)-Math.floor(serverAt+(performance.now()-started)/1000));
        el.textContent=seconds>0?'If eligible · '+Math.floor(seconds/60)+'m '+String(seconds%60).padStart(2,'0')+'s remaining':'Automatic approval due · checking status';
      });
    };
    tick();
    setInterval(tick,1000);
    setInterval(()=>{
      if (!submitting && !document.hidden && !history.querySelector('details[open]')
          && !document.activeElement?.matches('input,select,textarea,button')) location.reload();
    },45000);
  }
  const form = document.querySelector('[data-booking-form]');
  if (!form) return;
  const party = form.elements.party, start = form.elements.start, end = form.elements.end;
  const midnight = form.elements.midnight, hourlyFields = form.querySelector('[data-hourly-fields]');
  const dailyNote = form.querySelector('[data-daily-note]'), message = form.querySelector('[data-booking-message]');
  const estimate = form.querySelector('[data-estimate]'), value = form.querySelector('[data-estimate-value]');
  const readSeconds = time => {
    if (!/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$|^24:00(?::00)?$/.test(time)) return NaN;
    const [h,m,s=0] = time.split(':').map(Number);
    return h*3600+m*60+s;
  };
  let segments;
  try {segments = JSON.parse(form.dataset.segments);} catch (_) {return;}
  const fits = (a,b,n) => {
    if (!(a < b && n > 0)) return false;
    let cursor = a;
    for (const period of segments) {
      const first=readSeconds(period.start_time), last=readSeconds(period.end_time);
      if (last<=cursor) continue;
      if (first>cursor || period.remaining<n) return false;
      cursor=last;
      if (cursor>=b) return true;
    }
    return false;
  };
  const update = () => {
    const type = form.querySelector('input[name="type"]:checked')?.value;
    const daily = type==='daily';
    hourlyFields.hidden=daily;
    dailyNote.hidden=!daily;
    start.disabled=daily;
    end.disabled=daily || midnight.checked;
    const midnightDisplay=form.querySelector('[data-midnight-display]');
    end.hidden=midnight.checked;
    if (midnightDisplay) midnightDisplay.hidden=!midnight.checked;
    midnight.disabled=daily;
    const a=readSeconds(daily?form.dataset.dailyStart:start.value);
    const b=readSeconds(daily?form.dataset.dailyEnd:(midnight.checked?'24:00':end.value));
    const n=Number(party.value);
    const rate=daily?form.dataset.daily:form.dataset.hourly;
    const valid=Number.isInteger(n) && n>=1 && n<=Number(form.dataset.capacity) && Number.isFinite(a) && Number.isFinite(b) && a<b && rate!=='';
    const available=valid && fits(a,b,n);
    message.textContent=valid?(available?'This period currently has enough places.':'Choose times within the listed available periods, with enough places for your group.'):'Choose a valid time range and group size.';
    message.classList.toggle('booking-message-ok',available);
    message.classList.toggle('booking-message-warn',!available);
    estimate.hidden=!valid;
    if(valid){
      const cents=Math.round(Number(rate)*100);
      const factor=cents*(daily?60:(b-a)/60);
      // Preview only; server calculates exact amount and validates DECIMAL bounds.
      const total=Math.floor((factor*n+30)/60);
      value.textContent=Number.isSafeInteger(total)&&total<=9999999999?(total/100).toFixed(2):'Too large';
    }
  };
  form.addEventListener('input',update);
  form.addEventListener('change',update);
  update();
})();
