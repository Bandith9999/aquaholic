/* One booking in a pop-up. Admins change the coach, move, cancel, reopen and delete; coaches move or cancel their own.
   Both can mark a lesson as done after it ends, with an optional report. The parent sees the note once an admin approves it. */
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { SendDialog } from '@/components/dashboard/send-dialog';
import { SwimmerHistory } from '@/components/dashboard/swimmer-history';
import { Field, fmtDay, PhotoGrid } from '@/components/dashboard/fields';
import { StepChoice } from '@/components/dashboard/step-choice';
import { Place } from '@/components/dashboard/place';
import { endTime, money } from '@/lib/lessons';

const WHO = [['swimmer', 'Swimmer'], ['coach', 'Coach'], ['club', 'Club']];
const REASONS = {
  swimmer: ['Changed their mind', 'Sick', 'Wants another time', 'No reply'],
  coach: ['Sick', 'Not available', 'Emergency'],
  club: ['Pool closed', 'Bad weather', 'No coach available', 'Duplicate booking'],
};
/* ready sentences for the note: tap to add, tap again to take out */
const NOTES = ['Good lesson today.', 'Practised floating and breathing.', 'Practised kicking and arm strokes.', 'More confident in the water.', 'Needs more practice with breathing.', 'A little tired today, so we kept it easy.', 'Ready for the next step.'];
const TITLES = { view: 'Booking', confirm: 'Choose a coach', cancel: 'Cancel booking', location: 'Lesson location', price: 'Change price', schedule: 'Reschedule', report: 'Lesson report', history: 'History', reject: 'Send receipt back' };
const PAYMENT = { review: 'Receipt to check', approved: 'Paid', rejected: 'Receipt sent back' };
const REJECT = ['We did not receive this money.', 'The amount is not right.', 'The picture is not clear.', 'This receipt was already used.'];
/* only admins get b.payment */
function Payment({ b }) {
  const p = b.payment;
  return (
    <div><dt>Payment</dt><dd>{p && money(p.amount) + ' · '}{PAYMENT[p?.status] || 'Not paid'}
      {p?.checkedBy && <span className="bd-pay-note">Checked by {p.checkedBy}</span>}
      {p?.receipt && <a className="bd-receipt" href={p.receipt} target="_blank" rel="noopener"><img src={p.receipt} alt="Receipt" /></a>}
    </dd></div>
  );
}

export const whoLabel = who => WHO.find(([k]) => k === who)?.[1];
/* staff see an unpaid lesson only while its receipt waits for them; lessons are confirmed when they are booked; pending is left only for one that no coach could take */
export const statusLabel = status => ({ unpaid: 'Payment to check', pending: 'Needs a coach', done: 'Finished' }[status] || status);
/* where a coach's note is on its way to the parent; nothing when there is no note or no parent account */
export const NoteStatus = ({ status }) => status && <span className={'badge note-status ' + (status === 'approved' ? 'confirmed' : 'pending')}>{status === 'approved' ? 'Parent can see it' : 'Waiting for admin approval'}</span>;
/* why a lesson needs a coach: the one it was for has another lesson then */
function ConflictNotice({ b, isAdmin }) {
  const [others, coach] = [b.conflict.with.join(' and '), b.coachName];
  return <p className="bd-conflict"><b>Needs a new coach</b>{isAdmin ? `${coach} already has ${others}. Choose a new coach for this lesson.` : `You already have ${others}. The admin will choose a new coach for this lesson.`}</p>;
}
/* a confirmed lesson that is over, so it can be marked as done */
export const canFinish = b => b.status === 'confirmed' && new Date(b.endsAt) <= new Date();
export { endTime };
const fmtMoment = iso => new Date(iso).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

/* There is something to send to the parent: the lesson is sure, and paid if it had to be. */
export const canSend = b => ['confirmed', 'done'].includes(b.status);

