import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CloseIcon } from '@/components/icons';
import { Field } from '@/components/dashboard/fields';

/* Create or edit a staff account in a pop-up. */
function UserDialog({ user, coaches, onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  const form = useForm({ name: user?.name || '', username: user?.username || '', password: '', role: user?.role || 'coach', coach: user?.coach || '' });
  const submit = e => {
    e.preventDefault();
    const opts = { preserveScroll: true, onSuccess: onClose };
    user ? form.put(`/dashboard/users/${user.id}`, opts) : form.post('/dashboard/users', opts);
  };
  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="ud-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="ud-title">{user ? 'Edit account' : 'Create account'}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="df-grid">
          <Field label="Name" error={form.errors.name}><input value={form.data.name} onChange={e => form.setData('name', e.target.value)} required autoFocus /></Field>
          <Field label="Username" hint="For logging in, no spaces" error={form.errors.username}><input value={form.data.username} onChange={e => form.setData('username', e.target.value)} autoCapitalize="none" spellCheck="false" autoComplete="off" minLength={3} maxLength={60} required /></Field>
          <Field label={user ? 'New password (optional)' : 'Password'} hint="At least 8 characters" error={form.errors.password}>
            <input type="password" autoComplete="new-password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} required={!user} /></Field>
          <Field label="Role" error={form.errors.role}>
            <select value={form.data.role} onChange={e => form.setData('role', e.target.value)}>
              <option value="coach">Coach: own lessons only</option>
              <option value="admin">Admin: everything</option>
            </select></Field>
          <Field label="Coach profile" hint={form.data.role === 'admin' ? 'Optional, if this admin also coaches' : undefined} error={form.errors.coach}>
            <select value={form.data.coach} onChange={e => form.setData('coach', e.target.value)} required={form.data.role === 'coach'}>
              <option value="">{form.data.role === 'coach' ? 'Choose…' : 'None'}</option>
              {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
            </select></Field>
        </div>
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : user ? 'Save' : 'Create account'}</button>
        </footer>
      </form>
    </dialog>
  );
}

export default function Users({ users, coaches }) {
  const { auth, errors } = usePage().props;
  const [dialog, setDialog] = useState(null); // { user }, without a user for a new account
  const setDisabled = (u, disabled) => {
    if (!disabled || confirm(`Disable the account of ${u.name}? They can't log in until you enable it again. Lessons and notes are kept.`)) router.put(`/dashboard/users/${u.id}/status`, { disabled }, { preserveScroll: true });
  };

  return (
    <>
      {errors.user && <p className="df-error">{errors.user}</p>}
      <div className="dash-intro">
        <div className="dash-actions"><button type="button" className="d-btn" onClick={() => setDialog({})}>+ Create account</button></div>
      </div>
      <div className="panel">
        <table className="d-table">
          <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Coach profile</th><th /></tr></thead>
          <tbody>{users.map(u => (
            <tr key={u.id}>
              <td>{u.name}{u.isDisabled && <span className="badge cancelled ac-off">Disabled</span>}</td><td>{u.username}</td><td><span className={'badge' + (u.role === 'admin' ? ' admin' : '')}>{u.role}</span></td><td>{u.coachName || '—'}</td>
              <td className="right nowrap">
                <button type="button" className="d-btn ghost small" onClick={() => setDialog({ user: u })}>Edit</button>{' '}
                {u.id !== auth.user.id && <button type="button" className={'d-btn small' + (u.isDisabled ? '' : ' ghost danger')} onClick={() => setDisabled(u, !u.isDisabled)}>{u.isDisabled ? 'Enable' : 'Disable'}</button>}
              </td>
            </tr>
          ))}</tbody>
        </table>
      </div>
      {dialog && <UserDialog user={dialog.user} coaches={coaches} onClose={() => setDialog(null)} />}
    </>
  );
}

Users.layout = page => <DashboardLayout title="Staff accounts">{page}</DashboardLayout>;
