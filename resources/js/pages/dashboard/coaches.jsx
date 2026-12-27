import { Link, router, useForm, usePage } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { telegramHandle } from '@/lib/site';
import { Field } from '@/components/dashboard/fields';

export default function Coaches({ coaches }) {
  const { errors } = usePage().props;
  const form = useForm({ name: '', role: 'Swimming coach' });
  const add = e => { e.preventDefault(); form.post('/dashboard/coaches'); };
  const remove = c => {
    if (confirm(`Remove ${c.name}? Their profile, photos, hours and account link are deleted.`)) router.delete(`/dashboard/coaches/${c.slug}`, { preserveScroll: true });
  };

  return (
    <>
      {errors.coach && <p className="df-error">{errors.coach}</p>}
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
      <form className="panel" onSubmit={add}>
        <h2>Add a coach</h2>
        <div className="df-grid three">
          <Field label="Name" error={form.errors.name}><input value={form.data.name} onChange={e => form.setData('name', e.target.value)} required /></Field>
          <Field label="Role" error={form.errors.role}><input value={form.data.role} onChange={e => form.setData('role', e.target.value)} required /></Field>
          <div><button className="d-btn" type="submit" disabled={form.processing}>Add coach</button></div>
        </div>
      </form>
    </>
  );
}

Coaches.layout = page => <DashboardLayout title="Coaches">{page}</DashboardLayout>;
