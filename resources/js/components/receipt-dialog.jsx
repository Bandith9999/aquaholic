/* The club's receipt for one lesson, the same for the parent and admins. The picture from the bank is small under it; tap it to see all of it. */
import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { CheckIcon, CloseIcon } from '@/components/icons';
import { endTime, fmtDate } from '@/lib/lessons';

/* payment: amount, paidAt ("2026-12-29 17:17"), number, image. lesson: as the page has it, with paidBy and swimmer; isMe is a parent's own lesson. */
export function ReceiptDialog({ payment: p, lesson: b, isPaid = true, onClose }) {
  const ref = useRef(null);
  const note = usePage().props.lessonNote?.en;
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="bd rc" aria-labelledby="rc-title" onClose={onClose} onClick={e => { if (e.target === ref.current) onClose(); }}>
      <div className="bd-body">
        <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        <header className="rc-head">
          <img src="/assets/images/logo.png" alt="Aquaholic Swim Club" width="1774" height="887" />
          <h2 id="rc-title">Receipt</h2>
          <span data-no-i18n>{b.ref}</span>
        </header>
        <div className="rc-amount"><b>{'$' + p.amount.toFixed(2)}</b>
          {isPaid ? <span className="badge confirmed"><CheckIcon /><span>Paid</span></span> : <span className="badge pending">Not checked yet</span>}</div>
        <dl className="bd-list">
          <div><dt>Paid by</dt><dd data-no-i18n>{b.paidBy}</dd></div>
          <div><dt>Phone / Telegram</dt><dd data-no-i18n>{b.contact}</dd></div>
          <div><dt>Paid on</dt><dd><span>{fmtDate(p.paidAt.slice(0, 10))}</span> · {p.paidAt.slice(11)}</dd></div>
          {p.number && <div><dt>Transaction</dt><dd data-no-i18n>{p.number}</dd></div>}
        </dl>
        <dl className="bd-list">
          <div><dt>Swimmer</dt>{b.isMe ? <dd>Me</dd> : <dd data-no-i18n>{b.swimmer}</dd>}</div>
          <div><dt>Lesson</dt><dd>{b.lesson + ' · ' + b.length + ' min'}</dd></div>
          <div><dt>Date</dt><dd><span>{fmtDate(b.date)}</span> · {b.start + ' – ' + endTime(b.start, b.length)}</dd></div>
          {b.coach && <div><dt>Coach</dt><dd>{b.coach}</dd></div>}
        </dl>
        {note && <p className="lesson-note">{note}</p>}
        <footer className="rc-foot">
          {p.image && <a href={p.image} target="_blank" rel="noopener"><img src={p.image} alt="" /><span>Bank transaction</span></a>}
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
        </footer>
      </div>
    </dialog>
  );
}
