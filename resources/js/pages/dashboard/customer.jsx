import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Field, fmtDate, fmtDay } from '@/components/dashboard/fields';
import { BookingDialog, NoteStatus, statusLabel } from '@/components/dashboard/booking-dialog';
import { NewBookingDialog } from '@/components/dashboard/new-booking-dialog';
import { ParentDialog } from '@/components/dashboard/parent-dialog';
import { SwimmerSuggest } from '@/components/dashboard/swimmer-suggest';
import { UserAvatar } from '@/components/dashboard/user-avatar';
import { ChevronLeft, ChevronRight } from '@/components/icons';
import { SwimmerForm } from '@/components/swimmer-form';
import { LIST_URL, NOT_SIGNED_UP, SIGN_UP } from '@/lib/user-accounts';

const SWIMMERS = '/dashboard/swimmers';
const FIRST = 8; // sessions shown before "Show all"
const isOver = b => new Date(b.endsAt) <= new Date();

/* Swimming steps: done, now, still to come, and buttons to move one step. Coaches move it in the lesson report. */
function Progress({ swimmer, levels }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  const now = levels.indexOf(swimmer.current_level || swimmer.start_level);
  const start = levels.indexOf(swimmer.start_level);
  const move = to => router.put(`${SWIMMERS}/${swimmer.id}/step`, { level: levels[to] }, {
    preserveScroll: true, onStart: () => { setBusy(true); setError(null); }, onFinish: () => setBusy(false), onError: e => setError(e.level),
  });
  return (
    <div className="ac-progress">
      <h3>{now < 0 ? 'No step chosen yet' : `Step ${now + 1} of ${levels.length}: ${levels[now]}`}</h3>
      <ol className="ac-steps">
        {levels.map((level, i) => (
          <li key={level} className={i === now ? 'is-now' : i < now ? 'is-past' : undefined} aria-current={i === now ? 'step' : undefined}>
            <i aria-hidden="true">{i < now ? '✓' : i + 1}</i>
            <div><span>{level}</span>{(i === now || i === start) && <small>{i === now ? 'Now' : 'Started here'}</small>}</div>
          </li>
        ))}
      </ol>
      <div className="ac-move">
        {now > 0 && <button type="button" className="d-btn ghost" disabled={busy} onClick={() => move(now - 1)}><ChevronLeft />Back to step {now}</button>}
        {now < levels.length - 1 && <button type="button" className="d-btn" disabled={busy} onClick={() => move(now + 1)}>Move to step {now + 2}<ChevronRight /></button>}
      </div>
      {error && <small className="df-error">{error}</small>}
    </div>
  );
}

/* One finished lesson and what the coach wrote */
function Session({ b, onReport, onView, children }) {
  const review = b.noteStatus === 'waiting';
  const isWritten = b.reportNote || b.reportPhotos.length > 0;
  return (
    <li>
      <div className="ac-when"><b>{fmtDate(b.date)}</b><span>{b.start} · {b.length} min</span></div>
      <div className="ac-what">
        <p className="muted">{b.lesson} · {b.coachName || 'No coach'}</p>
        {b.reportNote && <p className="ac-note">{b.reportNote}</p>}
        <NoteStatus status={b.noteStatus} />
        {b.reportPhotos.length > 0 && <div className="bd-photos">{b.reportPhotos.map((src, i) => <a key={src} href={src} target="_blank" rel="noopener"><img src={src} alt={'Lesson photo ' + (i + 1)} /></a>)}</div>}
        {!isWritten && <p className="ac-none">{{ done: 'No coach note', pending: 'Had no coach' }[b.status] || 'Not finished yet'}</p>}
        {children}
      </div>
      {b.status !== 'pending' && <button type="button" className={'d-btn small' + (isWritten && !review ? ' ghost' : '')} onClick={() => onReport(b)}>{review ? 'Review note' : isWritten ? 'Edit note' : b.status === 'done' ? 'Add note' : 'Finish'}</button>}
      {b.status === 'pending' && <button type="button" className="d-btn ghost small" onClick={() => onView(b)}>Details</button>}
    </li>
  );
}

function Record({ sessions, onReport, onView, renderExtra }) {
  const [all, setAll] = useState(false);
  if (!sessions.length) return <p className="muted">No sessions yet. The coach's note shows here after each lesson.</p>;
  return (
    <>
      <ul className="ac-record">{sessions.slice(0, all ? undefined : FIRST).map(b => <Session key={b.id} b={b} onReport={onReport} onView={onView}>{renderExtra?.(b)}</Session>)}</ul>
      {!all && sessions.length > FIRST && <button type="button" className="d-btn ghost small" onClick={() => setAll(true)}>Show all {sessions.length} sessions</button>}
    </>
  );
}

