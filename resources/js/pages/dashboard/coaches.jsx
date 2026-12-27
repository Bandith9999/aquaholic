import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { telegramHandle } from '@/lib/site';
import { CloseIcon } from '@/components/icons';
import { Field, TextInput } from '@/components/dashboard/fields';

/* Add a coach in a pop-up; their profile page opens next. */
function CoachDialog({ onClose }) {
  const ref = useRef(null);
  const form = useForm({ name: '', role: 'Swimming coach' });
  useEffect(() => { ref.current.showModal(); }, []);
  const submit = e => { e.preventDefault(); form.post('/dashboard/coaches'); };
  return (
    <dialog ref={ref} className="bd" aria-labelledby="cd-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="cd-title">Add coach</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <Field label="Name" error={form.errors.name}><TextInput form={form} name="name" required maxLength={80} autoFocus autoComplete="off" /></Field>
        <Field label="Role" error={form.errors.role}><TextInput form={form} name="role" required maxLength={80} /></Field>
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Add coach'}</button>
        </footer>
      </form>
    </dialog>
  );
}

export default function Coaches({ coaches }) {
  const { errors } = usePage().props;
  const [isAdding, setIsAdding] = useState(false);
  const remove = c => {
    if (confirm(`Remove ${c.name}? Their profile, photos, hours and account link are deleted.`)) router.delete(`/dashboard/coaches/${c.slug}`, { preserveScroll: true });
  };

  return (
    <>
      {errors.coach && <p className="df-error">{errors.coach}</p>}
      <div className="dash-intro">
        <div className="dash-actions"><button type="button" className="d-btn" onClick={() => setIsAdding(true)}>+ Add coach</button></div>
      </div>
      <div className="panel">
        <table className="d-table">
          <thead><tr><th>Coach</th><th>Role</th><th>Telegram</th><th>Weekly hours</th><th>Account</th><th>On website</th><th /></tr></thead>
          <tbody>{coaches.map(c => (
            <tr key={c.slug}>
              <td><span className="row-person"><span className="own-avatar small">{c.photo ? <img src={c.photo} alt="" /> : c.name[0]}</span>{c.name}</span></td>
              <td>{c.role}</td>
              <td>{c.telegram ? <a href={c.telegram} target="_blank" rel="noopener">{telegramHandle(c.telegram)}</a> : <span className="muted">—</span>}</td>
              <td>{c.hours ? c.hours + ' blocks' : <span className="muted">none</span>}</td>
              <td>{c.account ? <>{c.account}{c.isAccountDisabled && <span className="badge cancelled ac-off">Disabled</span>}</> : <Link href="/dashboard/users">Add account</Link>}</td>
              <td>{c.isActive ? 'Yes' : 'Hidden'}</td>
              <td className="right nowrap">
                <Link className="d-btn ghost small" href={`/dashboard/coaches/${c.slug}/profile`}>Profile</Link>{' '}
                <Link className="d-btn ghost small" href={`/dashboard/coaches/${c.slug}/schedule`}>Schedule</Link>{' '}
                <button type="button" className="d-btn ghost small danger" onClick={() => remove(c)}>Remove</button>
              </td>
            </tr>
          ))}</tbody>
        </table>
      </div>
      {isAdding && <CoachDialog onClose={() => setIsAdding(false)} />}
    </>
  );
}

Coaches.layout = page => <DashboardLayout title="Coaches">{page}</DashboardLayout>;
