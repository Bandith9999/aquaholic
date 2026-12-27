import { Head } from '@inertiajs/react';
import { useState } from 'react';
import SiteLayout from '@/layouts/site-layout';
import { AccountHead } from '@/components/account-head';
import { fmtDate } from '@/components/dashboard/fields';

const FIRST = 5; // lessons shown before "Show all lessons"

function Swimmer({ swimmer, levels }) {
  const [showsAll, setShowsAll] = useState(false);
  const { name, isMe, level, next, lessons } = swimmer;
  const step = levels.indexOf(level) + 1;
  return (
    <article className="ms-card">
      <header className="ms-top">
        {isMe ? <h2>Me</h2> : <h2 data-no-i18n>{name}</h2>}
        <div className="ms-step">
          <p><span>Now at</span> <b>{level || 'Not sure yet'}</b></p>
          <div className="ms-bar" aria-hidden="true">{levels.map((l, i) => <i key={l} className={i < step ? 'is-on' : undefined} />)}</div>
        </div>
      </header>
      {next && (
        <p className="ms-next"><span>Next lesson</span> <b>{fmtDate(next.date)}</b> <b>{next.start}</b> {next.coach && <span>{next.coach}</span>}</p>
      )}
      <h3>Lesson history</h3>
      {!lessons.length && <p className="ms-none">Finished lessons will show here.</p>}
      <ul className="ms-list">{(showsAll ? lessons : lessons.slice(0, FIRST)).map(l => (
        <li key={l.ref}>
          <div className="ms-when"><b>{fmtDate(l.date)}</b><span>{l.lesson + ' · ' + l.length + ' min'}</span></div>
          <div className="ms-note">
            {l.coach && <b>{l.coach}</b>}
            {l.note ? <p data-no-i18n>{l.note}</p> : <p className="ms-none">No note yet</p>}
          </div>
        </li>
      ))}</ul>
      {!showsAll && lessons.length > FIRST && <button type="button" className="d-btn d-btn-small" onClick={() => setShowsAll(true)}>Show all lessons</button>}
    </article>
  );
}

/* Read only: admins and coaches add swimmers, update their step and write the notes. */
export default function AccountSwimmers({ swimmers, levels }) {
  const [openId, setOpenId] = useState(swimmers[0]?.id);
  const open = swimmers.find(s => s.id === openId) || swimmers[0];
  return (
    <section className="section acc-sec">
      <Head title="My swimmers | Aquaholic Swim Club" />
      <div className="container acc-page">
        <AccountHead />
        {!open && <p className="acc-empty">No swimmers yet. Our team will add them for you.</p>}
        {swimmers.length > 1 && (
          <div className="ms-pick" role="group" aria-label="My swimmers">{swimmers.map(s => (
            <button key={s.id} type="button" data-no-i18n={s.isMe ? undefined : ''} aria-pressed={s.id === open.id} onClick={() => setOpenId(s.id)}>{s.isMe ? 'Me' : s.name}</button>
          ))}</div>
        )}
        {open && <Swimmer key={open.id} swimmer={open} levels={levels} />}
      </div>
    </section>
  );
}

AccountSwimmers.layout = page => <SiteLayout>{page}</SiteLayout>;
