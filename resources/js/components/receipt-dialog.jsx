/* The receipt of a payment: a parent's paid lesson (rows with what was paid), or only its picture for admins. */
import { useEffect, useRef } from 'react';
import { CheckIcon, CloseIcon } from '@/components/icons';

export function ReceiptDialog({ amount, isPaid = true, rows = [], image, onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="bd" aria-labelledby="rc-title" onClose={onClose} onClick={e => { if (e.target === ref.current) onClose(); }}>
      <div className="bd-body">
        <header className="bd-head">
          <h2 id="rc-title">Receipt</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="bd-when rc-amount"><b>{'$' + amount}</b>{isPaid && <span className="badge confirmed"><CheckIcon /><span>Paid</span></span>}</div>
        {rows.length > 0 && <dl className="bd-list">{rows.map(([label, value, isText]) => <div key={label}><dt>{label}</dt><dd data-no-i18n={isText ? undefined : true}>{value}</dd></div>)}</dl>}
        {image && <a className="rc-image" href={image} target="_blank" rel="noopener"><img src={image} alt="Receipt" /></a>}
        <footer className="bd-foot"><button type="button" className="d-btn ghost" onClick={onClose}>Close</button></footer>
      </div>
    </dialog>
  );
}
