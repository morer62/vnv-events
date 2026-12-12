export const categories = { 'mom-kids': 'Mom & Kids', family: 'With Family', solo: 'Just for Me' };
export const baseUrl = (process.env.EXPO_PUBLIC_WATERFRONT_URL || 'https://waterfront.vnvevents.com/club').replace(/\/+$/, '');
export const activityFilter = (items, selected) => items.filter(item => selected.includes(item.category));
export function tabsForRole(role, hasMemories = false) {
  if (role === 'admin') return ['Home','Experiences','Partners','Members','Check-in','Profile'];
  if (role === 'staff') return ['Home','Experiences','Check-in','Profile'];
  return ['Home','Discover','My Events', ...(hasMemories ? ['Memories'] : []), 'Profile'];
}
export function eventRsvp(event, reservation, now = Date.now() / 1000) {
  if (reservation?.checked_in_at) return { label: 'Arrival recorded' };
  if (reservation?.status === 'confirmed') return { label: Number(reservation.complimentary) ? 'Complimentary ticket confirmed' : 'RSVP confirmed' };
  if (reservation?.status === 'waitlist') return { label: 'On the waiting list' };
  if (reservation?.status === 'invited' && now < event.starts_at) return { label: 'Accept invitation', canReserve: true };
  if (event.method === 'free' && now < event.deadline) return { label: 'RSVP', canReserve: true };
  return { label: event.method === 'free' ? 'RSVP is closed' : event.method === 'manual' ? 'Complimentary tickets are issued by the club team.' : 'Reservation details coming soon' };
}
export const experienceDate = seconds => new Intl.DateTimeFormat('en-US', {
  timeZone: 'America/New_York', weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit',
}).format(new Date(Number(seconds) * 1000)) + ' ET';
export const profileDate = seconds => new Intl.DateTimeFormat('en-US', {
  timeZone:'America/New_York', month:'short', day:'numeric', year:'numeric',
}).format(new Date(Number(seconds) * 1000));
export const profileInitials = name => ([...String(name ?? '').matchAll(/(?:^|[\s-])(\p{L})/gu)]
  .slice(0,2).map(part=>part[1]).join('').toUpperCase() || 'WM');
export function easternInput(seconds) {
  const parts = Object.fromEntries(new Intl.DateTimeFormat('en-US', {
    timeZone:'America/New_York', year:'numeric', month:'2-digit', day:'2-digit', hour:'2-digit', minute:'2-digit', hourCycle:'h23',
  }).formatToParts(new Date(Number(seconds) * 1000)).map(part => [part.type, part.value]));
  return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

export function apiUrl(action, params = {}) {
  return baseUrl + '/api.php?' + new URLSearchParams({ action, ...params });
}

export async function request(action, { token, data, form, params, signal } = {}) {
  const headers = { Accept: 'application/json' };
  if (token) {
    headers.Authorization = 'Bearer ' + token;
    headers['X-Waterfront-Session'] = 'Bearer ' + token;
  }
  if (data !== undefined) headers['Content-Type'] = 'application/json';
  const res = await fetch(apiUrl(action, params), {
    method: data === undefined && form === undefined ? 'GET' : 'POST',
    cache: 'no-store',
    headers,
    body: form ?? (data === undefined ? undefined : JSON.stringify(data)),
    signal,
  });
  const result = await res.json().catch(() => ({}));
  if (!res.ok) {
    const error = new Error(result.message || 'The club is temporarily unavailable. Please try again.');
    error.status = res.status;
    throw error;
  }
  if (!res.headers.get('content-type')?.includes('application/json')) {
    throw new Error('The club is temporarily unavailable. Please try again.');
  }
  return result;
}