export function BookingDialog({ booking: b, coaches = [], step: firstStep = 'view', onClose }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const ref = useRef(null);
  const [step, setStep] = useState(firstStep);
  const [coach, setCoach] = useState(b.conflict ? '' : b.coach || '');
  const [location, setLocation] = useState(b.location || '');
  const [price, setPrice] = useState(String(b.total ?? ''));
  const [day, setDay] = useState(b.date);
  const [start, setStart] = useState(b.start);
  const [who, setWho] = useState('');
  const [reason, setReason] = useState('');
  const [note, setNote] = useState(b.reportNote || '');
  const [photos, setPhotos] = useState(() => b.reportPhotos.map(image => ({ image })));
  const [swimmerId, setSwimmerId] = useState(b.swimmerId ?? null);
  const [moveTo, setMoveTo] = useState('');
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  const [isSending, setIsSending] = useState(false);
  useEffect(() => { ref.current.showModal(); }, []);

  const options = { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false), onError: setErrors, onSuccess: onClose };
  const save = data => { setErrors({}); router.put(`/dashboard/bookings/${b.id}`, data, options); };
  const toggleNote = text => setNote(n => (n.includes(text) ? n.replace(text, '').replace(/ {2,}/g, ' ').trim() : (n.trim() + ' ' + text).trim()));
  // approve: only counts for admins
  const sendReport = approve => { setErrors({}); router.post(`/dashboard/bookings/${b.id}/report`, { note, photos, approve: approve ? 1 : 0, swimmer: swimmerId ?? '', move_to: moveTo }, { ...options, forceFormData: true }); };
  const submit = e => {
    e.preventDefault();
    if (step === 'confirm') save({ status: 'confirmed', coach: coach || null });
    if (step === 'location') { setErrors({}); router.put(`/dashboard/bookings/${b.id}/location`, { location }, options); }
    if (step === 'price') { setErrors({}); router.put(`/dashboard/bookings/${b.id}/price`, { price }, options); }
    if (step === 'schedule') { setErrors({}); router.put(`/dashboard/bookings/${b.id}/schedule`, { date: day, start }, options); }
    if (step === 'report') sendReport(isApproved);
    if (step === 'reject') { setErrors({}); router.put(`/dashboard/bookings/${b.id}/payment/reject`, { reason }, options); }
    if (step === 'cancel') save({ status: 'cancelled', cancelled_by: who || null, cancel_reason: reason });
  };
  const approve = () => { if (hasReceipt || confirm('Mark this lesson as paid without a receipt?')) { setErrors({}); router.put(`/dashboard/bookings/${b.id}/payment/approve`, {}, options); } };
  const remove = () => { if (confirm(`Delete booking ${b.ref}? This can't be undone.`)) router.delete(`/dashboard/bookings/${b.id}`, options); };
  const stopWeekly = () => { if (confirm(`Stop booking this lesson every week? The lessons after ${fmtDay(b.date)} will be removed.`)) router.delete(`/dashboard/bookings/${b.id}/weekly`, options); };
  const back = () => { setErrors({}); if (firstStep === 'view') setStep('view'); else onClose(); };
  const isConfirmed = b.status === 'confirmed';
  const isCancelled = b.status === 'cancelled';
  const isDone = b.status === 'done';
  const isApproved = b.noteStatus === 'approved';
  const canApprove = isAdmin && b.customerId && note.trim() !== '';
  const reportHint = !b.customerId ? null : !isAdmin ? 'An admin checks the note before the parent sees it.' : isApproved ? 'The parent can see this note.' : 'The parent sees this note after you approve it.';
  const isOpen = isConfirmed || b.status === 'pending';
  const finish = canFinish(b);
  const isUnpaid = b.status === 'unpaid';
  const hasReceipt = isUnpaid && b.payment?.status === 'review';

  return (<>
    <dialog ref={ref} className={'bd' + (step === 'report' || step === 'history' ? ' is-report' : '')} aria-labelledby="bd-title" onClose={onClose} onClick={e => { if (e.target === ref.current) onClose(); }}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="bd-title">{step === 'confirm' && isConfirmed ? 'Change coach' : step === 'confirm' && isCancelled ? 'Reopen booking' : step === 'report' && !isDone ? 'Finish lesson' : TITLES[step]}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>

        <div className="bd-when"><b>{fmtDay(b.date)}</b><span>{b.start} – {endTime(b.start, b.length)}</span><span className={'badge ' + b.status}>{statusLabel(b.status)}</span>
          {(step === 'report' || step === 'history') && <small>{b.customer}{b.age && `, age ${b.age}`} · {b.lesson}</small>}</div>
        {b.conflict && (step === 'view' || step === 'confirm') && <ConflictNotice b={b} isAdmin={isAdmin} />}
        {step === 'history' && <SwimmerHistory bookingId={b.id} />}
        {step !== 'report' && step !== 'history' && <dl className="bd-list">
          <div><dt>Swimmer</dt><dd>{b.customer}{b.age && `, age ${b.age}`}{b.newSwimmer && isAdmin && step === 'view' && <> <Link className="bd-edit" href={`/dashboard/customers/${b.customerId}?add=${b.id}`}>Add to parent account</Link></>}</dd></div>
          {b.bookedBy && <div><dt>Booked by</dt><dd>{b.bookedBy}</dd></div>}
          {b.contact && <div><dt>Contact</dt><dd>{b.contact}</dd></div>}
          <div><dt>Lesson</dt><dd>{b.lesson} · {b.length} min</dd></div>
          {step !== 'confirm' && <div><dt>Coach</dt><dd>{b.coachName || 'No coach yet'}</dd></div>}
          {isAdmin && step !== 'price' && <div><dt>Price</dt><dd>{b.total === null ? <span className="bd-unset">Not set</span> : money(b.total)}
            {step === 'view' && !isCancelled && !isUnpaid && <button type="button" className="bd-edit" onClick={() => setStep('price')}>{b.total === null ? 'Add' : 'Change'}</button>}</dd></div>}
          {isAdmin && (isUnpaid || b.payment) && <Payment b={b} />}
          {step !== 'location' && <div><dt>Location</dt><dd><Place location={b.location} name={b.placeName} empty={<span className="bd-unset">Not set</span>} />
            {step === 'view' && isOpen && <button type="button" className="bd-edit" onClick={() => setStep('location')}>{b.location ? 'Change' : 'Add'}</button>}</dd></div>}
          {b.notes && <div><dt>Notes</dt><dd className="bd-notes">{b.notes}</dd></div>}
          {b.status === 'cancelled' && <div><dt>Cancelled by</dt><dd>{whoLabel(b.cancelledBy) || 'Not recorded'}</dd></div>}
          {b.cancelReason && <div><dt>Reason</dt><dd>{b.cancelReason}</dd></div>}
          {b.reportNote && <div><dt>Report</dt><dd className="bd-notes">{b.reportNote}{b.noteStatus && <><br /><NoteStatus status={b.noteStatus} /></>}</dd></div>}
          {b.reportPhotos.length > 0 && <div><dt>Photos</dt><dd className="bd-photos">{b.reportPhotos.map((src, i) => (
            <a key={src} href={src} target="_blank" rel="noopener"><img src={src} alt={'Report photo ' + (i + 1)} /></a>))}</dd></div>}
          {b.handledBy && <div><dt>Updated by</dt><dd>{b.handledBy}, {fmtMoment(b.handledAt)}</dd></div>}
          <div><dt>Ref</dt><dd>{b.ref}{isAdmin && step === 'view' && canSend(b) && <> <button type="button" className="bd-edit" onClick={() => setIsSending(true)}>Confirmation / receipt</button></>}</dd></div>
        </dl>}

        {step === 'view' && b.isWeekly && isOpen && <div className="nb-weekly">
          <label className="df-check"><input type="checkbox" checked disabled={busy} onChange={stopWeekly} /> Every week</label>
          <small className="df-hint">Untick to stop after this lesson.</small>
        </div>}

        {step === 'confirm' && (
          <Field label="Coach" error={errors.coach}>
            <select value={coach} onChange={e => setCoach(e.target.value)} autoFocus>
              <option value="">Choose a coach</option>
              {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}{b.conflict && (b.conflict.free.includes(c.slug) ? ' (Available)' : ' (Busy)')}</option>)}
            </select>
          </Field>
        )}

        {step === 'schedule' && (
          <>
            <div className="bd-two">
              <Field label="New date" error={errors.date}><input type="date" value={day} onChange={e => setDay(e.target.value)} required autoFocus /></Field>
              <Field label="New start time" error={errors.start}><input type="time" value={start} onChange={e => setStart(e.target.value)} required /></Field>
            </div>
            <p className="bd-tip">{isAdmin ? b.coachName ? `${b.coachName} will be told about the new time.` : 'No coach is chosen yet.' : 'The admin will be told about the new time.'}</p>
          </>
        )}

        {step === 'location' && (
          <Field label="Location (optional)" error={errors.location}>
            <input value={location} onChange={e => setLocation(e.target.value)} maxLength={1000} placeholder="Pool name or Google Maps link" autoFocus />
          </Field>
        )}

        {step === 'price' && (
          <Field label={b.isWeekly ? 'Price of each weekly lesson ($)' : 'Price of this lesson ($)'} error={errors.price} hint={b.isWeekly ? 'All the weekly lessons get this price. Finished ones keep theirs.' : 'The club income uses this price.'}>
            <input type="number" min="0" max="10000" step="0.01" value={price} onChange={e => setPrice(e.target.value)} required autoFocus />
          </Field>
        )}

        {step === 'report' && (
          <>
            {(b.customerId || b.swimmerId) && <StepChoice swimmers={b.swimmers} isLinked={!!b.swimmerId} customerId={b.customerId} swimmerId={swimmerId} onSwimmer={id => { setSwimmerId(id); setMoveTo(''); }} moveTo={moveTo} onMove={setMoveTo} />}
            {(errors.swimmer || errors.move_to) && <small className="df-error">{errors.swimmer || errors.move_to}</small>}
            <Field label="Coach's note (optional)" error={errors.note} hint={reportHint}>
              <textarea rows="3" value={note} onChange={e => setNote(e.target.value)} maxLength={3000} placeholder="Tap a sentence below or write your own" />
            </Field>
            <div className="bd-pills bd-reasons" role="group" aria-label="Ready sentences">{NOTES.map(text => <button key={text} type="button" aria-pressed={note.includes(text)} onClick={() => toggleNote(text)}>{text}</button>)}</div>
            <PhotoGrid label="Photos (optional)" photos={photos} onChange={setPhotos} mainLabel="" hint="Up to 6 photos, 8 MB each. Only staff see them."
              error={Object.entries(errors).find(([k]) => k.startsWith('photos'))?.[1]} />
          </>
        )}

        {step === 'reject' && (
          <>
            <Field label="Reason (the parent sees this)" error={errors.reason}>
              <input value={reason} onChange={e => setReason(e.target.value)} maxLength={300} placeholder="Write a reason or pick one below" autoFocus />
            </Field>
            <div className="bd-pills bd-reasons">{REJECT.map(r => <button key={r} type="button" aria-pressed={reason === r} onClick={() => setReason(r)}>{r}</button>)}</div>
          </>
        )}

        {step === 'cancel' && (
          <>
            <fieldset className="bd-choice">
              <legend className="df-label">Who cancelled?</legend>
              <div className="bd-pills">
                {WHO.map(([key, label]) => (
                  <label key={key}><input type="radio" name="who" value={key} checked={who === key} onChange={() => setWho(key)} /><span>{label}</span></label>
                ))}
              </div>
              {errors.cancelled_by && <small className="df-error">{errors.cancelled_by}</small>}
            </fieldset>
            <Field label="Reason" error={errors.cancel_reason}>
              <input value={reason} onChange={e => setReason(e.target.value)} maxLength={300} placeholder="Write a reason or pick one below" />
            </Field>
            {who && <div className="bd-pills bd-reasons">{REASONS[who].map(r => <button key={r} type="button" aria-pressed={reason === r} onClick={() => setReason(r)}>{r}</button>)}</div>}
          </>
        )}

        {step === 'view' && errors.coach && <small className="df-error">{errors.coach}</small>}
        {errors.status && <small className="df-error">{errors.status}</small>}
        {(isAdmin || b.status !== 'cancelled') && (
          <footer className="bd-foot">
            {step === 'view' && b.status === 'cancelled' && <>
              <button type="button" className="d-btn ghost danger" disabled={busy} onClick={remove}>Delete</button>
              <button type="button" className="d-btn" onClick={() => setStep('confirm')}>Reopen</button>
            </>}
            {step === 'view' && isUnpaid && <>
              <button type="button" className="d-btn ghost danger" onClick={() => setStep('cancel')}>Cancel booking</button>
              {hasReceipt && <button type="button" className="d-btn ghost" onClick={() => setStep('reject')}>Send back</button>}
              <button type="button" className={'d-btn' + (hasReceipt ? '' : ' ghost')} disabled={busy} onClick={approve}>{hasReceipt ? 'Approve payment' : 'Mark as paid'}</button>
            </>}
            {step === 'view' && isDone && <>
              {isAdmin && <button type="button" className="d-btn ghost" disabled={busy || !b.coach} onClick={() => save({ status: 'confirmed', coach: b.coach })}>Not finished</button>}
              <button type="button" className="d-btn" onClick={() => setStep('report')}>{isAdmin && b.noteStatus === 'waiting' ? 'Review note' : b.reportNote || b.reportPhotos.length ? 'Edit report' : 'Add report'}</button>
            </>}
            {step === 'view' && isOpen && <>
              {b.lessonsBefore > 0 && <button type="button" className="d-btn ghost" onClick={() => setStep('history')}>History ({b.lessonsBefore})</button>}
              <button type="button" className="d-btn ghost danger" onClick={() => setStep('cancel')}>Cancel booking</button>
              <button type="button" className="d-btn ghost" onClick={() => setStep('schedule')}>Reschedule</button>
              {isAdmin && <button type="button" className={'d-btn' + (isConfirmed ? ' ghost' : '')} onClick={() => setStep('confirm')}>{isConfirmed ? 'Change coach' : 'Choose a coach'}</button>}
              {finish && <button type="button" className="d-btn" onClick={() => setStep('report')}>Finish</button>}
            </>}
            {step !== 'view' && <button type="button" className="d-btn ghost" onClick={back}>{step === 'history' && firstStep === 'history' ? 'Close' : 'Back'}</button>}
            {step === 'confirm' && <button type="submit" className="d-btn" disabled={busy || !coach}>{isCancelled ? 'Reopen booking' : 'Save coach'}</button>}
            {step === 'schedule' && <button type="submit" className="d-btn" disabled={busy || (day === b.date && start === b.start)}>Move lesson</button>}
            {step === 'price' && <button type="submit" className="d-btn" disabled={busy || price === '' || Number(price) === b.total}>Save price</button>}
            {step === 'location' && <button type="submit" className="d-btn" disabled={busy}>Save location</button>}
            {step === 'report' && canApprove && isApproved && <button type="button" className="d-btn ghost" disabled={busy} onClick={() => sendReport(false)}>Hide from parent</button>}
            {step === 'report' && <button type="submit" className={'d-btn' + (canApprove && !isApproved ? ' ghost' : '')} disabled={busy}>{busy ? 'Saving…' : !isAdmin && b.customerId && note.trim() && note !== b.reportNote ? 'Send to admin' : isDone ? 'Save report' : 'Finish lesson'}</button>}
            {step === 'report' && canApprove && !isApproved && <button type="button" className="d-btn" disabled={busy} onClick={() => sendReport(true)}>Approve for parent</button>}
            {step === 'reject' && <button type="submit" className="d-btn" disabled={busy || !reason.trim()}>Send back</button>}
            {step === 'cancel' && <button type="submit" className="d-btn ghost danger" disabled={busy}>Cancel booking</button>}
          </footer>
        )}
      </form>
    </dialog>
    {isSending && <SendDialog booking={b} onClose={() => setIsSending(false)} />}
  </>);
}
