/* Week or month of lessons, time off and usual hours. Used by the Calendar page and each coach's schedule page. */
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { BookingDialog, canFinish, conflictLabel, endTime, statusLabel } from '@/components/dashboard/booking-dialog';
import { CoachAvatar } from '@/components/dashboard/coach-avatar';
import { NewBookingDialog } from '@/components/dashboard/new-booking-dialog';
import { splitPlace } from '@/components/dashboard/place';
import { ChevronLeft, ChevronRight } from '@/components/icons';

const WEEKDAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
const MONTH_LIMIT = 3; // lessons shown per day before "+ more"
const COLOURS = 6; // .cal-c0 to .cal-c5 in admin.css

const parse = d => new Date(d + 'T00:00:00');
const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
const addDays = (d, n) => { const x = parse(d); x.setDate(x.getDate() + n); return iso(x); };
const addMonths = (d, n) => { const x = parse(d); return iso(new Date(x.getFullYear(), x.getMonth() + n, 1)); };
const fmt = (d, options) => parse(d).toLocaleDateString('en-GB', options);

/* path: the page it is on. ownCoach: always one coach, so there is no coach row. */
export function CalendarView({ path, ownCoach = false, view, date, today, from, to, coaches, selected, bookings, timeOff, hours, lessonTypes, lengths }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const [open, setOpen] = useState(null);
  const [adding, setAdding] = useState(false);
  const month = view === 'month';

  const href = changes => {
    const q = { view, date, coach: isAdmin && !ownCoach ? selected : null, ...changes };
    return path + '?' + new URLSearchParams(Object.entries(q).filter(([, v]) => v));
  };
  const move = n => (month ? addMonths(date, n) : addDays(date, n * 7));
  const colour = slug => (slug ? 'cal-c' + (Math.max(0, coaches.findIndex(c => c.slug === slug)) % COLOURS) : 'cal-any');
  const showCoach = isAdmin && !selected;

  const days = [];
  for (let d = from; d <= to; d = addDays(d, 1)) days.push(d);
  const title = month ? fmt(date, { month: 'long', year: 'numeric' })
    : fmt(from, { day: 'numeric', month: 'short' }) + ' – ' + fmt(to, { day: 'numeric', month: 'short', year: 'numeric' });

  const lesson = b => (
    <button key={b.id} type="button" className={`cal-item ${colour(b.coach)} is-${b.status}` + (b.conflict ? ' is-conflict' : '')} onClick={() => setOpen(b)}
      aria-label={`${b.start}, ${b.customer}, ${b.coachName || 'any coach'}, ${(conflictLabel(b) || statusLabel(b.status)).toLowerCase()}`}>
      <b>{b.start}{!month && ' – ' + endTime(b.start, b.length)}</b>
      <span>{b.customer}</span>
      {!month && <small>{b.lesson}{showCoach && ' · ' + (b.coachName || 'Any coach')}</small>}
      {!month && b.location && <small>{splitPlace(b.location).text || b.placeName || 'Map in details'}</small>}
      {!month && b.status === 'pending' && !b.conflict?.isTaken && <small className="cal-todo">To confirm</small>}
      {!month && b.conflict && <small className="cal-clash">⚠ {conflictLabel(b)}</small>}
      {!month && canFinish(b) && <small className="cal-todo">Mark as done</small>}
      {!month && b.status === 'done' && <small className="cal-done">✓ Done</small>}
    </button>
  );

  return (
    <>
      <div className="cal-bar">
        <div className="cal-move">
          <Link className="d-btn ghost small" href={href({ date: move(-1) })} preserveScroll preserveState aria-label={month ? 'Previous month' : 'Previous week'}><ChevronLeft /></Link>
          <Link className="d-btn ghost small" href={href({ date: today })} preserveScroll preserveState>Today</Link>
          <Link className="d-btn ghost small" href={href({ date: move(1) })} preserveScroll preserveState aria-label={month ? 'Next month' : 'Next week'}><ChevronRight /></Link>
        </div>
        <h2>{title}</h2>
        <nav className="tabs" aria-label="Calendar view">
          <Link href={href({ view: 'week' })} preserveScroll preserveState className={month ? undefined : 'active'}>Week</Link>
          <Link href={href({ view: 'month' })} preserveScroll preserveState className={month ? 'active' : undefined}>Month</Link>
        </nav>
        {(isAdmin || coaches.length > 0) && <button type="button" className="d-btn" onClick={() => setAdding(true)}>+ New booking</button>}
      </div>

      {isAdmin && !ownCoach && (
        <nav className="cal-coaches" aria-label="Show coach">
          <Link href={href({ coach: null })} className={selected ? undefined : 'active'} preserveScroll preserveState>All coaches</Link>
          {coaches.map(c => <Link key={c.slug} href={href({ coach: c.slug })} className={selected === c.slug ? 'active' : undefined} preserveScroll preserveState>
            <CoachAvatar person={c} className={colour(c.slug)} />
            {c.name}
          </Link>)}
        </nav>
      )}
      {!isAdmin && !coaches.length && <div className="panel"><p>Your account is not linked to a coach profile yet. Ask an admin to link it.</p></div>}

      <div className={'cal ' + (month ? 'is-month' : 'is-week')}>
        {month && WEEKDAYS.map(d => <div className="cal-weekday" key={d} aria-hidden="true">{d}</div>)}
        {days.map((d, i) => {
          const lessons = bookings.filter(b => b.date === d);
          const away = timeOff.filter(o => o.date === d);
          const open = hours.filter(h => h.weekday === WEEKDAYS[i % 7]);
          const shown = month ? lessons.slice(0, MONTH_LIMIT) : lessons;
          return (
            <section key={d} aria-label={fmt(d, { weekday: 'long', day: 'numeric', month: 'long' })}
              className={'cal-day' + (d === today ? ' is-today' : '') + (month && d.slice(0, 7) !== date.slice(0, 7) ? ' is-other' : '') + (lessons.length + away.length ? '' : ' is-empty')}>
              <Link className="cal-date" href={href({ view: 'week', date: d })} preserveScroll preserveState><span>{fmt(d, { weekday: 'short' })}</span><b>{parse(d).getDate()}</b></Link>
              {!month && open.length > 0 && <p className="cal-hours">{open.map(h => <span key={h.start}>{h.start} – {h.end}</span>)}</p>}
              {away.map(o => (
                <div className="cal-off" key={o.id} title={o.reason || undefined}>
                  <b>{showCoach ? o.coachName + ' off' : 'Time off'}</b>{!month && <small>{o.start ? `${o.start} – ${o.end}` : 'Whole day'}{o.reason && ' · ' + o.reason}</small>}
                </div>
              ))}
              {shown.map(lesson)}
              {lessons.length > shown.length && <Link className="cal-more" href={href({ view: 'week', date: d })} preserveScroll preserveState>+ {lessons.length - shown.length} more</Link>}
              {!month && !lessons.length && !away.length && <p className="cal-none">No lessons</p>}
            </section>
          );
        })}
      </div>
      <p className="cal-key"><span><i className="is-confirmed" />Confirmed</span><span><i className="is-pending" />To confirm</span><span><i className="is-conflict" />Conflict</span><span><i className="is-done" />Done</span><span><i className="is-off" />Time off</span></p>

      {adding && <NewBookingDialog {...{ lessonTypes, lengths, coaches }} coach={selected || ''} date={date < today ? today : date} onClose={() => setAdding(false)} />}
      {open && <BookingDialog booking={open} coaches={coaches} onClose={() => setOpen(null)} />}
    </>
  );
}
