import {
    test,
    expect,
    configureTheme,
    getMode,
    missingTemplatePath,
    missingTemplateMessage,
    validTemplatePath,
} from './devhacks';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineDevHacksTests(theme: string) {
    test('throws an exception for a block with a missing template in developer mode', async function ({page}) {
        await configureTheme(page, theme);
        const mode = await getMode(page);
        test.skip(mode !== 'developer', 'The exception is only thrown in developer mode, current mode is ' + mode);

        const response = await page.request.get(missingTemplatePath);
        expect(response.status()).toBe(500);
        expect(await response.text()).toContain(missingTemplateMessage);
    });

    test('renders the page with a missing template outside of developer mode', async function ({page}) {
        await configureTheme(page, theme);
        const mode = await getMode(page);
        test.skip(mode === 'developer', 'The page is only rendered outside of developer mode');

        const response = await page.goto(missingTemplatePath);
        expect(response?.status()).toBe(200);
        await expect(page.locator('footer').first()).toBeAttached();
        expect(await page.content()).not.toContain('has no template file');
    });

    test('renders a block with a valid template', async function ({page}) {
        await configureTheme(page, theme);

        const response = await page.goto(validTemplatePath);
        expect(response?.status()).toBe(200);
        await expect(page.locator('#maincontent #devhacks-test-valid')).toHaveText('DevHacks fixture template');
        expect(await page.content()).not.toContain('has no template file');
    });
}
