import React, { useEffect, useRef, useState } from 'react';
import { Ionicons } from '@expo/vector-icons';
import { DrawerActions, NavigationContainer, createNavigationContainerRef } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createDrawerNavigator, DrawerContentScrollView } from '@react-navigation/drawer';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { AccessibilityInfo, Alert, AppState, Image, KeyboardAvoidingView, Linking, Platform, Pressable, RefreshControl, ScrollView, StatusBar, StyleSheet, Text, TextInput, useWindowDimensions, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { getItemAsync, setItemAsync, deleteItemAsync, WHEN_UNLOCKED_THIS_DEVICE_ONLY } from 'expo-secure-store';
import { VideoView, useVideoPlayer } from 'expo-video';
import { activityFilter, baseUrl, bottomTabsForRole, categories, drawerForRole, easternInput, eventRsvp, experienceDate, navigationLabel, profileDate, profileInitials, request, tabsForRole } from './src/client.mjs';
import { Memories } from './src/Memories';

const SESSION = 'waterfront.session';
const palette = { ink: '#142f3a', sage: '#2c584d', cream: '#f7f4ec', paper: '#fffdf8', gold: '#d6c4a2', line: '#c9cfbf', danger: '#721f18' };
const empty = { user: null, tip: null, activities: [], experiences: [], reservations: [], marks: [], notices: [], member_profile:null, galleries:[], blocked_members:[], connections:null, member_region:null, partner_categories:[] };
const emptyOperations = { overview: null, experiences: [], archived_experiences: [], staff: [], assignments: [], capacities:null, partners:[] };
const counties = ['Broward','Miami-Dade','Palm Beach'];
const partnerTypes = {'beauty-wellness':'Beauty & Wellness','fitness-lifestyle':'Fitness & Lifestyle','dining-social':'Dining & Social','shopping-lifestyle':'Shopping & Lifestyle'};
const emptyPartner = {category:'beauty-wellness',name:'',summary:'',area:'',benefit:'',website:'',logo_url:'',status:'draft',sort_order:'0'};
const emptySponsor = {organization:'',description:'',website:''};
const emptyDraft = { title:'', description:'', category:'mom-kids', location:'', capacity:'', starts:'', ends:'', deadline:'' };
const sessionOptions = { keychainAccessible: WHEN_UNLOCKED_THIS_DEVICE_ONLY };
const Stack = createNativeStackNavigator();
const Tab = createBottomTabNavigator();
const Drawer = createDrawerNavigator();
const navigationRef = createNavigationContainerRef();
const navigationIcons = {
  Home: 'home-outline', Discover: 'compass-outline', 'My Events': 'calendar-outline',
  Experiences: 'calendar-outline', Members: 'people-outline', 'Check-in': 'checkmark-circle-outline',
  Memories: 'images-outline', Partners: 'sparkles-outline', Profile: 'person-outline', Notifications: 'notifications-outline',
};
const noticeLabels = {
  access_approved: 'Access approved', rsvp_confirmed: 'RSVP confirmed', joined_waitlist: 'Waiting list',
  club_invitation: 'Complimentary invitation', waitlist_promoted: 'A spot is yours', experience_cancelled: 'Experience cancelled',
  photo_tag: 'Photo tag request', connection_request: 'Connection request', connection_accepted: 'Connection accepted',
};

// Adapted from VNV Events' PanelNavigator + DrawerAction: role-grouped drawer,
// with the familiar five-position BottomActions destinations kept inside Panel.
function ClubDrawer({ navigation, role, active, hasMemories, activeTab, onSelect, onSignOut }) {
  const groups = drawerForRole(role,hasMemories,active);
  return <DrawerContentScrollView style={s.drawer} contentContainerStyle={s.drawerContent}>
    <View style={s.drawerBrand}>
      <View style={s.drawerWordmark}><Text style={s.drawerTitle}>The Waterfront</Text><Text style={s.drawerSub}>MOM CLUB</Text></View>
      <Pressable accessibilityRole="button" accessibilityLabel="Close navigation menu" onPress={()=>navigation.closeDrawer()} style={s.drawerClose}>
        <Ionicons name="close-outline" size={22} color={palette.sage} />
      </Pressable>
    </View>
    {groups.map(([group, items]) => <View key={group} style={s.drawerGroup}>
      <Text style={s.drawerGroupTitle}>{group}</Text>
      {items.map(item => <Pressable key={item} accessibilityRole="button" accessibilityState={{ selected: activeTab === item }}
        style={[s.drawerLink, activeTab === item && s.drawerLinkActive]}
        onPress={() => { navigation.closeDrawer(); onSelect(item); }}>
        <Ionicons name={navigationIcons[item] || 'ellipse-outline'} size={20} color={palette.sage} />
        <Text style={[s.drawerLinkText, activeTab===item && s.drawerLinkTextActive]}>{navigationLabel(item,role,active)}</Text>
      </Pressable>)}
    </View>)}
    <Pressable accessibilityRole="button" style={s.drawerLink} onPress={() => { navigation.closeDrawer(); onSignOut(); }}>
      <Ionicons name="log-out-outline" size={20} color={palette.danger} /><Text style={s.drawerSignOut}>Sign Out</Text>
    </Pressable>
  </DrawerContentScrollView>;
}

function ClubBottomActions({ state, navigation, role, active }) {
  const insets = useSafeAreaInsets();
  const shown = bottomTabsForRole(role,active);
  return <View style={[s.bottomActions, { paddingBottom: Math.max(insets.bottom, 9), paddingLeft: Math.max(insets.left, 8), paddingRight: Math.max(insets.right, 8) }]}>
    {state.routes.filter(route => shown.includes(route.name)).map(route => {
      const selected = state.routes[state.index]?.key === route.key;
      return <Pressable key={route.key} accessibilityRole="tab" accessibilityLabel={navigationLabel(route.name,role,active,true)}
        accessibilityState={{ selected }} style={[s.bottomAction,selected && s.bottomActionActive]} onPress={() => {
          const event = navigation.emit({type:'tabPress',target:route.key,canPreventDefault:true});
          if (!selected && !event.defaultPrevented) navigation.navigate(route.name);
        }}>
        <Ionicons name={navigationIcons[route.name] || 'ellipse-outline'} size={21} color={selected ? '#21483e' : '#49655c'} />
        <Text numberOfLines={2} style={[s.bottomLabel, selected && s.bottomLabelActive]}>{navigationLabel(route.name,role,active,true)}</Text>
      </Pressable>;
    })}
  </View>;
}

function Button({ children, onPress, disabled, secondary, danger, block }) {
  return <Pressable accessibilityRole="button" onPress={onPress} disabled={disabled}
    style={({ pressed }) => [s.button, secondary && s.secondary, danger && s.danger, block && s.buttonBlock, (disabled || pressed) && s.dim]}>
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
function IntroScreen({ onDone, onSignup }) {
  const [failed, setFailed] = useState(false);
  const [firstFrame, setFirstFrame] = useState(false);
  const player = useVideoPlayer(require('./assets/club-intro.mp4'), instance => {
    instance.muted = true;
    instance.loop = false;
    instance.timeUpdateEventInterval = 0.25;
  });
  const finish = useRef(onDone);
  const finished = useRef(false);
  const started = useRef(false);
  finish.current = onDone;
  const complete = () => {
    if (finished.current) return;
    finished.current = true;
    player.pause();
    finish.current();
  };
  const signup = () => {
    if (finished.current) return;
    finished.current = true;
    player.pause();
    onSignup();
  };
  useEffect(() => {
    const start = () => {
      if (started.current || finished.current) return;
      started.current = true;
      player.play();
    };
    const ended = player.addListener('playToEnd', complete);
    const progress = player.addListener('timeUpdate', ({ currentTime }) => {
      if (player.duration && currentTime >= player.duration - 0.2) complete();
    });
    const status = player.addListener('statusChange', event => {
      if (event.status === 'error') setFailed(true);
      if (event.status === 'readyToPlay') start();
    });
    if (player.status === 'readyToPlay') start();
    const failsafe = setTimeout(complete, 9500);
    return () => { ended.remove(); progress.remove(); status.remove(); clearTimeout(failsafe); };
  }, [player]);
  return <SafeAreaView style={s.intro}>
    {!failed && <VideoView player={player} style={StyleSheet.absoluteFill} contentFit="cover" surfaceType="textureView" nativeControls={false} onFirstFrameRender={() => setFirstFrame(true)} />}
    {(!firstFrame || failed) && <Image source={require('./assets/club-intro-poster.jpg')} style={StyleSheet.absoluteFill} resizeMode="cover" accessibilityLabel="Waterfront club film still" />}
    <View style={s.introShade} />
    <View style={s.introBrand}>
      <Image source={require('./assets/icon.png')} style={s.introLogo} resizeMode="contain" />
      <Text style={s.introKicker}>A South Florida social club</Text>
      <Text style={s.introTitle}>The Waterfront Mom Club</Text>
      <Text style={s.introCopy}>Curated moments for mothers, families and friends.</Text>
      <Button onPress={signup}>Get Started</Button>
      <Button secondary onPress={complete}>Sign In</Button>
    </View>
    <Pressable accessibilityRole="button" accessibilityLabel="Skip introduction" onPress={complete} style={s.introSkip}>
      <Text style={s.introSkipText}>Skip</Text>
    </Pressable>
  </SafeAreaView>;
}

function ClubApp() {
  const { width } = useWindowDimensions();
  const [token, setToken] = useState(null);
  const [data, setData] = useState(empty);
  const [operations, setOperations] = useState(emptyOperations);
  const [members, setMembers] = useState([]);
  const [roster, setRoster] = useState([]);
  const [selectedEvent, setSelectedEvent] = useState('');
  const [inviteEvent, setInviteEvent] = useState('');
  const [draft, setDraft] = useState(emptyDraft);
  const [editingEvent, setEditingEvent] = useState('');
  const [showArchived, setShowArchived] = useState(false);
  const [activeTab, setActiveTab] = useState('Home');
  const [page, setPage] = useState('intro');
  const [starting, setStarting] = useState(true);
  const [busy, setBusy] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [county, setCounty] = useState('');
  const [referralCode, setReferralCode] = useState('');
  const [capacityDraft, setCapacityDraft] = useState({});
  const [categoryDraft, setCategoryDraft] = useState({});
  const [partnerDraft, setPartnerDraft] = useState(emptyPartner);
  const [editingPartner, setEditingPartner] = useState('');
  const [terms, setTerms] = useState(false);
  const [deleteMode, setDeleteMode] = useState(false);
  const [selected, setSelected] = useState(Object.keys(categories));
  const [memberProfile, setMemberProfile] = useState({ bio:'',area:'',tag_opt_in:0 });
  const [sponsorProfile, setSponsorProfile] = useState(emptySponsor);
  const [showSponsorEditor, setShowSponsorEditor] = useState(false);
  const requests = useRef(0);
  const mutations = useRef(false);
  const scroll = useRef(null);
  const authenticated = !!data.user;
  useEffect(() => {
    StatusBar.setBarStyle(!starting && !authenticated && page === 'intro' ? 'light-content' : 'dark-content');
  }, [starting, authenticated, page]);

  function setTab(target) {
    setActiveTab(target);
    if (navigationRef.isReady() && navigationRef.getRootState()?.routeNames?.includes('Panel')) {
      navigationRef.navigate('Panel', { screen: target });
    }
  }

  async function clearSession() {
    requests.current += 1;
    setToken(null);
    setData(empty);
    setOperations(emptyOperations);
    setMembers([]);
    setRoster([]);
    setSelectedEvent('');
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
      const loadHome = nonce => request('home', { token: authToken, signal: ctl.signal, params: authToken ? { session_check: nonce } : undefined });
      let next;
      try { next = await loadHome(Date.now()); }
      catch (e) { if (!authToken || e.status !== 401) throw e; next = await loadHome(Date.now() + 1); }
      if (authToken && !next.user) next = await loadHome(Date.now() + 2);
      if (id !== requests.current) return;
      if (authToken && !next.user) {
        const missingSession = new Error('The server did not recognize the saved session. Please sign in again.');
        missingSession.status = 401;
        throw missingSession;
      }
      if (authToken && ['admin','staff'].includes(next.user?.role) && next.user?.status === 'active') {
        const nextOperations = await request('operations', { token: authToken, signal: ctl.signal });
        if (id !== requests.current) return;
        setOperations(nextOperations);
        if (nextOperations.capacities) setCapacityDraft(nextOperations.capacities.limits);
        setCategoryDraft(Object.fromEntries((nextOperations.partners || []).map(item => [item.slug,{description:item.description,image_url:item.image_url,sort_order:String(item.sort_order)}])));
        if (next.user.role === 'admin') {
          const directory = await request('members', { token: authToken, signal: ctl.signal });
          if (id !== requests.current) return;
          setMembers(directory.members);
        }
      } else {
        setOperations(emptyOperations);
        setMembers([]);
      }
      setData(next);
      setError('');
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
  useEffect(() => { scroll.current?.scrollTo({ y: 0, animated: false }); }, [page, activeTab]);

  function navigate(target) {
    setPage(target); setError(''); setNotice(''); setPassword('');
    if (navigationRef.isReady() && navigationRef.getRootState()?.routeNames?.includes(target)) navigationRef.navigate(target);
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
        if (['new-experience','update-experience'].includes(action)) { setDraft(emptyDraft); setEditingEvent(''); }
        if (action === 'partner-save') { setPartnerDraft(emptyPartner); setEditingPartner(''); }
        if (action === 'check-in' && selectedEvent) {
          const nextRoster = await request('roster', { token, params: { experience: selectedEvent } });
          setRoster(nextRoster.attendees);
        }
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
  const admin = active && data.user?.role === 'admin';
  const staff = active && data.user?.role === 'staff';
  const displayedExperiences = admin && showArchived ? operations.archived_experiences || [] : operations.experiences;
  const hasMemories = activeMember && !!data.member_profile && data.community_enabled === true;
  const role = data.user?.role;
  const tabs = tabsForRole(role, hasMemories, active);
  async function openRoster(eventId) {
    setSelectedEvent(eventId);
    setRoster([]);
    setTab('Check-in');
    setError('');
    try {
      const next = await request('roster', { token, params: { experience: eventId } });
      setRoster(next.attendees);
    } catch (e) { setError(e.message); }
  }
  const remaining = activityFilter(data.activities, selected);
  const featuredPartner = data.partner_categories?.flatMap(item => item.partners || [])[0];
  useEffect(() => {
    if (data.member_profile) setMemberProfile(data.member_profile);
    if (!hasMemories && activeTab === 'Memories') setTab('Home');
  }, [data.member_profile, hasMemories, activeTab]);
  useEffect(() => {
    const profile = data.sponsor_profile;
    setSponsorProfile(profile ? {organization:profile.organization,description:profile.description,website:profile.website} : emptySponsor);
  }, [data.sponsor_profile, data.user?.id]);
  useEffect(() => { setShowSponsorEditor(false); }, [data.user?.id]);

  function renderScreen(tab, page) { return <SafeAreaView style={s.safe}>
    {authenticated && <View style={s.header}>
      <Pressable accessibilityRole="button" accessibilityLabel="Open navigation menu" style={s.menuButton}
        onPress={() => navigationRef.isReady() && navigationRef.dispatch(DrawerActions.openDrawer())}>
        <Ionicons name="menu-outline" size={26} color={palette.sage} />
      </Pressable>
      <View style={s.headerBrand}><Text style={s.wordmark} accessibilityRole="header">The Waterfront</Text><Text style={s.brandSub}>MOM CLUB</Text></View>
      {activeMember && <Pressable accessibilityRole="button" style={s.headerLink}
        onPress={() => { setTab('Notifications'); setError(''); setNotice(''); setPassword(''); setDeleteMode(false); }}>
        <Text style={s.secondaryText}>Updates{data.notices.some(n => !n.read_at) ? ' (new)' : ''}</Text></Pressable>}
    </View>}
    <KeyboardAvoidingView style={s.screenBody} behavior={authenticated ? undefined : Platform.OS === 'ios' ? 'padding' : 'height'}>
    <ScrollView ref={scroll} keyboardShouldPersistTaps="handled"
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => reload(token)} tintColor={palette.sage} />}
      contentContainerStyle={[s.content, !authenticated && s.authContent]}>
      {error ? <Text accessibilityRole="alert" style={s.error}>{error}</Text> : null}
      {notice ? <Text accessibilityLiveRegion="polite" style={s.notice}>{notice}</Text> : null}
      {starting ? <Text style={s.copy}>Opening the club…</Text> : null}
      {!starting && !authenticated && token ? <View style={s.panel}>
        <Text style={s.title}>Reconnect to the club</Text>
        <Button onPress={() => reload(token)}>Try again</Button>
        <Button secondary onPress={() => { clearSession().catch(() => setError('Unable to remove the saved session.')); }}>Sign out on this device</Button>
      </View> : null}
      {!starting && !authenticated && !token && page !== 'intro' ? <>
      <View style={s.authScene}><Image source={require('./assets/club-intro-poster.jpg')} style={s.authSceneImage} resizeMode="cover" accessibilityLabel="Waterfront club concept film still" />
        <View style={s.authSceneShade} /><View style={s.authSceneText}><Text style={s.authSceneKicker}>THE WATERFRONT MOM CLUB</Text><Text style={s.authSceneTitle}>A seat for every side of you.</Text><Text style={s.authSceneNote}>Club concept imagery</Text></View></View>
      <View style={[s.panel, s.authPanel]}>
        <Text style={s.kicker}>YOUR CLUB ACCESS</Text>
        <Text style={s.title}>{{ signup:'Create Account', login:'Sign In', forgot:'Forgot Password', resend:'Resend Verification' }[page]}</Text>
        <Text style={s.copy}>{page === 'login' ? 'Welcome back. Your experiences and people are waiting.' : page === 'signup' ? 'Join the community and discover what is next.' : 'We will send a secure link to your email.'}</Text>
        {page === 'signup' && <Input label="Your name" value={name} change={setName} />}
        <Input label="Email address" value={email} change={setEmail} email />
        {page === 'signup' && <>
          <Text style={s.label}>Your county</Text>
          {counties.map(item => <Check key={item} checked={county===item} onPress={() => setCounty(item)}>{item}</Check>)}
          <Input label="Referral code (optional)" maxLength={10} value={referralCode} change={setReferralCode} autoComplete="off" />
        </>}
        {['signup','login'].includes(page) && <Input key={page} label={page === 'signup' ? 'Password (at least 8 characters)' : 'Password'} value={password} change={setPassword} autoComplete={page === 'signup' ? 'new-password' : 'current-password'} password />}
        {page === 'signup' && <>
          <Check checked={terms} onPress={() => setTerms(!terms)}>I am 18 or older and accept the club terms.</Check>
          <Button secondary onPress={() => web('terms')}>Read the terms</Button>
        </>}
        <Button block disabled={busy || page === 'signup' && (!terms || !county)}
          onPress={() => submit(page, page === 'signup' ? { email, password, name, county, referral_code:referralCode, adult_terms: terms }
            : page === 'login' ? { email, password } : { email })}>
          {busy ? 'Please wait…' : page === 'login' ? 'Sign In' : page === 'signup' ? 'Create Account' : 'Send email'}
        </Button>
        {page === 'login' ? <View style={s.authLinks}>
          <Pressable accessibilityRole="button" onPress={() => navigate('forgot')} style={s.authLink}><Text style={s.authLinkText}>Forgot password?</Text></Pressable>
          <Pressable accessibilityRole="button" onPress={() => navigate('resend')} style={s.authLink}><Text style={s.authLinkText}>Resend verification</Text></Pressable>
        </View> : <Button secondary onPress={() => navigate('login')}>Back to Sign In</Button>}
        <Pressable accessibilityRole="button" onPress={() => navigate('intro')} style={s.aboutLink}><Text style={s.aboutLinkText}>Watch the club film</Text></Pressable>
      </View></> : null}
      {authenticated && (admin || staff) && tab === 'Home' ? <>
        <View style={s.homeHero}><Text style={s.homeHeroKicker}>{admin ? 'CLUB ADMINISTRATION' : 'EVENT TEAM'}</Text>
          <Text style={s.homeHeroTitle}>{admin ? 'Your club, at a glance.' : 'The moments you help make.'}</Text>
          <Text style={s.homeHeroCopy}>Welcome back, {data.user.name}. {admin ? 'Manage members and experiences from one calm workspace.' : 'Your assigned experiences and guest check-in are right here.'}</Text>
        </View>
        {admin && <View style={s.statGrid}>{Object.entries(operations.overview || {}).map(([label, value]) =>
          <View key={label} style={s.statCard}><Text style={s.statNumber}>{value}</Text><Text style={s.statLabel}>{label}</Text></View>)}</View>}
        <Text style={s.heading}>{admin ? 'Event workspace' : 'Your assignments'}</Text>
        {!operations.experiences.length && <Text style={s.copy}>{admin ? 'No experiences yet. Create the first draft from Experiences.' : 'No experiences have been assigned to you yet.'}</Text>}
        <Button onPress={() => setTab('Experiences')}>{admin ? 'Manage experiences' : 'View assigned experiences'}</Button>
      </> : null}
      {authenticated && (admin || staff) && tab === 'Experiences' ? <>
        <Text style={s.kicker}>Club operations</Text><Text style={s.title}>{admin ? 'Experiences' : 'Assigned Experiences'}</Text>
        {admin && <View style={s.filters}><Button secondary={showArchived} onPress={() => setShowArchived(false)}>Active ({operations.experiences.length})</Button>
          <Button secondary={!showArchived} onPress={() => setShowArchived(true)}>Archived ({operations.archived_experiences?.length || 0})</Button></View>}
        {admin && <View style={s.panel}>
          <Text style={s.heading}>{editingEvent ? 'Edit event draft' : 'New free experience'}</Text>
          <Input label="Title" value={draft.title} change={title => setDraft(current => ({ ...current, title }))} />
          <Input label="Description" multiline maxLength={3000} value={draft.description} change={description => setDraft(current => ({ ...current, description }))} />
          <Text style={s.label}>Category</Text><View style={s.filters}>{Object.entries(categories).map(([key, label]) =>
            <Check key={key} checked={draft.category === key} onPress={() => setDraft(current => ({ ...current, category:key }))}>{label}</Check>)}</View>
          <Input label="Location" value={draft.location} change={location => setDraft(current => ({ ...current, location }))} />
          <Input label="Capacity" value={draft.capacity} change={capacity => setDraft(current => ({ ...current, capacity }))} autoComplete="off" />
          {['starts','ends','deadline'].map(key => <Input key={key} label={`${key === 'starts' ? 'Start' : key === 'ends' ? 'End' : 'RSVP deadline'} · Eastern (YYYY-MM-DDTHH:mm)`}
            value={draft[key]} change={value => setDraft(current => ({ ...current, [key]:value }))} autoComplete="off" />)}
          <Button disabled={busy} onPress={() => submit(editingEvent ? 'update-experience' : 'new-experience', editingEvent ? {...draft,experience:editingEvent} : draft)}>
            {editingEvent ? 'Save draft' : 'Create draft'}
          </Button>
          {editingEvent && <Button secondary onPress={() => {setEditingEvent('');setDraft(emptyDraft);}}>Cancel edit</Button>}
        </View>}
        {!displayedExperiences.length && <Text style={s.copy}>No experiences to display.</Text>}
        {displayedExperiences.map(item => <View key={item.id} style={s.panel}>
          <Text style={s.kicker}>{item.status} · {categories[item.category] || item.category}</Text>
          <Text style={s.heading}>{item.title}</Text>
          <Text style={s.copy}>{experienceDate(item.starts_at)} · {item.location}</Text>
          <Text style={s.copy}>Capacity: {item.capacity}</Text>
          <Button secondary onPress={() => openRoster(item.id)}>Open roster</Button>
          {admin && showArchived && <Button disabled={busy} secondary onPress={() => submit('restore-experience',{experience:item.id})}>Restore to active list</Button>}
          {admin && !showArchived && item.status === 'draft' && <Button secondary onPress={() => {
            setDraft({title:item.title,description:item.description,category:item.category,location:item.location,capacity:String(item.capacity),
              starts:easternInput(item.starts_at),ends:easternInput(item.ends_at),deadline:easternInput(item.deadline)});
            setEditingEvent(item.id); scroll.current?.scrollTo({y:0,animated:true});
          }}>Edit draft</Button>}
          {admin && !showArchived && <Button secondary onPress={() => {
            setEditingEvent(''); setDraft({title:item.title,description:item.description,category:item.category,location:item.location,capacity:String(item.capacity),starts:'',ends:'',deadline:''});
            scroll.current?.scrollTo({y:0,animated:true});
          }}>Use as a new draft</Button>}
          {admin && !showArchived && (item.status !== 'published' || Number(item.ends_at) <= Date.now()/1000) && <Button disabled={busy} secondary onPress={() => Alert.alert('Archive this experience?', 'It will leave active operations. Previous attendees can still access eligible memories.', [
            {text:'Keep active',style:'cancel'},
            {text:'Archive',onPress:()=>submit('archive-experience',{experience:item.id})},
          ])}>Archive experience</Button>}
          {admin && !showArchived && item.status === 'draft' && <Button disabled={busy} onPress={() => submit('publish-experience',{ experience:item.id })}>Publish</Button>}
          {admin && !showArchived && item.status === 'published' && <>
            <Button secondary onPress={() => { setInviteEvent(item.id); setTab('Members'); }}>Issue invitation</Button>
            <Button danger disabled={busy} onPress={() => Alert.alert('Cancel this experience?', 'Members will see a cancellation notice.', [
              {text:'Keep experience',style:'cancel'},
              {text:'Cancel experience',style:'destructive',onPress:()=>submit('cancel-experience',{experience:item.id})},
            ])}>Cancel experience</Button>
          </>}
          {admin && !showArchived && item.status !== 'cancelled' && <View style={s.panel}>
            <Text style={s.label}>Event staff</Text>
            {!operations.staff.length && <Text style={s.copy}>No active staff accounts are available.</Text>}
            {operations.staff.map(person => {
              const assigned = operations.assignments.some(row => row.experience_id === item.id && row.user_id === person.id);
              return <View key={person.id}><Text style={s.copy}>{person.name}</Text>
                <Button disabled={busy} secondary={assigned} onPress={() => submit('staff-assignment',{experience:item.id,staff:person.id,assigned:!assigned})}>
                  {assigned ? 'Remove assignment' : 'Assign to experience'}
                </Button></View>;
            })}
          </View>}
        </View>)}
      </> : null}
      {admin && tab === 'Partners' ? <>
        <Text style={s.kicker}>Level 1</Text><Text style={s.title}>Preferred Partners</Text>
        <Text style={s.copy}>Only confirmed businesses and benefits should be published. No placeholder listings are visible to members.</Text>
        {operations.partners.map(category => <View key={category.slug} style={s.panel}>
          <Text style={s.heading}>{category.title}</Text>
          <Input label="Category description" maxLength={400} multiline value={categoryDraft[category.slug]?.description ?? category.description}
            change={description => setCategoryDraft(current => ({...current,[category.slug]:{...current[category.slug],description}}))} />
          <Input label="Approved category image URL" maxLength={500} value={categoryDraft[category.slug]?.image_url ?? category.image_url}
            change={image_url => setCategoryDraft(current => ({...current,[category.slug]:{...current[category.slug],image_url}}))} />
          <Input label="Display order" value={String(categoryDraft[category.slug]?.sort_order ?? category.sort_order)}
            change={sort_order => setCategoryDraft(current => ({...current,[category.slug]:{...current[category.slug],sort_order}}))} />
          <Button disabled={busy} onPress={() => submit('partner-category-save',{category:category.slug,...categoryDraft[category.slug]})}>Save category</Button>
        </View>)}
        <View style={s.panel}>
          <Text style={s.heading}>{editingPartner ? 'Edit partner' : 'Create partner draft'}</Text>
          <Input label="Name" maxLength={140} value={partnerDraft.name} change={name => setPartnerDraft(current => ({...current,name}))} />
          <Input label="Short description" multiline maxLength={500} value={partnerDraft.summary} change={summary => setPartnerDraft(current => ({...current,summary}))} />
          <Text style={s.label}>Category</Text>
          {Object.entries(partnerTypes).map(([slug,title]) => <Check key={slug} checked={partnerDraft.category===slug}
            onPress={() => setPartnerDraft(current => ({...current,category:slug}))}>{title}</Check>)}
          {Object.entries({area:'Area',benefit:'Confirmed member benefit',website:'HTTPS website',logo_url:'Approved logo image URL',sort_order:'Display order'}).map(([key,label]) =>
            <Input key={key} label={label} value={String(partnerDraft[key] ?? '')} change={value => setPartnerDraft(current => ({...current,[key]:value}))} autoComplete="off" />)}
          <Text style={s.label}>Publication</Text>
          <Check checked={partnerDraft.status==='published'} onPress={() => setPartnerDraft(current => ({...current,status:current.status==='published'?'draft':'published'}))}>Published for approved members</Check>
          <Button disabled={busy} onPress={() => submit('partner-save',{...partnerDraft,...(editingPartner?{partner:editingPartner}:{})})}>{editingPartner?'Save partner':'Create partner draft'}</Button>
          {editingPartner && <Button secondary onPress={() => {setEditingPartner('');setPartnerDraft(emptyPartner);}}>Cancel edit</Button>}
        </View>
        {operations.partners.flatMap(category => category.partners.map(partner => ({...partner,categoryTitle:category.title}))).map(partner =>
          <View key={partner.id} style={s.panel}>
            <Text style={s.heading}>{partner.name}</Text><Text style={s.copy}>{partner.categoryTitle} · {partner.status}</Text>
            <Button secondary onPress={() => {setEditingPartner(partner.id);setPartnerDraft({...partner,category:partner.category_slug,sort_order:String(partner.sort_order)});scroll.current?.scrollTo({y:0,animated:true});}}>Edit partner</Button>
          </View>)}
      </> : null}
      {admin && tab === 'Members' ? <>
        <Text style={s.kicker}>Level 1</Text><Text style={s.title}>Members</Text>
        <Text style={s.copy}>Verified Waterfront accounts only. Approval is separate from an RSVP.</Text>
        {operations.capacities && <View style={s.panel}>
          <Text style={s.heading}>Club capacity</Text>
          <Text style={s.copy}>County and club limits apply before approving a member. Existing active members without a county count toward the total.</Text>
          {Object.entries(operations.capacities.limits).map(([scope,limit]) => <View key={scope}>
            <Text style={s.label}>{scope === 'total' ? 'Entire club' : scope}: {operations.capacities.active[scope]} / {limit}</Text>
            <Input label={`${scope} capacity`} value={String(capacityDraft[scope] ?? limit)} change={value => setCapacityDraft(current => ({...current,[scope]:value}))} autoComplete="off" />
            <Button secondary disabled={busy} onPress={() => submit('capacity-update',{scope,limit:capacityDraft[scope] ?? limit})}>Save capacity</Button>
          </View>)}
        </View>}
        {inviteEvent && <View style={s.panel}><Text style={s.label}>Complimentary invitation</Text>
          <Text style={s.copy}>{operations.experiences.find(item => item.id === inviteEvent)?.title || 'Selected experience'}</Text>
          <Button secondary onPress={() => setInviteEvent('')}>Stop inviting</Button></View>}
        {!members.length && <Text style={s.copy}>No verified members yet.</Text>}
        {members.map(person => <View key={person.id} style={s.panel}>
          <Text style={s.heading}>{person.name}</Text><Text style={s.copy}>{person.email}</Text>
          <Text style={s.kicker}>{person.status} · {person.county || 'County not assigned'}</Text>
          <Text style={s.label}>Assign county</Text>
          {counties.map(item => <Button key={item} secondary={person.county !== item} disabled={busy || person.county === item}
            onPress={() => submit('member-county',{member:person.id,county:item})}>{item}</Button>)}
          <Button disabled={busy || (!person.county && person.status !== 'active')} secondary={person.status === 'active'} onPress={() => submit('member-status', {member:person.id,status:person.status === 'active' ? 'suspended' : 'active'})}>
            {person.status === 'active' ? 'Suspend' : person.status === 'suspended' ? 'Restore access' : 'Approve access'}
          </Button>
          {inviteEvent && person.status === 'active' && <Button disabled={busy} onPress={() => submit('invite',{experience:inviteEvent,member:person.id})}>Invite to selected experience</Button>}
        </View>)}
      </> : null}
      {(admin || staff) && tab === 'Check-in' ? <>
        <Text style={s.kicker}>Event operations</Text><Text style={s.title}>Reservations & Check-in</Text>
        <Text style={s.label}>Choose an experience</Text>
        {operations.experiences.map(item => <Button key={item.id} secondary={selectedEvent !== item.id} onPress={() => openRoster(item.id)}>{item.title}</Button>)}
        {selectedEvent && <>
          <Text style={s.heading}>Confirmed guests</Text>
          {!roster.length && <Text style={s.copy}>No confirmed guests for this experience.</Text>}
          {roster.map(person => <View key={person.id} style={s.panel}>
            <Text style={s.label}>{person.name}</Text>
            {person.checked_in_at ? <Text style={s.copy}>Arrival recorded</Text>
              : <Button disabled={busy} onPress={() => submit('check-in',{experience:selectedEvent,reservation:person.id})}>Check in</Button>}
          </View>)}
        </>}
      </> : null}
      {authenticated && data.user.role === 'member' && tab === 'Home' ? <>
        <View style={s.memberHero}><Text style={s.kicker}>YOUR CLUB IN SOUTH FLORIDA</Text><Text style={s.memberHeroTitle}>Welcome, {data.user.name}</Text>
          <Text style={s.copy}>Good things happen when we make time for each other.</Text></View>
        {!active && <Text style={s.notice}>Your email is verified. Your club access is awaiting review.</Text>}
        {active && <View style={s.panel}><Text style={s.kicker}>YOUR NEXT MOMENT</Text>
          {data.experiences[0] ? <><Text style={s.heading}>{data.experiences[0].title}</Text><Text style={s.copy}>{experienceDate(data.experiences[0].starts_at)} · {data.experiences[0].location}</Text></>
            : <Text style={s.copy}>New experiences will appear here when they are announced.</Text>}
          <Button onPress={() => setTab('Discover')}>Explore experiences</Button></View>}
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
        {featuredPartner && <View style={s.panel}>
          <Text style={s.kicker}>Preferred Partner</Text><Text style={s.heading}>{featuredPartner.name}</Text>
          <Text style={s.copy}>{featuredPartner.summary}</Text>
          <Button secondary onPress={() => setTab('Discover')}>Explore partner guide</Button>
        </View>}
      </> : null}
      {authenticated && data.user.role === 'member' && tab === 'Discover' ? <>
        <Text style={s.kicker}>Waterfront calendar</Text><Text style={s.title}>Discover</Text>
        {!active ? <Text style={s.copy}>You can reserve once your club access is approved.</Text> : null}
        {active && !data.experiences.length ? <Text style={s.copy}>No upcoming experiences have been published yet.</Text> : null}
        {data.experiences.map(item => { const rsvp = eventRsvp(item, data.reservations.find(r => r.experience_id === item.id)); return <View key={item.id} style={s.panel}>
          <Text style={s.kicker}>{categories[item.category]}</Text><Text style={s.heading}>{item.title}</Text>
          <Text style={s.label}>{experienceDate(item.starts_at)} · {item.location}</Text><Text style={s.copy}>{item.description}</Text>
          {activeMember ? rsvp.canReserve ? <Button disabled={busy}
            onPress={() => submit('reserve', { experience: item.id })}>{rsvp.label}</Button>
            : <Text accessibilityRole="text" style={s.label}>{rsvp.label}</Text> : null}
        </View>; })}
        {activeMember && <>
          <Text style={s.title}>Preferred Partners</Text>
          <Text style={s.copy}>A curated guide. Benefits appear only when confirmed by the club.</Text>
          {data.partner_categories.map(category => <View key={category.slug} style={s.panel}>
            {!!category.image_url && <Image source={{uri:category.image_url}} style={s.partnerImage} resizeMode="cover" accessibilityLabel={`${category.title} category photograph`} />}
            <Text style={s.heading}>{category.title}</Text><Text style={s.copy}>{category.description}</Text>
            {!category.partners.length && <Text style={s.copy}>No partners listed yet.</Text>}
            {category.partners.map(partner => <View key={partner.id} style={s.panel}>
              {!!partner.logo_url && <Image source={{uri:partner.logo_url}} style={s.partnerLogo} resizeMode="contain" accessibilityLabel={`${partner.name} logo`} />}
              <Text style={s.heading}>{partner.name}</Text><Text style={s.copy}>{partner.summary}</Text>
              {!!partner.area && <Text style={s.copy}>{partner.area}</Text>}
              {!!partner.benefit && <Text style={s.copy}>Member benefit: {partner.benefit}</Text>}
              {!!partner.website && <Button secondary onPress={() => Linking.openURL(partner.website).catch(() => setError('Unable to open partner website.'))}>Visit partner website</Button>}
            </View>)}
          </View>)}
        </>}
      </> : null}
      {authenticated && data.user.role === 'member' && tab === 'My Events' ? <>
        <Text style={s.kicker}>Your reservations</Text><Text style={s.title}>My Events</Text>
        {!data.reservations.length && <Text style={s.copy}>Your confirmed RSVPs and waiting list entries will appear here.</Text>}
        {data.reservations.map(item => <View style={s.panel} key={item.id}><Text style={s.kicker}>{item.status === 'waitlist' ? 'Waiting list' : item.status === 'invited' ? 'Complimentary invitation' : item.status}</Text>
          <Text style={s.heading}>{item.title}</Text><Text style={s.copy}>{experienceDate(item.starts_at)} · {item.location}</Text>
          {item.status === 'confirmed' && <Text style={s.copy} selectable>{Number(item.complimentary) ? 'Complimentary ticket' : 'Reservation reference'}: {item.id}{item.ticket_type ? ' · '+item.ticket_type : ''}</Text>}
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
        {data.user.role === 'member' ? <View style={s.profileHero}>
          <View style={s.profileMonogram} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
            <Text style={s.profileMonogramText}>{profileInitials(data.user.name)}</Text>
          </View>
          <View style={s.profileHeroCopy}>
            <Text style={s.profileKicker}>THE WATERFRONT MOM CLUB</Text>
            <Text accessibilityRole="header" style={s.profileTitle}>Profile</Text>
            <Text style={s.profileName}>{data.user.name}</Text>
          </View>
        </View> : <><Text style={s.kicker}>Your account</Text><Text style={s.title}>Profile</Text></>}
        {data.user.role === 'member' && <View style={[s.profileCard,s.profileAccess]}>
          <Text style={s.heading}>Club access</Text>
          <Text style={[s.profileBadge, activeMember && s.profileBadgeActive]}>{activeMember ? 'Active' : data.access_term?.state === 'scheduled' ? 'Scheduled' : data.user.status === 'expired' ? 'Expired' : 'Pending review'}
            {data.access_term?.complimentary ? ' · Complimentary' : ''}</Text>
          {data.access_term?.state === 'scheduled' && <Text style={s.copy}>Starts {profileDate(data.access_term.starts_at)}</Text>}
          {!!data.access_term && <Text style={s.copy}>{data.access_term.state === 'expired' ? 'Ended' : 'Valid through'} {profileDate(data.access_term.ends_at - 1)}</Text>}
        </View>}
        {data.user.role === 'member' && <View style={s.profileCard}>
          <Text style={s.profileKicker}>ORGANIZATION</Text>
          <Text style={s.heading}>Sponsor profile</Text>
          {!!data.sponsor_profile && <Text style={s.label}>{data.sponsor_profile.organization}</Text>}
          <Text style={s.copy}>{data.sponsor_active ? 'Your sponsor access is active.' : 'Submit your organization for review. Profile approval does not activate sponsor access.'}</Text>
          {!!data.sponsor_profile && <Text style={s.copy}>Review: {data.sponsor_profile.state}.</Text>}
          {!!data.sponsor_term && <Text style={s.copy}>Sponsor term: {data.sponsor_term.state}{data.sponsor_term.complimentary ? ' · Complimentary' : ''}.</Text>}
          <Pressable accessibilityRole="button" accessibilityState={{expanded:showSponsorEditor}} onPress={() => setShowSponsorEditor(value=>!value)} style={s.profileDisclosure}>
            <Text style={s.label}>{showSponsorEditor ? 'Close sponsor editor' : data.sponsor_profile ? 'Edit sponsor profile' : 'Create sponsor profile'}</Text>
            <Ionicons name={showSponsorEditor ? 'chevron-up' : 'chevron-down'} size={17} color={palette.sage} />
          </Pressable>
          {showSponsorEditor && <>
          <Input label="Organization" value={sponsorProfile.organization} maxLength={140} change={organization => setSponsorProfile(current=>({...current,organization}))}/>
          <Input label="Short description" multiline value={sponsorProfile.description} maxLength={500} change={description => setSponsorProfile(current=>({...current,description}))}/>
          <Input label="HTTPS website (optional)" value={sponsorProfile.website} maxLength={300} change={website => setSponsorProfile(current=>({...current,website}))}/>
          <Button disabled={busy} onPress={() => submit('sponsor-profile-save',sponsorProfile)}>{data.sponsor_profile ? 'Send updated profile for review' : 'Send sponsor profile for review'}</Button>
          </>}
        </View>}
        {data.member_region && <View style={s.panel}>
          <Text style={s.heading}>Your club area</Text>
          <Text style={s.copy}>County: {data.member_region.county || 'Not assigned yet'}</Text>
          {!!data.member_region.referral_code && <Text style={s.copy}>Your referral code: {data.member_region.referral_code}</Text>}
          <Text style={s.copy}>Verified referrals: {data.member_region.referrals}. Referrals do not bypass review or guarantee event access.</Text>
        </View>}
        {!!data.member_profile && <View style={s.profileCard}>
          <Text style={s.profileKicker}>PRIVATE</Text>
          <Text style={s.heading}>My private profile</Text>
          <Text style={s.profileMuted}>Your bio and area are only visible to you.</Text>
          <Input label="Short bio (optional)" multiline maxLength={400} value={memberProfile.bio} autoComplete="off"
            change={bio => setMemberProfile(current=>({...current,bio}))} />
          <Input label="General area (optional)" value={memberProfile.area} maxLength={80} autoComplete="off"
            change={area => setMemberProfile(current=>({...current,area}))} />
          {hasMemories && <Check checked={!!Number(memberProfile.tag_opt_in)} onPress={() => setMemberProfile(current=>({...current,tag_opt_in:Number(current.tag_opt_in)?0:1}))}>
            Allow tag requests from attendees of my events.
          </Check>}
          <Button disabled={busy} onPress={() => submit('member-profile',{ ...memberProfile, tag_opt_in:!!Number(memberProfile.tag_opt_in) })}>
            {data.member_profile.bio || data.member_profile.area ? 'Save private profile' : 'Create private profile'}
          </Button>
          {data.blocked_members?.length > 0 && <Text style={s.label}>Blocked members</Text>}
          {data.blocked_members?.map(person => <View key={person.id}>
            <Text style={s.copy}>{person.name}</Text>
            <Button secondary disabled={busy} onPress={() => submit('unblock-member',{member:person.id})}>Unblock</Button>
          </View>)}
        </View>}
        <View style={s.profileCard}>
          <Text style={s.heading}>Account details</Text><Text style={s.profileMuted}>{data.user.email}</Text>
          <Input label="Display name" value={name || data.user.name} change={setName} maxLength={120} />
          <Button secondary disabled={busy} onPress={updateName}>Save display name</Button>
        </View>
        {activeMember && data.connections && <View style={s.panel}>
          <Text style={s.heading}>Private connections</Text>
          <Text style={s.copy}>Connect only with checked-in adult attendees of the same completed event. Both people must opt in. No public directory or chat.</Text>
          {!data.connections.enabled ?
            <Button disabled={busy} onPress={() => submit('connection-visibility',{enabled:true})}>Allow fellow attendees to connect</Button> : <>
            <Button secondary disabled={busy} onPress={() => Alert.alert('Turn off connections?', 'This removes all requests and connections.', [
              {text:'Keep connections',style:'cancel'},
              {text:'Turn off',style:'destructive',onPress:()=>submit('connection-visibility',{enabled:false})},
            ])}>Turn off connections</Button>
            {Object.entries({incoming:'Requests for you',outgoing:'Requests you sent',accepted:'Your connections',suggestions:'Fellow attendees'}).map(([kind,title]) =>
              data.connections[kind]?.length ? <View key={kind}>
                <Text style={s.label}>{title}</Text>
                {data.connections[kind].map(person => <View key={person.id} style={s.panel}>
                  <Text style={s.copy}>{person.name}</Text>
                  {kind === 'incoming' && <>
                    <Button disabled={busy} onPress={() => submit('connection-response',{member:person.id,accept:true})}>Accept</Button>
                    <Button secondary disabled={busy} onPress={() => submit('connection-response',{member:person.id,accept:false})}>Decline</Button>
                  </>}
                  {kind === 'suggestions' && <Button disabled={busy} onPress={() => submit('connection-request',{member:person.id})}>Request connection</Button>}
                  {(kind === 'outgoing' || kind === 'accepted') && <Button secondary disabled={busy} onPress={() => submit('connection-remove',{member:person.id})}>{kind === 'outgoing'?'Cancel request':'Remove connection'}</Button>}
                  <Button danger disabled={busy} onPress={() => Alert.alert('Block this member?', 'They will no longer appear in your connections or private photo tags.', [
                    {text:'Cancel',style:'cancel'},
                    {text:'Block',style:'destructive',onPress:()=>submit('connection-block',{member:person.id})},
                  ])}>Block member</Button>
                </View>)}
              </View> : null)}
          </>}
        </View>}
        <Button secondary disabled={busy} onPress={() => submit('logout', {})}>Sign out</Button>
        <Button secondary onPress={() => web('privacy')}>Privacy & account help</Button>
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
    </ScrollView></KeyboardAvoidingView>
  </SafeAreaView>; }

  if (starting) return <SafeAreaView style={s.centered}><Text style={s.copy}>Opening the club…</Text></SafeAreaView>;
  if (!authenticated && token) return <SafeAreaView style={s.centered}>
    <Text style={s.heading}>Reconnect to the club</Text>
    {error ? <Text accessibilityRole="alert" style={s.error}>{error}</Text> : null}
    <Button onPress={() => reload(token)}>Try again</Button>
    <Button secondary onPress={() => { clearSession().catch(() => setError('Unable to remove the saved session.')); }}>Sign out on this device</Button>
  </SafeAreaView>;

  return <NavigationContainer key={authenticated ? 'member-navigation' : 'guest-navigation'} ref={navigationRef}>
    {authenticated ? <Drawer.Navigator
      drawerContent={props => <ClubDrawer {...props} role={role} active={active} hasMemories={hasMemories} activeTab={activeTab} onSelect={setTab}
        onSignOut={() => submit('logout', {})} />}
      screenOptions={{ headerShown: false, swipeEnabled: true, drawerStyle: { width: Math.min(320, Math.round(width * 0.86)), backgroundColor: palette.cream } }}>
      <Drawer.Screen name="Panel" options={{ title: 'Dashboard' }}>
        {() => <Tab.Navigator tabBar={props => <ClubBottomActions {...props} role={role} active={active} />}
          screenListeners={({ route }) => ({ focus: () => setActiveTab(route.name) })}
          screenOptions={{ headerShown: false }}>
          {tabs.map(label => <Tab.Screen name={label} key={label} options={{ title: label }}>
            {() => renderScreen(label, page)}
          </Tab.Screen>)}
          {activeMember && <Tab.Screen name="Notifications" options={{ tabBarButton: () => null }}>
            {() => renderScreen('Notifications', page)}
          </Tab.Screen>}
        </Tab.Navigator>}
      </Drawer.Screen>
    </Drawer.Navigator> : <Stack.Navigator initialRouteName={page === 'intro' ? 'intro' : 'login'} screenOptions={{ headerShown: false }}>
      <Stack.Screen name="intro" options={{ headerShown: false }}>
        {() => <IntroScreen onDone={() => navigate('login')} onSignup={() => navigate('signup')} />}
      </Stack.Screen>
      {['login', 'signup', 'forgot', 'resend'].map(name => <Stack.Screen name={name} key={name}
        options={{ title: { intro: 'The Waterfront Mom Club', login: 'Sign In', signup: 'Create Account', forgot: 'Forgot Password', resend: 'Resend Verification' }[name] }}>
        {() => renderScreen(null, name)}
      </Stack.Screen>)}
    </Stack.Navigator>}
  </NavigationContainer>;
}

export default function App() { return <GestureHandlerRootView style={{ flex: 1 }}><SafeAreaProvider><ClubApp /></SafeAreaProvider></GestureHandlerRootView>; }

const s = StyleSheet.create({
  centered:{ flex:1, alignItems:'center', justifyContent:'center', gap:14, padding:24, backgroundColor:palette.cream },
  intro:{ flex:1, backgroundColor:palette.ink }, introShade:{ ...StyleSheet.absoluteFillObject, backgroundColor:'#08171a9c' },
  introBrand:{ flex:1, justifyContent:'flex-end', gap:12, paddingHorizontal:26, paddingBottom:62 },
  introLogo:{ width:72, height:72, borderRadius:16 }, introKicker:{ color:palette.gold, fontSize:13, fontWeight:'700', letterSpacing:1.4, textTransform:'uppercase' },
  introTitle:{ color:palette.paper, fontFamily:'serif', fontSize:42, lineHeight:46 }, introCopy:{ color:palette.paper, fontSize:17, lineHeight:24, marginBottom:9 },
  introSkip:{ position:'absolute', top:18, right:20, minHeight:44, minWidth:60, alignItems:'center', justifyContent:'center', borderRadius:22, backgroundColor:'#07171a99' },
  introSkipText:{ color:'#fff', fontWeight:'700' },
  screenBody:{ flex:1 },
  authContent:{ maxWidth:520, paddingHorizontal:0, paddingTop:0, paddingBottom:34, gap:0 },
  authScene:{ height:190, backgroundColor:palette.ink, overflow:'hidden' },
  authSceneImage:{ width:'100%', height:'100%' },
  authSceneShade:{ ...StyleSheet.absoluteFillObject, backgroundColor:'#10262cb8' },
  authSceneText:{ position:'absolute', left:25, right:25, bottom:21, gap:5 },
  authSceneKicker:{ color:palette.gold, fontSize:10, fontWeight:'700', letterSpacing:2 },
  authSceneTitle:{ color:palette.paper, fontFamily:'serif', fontSize:28, lineHeight:32, maxWidth:310 },
  authSceneNote:{ color:'#e7ece6', fontSize:10, marginTop:5 },
  authPanel:{ borderRadius:0, borderWidth:0, paddingHorizontal:24, paddingTop:23, paddingBottom:30, gap:11, backgroundColor:palette.paper },
  authLinks:{ flexDirection:'row', flexWrap:'wrap', justifyContent:'space-between', gap:12 },
  authLink:{ minHeight:44, justifyContent:'center' },
  authLinkText:{ color:palette.sage, fontSize:14, fontWeight:'700', textDecorationLine:'underline' },
  aboutLink:{ alignSelf:'center', minHeight:44, justifyContent:'center', paddingHorizontal:8 },
  aboutLinkText:{ color:palette.sage, fontSize:14, fontWeight:'700', textDecorationLine:'underline' },
  authBrand:{ alignItems:'center', gap:9, marginBottom:12 }, authLogo:{ width:76, height:76, borderRadius:18 },
  authWordmark:{ color:palette.ink, fontFamily:'serif', fontSize:22, textAlign:'center' },
  passwordRow:{ position:'relative' }, passwordInput:{ paddingRight:56 },
  passwordToggle:{ position:'absolute', right:3, top:0, bottom:0, minWidth:44, minHeight:44, alignItems:'center', justifyContent:'center' },
  passwordEye:{ width:20, height:13, borderRadius:12, borderWidth:1.7, borderColor:palette.sage, alignItems:'center', justifyContent:'center' },
  passwordEyeActive:{ backgroundColor:palette.gold }, passwordPupil:{ width:5, height:5, borderRadius:3, backgroundColor:palette.sage },
  safe:{ flex:1, backgroundColor:palette.cream }, header:{ paddingHorizontal:16, paddingVertical:8, borderBottomWidth:1, borderColor:palette.line, backgroundColor:palette.paper, flexDirection:'row', alignItems:'center', gap:10 },
  menuButton:{ width:44, height:44, alignItems:'center', justifyContent:'center' }, headerBrand:{ flex:1 },
  headerLink:{ minHeight:44, justifyContent:'center', paddingHorizontal:6 },
  wordmark:{ fontFamily:'serif', fontSize:22, color:palette.ink }, brandSub:{ fontSize:10, fontWeight:'700', letterSpacing:3, color:palette.sage },
  content:{ width:'100%', maxWidth:740, alignSelf:'center', paddingHorizontal:21, paddingTop:22, paddingBottom:38, gap:13 },
  homeHero:{ backgroundColor:palette.ink, padding:23, gap:8, marginHorizontal:-21, marginTop:-22, marginBottom:10, minHeight:210, justifyContent:'center' },
  homeHeroKicker:{ color:palette.gold, fontSize:10, letterSpacing:1.8, fontWeight:'700' },
  homeHeroTitle:{ color:palette.paper, fontFamily:'serif', fontSize:33, lineHeight:37 },
  homeHeroCopy:{ color:'#e1ece5', fontSize:15, lineHeight:22 },
  memberHero:{ paddingBottom:16, borderBottomWidth:1, borderColor:palette.line, gap:5, marginBottom:4 },
  memberHeroTitle:{ fontFamily:'serif', color:palette.ink, fontSize:36, lineHeight:40 },
  profileHero:{ flexDirection:'row', alignItems:'center', padding:21, gap:14, borderRadius:19, backgroundColor:'#f3efe2', borderWidth:1, borderColor:'#dfd7c4' },
  profileMonogram:{ width:63, height:63, borderRadius:32, borderWidth:1, borderColor:'#a9884f', backgroundColor:palette.paper, alignItems:'center', justifyContent:'center' },
  profileMonogramText:{ fontFamily:'serif', fontSize:25, color:palette.sage },
  profileHeroCopy:{ flex:1, gap:3 }, profileTitle:{ fontFamily:'serif', fontSize:32, color:palette.ink },
  profileKicker:{ color:palette.sage, fontWeight:'700', fontSize:10, letterSpacing:1.15 },
  profileName:{ color:palette.sage, fontSize:16 },
  profileCard:{ backgroundColor:palette.paper, borderRadius:17, borderWidth:1, borderColor:'#dcded2', padding:18, gap:9 },
  profileAccess:{ backgroundColor:'#edf3e9', borderTopWidth:3, borderTopColor:'#b4995d' },
  profileBadge:{ alignSelf:'flex-start', backgroundColor:'#f3e7d0', color:'#604617', paddingVertical:5, paddingHorizontal:11, borderRadius:30, fontSize:13, fontWeight:'700' },
  profileBadgeActive:{ backgroundColor:'#dcebdd', color:'#174a36' },
  profileMuted:{ color:'#415e52', fontSize:14, lineHeight:21 },
  profileDisclosure:{ minHeight:44, flexDirection:'row', alignItems:'center', justifyContent:'space-between', gap:9, borderTopWidth:1, borderColor:'#dcded2' },
  kicker:{ color:palette.sage, fontSize:13, letterSpacing:1.4, fontWeight:'700', textTransform:'uppercase' },
  title:{ fontFamily:'serif', fontSize:30, lineHeight:35, color:palette.ink }, heading:{ fontFamily:'serif', fontSize:23, lineHeight:28, color:palette.ink },
  copy:{ color:palette.ink, lineHeight:24, fontSize:16 }, label:{ color:palette.ink, fontWeight:'600', fontSize:15 },
  cream:{ color:palette.gold }, light:{ color:palette.cream }, tip:{ backgroundColor:palette.ink, borderColor:palette.ink },
  panel:{ backgroundColor:palette.paper, padding:17, gap:9, borderRadius:5, borderWidth:1, borderColor:palette.line },
  partnerImage:{ width:'100%', aspectRatio:16/9, borderRadius:10, backgroundColor:'#ebe9e1' },
  partnerLogo:{ width:160, height:96 },
  statGrid:{ flexDirection:'row', flexWrap:'wrap', gap:10 },
  statCard:{ width:'48%', flexGrow:1, minHeight:96, backgroundColor:palette.paper, borderWidth:1, borderColor:palette.line, borderRadius:4, padding:13, justifyContent:'center' },
  statNumber:{ color:palette.sage, fontSize:25, fontWeight:'800' }, statLabel:{ color:palette.ink, fontSize:13, fontWeight:'600' },
  video:{ borderRadius:15, aspectRatio:16/9, width:'100%', backgroundColor:palette.ink, marginVertical:7 },
  button:{ alignSelf:'flex-start', minHeight:48, justifyContent:'center', paddingVertical:11, paddingHorizontal:18, borderRadius:3, backgroundColor:palette.ink },
  buttonBlock:{ alignSelf:'stretch', alignItems:'center' },
  secondary:{ backgroundColor:palette.paper, borderWidth:1, borderColor:palette.sage }, buttonText:{ fontWeight:'700', fontSize:15, color:'#fff' },
  secondaryText:{ color:palette.sage }, danger:{ backgroundColor:palette.danger }, dim:{ opacity:0.65 },
  inputBlock:{ gap:5 }, input:{ minHeight:48, paddingHorizontal:12, paddingVertical:9, borderColor:'#8eaaa0', borderWidth:1, borderRadius:2, backgroundColor:'#fff', color:palette.ink, fontSize:16 },
  check:{ minHeight:45, flexDirection:'row', alignItems:'center', gap:9 }, checkText:{ flexShrink:1 },
  box:{ width:24, height:24, borderWidth:1, borderColor:palette.sage, backgroundColor:palette.paper, color:palette.paper, borderRadius:4, textAlign:'center', fontWeight:'700', overflow:'hidden' },
  boxOn:{ backgroundColor:palette.sage }, filters:{ flexDirection:'row', flexWrap:'wrap', columnGap:13 },
  notice:{ padding:11, backgroundColor:'#e2e9db', color:'#183c31', borderRadius:8, fontSize:16 },
  error:{ padding:11, backgroundColor:'#f6dfda', color:palette.danger, borderRadius:8, fontSize:16 },
  bottomActions:{ flexDirection:'row', alignItems:'stretch', gap:3, backgroundColor:palette.paper, paddingTop:8, borderTopWidth:1, borderTopColor:palette.line },
  bottomAction:{ flex:1, alignItems:'center', justifyContent:'center', minWidth:0, minHeight:50, gap:3, paddingHorizontal:2, borderRadius:14, borderWidth:1, borderColor:'transparent' },
  bottomActionActive:{ backgroundColor:'#e9f1e6', borderColor:'#becda9' },
  bottomLabel:{ color:'#49655c', fontSize:11, fontWeight:'600', textAlign:'center' }, bottomLabelActive:{ color:'#21483e', fontWeight:'800' },
  drawer:{ backgroundColor:palette.cream }, drawerContent:{ paddingBottom:30 },
  drawerBrand:{ margin:14, marginBottom:20, padding:12, borderRadius:18, borderWidth:1, borderColor:palette.line, backgroundColor:'#edf3e9', flexDirection:'row', alignItems:'center' },
  drawerWordmark:{ flex:1, minWidth:0, paddingLeft:5 },
  drawerClose:{ width:44, height:44, borderRadius:22, alignItems:'center', justifyContent:'center', backgroundColor:palette.paper },
  drawerTitle:{ color:palette.ink, fontFamily:'serif', fontSize:20 }, drawerSub:{ color:'#6b5327', fontSize:10, fontWeight:'800', letterSpacing:2.5 },
  drawerGroup:{ marginBottom:16 }, drawerGroupTitle:{ color:'#6b5327', fontSize:11, fontWeight:'800', letterSpacing:1.35, textTransform:'uppercase', marginHorizontal:20, marginBottom:7 },
  drawerLink:{ flexDirection:'row', alignItems:'center', gap:12, minHeight:48, paddingHorizontal:15, paddingVertical:7, marginHorizontal:9, borderRadius:12, borderWidth:1, borderColor:'transparent' },
  drawerLinkActive:{ backgroundColor:palette.paper, borderColor:'#c3cdb7', borderLeftColor:'#947237', borderLeftWidth:3 },
  drawerLinkText:{ color:palette.ink, fontSize:15, fontWeight:'600', flexShrink:1 }, drawerLinkTextActive:{ color:'#21483e', fontWeight:'800' },
  drawerSignOut:{ color:palette.danger, fontSize:15, fontWeight:'600' },
});
