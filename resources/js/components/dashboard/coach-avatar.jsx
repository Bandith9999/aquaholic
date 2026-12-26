/* Small round photo; the first letter of the name when there is no photo. */
import { CoachPhoto } from '@/components/coaches';

export function CoachAvatar({ person, className = '' }) {
  return person.photo
    ? <CoachPhoto as="span" c={person} className={'bk-avatar cal-avatar ' + className} alt="" />
    : <span className={'cal-avatar is-initial ' + className} aria-hidden="true">{person.name[0]}</span>;
}
