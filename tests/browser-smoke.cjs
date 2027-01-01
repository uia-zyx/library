/* Real UI smoke after Docker starts. Optional --fixture exercises only the
 * compiled Vue bundle with local deterministic responses, never a backend claim.
 */
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const base = process.argv[2] || 'http://127.0.0.1:8080';
const output = process.argv[3] || 'docs/screenshots';
const fixture = process.argv.includes('--fixture');
const prefix = fixture ? 'fixture-' : '';
const demo = [
    ['Лесные истории','А. Светлов','Природа',4.9],
    ['Город и звёзды','М. Орлов','Фантастика',4.8],
    ['Путь домой','Е. Мирова','Проза',4.7],
    ['Далёкие берега','И. Волков','Приключения',4.6],
    ['Тихое утро','Н. Березина','Проза',4.8],
    ['Остров открытий','П. Лисов','Приключения',4.5],
].map(([title,author,genrename,reting],i)=>({id:i+1,title,author,genrename,reting,genre:'demo',release:'2022',status:'Доступна',description:'Демонстрационная книга для проверки интерфейса. Это не опубликованное издание.',bookimg:null}));
async function fixtureRoutes(page) {
    await page.route('**/api/**', async route=>{
        const url=new URL(route.request().url()), p=url.pathname;
        const reply=(data,status=200)=>route.fulfill({status,contentType:'application/json',body:JSON.stringify(data)});
        if (p==='/api/authcheck') return reply({}, url.searchParams.has('anonymous') || !(route.request().headers().authorization||'').includes('fixture-token')?401:200);
        if (p==='/api/getawards') return reply({data:[]});
        if (['/api/getnewbooks','/api/getpopularbooks'].includes(p)) return reply({data:demo});
        if (p==='/api/getgenres') return reply({data:[{genre:'demo',genrename:'Демонстрационные книги',id:1}]});
        if (p==='/api/getaction') return reply({data:[{id:1,title_action:'Литературные открытия',img_action:null},{id:2,title_action:'Время читать',img_action:null}]});
        if (p.startsWith('/api/getbookid/')) return reply({data:demo.find(b=>b.id===Number(p.split('/').pop())),watch:0});
        if (p.startsWith('/api/getcommentbook/')) return reply({data:[]});
        if (p.startsWith('/api/addwatchbook/')) return reply({},401);
        if (p==='/api/searchbook') return reply({data:demo.filter(b=>b.title.toLowerCase().includes((url.searchParams.get('query')||'').toLowerCase()))});
        if (p==='/api/favourites') {
            const raw=route.request().postData()||'';
            const ids=raw.match(/\[\s*\d+(?:\s*,\s*\d+)*\s*\]/);
            return reply({data:ids?demo.filter(b=>JSON.parse(ids[0]).includes(b.id)):[]});
        }
        if (p.startsWith('/api/readbook/')) return reply({data:'Первая строка\nВторая строка. <img src=x onerror="window.__readerXss=true"> <script>window.__readerXss=true</script>'});
        return reply({data:[]});
    });
}
async function checkOverflow(page, label) {
    const overflow = await page.evaluate(()=>document.documentElement.scrollWidth > window.innerWidth+2);
    assert.equal(overflow,false,label+' has horizontal overflow');
}
async function capture(page,name) {
    await page.evaluate(()=>document.fonts.ready);
    await page.screenshot({path:path.join(output,prefix+name+'.png'),animations:'disabled',fullPage:false});
}
(async()=>{
    await fs.mkdir(output,{recursive:true});
    const browser=await chromium.launch({headless:true, ...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}), args:['--no-sandbox','--disable-dev-shm-usage']});
    const failures=[];
    try {
        for(const [name,viewport] of [['desktop',{width:1440,height:960}],['mobile',{width:390,height:844}]]) {
            const context=await browser.newContext({viewport,deviceScaleFactor:1,isMobile:name==='mobile',hasTouch:name==='mobile',reducedMotion:'reduce'});
            const page=await context.newPage(); page.on('pageerror',e=>failures.push(e.message));
            if(fixture) await fixtureRoutes(page);
            await page.goto(base,{waitUntil:'domcontentloaded'});
            await page.locator('.library-hero h1').waitFor();
            await page.locator('.Book .book-title').first().waitFor({timeout:20000});
            await checkOverflow(page,name+' home');
            await capture(page,name+'-home');
            const title=(await page.locator('.Book .book-title').first().innerText()).trim();
            assert.ok(title);
            await page.locator('.hero-search input').fill(title);
            await page.locator('.hero-search button').click();
            await page.waitForURL(/\/search\?/);
            await page.locator('.Book .book-title').first().waitFor({timeout:20000});
            await checkOverflow(page,name+' search');
            if(name==='desktop') await capture(page,'desktop-search');
            await page.locator('.Book .favourite-button').first().click();
            assert.equal(await page.locator('.Book .favourite-button').first().getAttribute('aria-pressed'),'true');
            await page.locator(name==='mobile'?'.menumobile a[href="/favourites"]':'.library-nav a[href="/favourites"]').click();
            await page.waitForURL(/\/favourites$/);
            await page.locator('.Book').first().waitFor({timeout:20000});
            assert.equal(await page.locator('.Book .book-title').first().innerText(),title);
            await checkOverflow(page,name+' favorites');
            await page.locator('.Book .book-title').first().click();
            await page.waitForURL(/\/Bookadout\//i);
            await page.locator('.book-detail h1.page-heading').waitFor();
            await page.waitForFunction(()=>document.querySelector('.book-detail h1.page-heading')?.textContent?.trim().length>0);
            if(await page.locator('.modalInfo button').isVisible()) await page.locator('.modalInfo button').click();
            await checkOverflow(page,name+' detail');
            if(name==='desktop') await capture(page,'desktop-detail');
            await page.goto(base+'/books');
            await page.locator('.genre-list a').first().waitFor({timeout:20000});
            await page.locator('.Book').first().waitFor({timeout:20000});
            await checkOverflow(page,name+' catalogue');
            await capture(page,name+'-catalogue');
            // Exercise guest account pages and the actual router catch-all without
            // submitting forms (no registration or outbound email during smoke).
            await page.goto(base+'/login');
            await page.getByRole('heading',{name:'Вход',exact:true}).waitFor();
            assert.ok(await page.getByRole('textbox',{name:'Электронная почта'}).isVisible());
            await checkOverflow(page,name+' login');
            await capture(page,name+'-login');
            await page.getByRole('link',{name:'Регистрация',exact:true}).click();
            await page.waitForURL(/\/registration$/);
            await page.getByRole('heading',{name:'Регистрация',exact:true}).waitFor();
            for(const label of ['Фамилия','Имя','Отчество','Электронная почта']) {
                assert.ok(await page.getByRole('textbox',{name:label,exact:true}).isVisible());
            }
            await checkOverflow(page,name+' registration');
            await capture(page,name+'-registration');
            await page.goto(base+'/library-not-found-smoke');
            await page.locator('.missing-copy h1').waitFor();
            assert.ok((await page.locator('.missing-kicker').innerText()).includes('404'));
            assert.ok(await page.locator('.orbit-earth').isVisible());
            assert.ok(await page.locator('.orbit-rocket').isVisible());
            assert.equal(await page.locator('.rocket-orbit').evaluate(el=>getComputedStyle(el).animationName),'none');
            // Verify that the retained rocket really travels the orbit when
            // motion is allowed, and is still present in reduced-motion mode.
            await page.emulateMedia({reducedMotion:'no-preference'});
            const transformBefore=await page.locator('.rocket-orbit').evaluate(el=>getComputedStyle(el).transform);
            await page.waitForTimeout(300);
            const transformAfter=await page.locator('.rocket-orbit').evaluate(el=>getComputedStyle(el).transform);
            assert.notEqual(transformAfter,transformBefore,'rocket must rotate around Earth');
            await page.emulateMedia({reducedMotion:'reduce'});
            await checkOverflow(page,name+' not found');
            await capture(page,name+'-404');
            await page.getByRole('link',{name:'Открыть каталог',exact:true}).click();
            await page.waitForURL(/\/books$/);
            await page.locator('.Book').first().waitFor({timeout:20000});
            await page.goto(base+'/library-not-found-smoke');
            await page.getByRole('link',{name:'← На главную',exact:true}).click();
            await page.waitForURL(base+'/');
            await page.locator('.library-hero h1').waitFor();
            if(fixture && name==='desktop') {
                await page.evaluate(()=>localStorage.setItem('token','fixture-token'));
                await page.goto(base+'/read/1');
                await page.locator('.ReadText').waitFor();
                await page.waitForFunction(()=>document.querySelector('.ReadText')?.textContent?.includes('Первая строка'));
                assert.ok((await page.locator('.ReadText').textContent()).includes('<img src=x'));
                assert.equal(await page.locator('.ReadText img,.ReadText script').count(),0);
                assert.equal(await page.evaluate(()=>window.__readerXss),undefined);
            }
            await context.close();
        }
        assert.deepEqual(failures,[]);
        console.log((fixture?'FIXTURE ONLY (compiled UI, simulated API)':'REAL APP')+' browser smoke: desktop + mobile catalogue, search, favourite, detail, login, registration and 404 passed.');
    } finally { await browser.close(); }
})().catch(err=>{console.error(err);process.exit(1)});
