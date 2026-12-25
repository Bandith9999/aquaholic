import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { Banner, PageHero } from '@/components/page-parts';

/* Icons repeat in order when more points are added in the dashboard */
const MISSION_ICONS = [
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M8 14s1.5 2 4 2 4-2 4-2" /><path d="M9 9h.01" /><path d="M15 9h.01" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m22 7-8.5 8.5-5-5L2 17" /><path d="M16 7h6v6" /></svg></>,
  <><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><circle cx="12" cy="12" r="4" /><path d="m4.93 4.93 4.24 4.24" /><path d="m14.83 9.17 4.24-4.24" /><path d="m14.83 14.83 4.24 4.24" /><path d="m9.17 14.83-4.24 4.24" /></svg></>,
];

export default function About({ content }) {
  const { hero, story, mission, banner } = content;
  return (
    <>
      <Head title="About Aquaholic | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / About" content={hero} />
      <section className="section">
        <div className="container welcome-grid reverse">
          <div className="welcome-text">
            {story.eyebrow && <div className="eyebrow">{story.eyebrow}</div>}
            <h2>{story.title}{story.title && story.highlight && ' '}{story.highlight && <span className="h2-accent">{story.highlight}</span>}</h2>
            {story.text && <p className="lead">{story.text}</p>}
            {story.points.length > 0 && <ul className="welcome-points">{story.points.map((point, i) => <li key={i}>{point}</li>)}</ul>}
            <div className="welcome-actions">
              {story.button && <Link className="btn" href="/programmes">{story.button}</Link>}
              {story.link && <Link className="text-link" href="/programmes#programmes">{story.link} <span aria-hidden="true">→</span></Link>}
            </div>
          </div>
          <div className="welcome-media">
            {story.image && <img src={story.image} alt="" loading="lazy" />}
            {(story.badge_title || story.badge_text) && (
              <div className="welcome-badge">
                <div className="welcome-badge-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" /></svg></div>
                <div><b>{story.badge_title}</b><span>{story.badge_text}</span></div>
              </div>
            )}
          </div>
        </div>
      </section>
      <section className="section soft"><div className="container"><div className="section-head center">{mission.eyebrow && <div className="eyebrow">{mission.eyebrow}</div>}{mission.title && <h2>{mission.title}</h2>}</div><div className="feature-grid mission-grid">
        {mission.points.map((point, i) => <div className="feature" key={i}><div className="feature-icon">{MISSION_ICONS[i % MISSION_ICONS.length]}</div><h3>{point}</h3></div>)}
      </div></div></section>
      <Banner content={banner} href="/coaches" />
    </>
  );
}

About.layout = page => <SiteLayout>{page}</SiteLayout>;
