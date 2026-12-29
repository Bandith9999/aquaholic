/* Add a lesson by hand, e.g. after a phone call. Admins choose the coach; a coach books for themselves.
   swimmer, contact: filled in when booking from a parent account. */
import { useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field, TextInput } from '@/components/dashboard/fields';

const MAX_WEEKS = 26; // as in Booking.php

/* "Every Tuesday, until 3 Mar 2027" */
function weeklyText(date, weeks) {
  const first = new Date(date + 'T00:00:00');
  if (isNaN(first) || !(weeks >= 2 && weeks <= MAX_WEEKS)) return undefined;
  const last = new Date(first.getFullYear(), first.getMonth(), first.getDate() + (weeks - 1) * 7);
  return `Every ${first.toLocaleDateString('en-GB', { weekday: 'long' })}, until ${last.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}`;
}

export function NewBookingDialog({ lessonTypes, lengths, coaches = [], coach = '', date = '', swimmer, contact = '', onClose }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const ref = useRef(null);
  const form = useForm({
    name: swimmer?.name || '', contact: contact || '', swimmer_age: String(swimmer?.age ?? ''), swimmer: swimmer?.id ?? null, lesson_type: lessonTypes[0]?.slug ?? '', length: lengths[0], date, start: '',
    coach: isAdmin ? coach : '', location: '', notes: '',
  });
  const { data, setData, errors } = form;
  const [isWeekly, setIsWeekly] = useState(false);
  const [weeks, setWeeks] = useState('10');
  useEffect(() => { ref.current.showModal(); }, []);
  form.transform(d => ({ ...d, weeks: isWeekly ? weeks : 1 }));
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
              <select value={data.coach} onChange={e => setData('coach', e.target.value)} required>
                <option value="">Choose a coach</option>
                {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
              </select>
            </Field>
          )}
          <Field label="Location (optional)" error={errors.location}><TextInput form={form} name="location" maxLength={1000} placeholder="Pool name or Google Maps link" /></Field>
          <Field label="Swimmer's age (optional)" error={errors.swimmer_age}><TextInput form={form} name="swimmer_age" maxLength={60} /></Field>
        </div>
        <div className="nb-weekly">
          <label className="df-check"><input type="checkbox" checked={isWeekly} onChange={e => setIsWeekly(e.target.checked)} /> Book every week</label>
          {isWeekly && <Field label="How many weeks" hint={weeklyText(data.date, Number(weeks))} error={errors.weeks}><input type="number" min="2" max={MAX_WEEKS} value={weeks} onChange={e => setWeeks(e.target.value)} required /></Field>}
        </div>
        <Field label="Notes (optional)" hint="The parent can see this" error={errors.notes}><textarea rows="2" value={data.notes} maxLength={3000} onChange={e => setData('notes', e.target.value)} /></Field>
        {!isAdmin && errors.coach && <p className="df-error">{errors.coach}</p>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Saving…' : isWeekly ? 'Add weekly bookings' : 'Add booking'}</button>
        </footer>
      </form>
    </dialog>
  );
}
