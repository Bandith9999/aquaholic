import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDate, Pager } from '@/components/dashboard/fields';
import { hasRate, money, PayDialog, RateDialog, Rates } from '@/components/dashboard/pay';

/* One coach's balance, payments and done sessions. Admins can pay and set the rates; the coach only reads. */
export default function CoachPay({ coach, earnedThisMonth, today, rateHistory, lessons, payments }) {
  const isAdmin = usePage().props.auth.user.role === 'admin';
  const [dialog, setDialog] = useState(null);
  const cancel = p => {
    if (confirm(`Cancel the payment of ${money(p.amount)}? The amount goes back to the balance.`)) router.put(`/dashboard/pay/${coach.slug}/${p.id}/cancel`, {}, { preserveScroll: true });
  };

  return (
    <>
      {isAdmin && (
        <div className="dash-intro">
          <div className="dash-actions">
            <button type="button" className="d-btn ghost" onClick={() => setDialog('rate')}>{hasRate(coach) ? 'Change rates' : 'Set rates'}</button>
            {coach.balance > 0 && <button type="button" className="d-btn" onClick={() => setDialog('pay')}>Pay {money(coach.balance)}</button>}
          </div>
        </div>
      )}
      <div className="stat-grid pay-stats">
        <div className="stat-card active"><b>{money(coach.balance)}</b><span>Balance</span></div>
        <div className="stat-card"><b>{money(earnedThisMonth)}</b><span>Earned this month</span></div>
        <div className="stat-card"><b>{money(coach.paid)}</b><span>Paid so far</span></div>
        <div className="stat-card"><Rates coach={coach} /><span>Pay per session</span></div>
      </div>

      <div className="panel">
        <h2>Payments</h2>
        {payments.length ? (
          <table className="d-table ov-table">
            <thead><tr><th>Date</th><th>Amount</th><th>Reference</th><th>Paid by</th><th /></tr></thead>
            <tbody>{payments.map(p => (
              <tr key={p.id} className={p.isCancelled ? 'pay-cancelled' : undefined}>
                <td>{fmtDate(p.date)}</td>
                <td><b className="pay-balance">{money(p.amount)}</b>{p.isCancelled && <span className="badge cancelled ac-off">Cancelled</span>}</td>
                <td className={'bk-place' + (p.reference ? '' : ' is-empty')}>{p.reference || <span className="muted">—</span>}</td>
                <td data-label="Paid by">{p.paidBy || '—'}</td>
                <td className="right nowrap">
                  {p.receipt && <a className="d-btn ghost small" href={p.receipt} target="_blank" rel="noopener">Receipt</a>}{' '}
                  {isAdmin && !p.isCancelled && <button type="button" className="d-btn ghost small danger" onClick={() => cancel(p)}>Cancel</button>}
                </td>
              </tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">No payments yet.</p>}
      </div>

      <div className="panel">
        <h2>Finished sessions</h2>
        {lessons.data.length ? (
          <table className="d-table ov-table">
            <thead><tr><th>When</th><th>Session</th><th>Swimmer</th><th>Pay</th><th>Transportation</th></tr></thead>
            <tbody>{lessons.data.map(l => (
              <tr key={l.id}>
                <td>{fmtDate(l.date)}, {l.start} · {l.length} min</td><td>{l.lesson}</td><td>{l.swimmer}</td>
                <td data-label="Pay">{l.pay === null ? <span className="muted">No rate yet</span> : l.pay === 0 && coach.rates.some(r => r.minutes === l.length && r.amount > 0) ? <span className="muted">Same group session</span> : <b className="pay-balance">{money(l.pay)}</b>}</td>
                <td data-label="Transportation">{l.transport ? <b className="pay-balance">{money(l.transport)}</b> : <span className="muted">—</span>}</td>
              </tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">No finished sessions yet.</p>}
        <Pager links={lessons.links} />
      </div>
      {rateHistory.length > 1 && (
        <div className="panel">
          <h2>Rate history</h2>
          <table className="d-table ov-table">
            <thead><tr><th>From</th><th>Pay per session</th></tr></thead>
            <tbody>{rateHistory.map((r, i) => (
              <tr key={r.from}><td>{fmtDate(r.from)}{i === 0 && <span className="badge confirmed ac-off">Now</span>}</td><td className="pay-inline"><Rates coach={r} /></td></tr>
            ))}</tbody>
          </table>
        </div>
      )}
      {dialog === 'rate' && <RateDialog coach={coach} onClose={() => setDialog(null)} />}
      {dialog === 'pay' && <PayDialog coach={coach} today={today} onClose={() => setDialog(null)} />}
    </>
  );
}

function PayLayout({ children }) {
  const { auth, coach } = usePage().props;
  return <DashboardLayout title={auth.user.role === 'admin' ? 'Pay: ' + coach.name : 'My pay'}>{children}</DashboardLayout>;
}

CoachPay.layout = page => <PayLayout>{page}</PayLayout>;
