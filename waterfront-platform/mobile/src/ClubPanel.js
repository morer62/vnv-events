import React, { useEffect, useMemo, useRef, useState } from 'react';
import { BackHandler, Linking, Platform, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { WebView } from 'react-native-webview';
import { destination, homeUrl, isPanelMessage, panelSource, panelTabs, panelUrl } from './panel.mjs';

export function ClubPanel({ token, onExit }) {
  const web = useRef(null);
  const currentPage = useRef(null);
  const history = useRef(false);
  const source = useMemo(() => panelSource(token), [token]);
  const [tabs, setTabs] = useState([]);
  const [url, setUrl] = useState(homeUrl);
  const [error, setError] = useState('');
  const [attempt, setAttempt] = useState(0);
  const exiting = useRef(false);
  const navigate = href => web.current?.injectJavaScript(
    'window.location.assign(' + JSON.stringify(href) + '); true;'
  );
  useEffect(() => {
    const back = BackHandler.addEventListener('hardwareBackPress', () => {
      if (history.current) {
        web.current?.goBack();
        return true;
      }
      if (url === homeUrl) return false;
      navigate('?view=home');
      return true;
    });
    return () => back.remove();
  }, [url]);

  const open = target => {
    if (destination(target) === 'external') {
      Linking.openURL(target).catch(() => setError('This link could not be opened.'));
    } else if (destination(target) === 'panel') navigate(target);
  };
  const failed = () => setError('The club could not be reached. Please try again.');
  const exit = () => {
    if (exiting.current) return;
    exiting.current = true;
    onExit().catch(() => setError('Could not clear this device’s session.'));
  };
  return <SafeAreaView style={s.panel}>
    <WebView key={attempt} ref={web} source={source} originWhitelist={['*']}
      applicationNameForUserAgent="WaterfrontClub"
      cacheEnabled={false} incognito sharedCookiesEnabled={false} thirdPartyCookiesEnabled={false}
      allowFileAccess={false} mixedContentMode="never" javaScriptCanOpenWindowsAutomatically={false}
      allowsBackForwardNavigationGestures={Platform.OS === 'ios'}
      onShouldStartLoadWithRequest={req => {
        if (destination(req.url) === 'panel') return true;
        if (req.isTopFrame !== false) open(req.url);
        return false;
      }}
      onLoadStart={({nativeEvent}) => { currentPage.current = nativeEvent.url; }}
      onOpenWindow={({nativeEvent}) => open(nativeEvent.targetUrl)}
      onMessage={({nativeEvent}) => {
        if (!isPanelMessage(nativeEvent.url, currentPage.current, Platform.OS)) return;
        if (nativeEvent.data === 'session-missing') {
          setTabs([]);
          setError('Your web session expired. Reconnect to the club.');
        } else {
          const nextTabs = panelTabs(nativeEvent.data);
          if (nextTabs.length) setTabs(nextTabs);
        }
      }}
      onLoadEnd={({nativeEvent}) => {
        if (destination(nativeEvent.url) !== 'panel') return;
        // A PHP cookie may expire independently of the native session.
        web.current?.injectJavaScript(`(() => {
          const panel = document.querySelector('[data-panel-shell]');
          if (panel?.dataset.mobileTabs) {
            window.ReactNativeWebView.postMessage(panel.dataset.mobileTabs);
          } else if (!panel && document.querySelector('a[href="?view=login"]') &&
            !location.search.includes('view=login')) {
            window.ReactNativeWebView.postMessage('session-missing');
          }
        })(); true;`);
      }}
      onNavigationStateChange={state => {
        currentPage.current = state.url;
        if (destination(state.url) !== 'panel') return;
        history.current = state.canGoBack;
        setUrl(state.url);
        if (/\?view=login(?:[&#]|$)/.test(state.url)) exit();
      }}
      onHttpError={({nativeEvent}) => {
        if (nativeEvent.url === homeUrl && nativeEvent.statusCode === 401) exit();
        else if (nativeEvent.url === homeUrl && nativeEvent.statusCode >= 500) failed();
      }}
      onError={failed} onContentProcessDidTerminate={failed} onRenderProcessGone={failed}
    />
    {error ? <View style={s.recovery}>
      <Text accessibilityRole="alert">{error}</Text>
      <Pressable accessibilityRole="button" onPress={() => {
        setError(''); setTabs([]); setAttempt(n => n+1);
      }}><Text style={s.retry}>Try again</Text></Pressable>
    </View> : null}
    {tabs.length > 0 && <View style={s.bar}>{tabs.map(({key,href,label,icon}) => {
      const selected = url.split('#')[0] === panelUrl + href.split('#')[0] &&
        (key === 'community' ? url.endsWith('#private-connections') : key !== 'profile' || !url.endsWith('#private-connections'));
      return <Pressable key={key} style={s.action} accessibilityRole="button"
        accessibilityState={{selected}} accessibilityLabel={label} onPress={() => navigate(href)}>
        <View style={[s.icon,selected && s.iconActive]}>
          <Ionicons name={selected ? icon.replace('-outline','') : icon} size={21} color={selected ? '#fffdf8' : '#445d51'} />
        </View>
        <Text style={[s.label, selected && s.selected]}>{label}</Text>
      </Pressable>;
    })}</View>}
  </SafeAreaView>;
}

const s = StyleSheet.create({
  panel:{flex:1,backgroundColor:'#fffdf8'},
  bar:{flexDirection:'row',borderTopWidth:1,borderTopColor:'#dedacc',backgroundColor:'#fffdf8',paddingHorizontal:3},
  action:{flex:1,minHeight:64,alignItems:'center',justifyContent:'flex-start',gap:4,paddingVertical:7},
  icon:{width:40,height:30,alignItems:'center',justifyContent:'center',borderRadius:16},
  iconActive:{backgroundColor:'#204732',borderWidth:1,borderColor:'#b38b43'},
  label:{fontSize:11,fontFamily:'DMSans_400Regular',color:'#445d51',textAlign:'center'},
  selected:{color:'#164939',fontFamily:'DMSans_600SemiBold'},
  recovery:{padding:18,alignItems:'center',gap:10},
  retry:{color:'#164939',fontWeight:'700',padding:12},
});
