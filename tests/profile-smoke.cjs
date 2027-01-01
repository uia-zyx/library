/* Real compiled Vue profile smoke against a local deterministic mock API.
 * No backend/authentication claim; no external traffic or actual account is used.
 * Usage: node tests/profile-smoke.cjs http://127.0.0.1:18196 docs/screenshots
 */
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const real = process.argv.includes('--real');
const base = process.argv[2] || 'http://127.0.0.1:18196';
const output = process.argv[3] || '/tmp/profile-shots';
const token = 'fixture-profile-session';
const book = { id: 1, title: 'Лесные истории', author: 'А. Светлов', genre: 'demo', genrename: 'Проза', reting: 4.9, status: 'Доступна', description: 'Вымышленная книга для UI-теста.', bookimg: null };
const initial = { id: 7, first_name: 'Анна', last_name: 'Соколова', patronymic: 'Ильинична', email: 'reader@example.test', avatar: null, about_img: null, about_information: 'Люблю путешествовать по книжным мирам. Собираю истории о природе, людях и путешествиях.' };
async function mount(context) {
    await context.addInitScript(token => { localStorage.setItem('token', token); localStorage.setItem('infopanelprofile','false'); }, token);
    const page = await context.newPage();
    const errors = []; page.on('pageerror', e => errors.push(e.message));
    let profile = {...initial}, saveAttempts = 0, missingUserRequests = 0, collectionDeletes = 0, revoke = 0;
    let collections = [{id:12,namecollection:'Любимое о природе',books:[book]}, {id:13,namecollection:'На выходные',books:[]}];
    let sessions = [{id:1,api_token:token,browser:'Windows',ip:'127.0.0.1',type:'IPv4'}, {id:2,api_token:'fixture-other-session',browser:'Android',ip:'192.0.2.1',type:'IPv4'}];
    await page.route('**/api/**', async route => {
        const p = new URL(route.request().url()).pathname;
        const reply = (data,status=200) => route.fulfill({ status, contentType:'application/json', body:status===204 ? '' : JSON.stringify(data) });
        if(p==='/api/authcheck') return reply({status:true});
        if(p==='/api/authadmincheck') return reply({},401);
        if(p==='/api/getprofile') return reply({data:profile});
        if(p==='/api/updateprofile') {
            saveAttempts++;
            const posted = route.request().postData();
            assert.ok(!posted.includes('name="email"'), 'Auth email must not be changed by profile update');
            assert.ok(posted.includes('Изменённое описание'));
            if(saveAttempts === 1) return reply({errors:{first_name:['Проверка отклонения данных.']}},422);
            profile={...profile,first_name:'Мария',about_information:'Изменённое описание'};return reply({},204);
        }
        if(p==='/api/getuser/undefined') { missingUserRequests++;return reply({},404); }
        if(p==='/api/getuser/7') return reply({data:{...profile,sum_comments:12,sum_likes:17,sum_watchbooks:{allWatch:42,uniqueWatch:29}}});
        if(p==='/api/getuser/99') { missingUserRequests++; return reply({},404); }
        if(p==='/api/award/7') return reply({data:[{id:1,taskitem:{level:0,name:'Первые отзывы'}}]});
        if(p==='/api/getawards') return reply({data:[{awardUsers:{id:7,first_name:'Анна',last_name:'Соколова'},sunPoints:40}]});
        if(p==='/api/gettokens') return reply({data:sessions});
        if(p==='/api/logout') { revoke++; sessions=sessions.filter(s=>s.id!==2); return reply({},204); }
        if(p==='/api/getcollection') return reply({data:collections});
        if(p==='/api/dellCollection/12') { collectionDeletes++; if(collectionDeletes===1)return reply({},500); collections=collections.filter(c=>c.id!==12);return reply({},204); }
        return reply({data:[]});
    });
    return {page,errors,counters:()=>({saveAttempts,missingUserRequests,collectionDeletes,revoke})};
}
async function overflow(page, context) {
    await page.waitForTimeout(100);
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1), `${context}: horizontal overflow`);
}
(async()=> {
    await fs.mkdir(output,{recursive:true});
    const browser = await chromium.launch({ headless:true, ...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}), args:['--no-sandbox','--disable-dev-shm-usage'] });
    try {
        // Real mode is intended only for the isolated Compose demo with a
        // synthetic test account. The caller must pass its token out of band.
        if (real) {
            assert.ok(['127.0.0.1','localhost','[::1]'].includes(new URL(base).hostname), 'Use a local Compose instance');
            const realToken = process.env.LIBRARY_PROFILE_TEST_TOKEN;
            assert.ok(realToken && realToken.length > 10, 'Synthetic test token required');
            for (const [name,viewport] of [['desktop',{width:1440,height:960}],['mobile',{width:390,height:844}]]) {
                const context=await browser.newContext({viewport,deviceScaleFactor:1,isMobile:name==='mobile',hasTouch:name==='mobile',reducedMotion:'reduce'});
                await context.addInitScript(value=>{localStorage.setItem('token',value);localStorage.setItem('infopanelprofile','false');},realToken);
                const page=await context.newPage(); const errors=[];page.on('pageerror',()=>errors.push('Page error'));
                await page.goto(base+'/profile',{waitUntil:'domcontentloaded'});
                await page.getByLabel('Имя',{exact:true}).waitFor();
                assert.ok(await page.getByLabel('Имя',{exact:true}).inputValue(),'Authenticated nonempty profile');
                await overflow(page,name+' real profile');
                await page.screenshot({path:path.join(output,`${name}-profile.png`),fullPage:true});
                await page.getByRole('link',{name:'Моя карточка',exact:true}).click();
                await page.locator('.reader-name h1').waitFor();
                await page.waitForFunction(()=>!document.querySelector('.reader-awards [role=status]'));
                assert.equal(await page.locator('.reader-awards [role=alert]').count(),0,'Awards request failed');
                await overflow(page,name+' real card');
                await page.screenshot({path:path.join(output,`${name}-mycard.png`),fullPage:true});
                await page.getByRole('link',{name:'Сеансы',exact:true}).click(); await page.getByText('Текущий сеанс',{exact:true}).waitFor();
                await overflow(page,name+' real sessions');
                if(name==='desktop')await page.screenshot({path:path.join(output,'desktop-sessions.png'),fullPage:true});
                await page.getByRole('link',{name:'Коллекции',exact:true}).click(); await page.waitForFunction(()=>!document.querySelector('.collections-section [role=status]'));
                assert.equal(await page.locator('.collections-section [role=alert]').count(),0,'Collections request failed');
                await overflow(page,name+' real collections');
                if(name==='desktop')await page.screenshot({path:path.join(output,'desktop-collections.png'),fullPage:true});
                assert.deepEqual(errors,[]);await context.close();
            }
            console.log('REAL LOCAL COMPOSE: authenticated profile/card, session and collection views, desktop/mobile screenshots PASS');
            return;
        }
        for (const [name,viewport] of [['desktop',{width:1440,height:960}],['mobile',{width:390,height:844}]]) {
            const context=await browser.newContext({viewport,deviceScaleFactor:1, isMobile:name==='mobile',hasTouch:name==='mobile',reducedMotion:'reduce'});
            const {page,errors,counters}=await mount(context);
            await page.goto(base+'/profile',{waitUntil:'domcontentloaded'});
            await page.getByLabel('Имя',{exact:true}).waitFor();
            assert.equal(await page.getByLabel('Имя',{exact:true}).inputValue(),'Анна');
            assert.equal(await page.getByLabel('Электронная почта',{exact:true}).getAttribute('readonly'),'');
            await overflow(page,name+' profile');
            await page.screenshot({path:path.join(output,`fixture-${name}-profile.png`),fullPage:true});
            await page.getByLabel('Имя',{exact:true}).fill('Мария'); await page.getByLabel('Обо мне').fill('Изменённое описание');
            await page.getByRole('button',{name:'Сохранить изменения'}).click();
            await page.getByText('Проверка отклонения данных.').waitFor();
            assert.equal(await page.getByLabel('Имя',{exact:true}).inputValue(),'Мария');
            await page.getByRole('button',{name:'Сохранить изменения'}).click();
            await page.getByText('Изменения сохранены.').waitFor();
            assert.equal(counters().saveAttempts,2);
            await page.getByRole('link',{name:'Моя карточка',exact:true}).click();
            await page.getByRole('heading',{name:'Мария Соколова',exact:true}).waitFor();
            await page.getByText('Первые отзывы').waitFor();
            await overflow(page,name+' card');
            await page.screenshot({path:path.join(output,`fixture-${name}-mycard.png`),fullPage:true});
            assert.equal(counters().missingUserRequests,0,'MyCard requested missing ID');
            await page.getByRole('link',{name:'Коллекции',exact:true}).click();
            const collectionButton=page.locator('.collection-toggle').filter({hasText:'Любимое о природе'});
            await collectionButton.click(); await page.getByText('Лесные истории',{exact:true}).first().waitFor();
            await overflow(page,name+' collections');
            if(name==='desktop') await page.screenshot({path:path.join(output,'fixture-desktop-collections.png'),fullPage:true});
            await page.getByRole('button',{name:'Удалить коллекцию Любимое о природе'}).click();
            await page.getByText('Не удалось удалить коллекцию. Попробуйте снова.').waitFor();
            await page.getByRole('button',{name:'Удалить коллекцию Любимое о природе'}).click();
            await collectionButton.waitFor({state:'detached'}); assert.equal(counters().collectionDeletes,2);
            await page.getByRole('link',{name:'Сеансы',exact:true}).click(); await page.getByText('Текущий сеанс',{exact:true}).waitFor();
            assert.equal(await page.getByRole('button',{name:'Завершить сеанс'}).count(),1);
            await overflow(page,name+' sessions');
            if(name==='desktop') await page.screenshot({path:path.join(output,'fixture-desktop-sessions.png'),fullPage:true});
            await page.getByRole('button',{name:'Завершить сеанс'}).click(); await page.getByText('Android',{exact:true}).waitFor({state:'detached'});
            assert.equal(counters().revoke,1);
            await page.getByRole('link',{name:'Рейтинг',exact:true}).click(); await page.getByRole('link',{name:/Соколова Анна/}).waitFor();
            await overflow(page,name+' rating');
            await page.goto(base+'/user/99'); await page.getByText('Читатель не найден').waitFor(); await page.waitForTimeout(250);
            assert.equal(counters().missingUserRequests,1,'Unexpected repeated requests for missing user');
            assert.deepEqual(errors,[]);
            await context.close();
        }
        console.log('FIXTURE ONLY: profile, rejected and successful saves, card, session revocation, collection error/delete, rating, missing user, desktop and mobile overflow PASS');
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
