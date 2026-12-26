import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Field } from '@/components/dashboard/fields';

function UserForm({ user, coaches, onDone }) {
  const form = useForm({ name: user?.name || '', username: user?.username || '', email: user?.email || '', password: '', role: user?.role || 'coach', coach: user?.coach || '' });
  const submit = e => {
    e.preventDefault();
    const opts = { preserveScroll: true, onSuccess: () => { form.reset(); onDone?.(); } };
    user ? form.put(`/dashboard/users/${user.id}`, opts) : form.post('/dashboard/users', opts);
  };
  return (
    <form className="df-grid three" onSubmit={submit}>
      <Field label="Name" error={form.errors.name}><input value={form.data.name} onChange={e => form.setData('name', e.target.value)} required /></Field>
      <Field label="Username" hint="Optional, for logging in" error={form.errors.username}><input value={form.data.username} onChange={e => form.setData('username', e.target.value)} autoCapitalize="none" spellCheck="false" /></Field>
      <Field label="Email" error={form.errors.email}><input type="email" value={form.data.email} onChange={e => form.setData('email', e.target.value)} required /></Field>
      <Field label={user ? 'New password (optional)' : 'Password'} hint="At least 8 characters" error={form.errors.password}>
        <input type="password" autoComplete="new-password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} required={!user} /></Field>
      <Field label="Role" error={form.errors.role}>
        <select value={form.data.role} onChange={e => form.setData('role', e.target.value)}>
          <option value="coach">Coach: own profile and schedule</option>
          <option value="admin">Admin: everything</option>
        </select></Field>
      <Field label="Coach profile" hint={form.data.role === 'admin' ? 'Optional, if this admin also coaches' : undefined} error={form.errors.coach}>
        <select value={form.data.coach} onChange={e => form.setData('coach', e.target.value)} required={form.data.role === 'coach'}>
          <option value="">{form.data.role === 'coach' ? 'Choose…' : 'None'}</option>
          {coaches.map(c => <option key={c.slug} value={c.slug}>{c.name}</option>)}
        </select></Field>
      <div className="row-actions">
        <button className="d-btn" type="submit" disabled={form.processing}>{user ? 'Save' : 'Create account'}</button>
        {user && <button type="button" className="d-btn ghost" onClick={onDone}>Cancel</button>}
      </div>
    </form>
  );
}

export default function Users({ users, coaches }) {
  const { auth, errors } = usePage().props;
  const [editing, setEditing] = useState(null);
  const remove = u => { if (confirm(`Delete the account for ${u.email}?`)) router.delete(`/dashboard/users/${u.id}`, { preserveScroll: true }); };

  return (
    <>
      {errors.user && <p className="df-error">{errors.user}</p>}
      <div className="panel">
        <table className="d-table">
          <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Coach profile</th><th /></tr></thead>
          <tbody>{users.map(u => editing === u.id ? (
            <tr key={u.id}><td colSpan="6"><UserForm user={u} coaches={coaches} onDone={() => setEditing(null)} /></td></tr>
          ) : (
            <tr key={u.id}>
              <td>{u.name}</td><td>{u.username || '—'}</td><td>{u.email}</td><td><span className={'badge ' + u.role}>{u.role}</span></td><td>{u.coachName || '—'}</td>
              <td className="right nowrap">
                <button type="button" className="d-btn ghost small" onClick={() => setEditing(u.id)}>Edit</button>{' '}
                {u.id !== auth.user.id && <button type="button" className="d-btn ghost small danger" onClick={() => remove(u)}>Delete</button>}
              </td>
            </tr>
          ))}</tbody>
        </table>
      </div>
      <div className="panel">
        <h2>New staff account</h2>
        <p className="muted">Coaches sign in at /login to edit their own profile and weekly hours. Admins can change everything.</p>
        <UserForm coaches={coaches} />
      </div>
    </>
  );
}

Users.layout = page => <DashboardLayout title="Staff accounts">{page}</DashboardLayout>;
