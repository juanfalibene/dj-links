/**
 * Test E2E de Persistencia del Reproductor Global, Track Switching, Error Handling y SPA Navigation
 */

const { test, expect } = require('@playwright/test');

test.use({ channel: 'chrome' });

const BASE_URL = 'http://localhost/dj-links';

test.describe('DJ Links — Global Player Persistence, Controls & SPA Navigation', () => {

    test('El reproductor global mantiene estado en navegación SPA y reload, y limpia al cerrar', async ({ page }) => {
        const consoleErrors = [];
        page.on('pageerror', err => consoleErrors.push(err.message));

        await page.goto(`${BASE_URL}/`);
        await expect(page).toHaveTitle(/DJ Links/i);

        const player = page.locator('global-player');
        await expect(player).toBeAttached();
        await expect(player).toHaveAttribute('role', 'region');
        await expect(player).toHaveAttribute('aria-hidden', 'true');

        // Iniciar reproducción vía evento play-show
        await page.evaluate(() => {
            window.dispatchEvent(new CustomEvent('play-show', {
                detail: {
                    title: 'Test Set Live',
                    place: 'Club Razzmatazz',
                    embed: 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/123',
                    category: 'radio'
                }
            }));
        });

        const playerContainer = page.locator('global-player .global-player-container');
        await expect(playerContainer).toBeVisible();
        await expect(player).toHaveAttribute('aria-hidden', 'false');
        await expect(page.locator('.global-player-title')).toHaveText('Test Set Live');
        await expect(page.locator('.global-player-subtitle')).toHaveText('Club Razzmatazz');

        // Navegar a /explore/ mediante enlace interno (SPA)
        const exploreLink = page.locator('a[href*="/explore"]').first();
        await expect(exploreLink).toBeVisible();
        await exploreLink.click();
        await expect(page).toHaveURL(/\/explore\/?/);

        // El reproductor sigue montado y visible tras navegación SPA
        await expect(player).toBeAttached();
        await expect(playerContainer).toBeVisible();
        await expect(page.locator('.global-player-title')).toHaveText('Test Set Live');

        // Recarga completa: debe restaurarse desde sessionStorage
        await page.reload();
        await expect(playerContainer).toBeVisible();
        await expect(page.locator('.global-player-title')).toHaveText('Test Set Live');

        // Cerrar el reproductor y verificar limpieza
        await page.locator('.global-player-close').click();
        await expect(playerContainer).toHaveCount(0);
        await expect(player).toHaveAttribute('aria-hidden', 'true');

        expect(consoleErrors).toEqual([]);
    });

    test('Track switching actualiza título, iframe, estado ARIA y maneja errores de URL', async ({ page }) => {
        await page.goto(`${BASE_URL}/`);

        // Track 1
        await page.evaluate(() => {
            window.dispatchEvent(new CustomEvent('play-show', {
                detail: {
                    title: 'Track One',
                    place: 'Berlin',
                    embed: 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/1',
                    category: 'radio'
                }
            }));
        });
        await expect(page.locator('.global-player-title')).toHaveText('Track One');
        await expect(page.locator('global-player iframe')).toHaveAttribute('src', /tracks\/1/);

        // Track 2 (YouTube)
        await page.evaluate(() => {
            window.dispatchEvent(new CustomEvent('play-show', {
                detail: {
                    title: 'Track Two Video',
                    place: 'London',
                    embed: 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                    category: 'video'
                }
            }));
        });
        await expect(page.locator('.global-player-title')).toHaveText('Track Two Video');
        await expect(page.locator('.global-player-subtitle')).toHaveText('London');
        await expect(page.locator('global-player .player-video-wrapper iframe')).toHaveAttribute('src', /youtube\.com\/embed/);

        // Audio directo: verificar play/pause/seek en <audio>
        await page.evaluate(() => {
            window.dispatchEvent(new CustomEvent('play-show', {
                detail: {
                    title: 'Direct Audio Mix',
                    place: 'Madrid',
                    embed: 'https://example.com/mix.mp3',
                    category: 'radio'
                }
            }));
        });
        const audio = page.locator('global-player audio');
        await expect(audio).toBeVisible();
        const pausedResult = await page.evaluate(() => {
            const p = document.querySelector('global-player');
            p.seek(15);
            p.pause();
            return document.querySelector('global-player audio').paused;
        });
        expect(pausedResult).toBe(true);

        // URL inválida / insegura -> debe mostrar role="alert"
        await page.evaluate(() => {
            window.dispatchEvent(new CustomEvent('play-show', {
                detail: {
                    title: 'Broken Show',
                    place: 'Nowhere',
                    embed: 'javascript:alert(1)',
                    category: 'radio'
                }
            }));
        });
        await expect(page.locator('global-player .global-player-error[role="alert"]')).toBeVisible();

        // Cerrar con Escape cuando el foco está dentro del player
        await page.locator('.global-player-close').focus();
        await page.keyboard.press('Escape');
        await expect(page.locator('global-player .global-player-container')).toHaveCount(0);
    });

    test('La etiqueta de estilo de autor <style id="djsm-author-custom-theme"> se sincroniza o elimina al navegar', async ({ page }) => {
        await page.goto(`${BASE_URL}/`);
        await expect(page.locator('#djsm-author-custom-theme')).toHaveCount(0);

        // Buscar un enlace de autor visible en la home o navegar a /author/elena_vance/
        const authorLink = page.locator('a[href*="/author/"]:visible').first();
        if (await authorLink.count() > 0) {
            await authorLink.click();
        } else {
            await page.goto(`${BASE_URL}/author/elena_vance/`);
        }

        if (await page.locator('body.author').count() > 0) {
            await expect(page.locator('#djsm-author-custom-theme')).toHaveCount(1);
        }

        const siteTitleLink = page.locator('.wp-block-site-title a').first();
        if (await siteTitleLink.count() > 0) {
            await siteTitleLink.click();
            await expect(page.locator('#djsm-author-custom-theme')).toHaveCount(0);
        }
    });

});
