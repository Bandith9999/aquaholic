import { Link } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CoachAvatar } from '@/components/dashboard/coach-avatar';
import { money } from '@/components/dashboard/pay';
import { ChevronLeft, ChevronRight } from '@/components/icons';

const monthName = (m, options = { month: 'long', year: 'numeric' }) => new Date(m + '-01T00:00:00').toLocaleDateString('en-GB', options);
const addMonths = (m, n) => {
  const [year, month] = m.split('-').map(Number);
  const d = new Date(year, month - 1 + n, 1);
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
};

/* One table of money rows; name(row) is its first column. */
function MoneyTable({ title, first, rows, name }) {
  return (
    <div className="panel">
      <h2>{title}</h2>
      {rows.length ? (
        <table className="d-table ov-table fin-table">
          <thead><tr><th>{first}</th><th>Sessions</th><th>Earned</th><th>Coach pay</th><th>Transportation</th><th>Club keeps</th></tr></thead>
          <tbody>{rows.map((r, i) => (
            <tr key={i}><td>{name(r)}</td><td data-label="Sessions">{r.sessions}</td><td data-label="Earned">{money(r.earned)}</td><td data-label="Coach pay">{money(r.coachPay)}</td><td data-label="Transportation">{money(r.transport)}</td><td data-label="Club keeps"><b className="pay-balance">{money(r.kept)}</b></td></tr>
          ))}</tbody>
        </table>
      ) : <p className="muted">No finished sessions yet.</p>}
    </div>
  );
}

/* Admin: what the club earns from done sessions, what goes to the coaches and what is left. */
export default function Finance({ view, month, thisMonth, totals, periods, coaches, lessonTypes }) {
  const href = changes => '/dashboard/finance?' + new URLSearchParams({ view, month, ...changes });
  const step = view === 'year' ? 12 : 1;
  const year = month.slice(0, 4);
  const title = view === 'all' ? 'All time' : view === 'year' ? year : monthName(month);
  const when = view === 'all' ? 'in total' : view === 'year' ? 'this year' : 'this month';
  const isNow = view === 'all' || (view === 'year' ? year === thisMonth.slice(0, 4) : month === thisMonth);
  const label = text => (isNow ? text + ' ' + when : text);

  return (
    <>
      <div className="cal-bar">
        {view !== 'all' && (
          <div className="cal-move">
            <Link className="d-btn ghost small" href={href({ month: addMonths(month, -step) })} preserveScroll aria-label={'Previous ' + view}><ChevronLeft /></Link>
            <Link className="d-btn ghost small" href={href({ month: thisMonth })} preserveScroll>{view === 'year' ? 'This year' : 'This month'}</Link>
            <Link className="d-btn ghost small" href={href({ month: addMonths(month, step) })} preserveScroll aria-label={'Next ' + view}><ChevronRight /></Link>
          </div>
        )}
        <h2>{title}</h2>
        <nav className="tabs" aria-label="Period">
          {[['month', 'Month'], ['year', 'Year'], ['all', 'All time']].map(([key, text]) => <Link key={key} href={href({ view: key })} preserveScroll className={view === key ? 'active' : undefined}>{text}</Link>)}
        </nav>
      </div>

      <div className="stat-grid fin-stats">
        <div className="stat-card"><b>{money(totals.earned)}</b><span>{label('Earned')}</span></div>
        <div className="stat-card"><b>{money(totals.coachPay)}</b><span>Coach pay</span></div>
        <div className="stat-card"><b>{money(totals.transport)}</b><span>Transportation</span></div>
        <div className="stat-card active"><b>{money(totals.kept)}</b><span>Club keeps</span></div>
        <div className="stat-card"><b>{money(totals.paidOut)}</b><span>{label('Paid to coaches')}</span></div>
        <Link className={'stat-card' + (totals.toPay > 0 ? ' is-todo' : '')} href="/dashboard/pay"><b>{money(totals.toPay)}</b><span>Still to pay coaches</span></Link>
      </div>
      {totals.withoutRate > 0 && <p className="fin-note"><b>{totals.withoutRate} finished session{totals.withoutRate > 1 ? 's have' : ' has'} no coach rate yet,</b> so coach pay is too low here. <Link href="/dashboard/pay">Set rates</Link></p>}
      {totals.withoutPrice > 0 && <p className="fin-note"><b>{totals.withoutPrice} finished session{totals.withoutPrice > 1 ? 's have' : ' has'} no price,</b> so earnings are too low here.</p>}

      <MoneyTable title="By coach" first="Coach" rows={coaches} name={r => (r.coach
        ? <Link className="row-person" href={`/dashboard/pay/${r.coach.slug}`}><CoachAvatar person={r.coach} />{r.coach.name}</Link>
        : 'Removed coach')} />
      <MoneyTable title="By lesson" first="Lesson" rows={lessonTypes} name={r => r.name} />
      <MoneyTable title={view === 'all' ? 'By year' : year + ' by month'} first={view === 'all' ? 'Year' : 'Month'} rows={periods}
        name={r => <Link href={view === 'all' ? href({ view: 'year', month: r.period + '-01' }) : href({ view: 'month', month: r.period })}>{view === 'all' ? r.period : monthName(r.period, { month: 'long' })}</Link>} />
    </>
  );
}

Finance.layout = page => <DashboardLayout title="Financial report">{page}</DashboardLayout>;
