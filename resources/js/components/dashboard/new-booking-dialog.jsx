/* Add a lesson by hand, e.g. after a phone call. Admins choose the coach; a coach books for themselves.
   swimmer, contact: filled in when booking from a parent account. */
import { useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field, TextInput } from '@/components/dashboard/fields';
import { SwimmerSuggest } from '@/components/dashboard/swimmer-suggest';
import { PreviousPlaces } from '@/components/previous-places';
import { money } from '@/lib/lessons';

const weekday = date => new Date(date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long' });

const MAX_DAYS = 7; // as in BookingController.php

export function NewBookingDialog({ lessonTypes, lengths, coaches = [], coach = '', date = '', swimmer, contact = '', onClose }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const ref = useRef(null);
  const form = useForm({
    name: swimmer?.name || '', contact: contact || '', swimmer_age: String(swimmer?.age ?? ''), swimmer: swimmer?.id ?? null, lesson_type: lessonTypes[0]?.slug ?? '', length: lengths[0], date, start: '',
    coach: isAdmin ? coach : '', location: '', notes: '', more: [], price: null, // null: the price on the price list
  });
  const { data, setData, errors } = form;
  const [isWeekly, setIsWeekly] = useState(false);
  const [places, setPlaces] = useState([]); // where this family's earlier lessons were
  useEffect(() => { ref.current.showModal(); }, []);
  useEffect(() => {
    setPlaces([]);
    if (data.contact.trim().length < 5) return;
    const stop = new AbortController();
    const timer = setTimeout(() => fetch('/dashboard/bookings/places?' + new URLSearchParams({ contact: data.contact }), { headers: { Accept: 'application/json' }, signal: stop.signal })
      .then(r => (r.ok ? r.json() : [])).then(setPlaces).catch(() => {}), 400); // only a suggestion
    return () => { clearTimeout(timer); stop.abort(); };
  }, [data.contact]);
  // a swimmer we already have fills in the rest, like their last lesson
  const pick = s => setData(d => ({ ...d, swimmer: s.id, name: s.name, contact: s.contact || d.contact, swimmer_age: String(s.age ?? ''),
    lesson_type: lessonTypes.some(l => l.slug === s.lesson) ? s.lesson : d.lesson_type, length: lengths.includes(s.length) ? s.length : d.length,
    location: s.location || d.location, coach: isAdmin && coaches.some(c => c.slug === s.coach) ? d.coach || s.coach : d.coach }));
  // another day of the same lesson: at the same time, until it is changed
  const addDay = () => setData('more', [...data.more, { date: '', start: data.start }]);
  const setDay = (i, change) => setData('more', data.more.map((d, j) => (j === i ? { ...d, ...change } : d)));
  const removeDay = i => { form.clearErrors(); setData('more', data.more.filter((_, j) => j !== i)); };
  const weekdays = [...new Set([data, ...data.more].filter(d => d.date).map(d => weekday(d.date)))];
  form.transform(d => ({ ...d, weekly: isWeekly }));
  const lessonType = lessonTypes.find(l => l.slug === data.lesson_type);
  const listPrice = lessonType?.totals[data.length] ?? null;
  const swimmers = Number(lessonType?.ratio.split(':')[1]) || 1;
  const isChanged = data.price !== null && Number(data.price) !== listPrice;
  const priceHint = [swimmers > 1 && `Total for ${swimmers} swimmers`, (data.more.length > 0 || isWeekly) && 'For each lesson'].filter(Boolean).join('. ');
  const submit = e => { e.preventDefault(); form.post('/dashboard/bookings', { preserveScroll: true, onSuccess: onClose }); };

  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="nb-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="nb-title">New booking</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="df-grid">
          <div className="nb-name">
            <Field label="Swimmer's name" error={errors.name || errors.swimmer}><input value={data.name} onChange={e => setData(d => ({ ...d, name: e.target.value, swimmer: null }))} required maxLength={120} autoComplete="off" autoFocus={!swimmer} readOnly={!!swimmer} /></Field>
            {!data.swimmer && <SwimmerSuggest text={data.name} onPick={pick} />}
          </div>
          <Field label="Phone / Telegram" error={errors.contact}><TextInput form={form} name="contact" required maxLength={120} /></Field>
          <Field label="Lesson" error={errors.lesson_type}>
            <select value={data.lesson_type} onChange={e => setData(d => ({ ...d, lesson_type: e.target.value, price: null }))} required>
              {lessonTypes.map(l => <option key={l.slug} value={l.slug}>{l.name} {l.ratio}</option>)}
            </select>
          </Field>
          <Field label="Length" error={errors.length}>
            <select value={data.length} onChange={e => setData(d => ({ ...d, length: Number(e.target.value), price: null }))}>
              {lengths.map(n => <option key={n} value={n}>{n} minutes</option>)}
            </select>
          </Field>
          <div>
            <Field label="Price ($)" error={errors.price} hint={priceHint || undefined}>
              <input type="number" min="0" max="10000" step="0.01" value={data.price ?? listPrice ?? ''} onChange={e => setData('price', e.target.value)} readOnly={!isAdmin} placeholder="No price set" required={isAdmin && listPrice !== null} />
            </Field>
            {isAdmin && isChanged && listPrice !== null && <button type="button" className="bd-edit nb-reset" onClick={() => setData('price', null)}>{'Back to ' + money(listPrice)}</button>}
          </div>
          <Field label="Swimmer's age (optional)" error={errors.swimmer_age}><TextInput form={form} name="swimmer_age" maxLength={60} /></Field>
          <Field label="Date" error={errors.date}><TextInput form={form} name="date" type="date" required /></Field>
          <Field label="Start time" error={errors.start}><TextInput form={form} name="start" type="time" required /></Field>
          {data.more.map((d, i) => (
            <div key={i} className="nb-day">
              <Field label={`Date ${i + 2}`} error={errors[`more.${i}.date`]}><input type="date" value={d.date} onChange={e => setDay(i, { date: e.target.value })} required /></Field>
              <Field label="Start time" error={errors[`more.${i}.start`]}><input type="time" value={d.start} onChange={e => setDay(i, { start: e.target.value })} required /></Field>
              <button type="button" className="d-btn ghost small" aria-label={`Remove date ${i + 2}`} onClick={() => removeDay(i)}><CloseIcon /></button>
            </div>
          ))}
          {data.more.length < MAX_DAYS - 1 && <button type="button" className="d-btn ghost small nb-add" onClick={addDay}>+ Add another day</button>}
          {isAdmin && (
            <Field label="Coach" error={errors.coach}>
              <select value={data.coach} onChange={e => setData('coach', e.target.value)} required>
                <option value="">Choose a coach</option>
                {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
              </select>
            </Field>
          )}
          <div>
            <Field label="Location (optional)" error={errors.location}><TextInput form={form} name="location" maxLength={1000} placeholder="Pool name or Google Maps link" /></Field>
            <PreviousPlaces places={places} onPick={location => setData('location', location)} />
          </div>
        </div>
        <div className="nb-weekly">
          <label className="df-check"><input type="checkbox" checked={isWeekly} onChange={e => setIsWeekly(e.target.checked)} /> Book every week</label>
          {isWeekly && <small className="df-hint">{weekdays.length ? 'Every ' + weekdays.join(', ').replace(/, ([^,]*)$/, ' and $1') : 'Every week'} until you stop it. To stop, open the booking and untick “Every week”.</small>}
        </div>
        <Field label="Notes (optional)" hint="The parent can see this" error={errors.notes}><textarea rows="2" value={data.notes} maxLength={3000} onChange={e => setData('notes', e.target.value)} /></Field>
        {!isAdmin && errors.coach && <p className="df-error">{errors.coach}</p>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Saving…' : isWeekly ? 'Add weekly booking' : 'Add booking'}</button>
        </footer>
      </form>
    </dialog>
  );
}
