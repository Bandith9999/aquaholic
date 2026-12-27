import { router, useForm, usePage } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CalendarView } from '@/components/dashboard/calendar-view';
import { Field, fmtDay } from '@/components/dashboard/fields';
import { TimeSelect, WeeklyHours } from '@/components/dashboard/weekly-hours';

export default function CoachSchedule({ coach, weekdays, calendar, timeOff }) {
  const off = useForm({ date: '', start: '', end: '', reason: '' });
  const addOff = e => {
    e.preventDefault();
    off.post(`/dashboard/coaches/${coach.slug}/time-off`, { preserveScroll: true, onSuccess: () => off.reset() });
  };
  const removeOff = id => router.delete(`/dashboard/coaches/${coach.slug}/time-off/${id}`, { preserveScroll: true });

  return (
    <>
      <CalendarView {...calendar} path={`/dashboard/coaches/${coach.slug}/schedule`} ownCoach />
      <WeeklyHours coach={coach} weekdays={weekdays} hours={calendar.hours} />

      <div className="panel">
        <h2>Time off</h2>
        <form className="df-grid four" onSubmit={addOff}>
          <Field label="Date" error={off.errors.date}><input type="date" value={off.data.date} onChange={e => off.setData('date', e.target.value)} required /></Field>
          <Field label="From" error={off.errors.start}><TimeSelect empty="Whole day" value={off.data.start} onChange={v => off.setData(d => ({ ...d, start: v, end: v && d.end > v ? d.end : '' }))} /></Field>
          <Field label="Until" error={off.errors.end}><TimeSelect empty={off.data.start ? 'Choose…' : 'Whole day'} value={off.data.end} after={off.data.start} onChange={v => off.setData('end', v)} disabled={!off.data.start} required={!!off.data.start} /></Field>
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

function ScheduleLayout({ children }) {
  const { auth, coach } = usePage().props;
  return <DashboardLayout title={auth.user.coach?.slug === coach.slug ? 'My schedule' : 'Schedule: ' + coach.name}>{children}</DashboardLayout>;
}

CoachSchedule.layout = page => <ScheduleLayout>{page}</ScheduleLayout>;
