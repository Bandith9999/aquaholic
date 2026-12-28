/* A parent's own lesson in a pop-up, to read only. Staff use components/dashboard/booking-dialog.jsx. */
import { useEffect, useRef } from 'react';
import { CloseIcon } from '@/components/icons';
import { Place } from '@/components/dashboard/place';
import { endTime, fmtDate, STATUS } from '@/lib/lessons';

export function LessonDialog({ lesson: b, onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="bd" aria-labelledby="ld-title" onClose={onClose} onClick={e => { if (e.target === ref.current) onClose(); }}>
      <div className="bd-body">
        <header className="bd-head">
          <h2 id="ld-title">Lesson details</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="bd-when"><b>{fmtDate(b.date)}</b><span>{b.start + ' – ' + endTime(b.start, b.length)}</span><span className={'badge ' + b.status}>{STATUS[b.status]}</span></div>
        <dl className="bd-list">
          <div><dt>Swimmer</dt>{b.isMe ? <dd>Me</dd> : <dd data-no-i18n>{b.swimmer}</dd>}</div>
          {b.age && <div><dt>Age</dt><dd>{b.age}</dd></div>}
          <div><dt>Phone / Telegram</dt><dd data-no-i18n>{b.contact}</dd></div>
          <div><dt>Lesson</dt><dd>{b.lesson + ' · ' + b.length + ' min'}</dd></div>
          <div><dt>Coach</dt><dd>{b.coach || 'Choosing your coach'}</dd></div>
          <div><dt>Location</dt><dd><Place location={b.location} name={b.placeName} empty={<span className="bd-unset">Not set</span>} /></dd></div>
          {b.notes && <div><dt>Notes</dt><dd className="bd-notes" data-no-i18n>{b.notes}</dd></div>}
          {b.note && <div><dt>Coach's note</dt><dd className="bd-notes" data-no-i18n>{b.note}</dd></div>}
          <div><dt>Ref</dt><dd data-no-i18n>{b.ref}</dd></div>
        </dl>
        <footer className="bd-foot"><button type="button" className="d-btn ghost" onClick={onClose}>Close</button></footer>
      </div>
    </dialog>
  );
}
