import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Place } from '@/components/dashboard/place';
import { BookingDialog, canFinish, ConflictBadge, statusLabel } from '@/components/dashboard/booking-dialog';
import { fmtDay } from '@/components/dashboard/fields';

export default function Overview({ coach, upcoming, coaches, stats }) {
  const [open, setOpen] = useState(null);
  const { auth } = usePage().props;
  const isAdmin = auth.user.role === 'admin';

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
      {!coach && !isAdmin && <div className="panel"><p>Your account is not linked to a coach profile yet. Ask an admin to link it.</p></div>}

      <div className="panel">
        <h2>{isAdmin ? 'Upcoming lessons and requests' : 'Your upcoming lessons'}</h2>
        {upcoming.length ? (
          <table className="d-table">
            <thead><tr><th>When</th><th>Lesson</th><th>Location</th>{isAdmin && <th>Coach</th>}<th>Swimmer</th><th>Status</th><th /></tr></thead>
            <tbody>{upcoming.map(b => (
              <tr key={b.id}><td>{fmtDay(b.date)}, {b.start} · {b.length} min</td><td>{b.lesson}</td><td className="bk-place"><Place location={b.location} /></td>{isAdmin && <td>{b.coachName || 'Any coach'}</td>}<td>{b.customer}<br /><span className="muted">{b.contact}</span></td>
                <td><span className={'badge ' + b.status}>{statusLabel(b.status)}</span>{b.conflict && <><br /><ConflictBadge b={b} /></>}</td>
                <td className="right"><button type="button" className={'d-btn small' + (b.status === 'pending' || canFinish(b) ? '' : ' ghost')} onClick={() => setOpen(b)}>{b.status === 'pending' ? 'Review' : canFinish(b) ? 'Finish' : 'Details'}</button></td></tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">Nothing booked yet.</p>}
        <p><Link href="/dashboard/calendar">See calendar →</Link>{isAdmin && <>{' · '}<Link href="/dashboard/bookings">All bookings →</Link></>}</p>
      </div>
      {open && <BookingDialog booking={open} coaches={coaches} onClose={() => setOpen(null)} />}
    </>
  );
}

Overview.layout = page => <DashboardLayout title="Overview">{page}</DashboardLayout>;
