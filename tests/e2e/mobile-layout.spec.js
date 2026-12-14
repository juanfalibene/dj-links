/**
 * Test E2E de Layout Móvil, Menú Hamburguesa y Reproductor en Viewport Estrecho
 */

const { test, expect } = require('@playwright/test');

test.use({
    channel: 'chrome',
    viewport: { width: 390, height: 844 }
});

const BASE_URL = 'http://localhost/dj-links';

test.describe('DJ Links — Mobile Layout & Navigation', () => {

    test('Sin desbordamiento horizontal en rutas clave en móvil (390px)', async ({ page }) => {
        for (const path of ['/', '/explore/', '/sign-up/']) {
            await page.goto(`${BASE_URL}${path}`);
            const overflow = await page.evaluate(() => {
                return document.documentElement.scrollWidth > window.innerWidth;
            });
            expect(overflow, `Horizontal overflow detected on ${path}`).toBe(false);
        }
    });

    test('Menú móvil abre/cierra con ARIA correcto y reproductor cabe en viewport móvil', async ({ page }) => {
        await page.goto(`${BASE_URL}/`);

        const openBtn = page.locator('.wp-block-navigation__responsive-container-open').first();
        if (await openBtn.count() > 0 && await openBtn.isVisible()) {
            await openBtn.click();
            const navContainer = page.locator('.wp-block-navigation__responsive-container').first();
            await expect(navContainer).toHaveClass(/is-menu-open/);
            await expect(navContainer).toHaveAttribute('aria-hidden', 'false');
            await expect(openBtn).toHaveAttribute('aria-expanded', 'true');

            // Cerrar con Escape
            await page.keyboard.press('Escape');
            await expect(navContainer).not.toHaveClass(/is-menu-open/);
            await expect(openBtn).toHaveAttribute('aria-expanded', 'false');
        }

        // Activar reproductor global en móvil y verificar que no desborda
        await page.evaluate(() => {
            window.dispatchEvent(new CustomEvent('play-show', {
                detail: {
                    title: 'Mobile Test Set',
                    place: 'Barcelona',
                    embed: 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/123',
                    category: 'radio'
                }
            }));
        });

        const player = page.locator('global-player');
        await expect(player).toBeVisible();
        const box = await player.boundingBox();
        expect(box).not.toBeNull();
        expect(box.width).toBeLessThanOrEqual(390);
    });

});
