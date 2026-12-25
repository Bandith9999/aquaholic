import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';

export default function About() {
  return (
    <>
      <Head title="About Aquaholic | Aquaholic Swim Club" />
      <section className="page-hero"><div className="container"><div className="breadcrumbs">Aquaholic / About</div><h1>A swim club built around confidence.</h1><p>Swimming is a skill worth learning at every age.</p></div></section>
      <section className="section">
        <div className="container welcome-grid reverse">
          <div className="welcome-text">
            <div className="eyebrow">Our story</div>
            <h2>More than a lesson. <span className="h2-accent">A positive learning experience.</span></h2>
            <p className="lead">A team-based club that makes lessons easier to access, from first water confidence to stronger technique.</p>
            <ul className="welcome-points">
              <li>Thoughtful instruction</li>
              <li>Steady progress</li>
              <li>Safety around water</li>
            </ul>
            <div className="welcome-actions">
              <Link className="btn" href="/programmes">Explore lessons</Link>
              <Link className="text-link" href="/programmes#programmes">See our programmes <span aria-hidden="true">→</span></Link>
            </div>
          </div>
          <div className="welcome-media">
            <img src="https://images.unsplash.com/photo-1500375592092-40eb2168fd21?auto=format&fit=crop&w=1100&q=85" alt="Blue water and gentle waves" loading="lazy" />
            <div className="welcome-badge">
              <div className="welcome-badge-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" /></svg></div>
              <div><b>Based in Phnom Penh</b><span>A growing team of coaches</span></div>
            </div>
          </div>
        </div>
      </section>
      <section className="section soft"><div className="container"><div className="section-head center"><div className="eyebrow">Our mission</div><h2>Help more people feel at home in the water.</h2></div><div className="feature-grid mission-grid"><div className="feature"><div className="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M8 14s1.5 2 4 2 4-2 4-2" /><path d="M9 9h.01" /><path d="M15 9h.01" /></svg></div><h3>Build confidence</h3></div><div className="feature"><div className="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m22 7-8.5 8.5-5-5L2 17" /><path d="M16 7h6v6" /></svg></div><h3>Develop ability</h3></div><div className="feature"><div className="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><circle cx="12" cy="12" r="4" /><path d="m4.93 4.93 4.24 4.24" /><path d="m14.83 9.17 4.24-4.24" /><path d="m14.83 14.83 4.24 4.24" /><path d="m9.17 14.83-4.24 4.24" /></svg></div><h3>Promote awareness</h3></div></div></div></section>
      <section className="section"><div className="container"><div className="banner"><div><div className="eyebrow">Meet the team</div><h2>Get to know the people behind Aquaholic.</h2></div><div className="banner-actions"><Link className="btn btn-white" href="/coaches">Meet our coaches</Link><a className="btn btn-ghost" href="https://t.me/aquaholicswimclub?text=Hi!%20I%27m%20interested%20in%20Aquaholic%20Swim%20Club!" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg>Message on Telegram</a></div></div></div></section>
    </>
  );
}

About.layout = page => <SiteLayout>{page}</SiteLayout>;
