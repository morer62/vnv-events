import React, { useEffect, useRef, useState } from 'react';
import { AccessibilityInfo, Alert, AppState, Image, Linking, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { getItemAsync, setItemAsync, deleteItemAsync, WHEN_UNLOCKED_THIS_DEVICE_ONLY } from 'expo-secure-store';
import { VideoView, useVideoPlayer } from 'expo-video';
import { activityFilter, baseUrl, categories, eventRsvp, experienceDate, request } from './src/client.mjs';
import { Memories } from './src/Memories';

const SESSION = 'waterfront.session';
const BRAND = 'https://waterfront.vnvevents.com/media/';
const palette = { ink: '#142f3a', sage: '#2c584d', cream: '#f7f4ec', paper: '#fffdf8', gold: '#d6c4a2', line: '#c9cfbf', danger: '#721f18' };
const empty = { user: null, tip: null, activities: [], experiences: [], reservations: [], marks: [], notices: [], member_profile:null, galleries:[], blocked_members:[] };
const sessionOptions = { keychainAccessible: WHEN_UNLOCKED_THIS_DEVICE_ONLY };
const noticeLabels = {
  access_approved: 'Access approved', rsvp_confirmed: 'RSVP confirmed', joined_waitlist: 'Waiting list',
  club_invitation: 'Complimentary invitation', waitlist_promoted: 'A spot is yours', experience_cancelled: 'Experience cancelled',
  photo_tag: 'Photo tag request',
};

function Button({ children, onPress, disabled, secondary, danger }) {
  return <Pressable accessibilityRole="button" onPress={onPress} disabled={disabled}
    style={({ pressed }) => [s.button, secondary && s.secondary, danger && s.danger, (disabled || pressed) && s.dim]}>
    <Text style={[s.buttonText, secondary && s.secondaryText]}>{children}</Text>
  </Pressable>;
}
function Check({ checked, onPress, children, dark = false, disabled = false }) {
  return <Pressable accessibilityRole="checkbox" accessibilityState={{ checked, disabled }} style={s.check} onPress={onPress} disabled={disabled}>
    <Text style={[s.box, checked && s.boxOn]}>{checked ? '✓' : ''}</Text>
    <Text style={[s.copy, s.checkText, dark && s.light]}>{children}</Text>
  </Pressable>;
}
function Input({ label, value, change, password, email, multiline, maxLength, autoComplete }) {
  const [visible, setVisible] = useState(false);
  useEffect(() => { if (!value) setVisible(false); }, [value]);
  return <View style={s.inputBlock}><Text style={s.label}>{label}</Text>
    <View style={password && s.passwordRow}><TextInput accessibilityLabel={label} style={[s.input, password && s.passwordInput]} value={value} onChangeText={change} secureTextEntry={password && !visible}
      autoCapitalize={email || password ? 'none' : 'words'} autoCorrect={!email && !password}
      keyboardType={email ? 'email-address' : 'default'} multiline={multiline} maxLength={maxLength}
      autoComplete={autoComplete ?? (email ? 'email' : password ? 'password' : 'name')} />
    {password && <Pressable accessibilityRole="button" accessibilityLabel={visible ? 'Hide password' : 'Show password'}
      accessibilityState={{ selected: visible }} style={s.passwordToggle} onPress={() => setVisible(show => !show)}>
      <View style={[s.passwordEye, visible && s.passwordEyeActive]}><View style={s.passwordPupil} /></View>
    </Pressable>}</View>
  </View>;
}
function Movie({ onClose }) {
  const player = useVideoPlayer(BRAND + 'club-film.mp4', p => { p.muted = true; });
  return <View><VideoView accessibilityLabel="Waterfront introductory video" player={player} style={s.video} allowsFullscreen nativeControls />
    <Button secondary onPress={onClose}>Back to the club</Button></View>;
}

function ClubApp() {
  const [token, setToken] = useState(null);
  const [data, setData] = useState(empty);
  const [tab, setTab] = useState('Home');
  const [page, setPage] = useState('intro');
  const [starting, setStarting] = useState(true);
  const [busy, setBusy] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [terms, setTerms] = useState(false);
  const [deleteMode, setDeleteMode] = useState(false);
  const [movie, setMovie] = useState(false);
  const [selected, setSelected] = useState(Object.keys(categories));
  const [memberProfile, setMemberProfile] = useState({ bio:'',area:'',tag_opt_in:0 });
  const requests = useRef(0);
  const mutations = useRef(false);
  const scroll = useRef(null);
  const authenticated = !!data.user;

  async function clearSession() {
    requests.current += 1;
    setToken(null);
    setData(empty);
    setTab('Home');
    setPage('login');
    setPassword('');
    setDeleteMode(false);
    await deleteItemAsync(SESSION);
  }
  async function reload(authToken) {
    const id = ++requests.current;
    setRefreshing(true);
    const ctl = new AbortController();
    const timeout = setTimeout(() => ctl.abort(), 14000);
    try {
      const next = await request('home', { token: authToken, signal: ctl.signal });
      if (id !== requests.current) return;
      setData(next);
      if (authToken && !next.user) await clearSession();
    } catch (e) {
      if (id !== requests.current) return;
      if (authToken && e.status === 401) await clearSession();
      setError(e.name === 'AbortError' ? 'The connection timed out. Please try again.' : e.message);
    } finally { clearTimeout(timeout); setRefreshing(false); }
  }
  useEffect(() => {
    getItemAsync(SESSION).then(async stored => {
      if (stored) setToken(stored);
      await reload(stored);
    }).catch(() => setError('Your saved session could not be opened. Please sign in.')).finally(() => setStarting(false));
  }, []);
  useEffect(() => {
    if (!token) return;
    const listener = AppState.addEventListener('change', state => { if (state === 'active') reload(token); });
    return () => listener.remove();
  }, [token]);
  useEffect(() => { scroll.current?.scrollTo({ y: 0, animated: false }); }, [page, tab]);

  function navigate(target) {
    setPage(target); setError(''); setNotice(''); setPassword(''); setMovie(false);
  }
  async function submit(action, body) {
    if (mutations.current) return;
    mutations.current = true;
    setBusy(true); setNotice(''); setError('');
    const ctl = new AbortController();
    const timeout = setTimeout(() => ctl.abort(), 18000);
    try {
      const result = await request(action, { token, data: body, signal: ctl.signal });
      if (action === 'login') {
        await setItemAsync(SESSION, result.token, sessionOptions);
        setToken(result.token);
        setData({ ...empty, user: result.user });
        setPassword('');
        setTab('Home');
        await reload(result.token);
      } else if (['logout','delete'].includes(action)) {
        await clearSession();
      } else if (token) {
        await reload(token);
      }
      if (result.message) { setNotice(result.message); AccessibilityInfo.announceForAccessibility(result.message); }
    } catch (e) {
      if (token && e.status === 401) await clearSession();
      setError(e.name === 'AbortError' ? 'The connection timed out. Please refresh before retrying.' : e.message);
    } finally { clearTimeout(timeout); mutations.current = false; setBusy(false); }
  }
  function web(view) {
    Linking.openURL(baseUrl + '/index.php?view=' + view).catch(() => setError('Unable to open the link.'));
  }
  function toggleCategory(id) {
    setSelected(current => current.includes(id) ? current.filter(key => key !== id) : [...current, id]);
  }
  const toggleMark = id => submit('mark', { item: id, checked: !data.marks.includes(id) });
  const updateName = () => submit('profile', { name: name || data.user.name });
  const active = data.user?.status === 'active';
  const activeMember = active && data.user.role === 'member';
  const hasMemories = !!data.member_profile;
  const tabs = ['Home','Experiences','My Experiences', ...(hasMemories ? ['Memories'] : []), 'Profile'];
  const remaining = activityFilter(data.activities, selected);
  useEffect(() => {
    if (data.member_profile) setMemberProfile(data.member_profile);
    if (!data.member_profile && tab === 'Memories') setTab('Home');
  }, [data.member_profile]);

  return <SafeAreaView style={s.safe}>
    <View style={s.header}><View><Text style={s.wordmark} accessibilityRole="header">The Waterfront</Text><Text style={s.brandSub}>MOM CLUB</Text></View>
      {activeMember && <Pressable accessibilityRole="button" style={s.headerLink}
        onPress={() => { setTab('Notifications'); setError(''); setNotice(''); setPassword(''); setDeleteMode(false); }}>
        <Text style={s.secondaryText}>Updates{data.notices.some(n => !n.read_at) ? ' (new)' : ''}</Text></Pressable>}
    </View>
    <ScrollView ref={scroll} keyboardShouldPersistTaps="handled"
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => reload(token)} tintColor={palette.sage} />}
      contentContainerStyle={s.content}>
      {error ? <Text accessibilityRole="alert" style={s.error}>{error}</Text> : null}
      {notice ? <Text accessibilityLiveRegion="polite" style={s.notice}>{notice}</Text> : null}
      {starting ? <Text style={s.copy}>Opening the club…</Text> : null}
      {!starting && !authenticated && token ? <View style={s.panel}>
        <Text style={s.title}>Reconnect to the club</Text>
        <Button onPress={() => reload(token)}>Try again</Button>
        <Button secondary onPress={() => { clearSession().catch(() => setError('Unable to remove the saved session.')); }}>Sign out on this device</Button>
      </View> : null}
      {!starting && !authenticated && !token && page === 'intro' ? <>
        <Text style={s.kicker}>A South Florida social club</Text>
        <Text style={s.title}>Make some time for yourself.</Text>
        <Text style={s.copy}>Curated moments for mothers: time with your kids, time with your family and time that’s yours.</Text>
        {movie ? <Movie onClose={() => setMovie(false)} /> : <>
          <Image source={{ uri: BRAND + 'club-film.webp' }} style={s.video} accessibilityLabel="A scene from the Waterfront club film" />
          <Button secondary onPress={() => setMovie(true)}>Watch the club film</Button>
        </>}
        <Button onPress={() => navigate('signup')}>Get Started</Button>
        <Button secondary onPress={() => navigate('login')}>Sign In</Button>
      </> : null}
      {!starting && !authenticated && !token && page !== 'intro' ? <View style={s.panel}>
        <Text style={s.title}>{{ signup:'Create Account', login:'Sign In', forgot:'Forgot Password', resend:'Resend Verification' }[page]}</Text>
        {page === 'signup' && <Input label="Your name" value={name} change={setName} />}
        <Input label="Email address" value={email} change={setEmail} email />
        {['signup','login'].includes(page) && <Input key={page} label={page === 'signup' ? 'Password (at least 8 characters)' : 'Password'} value={password} change={setPassword} autoComplete={page === 'signup' ? 'new-password' : 'current-password'} password />}
        {page === 'signup' && <>
          <Check checked={terms} onPress={() => setTerms(!terms)}>I am 18 or older and accept the club terms.</Check>
          <Button secondary onPress={() => web('terms')}>Read the terms</Button>
        </>}
        <Button disabled={busy || page === 'signup' && !terms}
          onPress={() => submit(page, page === 'signup' ? { email, password, name, adult_terms: terms }
            : page === 'login' ? { email, password } : { email })}>
          {busy ? 'Please wait…' : page === 'login' ? 'Sign In' : page === 'signup' ? 'Create Account' : 'Send email'}
        </Button>
        {page === 'login' ? <>
          <Button secondary onPress={() => navigate('forgot')}>Forgot Password</Button>
          <Button secondary onPress={() => navigate('resend')}>Resend Verification</Button>
        </> : <Button secondary onPress={() => navigate('login')}>Back to Sign In</Button>}
        <Button secondary onPress={() => navigate('intro')}>About the club</Button>
      </View> : null}
      {authenticated && tab === 'Home' ? <>
        <Text style={s.kicker}>Your club in South Florida</Text><Text style={s.title}>Welcome, {data.user.name}</Text>
        {!active && <Text style={s.notice}>Your email is verified. Your club access is awaiting review.</Text>}
        {data.tip && <View style={[s.panel, s.tip]}><Text style={[s.kicker, s.cream]}>For the modern mom · Daily tip</Text>
          <Text style={[s.heading, s.light]}>{data.tip.title}</Text><Text style={[s.copy, s.light]}>{data.tip.body}</Text>
          {activeMember && <Check dark checked={data.marks.includes(data.tip.id)} onPress={() => toggleMark(data.tip.id)} disabled={busy}>I tried this today</Check>}
        </View>}
        {data.activities.length > 0 && <>
          <Text style={s.heading}>Things to do in South Florida</Text>
          <Text style={s.copy}>Ideas for your own schedule, separate from booked club experiences.</Text>
          <View style={s.filters}>{Object.entries(categories).map(([key, label]) =>
            <Check key={key} checked={selected.includes(key)} onPress={() => toggleCategory(key)}>{label}</Check>)}</View>
          {remaining.length === 0 && <Text style={s.copy}>Choose a category to see activities.</Text>}
          {remaining.map(item => <View key={item.id} style={s.panel}>
            <Text style={s.kicker}>{categories[item.category]} · {item.area}</Text><Text style={s.heading}>{item.title}</Text>
            <Text style={s.copy}>{item.body}</Text>
            {activeMember && <Check checked={data.marks.includes(item.id)} onPress={() => toggleMark(item.id)} disabled={busy}>Save for later</Check>}
          </View>)}
        </>}
      </> : null}
      {authenticated && tab === 'Experiences' ? <>
        <Text style={s.kicker}>Waterfront calendar</Text><Text style={s.title}>Experiences</Text>
        {!active ? <Text style={s.copy}>You can reserve once your club access is approved.</Text> : null}
        {active && !data.experiences.length ? <Text style={s.copy}>No upcoming experiences have been published yet.</Text> : null}
        {data.experiences.map(item => { const rsvp = eventRsvp(item, data.reservations.find(r => r.experience_id === item.id)); return <View key={item.id} style={s.panel}>
          <Text style={s.kicker}>{categories[item.category]}</Text><Text style={s.heading}>{item.title}</Text>
          <Text style={s.label}>{experienceDate(item.starts_at)} · {item.location}</Text><Text style={s.copy}>{item.description}</Text>
          {activeMember ? rsvp.canReserve ? <Button disabled={busy}
            onPress={() => submit('reserve', { experience: item.id })}>{rsvp.label}</Button>
            : <Text accessibilityRole="text" style={s.label}>{rsvp.label}</Text> : null}
        </View>; })}
      </> : null}
      {authenticated && tab === 'My Experiences' ? <>
        <Text style={s.kicker}>Your reservations</Text><Text style={s.title}>My Experiences</Text>
        {!data.reservations.length && <Text style={s.copy}>Your confirmed RSVPs and waiting list entries will appear here.</Text>}
        {data.reservations.map(item => <View style={s.panel} key={item.id}><Text style={s.kicker}>{item.status === 'waitlist' ? 'Waiting list' : item.status === 'invited' ? 'Complimentary invitation' : item.status}</Text>
          <Text style={s.heading}>{item.title}</Text><Text style={s.copy}>{experienceDate(item.starts_at)} · {item.location}</Text>
          {item.status === 'confirmed' && <Text style={s.copy} selectable>Reservation reference: {item.id}</Text>}
          {item.status === 'invited' && Date.now() / 1000 < item.starts_at
            && <Button disabled={busy} onPress={() => submit('reserve', { experience: item.experience_id })}>Accept invitation</Button>}
          {item.checked_in_at ? <Text style={s.copy}>Arrival recorded</Text> : null}
          {item.status !== 'cancelled' && Date.now() / 1000 < item.starts_at && <Button secondary disabled={busy} onPress={() =>
            Alert.alert('Cancel RSVP?', 'Your spot may be offered to someone else.', [
              { text: 'Keep my RSVP', style: 'cancel' },
              { text: 'Cancel RSVP', style: 'destructive', onPress: () => submit('cancel-rsvp', { experience: item.experience_id }) },
            ])}>Cancel RSVP</Button>}
        </View>)}
      </> : null}
      {activeMember && tab === 'Notifications' ? <>
        <Text style={s.kicker}>Your club</Text><Text style={s.title}>Notifications</Text>
        {!data.notices.length && <Text style={s.copy}>No notifications yet.</Text>}
        {data.notices.some(n => !n.read_at) && <Button secondary disabled={busy} onPress={() => submit('read-notices', {})}>Mark all as read</Button>}
        {data.notices.map(item => <View style={s.panel} key={item.id}>
          <Text style={s.kicker}>{noticeLabels[item.kind] || 'Club update'}{item.read_at ? '' : ' · New'}</Text>
          <Text style={s.heading}>{item.title}</Text><Text style={s.copy}>{experienceDate(item.created_at)}</Text>
        </View>)}
      </> : null}
      {hasMemories && tab === 'Memories' &&
        <Memories galleries={data.galleries} token={token} Button={Button} Check={Check} />}
      {authenticated && tab === 'Profile' ? <>
        <Text style={s.kicker}>Your account</Text><Text style={s.title}>Profile</Text>
        <Text style={s.copy}>{data.user.email}</Text>
        <Input label="Your name" value={name || data.user.name} change={setName} />
        <Button disabled={busy} onPress={updateName}>Save profile</Button>
        {hasMemories && <View style={s.panel}>
          <Text style={s.heading}>My private profile</Text>
          <Input label="Short bio" multiline maxLength={400} value={memberProfile.bio} autoComplete="off"
            change={bio => setMemberProfile(current=>({...current,bio}))} />
          <Input label="General area" value={memberProfile.area} maxLength={80} autoComplete="off"
            change={area => setMemberProfile(current=>({...current,area}))} />
          <Check checked={!!Number(memberProfile.tag_opt_in)} onPress={() => setMemberProfile(current=>({...current,tag_opt_in:Number(current.tag_opt_in)?0:1}))}>
            Allow tag requests from attendees of my events.
          </Check>
          <Text style={s.copy}>Only your display name is used for tag requests. Your bio and area stay private.</Text>
          <Button disabled={busy} onPress={() => submit('member-profile',{ ...memberProfile, tag_opt_in:!!Number(memberProfile.tag_opt_in) })}>Save private profile</Button>
          {data.blocked_members?.length > 0 && <Text style={s.label}>Blocked members</Text>}
          {data.blocked_members?.map(person => <View key={person.id}>
            <Text style={s.copy}>{person.name}</Text>
            <Button secondary disabled={busy} onPress={() => submit('unblock-member',{member:person.id})}>Unblock</Button>
          </View>)}
        </View>}
        <Button secondary disabled={busy} onPress={() => submit('logout', {})}>Sign out</Button>
        <Button secondary onPress={() => web('privacy')}>Privacy &amp; account help</Button>
        {data.user.role === 'member' && !deleteMode && <Button danger onPress={() => setDeleteMode(true)}>Delete account</Button>}
        {deleteMode && <View style={s.panel}><Text style={s.heading}>Permanently delete your account?</Text>
          <Text style={s.copy}>Your Waterfront account, club reservations and preferences will be deleted.</Text>
          <Input label="Current password" value={password} change={setPassword} password />
          <Button danger disabled={busy || !password} onPress={() => Alert.alert('Delete your Waterfront account?', 'This cannot be undone.', [
            { text: 'Keep my account', style: 'cancel' },
            { text: 'Delete permanently', style: 'destructive', onPress: () => submit('delete', { password, confirm: true }) },
          ])}>Permanently delete account</Button>
          <Button secondary onPress={() => { setDeleteMode(false); setPassword(''); }}>Go back</Button>
        </View>}
      </> : null}
    </ScrollView>
    {authenticated && <View style={s.tabs}>{tabs.map(label => <Pressable accessibilityRole="tab" key={label} accessibilityState={{ selected: tab === label }}
      onPress={() => { setTab(label); setError(''); setNotice(''); setName(''); setPassword(''); setDeleteMode(false); }} style={[s.tab, tab === label && s.tabActive]}>
      <Text style={[s.tabText, tab === label && s.tabTextActive]}>{label}</Text></Pressable>)}</View>}
  </SafeAreaView>;
}

