import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CloseIcon } from '@/components/icons';
import { Field } from '@/components/dashboard/fields';

const NEW_PROFILE = '+new'; // UserController::NEW_PROFILE

/* Create or edit a staff account in a pop-up. person: a row of the list, without an id when that coach has no login yet. */
function UserDialog({ person, freeCoaches, onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  const isNew = !person?.id;
  const ownCoach = person?.coach;
  const form = useForm({ name: person?.name || '', username: person?.username || '', password: '', role: person?.role || 'coach', coach: ownCoach?.slug || '' });
  const submit = e => {
    e.preventDefault();
    const opts = { preserveScroll: true, onSuccess: onClose };
    isNew ? form.post('/dashboard/users', opts) : form.put(`/dashboard/users/${person.id}`, opts);
  };
  const setRole = role => form.setData(data => ({ ...data, role, coach: ownCoach?.slug || '' }));
  const hasChoice = form.data.role === 'admin' && !(isNew && ownCoach); // an admin may coach too
  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="ud-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="ud-title">{!isNew ? 'Edit account' : ownCoach ? 'Create login for ' + ownCoach.name : 'Create account'}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="df-grid">
          <Field label="Name" error={form.errors.name}><input value={form.data.name} onChange={e => form.setData('name', e.target.value)} maxLength={80} required autoFocus={!ownCoach} /></Field>
          <Field label="Role" error={form.errors.role}>
            <select value={form.data.role} onChange={e => setRole(e.target.value)}>
              <option value="coach">Coach: own lessons only</option>
              <option value="admin">Admin: everything</option>
            </select></Field>
          <Field label="Username" hint="For logging in, no spaces" error={form.errors.username}><input value={form.data.username} onChange={e => form.setData('username', e.target.value)} autoCapitalize="none" spellCheck="false" autoComplete="off" minLength={3} maxLength={60} required autoFocus={isNew && !!ownCoach} /></Field>
          <Field label={isNew ? 'Password' : 'New password (optional)'} hint="8 or more letters and numbers" error={form.errors.password}>
            <input type="password" autoComplete="new-password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} required={isNew} /></Field>
          {hasChoice && <Field label="Does this admin also coach?" error={form.errors.coach}>
            <select value={form.data.coach} onChange={e => form.setData('coach', e.target.value)}>
              <option value="">No</option>
              {!ownCoach && <option value={NEW_PROFILE}>Yes, with a new coach profile</option>}
              {[...(ownCoach ? [ownCoach] : []), ...freeCoaches].map(c => <option key={c.slug} value={c.slug}>Yes, as {c.name}</option>)}
            </select></Field>}
        </div>
        {!hasChoice && form.errors.coach && <p className="df-error">{form.errors.coach}</p>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : !isNew ? 'Save' : ownCoach ? 'Create login' : 'Create account'}</button>
        </footer>
      </form>
    </dialog>
  );
}

/* Admins and coaches in one list; a coach without a login is listed too. */
export default function Users({ users }) {
  const { auth, errors } = usePage().props;
  const [dialog, setDialog] = useState(null); // { person }, without a person for a new account
  const setDisabled = (u, disabled) => {
    if (!disabled || confirm(`Disable the account of ${u.name}? They can't log in until you enable it again. Lessons and notes are kept.`)) router.put(`/dashboard/users/${u.id}/status`, { disabled }, { preserveScroll: true });
  };
  const remove = c => {
    if (confirm(`Remove ${c.name}? Their profile, photos and hours are deleted.`)) router.delete(`/dashboard/coaches/${c.slug}`, { preserveScroll: true });
  };
  const none = <span className="muted">—</span>;

  return (
    <>
      {(errors.user || errors.coach) && !dialog && <p className="df-error">{errors.user || errors.coach}</p>}
      <div className="dash-intro">
        <div className="dash-actions"><button type="button" className="d-btn" onClick={() => setDialog({})}>+ Create account</button></div>
      </div>
      <div className="panel">
        <table className="d-table">
          <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Telegram</th><th>Weekly hours</th><th>On website</th><th /></tr></thead>
          <tbody>{users.map(u => {
            const c = u.coach;
            return (
              <tr key={u.id || c.slug}>
                <td><span className="row-person"><span className="own-avatar small">{c?.photo ? <img src={c.photo} alt="" /> : u.name[0]}</span>{u.name}</span></td>
                <td>{u.username || <span className="muted">No login yet</span>}{u.isDisabled && <span className="badge cancelled ac-off">Disabled</span>}</td>
                <td><span className={'badge' + (u.role === 'admin' ? ' admin' : '')}>{u.role}</span></td>
                <td>{u.hasTelegramBot ? <><span className="badge confirmed ua-bot">Connected</span>{u.telegramName && <><br /><a href={'https://t.me/' + u.telegramName} target="_blank" rel="noopener">@{u.telegramName}</a></>}</> : u.id ? <span className="muted">Not connected</span> : none}</td>
                <td>{c?.hours ? c.hours + (c.hours === 1 ? ' block' : ' blocks') : none}</td>
                <td>{!c ? none : c.isActive ? 'Yes' : 'Hidden'}</td>
                <td className="right nowrap bk-actions">
                  {!u.id && <><button type="button" className="d-btn small" onClick={() => setDialog({ person: u })}>Create login</button>{' '}</>}
                  {c && <><Link className="d-btn ghost small" href={`/dashboard/coaches/${c.slug}/profile`}>Profile</Link>{' '}</>}
                  {u.id
                    ? <button type="button" className="d-btn ghost small" onClick={() => setDialog({ person: u })}>Edit</button>
                    : <button type="button" className="d-btn ghost small danger" onClick={() => remove(c)}>Remove</button>}{' '}
                  {u.id && u.id !== auth.user.id && <button type="button" className={'d-btn small' + (u.isDisabled ? '' : ' ghost danger')} onClick={() => setDisabled(u, !u.isDisabled)}>{u.isDisabled ? 'Enable' : 'Disable'}</button>}
                </td>
              </tr>
            );
          })}</tbody>
        </table>
      </div>
      {dialog && <UserDialog person={dialog.person} freeCoaches={users.filter(u => !u.id).map(u => u.coach)} onClose={() => setDialog(null)} />}
    </>
  );
}

Users.layout = page => <DashboardLayout title="Staff accounts">{page}</DashboardLayout>;
