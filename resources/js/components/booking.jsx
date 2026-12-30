/* Book a lesson: lesson, calendar, time, coach. The parent then pays (PayDialog), which confirms the lesson.
   Weekly hours, confirmed bookings and time off come from the database. */
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { PayDialog } from '@/components/pay-dialog';
import { PreviousPlaces } from '@/components/previous-places';
import { postJson } from '@/lib/site';
import { CheckIcon, ChevronLeft, ChevronRight } from '@/components/icons';
import { CoachPhoto } from '@/components/coaches';

const NOT_SENT = 'Your booking could not be sent. Please try again.';
const CHOICES = 'aqua-booking'; // a visitor's choices, kept while they sign in
const DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
const pad = n => String(n).padStart(2, '0');
const ymd = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
const toMin = t => { const [h, m] = String(t).split(':').map(Number); return h * 60 + (m || 0); };
const fromMin = m => pad(Math.floor(m / 60)) + ':' + pad(m % 60);
const midnight = d => new Date(d.getFullYear(), d.getMonth(), d.getDate());
const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
const fmtDate = d => d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
const fmtLong = d => d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
const fmtShort = d => d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
const overlaps = (a1, a2, b1, b2) => a1 < b2 && b1 < a2;
const swimmers = ratio => { const n = ratio.split(':')[1]; return '1 coach : ' + n + (ratio.endsWith(':1') ? ' swimmer' : ' swimmers'); };

