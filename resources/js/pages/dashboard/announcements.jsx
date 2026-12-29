import { router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CloseIcon } from '@/components/icons';
import { Field, Pager } from '@/components/dashboard/fields';

const people = n => n + (n === 1 ? ' parent' : ' parents');

function AnnouncementDialog({ audience, onClose }) {
  const ref = useRef(null);
  const form = useForm({ message: '' });
  useEffect(() => { ref.current.showModal(); }, []);
  const submit = e => {
    e.preventDefault();
    if (confirm(`Send this to ${people(audience)} now? It can't be taken back.`)) form.post('/dashboard/announcements', { preserveScroll: true, onSuccess: onClose });
  };
  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="an-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="an-title">New announcement</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <Field label="Message" error={form.errors.message}><textarea rows="7" required maxLength={3000} autoFocus value={form.data.message} onChange={e => form.setData('message', e.target.value)} /></Field>
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Sending…' : `Send to ${people(audience)}`}</button>
        </footer>
      </form>
    </dialog>
  );
}

export default function Announcements({ announcements, audience, parents }) {
  const [isWriting, setIsWriting] = useState(false);
  const isSending = announcements.data.some(a => !a.isFinished);
  useEffect(() => { // count up while it goes out
    if (!isSending) return;
    const timer = setInterval(() => router.reload({ only: ['announcements'] }), 4000);
    return () => clearInterval(timer);
  }, [isSending]);
  return (
    <>
      <div className="dash-intro">
        <p className="muted">{audience} of {people(parents)} get announcements on Telegram</p>
        <div className="dash-actions"><button type="button" className="d-btn" disabled={!audience} onClick={() => setIsWriting(true)}>+ New announcement</button></div>
      </div>
      <div className="panel">
        {announcements.data.length ? (
          <table className="d-table">
            <thead><tr><th>Date</th><th>Message</th><th>By</th><th>Sent to</th></tr></thead>
            <tbody>{announcements.data.map(a => (
              <tr key={a.id}>
                <td className="nowrap">{a.created}</td>
                <td className="wrap an-text">{a.message}</td>
                <td>{a.by || '—'}</td>
                <td className="nowrap">{people(a.sentCount)}{!a.isFinished && <><br /><span className="muted">Sending…</span></>}</td>
              </tr>
            ))}</tbody>
          </table>
        ) : <p className="muted">No announcements yet.</p>}
        <Pager links={announcements.links} />
      </div>
      {isWriting && <AnnouncementDialog audience={audience} onClose={() => setIsWriting(false)} />}
    </>
  );
}

Announcements.layout = page => <DashboardLayout title="Announcements">{page}</DashboardLayout>;
