/* One booking in a pop-up. Admins assign a coach, confirm, cancel, reopen and delete; coaches confirm or cancel their own.
   Both can mark a lesson as done after it ends, with an optional report. */
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field, fmtDay, PhotoGrid } from '@/components/dashboard/fields';
import { Place } from '@/components/dashboard/place';

const WHO = [['swimmer', 'Swimmer'], ['coach', 'Coach'], ['club', 'Club']];
const REASONS = {
  swimmer: ['Changed their mind', 'Sick', 'Wants another time', 'No reply'],
  coach: ['Sick', 'Not available', 'Emergency'],
  club: ['Pool closed', 'Bad weather', 'No coach available', 'Duplicate booking'],
};
const TITLES = { view: 'Booking', confirm: 'Assign and confirm', cancel: 'Cancel booking', location: 'Lesson location', report: 'Lesson report' };

export const whoLabel = who => WHO.find(([k]) => k === who)?.[1];
export const statusLabel = status => (status === 'pending' ? 'To confirm' : status);
/* a confirmed lesson that is over, so it can be marked as done */
export const canFinish = b => b.status === 'confirmed' && new Date(b.endsAt) <= new Date();
export const endTime = (start, length) => {
  const [h, m] = start.split(':').map(Number);
  const end = h * 60 + m + length;
  return String(Math.floor(end / 60)).padStart(2, '0') + ':' + String(end % 60).padStart(2, '0');
};
const fmtMoment = iso => new Date(iso).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

