import { Link } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Place } from '@/components/dashboard/place';
import { SendDialog } from '@/components/dashboard/send-dialog';
import { BookingDialog, canFinish, canSend, NoteStatus, statusLabel, whoLabel } from '@/components/dashboard/booking-dialog';
import { NewBookingDialog } from '@/components/dashboard/new-booking-dialog';
import { fmtDay, Pager } from '@/components/dashboard/fields';
import { ChevronLeft, ChevronRight } from '@/components/icons';
import { ReceiptDialog } from '@/components/receipt-dialog';

const TABS = [['upcoming', 'Upcoming'], ['payments', 'Payments to check'], ['unpaid', 'Not paid'], ['pending', 'Needs a coach'], ['done', 'Finished'], ['notes', 'Notes to approve'], ['cancelled', 'Cancelled'], ['all', 'All']];

const shortDay = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });

/* Upcoming lessons are shown one week at a time. */
function WeekBar({ week, count }) {
  const arrow = (date, label, Icon) => date
    ? <Link className="d-btn ghost small" href={'/dashboard/bookings?date=' + date} preserveScroll aria-label={label}><Icon /></Link>
    : <button type="button" className="d-btn ghost small" disabled aria-label={label}><Icon /></button>;
  return (
    <div className="cal-bar bk-weekbar">
      {arrow(week.previous, 'Previous week', ChevronLeft)}
      <h2>{week.isNow && 'This week, '}{shortDay(week.from)} – {shortDay(week.to)}<small>{count === 1 ? '1 lesson' : count + ' lessons'}</small></h2>
      {arrow(week.next, 'Next week', ChevronRight)}
    </div>
  );
}

function Row({ b, open, onReceipt, onSend }) {
  return (
    <tr>
      <td className="nowrap"><b>{fmtDay(b.date)}</b><br />{b.start} · {b.length} min{b.isWeekly && <><br /><span className="muted">Every week</span></>}</td>
      <td><b>{b.customer}</b><br />{b.contact}</td>
      <td>{b.lesson}<br /><span className="muted">{b.coachName || 'No coach yet'}</span></td>
      <td className="bk-place"><Place location={b.location} name={b.placeName} /></td>
      <td className="bk-parent-note">{b.notes ? <div title={b.notes}>{b.notes}</div> : <span className="muted">—</span>}</td>
      <td>
        <span className={'badge ' + b.status}>{statusLabel(b.status)}</span>
        {b.status === 'cancelled' && <div className="bk-why">{b.cancelledBy ? <><b>By {whoLabel(b.cancelledBy).toLowerCase()}:</b> {b.cancelReason}</> : 'No reason recorded'}</div>}
        {b.noteStatus === 'waiting' && <div className="bk-why is-note"><NoteStatus status={b.noteStatus} /><br />{b.reportNote}</div>}
      </td>
      <td className="right nowrap bk-actions">
        {b.status === 'unpaid' && b.payment?.status === 'review' && <><button type="button" className="d-btn small" onClick={() => open(b, 'view')}>Check payment</button>{' '}</>}
        {b.status === 'pending' && <><button type="button" className="d-btn small" onClick={() => open(b, 'confirm')}>Choose coach</button>{' '}</>}
        {b.noteStatus === 'waiting' && <><button type="button" className="d-btn small" onClick={() => open(b, 'report')}>Review note</button>{' '}</>}
        {canFinish(b) && <><button type="button" className="d-btn small" onClick={() => open(b, 'report')}>Finish</button>{' '}</>}
        {(b.status === 'pending' || b.status === 'confirmed') && <><button type="button" className="d-btn ghost small danger" onClick={() => open(b, 'cancel')}>Cancel</button>{' '}</>}
        {canSend(b) && <><button type="button" className="d-btn ghost small" onClick={() => onSend(b)}>{b.payment?.status === 'approved' ? 'Receipt' : 'Confirmation'}</button>{' '}</>}
        {b.payment?.status === 'review' && b.payment.receipt && <><button type="button" className="d-btn ghost small" onClick={() => onReceipt(b)}>Receipt</button>{' '}</>}
        <button type="button" className="d-btn ghost small" onClick={() => open(b, 'view')}>Details</button>
      </td>
    </tr>
  );
}

export default function Bookings({ bookings, status, week, notesWaiting, needsCoach, paymentsWaiting, unpaid, openNote, assign, openBooking, coaches, lessonTypes, lengths }) {
  const counts = { payments: paymentsWaiting, unpaid, pending: needsCoach }; // these tabs only show when there is something in them
  const [adding, setAdding] = useState(false);
  const [receipt, setReceipt] = useState(null); // the booking whose receipt is open
  const [sending, setSending] = useState(null); // the booking to make a picture of
  const [dialog, setDialog] = useState(() => {
    if (assign) return { booking: assign, step: 'confirm' };
    if (openBooking) return { booking: openBooking, step: 'view' };
    const booking = bookings.data.find(b => b.id === openNote && b.noteStatus === 'waiting');
    return booking ? { booking, step: 'report' } : null;
  });
  return (
    <>
      <div className="dash-intro">
        <nav className="tabs">{TABS.filter(([k]) => !(k in counts) || counts[k] > 0 || status === k).map(([k, label]) => <Link key={k} href={`/dashboard/bookings?status=${k}`} className={status === k ? 'active' : undefined}>{label}{k === 'notes' && notesWaiting > 0 && ` (${notesWaiting})`}{k in counts && ` (${counts[k]})`}</Link>)}</nav>
        <div className="dash-actions">
          <Link className="d-btn ghost" href="/dashboard/calendar">See calendar</Link>
          <button type="button" className="d-btn" onClick={() => setAdding(true)}>+ New booking</button>
        </div>
      </div>
      <div className="panel">
        {week && <WeekBar week={week} count={bookings.total} />}
        {bookings.data.length ? (
          <table className="d-table">
            <thead><tr><th>When</th><th>Swimmer</th><th>Lesson and coach</th><th>Location</th><th>Parent note</th><th>Status</th><th /></tr></thead>
            <tbody>{bookings.data.map(b => <Row key={b.id} b={b} open={(booking, step) => setDialog({ booking, step })} onReceipt={setReceipt} onSend={setSending} />)}</tbody>
          </table>
        ) : <p className="muted">{status === 'notes' ? 'No coach notes to approve.' : week ? 'No lessons this week.' : 'No bookings here.'}</p>}
        <Pager links={bookings.links} />
      </div>
      {adding && <NewBookingDialog {...{ lessonTypes, lengths, coaches }} onClose={() => setAdding(false)} />}
      {receipt && <ReceiptDialog payment={{ ...receipt.payment, image: receipt.payment.receipt }} isPaid={receipt.payment.status === 'approved'}
        lesson={{ ...receipt, paidBy: receipt.bookedBy || receipt.customer, swimmer: receipt.customer, coach: receipt.coachName }} onClose={() => setReceipt(null)} />}
      {sending && <SendDialog booking={sending} onClose={() => setSending(null)} />}
      {dialog && <BookingDialog {...dialog} coaches={coaches} onClose={() => setDialog(null)} />}
    </>
  );
}

Bookings.layout = page => <DashboardLayout title="Bookings">{page}</DashboardLayout>;
