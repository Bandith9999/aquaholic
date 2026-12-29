import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CloseIcon } from '@/components/icons';
import DashboardLayout from '@/layouts/dashboard-layout';

/* One table: a row for each lesson, a column for each session length. Prices follow the order of the columns. */
export default function Prices({ lessons, lengths, payment }) {
  const nextKey = useRef(0);
  const [linkFor, setLinkFor] = useState(null); // the total price whose ABA link is open in the pop-up
  const [missing, setMissing] = useState(null); // new total prices that need a link before the prices can be saved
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

  const save = () => form.put('/dashboard/prices', {
    preserveScroll: true,
    onSuccess: page => { const saved = fresh(page.props); form.setDefaults(saved); form.setData(saved); },
  });
  const submit = e => {
    e.preventDefault();
    const known = new Set(payment.rows.map(r => r.amount));
    const totals = data.lessons.flatMap(l => data.lengths.map((_, c) => total(l, c)));
    const added = [...new Set(totals)].filter(t => t > 0 && !known.has(t) && !payment.links[t]).sort((a, b) => a - b);
    if (added.length) setMissing(added);
    else save();
  };

  return (<>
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
                  <small className="muted pe-pack">10 for ${total(l, c, 10, len.discount)}</small>
                  <LinkButton amount={total(l, c)} links={payment.links} onOpen={setLinkFor} /></td>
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
    <PaymentLinks key={JSON.stringify([payment.name, payment.account, payment.rows.map(r => [r.amount, payment.links[r.amount]?.link])])} payment={payment} />
    {linkFor && <LinkDialog amount={linkFor} payment={payment} onClose={() => setLinkFor(null)} />}
    {missing && <NewLinksDialog amounts={missing} payment={payment} onClose={() => setMissing(null)} onSaved={() => { setMissing(null); save(); }} />}
  </>);
}

/* Under a price: links belong to an amount, so one can be added while the new price is still being typed. */
function LinkButton({ amount, links, onOpen }) {
  if (!Number.isInteger(amount) || amount < 1) return null;
  const hasLink = !!links[amount]?.link;
  return <button type="button" className={'pe-link' + (hasLink ? '' : ' is-missing')} onClick={() => onOpen(amount)} aria-label={`${hasLink ? 'Change' : 'Add'} the ABA link and QR for $${amount}`}>{hasLink ? '✓ ABA link' : '+ Add ABA link'}</button>;
}

function LinkField({ amount, link, onChange, error, isRequired = false }) {
  const typed = link.trim();
  return (
    <>
      <div className="pl-field"><input type="url" required={isRequired} value={link} onChange={e => onChange(e.target.value)} maxLength={1000} placeholder="https://pay.ababank.com/…" aria-label={`ABA link for $${amount}`} />
        {typed.startsWith('https://') && <a className="d-btn ghost small" href={typed} target="_blank" rel="noopener">Open ↗</a>}</div>
      {error && <small className="df-error" role="alert">{error}</small>}
      {!typed && !isRequired && <small className="muted">No link: parents see the account name and number.</small>}
    </>
  );
}

/* The QR always follows the saved link. */
function Qr({ amount, link, saved }) {
  if (!link.trim()) return <span className="muted">—</span>;
  if (link.trim() !== saved?.link) return <span className="muted">Made when you save</span>;
  return <img className="pl-qr" src={saved.qr} alt={`QR for $${amount}`} width="72" height="72" />;
}

