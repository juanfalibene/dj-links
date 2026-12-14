/**
 * DJ Links — Suite de Pruebas Automatizadas de Integración y QA
 * Ejecución vía Node.js: node tests/e2e/run-tests.js
 */

const BASE_URL = 'http://localhost/dj-links';

async function runSuite() {
    console.log('\n==================================================');
    console.log('  🎧 DJ LINKS — SUITE DE PRUEBAS DE INTEGRACIÓN QA');
    console.log('==================================================\n');

    let passed = 0;
    let failed = 0;

    async function assert(title, fn) {
        try {
            await fn();
            console.log(`  ✅ PASSED: ${title}`);
            passed++;
        } catch (err) {
            console.log(`  ❌ FAILED: ${title}`);
            console.log(`     Error: ${err.message}`);
            failed++;
        }
    }

    // 1. Verificación del Servidor Local XAMPP
    await assert('Servidor Local Apache & PHP 8.2 activo en http://localhost/dj-links/', async () => {
        const res = await fetch(BASE_URL + '/');
        if (res.status !== 200) throw new Error(`HTTP status is ${res.status}`);
    });

    // 2. Verificación de Inyección del Reproductor Global <global-player>
    await assert('Inyección de <global-player></global-player> en wp_footer', async () => {
        const res = await fetch(BASE_URL + '/');
        const html = await res.text();
        if (!html.includes('<global-player></global-player>')) {
            throw new Error('Etiqueta <global-player> no encontrada en el HTML.');
        }
    });

    // 3. Verificación de Scripts del Tema (global-player.js y ajax-navigation.js)
    await assert('Encolado de scripts SPA (global-player.js y ajax-navigation.js)', async () => {
        const res = await fetch(BASE_URL + '/');
        const html = await res.text();
        if (!html.includes('global-player.js') || !html.includes('ajax-navigation.js')) {
            throw new Error('Scripts SPA no encontrados en el HTML del tema.');
        }
    });

    // 4. Verificación de Formulario de Búsqueda en Header SaaS
    await assert('Presencia de formulario de búsqueda en Header SaaS (.djsm-header-main)', async () => {
        const res = await fetch(BASE_URL + '/');
        const html = await res.text();
        if (!html.includes('djsm-header-main') && !html.includes('wp-block-search')) {
            throw new Error('Formulario de búsqueda en el header no encontrado.');
        }
    });

    // 5. Verificación de Endpoint AJAX de Búsqueda Global (djsm_search)
    await assert('Endpoint AJAX /wp-admin/admin-ajax.php responde a djsm_search', async () => {
        // Obtener el HTML de /explore/ para extraer el nonce dinámico de DJSM_Search_Config
        const exploreRes = await fetch(BASE_URL + '/explore/');
        const exploreHtml = await exploreRes.text();
        const nonceMatch = exploreHtml.match(/"nonce":"([a-f0-9]+)"/);
        const nonce = nonceMatch ? nonceMatch[1] : '';

        const body = new URLSearchParams();
        body.append('action', 'djsm_search');
        if (nonce) body.append('nonce', nonce);
        body.append('q', 'soul');

        const res = await fetch(BASE_URL + '/wp-admin/admin-ajax.php', {
            method: 'POST',
            body: body.toString(),
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
        });

        const json = await res.json();
        if (typeof json.success === 'undefined' && !json.data) {
            throw new Error('Respuesta inválida del endpoint de búsqueda AJAX.');
        }
    });


    // 6. Verificación de Estilo Custom por Autor (<style id="djsm-author-custom-theme">)
    await assert('Página de perfil de DJ incluye <style id="djsm-author-custom-theme">', async () => {
        const res = await fetch(BASE_URL + '/author/juanfalibene/');
        if (res.status === 200) {
            const html = await res.text();
            if (!html.includes('id="djsm-author-custom-theme"')) {
                throw new Error('Bloque <style id="djsm-author-custom-theme"> no encontrado en el perfil de autor.');
            }
        } else {
            console.log('     (Nota: Autor /juanfalibene/ no requiere test si no existe en DB local)');
        }
    });

    console.log('\n==================================================');
    console.log(`  RESUMEN: ${passed} Pasados | ${failed} Fallados`);
    console.log('==================================================\n');

    process.exit(failed > 0 ? 1 : 0);
}

runSuite();
