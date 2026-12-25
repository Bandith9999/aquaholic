import { Link, usePage } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDay } from '@/components/dashboard/fields';

export default function Overview({ coach, upcoming, stats }) {
  const { auth } = usePage().props;
  const isAdmin = auth.user.role === 'admin';

  return (
    <>
      <p className="dash-lead">Hello {auth.user.name.split(' ')[0]}. {isAdmin ? 'You can manage everything on the website from here.' : 'Here you can keep your coach profile and schedule up to date.'}</p>

      {stats && (
        <div className="stat-grid">
          <Link className="stat-card" href="/dashboard/bookings?status=pending"><b>{stats.pendingBookings}</b><span>Booking requests to confirm</span></Link>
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
            <thead><tr><th>When</th><th>Lesson</th>{isAdmin && <th>Coach</th>}<th>Swimmer contact</th><th>Status</th></tr></thead>
            <tbody>{upcoming.map(b => (
              <tr key={b.id}><td>{fmtDay(b.date)}, {b.start} · {b.length} min</td><td>{b.lesson}</td>{isAdmin && <td>{b.coach}</td>}<td>{b.customer}</td>
                <td><span className={'badge ' + b.status}>{b.status}</span></td></tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">Nothing booked yet.</p>}
        {isAdmin && <p><Link href="/dashboard/bookings">All bookings →</Link></p>}
      </div>
    </>
  );
}

Overview.layout = page => <DashboardLayout title="Overview">{page}</DashboardLayout>;
