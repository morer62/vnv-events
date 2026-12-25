import { baseUrl } from './client.mjs';

export const panelUrl = baseUrl + '/index.php';
export const homeUrl = panelUrl + '?view=home';
const panelOrigin = panelUrl.match(/^https?:\/\/[^/?#]+/)?.[0];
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

// Android's WebMessageListener reports the origin, not the page URL. This
// exception is for the message bridge only; navigation still requires index.php.
export function isPanelMessage(source, currentPage, platform) {
  if (typeof source !== 'string' || destination(currentPage) !== 'panel') return false;
  if (destination(source) === 'panel') return true;
  return platform === 'android' && !!panelOrigin &&
    (source === panelOrigin || source === panelOrigin + '/');
}

// Only accept the routes emitted by panelShortcuts() in src/panel-layout.php.
const tabRoutes = {
  home:['?view=home'],
  users:['?view=operations&section=users'],
  membership:['?view=operations&section=membership'],
  events:['?view=operations&section=events'],
  crm:['?view=operations&section=crm'],
  community:['?view=profile#private-connections'],
  profile:['?view=profile','?view=profile#membership-billing'],
  experiences:['?view=experiences'],
  week:['?view=week'],
  'hosted-experiences':['?view=hosted-experiences'],
};

export function panelTabs(message) {
  let links;
  try { links = JSON.parse(message); } catch { return []; }
  if (!links || links.home !== '?view=home') return [];
  return Object.entries(links).filter(([key, href]) => Object.hasOwn(tabRoutes,key)
    && tabRoutes[key].includes(href))
    .map(([key,href]) => ({key,href,label:key==='profile' && !links.week && !links['hosted-experiences']
      ? 'Profile & Membership' : shortcuts[key][0],icon:shortcuts[key][1]}));
}
