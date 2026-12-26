import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Pager } from '@/components/dashboard/fields';
import { SwimmerForm } from '@/components/swimmer-form';

const PATH = '/dashboard/swimmers';

/* "Start → now" once they have moved up */
function Progress({ swimmer: { start_level: start, current_level: now } }) {
  if (!start || !now || start === now) return now || start || '—';
  return <><span className="muted">{start} →</span><br /><b>{now}</b></>;
}

export default function Swimmers({ customers, levels }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const [editing, setEditing] = useState(null); // a swimmer's id, or 'new-' and the user's id
  const shared = c => ({ path: PATH, levels, customer: c.id, owner: c.name, ownerTaken: c.swimmers.some(s => s.is_owner) });
  const close = () => setEditing(null);
  const remove = s => { if (confirm(`Delete the swimmer ${s.name}?`)) router.delete(`${PATH}/${s.id}`, { preserveScroll: true }); };
  if (!customers.data.length) return <div className="panel"><p className="muted">{isAdmin ? 'No one has signed up yet.' : 'Users you have lessons with show here once they sign up.'}</p></div>;
  return (
    <>
      {customers.data.map(c => (
        <section className="panel" key={c.id}>
          <header className="sw-head">
            <div><h2>{c.name}</h2>{c.contact && <span className="muted">{c.contact}</span>}</div>
            {editing !== 'new-' + c.id && <button type="button" className="d-btn small" onClick={() => setEditing('new-' + c.id)}>+ Add swimmer</button>}
          </header>
          {c.swimmers.length > 0 && (
            <table className="d-table">
              <thead><tr><th>Swimmer</th><th>Age</th><th>Progress</th><th>Notes</th><th /></tr></thead>
              <tbody>{c.swimmers.map(s => editing === s.id ? (
                <tr key={s.id}><td colSpan="5"><SwimmerForm {...shared(c)} swimmer={s} onDone={close} /></td></tr>
              ) : (
                <tr key={s.id}>
                  <td><b>{s.name}</b><br /><span className="muted">{s.is_owner ? 'Account owner' : 'Child'}</span></td><td>{s.age ?? '—'}</td><td><Progress swimmer={s} /></td><td className="wrap">{s.notes || '—'}</td>
                  <td className="right nowrap">
                    <button type="button" className="d-btn ghost small" onClick={() => setEditing(s.id)}>Edit</button>{' '}
                    {isAdmin && <button type="button" className="d-btn ghost small danger" onClick={() => remove(s)}>Delete</button>}
                  </td>
                </tr>
              ))}</tbody>
            </table>
          )}
          {!c.swimmers.length && editing !== 'new-' + c.id && <p className="muted">No swimmers yet.</p>}
          {editing === 'new-' + c.id && <SwimmerForm {...shared(c)} onDone={close} />}
        </section>
      ))}
      <Pager links={customers.links} />
    </>
  );
}

Swimmers.layout = page => <DashboardLayout title="Swimmers">{page}</DashboardLayout>;