export function BookingDialog({ booking: b, coaches = [], step: firstStep = 'view', onClose }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const ref = useRef(null);
  const [step, setStep] = useState(firstStep);
  const [coach, setCoach] = useState(b.coach || '');
  const [location, setLocation] = useState(b.location || '');
  const [who, setWho] = useState('');
  const [reason, setReason] = useState('');
  const [note, setNote] = useState(b.reportNote || '');
  const [photos, setPhotos] = useState(() => b.reportPhotos.map(image => ({ image })));
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  useEffect(() => { ref.current.showModal(); }, []);

  const options = { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false), onError: setErrors, onSuccess: onClose };
  const save = data => { setErrors({}); router.put(`/dashboard/bookings/${b.id}`, data, options); };
  const submit = e => {
    e.preventDefault();
    if (step === 'confirm') save({ status: 'confirmed', coach: coach || null });
    if (step === 'location') { setErrors({}); router.put(`/dashboard/bookings/${b.id}/location`, { location }, options); }
    if (step === 'report') { setErrors({}); router.post(`/dashboard/bookings/${b.id}/report`, { note, photos }, { ...options, forceFormData: true }); }
    if (step === 'cancel') save({ status: 'cancelled', cancelled_by: who || null, cancel_reason: reason });
  };
  const remove = () => { if (confirm(`Delete booking ${b.ref}? This can't be undone.`)) router.delete(`/dashboard/bookings/${b.id}`, options); };
  const back = () => { setErrors({}); if (firstStep === 'view') setStep('view'); else onClose(); };
  const isConfirmed = b.status === 'confirmed';
  const isDone = b.status === 'done';
  const isOpen = isConfirmed || b.status === 'pending';
  const finish = canFinish(b);

  return (
    <dialog ref={ref} className="bd" aria-labelledby="bd-title" onClose={onClose} onClick={e => { if (e.target === ref.current) onClose(); }}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="bd-title">{step === 'confirm' && isConfirmed ? 'Change coach' : step === 'report' && !isDone ? 'Mark as done' : TITLES[step]}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>

        <div className="bd-when"><b>{fmtDay(b.date)}</b><span>{b.start} – {endTime(b.start, b.length)}</span><span className={'badge ' + b.status}>{statusLabel(b.status)}</span></div>
        <dl className="bd-list">
          <div><dt>Swimmer</dt><dd>{b.customer}{b.age && `, age ${b.age}`}</dd></div>
          {step !== 'report' && b.bookedBy && <div><dt>Booked by</dt><dd>{b.bookedBy}</dd></div>}
          {step !== 'report' && b.contact && <div><dt>Contact</dt><dd>{b.contact}</dd></div>}
          <div><dt>Lesson</dt><dd>{b.lesson} · {b.length} min</dd></div>
          {step !== 'confirm' && step !== 'report' && <div><dt>Coach</dt><dd>{b.coachName || 'Any available coach'}</dd></div>}
          {step !== 'location' && step !== 'report' && <div><dt>Location</dt><dd><Place location={b.location} empty={<span className="bd-unset">Not set</span>} />
            {step === 'view' && isOpen && <button type="button" className="bd-edit" onClick={() => setStep('location')}>{b.location ? 'Change' : 'Add'}</button>}</dd></div>}
          {step !== 'report' && b.notes && <div><dt>Notes</dt><dd className="bd-notes">{b.notes}</dd></div>}
          {b.status === 'cancelled' && <div><dt>Cancelled by</dt><dd>{whoLabel(b.cancelledBy) || 'Not recorded'}</dd></div>}
          {b.cancelReason && <div><dt>Reason</dt><dd>{b.cancelReason}</dd></div>}
          {step !== 'report' && b.reportNote && <div><dt>Report</dt><dd className="bd-notes">{b.reportNote}</dd></div>}
          {step !== 'report' && b.reportPhotos.length > 0 && <div><dt>Photos</dt><dd className="bd-photos">{b.reportPhotos.map((src, i) => (
            <a key={src} href={src} target="_blank" rel="noopener"><img src={src} alt={'Report photo ' + (i + 1)} /></a>))}</dd></div>}
          {step !== 'report' && b.handledBy && <div><dt>Updated by</dt><dd>{b.handledBy}, {fmtMoment(b.handledAt)}</dd></div>}
          {step !== 'report' && <div><dt>Ref</dt><dd>{b.ref}</dd></div>}
        </dl>

        {step === 'confirm' && (
          <Field label="Coach" error={errors.coach} hint={isConfirmed ? null : 'Assign only: the coach confirms it. Confirm booking: you confirm it for the coach.'}>
            <select value={coach} onChange={e => setCoach(e.target.value)} autoFocus>
              <option value="">Choose a coach</option>
              {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
            </select>
          </Field>
        )}

        {step === 'location' && (
          <Field label="Location (optional)" error={errors.location}>
            <input value={location} onChange={e => setLocation(e.target.value)} maxLength={1000} placeholder="Pool name or Google Maps link" autoFocus />
          </Field>
        )}

        {step === 'report' && (
          <>
            <Field label="Report note (optional)" error={errors.note}>
              <textarea rows="4" value={note} onChange={e => setNote(e.target.value)} maxLength={3000} placeholder="How did the lesson go?" autoFocus />
            </Field>
            <PhotoGrid label="Photos (optional)" photos={photos} onChange={setPhotos} mainLabel="" hint="Up to 6 photos, 8 MB each"
              error={Object.entries(errors).find(([k]) => k.startsWith('photos'))?.[1]} />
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
              <button type="button" className="d-btn" disabled={busy} onClick={() => save({ status: 'pending' })}>Reopen</button>
            </>}
            {step === 'view' && isDone && <>
              {isAdmin && <button type="button" className="d-btn ghost" disabled={busy || !b.coach} onClick={() => save({ status: 'confirmed', coach: b.coach })}>Not done</button>}
              <button type="button" className="d-btn" onClick={() => setStep('report')}>{b.reportNote || b.reportPhotos.length ? 'Edit report' : 'Add report'}</button>
            </>}
            {step === 'view' && isOpen && <>
              <button type="button" className="d-btn ghost danger" onClick={() => setStep('cancel')}>Cancel booking</button>
              {isAdmin && <button type="button" className={'d-btn' + (isConfirmed ? ' ghost' : '')} onClick={() => setStep('confirm')}>{isConfirmed ? 'Change coach' : 'Assign or confirm'}</button>}
              {!isAdmin && !isConfirmed && <button type="button" className="d-btn" disabled={busy} onClick={() => save({ status: 'confirmed' })}>Confirm lesson</button>}
              {finish && <button type="button" className="d-btn" onClick={() => setStep('report')}>Mark as done</button>}
            </>}
            {step !== 'view' && <button type="button" className="d-btn ghost" onClick={back}>Back</button>}
            {step === 'confirm' && !isConfirmed && <button type="button" className="d-btn ghost" disabled={busy || !coach} onClick={() => save({ status: 'pending', coach })}>Assign only</button>}
            {step === 'confirm' && <button type="submit" className="d-btn" disabled={busy}>{isConfirmed ? 'Save coach' : 'Confirm booking'}</button>}
            {step === 'location' && <button type="submit" className="d-btn" disabled={busy}>Save location</button>}
            {step === 'report' && <button type="submit" className="d-btn" disabled={busy}>{busy ? 'Saving…' : isDone ? 'Save report' : 'Mark as done'}</button>}
            {step === 'cancel' && <button type="submit" className="d-btn ghost danger" disabled={busy}>Cancel booking</button>}
          </footer>
        )}
      </form>
    </dialog>
  );
}