export default function App() { return <SafeAreaProvider><ClubApp /></SafeAreaProvider>; }

const s = StyleSheet.create({
  passwordRow:{ position:'relative' }, passwordInput:{ paddingRight:56 },
  passwordToggle:{ position:'absolute', right:3, top:0, bottom:0, minWidth:44, minHeight:44, alignItems:'center', justifyContent:'center' },
  passwordEye:{ width:20, height:13, borderRadius:12, borderWidth:1.7, borderColor:palette.sage, alignItems:'center', justifyContent:'center' },
  passwordEyeActive:{ backgroundColor:palette.gold }, passwordPupil:{ width:5, height:5, borderRadius:3, backgroundColor:palette.sage },
  safe:{ flex:1, backgroundColor:palette.cream }, header:{ paddingHorizontal:22, paddingVertical:14, borderBottomWidth:1, borderColor:palette.line, backgroundColor:palette.paper, flexDirection:'row', justifyContent:'space-between', alignItems:'center' },
  headerLink:{ minHeight:44, justifyContent:'center', paddingHorizontal:6 },
  wordmark:{ fontFamily:'serif', fontSize:26, color:palette.ink }, brandSub:{ fontSize:12, fontWeight:'700', letterSpacing:4, color:palette.sage },
  content:{ width:'100%', maxWidth:740, alignSelf:'center', paddingHorizontal:21, paddingTop:22, paddingBottom:38, gap:13 },
  kicker:{ color:palette.sage, fontSize:13, letterSpacing:1.4, fontWeight:'700', textTransform:'uppercase' },
  title:{ fontFamily:'serif', fontSize:39, lineHeight:44, color:palette.ink }, heading:{ fontFamily:'serif', fontSize:25, lineHeight:31, color:palette.ink },
  copy:{ color:palette.ink, lineHeight:24, fontSize:16 }, label:{ color:palette.ink, fontWeight:'600', fontSize:15 },
  cream:{ color:palette.gold }, light:{ color:palette.cream }, tip:{ backgroundColor:palette.ink, borderColor:palette.ink },
  panel:{ backgroundColor:palette.paper, padding:17, gap:9, borderRadius:15, borderWidth:1, borderColor:palette.line },
  video:{ borderRadius:15, aspectRatio:16/9, width:'100%', backgroundColor:palette.ink, marginVertical:7 },
  button:{ alignSelf:'flex-start', minHeight:46, justifyContent:'center', paddingVertical:10, paddingHorizontal:16, borderRadius:24, backgroundColor:palette.sage },
  secondary:{ backgroundColor:palette.paper, borderWidth:1, borderColor:palette.sage }, buttonText:{ fontWeight:'700', fontSize:15, color:'#fff' },
  secondaryText:{ color:palette.sage }, danger:{ backgroundColor:palette.danger }, dim:{ opacity:0.65 },
  inputBlock:{ gap:5 }, input:{ minHeight:48, paddingHorizontal:12, paddingVertical:9, borderColor:'#8eaaa0', borderWidth:1, borderRadius:8, backgroundColor:'#fff', color:palette.ink, fontSize:16 },
  check:{ minHeight:45, flexDirection:'row', alignItems:'center', gap:9 }, checkText:{ flexShrink:1 },
  box:{ width:24, height:24, borderWidth:1, borderColor:palette.sage, backgroundColor:palette.paper, color:palette.paper, borderRadius:4, textAlign:'center', fontWeight:'700', overflow:'hidden' },
  boxOn:{ backgroundColor:palette.sage }, filters:{ flexDirection:'row', flexWrap:'wrap', columnGap:13 },
  notice:{ padding:11, backgroundColor:'#e2e9db', color:'#183c31', borderRadius:8, fontSize:16 },
  error:{ padding:11, backgroundColor:'#f6dfda', color:palette.danger, borderRadius:8, fontSize:16 },
  tabs:{ paddingVertical:5, backgroundColor:palette.paper, borderTopWidth:1, borderColor:palette.line, flexDirection:'row', justifyContent:'space-around' },
  tab:{ flex:1, justifyContent:'center', alignItems:'center', paddingHorizontal:3, paddingVertical:4, minHeight:48 },
  tabActive:{ backgroundColor:'#e2e9db', borderRadius:8 }, tabText:{ fontSize:13, color:palette.ink, textAlign:'center' }, tabTextActive:{ fontWeight:'700' },
});
