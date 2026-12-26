/* Social icons in the footer and the floating dock. Links come from Dashboard → Website pages → Header & footer;
   a network without a link is left out. */
import { FacebookIcon, InstagramIcon, TelegramIcon, TikTokIcon } from '@/components/icons';
import { telegramHi } from '@/lib/site';

const NETWORKS = [
  ['facebook', 'Facebook', 'sd-fb', FacebookIcon],
  ['instagram', 'Instagram', 'sd-ig', InstagramIcon],
  ['tiktok', 'TikTok', 'sd-tt', TikTokIcon],
  ['telegram', 'Telegram', 'sd-tg', TelegramIcon],
];

export const activeNetworks = social => NETWORKS.filter(([key]) => social[key]);

export function SocialLinks({ social, dock = false }) {
  return activeNetworks(social).map(([key, name, dockClass, Icon], i) => (
    <a key={key} href={key === 'telegram' ? telegramHi() : social[key]} target="_blank" rel="noopener" aria-label={'Aquaholic on ' + name}
      {...(dock ? { className: dockClass, 'data-label': name, style: { '--i': i } } : {})}><Icon /></a>
  ));
}
