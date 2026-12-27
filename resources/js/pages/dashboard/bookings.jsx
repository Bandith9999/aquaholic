import { Link } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Place } from '@/components/dashboard/place';
import { BookingDialog, canFinish, ConflictBadge, NoteStatus, statusLabel, whoLabel } from '@/components/dashboard/booking-dialog';
import { NewBookingDialog } from '@/components/dashboard/new-booking-dialog';
import { fmtDay, Pager } from '@/components/dashboard/fields';

const TABS = [['upcoming', 'Upcoming'], ['pending', 'To confirm'], ['confirmed', 'Confirmed'], ['done', 'Done'], ['notes', 'Notes to approve'], ['cancelled', 'Cancelled'], ['all', 'All']];

function Row({ b, open }) {
  return (
    <tr>
      <td className="nowrap"><b>{fmtDay(b.date)}</b><br />{b.start} · {b.length} min</td>
      <td><b>{b.customer}</b><br />{b.contact}</td>
      <td>{b.lesson}<br /><span className="muted">{b.coachName || 'Any available coach'}</span></td>
      <td className="bk-place"><Place location={b.location} name={b.placeName} /></td>
      <td className="bk-parent-note">{b.notes ? <div title={b.notes}>{b.notes}</div> : <span className="muted">—</span>}</td>
      <td>
        <span className={'badge ' + b.status}>{statusLabel(b.status)}</span>
        {b.conflict && <div className="bk-why"><ConflictBadge b={b} /></div>}
        {b.status === 'cancelled' && <div className="bk-why">{b.cancelledBy ? <><b>By {whoLabel(b.cancelledBy).toLowerCase()}:</b> {b.cancelReason}</> : 'No reason recorded'}</div>}
        {b.noteStatus === 'waiting' && <div className="bk-why is-note"><NoteStatus status={b.noteStatus} /><br />{b.reportNote}</div>}
      </td>
      <td className="right nowrap bk-actions">
        {b.status === 'pending' && <><button type="button" className="d-btn small" onClick={() => open(b, 'confirm')}>{b.conflict?.isTaken ? 'Choose coach' : 'Confirm'}</button>{' '}</>}
        {b.noteStatus === 'waiting' && <><button type="button" className="d-btn small" onClick={() => open(b, 'report')}>Review note</button>{' '}</>}
        {canFinish(b) && <><button type="button" className="d-btn small" onClick={() => open(b, 'report')}>Mark as done</button>{' '}</>}
        {(b.status === 'pending' || b.status === 'confirmed') && <><button type="button" className="d-btn ghost small danger" onClick={() => open(b, 'cancel')}>Cancel</button>{' '}</>}
        <button type="button" className="d-btn ghost small" onClick={() => open(b, 'view')}>Details</button>
      </td>
    </tr>
  );
}

export default function Bookings({ bookings, status, notesWaiting, openNote, assign, coaches, lessonTypes, lengths }) {
  const [adding, setAdding] = useState(false);
  const [dialog, setDialog] = useState(() => {
    if (assign) return { booking: assign, step: 'confirm' };
    const booking = bookings.data.find(b => b.id === openNote && b.noteStatus === 'waiting');
    return booking ? { booking, step: 'report' } : null;
  });
  return (
    <>
      <div className="dash-intro">
        <nav className="tabs">{TABS.map(([k, label]) => <Link key={k} href={`/dashboard/bookings?status=${k}`} className={status === k ? 'active' : undefined}>{label}{k === 'notes' && notesWaiting > 0 && ` (${notesWaiting})`}</Link>)}</nav>
        <div className="dash-actions">
          <Link className="d-btn ghost" href="/dashboard/calendar">See calendar</Link>
          <button type="button" className="d-btn" onClick={() => setAdding(true)}>+ New booking</button>
        </div>
      </div>
      <div className="panel">
        {bookings.data.length ? (
          <table className="d-table">
            <thead><tr><th>When</th><th>Swimmer</th><th>Lesson and coach</th><th>Location</th><th>Parent note</th><th>Status</th><th /></tr></thead>
            <tbody>{bookings.data.map(b => <Row key={b.id} b={b} open={(booking, step) => setDialog({ booking, step })} />)}</tbody>
          </table>
        ) : <p className="muted">{status === 'notes' ? 'No coach notes to approve.' : 'No bookings here.'}</p>}
        <Pager links={bookings.links} />
      </div>
      {adding && <NewBookingDialog {...{ lessonTypes, lengths, coaches }} onClose={() => setAdding(false)} />}
      {dialog && <BookingDialog {...dialog} coaches={coaches} onClose={() => setDialog(null)} />}
    </>
  );
}

Bookings.layout = page => <DashboardLayout title="Bookings">{page}</DashboardLayout>;
