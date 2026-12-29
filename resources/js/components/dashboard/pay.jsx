/* Coach pay: money text and the pop-ups to set a rate and to pay. Admins only. */
import { useForm } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field, TextInput } from '@/components/dashboard/fields';

export const money = n => (n < 0 ? '-$' : '$') + Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: Number.isInteger(n) ? 0 : 2, maximumFractionDigits: 2 });
export const lengthText = minutes => (minutes === 60 ? '1 hour' : minutes + ' min');
export const hasRate = c => c.rates.some(r => r.amount !== null);
/* what the coach gets for each session length */
export const Rates = ({ coach }) => (
  <span className="pay-rates">{coach.rates.map(r => <span key={r.minutes}>{lengthText(r.minutes)} <b>{r.amount === null ? '—' : money(r.amount)}</b></span>)}</span>
);

function Dialog({ title, coach, onClose, onSubmit, children }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="bd" aria-labelledby="pay-title" onClose={onClose}>
      <form className="bd-body" onSubmit={onSubmit}>
        <header className="bd-head">
          <h2 id="pay-title">{title}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="bd-when pay-who"><b>{coach.name}</b><span>Balance {money(coach.balance)}</span></div>
        {children}
      </form>
    </dialog>
  );
}

export function RateDialog({ coach, onClose }) {
  const form = useForm({ rates: Object.fromEntries(coach.rates.map(r => [r.minutes, r.amount ?? ''])) });
  const submit = e => { e.preventDefault(); form.put(`/dashboard/pay/${coach.slug}/rate`, { preserveScroll: true, onSuccess: onClose }); };
  return (
    <Dialog title="Coach rates" coach={coach} onClose={onClose} onSubmit={submit}>
      <p className="df-label">Pay for one session ($)</p>
      <div className="pay-lengths">
        {coach.rates.map((r, i) => (
          <Field key={r.minutes} label={lengthText(r.minutes)} error={form.errors['rates.' + r.minutes]}>
            <input type="number" min="0" max="10000" step="0.01" value={form.data.rates[r.minutes]} onChange={e => form.setData('rates', { ...form.data.rates, [r.minutes]: e.target.value })} autoFocus={i === 0} />
          </Field>
        ))}
      </div>
      {form.errors.rates && <small className="df-error">{form.errors.rates}</small>}
      <p className="bd-tip">{coach.withoutRate > 0 ? `Also used for ${coach.withoutRate} finished session${coach.withoutRate > 1 ? 's' : ''} without a rate.` : hasRate(coach) ? 'The new rates start today. Earlier sessions keep the old rates.' : 'Used for every finished session from now on.'}</p>
      <footer className="bd-foot">
        <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
        <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save rates'}</button>
      </footer>
    </Dialog>
  );
}

export function PayDialog({ coach, today, onClose }) {
  const form = useForm({ amount: coach.balance, paid_on: today, reference: '', receipt: null });
  const { data, setData, errors } = form;
  const submit = e => { e.preventDefault(); form.post(`/dashboard/pay/${coach.slug}`, { preserveScroll: true, forceFormData: true, onSuccess: onClose }); };
  return (
    <Dialog title="Pay coach" coach={coach} onClose={onClose} onSubmit={submit}>
      <div className="bd-two">
        <Field label="Amount ($)" error={errors.amount}><TextInput form={form} name="amount" type="number" min="0.01" max={coach.balance} step="0.01" required autoFocus /></Field>
        <Field label="Paid on" error={errors.paid_on}><TextInput form={form} name="paid_on" type="date" max={today} required /></Field>
      </div>
      <Field label="Transaction reference (optional)" error={errors.reference}><TextInput form={form} name="reference" maxLength={190} placeholder="e.g. ABA transaction number" /></Field>
      <div className="df">
        <span className="df-label">Receipt (optional)</span>
        <div className="pay-file">
          <label className="d-btn ghost small">{data.receipt ? 'Change file' : 'Upload file'}<input type="file" className="pay-file-input" accept="image/jpeg,image/png,image/webp,application/pdf" onChange={e => { if (e.target.files[0]) setData('receipt', e.target.files[0]); e.target.value = ''; }} /></label>
          {data.receipt ? <><span>{data.receipt.name}</span><button type="button" className="bd-edit" onClick={() => setData('receipt', null)}>Remove</button></> : <small className="df-hint">Photo or PDF, up to 8 MB</small>}
        </div>
        {errors.receipt && <small className="df-error">{errors.receipt}</small>}
      </div>
      <footer className="bd-foot">
        <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
        <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Saving…' : 'Mark as paid'}</button>
      </footer>
    </Dialog>
  );
}