/* One parent account: a tab for each swimmer with their progress and session record. */
/* A swimmer who was booked by hand joins this account, with their lessons. */
function FindSwimmer({ customer, onDone }) {
  const [text, setText] = useState('');
  const [error, setError] = useState(null);
  const add = s => router.put(`${SWIMMERS}/${s.id}/account`, { customer: customer.id }, { preserveScroll: true, onSuccess: onDone, onError: e => setError(Object.values(e)[0]) });
  return (
    <div className="nb-name ac-find">
      <Field label="Already booked before?" error={error}><input type="search" value={text} onChange={e => setText(e.target.value)} placeholder="Type the swimmer's name" autoComplete="off" /></Field>
      <SwimmerSuggest text={text} isFree onPick={add} />
    </div>
  );
}

export default function Customer({ customer: c, hasFreeSwimmers, sessions, levels, coaches, lessonTypes, lengths }) {
  const [tab, setTab] = useState(c.swimmers[0]?.id ?? 'other'); // a swimmer's id, or 'other': lessons without a swimmer
  // from a booking's "Add to parent account": ?add= is that booking
  const [adding, setAdding] = useState(() => sessions.find(b => b.newSwimmer && String(b.id) === new URLSearchParams(typeof window === 'undefined' ? '' : location.search).get('add')) || null);
  const [form, setForm] = useState(adding ? 'new' : null); // 'new' or 'edit'
  const [dialog, setDialog] = useState(null); // { booking, step }
  const [booking, setBooking] = useState(false);
  const [isEditing, setIsEditing] = useState(false);
  const [listUrl] = useState(() => (typeof window === 'undefined' ? null : sessionStorage.getItem(LIST_URL)) || '/dashboard/customers');

  const other = sessions.filter(b => !b.swimmerId);
  const swimmer = c.swimmers.find(s => s.id === tab) || (tab === 'other' && other.length ? null : c.swimmers[0]) || null;
  const own = swimmer ? sessions.filter(b => b.swimmerId === swimmer.id) : other;
  const past = own.filter(b => b.status === 'done' || isOver(b));
  const next = own.filter(b => !past.includes(b)).reverse();
  const done = own.filter(b => b.status === 'done');

  const open = id => { setTab(id); setForm(null); };
  const report = b => setDialog({ booking: b, step: 'report' });
  const view = b => setDialog({ booking: b, step: 'view' });
  const formProps = { path: SWIMMERS, levels, customer: c.id, owner: c.name, ownerTaken: c.swimmers.some(s => s.is_owner), onDone: () => { setForm(null); setAdding(null); } };
  const details = [c.phone, c.contact !== c.phone && c.contact, c.email, c.isUnclaimed ? NOT_SIGNED_UP : SIGN_UP[c.provider], (c.isUnclaimed ? 'Created ' : 'Joined ') + fmtDate(c.joined)].filter(Boolean);
  const removeSwimmer = () => { if (confirm(`Delete the swimmer ${swimmer.name}? Their lessons are kept.`)) router.delete(`${SWIMMERS}/${swimmer.id}`, { preserveScroll: true }); };
  const addFrom = b => { setAdding(b); setForm('new'); scrollTo({ top: 0, behavior: 'smooth' }); };
  const setDisabled = disabled => {
    if (!disabled || confirm(`Disable the account of ${c.name}? They can't sign in or book until you enable it again. Swimmers and lessons are kept.`)) router.put(`/dashboard/customers/${c.id}/status`, { disabled }, { preserveScroll: true });
  };
  const assign = b => <>
    {b.newSwimmer && <button type="button" className="d-btn small" onClick={() => addFrom(b)}>+ Add {b.newSwimmer}</button>}
    {c.swimmers.length > 0 && <select className="ac-assign" aria-label="Choose the swimmer for this lesson" value="" onChange={e => router.put(`/dashboard/bookings/${b.id}/swimmer`, { swimmer: e.target.value }, { preserveScroll: true })}>
      <option value="">Choose swimmer</option>
      {c.swimmers.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
    </select>}
  </>;

  return (
    <>
      <Link className="ua-back" href={listUrl}>← All parent accounts</Link>
      <header className="ac-head">
        <UserAvatar user={c} />
        <div><h2>{c.name}{c.isDisabled && <span className="badge cancelled ac-off">Disabled</span>}</h2><p className="muted sw-details">{details.map(d => <span key={d}>{d}</span>)}</p></div>
        <div className="sw-actions">
          {c.isUnclaimed && <button type="button" className="d-btn ghost small" onClick={() => setIsEditing(true)}>Edit account</button>}
          <button type="button" className={'d-btn small ' + (c.isDisabled ? '' : 'ghost danger')} onClick={() => setDisabled(!c.isDisabled)}>{c.isDisabled ? 'Enable account' : 'Disable account'}</button>
        </div>
      </header>

      <div className="tabs ac-tabs" role="group" aria-label="Swimmers">
        {c.swimmers.map(s => <button key={s.id} type="button" className={swimmer?.id === s.id && form !== 'new' ? 'active' : undefined} aria-pressed={swimmer?.id === s.id} onClick={() => open(s.id)}>{s.name}</button>)}
        {other.length > 0 && <button type="button" className={!swimmer && form !== 'new' ? 'active' : undefined} aria-pressed={!swimmer} onClick={() => open('other')}>No swimmer chosen ({other.length})</button>}
        <button type="button" className={'ac-add' + (form === 'new' ? ' active' : '')} onClick={() => { setAdding(null); setForm('new'); }}>+ Add swimmer</button>
      </div>

      {form === 'new' && <section className="panel"><h2>New swimmer</h2>{hasFreeSwimmers && !adding && <FindSwimmer customer={c} onDone={formProps.onDone} />}<SwimmerForm key={adding?.id ?? 'new'} {...formProps} bookedAs={adding?.newSwimmer} isForOwner={!!adding && !adding.bookedBy} age={adding?.age} /></section>}

      {form !== 'new' && swimmer && (
        <section className="panel">
          {form === 'edit' ? <SwimmerForm key={swimmer.id} {...formProps} swimmer={swimmer} /> : (
            <>
              <header className="sw-head">
                <div><h2>{swimmer.name}</h2><p className="muted sw-details"><span>{swimmer.is_owner ? 'Account owner' : 'Child'}</span>{swimmer.age !== null && <span>Age {swimmer.age}</span>}<span>{done.length + (done.length === 1 ? ' lesson finished' : ' lessons finished')}</span></p></div>
                <div className="sw-actions">
                  <button type="button" className="d-btn small" onClick={() => setBooking(true)}>+ Book lesson</button>
                  <button type="button" className="d-btn ghost small" onClick={() => setForm('edit')}>Edit</button>
                  <button type="button" className="d-btn ghost small danger" onClick={removeSwimmer}>Delete</button>
                </div>
              </header>
              <Progress key={swimmer.id} swimmer={swimmer} levels={levels} />
              {swimmer.notes && <p className="ac-staff"><b>Staff note:</b> {swimmer.notes}</p>}
            </>
          )}
        </section>
      )}

      {form !== 'new' && !swimmer && !other.length && <section className="panel"><p className="muted">No swimmers yet.</p></section>}

      {form !== 'new' && next.length > 0 && (
        <section className="panel">
          <h2>Coming up</h2>
          <ul className="ac-next">{next.map(b => (
            <li key={b.id}><b>{fmtDay(b.date)}, {b.start}</b><span className="muted">{b.lesson} · {b.coachName || 'No coach yet'}</span><span className={'badge ' + b.status}>{statusLabel(b.status)}</span>
              <button type="button" className="d-btn ghost small" onClick={() => view(b)}>Details</button>{!swimmer && assign(b)}</li>
          ))}</ul>
        </section>
      )}

      {form !== 'new' && (swimmer || past.length > 0) && (
        <section className="panel">
          <h2>Session record</h2>
          <Record key={swimmer?.id ?? 'other'} sessions={past} onReport={report} onView={view} renderExtra={swimmer ? undefined : assign} />
        </section>
      )}

      {isEditing && <ParentDialog account={c} onClose={() => setIsEditing(false)} />}
      {dialog && <BookingDialog {...dialog} coaches={coaches} onClose={() => setDialog(null)} />}
      {booking && <NewBookingDialog {...{ lessonTypes, lengths, coaches, swimmer }} contact={c.phone || c.contact} onClose={() => setBooking(false)} />}
    </>
  );
}

Customer.layout = page => <DashboardLayout title="Parent account">{page}</DashboardLayout>;
