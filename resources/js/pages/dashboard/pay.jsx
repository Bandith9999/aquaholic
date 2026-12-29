import { Link } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CoachAvatar } from '@/components/dashboard/coach-avatar';
import { hasRate, money, PayDialog, RateDialog, Rates } from '@/components/dashboard/pay';

/* Admin: every coach's rates and balance. */
export default function Pay({ coaches, today }) {
  const [dialog, setDialog] = useState(null); // { kind: 'pay' or 'rate', coach }
  const toPay = coaches.reduce((sum, c) => sum + Math.max(0, c.balance), 0);

  return (
    <>
      <div className="stat-grid pay-stats">
        <div className="stat-card is-todo"><b>{money(Math.round(toPay * 100) / 100)}</b><span>To pay now</span></div>
        <div className="stat-card"><b>{coaches.filter(c => c.balance > 0).length}</b><span>Coaches to pay</span></div>
      </div>
      <div className="panel">
        <table className="d-table ov-table">
          <thead><tr><th>Coach</th><th>Pay per session</th><th>Earned</th><th>Paid</th><th>Balance</th><th /></tr></thead>
          <tbody>{coaches.map(c => (
            <tr key={c.slug}>
              <td><Link className="row-person" href={`/dashboard/pay/${c.slug}`}><CoachAvatar person={c} />{c.name}</Link></td>
              <td>{hasRate(c) ? <Rates coach={c} /> : <span className="muted">Not set</span>}{c.withoutRate > 0 && <><br /><span className="badge pending pay-note">{c.withoutRate} finished session{c.withoutRate > 1 && 's'} not priced</span></>}</td>
              <td data-label="Earned">{money(c.earned)}</td>
              <td data-label="Paid">{money(c.paid)}</td>
              <td data-label="Balance"><b className="pay-balance">{money(c.balance)}</b></td>
              <td className="right nowrap">
                <button type="button" className={'d-btn small' + (hasRate(c) ? ' ghost' : '')} onClick={() => setDialog({ kind: 'rate', coach: c })}>{hasRate(c) ? 'Change rates' : 'Set rates'}</button>{' '}
                {c.balance > 0 && <><button type="button" className="d-btn small" onClick={() => setDialog({ kind: 'pay', coach: c })}>Pay</button>{' '}</>}
                <Link className="d-btn ghost small" href={`/dashboard/pay/${c.slug}`}>Details</Link>
              </td>
            </tr>
          ))}</tbody>
        </table>
      </div>
      {dialog?.kind === 'rate' && <RateDialog coach={dialog.coach} onClose={() => setDialog(null)} />}
      {dialog?.kind === 'pay' && <PayDialog coach={dialog.coach} today={today} onClose={() => setDialog(null)} />}
    </>
  );
}

Pay.layout = page => <DashboardLayout title="Coach pay">{page}</DashboardLayout>;
