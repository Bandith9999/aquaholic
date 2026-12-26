import { router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDay, Pager } from '@/components/dashboard/fields';

const NAMES = { google: 'Google', telegram: 'Telegram' };

export default function Customers({ customers, providers }) {
  const remove = c => { if (confirm(`Delete the account of ${c.name}? Their bookings are kept.`)) router.delete(`/dashboard/customers/${c.id}`, { preserveScroll: true }); };
  const missing = providers.filter(p => !p.isReady);
  return (
    <>
      {missing.length > 0 && (
        <div className="panel">
          <h2>Sign in to set up</h2>
          <table className="d-table">
            <thead><tr><th>Sign in with</th><th>Callback address to register</th><th>Keys to add in .env</th></tr></thead>
            <tbody>{missing.map(p => (
              <tr key={p.id}><td><b>{NAMES[p.id]}</b></td><td className="wrap"><code>{p.callback}</code></td>
                <td><code>{p.id.toUpperCase()}_CLIENT_ID</code><br /><code>{p.id.toUpperCase()}_CLIENT_SECRET</code></td></tr>
            ))}</tbody>
          </table>
        </div>
      )}
      <div className="panel">
        {customers.data.length ? (
          <table className="d-table">
            <thead><tr><th>Name</th><th>Signed up with</th><th>Email</th><th>Phone / Telegram</th><th>Lessons</th><th>Joined</th><th /></tr></thead>
            <tbody>{customers.data.map(c => (
              <tr key={c.id}>
                <td><b>{c.name}</b></td><td>{NAMES[c.provider]}</td><td>{c.email || '—'}</td><td>{c.contact || '—'}</td><td>{c.bookings}</td><td className="nowrap">{fmtDay(c.joined)}</td>
                <td className="right"><button type="button" className="d-btn ghost small danger" onClick={() => remove(c)}>Delete</button></td>
              </tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">No one has signed up yet.</p>}
        <Pager links={customers.links} />
      </div>
    </>
  );
}

Customers.layout = page => <DashboardLayout title="User accounts">{page}</DashboardLayout>;
