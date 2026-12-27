import { baseUrl } from './client.mjs';

export const panelUrl = baseUrl + '/index.php';
export const homeUrl = panelUrl + '?view=home';
const panelOrigin = panelUrl.match(/^https?:\/\/[^/?#]+/)?.[0];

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

// Only accept exact destinations. The Panels button opens the complete role-specific web menu.
const shortcuts = {
  home:['?view=home','Home','home-outline'],
  users:['?view=operations&section=users&tab=team','Users','people-outline'],
  events:['?view=operations&section=events','Events','calendar-outline'],
  'club-chat':['?view=club-chat','Messages','chatbubbles-outline'],
  membership:['?view=operations&section=membership','Requests','mail-outline'],
  crm:['?view=operations&section=crm','CRM','briefcase-outline'],
  community:['?view=community','Map','map-outline'],
  connections:['?view=connections','Connections','people-outline'],
  messages:['?view=messages','Messages','chatbubbles-outline'],
  'hosted-experiences':['?view=hosted-experiences','Hosted','calendar-outline'],
  experiences:['?view=experiences','Discover','compass-outline'],
  week:['?view=week','This Week','calendar-outline'],
  profile:['?view=profile','Profile','person-outline'],
  settings:['?view=settings','Settings','settings-outline'],
};

export function panelTabs(message) {
  let links;
  try { links = JSON.parse(message); } catch { return []; }
  if (!links || links.home !== '?view=home') return [];
  const admin = links.users === shortcuts.users[0];
  const order = admin ? ['home','users','events','club-chat','membership','crm']
    : ['home','community','connections','messages','hosted-experiences','experiences','week','profile','settings'];
  return order.filter(key => links[key] === shortcuts[key][0]).slice(0,4).map(key => {
    const [href,label,icon] = shortcuts[key];
    return {key,href,label:admin && key === 'home' ? 'Overview' : label,icon};
  });
}
