/* A user's Google or Telegram picture, or the first letter of their name when there is none (or it does not load). */
import { useState } from 'react';

export function UserAvatar({ user, small }) {
  const [failed, setFailed] = useState(null);
  return (
    <span className={'own-avatar' + (small ? ' small' : '')} aria-hidden="true">
      {user.photo && failed !== user.photo
        ? <img src={user.photo} alt="" loading="lazy" referrerPolicy="no-referrer" onError={() => setFailed(user.photo)} />
        : user.name[0]}
    </span>
  );
}
