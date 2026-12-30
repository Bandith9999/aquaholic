/* A lesson as a picture for the parent, to send by hand, e.g. on Telegram: a booking confirmation, or with the box ticked a receipt.
   A lesson paid on the website has its real payment; for the others the admin fills in the amount and day. */
import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field } from '@/components/dashboard/fields';
import { splitPlace } from '@/components/dashboard/place';
import { endTime, fmtDate } from '@/lib/lessons';
import { drawLessonImage } from '@/lib/lesson-image';

const today = () => new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Phnom_Penh' });

function content(b, isReceipt, amount, paidOn) {
  const time = b.start + ' – ' + endTime(b.start, b.length);
  const swimmer = ['Swimmer', b.customer], lesson = ['Lesson', `${b.lesson} · ${b.length} min`], coach = ['Coach', b.coachName];
  if (!isReceipt) {
    const place = [splitPlace(b.location).text, b.placeName].filter(Boolean).join(', ');
    return { title: 'Booking confirmation', code: b.ref, big: fmtDate(b.date), small: time, badge: 'Confirmed',
      groups: [[swimmer, lesson, coach, ['Location', place], ['Repeats', b.isWeekly && 'Every week']]] };
  }
  const paid = b.payment?.status === 'approved' ? b.payment : null;
  return { title: 'Receipt', code: b.ref, big: '$' + (Number(amount) || 0).toFixed(2), badge: 'Paid', groups: [
    [['Paid by', b.bookedBy || b.customer], ['Phone / Telegram', b.contact], ['Paid on', paid ? `${fmtDate(paid.paidAt.slice(0, 10))} · ${paid.paidAt.slice(11)}` : paidOn && fmtDate(paidOn)], ['Transaction', paid?.number]],
    [swimmer, lesson, ['Date', `${fmtDate(b.date)} · ${time}`], coach],
  ] };
}

export function SendDialog({ booking: b, onClose }) {
  const ref = useRef(null);
  const note = usePage().props.lessonNote?.en;
  const paid = b.payment?.status === 'approved' ? b.payment : null;
  const [isReceipt, setIsReceipt] = useState(!!paid);
  const [amount, setAmount] = useState(String(paid?.amount ?? b.total ?? ''));
  const [paidOn, setPaidOn] = useState(today);
  const [image, setImage] = useState(null); // { file, url }
  const [message, setMessage] = useState('');
  useEffect(() => { ref.current.showModal(); }, []);
  useEffect(() => {
    let isOld = false, url;
    setMessage('');
    drawLessonImage({ ...content(b, isReceipt, amount, paidOn), note }).then(blob => {
      if (isOld) return;
      url = URL.createObjectURL(blob);
      setImage({ url, file: new File([blob], `${isReceipt ? 'receipt' : 'booking'}-${b.ref}.png`, { type: 'image/png' }) });
    }).catch(() => { if (!isOld) { setImage(null); setMessage('The picture could not be made. Please try again.'); } });
    return () => { isOld = true; if (url) URL.revokeObjectURL(url); };
  }, [b, isReceipt, amount, paidOn, note]);

  const isMissing = isReceipt && !(Number(amount) > 0 && (paid || paidOn));
  const canShare = !!image && matchMedia('(pointer:coarse)').matches && navigator.canShare?.({ files: [image.file] });
  const share = () => navigator.share({ files: [image.file] }).catch(() => {}); // closed without choosing an app
  const copy = () => navigator.clipboard.write([new ClipboardItem({ 'image/png': image.file })])
    .then(() => setMessage('Copied. Paste it in Telegram.'), () => setMessage('Copying did not work. Save the image instead.'));

  return (
    <dialog ref={ref} className="bd sd" aria-labelledby="sd-title" onClose={onClose} onClick={e => { if (e.target === ref.current) onClose(); }}>
      <div className="bd-body">
        <header className="bd-head">
          <h2 id="sd-title">{isReceipt ? 'Receipt' : 'Booking confirmation'}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <label className="df-check sd-switch"><input type="checkbox" checked={isReceipt} onChange={e => setIsReceipt(e.target.checked)} /> Paid, make a receipt</label>
        {isReceipt && !paid && (
          <div className="bd-two">
            <Field label="Amount ($)"><input type="number" min="0.01" step="0.01" value={amount} onChange={e => setAmount(e.target.value)} /></Field>
            <Field label="Paid on"><input type="date" value={paidOn} max={today()} onChange={e => setPaidOn(e.target.value)} /></Field>
          </div>
        )}
        {image && <img className="sd-image" src={image.url} alt={(isReceipt ? 'Receipt ' : 'Booking confirmation ') + b.ref} />}
        <p className="sd-message" role="status">{message}</p>
        <footer className="bd-foot">
          {paid?.receipt && <a className="d-btn ghost" href={paid.receipt} target="_blank" rel="noopener">Bank transaction</a>}
          {canShare ? <button type="button" className="d-btn ghost" disabled={isMissing} onClick={share}>Share</button>
            : <button type="button" className="d-btn ghost" disabled={!image || isMissing} onClick={copy}>Copy image</button>}
          {image && !isMissing ? <a className="d-btn" href={image.url} download={image.file.name}>Save image</a> : <button type="button" className="d-btn" disabled>Save image</button>}
        </footer>
      </div>
    </dialog>
  );
}
