import { router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { CloseIcon } from '@/components/icons';
import { Field, Pager } from '@/components/dashboard/fields';

/* Answer a question, and choose whether visitors see both on the Contact page. */
function AnswerDialog({ enquiry: e, onClose }) {
  const ref = useRef(null);
  const form = useForm({ question: e.question || e.message || '', answer: e.answer || '', publish: e.answer ? e.isPublished : true });
  const { data, setData, errors } = form;
  useEffect(() => { ref.current.showModal(); }, []);
  const submit = ev => { ev.preventDefault(); form.put(`/dashboard/enquiries/${e.id}/answer`, { preserveScroll: true, onSuccess: onClose }); };
  return (
    <dialog ref={ref} className="bd is-wide" aria-labelledby="qa-title" onClose={onClose}>
      <form className="bd-body" onSubmit={submit}>
        <header className="bd-head">
          <h2 id="qa-title">Answer question</h2>
          <button type="button" className="bd-close" aria-label="Close" onClick={onClose}><CloseIcon /></button>
        </header>
        <p className="muted">From {e.name}{e.contact && ' · ' + e.contact}</p>
        <Field label="Question" hint="Take out names and private details before publishing" error={errors.question}><textarea rows="3" required maxLength={2000} value={data.question} onChange={ev => setData('question', ev.target.value)} /></Field>
        <Field label="Answer" error={errors.answer}><textarea rows="5" required maxLength={3000} autoFocus value={data.answer} onChange={ev => setData('answer', ev.target.value)} /></Field>
        <fieldset className="bd-choice">
          <legend className="df-label">Show in Community questions?</legend>
          <div className="bd-pills">
            {[[true, 'Yes, publish'], [false, 'No, keep private']].map(([value, label]) => (
              <label key={label}><input type="radio" name="publish" checked={data.publish === value} onChange={() => setData('publish', value)} /><span>{label}</span></label>
            ))}
          </div>
        </fieldset>
        <footer className="bd-foot">
          <button type="button" className="d-btn ghost" onClick={onClose}>Close</button>
          <button type="submit" className="d-btn" disabled={form.processing}>{form.processing ? 'Saving…' : data.publish ? 'Publish' : 'Save'}</button>
        </footer>
      </form>
    </dialog>
  );
}

const SHOW = [['all', 'All'], ['new', 'New'], ['published', 'On the website'], ['handled', 'Handled']];

export default function Enquiries({ enquiries, filters, counts }) {
  const [search, setSearch] = useState(filters.search);
  const typed = useRef(false);
  const go = changes => {
    const query = Object.fromEntries(Object.entries({ ...filters, search, ...changes }).filter(([, v]) => v && v !== 'all'));
    router.get('/dashboard/enquiries', query, { preserveState: true, preserveScroll: true, replace: true });
  };
  useEffect(() => {
    if (!typed.current) return;
    const wait = setTimeout(() => { typed.current = false; go({}); }, 300);
    return () => clearTimeout(wait);
  }, [search]);
  const clear = () => { typed.current = false; setSearch(''); go({ search: '', show: 'all' }); };
  const [answering, setAnswering] = useState(null);
  const toggle = e => router.put(`/dashboard/enquiries/${e.id}`, { is_handled: !e.is_handled }, { preserveScroll: true });
  const remove = e => { if (confirm(`Delete the question from ${e.name}?${e.isPublished ? ' It also goes from the website.' : ''}`)) router.delete(`/dashboard/enquiries/${e.id}`, { preserveScroll: true }); };
  return (
    <>
    <div className="ua-tools">
      <input type="search" className="ua-search" aria-label="Search" placeholder="Search name, phone or question" autoComplete="off" maxLength={100}
        value={search} onChange={e => { typed.current = true; setSearch(e.target.value); }} />
      <div className="tabs" role="group" aria-label="Show">{SHOW.map(([key, label]) => (
        <button key={key} type="button" className={filters.show === key ? 'active' : undefined} aria-pressed={filters.show === key} onClick={() => go({ show: key })}>{label} ({counts[key]})</button>
      ))}</div>
    </div>
    <div className="panel">
      {enquiries.data.length ? (
        <table className="d-table">
          <thead><tr><th>Received</th><th>From</th><th>Question</th><th /></tr></thead>
          <tbody>{enquiries.data.map(e => {
            const swimmer = [e.swimmer_age, e.level, e.lesson_type, e.session_length].filter(Boolean).join(' · '); // from the form before it was only a question
            return (
              <tr key={e.id} className={e.is_handled && !e.isPublished ? 'is-done' : undefined}>
                <td className="nowrap">{e.created}</td>
                <td><b>{e.name}</b><br />{e.contact}</td>
                <td className="wrap">{e.message}{swimmer && <><br /><span className="muted">{swimmer}</span></>}
                  {e.answer && <p className="qa-answer">{e.answer}</p>}
                  {e.isPublished && <span className="badge confirmed">On the website</span>}</td>
                <td className="right nowrap">
                  <button type="button" className={'d-btn small' + (e.answer ? ' ghost' : '')} onClick={() => setAnswering(e)}>{e.answer ? 'Edit answer' : 'Answer'}</button>{' '}
                  {!e.answer && <><button type="button" className="d-btn ghost small" onClick={() => toggle(e)}>{e.is_handled ? 'Mark as new' : 'Mark handled'}</button>{' '}</>}
                  <button type="button" className="d-btn ghost small danger" onClick={() => remove(e)}>Delete</button>
                </td>
              </tr>
            );
          })}</tbody>
        </table>
      ) : filters.search || filters.show !== 'all' ? <p className="muted">Nothing found. <button type="button" className="d-btn ghost small" onClick={clear}>Clear search and filters</button></p>
        : <p className="muted">No questions yet.</p>}
      <Pager links={enquiries.links} />
      {answering && <AnswerDialog enquiry={answering} onClose={() => setAnswering(null)} />}
    </div>
    </>
  );
}

Enquiries.layout = page => <DashboardLayout title="Questions">{page}</DashboardLayout>;
