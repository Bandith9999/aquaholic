import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import SiteLayout from '@/layouts/site-layout';

export default function Pricing({ lessons, lengths, packageDiscounts }) {
  const [mode, setMode] = useState('single');
  const maxSave = Math.max(0, ...Object.values(packageDiscounts));

  return (
    <>
      <Head title="Pricing | Aquaholic Swim Club" />
      <section className="page-hero"><div className="container"><div className="breadcrumbs">Aquaholic / Pricing</div><h1>Clear options for your swimming goals.</h1><p>Pick a session length and group size. Prices in US dollars.</p></div></section>
      <section className="section pricing-sec"><div className="container pricing" data-mode={mode}>
      <div className="section-head center"><h2>Lesson prices</h2><p className="en-only">Per swimmer, in US dollars.</p></div>
      <div className="price-toggle" role="group" aria-label="Show prices for">
        <button type="button" data-mode="single" aria-pressed={mode === 'single'} onClick={() => setMode('single')}>Single session</button>
        <button type="button" data-mode="pack" aria-pressed={mode === 'pack'} onClick={() => setMode('pack')}>10-session package <small>{'save up to $' + maxSave}</small></button>
      </div>
      <div className="price-cards">
        {lessons.map(l => {
          const n = Number(l.ratio.split(':')[1]);
          return (
            <article className="pcard" key={l.id}>
              <div className="pc-head"><h3>{l.name}</h3><span className="pc-ratio">{'1 coach : ' + n + (n === 1 ? ' swimmer' : ' swimmers')}</span></div>
              <ul className="pc-rows">
                {lengths.map(len => {
                  const single = l.prices[len];
                  const save = packageDiscounts[len] || 0;
                  return (
                    <li key={len}><span className="pc-len">{len + ' min'}</span>
                      <b><span className="p-single">{'$' + single}</span><span className="p-pack">{'$' + (single * 10 - save)}<small>{'save $' + save}</small></span></b></li>
                  );
                })}
              </ul>
              <p className="pc-per">{n === 1 ? 'one swimmer' : 'per swimmer'}</p>
            </article>
          );
        })}
      </div>
      <p className="price-note"><span className="p-pack">Packages are valid for three months. </span>Coach, pool and group are confirmed before you buy. Venue fees may vary.</p>
      </div></section>
      <section className="section soft"><div className="container"><div className="banner"><div><div className="eyebrow">Need help choosing?</div><h2>Ask us which option suits your swimmer.</h2></div><div className="banner-actions"><Link className="btn btn-white" href="/contact">Ask about pricing</Link><a className="btn btn-ghost" href="https://t.me/aquaholicswimclub?text=Hi!%20I%27m%20interested%20in%20Aquaholic%20Swim%20Club!" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg>Message on Telegram</a></div></div></div></section>
    </>
  );
}

Pricing.layout = page => <SiteLayout>{page}</SiteLayout>;
