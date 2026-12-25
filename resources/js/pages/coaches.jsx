import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { CoachGrid } from '@/components/coaches';

export default function Coaches({ coaches }) {
  return (
    <>
      <Head title="Our Coaches | Aquaholic Swim Club" />
      <section className="page-hero"><div className="container"><div className="breadcrumbs">Aquaholic / Coaches</div><h1>A team behind every swimmer.</h1><p>Meet the coaches of Aquaholic.</p></div></section>
      <section className="section coaches-sec"><div className="container">
      <CoachGrid coaches={coaches} />
      
      </div></section>
      <section className="section soft"><div className="container"><div className="banner"><div><div className="eyebrow">Work with our team</div><h2>We'll help you find the right coach.</h2></div><div className="banner-actions"><Link className="btn btn-white" href="/contact">Contact Aquaholic</Link><a className="btn btn-ghost" href="https://t.me/aquaholicswimclub?text=Hi!%20I%27m%20interested%20in%20Aquaholic%20Swim%20Club!" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg>Message on Telegram</a></div></div></div></section>
    </>
  );
}

Coaches.layout = page => <SiteLayout>{page}</SiteLayout>;
