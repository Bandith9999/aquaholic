import { useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';

export default function Prices({ lessons, lengths, packageDiscounts }) {
  const form = useForm({ lessons });
  const set = (i, len, v) => form.setData('lessons', form.data.lessons.map((l, j) => (j === i ? { ...l, prices: { ...l.prices, [len]: v } } : l)));
  const setName = (i, v) => form.setData('lessons', form.data.lessons.map((l, j) => (j === i ? { ...l, name: v } : l)));
  const submit = e => { e.preventDefault(); form.put('/dashboard/prices', { preserveScroll: true }); };
  return (
    <form className="panel" onSubmit={submit}>
      <p className="muted">Single-session price per swimmer, in US dollars. The 10-session package is 10 × the single price, minus {lengths.map(l => `$${packageDiscounts[l]} (${l} min)`).join(', ')}.</p>
      <table className="d-table">
        <thead><tr><th>Lesson</th><th>Ratio</th>{lengths.map(l => <th key={l}>{l} min</th>)}</tr></thead>
        <tbody>{form.data.lessons.map((l, i) => (
          <tr key={l.id}>
            <td><input value={l.name} onChange={e => setName(i, e.target.value)} aria-label="Lesson name" /></td>
            <td>{l.ratio}</td>
            {lengths.map(len => (
              <td key={len}><span className="money">$<input type="number" min="0" value={l.prices[len] ?? ''} onChange={e => set(i, len, e.target.value)} aria-label={`${l.name} ${len} minutes`} /></span>
                <small className="muted"> pack ${(Number(l.prices[len]) || 0) * 10 - (packageDiscounts[len] || 0)}</small></td>
            ))}
          </tr>
        ))}</tbody>
      </table>
      {Object.values(form.errors).slice(0, 1).map(err => <p key={err} className="df-error">{err}</p>)}
      <div className="form-bar"><button className="d-btn" type="submit" disabled={form.processing}>Save prices</button></div>
    </form>
  );
}

Prices.layout = page => <DashboardLayout title="Prices">{page}</DashboardLayout>;
