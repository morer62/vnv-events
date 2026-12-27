import assert from 'node:assert/strict';
import { join } from 'node:path';

async function withViewportChecks(origin,cookie,viewports,check) {
    const { chromium }=await import('playwright');
    const browser=await chromium.launch({executablePath:process.env.WATERFRONT_QA_CHROME || undefined});
    try {
        const separator=cookie.indexOf('=');
        for (const [width,height] of viewports) {
            const context=await browser.newContext({viewport:{width,height},reducedMotion:'reduce'});
            try {
                await context.addCookies([{url:origin,name:cookie.slice(0,separator),value:cookie.slice(separator+1)}]);
                await check(await context.newPage(),width);
            } finally { await context.close(); }
        }
    } finally { await browser.close(); }
}

export async function testRosterActionInBrowser({base,origin,cookie,view,dir}) {
    await withViewportChecks(origin,cookie,[[320,740],[390,844],[768,900],[1440,900]],async (page,width) => {
        await page.goto(base+'/index.php?'+view,{waitUntil:'domcontentloaded'});
        const roster=page.getByRole('region',{name:'Confirmed guests',exact:true});
        const action=roster.getByRole('button',{name:'Check in',exact:true});
        await action.waitFor();
        const box=await action.boundingBox();
        assert.ok(box.x>=0);
        assert.ok(box.x+box.width<=width+1,'check-in action stays within the viewport');
        assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
        if (width<=640) {
            assert.ok(box.height>=44);
            assert.ok(await roster.evaluate(el=>el.scrollWidth<=el.clientWidth+1),'mobile roster needs no horizontal scrolling');
        } else {
            assert.equal(await roster.getByRole('table').evaluate(el=>getComputedStyle(el).display),'table');
        }
        await roster.screenshot({path:join(dir,'check-in-action-'+width+'.png'),animations:'disabled'});
    });
}

export async function testSponsorChatInBrowser({base,origin,cookie,member,dir}) {
    await withViewportChecks(origin,cookie,[[320,680],[390,460],[768,900],[1440,900]],async (page,width) => {
        await page.goto(base+'/index.php?view=messages&member='+member,{waitUntil:'domcontentloaded'});
        await page.getByRole('log',{name:'Messages'}).getByText('Hello, sponsor!',{exact:true}).waitFor();
        await page.waitForFunction(()=>{
            const send=document.querySelector('.chat-compose button').getBoundingClientRect();
            const back=document.querySelector('.chat-back')?.getBoundingClientRect();
            return document.documentElement.scrollWidth<=innerWidth+1 && send.height>=44
                && send.bottom<=innerHeight+1 && (!back?.height || back.height>=44);
        });
        await page.screenshot({path:join(dir,'sponsor-chat-'+width+'.png'),animations:'disabled'});
    });
}

