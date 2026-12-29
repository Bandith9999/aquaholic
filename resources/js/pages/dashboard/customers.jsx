import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDate, Pager } from '@/components/dashboard/fields';
import { ParentDialog } from '@/components/dashboard/parent-dialog';
import { UserAvatar } from '@/components/dashboard/user-avatar';
import { LIST_URL, NOT_SIGNED_UP, SIGN_UP } from '@/lib/user-accounts';

const PATH = '/dashboard/customers';
const SHOW = [['all', 'All'], ['with', 'With swimmers'], ['without', 'No swimmers yet'], ['disabled', 'Disabled']];

const MOST = 5; // swimmers listed in a row; the account shows them all

function Row({ c }) {
  const href = `${PATH}/${c.id}`;
  const shown = c.swimmers.slice(0, MOST);
  return (
    <tr className="ua-row" onClick={e => { if (!e.target.closest('a')) router.visit(href); }}>
      <td><div className="ua-name"><UserAvatar user={c} small /><div><Link href={href}>{c.name}</Link>{c.isDisabled && <span className="badge cancelled ac-off">Disabled</span>}{(c.email || c.isUnclaimed) && <><br /><span className="muted">{c.email || NOT_SIGNED_UP}</span></>}</div></div></td>
      <td>{c.phone || c.contact || '—'}{c.phone && c.contact?.startsWith('@') && <><br /><span className="muted">{c.contact}</span></>}</td>
      <td>{shown.length ? <ol className="ua-swimmers">{shown.map((name, i) => <li key={i}>{name}</li>)}</ol> : <span className="muted">None yet</span>}
        {c.swimmers.length > MOST && <span className="muted">+{c.swimmers.length - MOST} more</span>}</td>
      <td>{SIGN_UP[c.provider] || '—'}</td>
      <td>{c.hasTelegramBot ? <span className="badge confirmed ua-bot">Connected</span> : <span className="muted">Not connected</span>}</td>
      <td>{c.bookings}</td><td className="nowrap">{fmtDate(c.joined)}</td>
      <td className="right ua-go" aria-hidden="true">›</td>
    </tr>
  );
}

export default function Customers({ customers, filters, counts, levels, providers }) {
  const { url } = usePage();
  const [search, setSearch] = useState(filters.search);
  const [isCreating, setIsCreating] = useState(false);
  const typed = useRef(false);
  const isFiltered = filters.search || filters.show !== 'all' || filters.level;
  const go = changes => {
    const next = { ...filters, search, ...changes };
    const query = Object.fromEntries(Object.entries(next).filter(([, v]) => v && v !== 'all'));
    router.get(PATH, query, { preserveState: true, preserveScroll: true, replace: true });
  };
  useEffect(() => { sessionStorage.setItem(LIST_URL, url); }, [url]);
  useEffect(() => {
    if (!typed.current) return;
    const wait = setTimeout(() => { typed.current = false; go({}); }, 300);
    return () => clearTimeout(wait);
  }, [search]);
  const clear = () => { typed.current = false; setSearch(''); go({ search: '', show: 'all', level: '' }); };

  return (
    <>
      <div className="dash-intro">
        <div className="dash-actions"><button type="button" className="d-btn" onClick={() => setIsCreating(true)}>+ Create account</button></div>
      </div>
      <div className="ua-tools">
        <input type="search" className="ua-search" aria-label="Search" placeholder="Search name, swimmer, phone or email" autoComplete="off" maxLength={100}
          value={search} onChange={e => { typed.current = true; setSearch(e.target.value); }} />
        <div className="tabs" role="group" aria-label="Show">{SHOW.filter(([key]) => key !== 'disabled' || counts.disabled > 0 || filters.show === key).map(([key, label]) => (
          <button key={key} type="button" className={filters.show === key ? 'active' : undefined} aria-pressed={filters.show === key} onClick={() => go({ show: key })}>{label} ({counts[key]})</button>
        ))}</div>
        <select className="ua-level" aria-label="Progress" value={filters.level} onChange={e => go({ level: e.target.value })}>
          <option value="">Any progress</option>
          {levels.map(l => <option key={l} value={l}>{l}</option>)}
        </select>
      </div>
      <div className="panel">
        {customers.data.length ? (
          <table className="d-table ua-table">
            <thead><tr><th>Account</th><th>Phone / Telegram</th><th>Swimmers</th><th>Login</th><th>Telegram bot</th><th>Lessons</th><th>Joined</th><th /></tr></thead>
            <tbody>{customers.data.map(c => <Row key={c.id} c={c} />)}</tbody>
          </table>
        ) : isFiltered ? <p className="muted">Nothing found. <button type="button" className="d-btn ghost small" onClick={clear}>Clear search and filters</button></p>
          : <p className="muted">No parent accounts yet.</p>}
        <Pager links={customers.links} />
      </div>
      {providers.filter(p => !p.isReady).map(p => (
        <details className="panel sw-setup" key={p.id}>
          <summary>{SIGN_UP[p.id]} sign in is not set up</summary>
          <p>Callback address: <code>{p.callback}</code></p>
          <p>Keys to add in .env: <code>{p.id.toUpperCase()}_CLIENT_ID</code>, <code>{p.id.toUpperCase()}_CLIENT_SECRET</code></p>
        </details>
      ))}
      {isCreating && <ParentDialog onClose={() => setIsCreating(false)} />}
    </>
  );
}

Customers.layout = page => <DashboardLayout title="Parent accounts">{page}</DashboardLayout>;
