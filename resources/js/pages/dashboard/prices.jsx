import { useForm } from '@inertiajs/react';
import { useRef } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';

/* One table: a row for each lesson, a column for each session length. Prices follow the order of the columns. */
export default function Prices({ lessons, lengths }) {
  const nextKey = useRef(0);
  const fresh = p => ({ lengths: p.lengths, lessons: p.lessons.map(l => ({ ...l, key: 'l' + l.id })), removed: [] });
  const form = useForm(fresh({ lessons, lengths }));
  const { data, setData } = form;
  const replace = (list, i, changes) => list.map((x, j) => (j === i ? { ...x, ...changes } : x));

  const setLesson = (i, changes) => setData('lessons', replace(data.lessons, i, changes));
  const setPrice = (i, c, v) => setLesson(i, { prices: data.lessons[i].prices.map((p, j) => (j === c ? v : p)) });
  const move = (i, by) => {
    const next = [...data.lessons];
    [next[i], next[i + by]] = [next[i + by], next[i]];
    setData('lessons', next);
  };
  const addLesson = () => setData('lessons', [...data.lessons, { key: 'new' + nextKey.current++, id: null, name: '', name_km: '', swimmers: 1, prices: data.lengths.map(() => '') }]);
  const removeLesson = i => {
    const l = data.lessons[i];
    setData({ ...data, lessons: data.lessons.filter((_, j) => j !== i), removed: l.id ? [...data.removed, l.id] : data.removed });
  };

  // prices are typed for one swimmer; parents see and pay the total for all of them
  const total = (l, c, sessions = 1, discount = 0) => ((Number(l.prices[c]) || 0) * sessions - (Number(discount) || 0)) * (Number(l.swimmers) || 1);

  const setLength = (c, changes) => setData('lengths', replace(data.lengths, c, changes));
  const addLength = () => setData({ ...data, lengths: [...data.lengths, { minutes: '', discount: 0 }], lessons: data.lessons.map(l => ({ ...l, prices: [...l.prices, ''] })) });
  const removeLength = c => setData({ ...data, lengths: data.lengths.filter((_, j) => j !== c), lessons: data.lessons.map(l => ({ ...l, prices: l.prices.filter((_, j) => j !== c) })) });

  const submit = e => {
    e.preventDefault();
    form.put('/dashboard/prices', {
      preserveScroll: true,
      onSuccess: page => { const saved = fresh(page.props); form.setDefaults(saved); form.setData(saved); },
    });
  };

  return (
    <form className="panel" onSubmit={submit}>
      <table className="d-table price-edit">
        <thead>
          <tr>
            <th>Order</th><th>Lesson</th><th>Swimmers per coach</th>
            {data.lengths.map((len, c) => (
              <th key={c}>
                <span className="pe-length"><input type="number" min="10" max="240" value={len.minutes} onChange={e => setLength(c, { minutes: e.target.value })} required aria-label="Session length in minutes" />min
                  <button type="button" className="pe-x" disabled={data.lengths.length === 1} onClick={() => removeLength(c)} aria-label={`Delete the ${len.minutes || 'new'} min column`} title="Delete column">×</button></span>
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {data.lessons.map((l, i) => (
            <tr key={l.key}>
              <td className="nowrap">
                <button type="button" className="d-btn ghost small" disabled={i === 0} onClick={() => move(i, -1)} aria-label={`Move ${l.name || 'lesson'} up`}>↑</button>{' '}
                <button type="button" className="d-btn ghost small" disabled={i === data.lessons.length - 1} onClick={() => move(i, 1)} aria-label={`Move ${l.name || 'lesson'} down`}>↓</button>
                <button type="button" className="d-btn ghost small danger pe-delete" disabled={data.lessons.length === 1} onClick={() => removeLesson(i)} aria-label={`Delete ${l.name || 'lesson'}`}>Delete</button>
              </td>
              <td className="pe-name">
                <input value={l.name} onChange={e => setLesson(i, { name: e.target.value })} required maxLength={40} placeholder="Name in English" aria-label="Lesson name in English" />
                <input value={l.name_km} onChange={e => setLesson(i, { name_km: e.target.value })} maxLength={60} lang="km" placeholder={window.AQUA_KM_OF?.(l.name) || 'ឈ្មោះជាភាសាខ្មែរ'} aria-label="Lesson name in Khmer (optional)" />
              </td>
              <td><span className="money">1 : <input type="number" min="1" max="30" value={l.swimmers} onChange={e => setLesson(i, { swimmers: e.target.value })} required aria-label={`Swimmers per coach, ${l.name}`} /></span></td>
              {data.lengths.map((len, c) => (
                <td key={c}><span className="money">$<input type="number" min="0" max="1000" value={l.prices[c]} onChange={e => setPrice(i, c, e.target.value)} required aria-label={`${l.name || 'New lesson'}, ${len.minutes} minutes, for one swimmer`} />{Number(l.swimmers) > 1 && <small className="muted">each</small>}</span>
                  {Number(l.swimmers) > 1 && <small className="pe-pack">${total(l, c)} total</small>}
                  <small className="muted pe-pack">10 for ${total(l, c, 10, len.discount)}</small></td>
              ))}
            </tr>
          ))}
          <tr className="pe-discount">
            <td colSpan={3}><b>10-session package discount</b><br /><span className="muted">Taken off the price of 10 sessions, for each swimmer</span></td>
            {data.lengths.map((len, c) => (
              <td key={c}><span className="money">$<input type="number" min="0" value={len.discount} onChange={e => setLength(c, { discount: e.target.value })} required aria-label={`Package discount, ${len.minutes} minutes`} /></span></td>
            ))}
          </tr>
        </tbody>
      </table>
      <div className="pe-add">
        {data.lessons.length < 12 && <button type="button" className="d-btn ghost small" onClick={addLesson}>+ Add lesson</button>}
        {data.lengths.length < 6 && <button type="button" className="d-btn ghost small" onClick={addLength}>+ Add session length</button>}
      </div>
      {Object.values(form.errors).slice(0, 1).map(err => <p key={err} className="df-error" role="alert">{err}</p>)}
      <div className="form-bar">
        {form.isDirty && <span className="muted">Unsaved changes</span>}
        <a className="d-btn ghost" href="/pricing" target="_blank" rel="noopener">View pricing page ↗</a>
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save lessons and prices'}</button>
      </div>
    </form>
  );
}

Prices.layout = page => <DashboardLayout title="Lessons and prices">{page}</DashboardLayout>;