export async function testMemberProfiles({base,member,guest,memberCookie,guestCookie,adminCookie,sponsorCookie,webAction,webRead,png}) {
    const view = 'view=profile';
    const peer = 'view=member-profile&member='+member.id;
    const photo = 'view=profile-photo&id='+member.id+'&slot=';
    const details = {action:'member-profile',community_profile:'1',bio:'A profile shared for local QA.',
        area:'Sunrise',social_instagram:'https://instagram.com/waterfront-test'};
    assert.equal((await webAction(view,memberCookie,{...details,social_instagram:'https://example.test/not-instagram'})).status,422);
    assert.equal((await webAction(view,memberCookie,details)).status,303);
    const profilePage = await (await webRead(view,memberCookie)).text();
    const csrf = profilePage.match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(csrf);
    const upload = (slot) => {
        const form = new FormData();
        for (const [key,value] of Object.entries({action:'profile-image-save',csrf,slot})) form.set(key,value);
        form.set('photo',new Blob([png],{type:'image/png'}),'artificial-profile-fixture.png');
        return fetch(base+'/index.php?'+view,{method:'POST',redirect:'manual',body:form,headers:{Cookie:memberCookie}});
    };
    for (let slot=0;slot<=6;slot++) assert.equal((await upload(slot)).status,303);
    assert.equal((await upload(7)).status,404);
    const hidden = await webRead(peer,guestCookie);
    assert.equal(hidden.status,200);
    assert.ok(!(await hidden.text()).includes(details.bio),'opt in to connections alone does not share your bio');
    assert.equal((await webRead(photo+0,guestCookie)).status,404);
    assert.equal((await fetch(base+'/index.php?'+photo+0)).status,401);
    const owner = await webRead(photo+0,memberCookie);
    assert.equal(owner.status,200);
    assert.equal(owner.headers.get('content-type'),'image/jpeg');
    assert.match(owner.headers.get('cache-control'),/private, no-store/);
    assert.equal((await webAction(view,memberCookie,{action:'profile-avatar-sharing',shared:'1'})).status,303);
    const shown = await (await webRead(peer,guestCookie)).text();
    assert.ok(shown.includes(member.name) && shown.includes('Send connection request'));
    for (const marker of [details.bio,'Fresh air &amp; water','https://instagram.com/waterfront-test','Portfolio photo 5']) {
        assert.ok(!shown.includes(marker),'Minimal profile should not disclose '+marker);
    }
    assert.ok(!shown.includes(member.email),'directory markup must not disclose the other member’s email');
    assert.equal((await webRead(photo+0,guestCookie)).status,200);
    for (const slot of [1,2,3,4,5,6]) assert.equal((await webRead(photo+slot,guestCookie)).status,404);
    assert.ok((await webRead(peer,sponsorCookie)).status>=400);
    assert.ok((await webRead(photo+0,sponsorCookie)).status>=400);
    const adminProfile=await webRead(peer,adminCookie);
    assert.equal(adminProfile.status,200);
    assert.ok(!(await adminProfile.text()).includes(details.bio),'Opening a profile as Level 1 respects private community fields');
    assert.equal((await webRead(photo+0,adminCookie)).status,404);
    assert.ok((await webRead('view=chat-feed&member='+guest.id,memberCookie)).status>=400);
    assert.equal((await webAction(view,memberCookie,{action:'profile-image-remove',slot:3})).status,303);
    assert.equal((await webRead(photo+3,guestCookie)).status,404);
    assert.equal((await upload(3)).status,303);
    const rich={...details,profile_editor:'1',bio:'**Hello** <script>alert(1)</script>\n- *Brunch*',
        'profile_interests[]':'fresh-air',share_with_review:'1',share_with_connections:'1'};
    const adminView='view=member-profile&member='+member.id;
    assert.equal((await webAction(view,memberCookie,rich)).status,303);
    const review=await (await webRead(adminView,adminCookie)).text();
    assert.match(review,/<strong>Hello<\/strong> &lt;script&gt;alert\(1\)&lt;\/script&gt;/);
    assert.match(review,/<li><em>Brunch<\/em><\/li>/);
    assert.match(review,/href="https:\/\/instagram.com\/waterfront-test"/);
    assert.match(review,/Fresh air &amp; water/);
    assert.equal((await webRead(photo+0,adminCookie)).status,200);
    assert.equal((await webRead(photo+1,adminCookie)).status,404);
    const preview=await (await webRead(peer,memberCookie)).text();
    assert.match(preview,/<strong>Hello<\/strong>/);
    assert.doesNotMatch(preview,/Sunrise|Portfolio photo|slot=1/);
    assert.doesNotMatch(await (await webRead(peer,guestCookie)).text(),/<strong>Hello<\/strong>/,'Only accepted peers can see opted-in details');
    assert.equal((await webRead(photo+0,guestCookie)).status,200,'Changing my bio does not reset avatar visibility');
}

