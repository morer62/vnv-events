import React, { useEffect, useRef, useState } from 'react';
import { Ionicons } from '@expo/vector-icons';
import { DrawerActions, NavigationContainer, createNavigationContainerRef } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createDrawerNavigator, DrawerContentScrollView } from '@react-navigation/drawer';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { AccessibilityInfo, AppState, Image, KeyboardAvoidingView, Linking, Platform, Pressable, RefreshControl, ScrollView, StatusBar, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { getItemAsync, setItemAsync, deleteItemAsync, WHEN_UNLOCKED_THIS_DEVICE_ONLY } from 'expo-secure-store';
import { Image as ExpoImage } from 'expo-image';
import { VideoView, useVideoPlayer } from 'expo-video';
import { baseUrl, categories, experienceDate, request, tabsForRole } from './src/client.mjs';
import { ClubPanel } from './src/ClubPanel';

import { useFonts } from 'expo-font';
import { Baskervville_400Regular, Baskervville_400Regular_Italic } from '@expo-google-fonts/baskervville';
import { DMSans_400Regular, DMSans_600SemiBold } from '@expo-google-fonts/dm-sans';

const SESSION = 'waterfront.session';
const palette = { ink: '#172e24', sage: '#265440', cream: '#f8f5ed', paper: '#fffdf8', gold: '#d6c4a2', line: '#d8d3c6', danger: '#721f18' };
const empty = { user: null };
const emptyOperations = { overview: null, experiences: [], archived_experiences: [], staff: [], assignments: [], capacities:null, partners:[] };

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

// Level 4 retains the existing native assignment and check-in flow.
function ClubDrawer({ navigation, tabs, activeTab, onSelect, onSignOut }) {
  const groups = [['Event Operations', tabs.filter(item => item !== 'Profile')], ['Account', ['Profile']]];
  return <DrawerContentScrollView style={s.drawer} contentContainerStyle={s.drawerContent}>
    <View style={s.drawerBrand}><Text style={s.drawerTitle}>THE WATERFRONT</Text><Text style={s.drawerSub}>MOM CLUB</Text></View>
    {groups.map(([group, items]) => <View key={group} style={s.drawerGroup}>
      <Text style={s.drawerGroupTitle}>{group}</Text>
      {items.map(item => <Pressable key={item} accessibilityRole="button" accessibilityState={{ selected: activeTab === item }}
        style={[s.drawerLink, activeTab === item && s.drawerLinkActive]}
        onPress={() => { navigation.closeDrawer(); onSelect(item); }}>
        <Ionicons name={navigationIcons[item] || 'ellipse-outline'} size={20} color={activeTab === item ? palette.gold : '#d6e4df'} />
        <Text style={s.drawerLinkText}>{item}</Text>
      </Pressable>)}
    </View>)}
    <Pressable accessibilityRole="button" style={s.drawerLink} onPress={() => { navigation.closeDrawer(); onSignOut(); }}>
      <Ionicons name="log-out-outline" size={20} color="#f2a8a0" /><Text style={s.drawerSignOut}>Sign Out</Text>
    </Pressable>
  </DrawerContentScrollView>;
}

function ClubBottomActions({ state, navigation }) {
  const insets = useSafeAreaInsets();
  return <View style={[s.bottomActions, { paddingBottom: Math.max(insets.bottom, 9) }]}>
    {state.routes.filter(route => !['Notifications','Partners'].includes(route.name)).map(route => {
      const selected = state.routes[state.index]?.key === route.key;
      return <Pressable key={route.key} accessibilityRole="button" accessibilityLabel={route.name}
        accessibilityState={{ selected }} style={s.bottomAction} onPress={() => navigation.navigate(route.name)}>
        <Ionicons name={navigationIcons[route.name] || 'ellipse-outline'} size={24} color={selected ? palette.gold : '#d9e1dc'} />
        <Text numberOfLines={1} style={[s.bottomLabel, selected && s.bottomLabelActive]}>{route.name}</Text>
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
  const [focused, setFocused] = useState(false);
  return <View style={s.inputBlock}><Text style={s.label}>{label}</Text>
    <View style={password && s.passwordRow}><TextInput accessibilityLabel={label} style={[s.input, password && s.passwordInput, focused && s.inputFocus]} onFocus={() => setFocused(true)} onBlur={() => setFocused(false)} selectionColor="#936922" value={value} onChangeText={change} secureTextEntry={password && !visible}
      autoCapitalize={email || password ? 'none' : 'words'} autoCorrect={!email && !password}
      keyboardType={email ? 'email-address' : 'default'} multiline={multiline} maxLength={maxLength}
      autoComplete={autoComplete ?? (email ? 'email' : password ? 'password' : 'name')} />
    {password && <Pressable accessibilityRole="button" accessibilityLabel={visible ? 'Hide password' : 'Show password'}
      accessibilityState={{ selected: visible }} style={s.passwordToggle} onPress={() => setVisible(show => !show)}>
      <Ionicons name={visible ? 'eye-off-outline' : 'eye-outline'} size={22} color={palette.sage} />
    </Pressable>}</View>
  </View>;
}
function IntroScreen({ onDone }) {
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
      if (event.status === 'error') { setFailed(true); complete(); }
      if (event.status === 'readyToPlay') start();
    });
    if (player.status === 'readyToPlay') start();
    // Give the 7.5-second introduction time to finish even on slower devices.
    const failsafe = setTimeout(complete, 10500);
    return () => { ended.remove(); progress.remove(); status.remove(); clearTimeout(failsafe); };
  }, [player]);
  return <SafeAreaView style={s.intro}>
    <Image source={require('./assets/member-home-terrace-v1.webp')} style={StyleSheet.absoluteFill} blurRadius={24} accessible={false} />
    <View style={s.filmBackdrop} />
    <View style={s.film}>
      {!failed && <VideoView player={player} style={StyleSheet.absoluteFill} contentFit="contain" surfaceType="textureView" nativeControls={false} onFirstFrameRender={() => setFirstFrame(true)} />}
      {(!firstFrame || failed) && <Image source={require('./assets/club-intro-poster.jpg')} style={StyleSheet.absoluteFill} resizeMode="contain" accessibilityLabel="Waterfront club film still" />}
    </View>
    <Pressable accessibilityRole="button" accessibilityLabel="Skip introduction" onPress={complete} style={s.introSkip}>
      <Text style={s.introSkipText}>Skip</Text>
    </Pressable>
  </SafeAreaView>;
}

