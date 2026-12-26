/* A lesson's location: plain text, a Google Maps link, or both ("Olympic pool https://maps.app.goo.gl/…").
   Swimmers can type it on the website, so only Google Maps addresses become links. */
import { PinIcon } from '@/components/icons';

const MAP_LINK = /https:\/\/(?:maps\.app\.goo\.gl\/|goo\.gl\/maps\/|(?:www\.)?google\.(?:com|[a-z]{2}|com?\.[a-z]{2})\/maps|maps\.google\.(?:com|[a-z]{2}|com?\.[a-z]{2})\/)\S*/i;

export function splitPlace(location) {
  const link = location?.match(MAP_LINK)?.[0] || '';
  return { link, text: (location || '').replace(link, '').trim() };
}

export function Place({ location, empty = <span className="muted">—</span> }) {
  const { link, text } = splitPlace(location);
  if (!link && !text) return empty;
  return (
    <>
      {text}{link && text && <br />}
      {link && <a className="map-link" href={link} target="_blank" rel="noopener noreferrer"><PinIcon />Open map</a>}
    </>
  );
}
