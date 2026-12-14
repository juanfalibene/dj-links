/**
 * Test E2E de Búsqueda y Filtros en /explore/
 */

const { test, expect } = require('@playwright/test');

test.use({ channel: 'chrome' });

const BASE_URL = 'http://localhost/dj-links';

test.describe('DJ Links — Explore Search & Filters', () => {

    test('Búsqueda por texto, filtros select, reset y navegación SPA sin fugas de listeners', async ({ page }) => {
        const pageErrors = [];
        page.on('pageerror', err => pageErrors.push(err.message));

        await page.goto(`${BASE_URL}/explore/`);

        const form = page.locator('#djsm-search-form');
        const results = page.locator('#djsm-results-container');
        await expect(form).toBeVisible();
        await expect(results).toBeVisible();

        const qInput = form.locator('input[name="q"]');
        await expect(qInput).toBeVisible();

        // Interceptar respuesta AJAX de djsm_search
        const searchResponsePromise = page.waitForResponse(
            res => res.url().includes('admin-ajax.php') && res.request().method() === 'POST'
        );

        await qInput.fill('soul');
        const searchResponse = await searchResponsePromise;
        expect(searchResponse.status()).toBe(200);

        const json = await searchResponse.json();
        expect(json).toHaveProperty('success', true);

        // La URL debe actualizarse con ?q=soul y aria-busy volver a false
        await expect(page).toHaveURL(/q=soul/);
        await expect(results).toHaveAttribute('aria-busy', 'false');

        // Debe renderizar resultados o mensaje de sin resultados
        const hasContent = await results.locator('.djsm-results-section, .djsm-no-results').count();
        expect(hasContent).toBeGreaterThan(0);

        // Probar filtro de categoría o género si hay opciones disponibles
        const selectFilter = form.locator('select').first();
        if (await selectFilter.count() > 0) {
            const options = selectFilter.locator('option');
            if (await options.count() > 1) {
                const secondVal = await options.nth(1).getAttribute('value');
                if (secondVal) {
                    const filterResPromise = page.waitForResponse(
                        res => res.url().includes('admin-ajax.php') && res.request().method() === 'POST'
                    );
                    await selectFilter.selectOption(secondVal);
                    const filterRes = await filterResPromise;
                    expect(filterRes.status()).toBe(200);
                }
            }
        }

        // Probar botón Reset
        const resetBtn = page.locator('#djsm-reset-btn');
        if (await resetBtn.count() > 0) {
            await resetBtn.click();
            await expect(results.locator('.djsm-results-empty-initial')).toBeVisible();
            await expect(page).toHaveURL(/\/explore\/?$/);
        }

        // Navegar fuera de /explore/ vía SPA y volver atrás para verificar cleanup de popstate
        const homeLink = page.locator('.wp-block-site-title a').first();
        if (await homeLink.count() > 0) {
            await homeLink.click();
            await expect(page).toHaveURL(/\/dj-links\/?$/);
            await page.goBack();
            await expect(page).toHaveURL(/\/explore\/?/);
            await expect(form).toBeVisible();
        }

        expect(pageErrors).toEqual([]);
    });

});
