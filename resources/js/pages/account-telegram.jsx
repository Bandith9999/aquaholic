import { Head, Link } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { TelegramIcon } from '@/components/icons';
import { useTelegramConnect } from '@/components/telegram-card';

/* Once after signing up: connect the club's Telegram bot, or skip. */
export default function AccountTelegram({ telegram, next }) {
  const { isWaiting, link } = useTelegramConnect(telegram.isConnected);
  return (
    <section className="section acc-sec">
      <Head title="Get lesson messages | Aquaholic Swim Club" />
      <div className="acc-card acc-offer">
        <TelegramIcon />
        <h1>Get lesson messages on Telegram</h1>
        <p role="status">{telegram.isConnected ? 'Connected' : isWaiting ? 'Press START in Telegram to finish.' : 'Confirmations, reminders and changes.'}</p>
        {telegram.isConnected
          ? <Link className="d-btn" href={next}>Continue</Link>
          : <>{link('d-btn')}<Link className="acc-skip" href={next}>Skip for now</Link></>}
      </div>
    </section>
  );
}

AccountTelegram.layout = page => <SiteLayout>{page}</SiteLayout>;
