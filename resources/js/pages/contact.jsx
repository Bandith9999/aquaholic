import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { hasTelegram, postJson, telegramHi, telegramName } from '@/lib/site';
import { CheckIcon } from '@/components/icons';
import { asLines } from '@/components/page-parts';
import SiteLayout from '@/layouts/site-layout';
import { PageHero } from '@/components/page-parts';

const TYPED = 'aqua-question'; // what a visitor wrote, kept while they sign in
const FIRST = 6; // community questions shown before "Show all questions"
const NOTICE = {
  wait: 'Too many tries. Please try again later.',
  failed: 'Your question could not be sent. Please try again.',
};

/* shown after a question is sent */
function SentDialog({ onClose }) {
  const ref = useRef(null);
  useEffect(() => { ref.current.showModal(); }, []);
  return (
    <dialog ref={ref} className="bd q-sent" aria-labelledby="q-sent-title" aria-describedby="q-sent-text" onClose={onClose} onClick={e => { if (e.target === ref.current) ref.current.close(); }}>
      <div className="bd-body">
        <span className="q-sent-icon"><CheckIcon /></span>
        <h2 id="q-sent-title">Your question is submitted</h2>
        <p id="q-sent-text">Our team will review and answer it. Thank you!</p>
        <button type="button" className="d-btn" onClick={() => ref.current.close()}>OK</button>
      </div>
    </dialog>
  );
}

/* Questions an admin answered and published; who asked is not shown. */
function CommunityQuestions({ questions }) {
  const [showsAll, setShowsAll] = useState(false);
  return (
    <section className="section cq-sec"><div className="container">
      <h2>Community questions</h2>
      <div className="cq-list">{(showsAll ? questions : questions.slice(0, FIRST)).map(q => (
        <details key={q.id} data-no-i18n><summary><span>{q.question}</span></summary><p>{q.answer}</p></details>
      ))}</div>
      {!showsAll && questions.length > FIRST && <button type="button" className="d-btn" onClick={() => setShowsAll(true)}>Show all questions</button>}
    </div></section>
  );
}

export default function Contact({ content, questions }) {
  const [message, setMessage] = useState('');
  const [status, setStatus] = useState(null); // 'sending', 'sent' or 'failed'
  const side = content.side;
  const { props } = usePage();
  const location = props.site?.content?.contact?.location;
  const customer = props.account?.customer; // anyone can write a question; sending it asks them to sign in
  const telegram = hasTelegram();
  const formRef = useRef(null);
  const signIn = () => {
    sessionStorage.setItem(TYPED, message);
    router.visit('/sign-in?next=/contact');
  };
  useEffect(() => {
    const typed = sessionStorage.getItem(TYPED);
    if (!typed) return;
    setMessage(typed);
    if (!customer) return;
    sessionStorage.removeItem(TYPED);
    const wait = setTimeout(() => formRef.current?.scrollIntoView({ block: 'center' }), 100); // after the page's own scroll to the top
    return () => clearTimeout(wait);
  }, []);
  const send = e => {
    e.preventDefault();
    if (!customer) return signIn();
    setStatus('sending');
    postJson('/enquiries', { message }).then(r => {
      if (r.status === 401) return signIn(); // signed out meanwhile, e.g. in another tab
      setStatus(r.ok ? 'sent' : r.status === 429 ? 'wait' : 'failed');
      if (r.ok) setMessage('');
    }).catch(() => setStatus('failed'));
  };

  return (
    <>
      <Head title="Contact | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / Contact" content={content.hero} />
      <section className="section contact-sec"><div className="container contact-layout">
      <div className="contact-side">
      {side.eyebrow && <div className="eyebrow">{side.eyebrow}</div>}{side.title && <h2 className="h-oneline">{side.title}</h2>}
      {telegram && <a className="contact-card cc-link" href={telegramHi()} target="_blank" rel="noopener"><span className="cc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg></span><span className="cc-text"><small>Telegram</small><b>{telegramName()}</b></span><span className="cc-go" aria-hidden="true">↗</span></a>}
      <div className="contact-card"><span className="cc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" /></svg></span><span className="cc-text"><small>Location</small><b>{location}</b></span></div>
      {asLines(side.steps).length > 0 && <div className="contact-steps">{side.steps_title && <h3>{side.steps_title}</h3>}<ol>{asLines(side.steps).map((step, i) => <li key={i}><b>{step}</b></li>)}</ol></div>}
      </div>
      <form ref={formRef} className="form-card enquiry" onSubmit={send}>
      <div className="form-head"><span className="fh-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /><path d="M8 9h8M8 13h5" /></svg></span><h3>{side.form_title}</h3></div>
      <div className="field"><label htmlFor="message">Your question</label><textarea id="message" rows="6" maxLength={2000} required placeholder="What would you like to know?" value={message} onChange={e => { setMessage(e.target.value); setStatus(null); }}></textarea></div>
      <div className="form-foot"><button className="btn" type="submit" disabled={status === 'sending'}>Send question</button><p className="notice" role="status">{NOTICE[status] || 'We may show it below with our answer, never with your name.'}</p></div>
      </form></div></section>
      {status === 'sent' && <SentDialog onClose={() => setStatus(null)} />}
      {questions.length > 0 && <CommunityQuestions questions={questions} />}
    </>
  );
}

Contact.layout = page => <SiteLayout>{page}</SiteLayout>;