function LinkDialog({ amount, payment, onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  const saved = payment.links[amount];
  const form = useForm({ name: payment.name, account: payment.account, rows: [{ amount, link: saved?.link || '' }] });
  const { link } = form.data.rows[0];
  const submit = e => { e.preventDefault(); form.post('/dashboard/prices/payment', { preserveScroll: true, preserveState: true, onSuccess: onClose }); };
  return (
    <dialog ref={ref} className="bd" aria-labelledby="pl-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="pl-title">ABA link for ${amount}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <div className="df"><span className="df-label">ABA link</span><LinkField amount={amount} link={link} onChange={v => form.setData('rows', [{ amount, link: v }])} error={form.errors['rows.0.link'] || form.errors.name || form.errors.account} /></div>
        <div className="df"><span className="df-label">QR code</span><Qr amount={amount} link={link} saved={saved} /></div>
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button className="d-btn" type="submit" disabled={form.processing || !form.isDirty}>{form.processing ? 'Checking the link…' : 'Save link'}</button>
        </footer>
      </form>
    </dialog>
  );
}

/* Asked when prices are saved: every new total needs its own link. Then the prices are saved too. */
function NewLinksDialog({ amounts, payment, onClose, onSaved }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  const form = useForm({ name: payment.name, account: payment.account, rows: amounts.map(amount => ({ amount, link: '' })) });
  const { rows } = form.data;
  const submit = e => { e.preventDefault(); form.post('/dashboard/prices/payment', { preserveScroll: true, preserveState: true, onSuccess: onSaved }); };
  return (
    <dialog ref={ref} className="bd" aria-labelledby="nl-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="nl-title">{amounts.length === 1 ? 'Add the new ABA link' : 'Add the new ABA links'}</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <p className="muted">The price changed, so parents need a new link to pay. The QR code is made from it.</p>
        {rows.map((row, i) => (
          <div key={row.amount} className="df"><span className="df-label">Link for ${row.amount}</span>
            <LinkField amount={row.amount} link={row.link} isRequired onChange={link => form.setData('rows', rows.map((r, j) => (j === i ? { ...r, link } : r)))} error={form.errors[`rows.${i}.link`]} /></div>
        ))}
        {(form.errors.name || form.errors.account) && <p className="df-error" role="alert">{form.errors.name || form.errors.account}</p>}
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Back</button>
          <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Checking the link…' : 'Save link and prices'}</button>
        </footer>
      </form>
    </dialog>
  );
}

/* The ABA links of all total prices. Its amounts follow the saved prices above; a new version of the props starts it again. */
function PaymentLinks({ payment }) {
  const form = useForm({ name: payment.name, account: payment.account, rows: payment.rows.map(r => ({ amount: r.amount, link: payment.links[r.amount]?.link || '' })) });
  const { data, setData, errors } = form;
  const setLink = (i, link) => setData('rows', data.rows.map((r, j) => (j === i ? { ...r, link } : r)));
  const submit = e => { e.preventDefault(); form.post('/dashboard/prices/payment', { preserveScroll: true }); };

  return (
    <form className="panel" onSubmit={submit}>
      <h2>ABA payment links</h2>
      <div className="pl-account">
        <label className="df"><span className="df-label">Account name</span><input value={data.name} onChange={e => setData('name', e.target.value)} maxLength={25} required />
          {errors.name && <small className="df-error" role="alert">{errors.name}</small>}</label>
        <label className="df"><span className="df-label">Account number</span><input value={data.account} onChange={e => setData('account', e.target.value)} maxLength={30} inputMode="numeric" required />
          {errors.account && <small className="df-error" role="alert">{errors.account}</small>}</label>
      </div>
      <table className="d-table pl-table">
        <thead><tr><th>Total</th><th>Lessons</th><th>ABA link</th><th>QR code</th></tr></thead>
        <tbody>
          {payment.rows.map(({ amount, lessons }, i) => (
            <tr key={amount}>
              <td><b className="pl-amount">${amount}</b></td>
              <td className="muted">{lessons.map(name => <span key={name} className="pl-lesson">{name}</span>)}</td>
              <td className="pl-link"><LinkField amount={amount} link={data.rows[i].link} onChange={v => setLink(i, v)} error={errors[`rows.${i}.link`]} /></td>
              <td><Qr amount={amount} link={data.rows[i].link} saved={payment.links[amount]} /></td>
            </tr>
          ))}
        </tbody>
      </table>
      <div className="form-bar">
        {form.isDirty && <span className="muted">Unsaved changes</span>}
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Checking the links…' : 'Save payment links'}</button>
      </div>
    </form>
  );
}

Prices.layout = page => <DashboardLayout title="Lessons and prices">{page}</DashboardLayout>;
