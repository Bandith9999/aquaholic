import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field } from '@/components/dashboard/fields';

/* A parent changes the phone number they log in with. asksPassword: false right after signing in with Google. */
export function PhoneDialog({ phone, asksPassword, onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  const [isDone, setIsDone] = useState(false);
  const form = useForm({ phone, current_password: '' });
  const submit = e => {
    e.preventDefault();
    form.put('/account/phone', { preserveScroll: true, preserveState: true, onSuccess: () => setIsDone(true) });
  };
  return (
    <dialog ref={ref} className="bd" aria-labelledby="ph-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="ph-title">Change phone number</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        {isDone ? <p role="status">Phone number changed.</p> : <>
        <Field label="Phone number" error={form.errors.phone}>
          <input type="tel" autoComplete="tel" placeholder="012 345 678" maxLength={30} required autoFocus value={form.data.phone} onChange={e => form.setData('phone', e.target.value)} /></Field>
        {asksPassword && <Field label="Current password" error={form.errors.current_password}>
          <input type="password" autoComplete="current-password" required value={form.data.current_password} onChange={e => form.setData('current_password', e.target.value)} /></Field>}
        </>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          {!isDone && <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save'}</button>}
        </footer>
      </form>
    </dialog>
  );
}
