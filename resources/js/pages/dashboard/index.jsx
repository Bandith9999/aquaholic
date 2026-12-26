import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Place } from '@/components/dashboard/place';
import { BookingDialog, canFinish, ConflictBadge, statusLabel } from '@/components/dashboard/booking-dialog';
import { fmtDay } from '@/components/dashboard/fields';

/* A coach's number cards: [list, label, title of the list, text when it is empty] */
const COACH_CARDS = [
  ['requests', 'Requests to confirm', 'Requests to confirm', 'No requests to confirm.'],
  ['today', 'Lessons today', 'Lessons today', 'No lessons today.'],
  ['week', 'Lessons this week', 'Lessons this week', 'No lessons this week.'],
  ['finish', 'Lessons to mark as done', 'Lessons to mark as done', 'Every lesson is marked as done.'],
  ['month', 'Lessons done this month', 'Lessons done this month', 'No lessons done this month yet.'],
];

export default function Overview({ coach, lessons, coaches, stats, coachStats, show }) {
  const [open, setOpen] = useState(null);
  const [busy, setBusy] = useState(false);
  const { auth, errors } = usePage().props;
  const isAdmin = auth.user.role === 'admin';
  const card = COACH_CARDS.find(([list]) => list === show);
  // coaches confirm their own requests straight from the list
  const confirmLesson = b => router.put(`/dashboard/bookings/${b.id}`, { status: 'confirmed' }, { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) });

  return (
    <>
      {stats && (
        <div className="stat-grid">
          <Link className="stat-card" href="/dashboard/bookings?status=pending"><b>{stats.pendingBookings}</b><span>Booking requests to confirm</span></Link>
          <Link className="stat-card" href="/dashboard/bookings?status=notes"><b>{stats.notesWaiting}</b><span>Coach notes to approve</span></Link>
          <Link className="stat-card" href="/dashboard/enquiries"><b>{stats.newEnquiries}</b><span>New enquiries</span></Link>
          <Link className="stat-card" href="/dashboard/coaches"><b>{stats.coaches}</b><span>Coaches</span></Link>
          <Link className="stat-card" href="/dashboard/news"><b>{stats.news}</b><span>News posts</span></Link>
        </div>
      )}

      {coachStats && (
        <nav className="stat-grid" aria-label="My lessons">
          {COACH_CARDS.map(([list, label]) => (
            <Link key={list} href={show === list ? '/dashboard' : '/dashboard?show=' + list} preserveScroll aria-current={show === list ? 'true' : undefined}
              className={'stat-card' + (show === list ? ' active' : '') + (coachStats[list] > 0 && (list === 'requests' || list === 'finish') ? ' is-todo' : '')}><b>{coachStats[list]}</b><span>{label}</span></Link>
          ))}
        </nav>
      )}

      {!coach && !isAdmin && <div className="panel"><p>Your account is not linked to a coach profile yet. Ask an admin to link it.</p></div>}

      <div className="panel">
        <h2>{card ? card[2] : isAdmin ? 'Upcoming lessons and requests' : 'Your upcoming lessons'}</h2>
        {!open && errors.coach && <p className="df-error">{errors.coach}</p>}
        {lessons.length ? (
          <table className="d-table ov-table">
            <thead><tr><th>When</th><th>Lesson</th><th>Location</th>{isAdmin && <th>Coach</th>}<th>Swimmer</th><th>Status</th><th /></tr></thead>
            <tbody>{lessons.map(b => (
              <tr key={b.id}><td>{fmtDay(b.date)}, {b.start} · {b.length} min</td><td>{b.lesson}</td><td className={'bk-place' + (b.location ? '' : ' is-empty')}><Place location={b.location} /></td>{isAdmin && <td>{b.coachName || 'Any coach'}</td>}<td>{b.customer}<br /><span className="muted">{b.contact}</span></td>
                <td><span className={'badge ' + b.status}>{statusLabel(b.status)}</span>{b.conflict && <><br /><ConflictBadge b={b} /></>}</td>
                <td className="right nowrap">
                  {!isAdmin && b.status === 'pending' && !b.conflict?.isTaken && <><button type="button" className="d-btn small" disabled={busy} onClick={() => confirmLesson(b)}>Confirm</button>{' '}</>}
                  <button type="button" className={'d-btn small' + ((isAdmin && b.status === 'pending') || canFinish(b) ? '' : ' ghost')} onClick={() => setOpen(b)}>{isAdmin && b.status === 'pending' ? 'Review' : canFinish(b) ? 'Finish' : 'Details'}</button>
                </td></tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">{card ? card[3] : 'Nothing booked yet.'}</p>}
        <p>{card && <><Link href="/dashboard" preserveScroll>All upcoming lessons →</Link>{' · '}</>}<Link href="/dashboard/calendar">See calendar →</Link>{isAdmin && <>{' · '}<Link href="/dashboard/bookings">All bookings →</Link></>}</p>
      </div>
      {coach && (
        <div className="panel">
          <h2>Your coach profile</h2>
          <div className="own-coach">
            <span className="own-avatar">{coach.photo ? <img src={coach.photo} alt="" /> : coach.name[0]}</span>
            <div><b>{coach.name}</b><span>{coach.role}</span></div>
            <div className="own-actions">
              <Link className="d-btn" href={`/dashboard/coaches/${coach.slug}/profile`}>Edit profile</Link>
              <Link className="d-btn ghost" href={`/dashboard/coaches/${coach.slug}/schedule`}>Edit schedule</Link>
              <a className="d-btn ghost" href={`/coaches#coach-${coach.slug}`} target="_blank" rel="noopener">See it on the website ↗</a>
            </div>
          </div>
        </div>
      )}
      {open && <BookingDialog booking={open} coaches={coaches} onClose={() => setOpen(null)} />}
    </>
  );
}

Overview.layout = page => <DashboardLayout title="Overview">{page}</DashboardLayout>;