function ClubApp() {
  const [fontsReady, fontError] = useFonts({Baskervville_400Regular, Baskervville_400Regular_Italic, DMSans_400Regular, DMSans_600SemiBold});
  const [token, setToken] = useState(null);
  const [data, setData] = useState(empty);
  const [operations, setOperations] = useState(emptyOperations);
  const [roster, setRoster] = useState([]);
  const [selectedEvent, setSelectedEvent] = useState('');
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
  const [counties, setCounties] = useState([]);
  const [county, setCounty] = useState('');
  const [referralCode, setReferralCode] = useState('');
  const [program, setProgram] = useState('member');
  const [terms, setTerms] = useState(false);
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
    setName(''); setEmail(''); setCounty(''); setReferralCode(''); setTerms(false); setProgram('member');
    setOperations(emptyOperations);
    setRoster([]);
    setSelectedEvent('');
    setTab('Home');
    setPage('login');
    setPassword('');
    await deleteItemAsync(SESSION);
  }
  async function reload(authToken) {
    const id = ++requests.current;
    setRefreshing(true);
    const ctl = new AbortController();
    const timeout = setTimeout(() => ctl.abort(), 14000);
    try {
      const loadHome = nonce => request(authToken ? 'session' : 'home', { token: authToken, signal: ctl.signal, params: authToken ? { session_check: nonce } : undefined });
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
      if (authToken && next.user?.role === 'staff' && next.user?.status === 'active') {
        const nextOperations = await request('operations', { token: authToken, signal: ctl.signal });
        if (id !== requests.current) return;
        setOperations(nextOperations);
      } else {
        setOperations(emptyOperations);
      }
      if (next.counties) setCounties(next.counties);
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
        if (action === 'check-in' && selectedEvent) {
          const nextRoster = await request('roster', { token, params: { experience: selectedEvent } });
          setRoster(nextRoster.attendees);
        }
      }
      if (action === 'signup') navigate('login');
      if (result.message) { setNotice(result.message); AccessibilityInfo.announceForAccessibility(result.message); }
    } catch (e) {
      if (token && e.status === 401) await clearSession();
      setError(e.name === 'AbortError' ? 'The connection timed out. Please refresh before retrying.' : e.message);
    } finally { clearTimeout(timeout); mutations.current = false; setBusy(false); }
  }
  function web(view) {
    Linking.openURL(baseUrl + '/index.php?view=' + view).catch(() => setError('Unable to open the link.'));
  }
  const updateName = () => submit('profile', { name: name || data.user.name });
  const active = data.user?.status === 'active';
  const staff = active && data.user?.role === 'staff';
  const displayedExperiences = operations.experiences;
  const tabs = tabsForRole('staff');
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
  function renderScreen(tab, page) { return <SafeAreaView style={s.safe}>
    {authenticated && <View style={s.header}>
      <Pressable accessibilityRole="button" accessibilityLabel="Open navigation menu" style={s.menuButton}
        onPress={() => navigationRef.isReady() && navigationRef.dispatch(DrawerActions.openDrawer())}>
        <Ionicons name="menu-outline" size={26} color={palette.sage} />
      </Pressable>
      <View style={s.headerBrand}><Text style={s.wordmark} accessibilityRole="header">The Waterfront</Text><Text style={s.brandSub}>MOM CLUB</Text></View>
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
      <View style={s.authBrand}>
        <Text style={s.authWordmark}>The Waterfront</Text>
        <View style={s.brandLine}><View style={s.rule}/><Text style={s.brandClub}>MOM CLUB</Text><View style={s.rule}/></View>
      </View>
      <ExpoImage
        source={require('./assets/member-home-terrace-v1.webp')}
        style={s.authScene}
        contentFit="contain"
        allowDownscaling={false}
        accessible={false}
      />
      <View style={[s.panel, s.authPanel]}>
        <Text accessibilityRole="header" style={s.authTitle}>{{ signup:'Create your account', login:'Welcome back', forgot:'Reset your password', resend:'Verify your email' }[page]}</Text>
        {page !== 'login' && <Text style={s.copy}>{page === 'signup' ? 'Choose how you’d like to join the club.' : 'We’ll send a secure link to your email.'}</Text>}
        {page === 'signup' && <Input label="Your name" value={name} change={setName} />}
        <Input label="Email address" value={email} change={setEmail} email />
        {page === 'signup' && <>
          <Text style={s.label}>How would you like to join?</Text>
          <View style={s.authLinks}>{[['member','Member'],['sponsor','Vendor / Sponsor']].map(([value,label]) =>
            <Check key={value} checked={program===value} onPress={() => setProgram(value)}>{label}</Check>)}</View>
          <Text style={s.label}>Your county</Text>
          {!counties.length && <Button secondary onPress={() => reload(null)}>Reload service areas</Button>}
          {counties.map(item => <Check key={item} checked={county===item} onPress={() => setCounty(item)}>{item}</Check>)}
          <Input label="Referral code (optional)" maxLength={10} value={referralCode} change={setReferralCode} autoComplete="off" />
        </>}
        {['signup','login'].includes(page) && <Input key={page} label={page === 'signup' ? 'Password (at least 8 characters)' : 'Password'} value={password} change={setPassword} autoComplete={page === 'signup' ? 'new-password' : 'current-password'} password />}
        {page === 'login' && <View style={s.authLinks}>
          <View style={s.secure}><Ionicons name="lock-closed-outline" size={15} color={palette.sage}/><Text style={s.authHelp}>Secure access</Text></View>
          <Pressable accessibilityRole="button" onPress={() => navigate('forgot')} style={s.authLink}><Text style={s.authLinkText}>Forgot Password?</Text></Pressable>
        </View>}
        {page === 'signup' && <>
          <Check checked={terms} onPress={() => setTerms(!terms)}>I am 18 or older and accept the club terms.</Check>
          <Button secondary onPress={() => web('terms')}>Read the terms</Button>
        </>}
        <Button block disabled={busy || page === 'signup' && (!terms || !county || password.length < 8)}
          onPress={() => submit(page, page === 'signup' ? { email, password, name, county, program, referral_code:referralCode, adult_terms: terms }
            : page === 'login' ? { email, password } : { email })}>
          {busy ? 'Please wait…' : page === 'login' ? 'Sign In' : page === 'signup' ? 'Create Account' : 'Send email'}
        </Button>
        {page === 'login' ? <>
          <View style={s.authLinks}>
            <Text style={s.authHelp}>Don't have an account?</Text>
            <Pressable accessibilityRole="button" onPress={() => navigate('signup')} style={s.authLink}><Text style={s.authLinkText}>Create account</Text></Pressable>
          </View>
          <Pressable accessibilityRole="button" onPress={() => navigate('resend')} style={s.aboutLink}><Text style={s.aboutLinkText}>Resend verification</Text></Pressable>
        </> : <Pressable accessibilityRole="button" onPress={() => navigate('login')} style={s.aboutLink}><Text style={s.aboutLinkText}>Back to Sign In</Text></Pressable>}
        {page === 'login' && <Pressable accessibilityRole="button" onPress={() => navigate('intro')} style={s.aboutLink}><Ionicons name="play-circle-outline" size={18} color={palette.sage}/><Text style={s.aboutLinkText}>Watch the club film</Text></Pressable>}
      </View></> : null}
      {staff && tab === 'Home' ? <>
        <View style={s.homeHero}><Text style={s.homeHeroKicker}>EVENT TEAM</Text>
          <Text style={s.homeHeroTitle}>The moments you help make.</Text>
          <Text style={s.homeHeroCopy}>Welcome back, {data.user.name}. Your assigned experiences and guest check-in are right here.</Text>
        </View>
        <Text style={s.heading}>Your assignments</Text>
        {!operations.experiences.length && <Text style={s.copy}>No experiences have been assigned to you yet.</Text>}
        <Button onPress={() => setTab('Experiences')}>View assigned experiences</Button>
      </> : null}
      {staff && tab === 'Experiences' ? <>
        <Text style={s.kicker}>Club operations</Text><Text style={s.title}>Assigned Experiences</Text>
        {!displayedExperiences.length && <Text style={s.copy}>No experiences to display.</Text>}
        {displayedExperiences.map(item => <View key={item.id} style={s.panel}>
          <Text style={s.kicker}>{item.status} · {categories[item.category] || item.category}</Text>
          <Text style={s.heading}>{item.title}</Text>
          <Text style={s.copy}>{experienceDate(item.starts_at)} · {item.location}</Text>
          <Text style={s.copy}>Capacity: {item.capacity}</Text>
          <Button secondary onPress={() => openRoster(item.id)}>Open roster</Button>
        </View>)}
      </> : null}
      {staff && tab === 'Check-in' ? <>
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
      {authenticated && tab === 'Profile' ? <>
        <Text style={s.kicker}>Your account</Text><Text style={s.title}>Profile</Text>
        <View style={s.profileCard}>
          <Text style={s.heading}>Account details</Text><Text style={s.profileMuted}>{data.user.email}</Text>
          <Input label="Display name" value={name || data.user.name} change={setName} maxLength={120} />
          <Button secondary disabled={busy} onPress={updateName}>Save display name</Button>
        </View>
        <Button secondary disabled={busy} onPress={() => submit('logout', {})}>Sign out</Button>
        <Button secondary onPress={() => web('privacy')}>Privacy & account help</Button>
      </> : null}
    </ScrollView></KeyboardAvoidingView>
  </SafeAreaView>; }

  if (starting || (!fontsReady && !fontError)) return <SafeAreaView style={s.centered}><Text style={s.copy}>Opening the club…</Text></SafeAreaView>;
  if (!authenticated && token) return <SafeAreaView style={s.centered}>
    <Text style={s.heading}>Reconnect to the club</Text>
    {error ? <Text accessibilityRole="alert" style={s.error}>{error}</Text> : null}
    <Button onPress={() => reload(token)}>Try again</Button>
    <Button secondary onPress={() => { clearSession().catch(() => setError('Unable to remove the saved session.')); }}>Sign out on this device</Button>
  </SafeAreaView>;

  if (authenticated && !staff) return <ClubPanel token={token} onExit={clearSession} />;
  return <NavigationContainer key={authenticated ? 'member-navigation' : 'guest-navigation'} ref={navigationRef}>
    {authenticated ? <Drawer.Navigator
      drawerContent={props => <ClubDrawer {...props} tabs={tabs} activeTab={activeTab} onSelect={setTab}
        onSignOut={() => submit('logout', {})} />}
      screenOptions={{ headerShown: false, swipeEnabled: true, drawerStyle: { width: 300, backgroundColor: palette.ink } }}>
      <Drawer.Screen name="Panel" options={{ title: 'Dashboard' }}>
        {() => <Tab.Navigator tabBar={props => <ClubBottomActions {...props} />}
          screenListeners={({ route }) => ({ focus: () => setActiveTab(route.name) })}
          screenOptions={{ headerShown: false }}>
          {tabs.map(label => <Tab.Screen name={label} key={label} options={{ title: label }}>
            {() => renderScreen(label, page)}
          </Tab.Screen>)}
        </Tab.Navigator>}
      </Drawer.Screen>
    </Drawer.Navigator> : <Stack.Navigator initialRouteName={page === 'intro' ? 'intro' : 'login'} screenOptions={{ headerShown: false }}>
      <Stack.Screen name="intro" options={{ headerShown: false }}>
        {() => <IntroScreen onDone={() => { setPage('login'); if (navigationRef.isReady()) navigationRef.resetRoot({ index: 0, routes: [{ name: 'login' }] }); }} />}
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
  intro:{ flex:1, backgroundColor:palette.ink, justifyContent:'center' },
  filmBackdrop:{ ...StyleSheet.absoluteFillObject, backgroundColor:'#102e27ab' },
  film:{ width:'100%', aspectRatio:16/9, maxHeight:'100%' },
  introSkip:{ position:'absolute', top:18, right:20, minHeight:44, minWidth:60, alignItems:'center', justifyContent:'center', borderRadius:22, backgroundColor:'#07171a99' },
  introSkipText:{ color:'#fff', fontWeight:'700' },
  screenBody:{ flex:1 },
  authContent:{maxWidth:520,paddingHorizontal:16,paddingVertical:16,gap:0,flexGrow:1,justifyContent:'center'},
  authHelp:{color:palette.ink,fontSize:13,alignSelf:'center',fontFamily:'DMSans_400Regular'},
  secure:{flexDirection:'row',alignItems:'center',gap:5},
  authScene:{width:'100%',aspectRatio:3/2,overflow:'hidden',borderTopLeftRadius:22,borderTopRightRadius:22,backgroundColor:'#f0debd'},
  authPanel:{borderRadius:0,borderBottomLeftRadius:22,borderBottomRightRadius:22,borderTopWidth:0,paddingHorizontal:20,paddingTop:20,paddingBottom:14,gap:12,backgroundColor:palette.paper},
  authTitle:{fontFamily:'Baskervville_400Regular',fontSize:32,lineHeight:40,color:palette.ink,textAlign:'center'},
  authLinks:{flexDirection:'row',flexWrap:'wrap',justifyContent:'space-between',alignItems:'center',gap:5},
  authLink:{minHeight:44,justifyContent:'center'},
  authLinkText:{color:palette.sage,fontSize:14,fontFamily:'DMSans_600SemiBold'},
  aboutLink:{alignSelf:'center',minHeight:44,justifyContent:'center',paddingHorizontal:8,flexDirection:'row',alignItems:'center',gap:6},
  aboutLinkText:{color:palette.sage,fontSize:14,fontFamily:'DMSans_600SemiBold'},
  authBrand:{alignItems:'center',marginBottom:18},brandLine:{flexDirection:'row',alignItems:'center',gap:10},
  rule:{width:26,height:1,backgroundColor:'#b88d46'},brandClub:{fontFamily:'DMSans_600SemiBold',fontSize:11,letterSpacing:3.4,color:palette.sage},
  authWordmark:{color:palette.ink,fontFamily:'Baskervville_400Regular_Italic',fontSize:30,lineHeight:38,textAlign:'center'},
  passwordRow:{ position:'relative' }, passwordInput:{ paddingRight:56 },
  passwordToggle:{ position:'absolute', right:3, top:0, bottom:0, minWidth:44, minHeight:44, alignItems:'center', justifyContent:'center' },
  safe:{ flex:1, backgroundColor:palette.cream }, header:{ paddingHorizontal:16, paddingVertical:8, borderBottomWidth:1, borderColor:palette.line, backgroundColor:palette.paper, flexDirection:'row', alignItems:'center', gap:10 },
  menuButton:{ width:44, height:44, alignItems:'center', justifyContent:'center' }, headerBrand:{ flex:1 },
  headerLink:{ minHeight:44, justifyContent:'center', paddingHorizontal:6 },
  wordmark:{ fontFamily:'serif', fontSize:22, color:palette.ink }, brandSub:{ fontSize:10, fontWeight:'700', letterSpacing:3, color:palette.sage },
  content:{ width:'100%', maxWidth:740, alignSelf:'center', paddingHorizontal:21, paddingTop:22, paddingBottom:38, gap:13 },
  homeHero:{ backgroundColor:palette.ink, padding:23, gap:8, marginHorizontal:-21, marginTop:-22, marginBottom:10, minHeight:210, justifyContent:'center' },
  homeHeroKicker:{ color:palette.gold, fontSize:10, letterSpacing:1.8, fontWeight:'700' },
  homeHeroTitle:{ color:palette.paper, fontFamily:'serif', fontSize:33, lineHeight:37 },
  homeHeroCopy:{ color:'#e1ece5', fontSize:15, lineHeight:22 },
  profileCard:{ backgroundColor:palette.paper, borderRadius:17, borderWidth:1, borderColor:'#dcded2', padding:18, gap:9 },
  profileMuted:{ color:palette.sage, fontSize:14 }, light:{ color:palette.cream },
  kicker:{ color:palette.sage, fontSize:13, letterSpacing:1.4, fontWeight:'700', textTransform:'uppercase' },
  title:{ fontFamily:'serif', fontSize:30, lineHeight:35, color:palette.ink }, heading:{ fontFamily:'serif', fontSize:23, lineHeight:28, color:palette.ink },
  copy:{ color:palette.ink, lineHeight:24, fontSize:16 }, label:{ color:palette.ink, fontFamily:'DMSans_600SemiBold', fontSize:14 },
  panel:{ backgroundColor:palette.paper, padding:17, gap:9, borderRadius:5, borderWidth:1, borderColor:palette.line },
  button:{ alignSelf:'flex-start', minHeight:48, justifyContent:'center', paddingVertical:11, paddingHorizontal:18, borderRadius:24, backgroundColor:palette.ink },
  buttonBlock:{ alignSelf:'stretch', alignItems:'center' },
  secondary:{ backgroundColor:palette.paper, borderWidth:1, borderColor:palette.sage }, buttonText:{ fontFamily:'DMSans_600SemiBold', fontSize:16, color:'#fff' },
  secondaryText:{ color:palette.sage }, danger:{ backgroundColor:palette.danger }, dim:{ opacity:0.65 },
  inputBlock:{gap:5},input:{minHeight:50,paddingHorizontal:14,paddingVertical:9,borderColor:'#acb5a8',borderWidth:1,borderRadius:12,backgroundColor:'#fff',color:palette.ink,fontSize:16,fontFamily:'DMSans_400Regular'},
  inputFocus:{borderColor:'#9a7131',borderWidth:2,paddingHorizontal:13,paddingVertical:8},
  check:{ minHeight:45, flexDirection:'row', alignItems:'center', gap:9 }, checkText:{ flexShrink:1 },
  box:{ width:24, height:24, borderWidth:1, borderColor:palette.sage, backgroundColor:palette.paper, color:palette.paper, borderRadius:4, textAlign:'center', fontWeight:'700', overflow:'hidden' },
  boxOn:{ backgroundColor:palette.sage }, filters:{ flexDirection:'row', flexWrap:'wrap', columnGap:13 },
  notice:{ padding:11, backgroundColor:'#e2e9db', color:'#183c31', borderRadius:8, fontSize:16 },
  error:{ padding:11, backgroundColor:'#f6dfda', color:palette.danger, borderRadius:8, fontSize:16 },
  bottomActions:{ flexDirection:'row', alignItems:'center', backgroundColor:palette.ink, paddingTop:8, borderTopWidth:1, borderTopColor:'#354a4d' },
  bottomAction:{ flex:1, alignItems:'center', justifyContent:'center', minHeight:52, gap:3, paddingHorizontal:2 },
  bottomLabel:{ color:'#d9e1dc', fontSize:10, fontWeight:'700' }, bottomLabelActive:{ color:palette.gold },
  drawer:{ backgroundColor:palette.ink }, drawerContent:{ paddingBottom:30 },
  drawerBrand:{ margin:14, marginBottom:20, padding:18, borderRadius:3, borderWidth:1, borderColor:'#496056', backgroundColor:'#1c4146' },
  drawerTitle:{ color:palette.paper, fontFamily:'serif', fontSize:19 }, drawerSub:{ color:palette.gold, fontSize:10, fontWeight:'800', letterSpacing:3 },
  drawerGroup:{ marginBottom:16 }, drawerGroupTitle:{ color:palette.gold, fontSize:11, fontWeight:'800', letterSpacing:1.5, textTransform:'uppercase', marginHorizontal:20, marginBottom:7 },
  drawerLink:{ flexDirection:'row', alignItems:'center', gap:12, minHeight:48, paddingHorizontal:15, marginHorizontal:9, borderRadius:11 },
  drawerLinkActive:{ backgroundColor:'#2f554d' }, drawerLinkText:{ color:palette.paper, fontSize:15, fontWeight:'600' }, drawerSignOut:{ color:'#f2a8a0', fontSize:15, fontWeight:'600' },
});
