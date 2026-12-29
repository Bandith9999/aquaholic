/* Pay for a booked lesson: the ABA QR or link for its price, then the receipt. The receipt is checked at once
   (BookingPaymentController). p is what Booking::toPay() gives. */
import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CheckIcon, CloseIcon } from '@/components/icons';
import { postFile } from '@/lib/site';

const FAILED = 'Your receipt could not be sent. Please try again.';
const account = number => number.replace(/(\d{3})(?=\d)/g, '$1 ');

export function PayDialog({ payment: p, onClose, onChange }) {
  const ref = useRef(null);
  const [file, setFile] = useState(null);
  const [preview, setPreview] = useState(null);
  const [isSending, setIsSending] = useState(false);
  const [error, setError] = useState(p.reason || '');
  const [result, setResult] = useState(p.status === 'review' ? 'review' : null);
  useEffect(() => { ref.current.showModal(); }, []);
  useEffect(() => {
    if (!file) return setPreview(null);
    const url = URL.createObjectURL(file);
    setPreview(url);
    return () => URL.revokeObjectURL(url);
  }, [file]);
  const close = () => { if (!isSending) onClose(); };

  const send = e => {
    e.preventDefault();
    if (!file || isSending) return;
    setError('');
    setIsSending(true);
    postFile(`/bookings/${p.ref}/receipt`, 'receipt', file).then(async r => {
      if (r.status === 401) return router.visit('/sign-in');
      const data = await r.json().catch(() => ({}));
      if (r.status === 422) return setError(data.errors?.receipt?.[0] || FAILED);
      if (r.status === 429) return setError('Please wait a minute and try again.');
      if (!r.ok) return setError(FAILED);
      if (data.status === 'rejected') { setError(data.reason); setFile(null); return onChange?.('unpaid'); }
      const now = data.isConfirmed ? 'confirmed' : data.status === 'approved' ? 'pending' : 'review';
      setResult(now);
      onChange?.(now);
    }).catch(() => setError(FAILED)).finally(() => setIsSending(false));
  };

  const [title, text] = {
    confirmed: ['Lesson confirmed', 'Thank you! We received your payment.'],
    pending: ['Payment received', 'Your coach is no longer free at this time. We will choose another coach and tell you.'],
    review: ['We are checking your payment', 'Someone from the club will check your receipt soon. You do not need to pay again.'],
  }[result] || [];

  return (
    <dialog ref={ref} className="bd pay" aria-labelledby="pay-title" onClose={onClose} onCancel={e => { if (isSending) e.preventDefault(); }} onClick={e => { if (e.target === ref.current) close(); }}>
      <form className="bd-body" onSubmit={send}>
        <header className="bd-head">
          <h2 id="pay-title">{title || 'Pay for your lesson'}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={close}><CloseIcon /></button>
        </header>
        {result ? (
          <div className="pay-result" role="status">
            {result === 'confirmed' && <span className="bk-done-icon"><CheckIcon /></span>}
            <p>{text}</p>
            <button type="button" className="d-btn" onClick={close}>Close</button>
          </div>
        ) : (
          <>
            {p.isTaken ? <p className="pay-taken" role="alert">This time was just taken, so please do not pay. Book another time.</p> : (
              <div className="pay-box">
                {p.qr && <img src={p.qr} alt="ABA QR" width="220" height="220" />}
                <p className="pay-to"><b className="pay-amount">{'$' + p.amount}</b><span data-no-i18n>{p.name}</span><span data-no-i18n>{'ABA ' + account(p.account)}</span></p>
                {p.link && <a className="d-btn pay-open" href={p.link} target="_blank" rel="noopener">Open ABA to pay</a>}
                <p className="pay-hint">{p.qr ? 'Scan with ABA or any bank app, or tap the button.' : 'Send this amount to our ABA account.'}</p>
              </div>
            )}
            <div className="pay-receipt">
              <b>{p.isTaken ? 'Already paid? Send your receipt' : 'After you pay, send your receipt'}</b>
              <label className={'pay-file' + (preview ? ' has-file' : '')}>
                <input type="file" accept="image/jpeg,image/png,image/webp" disabled={isSending} onChange={e => { setFile(e.target.files[0] || null); setError(''); e.target.value = ''; }} />
                {preview && <img src={preview} alt="" />}
                <span>{preview ? 'Change picture' : 'Choose the screenshot'}</span>
              </label>
              {error && <p className="df-error" role="alert">{error}</p>}
              <button className="d-btn" type="submit" disabled={!file || isSending}>{isSending ? 'Checking your receipt…' : 'Send receipt'}</button>
              <p className="pay-hint">{isSending ? 'This can take up to a minute. Please keep this page open.' : 'Your lesson is confirmed when the payment is checked. An AI service reads the receipt.'}</p>
            </div>
          </>
        )}
      </form>
    </dialog>
  );
}
