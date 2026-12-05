import React, { useEffect, useState } from 'react';
import { Alert, Linking, StyleSheet, Text, View } from 'react-native';
import { Image } from 'expo-image';
import { launchImageLibraryAsync } from 'expo-image-picker';
import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import { apiUrl, baseUrl, experienceDate, request } from './client.mjs';

const reasons = {
  privacy: 'Privacy or consent',
  harassment: 'Harassment or hate',
  inappropriate: 'Inappropriate content',
  other: 'Other policy violation',
};

export function Memories({ galleries, token, Button, Check }) {
  const [event, setEvent] = useState(null);
  const [album, setAlbum] = useState(null);
  const [file, setFile] = useState(null);
  const [consent, setConsent] = useState(false);
  const [expanded, setExpanded] = useState(null);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [refresh, setRefresh] = useState(0);
  const selected = galleries.find(item => item.id === event);

  useEffect(() => {
    if (!event || !selected) return;
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort('timeout'), 15000);
    let current = true;
    request('gallery', { token, params:{ experience:event }, signal:controller.signal })
      .then(result => { if (current) setAlbum(result); })
      .catch(failure => { if (current) setError(failure.name === 'AbortError' ? 'The album timed out. Try again.' : failure.message); })
      .finally(() => clearTimeout(timer));
    return () => { current = false; clearTimeout(timer); controller.abort(); };
  }, [event, token, refresh, !!selected]);

  async function choose() {
    setError('');
    try {
      const selection = await launchImageLibraryAsync({ mediaTypes:['images'], exif:false, selectionLimit:1 });
      if (!selection.canceled) {
        const asset = selection.assets[0];
        if (!asset?.uri || !asset.width || !asset.height) throw new Error('That image could not be opened.');
        const resize = asset.width >= asset.height
          ? { width:Math.min(asset.width,1280) } : { height:Math.min(asset.height,1280) };
        const context = ImageManipulator.manipulate(asset.uri);
        const image = await context.resize(resize).renderAsync();
        setFile(await image.saveAsync({ format:SaveFormat.JPEG, compress:0.83 }));
      }
    } catch (failure) { setError(failure.message); }
  }

  async function submit(action, options) {
    if (busy) return;
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 20000);
    setBusy(true); setError(''); setMessage('');
    try {
      const result = await request(action,{ ...options, token, signal:controller.signal });
      if (action === 'photo-upload') { setConsent(false); setFile(null); }
      setExpanded(null);
      setMessage(result.message);
      setRefresh(value => value + 1);
    } catch (failure) { setError(failure.name === 'AbortError' ? 'The upload or request timed out. Refresh before trying again.' : failure.message); }
    finally { setBusy(false); clearTimeout(timer); }
  }
  function upload() {
    const form = new FormData();
    form.append('experience',event);
    form.append('photo_consent','1');
    form.append('photo',{ uri:file.uri, name:'waterfront-photo.jpg', type:'image/jpeg' });
    submit('photo-upload',{ form });
  }
  function leaving() { setEvent(null); setFile(null); setConsent(false); setExpanded(null); setMessage(''); setError(''); setAlbum(null); }
  function mutate(action, photo, data = {}) { submit(action,{ data:{ photo_id:photo.id, ...data } }); }

  return <View style={s.screen}>
    <Text style={s.kicker}>Private event albums</Text><Text style={s.title}>Memories</Text>
    {!!error && <Text accessibilityRole="alert" style={s.error}>{error}</Text>}
    {!!message && <Text accessibilityLiveRegion="polite" style={s.copy}>{message}</Text>}
    {!selected ? <>
      <Text style={s.copy}>Albums are available only to checked-in guests after the club opens them.</Text>
      {galleries.length === 0 && <Text style={s.copy}>No albums are available yet.</Text>}
      {galleries.map(item => <View key={item.id} style={s.panel}>
        <Text style={s.heading}>{item.title}</Text><Text style={s.copy}>{experienceDate(item.ends_at)}</Text>
        <Button onPress={() => { setEvent(item.id); setAlbum(null); }}>Open album</Button>
      </View>)}
    </> : <>
      <Text style={s.heading}>{selected.title}</Text>
      <Button secondary disabled={busy} onPress={leaving}>All albums</Button>
      <Button secondary disabled={busy} onPress={() => { setError(''); setRefresh(value=>value+1); }}>Refresh album</Button>
      {album && <>
        <View style={s.panel}>
          <Text style={s.heading}>Share a photo for review</Text>
          <Button secondary onPress={() => Linking.openURL(baseUrl + '/index.php?view=guidelines').catch(() => setError('Could not open the guidelines.'))}>Photo guidelines</Button>
          <Check checked={consent} onPress={() => setConsent(!consent)} disabled={busy}>I accept the guidelines and have permission to share this image. No identifiable children appear in it.</Check>
          <Button secondary disabled={busy} onPress={choose}>{file ? 'Choose a different photo' : 'Choose a photo'}</Button>
          {file && <Image source={file.uri} cachePolicy="none" style={s.photo} contentFit="contain" accessibilityLabel="Your selected photo" />}
          <Button disabled={!consent || !file || busy} onPress={upload}>Send for review</Button>
        </View>
        {album.photos.length === 0 && <Text style={s.copy}>There are no photos in this album yet.</Text>}
        {album.photos.map(photo => <View style={s.panel} key={photo.id}>
          <Image source={{ uri:apiUrl('photo',{ photo_id:photo.id }), headers:{ Authorization:'Bearer ' + token, 'X-Waterfront-Session':'Bearer ' + token } }}
            cachePolicy="none" style={s.photo} contentFit="contain" accessibilityLabel="Photo from this private event" />
          {photo.own && <Text style={s.kicker}>Your photo · {photo.state === 'pending' ? 'Awaiting review' : photo.state}</Text>}
          {photo.tags.length > 0 && <Text style={s.copy}>Tagged: {photo.tags.join(', ')}</Text>}
          {photo.own ? <>
            {photo.state === 'approved' && album.taggable.length > 0 && <Button secondary disabled={busy}
              onPress={() => setExpanded(expanded?.id===photo.id?null:{id:photo.id, action:'tag'})}>Request a tag</Button>}
            {expanded?.id === photo.id && expanded.action === 'tag' && album.taggable.map(person => <Button key={person.id} secondary disabled={busy}
              onPress={() => mutate('photo-tag',photo,{recipient:person.id})}>{person.name}</Button>)}
            <Button danger disabled={busy} onPress={() => Alert.alert('Remove this photo?', 'This removes the photo and its tags from the album.', [
              { text:'Keep it', style:'cancel' }, { text:'Remove photo', style:'destructive', onPress:() => mutate('photo-remove',photo) },
            ])}>Remove my photo</Button>
          </> : <>
            {photo.my_tag === 'pending' && <Button disabled={busy} onPress={() => mutate('tag-response',photo,{accept:true})}>Accept my tag</Button>}
            {['pending','accepted'].includes(photo.my_tag) && <Button secondary disabled={busy}
              onPress={() => mutate('tag-response',photo,{accept:false})}>{photo.my_tag==='pending'?'Decline tag':'Remove my tag'}</Button>}
            <Button secondary disabled={busy} onPress={() => setExpanded({ id:photo.id, action:'photo-report' })}>Report photo</Button>
            <Button secondary disabled={busy} onPress={() => setExpanded({ id:photo.id, action:'member-report' })}>Report uploader</Button>
            {expanded?.id === photo.id && Object.entries(reasons).map(([value,label]) => <Button key={value} secondary disabled={busy}
              onPress={() => mutate(expanded.action,photo,{reason:value})}>{label}</Button>)}
            <Button secondary disabled={busy} onPress={() => Alert.alert('Block this member?', 'Neither of you will see the other’s photos or tags in the album.', [
              { text:'Cancel', style:'cancel' }, { text:'Block member', style:'destructive', onPress:() => mutate('photo-block',photo) },
            ])}>Block uploader</Button>
          </>}
        </View>)}
      </>}
    </>}
  </View>;
}

const s = StyleSheet.create({
  screen:{ gap:13 },
  title:{ fontFamily:'serif', fontSize:39, lineHeight:44, color:'#142f3a' },
  heading:{ fontFamily:'serif', fontSize:25, lineHeight:31, color:'#142f3a' },
  kicker:{ color:'#2c584d', fontSize:13, letterSpacing:1.4, fontWeight:'700', textTransform:'uppercase' },
  copy:{ color:'#142f3a', fontSize:16, lineHeight:24 },
  panel:{ padding:17, gap:10, backgroundColor:'#fffdf8', borderRadius:15, borderWidth:1, borderColor:'#c9cfbf' },
  photo:{ width:'100%', aspectRatio:4/3, borderRadius:10, backgroundColor:'#ebe9e1' },
  error:{ padding:11, borderRadius:8, backgroundColor:'#f6dfda', color:'#721f18' },
});
