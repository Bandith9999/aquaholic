/* Add a parent account by phone number, or correct one the parent has not signed up for yet. */
import { useForm } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { CloseIcon } from '@/components/icons';
import { Field, TextInput } from '@/components/dashboard/fields';

export function ParentDialog({ account, onClose }) {
  const ref = useRef(null);
  const form = useForm({ name: account?.name || '', phone: account?.phone || '' });
  useEffect(() => { ref.current.showModal(); }, []);
  const submit = e => {
    e.preventDefault();
    const opts = { preserveScroll: true, onSuccess: onClose };
    account ? form.put(`/dashboard/customers/${account.id}`, opts) : form.post('/dashboard/customers', opts);
  };
  return (
    <dialog ref={ref} className="bd" aria-labelledby="pd-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="pd-title">{account ? 'Edit account' : 'Create parent account'}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <Field label="Parent's name" error={form.errors.name}><TextInput form={form} name="name" required maxLength={120} autoFocus autoComplete="off" /></Field>
        <Field label="Phone number" hint="The parent gets this account when they sign up with this number" error={form.errors.phone}>
          <TextInput form={form} name="phone" type="tel" required maxLength={30} placeholder="012 345 678" autoComplete="off" /></Field>
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : account ? 'Save' : 'Create account'}</button>
        </footer>
      </form>
    </dialog>
  );
}
