import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field } from '@/components/dashboard/fields';

/* Change your own password in a pop-up. isParent: a parent's account. asksOld: false right after signing in with Google,
   for when the old one is forgotten. showDone: say it worked here, for pages that do not show the dashboard's message. */
export function PasswordDialog({ onClose, showDone, isParent, asksOld = true }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  const [isDone, setIsDone] = useState(false);
  const form = useForm({ current_password: '', password: '', password_confirmation: '' });
  const submit = e => {
    e.preventDefault();
    form.put(isParent ? '/account/password' : '/dashboard/password', { preserveScroll: true, preserveState: true, onSuccess: () => (showDone ? setIsDone(true) : onClose()) });
  };
  const input = (name, autoComplete, rest) => (
    <input type="password" autoComplete={autoComplete} value={form.data[name]} onChange={e => form.setData(name, e.target.value)} required {...rest} />
  );
  return (
    <dialog ref={ref} className="bd" aria-labelledby="pd-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="pd-title">Change password</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        {isDone ? <p role="status">Password changed.</p> : <>
        {asksOld && <Field label="Current password" hint={isParent ? 'Forgot it? Sign out and continue with Google or Telegram.' : undefined} error={form.errors.current_password}>{input('current_password', 'current-password', { autoFocus: true })}</Field>}
        <Field label="New password" hint="8 or more letters and numbers" error={form.errors.password}>{input('password', 'new-password', { minLength: 8 })}</Field>
        <Field label="New password again" error={form.errors.password_confirmation}>{input('password_confirmation', 'new-password')}</Field>
        </>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          {!isDone && <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save'}</button>}
        </footer>
      </form>
    </dialog>
  );
}
