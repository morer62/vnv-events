export const categories = { 'mom-kids': 'Mom & Kids', family: 'With Family', solo: 'Just for Me' };
export const baseUrl = (process.env.EXPO_PUBLIC_WATERFRONT_URL || 'https://waterfront.vnvevents.com/club').replace(/\/+$/, '');
export const activityFilter = (items, selected) => items.filter(item => selected.includes(item.category));
export function eventRsvp(event, reservation, now = Date.now() / 1000) {
  if (reservation?.checked_in_at) return { label: 'Arrival recorded' };
  if (reservation?.status === 'confirmed') return { label: 'RSVP confirmed' };
  if (reservation?.status === 'waitlist') return { label: 'On the waiting list' };
  if (reservation?.status === 'invited' && now < event.starts_at) return { label: 'Accept invitation', canReserve: true };
  if (event.method === 'free' && now < event.deadline) return { label: 'RSVP', canReserve: true };
  return { label: event.method === 'free' ? 'RSVP is closed' : 'Reservation details coming soon' };
}
export const experienceDate = seconds => new Intl.DateTimeFormat('en-US', {
  timeZone: 'America/New_York', weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit',
}).format(new Date(Number(seconds) * 1000)) + ' ET';

export function apiUrl(action, params = {}) {
  return baseUrl + '/api.php?' + new URLSearchParams({ action, ...params });
}

export async function request(action, { token, data, form, params, signal } = {}) {
  const headers = { Accept: 'application/json' };
  if (token) headers.Authorization = 'Bearer ' + token;
  if (data !== undefined) headers['Content-Type'] = 'application/json';
  const res = await fetch(apiUrl(action, params), {
    method: data === undefined && form === undefined ? 'GET' : 'POST',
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
