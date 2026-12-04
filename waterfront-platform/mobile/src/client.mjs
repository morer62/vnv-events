export const categories = { 'mom-kids': 'Mom & Kids', family: 'With Family', solo: 'Just for Me' };
export const baseUrl = (process.env.EXPO_PUBLIC_WATERFRONT_URL || 'https://waterfront.vnvevents.com/club').replace(/\/+$/, '');
export const activityFilter = (items, selected) => items.filter(item => selected.includes(item.category));
export const experienceDate = seconds => new Intl.DateTimeFormat('en-US', {
  timeZone: 'America/New_York', weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit',
}).format(new Date(Number(seconds) * 1000)) + ' ET';

export function apiUrl(action) {
  return baseUrl + '/api.php?action=' + encodeURIComponent(action);
}

export async function request(action, { token, data, signal } = {}) {
  const headers = { Accept: 'application/json' };
  if (token) headers.Authorization = 'Bearer ' + token;
  if (data !== undefined) headers['Content-Type'] = 'application/json';
  const res = await fetch(apiUrl(action), {
    method: data === undefined ? 'GET' : 'POST',
    headers,
    body: data === undefined ? undefined : JSON.stringify(data),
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
