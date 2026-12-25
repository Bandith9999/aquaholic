import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { NewsArchive } from '@/components/news';

export default function News({ posts }) {
  return (
    <>
      <Head title="Club News | Aquaholic Swim Club" />
      <section className="page-hero news-hero"><div className="container"><div className="breadcrumbs">Aquaholic / News</div><h1>Aquaholic's News</h1><p>Announcements, club updates and helpful tips for swimmers and families.</p></div></section>
      <section className="section news-archive"><div className="container">
        <NewsArchive posts={posts} />
        
      </div></section>
      <section className="section soft"><div className="container"><div className="banner"><div><div className="eyebrow">Ready to begin?</div><h2>Let's find the right lesson for you.</h2><p>Tell us about the swimmer and their goals.</p></div><div className="banner-actions"><Link className="btn btn-white" href="/contact">Make an enquiry</Link><a className="btn btn-ghost" href="https://t.me/aquaholicswimclub?text=Hi!%20I%27m%20interested%20in%20Aquaholic%20Swim%20Club!" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg>Message on Telegram</a></div></div></div></section>
    </>
  );
}

News.layout = page => <SiteLayout>{page}</SiteLayout>;
