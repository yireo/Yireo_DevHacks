import {test, expect, Page} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const missingTemplatePath = '/devhacks_test/index/missing';
export const validTemplatePath = '/devhacks_test/index/valid';
export const missingTemplateMessage = 'Block "devhacks_test_missing" with template "Yireo_DevHacksTestFixture::missing.phtml" has no template file';

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function getMode(page: Page): Promise<string> {
    const response = await page.request.get('/devhacks_test/index/mode');
    expect(response.ok(), 'Fixture module Yireo_DevHacksTestFixture is installed').toBeTruthy();
    return (await response.json()).mode;
}
