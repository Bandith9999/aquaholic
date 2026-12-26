import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDay, Pager } from '@/components/dashboard/fields';
import { SwimmerForm } from '@/components/swimmer-form';

const SWIMMERS = '/dashboard/swimmers';
const NAMES = { google: 'Google', telegram: 'Telegram' };

/* "Start → now" once they have moved up */
function Progress({ swimmer: { start_level: start, current_level: now } }) {
  if (!start || !now || start === now) return now || start || '—';
  return <><span className="muted">{start} →</span><br /><b>{now}</b></>;
}

/* One user account and its swimmers. Only admins get the email, sign-up details and delete buttons. */
function Account({ customer: c, levels, isAdmin, editing, setEditing }) {
  const adding = editing === 'new-' + c.id;
  const close = () => setEditing(null);
  const form = { path: SWIMMERS, levels, customer: c.id, owner: c.name, ownerTaken: c.swimmers.some(s => s.is_owner), onDone: close };
  const details = [c.email, c.contact, isAdmin && NAMES[c.provider], isAdmin && c.bookings + (c.bookings === 1 ? ' lesson' : ' lessons'), isAdmin && 'Joined ' + fmtDay(c.joined)].filter(Boolean);
  const removeSwimmer = s => { if (confirm(`Delete the swimmer ${s.name}?`)) router.delete(`${SWIMMERS}/${s.id}`, { preserveScroll: true }); };
  const removeAccount = () => { if (confirm(`Delete the account of ${c.name} and its swimmers? Their bookings are kept.`)) router.delete(`/dashboard/customers/${c.id}`, { preserveScroll: true }); };
  return (
    <section className="panel">
      <header className="sw-head">
        <div><h2>{c.name}</h2><p className="muted sw-details">{details.map(d => <span key={d}>{d}</span>)}</p></div>
        <div className="sw-actions">
          {!adding && <button type="button" className="d-btn small" onClick={() => setEditing('new-' + c.id)}>+ Add swimmer</button>}
          {isAdmin && <button type="button" className="d-btn ghost small danger" onClick={removeAccount}>Delete account</button>}
        </div>
      </header>
      {c.swimmers.length > 0 && (
        <table className="d-table">
          <thead><tr><th>Swimmer</th><th>Age</th><th>Progress</th><th>Notes</th><th /></tr></thead>
          <tbody>{c.swimmers.map(s => editing === s.id ? (
            <tr key={s.id}><td colSpan="5"><SwimmerForm {...form} swimmer={s} /></td></tr>
          ) : (
            <tr key={s.id}>
              <td><b>{s.name}</b><br /><span className="muted">{s.is_owner ? 'Account owner' : 'Child'}</span></td><td>{s.age ?? '—'}</td><td><Progress swimmer={s} /></td><td className="wrap">{s.notes || '—'}</td>
              <td className="right nowrap">
                <button type="button" className="d-btn ghost small" onClick={() => setEditing(s.id)}>Edit</button>{' '}
                {isAdmin && <button type="button" className="d-btn ghost small danger" onClick={() => removeSwimmer(s)}>Delete</button>}
              </td>
            </tr>
          ))}</tbody>
        </table>
      )}
      {!c.swimmers.length && !adding && <p className="muted">No swimmers yet.</p>}
      {adding && <SwimmerForm {...form} />}
    </section>
  );
}

export default function Customers({ customers, levels, providers }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const [editing, setEditing] = useState(null); // a swimmer's id, or 'new-' and the user's id
  const missing = providers.filter(p => !p.isReady);
  return (
    <>
      {!customers.data.length && <div className="panel"><p className="muted">{isAdmin ? 'No one has signed up yet.' : 'Users you have lessons with show here once they sign up.'}</p></div>}
      {customers.data.map(c => <Account key={c.id} customer={c} levels={levels} isAdmin={isAdmin} editing={editing} setEditing={setEditing} />)}
      <Pager links={customers.links} />
      {missing.map(p => (
        <section className="panel sw-setup" key={p.id}>
          <h2>{NAMES[p.id]} sign in is not set up</h2>
          <p>Callback address: <code>{p.callback}</code></p>
          <p>Keys to add in .env: <code>{p.id.toUpperCase()}_CLIENT_ID</code>, <code>{p.id.toUpperCase()}_CLIENT_SECRET</code></p>
        </section>
      ))}
    </>
  );
}

Customers.layout = page => <DashboardLayout title="User accounts">{page}</DashboardLayout>;
