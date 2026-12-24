import { baseUrl } from './client.mjs';

export const panelUrl = baseUrl + '/index.php';
export const homeUrl = panelUrl + '?view=home';
export const shortcuts = {
  home:['Home','home-outline'], users:['Users','people-outline'], membership:['Requests','mail-outline'],
  events:['Experiences','calendar-outline'], crm:['CRM','briefcase-outline'],
  community:['Community','people-outline'], profile:['Membership','card-outline'],
  experiences:['Experiences','compass-outline'], week:['This Week','calendar-outline'],
  'hosted-experiences':['Hosted','calendar-outline'],
};

export function panelSource(token) {
  if (!/^https:\/\//.test(panelUrl) && !/^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?\//.test(panelUrl)) {
    throw new Error('Secure connection required.');
  }
  return {uri:homeUrl, headers:{
    Authorization:'Bearer ' + token, 'X-Waterfront-Session':'Bearer ' + token, 'X-Waterfront-Panel':'1',
  }};
}

export function destination(url) {
  const absolute = String(url).split(/[?#]/)[0];
  if (absolute === panelUrl && !/[?&]view=membership-pdf(?:&|$)/.test(url)) return 'panel';
  if (/^(https:\/\/|mailto:|tel:)/i.test(url) && absolute !== panelUrl) return 'external';
  return 'blocked';
}

export function panelTabs(message) {
  let links;
  try { links = JSON.parse(message); } catch { return []; }
  if (!links || links.home !== '?view=home') return [];
  return Object.entries(links).filter(([key, href]) => Object.hasOwn(shortcuts,key)
    && typeof href === 'string' && /^\?view=[a-z-]+(?:&section=[a-z-]+)?(?:#[a-z-]+)?$/.test(href))
    .map(([key,href]) => ({key,href,label:key==='profile' && !links.week && !links['hosted-experiences']
      ? 'Profile & Membership' : shortcuts[key][0],icon:shortcuts[key][1]}));
}
