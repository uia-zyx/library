/* Compiled admin UI fixture. Provider and auth responses are deliberately mocked.
 * Separate book_metadata_http.php covers real Laravel authorization and DB. */
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const base = process.argv[2] || 'http://127.0.0.1:8080';
const output = process.argv[3] || null;
async function main() {
    const browser = await chromium.launch({headless:true, ...(process.env.CHROMIUM_PATH ? {executablePath:process.env.CHROMIUM_PATH}:{}), args:['--no-sandbox','--disable-dev-shm-usage']});
    if (output) await fs.mkdir(output,{recursive:true});
    try {
        for (const [name, viewport] of [['desktop',{width:1440,height:960}], ['mobile',{width:390,height:844}]]) {
            const page = await browser.newPage({viewport, reducedMotion:'reduce'});
            const errors=[];
            const searches=[];
            const saves=[];
            page.on('pageerror', e=>errors.push(e.message));
            page.on('dialog', d=>d.accept());
            await page.addInitScript(()=>localStorage.setItem('token','fixture-token'));
            await page.route('**/api/**', async route=>{
                const p=new URL(route.request().url()).pathname;
                const reply=(data,status=200)=>route.fulfill({status,contentType:'application/json',body:status===204?'':JSON.stringify(data)});
                if (p==='/api/authadmincheck'||p==='/api/authcheck') return reply({data:true});
                if (p==='/api/getgenres') return reply({data:[{id:1,genre:'novel',genrename:'Роман'}]});
                if (p==='/api/getstatus') return reply({data:[{id:1,status:'Доступна'}]});
                if (p==='/api/admin/book-metadata/search') {
                    const query=route.request().postDataJSON(); searches.push(query);
                    assert.equal(route.request().headers().authorization,'Bearer fixture-token');
                    if (query.provider==='all') return reply({data:[{source:'openlibrary',source_id:'OL42W',source_url:'https://openlibrary.org/works/OL42W',title:'Тестовая книга',author:'Автор теста',release:'1900'}],providers:{openlibrary:'ok',gutenberg:'unavailable'}});
                    return reply({data:[{source:'gutenberg',source_id:'42',source_url:'https://www.gutenberg.org/ebooks/42',title:'Книга из тестового каталога',author:'Автор каталога',release:''}],providers:{gutenberg:'ok'}});
                }
                if (p==='/api/createbook') {
                    saves.push(route.request().postData());
                    return reply(null,204);
                }
                return reply({data:[]});
            });
            await page.goto(base+'/admin/addbooks',{waitUntil:'domcontentloaded'});
            await page.locator('#metadata-query').waitFor({timeout:20000});
            await page.locator('#metadata-query').fill('Тест');
            await page.locator('.metadata-search button[type=submit]').click();
            await page.locator('.metadata-result').first().waitFor();
            assert.equal(searches[0].provider,'all');
            assert.ok(await page.locator('.metadata-status').innerText().then(s=>s.includes('Project Gutenberg: источник временно недоступен')));
            await page.getByRole('button',{name:'Заполнить поля'}).click();
            assert.equal(await page.locator('#book-title').inputValue(),'Тестовая книга');
            assert.equal(await page.locator('#book-author').inputValue(),'Автор теста');
            assert.equal(await page.locator('#book-release').inputValue(),'1900');
            await page.locator('#metadata-provider').selectOption('gutenberg');
            await page.locator('.metadata-search button[type=submit]').click();
            await page.locator('.metadata-result').first().getByText('Книга из тестового каталога').waitFor();
            await page.getByRole('button',{name:'Заполнить поля'}).click();
            assert.equal(await page.locator('#book-title').inputValue(),'Книга из тестового каталога');
            assert.equal(await page.locator('#book-release').inputValue(),'');
            assert.ok(await page.locator('.metadata-selected').innerText().then(s=>s.includes('Project Gutenberg')));
            const overflow=await page.evaluate(()=>document.documentElement.scrollWidth > window.innerWidth+1);
            assert.equal(overflow,false, name+' viewport must not overflow');
            if (output) { await page.locator('.metadata-panel').scrollIntoViewIfNeeded(); await page.screenshot({path:path.join(output,'fixture-'+name+'-metadata.png')}); }
            await page.getByRole('button',{name:'Создать книгу',exact:true}).click();
            await page.waitForFunction(()=>document.querySelector('#book-title').value==='');
            assert.equal(saves.length,1);
            assert.match(saves[0],/name="metadata_provider"\r?\n\r?\ngutenberg/);
            assert.match(saves[0],/name="metadata_id"\r?\n\r?\n42/);
            assert.ok(!saves[0].includes('https://www.gutenberg.org/ebooks/42') && !saves[0].includes('name="bookurl"'));
            assert.deepEqual(errors,[]);
            await page.close();
        }
        console.log('FIXTURE ONLY (compiled admin UI, provider/auth API simulated): desktop/mobile metadata search, partial failure, selection and manual save passed.');
    } finally { await browser.close(); }
}
main().catch(error=>{console.error(error);process.exit(1)});
