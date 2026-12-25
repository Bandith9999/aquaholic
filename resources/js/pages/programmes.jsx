import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { Banner, PageHero, asLines } from '@/components/page-parts';

/* Icons repeat in order when more tips are added in the dashboard */
const TIP_ICONS = [
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="M9 12h6M9 16h4" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="M12 8v4M12 16h.01" /></svg></>,
];
const anchor = title => String(title).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
const Checklist = ({ items }) => (asLines(items).length ? <ul className="checklist">{asLines(items).map((item, i) => <li key={i}>{item}</li>)}</ul> : null);

export default function Programmes({ content }) {
  const { hero, programmes, formats, lengths, safety, banner } = content;
  return (
    <>
      <Head title="Swimming Programmes | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / Programmes" content={hero} />
      <section className="section soft" id="programmes"><div className="container"><div className="section-head center">{programmes.eyebrow && <div className="eyebrow">{programmes.eyebrow}</div>}{programmes.title && <h2>{programmes.title}</h2>}</div><div className="programme-grid">
        {programmes.items.map((item, i) => (
          <article className="programme" id={anchor(item.title) || undefined} key={i}>
            <div className="programme-head"><span className="programme-num">{i + 1}</span><div><h3>{item.title}</h3>{item.audience && <p className="programme-for">{item.audience}</p>}</div></div>
            {item.text && <p>{item.text}</p>}
            {item.label && <p className="programme-label">{item.label}</p>}
            <Checklist items={item.points} />
            {item.goal && <div className="programme-goal"><b>Goal</b><p>{item.goal}</p></div>}
          </article>
        ))}
      </div></div></section>
      <section className="section" id="formats"><div className="container"><div className="section-head center">{formats.eyebrow && <div className="eyebrow">{formats.eyebrow}</div>}{formats.title && <h2>{formats.title}</h2>}{formats.text && <p>{formats.text}</p>}</div><div className="cards">
        {formats.items.map((item, i) => (
          <article className="card" key={i}>
            <div className="card-media">{item.image && <img src={item.image} alt="" />}{item.tag && <span className="tag">{item.tag}</span>}</div>
            <div className="card-body"><h3>{item.title}</h3>{item.text && <p>{item.text}</p>}<Checklist items={item.points} /></div>
          </article>
        ))}
      </div></div></section>
      <section className="section soft"><div className="container split"><div>
        {lengths.eyebrow && <div className="eyebrow">{lengths.eyebrow}</div>}
        {lengths.title && <h2 className="h-oneline">{lengths.title}</h2>}
        {lengths.text && <p>{lengths.text}</p>}
        <Checklist items={lengths.points} />
        {lengths.note && <p>{lengths.note}</p>}
        {lengths.button && <Link className="btn" href="/pricing">{lengths.button}</Link>}
      </div><div className="photo-stack">{lengths.image && <img src={lengths.image} alt="" />}</div></div></section>
      <section className="section" id="safety"><div className="container split"><div>
        {safety.eyebrow && <div className="eyebrow">{safety.eyebrow}</div>}
        {safety.title && <h2>{safety.title}</h2>}
        {safety.text && <p>{safety.text}</p>}
        {safety.tips.length > 0 && <ul className="safety-tips">{safety.tips.map((tip, i) => <li key={i}><span className="st-icon">{TIP_ICONS[i % TIP_ICONS.length]}</span><span>{tip}</span></li>)}</ul>}
        {safety.note && <p className="safety-note">{safety.note}</p>}
      </div><div className="photo-stack">{safety.image && <img src={safety.image} alt="" />}</div></div></section>
      <Banner content={banner} />
    </>
  );
}

Programmes.layout = page => <SiteLayout>{page}</SiteLayout>;