export async function testConnectedChat({base,origin,member,guest,memberCookie,guestCookie,adminCookie,sponsorCookie,webAction,webRead,dir,browser}) {
    const peer='view=member-profile&member='+member.id;
    const shared=await (await webRead(peer,guestCookie)).text();
    assert.match(shared,/<strong>Hello<\/strong>/);
    assert.match(shared,/href="https:\/\/instagram.com\/waterfront-test"/);
    assert.doesNotMatch(shared,/Sunrise|Portfolio photo|Application introduction|<script>alert\(1\)/);
    assert.equal((await webAction('view=profile',memberCookie,{action:'member-profile',community_profile:'1',profile_editor:'1',
        bio:'**Hello**',area:'Sunrise',social_instagram:'https://instagram.com/waterfront-test'})).status,303);
    assert.doesNotMatch(await (await webRead(peer,guestCookie)).text(),/<strong>Hello<\/strong>/);
    assert.equal((await webRead('view=profile-photo&id='+member.id+'&slot=0',adminCookie)).status,404);
    const from = 'view=messages&member='+guest.id;
    const to = 'view=messages&member='+member.id;
    const feed = 'view=chat-feed&member='+member.id;
    const greeting = 'Hello from the brunch QA <3 & welcome!';
    const response = 'Thank you — see you at the next event.';
    const unreadReply = 'I will bring the invitation.';
    assert.equal((await webAction(from,memberCookie,{action:'chat-send',member:guest.id,message:greeting})).status,303);
    assert.equal((await webAction(to,guestCookie,{action:'chat-send',member:member.id,message:' '.repeat(3)})).status,422);
    assert.equal((await webAction(to,guestCookie,{action:'chat-send',member:member.id,message:'m'.repeat(1501)})).status,422);
    const inbox = await (await webRead('view=messages',guestCookie)).text();
    assert.ok(inbox.includes('1 unread'));
    const messages = await (await webRead(feed,guestCookie)).json();
    assert.deepEqual(messages.messages.map(m=>[m.mine,m.text]),[[false,greeting]]);
    for (const cookie of [adminCookie,sponsorCookie]) {
        assert.ok((await webRead(feed,cookie)).status>=400);
        assert.ok((await webAction(to,cookie,{action:'chat-send',member:member.id,message:'Not permitted'})).status>=400);
    }
    assert.equal((await fetch(base+'/index.php?'+feed)).status,401);
    assert.equal((await fetch(base+'/index.php?view=chat-inbox')).status,401);
    assert.equal((await webRead('view=chat-inbox',adminCookie)).status,403);
    assert.equal((await webAction(to,guestCookie,{action:'chat-read',latest:messages.latest,member:member.id})).status,303);
    assert.ok(!(await (await webRead('view=messages',guestCookie)).text()).includes('1 unread'));
    if (!browser) {
        assert.equal((await webAction(to,guestCookie,{action:'chat-send',member:member.id,message:response})).status,303);
    } else {
        const { chromium } = await import('playwright');
        const shared = await chromium.launch({executablePath:process.env.WATERFRONT_QA_CHROME || undefined});
        const pageFor = async (cookie,width) => {
            const context=await shared.newContext({viewport:{width,height:880},reducedMotion:'reduce'});
            const split=cookie.indexOf('=');
            await context.addCookies([{url:origin,name:cookie.slice(0,split),value:cookie.slice(split+1)}]);
            return context.newPage();
        };
        try {
            const receiver=await pageFor(memberCookie,1440);
            const sender=await pageFor(guestCookie,390);
            await receiver.goto(base+'/index.php?view=profile',{waitUntil:'domcontentloaded'});
            const gallery=receiver.locator('#profile-photos');
            const editor=gallery.locator('#wf-edit-photos');
            const remove=gallery.getByRole('button',{name:'Remove portfolio photo 1'});
            assert.equal(await editor.locator('select').isVisible(),false);
            for (const width of [390,1440]) {
                await receiver.setViewportSize({width,height:880});
                await gallery.scrollIntoViewIfNeeded();
                assert.equal(await gallery.locator('[data-wf-remove-photo]:visible').count(),7);
                const sizes=await gallery.locator('.wf-portfolio-strip img').evaluateAll(images =>
                    images.map(image => [image.clientWidth,image.clientHeight]));
                assert.equal(sizes.length,7);
                assert.ok(sizes.every(([w,h]) => w===sizes[0][0] && h===sizes[0][1] && w>0 && w<=210));
                assert.ok(await receiver.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                await gallery.screenshot({path:join(dir,'profile-photos-'+width+'.png'),animations:'disabled'});
            }
            receiver.once('dialog',dialog=>dialog.dismiss());
            await remove.click();
            assert.equal(await remove.isVisible(),true);
            const savedPhoto=await webRead('view=profile-photo&id='+member.id+'&slot=2',memberCookie);
            const buffer=Buffer.from(await savedPhoto.arrayBuffer());
            receiver.once('dialog',dialog=>dialog.accept());
            await remove.click();
            await remove.waitFor({state:'detached'});
            assert.equal(await gallery.locator('[data-wf-remove-photo]').count(),6);
            await gallery.locator('.wf-portfolio-add').click();
            assert.equal(await editor.locator('img').count(),0);
            assert.equal(await editor.locator('select').inputValue(),'2');
            assert.equal(await editor.locator('option').filter({hasText:'(replace)'}).count(),6);
            await editor.locator('input[type=file]').setInputFiles({name:'photo.jpg',mimeType:'image/jpeg',buffer});
            await editor.getByRole('button',{name:'Save photo',exact:true}).click();
            await remove.waitFor();
            await gallery.locator('.wf-portfolio-add').click();
            assert.equal(await editor.locator('option').filter({hasText:'(replace)'}).count(),7);
            await editor.locator('summary').click();
            const portfolio=receiver.getByRole('dialog',{name:'Private portfolio'});
            await receiver.locator('.wf-portfolio-strip a').first().click();
            await portfolio.getByText('1 / 7').waitFor();
            await receiver.keyboard.press('ArrowLeft');
            await portfolio.getByText('7 / 7').waitFor();
            await receiver.keyboard.press('Escape');
            await portfolio.waitFor({state:'hidden'});
            await receiver.locator('.wf-portrait-header img[src*="slot=1"]').waitFor();
            assert.equal(await receiver.locator('.wf-portrait-landscape small').count(),0);
            await receiver.goto(base+'/index.php?'+from,{waitUntil:'domcontentloaded'});
            await sender.goto(base+'/index.php?view=member-profile&member='+member.id,{waitUntil:'domcontentloaded'});
            await sender.getByRole('heading',{name:member.name,exact:true}).waitFor();
            assert.equal(await sender.locator('.wf-portrait-landscape img').getAttribute('src'),'assets.php?file=home-terrace');
            assert.equal(await sender.locator('img[src*="slot=1"]').count(),0);
            assert.equal(await sender.getByRole('link',{name:/Instagram/}).count(),0);
            assert.equal(await sender.getByRole('img',{name:/Portfolio photo/}).count(),0);
            assert.ok(await sender.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
            await sender.screenshot({path:join(dir,'member-community-profile-mobile.png'),animations:'disabled'});
            await sender.getByRole('link',{name:'Message',exact:true}).click();
            await sender.getByRole('log',{name:'Messages'}).getByText(greeting,{exact:true}).waitFor();
            for (const [width,height] of [[320,680],[390,460],[820,880],[1024,760],[390,880]]) {
                await sender.setViewportSize({width,height});
                await sender.getByRole('button',{name:'Send',exact:true}).waitFor();
                await sender.waitForFunction(()=>{
                    const rect=document.querySelector('.chat-compose button').getBoundingClientRect();
                    const input=document.querySelector('.chat-compose input[name="message"]').getBoundingClientRect();
                    return document.documentElement.scrollWidth<=innerWidth+1 && rect.height>=44
                        && rect.bottom<=innerHeight+1 && (innerWidth>440 || rect.top<input.bottom);
                });
            }
            await sender.getByRole('textbox',{name:'Message',exact:true}).fill(response);
            await sender.getByRole('button',{name:'Send',exact:true}).click();
            await sender.getByRole('log',{name:'Messages'}).getByText(response,{exact:true}).waitFor();
            // The other member sees the response without navigating or reloading.
            await receiver.getByRole('log',{name:'Messages'}).getByText(response,{exact:true}).waitFor({timeout:12000});
            for (const [page,label] of [[sender,'mobile'],[receiver,'desktop']]) {
                assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                await page.screenshot({path:join(dir,'member-chat-'+label+'.png'),animations:'disabled'});
            }
            const seen=await (await webRead('view=chat-feed&member='+guest.id,memberCookie)).json();
            assert.equal((await webAction(from,memberCookie,{action:'chat-read',member:guest.id,latest:seen.latest})).status,303);
            await receiver.clock.install();
            await receiver.goto(base+'/index.php?view=messages',{waitUntil:'domcontentloaded'});
            await sender.getByRole('textbox',{name:'Message',exact:true}).fill(unreadReply);
            await sender.getByRole('button',{name:'Send',exact:true}).click();
            await sender.getByRole('log',{name:'Messages'}).getByText(unreadReply,{exact:true}).waitFor();
            await receiver.clock.runFor(15500);
            const unreadCard=receiver.getByRole('link',{name:new RegExp(guest.name)});
            await unreadCard.getByText(unreadReply,{exact:true}).waitFor();
            assert.equal(await unreadCard.getByLabel('1 unread').count(),1);
            await receiver.screenshot({path:join(dir,'member-inbox-live.png'),animations:'disabled'});
            await sender.getByRole('link',{name:/All conversations/}).click();
            await sender.getByRole('link',{name:new RegExp(member.name)}).waitFor();
        } finally { await shared.close(); }
    }
    const sent = await (await webRead('view=chat-feed&member='+guest.id,memberCookie)).json();
    assert.deepEqual(sent.messages.map(m=>[m.mine,m.text]),[[true,greeting],[false,response],...(browser?[[false,unreadReply]]:[])]);
    console.log('Level 5 private profiles and two-way messages verified with separate sessions.');
}

export async function testPhotoReplyInBrowser({base,origin,memberId,guestId,memberCookie,guestCookie,album,text,dir}) {
    const { chromium }=await import('playwright');
    const browser=await chromium.launch({executablePath:process.env.WATERFRONT_QA_CHROME || undefined});
    async function pageFor(cookie,width){
        const context=await browser.newContext({viewport:{width,height:844},reducedMotion:'reduce'});
        const separator=cookie.indexOf('=');
        await context.addCookies([{url:origin,name:cookie.slice(0,separator),value:cookie.slice(separator+1)}]);
        return context.newPage();
    }
    try {
        const guest=await pageFor(guestCookie,390);
        const uploader=await pageFor(memberCookie,1440);
        await uploader.goto(base+'/index.php?view=messages&member='+guestId,{waitUntil:'domcontentloaded'});
        await guest.goto(base+'/index.php?'+album,{waitUntil:'domcontentloaded'});
        await guest.getByRole('link',{name:'Reply privately',exact:true}).click();
        await guest.waitForURL(new RegExp('member='+memberId+'&photo_id='));
        await guest.getByText('Replying privately to an event photo.',{exact:false}).waitFor();
        await guest.waitForFunction(()=>document.querySelector('.chat-topbar').getBoundingClientRect().top>=document.querySelector('.wf-topbar').getBoundingClientRect().bottom-1);
        await guest.getByRole('textbox',{name:'Message',exact:true}).fill(text);
        await guest.getByRole('button',{name:'Send',exact:true}).click();
        const incoming=uploader.getByRole('log',{name:'Messages'}).locator('article').filter({hasText:text});
        await incoming.getByRole('link',{name:'Reply to an event photo'}).waitFor({timeout:14000});
        assert.equal(await guest.getByRole('log',{name:'Messages'}).getByText(text,{exact:true}).count(),1);
        await guest.waitForFunction(()=>document.querySelector('.chat-topbar').getBoundingClientRect().top>=document.querySelector('.wf-topbar').getBoundingClientRect().bottom-1);
        await uploader.screenshot({path:join(dir,'waterfront-photo-reply-desktop.png'),animations:'disabled'});
        await guest.screenshot({path:join(dir,'waterfront-photo-reply-mobile.png'),animations:'disabled'});
        await guest.goto(base+'/index.php?'+album);
        assert.equal(await guest.getByText(text,{exact:true}).count(),0);
        console.log('Private photo reply arrived in the uploader’s active browser, with no public comment.');
    } finally { await browser.close(); }
}
