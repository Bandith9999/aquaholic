/* A coach's usual weekly hours: switch a day on, then pick from and until in half-hour steps. */
import { useForm } from '@inertiajs/react';

const DAY_NAMES = { mon: 'Monday', tue: 'Tuesday', wed: 'Wednesday', thu: 'Thursday', fri: 'Friday', sat: 'Saturday', sun: 'Sunday' };
const toMinutes = t => Number(t.slice(0, 2)) * 60 + Number(t.slice(3));
const toTime = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
const STEP = 30;
const LAST = toMinutes('23:00');
const TIMES = Array.from({ length: (LAST - 300) / STEP + 1 }, (_, i) => toTime(300 + i * STEP)); // 05:00 to 23:00

export function TimeSelect({ value, onChange, after = '', empty, ...rest }) {
  const times = [...new Set([...TIMES, ...(value ? [value] : [])])].sort().filter(t => t > after || t === value);
  return (
    <select className="time-select" value={value} onChange={e => onChange(e.target.value)} {...rest}>
      {empty && <option value="">{empty}</option>}
      {times.map(t => <option key={t} value={t}>{t}</option>)}
    </select>
  );
}

export function WeeklyHours({ coach, weekdays, hours }) {
  const form = useForm({ hours });
  const rows = form.data.hours;
  const setRows = v => form.setData('hours', v);
  const save = e => { e.preventDefault(); form.put(`/dashboard/coaches/${coach.slug}/schedule`, { preserveScroll: true }); };

  // a new start at or after the end moves the end too
  const setStart = (row, start) => setRows(rows.map(r => (r === row ? { ...r, start, end: r.end > start ? r.end : toTime(Math.min(toMinutes(start) + 60, 1439)) } : r)));
  const setEnd = (row, end) => setRows(rows.map(r => (r === row ? { ...r, end } : r)));
  const add = (weekday, last) => {
    const start = last ? toMinutes(last.end) + 60 : 480;
    setRows([...rows, { weekday, start: toTime(start), end: toTime(Math.min(start + (last ? 120 : 240), LAST)) }]);
  };
  const copyToAll = mine => setRows(weekdays.flatMap(weekday => mine.map(r => ({ ...r, weekday }))));

  return (
    <form className="panel" onSubmit={save}>
      <h2>Weekly hours</h2>
      <p className="muted">Swimmers can book inside these hours.</p>
      <div className="wh">
        {weekdays.map(day => {
          const name = DAY_NAMES[day];
          const mine = rows.filter(r => r.weekday === day).sort((a, b) => a.start.localeCompare(b.start));
          const last = mine[mine.length - 1];
          return (
            <div className={'wh-day' + (last ? ' is-on' : '')} key={day}>
              <label className="wh-switch">
                <input type="checkbox" role="switch" checked={!!last} onChange={e => (e.target.checked ? add(day) : setRows(rows.filter(r => r.weekday !== day)))} />
                <span>{name}</span>
              </label>
              <div className="wh-times">
                {!last && <span className="muted">Not available</span>}
                {mine.map((r, i) => (
                  <span className="wh-block" key={i}>
                    <TimeSelect value={r.start} onChange={v => setStart(r, v)} aria-label={name + ' from'} />
                    <span aria-hidden="true">–</span>
                    <TimeSelect value={r.end} after={r.start} onChange={v => setEnd(r, v)} aria-label={name + ' until'} />
                    {mine.length > 1 && <button type="button" className="wh-remove" onClick={() => setRows(rows.filter(x => x !== r))} aria-label={`Remove ${name} ${r.start} to ${r.end}`}>×</button>}
                  </span>
                ))}
              </div>
              {last && <div className="wh-tools">
                {toMinutes(last.end) + 60 < LAST && <button type="button" onClick={() => add(day, last)}>+ Add hours</button>}
                <button type="button" onClick={() => copyToAll(mine)} aria-label={`Copy ${name} to every day`}>Copy to every day</button>
              </div>}
            </div>
          );
        })}
      </div>
      {Object.values(form.errors).slice(0, 1).map(err => <p key={err} className="df-error">{err}</p>)}
      <div className="form-bar">
        {form.isDirty && <span className="muted">Unsaved changes</span>}
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save weekly hours'}</button>
      </div>
    </form>
  );
}