export default function Booking({ settings, lessons, lengths, coaches: allCoaches, availability, bookings, timeOff }) {
  const { account, swimmers: mySwimmers = [], places: previousPlaces } = usePage().props;
  const lessonNote = usePage().props.lessonNote?.en; // Dashboard → Website pages → Pricing
  const customer = account?.customer; // only signed-in users can send a request
  const S = { step: 30, daysAhead: 42, minNoticeHours: 12, ...settings };
  const coaches = allCoaches.filter(c => availability[c.id]);
  const today = useMemo(() => midnight(new Date()), []);
  const lastDay = addDays(today, S.daysAhead);

  const [lesson, setLesson] = useState(null);
  const [len, setLen] = useState(null);
  const [date, setDate] = useState(null);
  const [time, setTime] = useState(null);
  const [coach, setCoach] = useState(null);
  const [month, setMonth] = useState(new Date(today.getFullYear(), today.getMonth(), 1));
  // who swims: the id of a swimmer on the account, 'me' or 'child' (a new one, by name)
  const [who, setWho] = useState(mySwimmers[0]?.id ?? 'child');
  const whoChoices = [...mySwimmers.map(s => [s.id, s.is_owner ? 'Me' : s.name]), ...(mySwimmers.some(s => s.is_owner) ? [] : [['me', 'Me']]), ['child', mySwimmers.some(s => !s.is_owner) ? 'Another child' : 'My child']];
  const [done, setDone] = useState(null);
  const [paying, setPaying] = useState(null); // what to pay, while the pop-up is open
  const [failed, setFailed] = useState('');
  const [isSending, setIsSending] = useState(false);
  const sending = useRef(false); // set at once, so a double click sends one request
  const formRef = useRef(null);
  const doneRef = useRef(null);
  const root = useRef(null);

  /* start times free for a coach on a date, for a lesson of `length` minutes; the same rules as OpenTimes.php */
  const freeStarts = (coachId, d, length) => {
    const windows = (availability[coachId] || {})[DAYS[d.getDay()]] || [];
    const key = ymd(d);
    const busy = bookings.filter(b => b.coach === coachId && b.date === key).map(b => [toMin(b.start), toMin(b.start) + Number(b.length || 60)]);
    const off = timeOff.filter(o => o.coach === coachId && o.date === key);
    if (off.some(o => !o.from)) return [];
    off.forEach(o => busy.push([toMin(o.from), toMin(o.to || '23:59')]));
    const earliest = new Date(Date.now() + S.minNoticeHours * 3600e3);
    const out = [];
    windows.forEach(([a, b]) => {
      for (let t = toMin(a); t + length <= toMin(b); t += S.step) {
        if (busy.some(([x, y]) => overlaps(t, t + length, x, y))) continue;
        if (new Date(d.getFullYear(), d.getMonth(), d.getDate(), Math.floor(t / 60), t % 60) < earliest) continue;
        out.push(t);
      }
    });
    return out;
  };
  const slotsFor = (d, length) => {
    const map = new Map();
    coaches.forEach(c => freeStarts(c.id, d, length).forEach(t => { if (!map.has(t)) map.set(t, []); map.get(t).push(c.id); }));
    return new Map([...map.entries()].sort((a, b) => a[0] - b[0]));
  };
  /* another length, or newer times, keep the time and coach only while they are still free */
  const dropTaken = length => {
    if (time == null || !length) return;
    const free = slotsFor(date, length).get(time);
    if (!free) { setTime(null); setCoach(null); }
    else if (!free.includes(coach)) setCoach(null);
  };
  // another lesson has other prices, so the length is chosen again; the date, time and coach stay for when it is
  const chooseLesson = type => { if (type !== lesson) { setLesson(type); setLen(null); } };
  const chooseLength = length => { setLen(length); dropTaken(length); };
  useEffect(() => dropTaken(len), [bookings]);
  const bookable = d => d >= today && d <= lastDay;

  const lessonObj = lessons.find(l => l.id === lesson);
  // the saved prices are for one swimmer; the parent pays for the whole lesson
  const places = lessonObj ? Number(lessonObj.ratio.split(':')[1]) : 1;
  const coachName = id => (coaches.find(c => c.id === id) || {}).name || id;
  const slots = date && len ? slotsFor(date, len) : new Map();
  const ready = !!(lesson && len);
  const complete = !!(lesson && len && date && time != null && coach);

  /* steps: tick + chosen value; on small screens, glide to the next open step */
  const steps = [
    ['lesson', ready, ready ? lessonObj.name + ' ' + lessonObj.ratio + ' \u00b7 ' + len + ' min' : ''],
    ['date', !!(ready && date), date ? fmtShort(date) : ''],
    ['time', ready && time != null, ready && time != null ? fromMin(time) + '\u2013' + fromMin(time + len) : date ? fmtShort(date) : ''],
    ['coach', !!(ready && coach), coach ? coachName(coach) : ''],
  ];
  const keepChoices = () => sessionStorage.setItem(CHOICES, JSON.stringify({ lesson, len, date: date && ymd(date), time, coach }));
  useEffect(() => {
    const kept = customer && JSON.parse(sessionStorage.getItem(CHOICES) || 'null');
    if (!kept) return;
    sessionStorage.removeItem(CHOICES);
    if (!lessons.some(l => l.id === kept.lesson) || !lengths.includes(kept.len)) return;
    setLesson(kept.lesson); setLen(kept.len);
    const d = kept.date && midnight(new Date(kept.date + 'T00:00:00'));
    if (!d || !bookable(d)) return;
    setDate(d); setMonth(new Date(d.getFullYear(), d.getMonth(), 1));
    const free = slotsFor(d, kept.len).get(kept.time); // someone may have taken it meanwhile
    if (!free) return;
    setTime(kept.time);
    if (free.includes(kept.coach)) setCoach(kept.coach);
  }, []);
  const openStep = (steps.find(s => !s[1]) || [null])[0];
  const lastOpen = useRef(undefined);
  useEffect(() => {
    if (lastOpen.current !== undefined && openStep !== lastOpen.current && innerWidth <= 1020) {
      const target = root.current.querySelector(openStep ? '[data-step="' + openStep + '"]' : '.bk-details');
      if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    lastOpen.current = openStep;
  }, [openStep]);
  const stepClass = (key, locked) => 'bk-step' + (steps.find(s => s[0] === key)[1] ? ' is-done' : '') + (locked ? ' is-locked' : '');
  const val = key => steps.find(s => s[0] === key)[2];

  /* calendar cells */
  const first = new Date(month.getFullYear(), month.getMonth(), 1);
  const lead = (first.getDay() + 6) % 7; // weeks start on Monday
  const daysIn = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
  const cells = [];
  for (let i = 0; i < lead; i++) cells.push(<span key={'b' + i} className="bk-day is-blank" />);
  for (let n = 1; n <= daysIn; n++) {
    const d = new Date(month.getFullYear(), month.getMonth(), n);
    const open = ready && bookable(d) && slotsFor(d, len).size > 0;
    const selected = date && +d === +date;
    cells.push(
      <button key={n} type="button" disabled={!open}
        className={'bk-day' + (open ? ' is-open' : '') + (+d === +today ? ' is-today' : '') + (selected ? ' is-selected' : '')}
        aria-pressed={selected ? 'true' : undefined} aria-label={fmtLong(d) + (open ? ', times available' : ', no times')}
        onClick={() => { setDate(d); setTime(null); setCoach(null); }}>{String(n)}</button>
    );
  }

  const ids = time != null ? slots.get(time) || [] : [];

  const lastPayment = useRef(null);
  if (paying) lastPayment.current = paying;
  const payAgain = () => setPaying({ ...lastPayment.current, reason: null });
  const refreshTimes = () => router.reload({ only: ['booking', 'places'] });
  const send = e => {
    e.preventDefault();
    const form = formRef.current;
    if (sending.current || !form.reportValidity()) return;
    const ref = 'AQ-' + ymd(date).slice(2).replace(/-/g, '') + '-' + Math.random().toString(36).slice(2, 5).toUpperCase();
    const f = new FormData(form);
    const swimmer = mySwimmers.find(s => s.id === who);
    const swimmerName = swimmer?.name ?? (who === 'me' ? f.get('Name') : f.get('Swimmer'));
    setFailed('');
    sending.current = true;
    setIsSending(true);
    postJson('/bookings', {
      ref, lesson_type: lesson, length: len, date: ymd(date), start: fromMin(time), coach,
      name: f.get('Name'), contact: f.get('Contact'), swimmer: swimmer?.id ?? null, for_me: who === 'me', swimmer_name: swimmerName, swimmer_age: f.get('Swimmer age'), location: f.get('Location'), notes: f.get('Notes'),
    }).then(async r => {
      if (r.ok) {
        const saved = await r.json();
        setDone({ ref: saved.ref, when: fmtDate(date) + ', ' + fromMin(time) + ' with ' + saved.coach, status: saved.payment ? 'unpaid' : 'confirmed' });
        setPaying(saved.payment);
      }
      else if (r.status === 401) { keepChoices(); router.visit('/sign-in?next=/book'); } // signed out meanwhile, e.g. in another tab
      else if (r.status === 409) {
        setFailed('This time was just taken. Please choose another time.'); setTime(null); setCoach(null);
        refreshTimes();
        root.current.querySelector('[data-step=time]').scrollIntoView({ behavior: 'smooth', block: 'start' }); // the message is there
      }
      else setFailed(r.status === 429 ? 'Too many tries. Please try again later.' : NOT_SENT);
    }).catch(() => setFailed(NOT_SENT)).finally(() => { sending.current = false; setIsSending(false); });
  };
  useEffect(() => { if (done) { setDone(null); refreshTimes(); } }, [lesson, len, date, time, coach, who]); // another choice is another booking
  useEffect(() => { if (time != null) setFailed(''); }, [time]);
  useEffect(() => { if (done && !paying) doneRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, [done, paying]);

  const monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
  const nextMonth = new Date(month.getFullYear(), month.getMonth() + 1, 1);

  return (
    <>
      {!coaches.length && <p className="bk-example">No coach schedules have been added yet.</p>}
      <div className="booking" ref={root}>
        <div className="bk-steps">
          <section className={stepClass('lesson')} data-step="lesson">
            <header className="bk-step-head"><span className="bk-num">1</span><h2>Choose your lesson</h2><span className="bk-val">{val('lesson')}</span></header>
            <div className="bk-options" role="group" aria-label="Lesson type">
              {lessons.map(l => (
                <button key={l.id} className="bk-opt" type="button" aria-pressed={lesson === l.id} onClick={() => chooseLesson(l.id)}>
                  <b>{l.name}</b><small>{swimmers(l.ratio)}</small>
                </button>
              ))}
            </div>
            <h3 className="bk-sub">Session length</h3>
            <div className="bk-lengths" role="group" aria-label="Session length">
              {lengths.map(n => (
                <button key={n} className="bk-pill" type="button" aria-pressed={len === n} onClick={() => chooseLength(n)}>
                  <span>{n + ' min'}</span>
                  {lessonObj && <small>{'$' + lessonObj.prices[n] + (places > 1 ? ' per swimmer' : '')}</small>}
                </button>
              ))}
            </div>
          </section>

          <section className={stepClass('date', !ready)} data-step="date">
            <header className="bk-step-head"><span className="bk-num">2</span><h2>Pick a date</h2><span className="bk-val">{val('date')}</span></header>
            <div className="bk-cal">
              <div className="bk-cal-head">
                <button className="bk-nav bk-prev" type="button" aria-label="Previous month" disabled={month <= monthStart}
                  onClick={() => setMonth(new Date(month.getFullYear(), month.getMonth() - 1, 1))}><ChevronLeft /></button>
                <b className="bk-month" aria-live="polite">{month.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' })}</b>
                <button className="bk-nav bk-next" type="button" aria-label="Next month" disabled={nextMonth > lastDay}
                  onClick={() => setMonth(nextMonth)}><ChevronRight /></button>
              </div>
              <div className="bk-week" aria-hidden="true">{['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(d => <span key={d}>{d}</span>)}</div>
              <div className="bk-days">{cells}</div>
              <p className="bk-legend"><i />Times available</p>
            </div>
          </section>

          <section className={stepClass('time', !ready || !date)} data-step="time">
            <header className="bk-step-head"><span className="bk-num">3</span><h2>Pick a time</h2><span className="bk-val bk-date-label">{date ? fmtLong(date) : 'Choose a date first'}</span></header>
            {failed && time == null && <p className="bk-note bk-failed" role="alert">{failed}</p>}
            <div className="bk-times" aria-live="polite">
              {ready && date && !slots.size && <p className="bk-empty">No free times on this day.</p>}
              {date && [...slots.entries()].map(([t, cs]) => (
                <button key={t} className="bk-time" type="button" aria-pressed={time === t} onClick={() => { setTime(t); setCoach(null); }}>
                  <b>{fromMin(t)}</b><small>{cs.length + (cs.length === 1 ? ' coach' : ' coaches')}</small>
                </button>
              ))}
            </div>
          </section>

          <section className={stepClass('coach', !ready || time == null)} data-step="coach">
            <header className="bk-step-head"><span className="bk-num">4</span><h2>Choose a coach</h2><span className="bk-val">{val('coach')}</span></header>
            <div className="bk-coaches">
              {ids.map(id => {
                const c = coaches.find(x => x.id === id);
                return (
                  <button key={id} className="bk-coach" type="button" aria-pressed={coach === id} onClick={() => setCoach(id)}>
                    <CoachPhoto as="span" c={c} className="bk-avatar" alt="" /><b>{c.name}</b><small>{c.role || 'Coach'}</small>
                  </button>
                );
              })}
            </div>
          </section>
        </div>

        <aside className="bk-side">
          <form ref={formRef} className={'bk-card bk-details' + (complete ? '' : ' is-locked')} noValidate onSubmit={send}>
            <h2>Your booking</h2>
            <dl className="bk-summary">
              <div><dt>Lesson</dt><dd>{lessonObj ? lessonObj.name + ' ' + lessonObj.ratio : '—'}</dd></div>
              <div><dt>Length</dt><dd>{len ? len + ' minutes' : '—'}</dd></div>
              <div><dt>Date</dt><dd>{date ? fmtDate(date) : '—'}</dd></div>
              <div><dt>Time</dt><dd>{ready && time != null ? fromMin(time) + ' – ' + fromMin(time + len) : '—'}</dd></div>
              <div><dt>Coach</dt><dd>{coach ? coachName(coach) : '—'}</dd></div>
              <div className="bk-total"><dt>Total price</dt><dd>{ready ? '$' + lessonObj.prices[len] * places : '—'}</dd></div>
            </dl>
            {customer ? <>
            <div className="bk-fields">
              <div className="field"><label htmlFor="bkName">Your name <span className="req" aria-hidden="true">*</span></label><input id="bkName" name="Name" defaultValue={customer?.name} required autoComplete="name" /></div>
              <div className="field"><label htmlFor="bkContact">Phone / Telegram <span className="req" aria-hidden="true">*</span></label><input id="bkContact" name="Contact" defaultValue={customer.phone || customer.contact || undefined} required autoComplete="tel" /></div>
              <div className="field"><span className="bk-who" id="bkWho">Who is swimming?</span>
                <div className="bk-lengths" role="group" aria-labelledby="bkWho">{whoChoices.map(([key, label]) => (
                  <button key={key} className="bk-pill" type="button" aria-pressed={who === key} data-no-i18n={typeof key === 'number' && label !== 'Me' ? '' : undefined} onClick={() => setWho(key)}><span>{label}</span></button>
                ))}</div></div>
              {who === 'child' && <div className="field"><label htmlFor="bkSwimmerName">Swimmer's name <span className="req" aria-hidden="true">*</span></label><input id="bkSwimmerName" name="Swimmer" maxLength="120" required autoComplete="off" /></div>}
              {who === 'child' && <div className="field"><label htmlFor="bkAge">Swimmer's age</label><input id="bkAge" name="Swimmer age" placeholder="e.g. 7 years old" /></div>}
              {who === 'me' && <div className="field"><label htmlFor="bkMyAge">Your age (optional)</label><input id="bkMyAge" name="Swimmer age" inputMode="numeric" maxLength="60" /></div>}
              <div className="field"><label htmlFor="bkLocation">Location (optional)</label><input id="bkLocation" name="Location" maxLength="1000" placeholder="Pool name or Google Maps link" />
                <PreviousPlaces places={previousPlaces} onPick={location => { const input = formRef.current.elements.Location; input.value = location; input.focus(); }} /></div>
              <div className="field"><label htmlFor="bkNotes">Notes</label><textarea id="bkNotes" name="Notes" rows="3" placeholder="Level, goals or questions" /></div>
            </div>
            {lessonNote && !done && <p className="lesson-note">{lessonNote}</p>}
            <button className="btn bk-send" type="submit" disabled={!complete || isSending || !!done}>{isSending ? 'Sending…' : 'Book this lesson'}</button>
            {failed && time != null && <p className="bk-note bk-failed" role="alert">{failed}</p>}
            <p className="bk-note">Next you pay by ABA or any bank app. Your lesson is confirmed after that.</p>
            </> : <Link className="btn bk-send" href="/sign-in?next=/book" onClick={keepChoices}>Sign in to book</Link>}
          </form>
          <div ref={doneRef} className="bk-card bk-done" hidden={!done} role="status">
            {done?.status === 'confirmed' && <span className="bk-done-icon"><CheckIcon /></span>}
            <h2>{{ unpaid: 'Not paid yet', review: 'We are checking your payment', pending: 'Payment received' }[done?.status] || 'Lesson confirmed'}</h2>
            <p>{done?.status === 'unpaid' ? 'We keep this time for you only after you pay. You can also pay later in My lessons.' : 'You can see it in My lessons.'}</p>
            {done?.status === 'unpaid' && <button type="button" className="btn bk-send bk-pay" onClick={payAgain}>Pay to book</button>}
            <dl className="bk-summary"><div><dt>Ref</dt><dd data-done="ref">{done?.ref}</dd></div><div><dt>When</dt><dd data-done="when">{done?.when}</dd></div></dl>
            {lessonNote && <p className="lesson-note">{lessonNote}</p>}
            <Link className="btn bk-send" href="/account">My lessons</Link>
          </div>
        </aside>
      </div>
      {paying && <PayDialog payment={paying} onChange={status => { setDone(d => ({ ...d, status })); if (status !== 'unpaid') refreshTimes(); }} onClose={() => setPaying(null)} />}
    </>
  );
}
