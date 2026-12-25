import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDay, Pager } from '@/components/dashboard/fields';

const TABS = [['upcoming', 'Upcoming'], ['pending', 'To confirm'], ['confirmed', 'Confirmed'], ['cancelled', 'Cancelled'], ['all', 'All']];

function Row({ b, coaches }) {
  const [coach, setCoach] = useState(b.coach || '');
  const [error, setError] = useState(null);
  const set = status => router.put(`/dashboard/bookings/${b.id}`, { status, coach: coach || null }, {
    preserveScroll: true, onError: e => setError(e.coach || e.status), onSuccess: () => setError(null),
  });
  const remove = () => { if (confirm(`Delete booking ${b.ref}?`)) router.delete(`/dashboard/bookings/${b.id}`, { preserveScroll: true }); };
  return (
    <tr>
      <td><b>{b.ref}</b><br /><span className={'badge ' + b.status}>{b.status}</span></td>
      <td>{fmtDay(b.date)}<br />{b.start} · {b.length} min</td>
      <td>{b.lesson}</td>
      <td>
        <select value={coach} onChange={e => setCoach(e.target.value)} aria-label="Coach">
          <option value="">Any available coach</option>
          {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
        </select>
        {error && <small className="df-error">{error}</small>}
      </td>
      <td><b>{b.customer}</b><br />{b.contact}{b.age && <><br />Age: {b.age}</>}{b.notes && <><br /><span className="muted">{b.notes}</span></>}</td>
      <td className="right nowrap">
        {b.status !== 'confirmed' && <button type="button" className="d-btn small" onClick={() => set('confirmed')}>Confirm</button>}{' '}
        {b.status !== 'cancelled' && <button type="button" className="d-btn ghost small" onClick={() => set('cancelled')}>Cancel</button>}{' '}
        {b.status === 'confirmed' && coach !== (b.coach || '') && <button type="button" className="d-btn ghost small" onClick={() => set('confirmed')}>Save coach</button>}{' '}
        <button type="button" className="d-btn ghost small danger" onClick={remove}>Delete</button>
      </td>
    </tr>
  );
}

export default function Bookings({ bookings, status, coaches }) {
  return (
    <>
      <p className="muted">Requests arrive here and on Telegram. Confirm a request after agreeing it with the swimmer: the coach's time is then blocked on the booking page.</p>
      <nav className="tabs">{TABS.map(([k, label]) => <Link key={k} href={`/dashboard/bookings?status=${k}`} className={status === k ? 'active' : undefined}>{label}</Link>)}</nav>
      <div className="panel">
        {bookings.data.length ? (
          <table className="d-table">
            <thead><tr><th>Ref</th><th>When</th><th>Lesson</th><th>Coach</th><th>Swimmer contact</th><th /></tr></thead>
            <tbody>{bookings.data.map(b => <Row key={b.id + b.status + (b.coach || '')} b={b} coaches={coaches} />)}</tbody>
          </table>
        ) : <p className="muted">No bookings here.</p>}
        <Pager links={bookings.links} />
      </div>
    </>
  );
}

Bookings.layout = page => <DashboardLayout title="Bookings">{page}</DashboardLayout>;
