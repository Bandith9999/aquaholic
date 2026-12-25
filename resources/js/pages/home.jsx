import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import SiteLayout from '@/layouts/site-layout';
import { HomeNews } from '@/components/news';
import { Banner } from '@/components/page-parts';

/* Icons repeat in order when more items are added in the dashboard */
const WHY_ICONS = [
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M8 14s1.5 2 4 2 4-2 4-2" /><path d="M9 9h.01" /><path d="M15 9h.01" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m22 7-8.5 8.5-5-5L2 17" /><path d="M16 7h6v6" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><circle cx="12" cy="12" r="4" /><path d="m4.93 4.93 4.24 4.24" /><path d="m14.83 9.17 4.24-4.24" /><path d="m14.83 14.83 4.24 4.24" /><path d="m9.17 14.83-4.24 4.24" /></svg></>,
];
const POINT_ICONS = [
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="3.2" /><path d="M3 20v-1a6 6 0 0 1 12 0v1" /><circle cx="17.5" cy="9" r="2.4" /><path d="M16 14.2a4.5 4.5 0 0 1 6 4.3V20" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="7" r="3.2" /><path d="M6 20v-1a6 6 0 0 1 12 0v1" /><path d="M4 9.5h3M5.5 8v3M17 9.5h3M18.5 8v3" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></svg></>,
];

export default function Home({ news, content }) {
  const { hero, facts, why, welcome, news: newsHead, banner } = content;
  const slides = hero.slides;
  const [slide, setSlide] = useState(0);
  useEffect(() => {
    if (slides.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const t = setInterval(() => setSlide(i => (i + 1) % slides.length), 5000);
    return () => clearInterval(t);
  }, [slides.length]);

  return (
    <>
      <Head title="Aquaholic Swim Club | More than swimming. A life skill." />
      <section className="hero">
        <div className="hero-slides" aria-hidden="true">
          {slides.map((src, i) => <div key={src + i} className={"slide" + (i === slide % slides.length ? " active" : "")} style={{ backgroundImage: `url('${src}')` }} />)}
        </div>
        <div className="container hero-content">
          <h1>{hero.title}{hero.title && hero.highlight && ' '}{hero.highlight && <span className="hl">{hero.highlight}</span>}</h1>
          {hero.text && <p>{hero.text}</p>}
          <div className="hero-actions">
            {hero.button && <Link className="btn btn-white" href="/book">{hero.button}</Link>}
            {hero.second_button && <Link className="btn btn-ghost" href="/programmes">{hero.second_button}</Link>}
          </div>
        </div>
      </section>
      {facts.items.length > 0 && (
        <div className="facts"><div className="container"><div className="facts-grid">
          {facts.items.map((f, i) => <div className="fact" key={i}><div className="fact-text"><b>{f.title}</b><span>{f.text}</span></div></div>)}
        </div></div></div>
      )}
      <section className="section why">
        <div className="container why-grid">
          <div className="why-intro">
            {why.eyebrow && <div className="eyebrow">{why.eyebrow}</div>}
            {why.title && <h2>{why.title}</h2>}
            {why.text && <p>{why.text}</p>}
            {why.button && <Link className="btn why-cta" href="/programmes#programmes"><span className="point-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M22 14a8 8 0 0 1-8 8" /><path d="M18 11v-1a2 2 0 0 0-2-2a2 2 0 0 0-2 2" /><path d="M14 10V9a2 2 0 0 0-2-2a2 2 0 0 0-2 2v1" /><path d="M10 9.5V4a2 2 0 0 0-2-2a2 2 0 0 0-2 2v10" /><path d="M18 11a2 2 0 1 1 4 0v3a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15" /></svg></span><span>{why.button}</span></Link>}
          </div>
          <ul className="why-list">
            {why.items.map((item, i) => (
              <li className="why-item" key={i}><div className="why-icon">{WHY_ICONS[i % WHY_ICONS.length]}</div><div><h3>{item.title}</h3><p>{item.text}</p></div></li>
            ))}
          </ul>
        </div>
      </section>
      <section className="section soft welcome">
        <div className="container welcome-grid">
          <div className="welcome-media">
            {welcome.image && <img src={welcome.image} alt="" loading="lazy" />}
            {(welcome.badge_title || welcome.badge_text) && (
              <div className="welcome-badge">
                <div><b>{welcome.badge_title}</b><span>{welcome.badge_text}</span></div>
              </div>
            )}
          </div>
          <div className="welcome-text">
            <h2>{welcome.title}{welcome.title && welcome.highlight && ' '}{welcome.highlight && <span className="hl-draw">{welcome.highlight}</span>}</h2>
            {welcome.text && <p className="lead">{welcome.text}</p>}
            <ul className="welcome-feats">
              {welcome.points.map((point, i) => <li key={i}><span className="wf-icon">{POINT_ICONS[i % POINT_ICONS.length]}</span><span>{point}</span></li>)}
            </ul>
          </div>
        </div>
      </section>

      <section className="section news"><div className="container"><div className="news-head"><div className="news-head-text">{newsHead.eyebrow && <div className="eyebrow">{newsHead.eyebrow}</div>}{newsHead.title && <h2>{newsHead.title}</h2>}{newsHead.text && <p>{newsHead.text}</p>}</div>{newsHead.button && <Link className="btn news-all" href="/news">{newsHead.button}<span aria-hidden="true"> →</span></Link>}</div><HomeNews posts={news} />
      </div></section>
      <Banner content={banner} soft />
    </>
  );
}

Home.layout = page => <SiteLayout>{page}</SiteLayout>;
