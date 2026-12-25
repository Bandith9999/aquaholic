import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import SiteLayout from '@/layouts/site-layout';
import { HomeNews } from '@/components/news';

const SLIDES = [
  'https://images.unsplash.com/photo-1530549387789-4c1017266635?auto=format&fit=crop&w=1800&q=80',
  'https://images.unsplash.com/photo-1560090995-01632a28895b?auto=format&fit=crop&w=1800&q=80',
  'https://images.unsplash.com/photo-1519315901367-f34ff9154487?auto=format&fit=crop&w=1800&q=80',
];

export default function Home({ news }) {
  const [slide, setSlide] = useState(0);
  useEffect(() => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const t = setInterval(() => setSlide(i => (i + 1) % SLIDES.length), 5000);
    return () => clearInterval(t);
  }, []);

  return (
    <>
      <Head title="Aquaholic Swim Club | More than swimming. A life skill." />
      <section className="hero">
        <div className="hero-slides" aria-hidden="true">
          {SLIDES.map((src, i) => <div key={src} className={"slide" + (i === slide ? " active" : "")} style={{ backgroundImage: `url('${src}')` }} />)}
        </div>
        <div className="container hero-content">
          <h1>More than swimming. <span className="hl">A life skill.</span></h1>
          <p>Build confidence, strong skills and lifelong water safety.</p>
          <div className="hero-actions"><Link className="btn btn-white" href="/book">Book a lesson</Link><Link className="btn btn-ghost" href="/programmes">Explore lessons</Link></div>
        </div>
      </section>
      <div className="facts"><div className="container"><div className="facts-grid">
        <div className="fact"><div className="fact-text"><b>All ages</b><span>Children & adults</span></div></div>
        <div className="fact"><div className="fact-text"><b>1:1 – 1:5</b><span>Coach-to-swimmer ratios</span></div></div>
        <div className="fact"><div className="fact-text"><b>30–60 min</b><span>Session lengths</span></div></div>
        <div className="fact"><div className="fact-text"><b>Water safety</b><span>Built into learning</span></div></div>
      </div></div></div>
      <section className="section why">
        <div className="container why-grid">
          <div className="why-intro">
            <div className="eyebrow">Why Aquaholic</div>
            <h2>A thoughtful approach to learning.</h2>
            <p>Support from the first enquiry to every new skill.</p>
            <Link className="btn why-cta" href="/programmes#programmes"><span className="point-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M22 14a8 8 0 0 1-8 8" /><path d="M18 11v-1a2 2 0 0 0-2-2a2 2 0 0 0-2 2" /><path d="M14 10V9a2 2 0 0 0-2-2a2 2 0 0 0-2 2v1" /><path d="M10 9.5V4a2 2 0 0 0-2-2a2 2 0 0 0-2 2v10" /><path d="M18 11a2 2 0 1 1 4 0v3a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15" /></svg></span><span>See our programmes</span></Link>
          </div>
          <ul className="why-list">
            <li className="why-item"><div className="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M8 14s1.5 2 4 2 4-2 4-2" /><path d="M9 9h.01" /><path d="M15 9h.01" /></svg></div><div><h3>Confidence first</h3><p>Comfort in the water comes first.</p></div></li>
            <li className="why-item"><div className="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m22 7-8.5 8.5-5-5L2 17" /><path d="M16 7h6v6" /></svg></div><div><h3>Progress with purpose</h3><p>Clear goals at the right pace.</p></div></li>
            <li className="why-item"><div className="why-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><circle cx="12" cy="12" r="4" /><path d="m4.93 4.93 4.24 4.24" /><path d="m14.83 9.17 4.24-4.24" /><path d="m14.83 14.83 4.24 4.24" /><path d="m9.17 14.83-4.24 4.24" /></svg></div><div><h3>Safety matters</h3><p>Water-safety awareness is part of learning.</p></div></li>
          </ul>
        </div>
      </section>
      <section className="section soft welcome">
        <div className="container welcome-grid">
          <div className="welcome-media">
            <img src="https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?auto=format&fit=crop&w=1100&q=85" alt="Sunlit swimming pool" loading="lazy" />
            <div className="welcome-badge">
              <div><b>Learn at your own pace</b><span>Every swimmer starts somewhere.</span></div>
            </div>
          </div>
          <div className="welcome-text">
            <h2>Swimming skills for <span className="hl-draw">real life.</span></h2>
            <p className="lead">Swimming is more than a sport. It is a life skill. We help swimmers of every age build confidence, technique and water safety.</p>
            <ul className="welcome-feats">
              <li><span className="wf-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="3.2" /><path d="M3 20v-1a6 6 0 0 1 12 0v1" /><circle cx="17.5" cy="9" r="2.4" /><path d="M16 14.2a4.5 4.5 0 0 1 6 4.3V20" /></svg></span><span>Lessons for children and adults</span></li>
              <li><span className="wf-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="7" r="3.2" /><path d="M6 20v-1a6 6 0 0 1 12 0v1" /><path d="M4 9.5h3M5.5 8v3M17 9.5h3M18.5 8v3" /></svg></span><span>Private and small-group options</span></li>
              <li><span className="wf-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></svg></span><span>Focus on confidence, skills and water safety</span></li>
            </ul>
          </div>
        </div>
      </section>
      
      <section className="section news"><div className="container"><div className="news-head"><div className="news-head-text"><div className="eyebrow">Club news</div><h2>What's new at Aquaholic.</h2><p>Announcements, updates and tips.</p></div><Link className="btn news-all" href="/news">View all news<span aria-hidden="true"> →</span></Link></div><HomeNews posts={news} />
      </div></section>
      <section className="section soft"><div className="container"><div className="banner"><div><div className="eyebrow">Ready to begin?</div><h2>Let's find the right lesson for you.</h2><p>Tell us about the swimmer and their goals.</p></div><div className="banner-actions"><Link className="btn btn-white" href="/contact">Make an enquiry</Link><a className="btn btn-ghost" href="https://t.me/aquaholicswimclub?text=Hi!%20I%27m%20interested%20in%20Aquaholic%20Swim%20Club!" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg>Message on Telegram</a></div></div></div></section>
    </>
  );
}

Home.layout = page => <SiteLayout>{page}</SiteLayout>;
