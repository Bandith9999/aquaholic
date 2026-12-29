import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import SiteLayout from '@/layouts/site-layout';
import { Banner, PageHero } from '@/components/page-parts';

export default function Pricing({ lessons, lengths, packageDiscounts, content }) {
  const [mode, setMode] = useState('single');
  // the saved prices and discounts are for one swimmer; the page shows them for the whole lesson
  const swimmers = l => Number(l.ratio.split(':')[1]);
  const maxSave = Math.max(0, ...Object.values(packageDiscounts)) * Math.max(0, ...lessons.map(swimmers));
  const prices = content.prices;
  const columns = lessons.length <= 4 || lessons.length % 4 === 0 ? Math.min(lessons.length, 4) : 3;

  return (
    <>
      <Head title="Pricing | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / Pricing" content={content.hero} />
      <section className="section pricing-sec"><div className="container pricing" data-mode={mode}>
      <div className="section-head center">{prices.title && <h2>{prices.title}</h2>}{prices.text && <p className="en-only">{prices.text}</p>}</div>
      <div className="price-toggle" role="group" aria-label="Show prices for">
        <button type="button" data-mode="single" aria-pressed={mode === 'single'} onClick={() => setMode('single')}>Single session</button>
        <button type="button" data-mode="pack" aria-pressed={mode === 'pack'} onClick={() => setMode('pack')}>10-session package {maxSave > 0 && <small>{'save up to $' + maxSave}</small>}</button>
      </div>
      <div className="price-cards" style={{ '--cols': columns, '--cols-tablet': Math.min(columns, 2) }}>
        {lessons.map(l => {
          const n = swimmers(l);
          return (
            <article className="pcard" key={l.id}>
              <div className="pc-head"><h3>{l.name}</h3><span className="pc-ratio">{'1 coach : ' + n + (n === 1 ? ' swimmer' : ' swimmers')}</span></div>
              <ul className="pc-rows">
                {lengths.map(len => {
                  const single = l.prices[len] * n;
                  const save = (packageDiscounts[len] || 0) * n;
                  return (
                    <li key={len}><span className="pc-len">{len + ' min'}</span>
                      <b><span className="p-single">{'$' + single}</span><span className="p-pack">{'$' + (single * 10 - save)}{save > 0 && <small>{'save $' + save}</small>}</span></b></li>
                  );
                })}
              </ul>
              <p className="pc-per">{n === 1 ? 'one swimmer' : 'total for ' + n + ' swimmers'}</p>
            </article>
          );
        })}
      </div>
      <p className="price-note">{prices.package_note && <span className="p-pack">{prices.package_note + ' '}</span>}{prices.note}</p>
      </div></section>
      <Banner content={content.banner} soft />
    </>
  );
}

Pricing.layout = page => <SiteLayout>{page}</SiteLayout>;
