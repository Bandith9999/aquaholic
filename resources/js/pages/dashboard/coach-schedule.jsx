import { router, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Field, fmtDay } from '@/components/dashboard/fields';

const DAY_NAMES = { mon: 'Monday', tue: 'Tuesday', wed: 'Wednesday', thu: 'Thursday', fri: 'Friday', sat: 'Saturday', sun: 'Sunday' };

export default function CoachSchedule({ coach, weekdays, hours, timeOff }) {
  const form = useForm({ hours });
  const rows = form.data.hours;
  const setRows = v => form.setData('hours', v);
  const update = (idx, key, value) => setRows(rows.map((r, i) => (i === idx ? { ...r, [key]: value } : r)));
  const save = e => { e.preventDefault(); form.put(`/dashboard/coaches/${coach.slug}/schedule`, { preserveScroll: true }); };

  const off = useForm({ date: '', start: '', end: '', reason: '' });
  const addOff = e => {
    e.preventDefault();
    off.post(`/dashboard/coaches/${coach.slug}/time-off`, { preserveScroll: true, onSuccess: () => off.reset() });
  };
  const removeOff = id => router.delete(`/dashboard/coaches/${coach.slug}/time-off/${id}`, { preserveScroll: true });

  return (
    <>
      <form className="panel" onSubmit={save}>
        <h2>Usual weekly hours</h2>
        <p className="muted">Swimmers can book lessons inside these hours on the Book a lesson page. Confirmed bookings and time off are taken out automatically.</p>
        <div className="week-grid">
          {weekdays.map(day => {
            const mine = rows.map((r, i) => [r, i]).filter(([r]) => r.weekday === day);
            return (
              <div className="week-day" key={day}>
                <b>{DAY_NAMES[day]}</b>
                {mine.length === 0 && <span className="muted">Not available</span>}
                {mine.map(([r, i]) => (
                  <div className="time-row" key={i}>
                    <input type="time" step="1800" value={r.start} onChange={e => update(i, 'start', e.target.value)} required aria-label={DAY_NAMES[day] + ' from'} />
                    <span>to</span>
                    <input type="time" step="1800" value={r.end} onChange={e => update(i, 'end', e.target.value)} required aria-label={DAY_NAMES[day] + ' until'} />
                    <button type="button" className="d-btn ghost small danger" onClick={() => setRows(rows.filter((_, j) => j !== i))}>Remove</button>
                  </div>
                ))}
                <button type="button" className="d-btn ghost small" onClick={() => setRows([...rows, { weekday: day, start: '08:00', end: '12:00' }])}>+ Add hours</button>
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

      <div className="panel">
        <h2>Time off</h2>
        <p className="muted">Days or hours when you can't teach. Leave the times empty for the whole day.</p>
        <form className="df-grid four" onSubmit={addOff}>
          <Field label="Date" error={off.errors.date}><input type="date" value={off.data.date} onChange={e => off.setData('date', e.target.value)} required /></Field>
          <Field label="From (optional)" error={off.errors.start}><input type="time" value={off.data.start} onChange={e => off.setData('start', e.target.value)} /></Field>
          <Field label="Until (optional)" error={off.errors.end}><input type="time" value={off.data.end} onChange={e => off.setData('end', e.target.value)} /></Field>
          <Field label="Note (optional)" error={off.errors.reason}><input value={off.data.reason} onChange={e => off.setData('reason', e.target.value)} placeholder="e.g. Holiday" /></Field>
          <div><button className="d-btn" type="submit" disabled={off.processing}>Add time off</button></div>
        </form>
        {timeOff.length ? (
          <table className="d-table">
            <thead><tr><th>Date</th><th>Time</th><th>Note</th><th /></tr></thead>
            <tbody>{timeOff.map(o => (
              <tr key={o.id}><td>{fmtDay(o.date)}</td><td>{o.start ? `${o.start} – ${o.end}` : 'Whole day'}</td><td>{o.reason}</td>
                <td className="right"><button type="button" className="d-btn ghost small danger" onClick={() => removeOff(o.id)}>Remove</button></td></tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">No time off planned.</p>}
      </div>
    </>
  );
}

CoachSchedule.layout = page => <DashboardLayout title={'Schedule: ' + (page.props?.coach?.name ?? '')}>{page}</DashboardLayout>;
