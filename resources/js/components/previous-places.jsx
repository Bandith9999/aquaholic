/* Where the earlier lessons of this family were (Booking::previousPlaces): tap one to fill in the location, then edit it if needed. */
import { splitPlace } from '@/components/dashboard/place';

export function PreviousPlaces({ places, onPick }) {
  if (!places?.length) return null;
  return (
    <div className="prev-places" role="group" aria-label="Previous location">
      <small>Previous location</small>
      {places.map(({ location, name }) => {
        const label = [splitPlace(location).text, name].filter(Boolean).join(' · ');
        return <button key={location} type="button" title={location} data-no-i18n={label ? true : undefined} onClick={() => onPick(location)}>{label || 'Google Maps link'}</button>;
      })}
    </div>
  );
}
