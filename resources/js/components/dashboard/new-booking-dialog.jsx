/* Add a lesson by hand, e.g. after a phone call. Admins choose the coach; a coach books for themselves.
   swimmer, contact: filled in when booking from a parent account. */
import { useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field, TextInput } from '@/components/dashboard/fields';

export function NewBookingDialog({ lessonTypes, lengths, coaches = [], coach = '', date = '', swimmer, contact = '', onClose }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const ref = useRef(null);
  const form = useForm({
    name: swimmer?.name || '', contact: contact || '', swimmer_age: String(swimmer?.age ?? ''), swimmer: swimmer?.id ?? null, lesson_type: lessonTypes[0]?.slug ?? '', length: lengths[0], date, start: '',
    coach: isAdmin ? coach : '', location: '', notes: '', status: 'confirmed',
  });
  const { data, setData, errors } = form;
  useEffect(() => { ref.current.showModal(); }, []);
  const submit = e => { e.preventDefault(); form.post('/dashboard/bookings', { preserveScroll: true, onSuccess: onClose }); };

  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="nb-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="nb-title">New booking</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="df-grid">
          <Field label="Swimmer's name" error={errors.name}><TextInput form={form} name="name" required maxLength={120} autoFocus={!swimmer} readOnly={!!swimmer} /></Field>
          <Field label="Phone / Telegram" error={errors.contact}><TextInput form={form} name="contact" required maxLength={120} /></Field>
          <Field label="Lesson" error={errors.lesson_type}>
            <select value={data.lesson_type} onChange={e => setData('lesson_type', e.target.value)} required>
              {lessonTypes.map(l => <option key={l.slug} value={l.slug}>{l.name} {l.ratio}</option>)}
            </select>
          </Field>
          <Field label="Length" error={errors.length}>
            <select value={data.length} onChange={e => setData('length', Number(e.target.value))}>
              {lengths.map(n => <option key={n} value={n}>{n} minutes</option>)}
            </select>
          </Field>
          <Field label="Date" error={errors.date}><TextInput form={form} name="date" type="date" required /></Field>
          <Field label="Start time" error={errors.start}><TextInput form={form} name="start" type="time" required /></Field>
          {isAdmin && (
            <Field label="Coach" error={errors.coach}>
              <select value={data.coach} onChange={e => setData('coach', e.target.value)} required={data.status === 'confirmed'}>
                <option value="">{data.status === 'confirmed' ? 'Choose a coach' : 'Any available coach'}</option>
                {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
              </select>
            </Field>
          )}
          <Field label="Location (optional)" error={errors.location}><TextInput form={form} name="location" maxLength={1000} placeholder="Pool name or Google Maps link" /></Field>
          <Field label="Swimmer's age (optional)" error={errors.swimmer_age}><TextInput form={form} name="swimmer_age" maxLength={60} /></Field>
        </div>
        <Field label="Notes (optional)" error={errors.notes}><textarea rows="2" value={data.notes} maxLength={3000} onChange={e => setData('notes', e.target.value)} /></Field>
        <fieldset className="bd-choice">
          <legend className="df-label">Status</legend>
          <div className="bd-pills">
            {[['confirmed', 'Confirmed'], ['pending', 'To confirm later']].map(([key, label]) => (
              <label key={key}><input type="radio" name="status" value={key} checked={data.status === key} onChange={() => setData('status', key)} /><span>{label}</span></label>
            ))}
          </div>
        </fieldset>
        {!isAdmin && errors.coach && <p className="df-error">{errors.coach}</p>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Saving…' : 'Add booking'}</button>
        </footer>
      </form>
    </dialog>
  );
}
