/* Parts shared by the public pages; their text comes from Dashboard → Website pages */
import { Link } from '@inertiajs/react';
import { TelegramIcon } from '@/components/icons';
import { hasTelegram, telegramHi } from '@/lib/site';

/* Blue band at the top of each inner page */
export function PageHero({ crumb, content, className = '' }) {
  return (
    <section className={'page-hero' + (className ? ' ' + className : '')}>
      <div className="container">
        <div className="breadcrumbs">{crumb}</div>
        {content.title && <h1>{content.title}</h1>}
        {content.text && <p>{content.text}</p>}
      </div>
    </section>
  );
}

/* Call-to-action banner at the bottom of a page */
export function Banner({ content, href = '/contact', soft = false }) {
  return (
    <section className={'section' + (soft ? ' soft' : '')}><div className="container"><div className="banner">
      <div>
        {content.eyebrow && <div className="eyebrow">{content.eyebrow}</div>}
        {content.title && <h2>{content.title}</h2>}
        {content.text && <p>{content.text}</p>}
      </div>
      <div className="banner-actions">
        {content.button && <Link className="btn btn-white" href={href}>{content.button}</Link>}
        {content.telegram_button && hasTelegram() && <a className="btn btn-ghost" href={telegramHi()} target="_blank" rel="noopener"><TelegramIcon />{content.telegram_button}</a>}
      </div>
    </div></div></section>
  );
}

/* Split text into lines for lists edited as "one per line" */
export const asLines = value => (Array.isArray(value) ? value : String(value || '').split('\n')).map(s => s.trim()).filter(Boolean);
